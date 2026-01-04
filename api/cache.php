<?php
/**
 * API Cache Management
 * Handles caching for API responses to improve performance and reduce API calls
 */

class APICache {
    private $db;
    private $defaultTtl;

    public function __construct() {
        $this->db = Database::getInstance();
        $this->defaultTtl = CACHE_EXPIRY;
    }

    /**
     * Get cached data
     */
    public function get($key) {
        try {
            $cache = $this->db->fetch("SELECT cache_data FROM api_cache WHERE cache_key = ? AND expires_at > NOW()", [$key]);
            
            if (!$cache) {
                return null;
            }
            
            $data = json_decode($cache['cache_data'], true);
            
            if (json_last_error() === JSON_ERROR_NONE) {
                return $data;
            }
            
            // If JSON decode fails, try raw data
            return $cache['cache_data'];
            
        } catch (Exception $e) {
            Logger::error('Cache get error', ['key' => $key, 'error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Set cache data
     */
    public function set($key, $data, $ttl = null) {
        try {
            if ($ttl === null) {
                $ttl = $this->defaultTtl;
            }
            
            // Delete existing cache entry
            $this->db->update("DELETE FROM api_cache WHERE cache_key = ?", [$key]);
            
            // Prepare cache data
            $cacheData = is_string($data) ? $data : json_encode($data);
            
            // Insert new cache entry
            $sql = "INSERT INTO api_cache (cache_key, cache_data, cache_type, expires_at) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL ? SECOND))";
            $params = [$key, $cacheData, $this->getCacheType($key), $ttl];
            
            $this->db->insert($sql, $params);
            
            Logger::debug('Cache set', ['key' => $key, 'ttl' => $ttl]);
            return true;
            
        } catch (Exception $e) {
            Logger::error('Cache set error', ['key' => $key, 'error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * Delete cache entry
     */
    public function delete($key) {
        try {
            return $this->db->update("DELETE FROM api_cache WHERE cache_key = ?", [$key]) > 0;
        } catch (Exception $e) {
            Logger::error('Cache delete error', ['key' => $key, 'error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * Clear expired cache entries
     */
    public function clearExpired() {
        try {
            $deleted = $this->db->update("DELETE FROM api_cache WHERE expires_at <= NOW()");
            
            if ($deleted > 0) {
                Logger::info('Expired cache cleared', ['deleted' => $deleted]);
            }
            
            return $deleted;
        } catch (Exception $e) {
            Logger::error('Cache clear error', ['error' => $e->getMessage()]);
            return 0;
        }
    }

    /**
     * Clear all cache entries of a specific type
     */
    public function clearByType($cacheType) {
        try {
            $deleted = $this->db->update("DELETE FROM api_cache WHERE cache_type = ?", [$cacheType]);
            
            Logger::info('Cache cleared by type', ['type' => $cacheType, 'deleted' => $deleted]);
            return $deleted;
        } catch (Exception $e) {
            Logger::error('Cache clear by type error', ['type' => $cacheType, 'error' => $e->getMessage()]);
            return 0;
        }
    }

    /**
     * Get cache statistics
     */
    public function getStats() {
        try {
            $stats = [];
            
            // Total cache entries
            $total = $this->db->fetch("SELECT COUNT(*) as count FROM api_cache");
            $stats['total_entries'] = $total['count'];
            
            // Active entries
            $active = $this->db->fetch("SELECT COUNT(*) as count FROM api_cache WHERE expires_at > NOW()");
            $stats['active_entries'] = $active['count'];
            
            // Expired entries
            $expired = $this->db->fetch("SELECT COUNT(*) as count FROM api_cache WHERE expires_at <= NOW()");
            $stats['expired_entries'] = $expired['count'];
            
            // By cache type
            $byType = $this->db->fetchAll("SELECT cache_type, COUNT(*) as count FROM api_cache WHERE expires_at > NOW() GROUP BY cache_type");
            $stats['by_type'] = [];
            foreach ($byType as $type) {
                $stats['by_type'][$type['cache_type']] = $type['count'];
            }
            
            // Cache size
            $size = $this->db->fetch("SELECT SUM(LENGTH(cache_data)) as size FROM api_cache WHERE expires_at > NOW()");
            $stats['total_size'] = $size['size'] ?? 0;
            
            return $stats;
            
        } catch (Exception $e) {
            Logger::error('Cache stats error', ['error' => $e->getMessage()]);
            return [];
        }
    }

    /**
     * Get cache type from key
     */
    private function getCacheType($key) {
        if (strpos($key, 'tmdb_') === 0) {
            return 'tmdb';
        } elseif (strpos($key, 'youtube_') === 0) {
            return 'youtube';
        } elseif (strpos($key, 'search_') === 0) {
            return 'search';
        } else {
            return 'other';
        }
    }

    /**
     * Clean old cache entries
     */
    public function cleanOld($days = 30) {
        try {
            $cutoff = date('Y-m-d H:i:s', strtotime("-{$days} days"));
            
            // Delete expired entries older than specified days
            $deleted = $this->db->update("DELETE FROM api_cache WHERE expires_at <= ? OR created_at <= ?", [$cutoff, $cutoff]);
            
            Logger::info('Old cache cleaned', ['days' => $days, 'deleted' => $deleted]);
            return $deleted;
            
        } catch (Exception $e) {
            Logger::error('Cache clean old error', ['days' => $days, 'error' => $e->getMessage()]);
            return 0;
        }
    }

    /**
     * Optimize cache table
     */
    public function optimize() {
        try {
            $this->db->execute("OPTIMIZE TABLE api_cache");
            Logger::info('Cache table optimized');
            return true;
        } catch (Exception $e) {
            Logger::error('Cache optimize error', ['error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * Warm up cache with popular data
     */
    public function warmUp() {
        try {
            Logger::info('Starting cache warm-up');
            
            // Get popular movies
            $tmdbApi = new TMDBApi();
            $popularMovies = $tmdbApi->getPopularMovies(1);
            
            // Cache popular movies data
            foreach (array_slice($popularMovies['movies'], 0, 10) as $movie) {
                try {
                    $tmdbApi->getMovieDetails($movie['tmdb_id']);
                } catch (Exception $e) {
                    Logger::warning('Cache warm-up failed for movie', [
                        'tmdb_id' => $movie['tmdb_id'],
                        'error' => $e->getMessage()
                    ]);
                }
            }
            
            // Cache genres
            try {
                $tmdbApi->getGenres();
            } catch (Exception $e) {
                Logger::warning('Cache warm-up failed for genres', ['error' => $e->getMessage()]);
            }
            
            Logger::info('Cache warm-up completed');
            return true;
            
        } catch (Exception $e) {
            Logger::error('Cache warm-up error', ['error' => $e->getMessage()]);
            return false;
        }
    }
}