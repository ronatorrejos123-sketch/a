<?php
/**
 * Video Player Handler
 * Manages multiple video players: Plyr.io, YouTube, and Shaka Player
 */

class VideoPlayer {
    private $db;
    private $cache;

    public function __construct() {
        $this->db = Database::getInstance();
        $this->cache = new APICache();
    }

    /**
     * Get streaming sources for a movie
     */
    public function getStreamingSources($movieId) {
        try {
            $sources = $this->db->fetchAll("
                SELECT ss.*, sc.server_name, sc.server_url_template, sc.server_type
                FROM streaming_sources ss
                JOIN server_config sc ON ss.server_name = sc.server_name
                WHERE ss.movie_id = ? AND ss.is_active = 1 AND sc.is_active = 1
                ORDER BY ss.priority ASC, sc.priority ASC
            ", [$movieId]);

            // If no specific sources, use default servers
            if (empty($sources)) {
                $sources = $this->getDefaultSources($movieId);
            }

            return $sources;
        } catch (Exception $e) {
            Logger::error('Failed to get streaming sources', [
                'movie_id' => $movieId,
                'error' => $e->getMessage()
            ]);
            return [];
        }
    }

    /**
     * Get default streaming sources based on movie data
     */
    private function getDefaultSources($movieId) {
        $movie = $this->db->fetch("SELECT * FROM movies WHERE id = ?", [$movieId]);
        if (!$movie) {
            return [];
        }

        $sources = [];

        // VidSrc servers
        if ($movie['tmdb_id'] > 0) {
            $sources[] = [
                'server_name' => 'VidSrc Primary',
                'server_url' => "https://vidsrc.to/embed/movie/{$movie['tmdb_id']}",
                'server_type' => 'vidsrc',
                'quality' => '720p',
                'priority' => 1
            ];
            
            $sources[] = [
                'server_name' => 'VidSrc Backup',
                'server_url' => "https://vidsrc.vip/embed/movie/{$movie['tmdb_id']}",
                'server_type' => 'vidsrc',
                'quality' => '720p',
                'priority' => 2
            ];
        }

        // YouTube trailer as fallback
        if ($movie['trailer_youtube_id']) {
            $sources[] = [
                'server_name' => 'YouTube Trailer',
                'server_url' => "https://www.youtube.com/embed/{$movie['trailer_youtube_id']}?autoplay=1&rel=0",
                'server_type' => 'youtube',
                'quality' => 'auto',
                'priority' => 3
            ];
        }

        return $sources;
    }

    /**
     * Check server health
     */
    public function checkServerHealth($url, $timeout = 10) {
        $cacheKey = 'server_health_' . md5($url);
        $cached = $this->cache->get($cacheKey);
        
        if ($cached !== null) {
            return $cached;
        }

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_NOBODY => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
        ]);

        curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $responseTime = curl_getinfo($ch, CURLINFO_TOTAL_TIME);
        curl_close($ch);

        $isHealthy = $httpCode >= 200 && $httpCode < 400;
        $result = [
            'healthy' => $isHealthy,
            'http_code' => $httpCode,
            'response_time' => round($responseTime * 1000), // Convert to milliseconds
            'checked_at' => date('Y-m-d H:i:s')
        ];

        // Cache for 5 minutes
        $this->cache->set($cacheKey, $result, 300);
        
        return $result;
    }

    /**
     * Get player configuration based on video format
     */
    public function getPlayerConfig($movie) {
        $config = [
            'format' => $movie['video_format'],
            'sources' => $this->getStreamingSources($movie['id']),
            'poster' => $movie['poster_path'],
            'title' => $movie['title'],
            'duration' => $movie['duration']
        ];

        switch ($movie['video_format']) {
            case 'youtube':
                return $this->getYouTubeConfig($config);
            case 'mpd':
                return $this->getShakaConfig($config);
            default:
                return $this->getPlyrConfig($config);
        }
    }

    /**
     * Plyr.io configuration for MP4/WebM
     */
    private function getPlyrConfig($config) {
        return array_merge($config, [
            'player_type' => 'plyr',
            'options' => [
                'controls' => [
                    'play', 'progress', 'current-time', 'duration',
                    'mute', 'volume', 'settings', 'pip', 'airplay', 'fullscreen'
                ],
                'settings' => ['captions', 'quality', 'speed'],
                'quality' => [
                    'default' => 720,
                    'options' => [1080, 720, 480]
                ],
                'speed' => [
                    'selected' => 1,
                    'options' => [0.5, 0.75, 1, 1.25, 1.5, 1.75, 2]
                ],
                'ratio' => '16:9',
                'fullscreen' => [
                    'enabled' => true,
                    'fallback' => true,
                    'iosNative' => false,
                    'container' => null
                ],
                'captions' => [
                    'language' => 'auto',
                    'update' => false
                ],
                'toolbar' => [
                    'seekToLive' => true,
                    'liveEdge' => 5,
                    'hotkeys' => true
                ],
                'keyboard' => [
                    'focused' => true,
                    'global' => false
                ],
                'tooltips' => [
                    'controls' => true,
                    'seek' => true
                ],
                'captions' => [
                    'active' => false,
                    'language' => 'auto',
                    'update' => false
                ],
                'fullscreen' => [
                    'enabled' => true,
                    'container' => null
                ],
                'ratio' => '16:9',
                'autoplay' => false,
                'autopause' => true,
                'seekTime' => 10,
                'volume' => 1,
                'muted' => false,
                'clickToPlay' => true,
                'disableContextMenu' => false,
                'resetOnEnd' => false,
                'hideControls' => true,
                'invertTime' => true,
                'loadSprite' => true,
                'iconPrefix' => 'plyr',
                'iconUrl' => '../assets/images/plyr.svg',
                'blankVideo' => 'https://cdn.plyr.io/blank.mp4',
                'quality' => [
                    'default' => 720,
                    'options' => [1080, 720, 480]
                ]
            ]
        ]);
    }

    /**
     * YouTube configuration
     */
    private function getYouTubeConfig($config) {
        return array_merge($config, [
            'player_type' => 'youtube',
            'options' => [
                'height' => '100%',
                'width' => '100%',
                'videoId' => $this->extractYouTubeId($config['sources'][0]['server_url'] ?? ''),
                'playerVars' => [
                    'autoplay' => 1,
                    'controls' => 1,
                    'rel' => 0,
                    'modestbranding' => 1,
                    'fs' => 1,
                    'cc_load_policy' => 0,
                    'iv_load_policy' => 3,
                    'autohide' => 1,
                    'playsinline' => 1
                ],
                'events' => [
                    'onReady' => 'onPlayerReady',
                    'onStateChange' => 'onPlayerStateChange',
                    'onError' => 'onPlayerError'
                ]
            ]
        ]);
    }

    /**
     * Shaka Player configuration for DASH/DRM
     */
    private function getShakaConfig($config) {
        return array_merge($config, [
            'player_type' => 'shaka',
            'options' => [
                'streaming' => [
                    'retryParameters' => [
                        'maxAttempts' => 5,
                        'baseDelay' => 1000,
                        'backoffFactor' => 2.0,
                        'fuzzFactor' => 0.5,
                        'timeout' => 30000
                    ],
                    'stallEnabled' => true,
                    'stallSkip' => 0.1,
                    'fastStreamingEnabled' => true,
                    'failureCallback' => 'shakaFailed'
                ],
                'drm' => [
                    'servers' => [
                        'com.widevine.alpha' => 'https://widevine-proxy.appspot.com/proxy',
                        'com.microsoft.playready' => 'https://test.playready.microsoft.com/service/rightsmanager/?cfg=&fmt=raw'
                    ],
                    'clearKeys' => [],
                    'advanced' => []
                ],
                'manifest' => [
                    'dash' => [
                        'clockSyncUri' => 'https://storage.googleapis.com/shaka-demo-assets/accurate-timestamps.mpd'
                    ]
                ]
            ]
        ]);
    }

    /**
     * Extract YouTube video ID from URL
     */
    private function extractYouTubeId($url) {
        $patterns = [
            '/youtube\.com\/watch\?v=([a-zA-Z0-9_-]{11})/',
            '/youtube\.com\/embed\/([a-zA-Z0-9_-]{11})/',
            '/youtu\.be\/([a-zA-Z0-9_-]{11})/'
        ];
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $url, $matches)) {
                return $matches[1];
            }
        }
        
        return '';
    }

    /**
     * Generate player HTML
     */
    public function generatePlayerHTML($movie) {
        $config = $this->getPlayerConfig($movie);
        $playerId = 'player-' . $movie['id'];
        
        $html = '<div class="video-player-container" id="' . $playerId . '">';
        
        switch ($config['player_type']) {
            case 'youtube':
                $html .= $this->generateYouTubePlayer($config, $playerId);
                break;
            case 'shaka':
                $html .= $this->generateShakaPlayer($config, $playerId);
                break;
            default:
                $html .= $this->generatePlyrPlayer($config, $playerId);
        }
        
        $html .= '</div>';
        
        // Add player JavaScript
        $html .= $this->generatePlayerScript($config, $playerId);
        
        return $html;
    }

    /**
     * Generate Plyr player HTML
     */
    private function generatePlyrPlayer($config, $playerId) {
        $poster = $config['poster'] ? 'poster="' . htmlspecialchars($config['poster']) . '"' : '';
        
        $html = '<div class="plyr__video-embed" id="' . $playerId . '-video">';
        $html .= '<video ' . $poster . ' controls crossorigin>';
        
        // Add multiple source options
        foreach ($config['sources'] as $source) {
            if ($source['server_type'] === 'direct') {
                $html .= '<source src="' . htmlspecialchars($source['server_url']) . '" type="video/mp4">';
            }
        }
        
        $html .= '</video>';
        $html .= '</div>';
        
        return $html;
    }

    /**
     * Generate YouTube player HTML
     */
    private function generateYouTubePlayer($config, $playerId) {
        $videoId = $config['options']['videoId'];
        
        $html = '<div class="youtube-player" id="' . $playerId . '">';
        $html .= '<iframe ';
        $html .= 'id="' . $playerId . '-iframe" ';
        $html .= 'width="100%" ';
        $html .= 'height="100%" ';
        $html .= 'src="https://www.youtube.com/embed/' . $videoId . '?';
        
        $params = $config['options']['playerVars'];
        $html .= http_build_query($params);
        $html .= '" frameborder="0" ';
        $html .= 'allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" ';
        $html .= 'allowfullscreen>';
        $html .= '</iframe>';
        $html .= '</div>';
        
        return $html;
    }

    /**
     * Generate Shaka player HTML
     */
    private function generateShakaPlayer($config, $playerId) {
        $html = '<video id="' . $playerId . '-video" ';
        $html .= 'width="100%" ';
        $html .= 'height="100%" ';
        $html .= 'controls ';
        $html .= 'poster="' . htmlspecialchars($config['poster']) . '">';
        $html .= '</video>';
        
        return $html;
    }

    /**
     * Generate player initialization script
     */
    private function generatePlayerScript($config, $playerId) {
        $script = '<script>';
        
        switch ($config['player_type']) {
            case 'youtube':
                $script .= $this->generateYouTubeScript($config, $playerId);
                break;
            case 'shaka':
                $script .= $this->generateShakaScript($config, $playerId);
                break;
            default:
                $script .= $this->generatePlyrScript($config, $playerId);
        }
        
        $script .= '</script>';
        
        return $script;
    }

    /**
     * Generate Plyr player script
     */
    private function generatePlyrScript($config, $playerId) {
        $videoId = $playerId . '-video';
        $options = json_encode($config['options']);
        
        return "
            document.addEventListener('DOMContentLoaded', function() {
                const player = new Plyr('#{$videoId}', {$options});
                
                // Player event listeners
                player.on('ready', function(event) {
                    console.log('Plyr player ready');
                });
                
                player.on('error', function(event) {
                    console.error('Plyr error:', event.detail);
                });
                
                // Auto-play with user gesture
                document.addEventListener('click', function() {
                    if (player.state === 'paused') {
                        player.play();
                    }
                }, { once: true });
            });
        ";
    }

    /**
     * Generate YouTube player script
     */
    private function generateYouTubeScript($config, $playerId) {
        return "
            let player;
            
            function onYouTubeIframeAPIReady() {
                player = new YT.Player('{$playerId}-iframe', {
                    events: {
                        'onReady': onPlayerReady,
                        'onStateChange': onPlayerStateChange,
                        'onError': onPlayerError
                    }
                });
            }
            
            function onPlayerReady(event) {
                console.log('YouTube player ready');
                event.target.playVideo();
            }
            
            function onPlayerStateChange(event) {
                if (event.data === YT.PlayerState.ENDED) {
                    console.log('Video ended');
                }
            }
            
            function onPlayerError(event) {
                console.error('YouTube player error:', event.data);
            }
        ";
    }

    /**
     * Generate Shaka player script
     */
    private function generateShakaScript($config, $playerId) {
        $videoId = $playerId . '-video';
        $manifestUrl = $config['sources'][0]['server_url'] ?? '';
        $options = json_encode($config['options']);
        
        return "
            document.addEventListener('DOMContentLoaded', async function() {
                if (!shaka) {
                    console.error('Shaka Player not loaded');
                    return;
                }
                
                shaka.polyfill.installAll();
                
                if (!shaka.Player.isBrowserSupported()) {
                    console.error('Browser not supported for Shaka Player');
                    return;
                }
                
                const video = document.getElementById('{$videoId}');
                const player = new shaka.Player(video);
                
                try {
                    await player.load('{$manifestUrl}');
                    console.log('Shaka player loaded successfully');
                } catch (error) {
                    console.error('Shaka player error:', error);
                }
            });
        ";
    }

    /**
     * Get server status for all sources
     */
    public function getServerStatus($movieId) {
        $sources = $this->getStreamingSources($movieId);
        $status = [];
        
        foreach ($sources as $source) {
            $health = $this->checkServerHealth($source['server_url']);
            $status[] = array_merge($source, $health);
        }
        
        return $status;
    }

    /**
     * Track video analytics
     */
    public function trackVideoView($movieId, $source = null, $duration = 0) {
        try {
            // In a real application, you would store this in a database
            Logger::info('Video view tracked', [
                'movie_id' => $movieId,
                'source' => $source,
                'duration' => $duration,
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
                'ip' => $_SERVER['REMOTE_ADDR'] ?? ''
            ]);
            
            return true;
        } catch (Exception $e) {
            Logger::error('Failed to track video view', [
                'movie_id' => $movieId,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }
}