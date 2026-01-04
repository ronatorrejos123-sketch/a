<?php
/**
 * YouTube API Integration
 * Handles fetching YouTube video data for trailers and direct streaming
 */

class YouTubeApi {
    private $apiKey;
    private $baseUrl;
    private $cache;

    public function __construct() {
        $this->apiKey = YOUTUBE_API_KEY;
        $this->baseUrl = YOUTUBE_BASE_URL;
        $this->cache = new APICache();
    }

    /**
     * Make HTTP request to YouTube API
     */
    private function makeRequest($endpoint, $params = []) {
        // Add API key to parameters
        $params['key'] = $this->apiKey;
        
        // Build URL
        $url = $this->baseUrl . $endpoint . '?' . http_build_query($params);
        
        // Check cache first
        $cacheKey = 'youtube_' . md5($url);
        $cachedResponse = $this->cache->get($cacheKey);
        
        if ($cachedResponse !== null) {
            Logger::debug('YouTube API cache hit', ['url' => $endpoint]);
            return $cachedResponse;
        }
        
        // Make request
        $context = stream_context_create([
            'http' => [
                'timeout' => DEFAULT_TIMEOUT,
                'user_agent' => 'MoviePlatform/1.0'
            ]
        ]);
        
        $response = file_get_contents($url, false, $context);
        
        if ($response === false) {
            Logger::error('YouTube API request failed', ['url' => $endpoint]);
            throw new Exception('Failed to fetch data from YouTube API');
        }
        
        $data = json_decode($response, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            Logger::error('YouTube API invalid JSON response', ['url' => $endpoint]);
            throw new Exception('Invalid JSON response from YouTube API');
        }
        
        // Check for API errors
        if (isset($data['error'])) {
            Logger::error('YouTube API error', [
                'code' => $data['error']['code'] ?? '',
                'message' => $data['error']['message'] ?? ''
            ]);
            throw new Exception('YouTube API error: ' . ($data['error']['message'] ?? 'Unknown error'));
        }
        
        // Cache successful responses for shorter time (YouTube data changes frequently)
        $this->cache->set($cacheKey, $data, 1800); // 30 minutes
        
        Logger::debug('YouTube API request successful', ['url' => $endpoint]);
        return $data;
    }

    /**
     * Search for movies on YouTube
     */
    public function searchMovies($query, $maxResults = 20) {
        try {
            $results = $this->makeRequest('/search', [
                'part' => 'snippet',
                'q' => $query . ' full movie',
                'type' => 'video',
                'videoDuration' => 'long',
                'videoDefinition' => 'high',
                'maxResults' => $maxResults,
                'order' => 'relevance'
            ]);
            
            $videos = [];
            foreach ($results['items'] as $item) {
                $videos[] = $this->processVideoData($item);
            }
            
            return $videos;
            
        } catch (Exception $e) {
            Logger::error('YouTube movie search failed', [
                'query' => $query,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Get video details by YouTube video ID
     */
    public function getVideoDetails($videoId) {
        try {
            $video = $this->makeRequest('/videos', [
                'part' => 'snippet,contentDetails,statistics,status',
                'id' => $videoId
            ]);
            
            if (empty($video['items'])) {
                throw new Exception('Video not found');
            }
            
            return $this->processVideoData($video['items'][0]);
            
        } catch (Exception $e) {
            Logger::error('Failed to get YouTube video details', [
                'video_id' => $videoId,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Get popular movie trailers
     */
    public function getPopularTrailers($maxResults = 20) {
        try {
            // Search for recent movie trailers
            $results = $this->makeRequest('/search', [
                'part' => 'snippet',
                'q' => 'movie trailer 2024 OR movie trailer 2023',
                'type' => 'video',
                'videoDuration' => 'short',
                'videoDefinition' => 'high',
                'maxResults' => $maxResults,
                'order' => 'date',
                'publishedAfter' => date('c', strtotime('-30 days'))
            ]);
            
            $videos = [];
            foreach ($results['items'] as $item) {
                $videos[] = $this->processVideoData($item);
            }
            
            return $videos;
            
        } catch (Exception $e) {
            Logger::error('Failed to get popular trailers', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * Process raw video data from YouTube API
     */
    private function processVideoData($video) {
        $processed = [
            'video_id' => $video['id']['videoId'] ?? $video['id'],
            'title' => $video['snippet']['title'] ?? '',
            'description' => $video['snippet']['description'] ?? '',
            'channel_title' => $video['snippet']['channelTitle'] ?? '',
            'published_at' => $video['snippet']['publishedAt'] ?? '',
            'thumbnail' => [
                'default' => $video['snippet']['thumbnails']['default']['url'] ?? '',
                'medium' => $video['snippet']['thumbnails']['medium']['url'] ?? '',
                'high' => $video['snippet']['thumbnails']['high']['url'] ?? '',
                'maxres' => $video['snippet']['thumbnails']['maxres']['url'] ?? ''
            ],
            'duration' => $this->parseDuration($video['contentDetails']['duration'] ?? ''),
            'view_count' => intval($video['statistics']['viewCount'] ?? 0),
            'like_count' => intval($video['statistics']['likeCount'] ?? 0),
            'dislike_count' => intval($video['statistics']['dislikeCount'] ?? 0),
            'comment_count' => intval($video['statistics']['commentCount'] ?? 0),
            'embed_url' => 'https://www.youtube.com/embed/' . ($video['id']['videoId'] ?? $video['id']),
            'watch_url' => 'https://www.youtube.com/watch?v=' . ($video['id']['videoId'] ?? $video['id'])
        ];
        
        // Check if video is embeddable
        if (isset($video['status']['embeddable'])) {
            $processed['embeddable'] = $video['status']['embeddable'];
        }
        
        return $processed;
    }

    /**
     * Parse ISO 8601 duration to seconds
     */
    private function parseDuration($isoDuration) {
        // Parse PT1H30M45S format
        $pattern = '/PT(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?/';
        preg_match($pattern, $isoDuration, $matches);
        
        $hours = intval($matches[1] ?? 0);
        $minutes = intval($matches[2] ?? 0);
        $seconds = intval($matches[3] ?? 0);
        
        return $hours * 3600 + $minutes * 60 + $seconds;
    }

    /**
     * Extract YouTube video ID from various URL formats
     */
    public function extractVideoId($url) {
        $patterns = [
            '/youtube\.com\/watch\?v=([a-zA-Z0-9_-]{11})/',
            '/youtube\.com\/embed\/([a-zA-Z0-9_-]{11})/',
            '/youtu\.be\/([a-zA-Z0-9_-]{11})/',
            '/youtube\.com\/v\/([a-zA-Z0-9_-]{11})/',
            '/m\.youtube\.com\/watch\?v=([a-zA-Z0-9_-]{11})/'
        ];
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $url, $matches)) {
                return $matches[1];
            }
        }
        
        // If URL is already a video ID
        if (preg_match('/^[a-zA-Z0-9_-]{11}$/', $url)) {
            return $url;
        }
        
        return false;
    }

    /**
     * Check if video is available and embeddable
     */
    public function checkVideoAvailability($videoId) {
        try {
            $video = $this->makeRequest('/videos', [
                'part' => 'status,contentDetails',
                'id' => $videoId
            ]);
            
            if (empty($video['items'])) {
                return [
                    'available' => false,
                    'reason' => 'Video not found'
                ];
            }
            
            $item = $video['items'][0];
            $status = $item['status'];
            
            if (!$status['embeddable']) {
                return [
                    'available' => false,
                    'reason' => 'Video is not embeddable'
                ];
            }
            
            if (isset($status['license']) && $status['license'] !== 'creativeCommon') {
                return [
                    'available' => false,
                    'reason' => 'Video has restricted licensing'
                ];
            }
            
            return [
                'available' => true,
                'duration' => $this->parseDuration($item['contentDetails']['duration'])
            ];
            
        } catch (Exception $e) {
            Logger::error('YouTube video availability check failed', [
                'video_id' => $videoId,
                'error' => $e->getMessage()
            ]);
            return [
                'available' => false,
                'reason' => 'Failed to check availability'
            ];
        }
    }

    /**
     * Get related videos for a movie
     */
    public function getRelatedVideos($movieTitle, $maxResults = 10) {
        try {
            $results = $this->makeRequest('/search', [
                'part' => 'snippet',
                'q' => $movieTitle . ' full movie',
                'type' => 'video',
                'videoDuration' => 'long',
                'maxResults' => $maxResults,
                'order' => 'relevance'
            ]);
            
            $videos = [];
            foreach ($results['items'] as $item) {
                $videos[] = $this->processVideoData($item);
            }
            
            return $videos;
            
        } catch (Exception $e) {
            Logger::error('Failed to get related videos', [
                'movie_title' => $movieTitle,
                'error' => $e->getMessage()
            ]);
            return [];
        }
    }

    /**
     * Search for specific movie by TMDB ID
     */
    public function findMovieByTmdbId($tmdbId, $movieTitle, $year = null) {
        try {
            $query = $movieTitle;
            if ($year) {
                $query .= " {$year}";
            }
            $query .= " full movie";
            
            $results = $this->makeRequest('/search', [
                'part' => 'snippet',
                'q' => $query,
                'type' => 'video',
                'videoDuration' => 'long',
                'maxResults' => 5,
                'order' => 'relevance'
            ]);
            
            $bestMatch = null;
            $bestScore = 0;
            
            foreach ($results['items'] as $item) {
                $score = $this->calculateRelevanceScore($movieTitle, $year, $item['snippet']['title']);
                
                if ($score > $bestScore) {
                    $bestScore = $score;
                    $bestMatch = $this->processVideoData($item);
                }
            }
            
            return $bestMatch;
            
        } catch (Exception $e) {
            Logger::error('Failed to find movie by TMDB ID', [
                'tmdb_id' => $tmdbId,
                'movie_title' => $movieTitle,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * Calculate relevance score between movie title and video title
     */
    private function calculateRelevanceScore($movieTitle, $year, $videoTitle) {
        $score = 0;
        
        // Exact title match
        if (stripos($videoTitle, $movieTitle) !== false) {
            $score += 50;
        }
        
        // Year match
        if ($year && strpos($videoTitle, $year) !== false) {
            $score += 20;
        }
        
        // Quality indicators
        $qualityKeywords = ['HD', 'Full Movie', 'Complete', 'Official'];
        foreach ($qualityKeywords as $keyword) {
            if (stripos($videoTitle, $keyword) !== false) {
                $score += 10;
            }
        }
        
        // Negative indicators
        $negativeKeywords = ['trailer', 'teaser', 'clip', 'scene', 'behind the scenes'];
        foreach ($negativeKeywords as $keyword) {
            if (stripos($videoTitle, $keyword) !== false) {
                $score -= 30;
            }
        }
        
        return max(0, $score);
    }

    /**
     * Bulk add movies from YouTube search results
     */
    public function bulkAddFromYouTube($searchQueries) {
        $results = [
            'success' => 0,
            'failed' => 0,
            'added' => [],
            'errors' => []
        ];
        
        foreach ($searchQueries as $query) {
            try {
                $videos = $this->searchMovies($query, 3);
                
                foreach ($videos as $video) {
                    // Check if we already have this movie
                    $db = Database::getInstance();
                    $existing = $db->fetch("SELECT id FROM movies WHERE trailer_youtube_id = ?", [$video['video_id']]);
                    
                    if (!$existing) {
                        // Add to results for manual review
                        $results['added'][] = [
                            'title' => $video['title'],
                            'youtube_id' => $video['video_id'],
                            'description' => $video['description']
                        ];
                        $results['success']++;
                    }
                }
                
            } catch (Exception $e) {
                $results['failed']++;
                $results['errors'][] = "Query '{$query}': " . $e->getMessage();
            }
        }
        
        return $results;
    }

    /**
     * Get playlist videos (for movie collections)
     */
    public function getPlaylistVideos($playlistId, $maxResults = 50) {
        try {
            $results = $this->makeRequest('/playlistItems', [
                'part' => 'snippet',
                'playlistId' => $playlistId,
                'maxResults' => $maxResults
            ]);
            
            $videos = [];
            foreach ($results['items'] as $item) {
                $videoId = $item['snippet']['resourceId']['videoId'];
                
                try {
                    $videoDetails = $this->getVideoDetails($videoId);
                    $videos[] = $videoDetails;
                } catch (Exception $e) {
                    Logger::warning('Failed to get details for playlist video', [
                        'video_id' => $videoId,
                        'error' => $e->getMessage()
                    ]);
                }
            }
            
            return $videos;
            
        } catch (Exception $e) {
            Logger::error('Failed to get playlist videos', [
                'playlist_id' => $playlistId,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
}