<?php
/**
 * TMDB API Proxy
 * Handles TMDB API requests with caching and security
 */

define('MOVIE_PLATFORM', true);
require_once '../includes/config.php';

// Set content type
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

try {
    $tmdbApi = new TMDBApi();
    $action = $_GET['action'] ?? '';
    $id = $_GET['id'] ?? '';
    
    switch ($action) {
        case 'movie':
            if (empty($id)) {
                throw new Exception('Movie ID is required');
            }
            $movie = $tmdbApi->getMovieDetails($id);
            echo json_encode(['success' => true, 'data' => $movie]);
            break;
            
        case 'search':
            $query = $_GET['q'] ?? '';
            $page = intval($_GET['page'] ?? 1);
            
            if (empty($query)) {
                throw new Exception('Search query is required');
            }
            
            $results = $tmdbApi->searchMovies($query, $page);
            echo json_encode(['success' => true, 'data' => $results]);
            break;
            
        case 'popular':
            $page = intval($_GET['page'] ?? 1);
            $results = $tmdbApi->getPopularMovies($page);
            echo json_encode(['success' => true, 'data' => $results]);
            break;
            
        case 'top_rated':
            $page = intval($_GET['page'] ?? 1);
            $results = $tmdbApi->getTopRatedMovies($page);
            echo json_encode(['success' => true, 'data' => $results]);
            break;
            
        case 'upcoming':
            $page = intval($_GET['page'] ?? 1);
            $results = $tmdbApi->getUpcomingMovies($page);
            echo json_encode(['success' => true, 'data' => $results]);
            break;
            
        case 'genres':
            $genres = $tmdbApi->getGenres();
            echo json_encode(['success' => true, 'data' => $genres]);
            break;
            
        case 'recommendations':
            if (empty($id)) {
                throw new Exception('Movie ID is required');
            }
            $page = intval($_GET['page'] ?? 1);
            $results = $tmdbApi->getMovieRecommendations($id, $page);
            echo json_encode(['success' => true, 'data' => $results]);
            break;
            
        default:
            throw new Exception('Invalid action');
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
    
    Logger::warning('TMDB API proxy error', [
        'action' => $action ?? '',
        'error' => $e->getMessage()
    ]);
}