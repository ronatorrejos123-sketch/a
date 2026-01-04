<?php
/**
 * TMDB API Integration
 * Handles fetching movie data from The Movie Database API
 */

class TMDBApi {
    private $apiKey;
    private $baseUrl;
    private $cache;
    private $db;

    public function __construct() {
        $this->apiKey = TMDB_API_KEY;
        $this->baseUrl = TMDB_BASE_URL;
        $this->db = Database::getInstance();
        $this->cache = new APICache();
    }

    /**
     * Make HTTP request to TMDB API
     */
    private function makeRequest($endpoint, $params = []) {
        // Add API key to parameters
        $params['api_key'] = $this->apiKey;
        
        // Build URL
        $url = $this->baseUrl . $endpoint . '?' . http_build_query($params);
        
        // Check cache first
        $cacheKey = 'tmdb_' . md5($url);
        $cachedResponse = $this->cache->get($cacheKey);
        
        if ($cachedResponse !== null) {
            Logger::debug('TMDB API cache hit', ['url' => $endpoint]);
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
            Logger::error('TMDB API request failed', ['url' => $endpoint]);
            throw new Exception('Failed to fetch data from TMDB API');
        }
        
        $data = json_decode($response, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            Logger::error('TMDB API invalid JSON response', ['url' => $endpoint]);
            throw new Exception('Invalid JSON response from TMDB API');
        }
        
        // Cache successful responses
        $this->cache->set($cacheKey, $data, CACHE_EXPIRY);
        
        Logger::debug('TMDB API request successful', ['url' => $endpoint]);
        return $data;
    }

    /**
     * Get movie details by TMDB ID
     */
    public function getMovieDetails($tmdbId) {
        try {
            $movie = $this->makeRequest('/movie/' . $tmdbId, [
                'append_to_response' => 'credits,videos,release_dates'
            ]);
            
            // Process and enhance movie data
            $processedMovie = $this->processMovieData($movie);
            
            // Get additional data
            $this->getMovieAdditionalData($processedMovie);
            
            return $processedMovie;
            
        } catch (Exception $e) {
            Logger::error('Failed to get movie details', [
                'tmdb_id' => $tmdbId,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Search movies by query
     */
    public function searchMovies($query, $page = 1) {
        try {
            $results = $this->makeRequest('/search/movie', [
                'query' => $query,
                'page' => $page,
                'include_adult' => false
            ]);
            
            $movies = [];
            foreach ($results['results'] as $movie) {
                $movies[] = $this->processMovieData($movie, false);
            }
            
            return [
                'movies' => $movies,
                'total_pages' => $results['total_pages'],
                'total_results' => $results['total_results'],
                'page' => $results['page']
            ];
            
        } catch (Exception $e) {
            Logger::error('Movie search failed', [
                'query' => $query,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Get popular movies
     */
    public function getPopularMovies($page = 1) {
        try {
            $results = $this->makeRequest('/movie/popular', [
                'page' => $page
            ]);
            
            $movies = [];
            foreach ($results['results'] as $movie) {
                $movies[] = $this->processMovieData($movie, false);
            }
            
            return [
                'movies' => $movies,
                'total_pages' => $results['total_pages'],
                'total_results' => $results['total_results'],
                'page' => $results['page']
            ];
            
        } catch (Exception $e) {
            Logger::error('Failed to get popular movies', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * Get top rated movies
     */
    public function getTopRatedMovies($page = 1) {
        try {
            $results = $this->makeRequest('/movie/top_rated', [
                'page' => $page
            ]);
            
            $movies = [];
            foreach ($results['results'] as $movie) {
                $movies[] = $this->processMovieData($movie, false);
            }
            
            return [
                'movies' => $movies,
                'total_pages' => $results['total_pages'],
                'total_results' => $results['total_results'],
                'page' => $results['page']
            ];
            
        } catch (Exception $e) {
            Logger::error('Failed to get top rated movies', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * Get upcoming movies
     */
    public function getUpcomingMovies($page = 1) {
        try {
            $results = $this->makeRequest('/movie/upcoming', [
                'page' => $page
            ]);
            
            $movies = [];
            foreach ($results['results'] as $movie) {
                $movies[] = $this->processMovieData($movie, false);
            }
            
            return [
                'movies' => $movies,
                'total_pages' => $results['total_pages'],
                'total_results' => $results['total_results'],
                'page' => $results['page']
            ];
            
        } catch (Exception $e) {
            Logger::error('Failed to get upcoming movies', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * Process raw movie data from TMDB
     */
    private function processMovieData($movie, $fullData = true) {
        $processed = [
            'tmdb_id' => $movie['id'],
            'title' => $movie['title'] ?? '',
            'original_title' => $movie['original_title'] ?? '',
            'overview' => $movie['overview'] ?? '',
            'poster_path' => $movie['poster_path'] ? 'https://image.tmdb.org/t/p/w500' . $movie['poster_path'] : '',
            'backdrop_path' => $movie['backdrop_path'] ? 'https://image.tmdb.org/t/p/w1280' . $movie['backdrop_path'] : '',
            'release_date' => $movie['release_date'] ?? '',
            'vote_average' => floatval($movie['vote_average'] ?? 0),
            'vote_count' => intval($movie['vote_count'] ?? 0),
            'popularity' => floatval($movie['popularity'] ?? 0),
            'adult' => boolval($movie['adult'] ?? false),
            'language' => $movie['original_language'] ?? 'en'
        ];
        
        if ($fullData && isset($movie['credits'])) {
            $processed['cast'] = $this->processCast($movie['credits']['cast'] ?? []);
            $processed['crew'] = $this->processCrew($movie['credits']['crew'] ?? []);
        }
        
        if ($fullData && isset($movie['videos'])) {
            $trailer = $this->findYouTubeTrailer($movie['videos']['results'] ?? []);
            if ($trailer) {
                $processed['trailer_youtube_id'] = $trailer;
            }
        }
        
        if (isset($movie['genres'])) {
            $processed['genres'] = json_encode($movie['genres']);
        }
        
        return $processed;
    }

    /**
     * Process cast data
     */
    private function processCast($cast) {
        $processedCast = [];
        foreach (array_slice($cast, 0, 10) as $member) {
            $processedCast[] = [
                'name' => $member['name'] ?? '',
                'character' => $member['character'] ?? '',
                'profile_path' => $member['profile_path'] ? 'https://image.tmdb.org/t/p/w185' . $member['profile_path'] : ''
            ];
        }
        return json_encode($processedCast);
    }

    /**
     * Process crew data
     */
    private function processCrew($crew) {
        $processedCrew = [];
        $keyPositions = ['Director', 'Producer', 'Writer', 'Screenplay'];
        
        foreach ($crew as $member) {
            if (in_array($member['job'] ?? '', $keyPositions)) {
                $processedCrew[] = [
                    'name' => $member['name'] ?? '',
                    'job' => $member['job'] ?? '',
                    'department' => $member['department'] ?? ''
                ];
            }
        }
        return json_encode($processedCrew);
    }

    /**
     * Find YouTube trailer in video results
     */
    private function findYouTubeTrailer($videos) {
        foreach ($videos as $video) {
            if ($video['site'] === 'YouTube' && $video['type'] === 'Trailer') {
                return $video['key'];
            }
        }
        
        // Fallback to any YouTube video
        foreach ($videos as $video) {
            if ($video['site'] === 'YouTube') {
                return $video['key'];
            }
        }
        
        return null;
    }

    /**
     * Get additional movie data (runtime, status, etc.)
     */
    private function getMovieAdditionalData(&$movie) {
        try {
            $details = $this->makeRequest('/movie/' . $movie['tmdb_id']);
            
            $movie['runtime'] = intval($details['runtime'] ?? 0);
            $movie['status'] = $details['status'] ?? 'released';
            $movie['imdb_id'] = $details['imdb_id'] ?? '';
            
        } catch (Exception $e) {
            Logger::warning('Failed to get additional movie data', [
                'tmdb_id' => $movie['tmdb_id'],
                'error' => $e->getMessage()
            ]);
            
            // Set defaults
            $movie['runtime'] = 0;
            $movie['status'] = 'released';
            $movie['imdb_id'] = '';
        }
    }

    /**
     * Get movie recommendations
     */
    public function getMovieRecommendations($tmdbId, $page = 1) {
        try {
            $results = $this->makeRequest('/movie/' . $tmdbId . '/recommendations', [
                'page' => $page
            ]);
            
            $movies = [];
            foreach ($results['results'] as $movie) {
                $movies[] = $this->processMovieData($movie, false);
            }
            
            return [
                'movies' => $movies,
                'total_pages' => $results['total_pages'],
                'total_results' => $results['total_results'],
                'page' => $results['page']
            ];
            
        } catch (Exception $e) {
            Logger::error('Failed to get movie recommendations', [
                'tmdb_id' => $tmdbId,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Discover movies by genre
     */
    public function discoverMoviesByGenre($genreId, $page = 1) {
        try {
            $results = $this->makeRequest('/discover/movie', [
                'with_genres' => $genreId,
                'page' => $page,
                'sort_by' => 'popularity.desc'
            ]);
            
            $movies = [];
            foreach ($results['results'] as $movie) {
                $movies[] = $this->processMovieData($movie, false);
            }
            
            return [
                'movies' => $movies,
                'total_pages' => $results['total_pages'],
                'total_results' => $results['total_results'],
                'page' => $results['page']
            ];
            
        } catch (Exception $e) {
            Logger::error('Failed to discover movies by genre', [
                'genre_id' => $genreId,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Get genres list
     */
    public function getGenres() {
        try {
            $cacheKey = 'tmdb_genres';
            $cached = $this->cache->get($cacheKey);
            
            if ($cached !== null) {
                return $cached;
            }
            
            $genres = $this->makeRequest('/genre/movie/list');
            
            $this->cache->set($cacheKey, $genres, 86400); // Cache for 24 hours
            
            return $genres;
            
        } catch (Exception $e) {
            Logger::error('Failed to get genres', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * Bulk import movies
     */
    public function bulkImport($movieIds) {
        $results = [
            'success' => 0,
            'failed' => 0,
            'errors' => []
        ];
        
        foreach ($movieIds as $tmdbId) {
            try {
                $movieData = $this->getMovieDetails($tmdbId);
                
                // Check if movie already exists
                $existing = $this->db->fetch("SELECT id FROM movies WHERE tmdb_id = ?", [$tmdbId]);
                
                if ($existing) {
                    // Update existing movie
                    $this->updateMovieInDatabase($existing['id'], $movieData);
                    Logger::adminActivity(Security::getCurrentAdminId(), 'UPDATE', 'movie', $existing['id'], [
                        'tmdb_id' => $tmdbId,
                        'title' => $movieData['title']
                    ]);
                } else {
                    // Insert new movie
                    $movieId = $this->insertMovieToDatabase($movieData);
                    Logger::adminActivity(Security::getCurrentAdminId(), 'CREATE', 'movie', $movieId, [
                        'tmdb_id' => $tmdbId,
                        'title' => $movieData['title']
                    ]);
                }
                
                $results['success']++;
                
                // Rate limiting
                sleep(0.1); // 100ms delay between requests
                
            } catch (Exception $e) {
                $results['failed']++;
                $results['errors'][] = "TMDB ID {$tmdbId}: " . $e->getMessage();
                
                Logger::error('Bulk import failed for movie', [
                    'tmdb_id' => $tmdbId,
                    'error' => $e->getMessage()
                ]);
            }
        }
        
        return $results;
    }

    /**
     * Insert movie to database
     */
    private function insertMovieToDatabase($movieData) {
        $sql = "INSERT INTO movies (
            tmdb_id, title, original_title, overview, poster_path, backdrop_path,
            release_date, vote_average, vote_count, popularity, runtime, status,
            genres, cast, crew, trailer_youtube_id, imdb_id, adult, video_format,
            duration, language
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $params = [
            $movieData['tmdb_id'],
            $movieData['title'],
            $movieData['original_title'],
            $movieData['overview'],
            $movieData['poster_path'],
            $movieData['backdrop_path'],
            $movieData['release_date'] ?: null,
            $movieData['vote_average'],
            $movieData['vote_count'],
            $movieData['popularity'],
            $movieData['runtime'],
            $movieData['status'],
            $movieData['genres'] ?? '',
            $movieData['cast'] ?? '',
            $movieData['crew'] ?? '',
            $movieData['trailer_youtube_id'] ?? '',
            $movieData['imdb_id'] ?? '',
            $movieData['adult'],
            'mp4', // Default video format
            $movieData['runtime'] * 60, // Convert to seconds
            $movieData['language']
        ];
        
        return $this->db->insert($sql, $params);
    }

    /**
     * Update movie in database
     */
    private function updateMovieInDatabase($movieId, $movieData) {
        $sql = "UPDATE movies SET 
            title = ?, original_title = ?, overview = ?, poster_path = ?, backdrop_path = ?,
            release_date = ?, vote_average = ?, vote_count = ?, popularity = ?, runtime = ?,
            status = ?, genres = ?, cast = ?, crew = ?, trailer_youtube_id = ?, imdb_id = ?,
            adult = ?, duration = ?, language = ?, updated_at = NOW()
            WHERE id = ?";
        
        $params = [
            $movieData['title'],
            $movieData['original_title'],
            $movieData['overview'],
            $movieData['poster_path'],
            $movieData['backdrop_path'],
            $movieData['release_date'] ?: null,
            $movieData['vote_average'],
            $movieData['vote_count'],
            $movieData['popularity'],
            $movieData['runtime'],
            $movieData['status'],
            $movieData['genres'] ?? '',
            $movieData['cast'] ?? '',
            $movieData['crew'] ?? '',
            $movieData['trailer_youtube_id'] ?? '',
            $movieData['imdb_id'] ?? '',
            $movieData['adult'],
            $movieData['runtime'] * 60,
            $movieData['language'],
            $movieId
        ];
        
        return $this->db->update($sql, $params);
    }
}