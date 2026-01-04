<?php
/**
 * Movie Management System
 * Complete CRUD operations for movies with TMDB and YouTube integration
 */

// Include configuration and check authentication
define('MOVIE_PLATFORM', true);
require_once '../includes/config.php';

// Require admin authentication
if (!Security::checkAdminAuth()) {
    header('Location: index.php');
    exit;
}

$db = Database::getInstance();
$tmdbApi = new TMDBApi();
$youtubeApi = new YouTubeApi();

// Handle different actions
$action = $_GET['action'] ?? 'list';
$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validate CSRF token
        if (!Security::validateCSRFToken($_POST['csrf_token'] ?? '')) {
            throw new Exception('Invalid security token');
        }
        
        switch ($action) {
            case 'add':
                handleAddMovie();
                break;
            case 'update':
                handleUpdateMovie();
                break;
            case 'delete':
                handleDeleteMovie();
                break;
            case 'bulk_delete':
                handleBulkDelete();
                break;
            case 'sync_tmdb':
                handleTmdbSync();
                break;
            case 'add_youtube':
                handleAddYouTubeMovie();
                break;
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
        Logger::error('Movie management error', [
            'action' => $action,
            'error' => $e->getMessage()
        ]);
    }
}

// Get movies list with pagination
function getMoviesList($page = 1, $search = '', $genre = '', $year = '') {
    $db = Database::getInstance();
    $limit = 20;
    $offset = ($page - 1) * $limit;
    
    $where = [];
    $params = [];
    
    if (!empty($search)) {
        $where[] = "(title LIKE ? OR original_title LIKE ? OR overview LIKE ?)";
        $searchParam = "%{$search}%";
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
    }
    
    if (!empty($genre)) {
        $where[] = "genres LIKE ?";
        $params[] = "%\"id\":{$genre}%";
    }
    
    if (!empty($year)) {
        $where[] = "YEAR(release_date) = ?";
        $params[] = $year;
    }
    
    $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
    
    // Get total count
    $totalCount = $db->fetch("SELECT COUNT(*) as count FROM movies {$whereClause}", $params);
    
    // Get movies
    $sql = "SELECT * FROM movies {$whereClause} ORDER BY created_at DESC LIMIT {$limit} OFFSET {$offset}";
    $movies = $db->fetchAll($sql, $params);
    
    return [
        'movies' => $movies,
        'total' => $totalCount['count'],
        'pages' => ceil($totalCount['count'] / $limit),
        'current_page' => $page
    ];
}

// Add new movie
function handleAddMovie() {
    global $db, $tmdbApi, $youtubeApi;
    
    $title = Security::sanitizeInput($_POST['title'] ?? '');
    $tmdbId = intval($_POST['tmdb_id'] ?? 0);
    $manualData = $_POST['manual_data'] ?? '';
    
    if (empty($title) && empty($tmdbId)) {
        throw new Exception('Title or TMDB ID is required');
    }
    
    if ($tmdbId > 0) {
        // Fetch from TMDB
        $movieData = $tmdbApi->getMovieDetails($tmdbId);
        $movieId = insertMovieToDatabase($movieData);
        
        Logger::adminActivity(Security::getCurrentAdminId(), 'CREATE', 'movie', $movieId, [
            'tmdb_id' => $tmdbId,
            'title' => $movieData['title']
        ]);
        
        $message = "Movie added successfully from TMDB";
        
    } else {
        // Manual entry
        $movieData = [
            'tmdb_id' => 0,
            'title' => $title,
            'original_title' => Security::sanitizeInput($_POST['original_title'] ?? ''),
            'overview' => Security::sanitizeInput($_POST['overview'] ?? ''),
            'poster_path' => Security::sanitizeInput($_POST['poster_path'] ?? ''),
            'backdrop_path' => Security::sanitizeInput($_POST['backdrop_path'] ?? ''),
            'release_date' => $_POST['release_date'] ?? '',
            'vote_average' => floatval($_POST['vote_average'] ?? 0),
            'vote_count' => intval($_POST['vote_count'] ?? 0),
            'runtime' => intval($_POST['runtime'] ?? 0),
            'genres' => json_encode([]),
            'cast' => json_encode([]),
            'crew' => json_encode([]),
            'trailer_youtube_id' => '',
            'adult' => false,
            'video_format' => 'mp4',
            'language' => 'en'
        ];
        
        $movieId = insertMovieToDatabase($movieData);
        
        Logger::adminActivity(Security::getCurrentAdminId(), 'CREATE', 'movie', $movieId, [
            'title' => $title,
            'manual' => true
        ]);
        
        $message = "Movie added successfully";
    }
}

// Update movie
function handleUpdateMovie() {
    global $db;
    
    $movieId = intval($_POST['movie_id'] ?? 0);
    if ($movieId <= 0) {
        throw new Exception('Invalid movie ID');
    }
    
    $movieData = [
        'title' => Security::sanitizeInput($_POST['title'] ?? ''),
        'original_title' => Security::sanitizeInput($_POST['original_title'] ?? ''),
        'overview' => Security::sanitizeInput($_POST['overview'] ?? ''),
        'poster_path' => Security::sanitizeInput($_POST['poster_path'] ?? ''),
        'backdrop_path' => Security::sanitizeInput($_POST['backdrop_path'] ?? ''),
        'release_date' => $_POST['release_date'] ?? '',
        'vote_average' => floatval($_POST['vote_average'] ?? 0),
        'vote_count' => intval($_POST['vote_count'] ?? 0),
        'runtime' => intval($_POST['runtime'] ?? 0),
        'trailer_youtube_id' => Security::sanitizeInput($_POST['trailer_youtube_id'] ?? ''),
        'video_format' => $_POST['video_format'] ?? 'mp4'
    ];
    
    $sql = "UPDATE movies SET 
        title = ?, original_title = ?, overview = ?, poster_path = ?, backdrop_path = ?,
        release_date = ?, vote_average = ?, vote_count = ?, runtime = ?, 
        trailer_youtube_id = ?, video_format = ?, updated_at = NOW()
        WHERE id = ?";
    
    $params = [
        $movieData['title'], $movieData['original_title'], $movieData['overview'],
        $movieData['poster_path'], $movieData['backdrop_path'], $movieData['release_date'],
        $movieData['vote_average'], $movieData['vote_count'], $movieData['runtime'],
        $movieData['trailer_youtube_id'], $movieData['video_format'], $movieId
    ];
    
    $db->update($sql, $params);
    
    Logger::adminActivity(Security::getCurrentAdminId(), 'UPDATE', 'movie', $movieId, [
        'title' => $movieData['title']
    ]);
    
    $message = "Movie updated successfully";
}

// Delete movie
function handleDeleteMovie() {
    global $db;
    
    $movieId = intval($_POST['movie_id'] ?? 0);
    if ($movieId <= 0) {
        throw new Exception('Invalid movie ID');
    }
    
    // Get movie info for logging
    $movie = $db->fetch("SELECT title FROM movies WHERE id = ?", [$movieId]);
    
    // Delete movie and related streaming sources
    $db->delete("DELETE FROM streaming_sources WHERE movie_id = ?", [$movieId]);
    $db->delete("DELETE FROM movies WHERE id = ?", [$movieId]);
    
    Logger::adminActivity(Security::getCurrentAdminId(), 'DELETE', 'movie', $movieId, [
        'title' => $movie['title'] ?? 'Unknown'
    ]);
    
    $message = "Movie deleted successfully";
}

// Bulk delete movies
function handleBulkDelete() {
    global $db;
    
    $movieIds = $_POST['movie_ids'] ?? [];
    if (empty($movieIds)) {
        throw new Exception('No movies selected');
    }
    
    $deletedCount = 0;
    foreach ($movieIds as $movieId) {
        $movieId = intval($movieId);
        if ($movieId > 0) {
            $movie = $db->fetch("SELECT title FROM movies WHERE id = ?", [$movieId]);
            $db->delete("DELETE FROM streaming_sources WHERE movie_id = ?", [$movieId]);
            $db->delete("DELETE FROM movies WHERE id = ?", [$movieId]);
            
            Logger::adminActivity(Security::getCurrentAdminId(), 'DELETE', 'movie', $movieId, [
                'title' => $movie['title'] ?? 'Unknown',
                'bulk' => true
            ]);
            
            $deletedCount++;
        }
    }
    
    $message = "{$deletedCount} movies deleted successfully";
}

// TMDB sync
function handleTmdbSync() {
    global $tmdbApi;
    
    $tmdbIds = explode("\n", $_POST['tmdb_ids'] ?? '');
    $tmdbIds = array_filter(array_map('trim', $tmdbIds));
    
    if (empty($tmdbIds)) {
        throw new Exception('No TMDB IDs provided');
    }
    
    $results = $tmdbApi->bulkImport($tmdbIds);
    
    $message = "Sync completed: {$results['success']} successful, {$results['failed']} failed";
    if (!empty($results['errors'])) {
        $error = "Errors: " . implode(", ", $results['errors']);
    }
}

// Add YouTube movie
function handleAddYouTubeMovie() {
    global $db, $youtubeApi;
    
    $youtubeId = Security::sanitizeInput($_POST['youtube_id'] ?? '');
    $title = Security::sanitizeInput($_POST['title'] ?? '');
    
    if (empty($youtubeId) || empty($title)) {
        throw new Exception('YouTube ID and title are required');
    }
    
    // Get YouTube video details
    $videoDetails = $youtubeApi->getVideoDetails($youtubeId);
    
    // Check if movie already exists
    $existing = $db->fetch("SELECT id FROM movies WHERE trailer_youtube_id = ?", [$youtubeId]);
    if ($existing) {
        throw new Exception('Movie with this YouTube video already exists');
    }
    
    // Create movie entry
    $movieData = [
        'tmdb_id' => 0,
        'title' => $title,
        'original_title' => $title,
        'overview' => Security::sanitizeInput($videoDetails['description'] ?? ''),
        'poster_path' => $videoDetails['thumbnail']['high'] ?? '',
        'backdrop_path' => $videoDetails['thumbnail']['high'] ?? '',
        'release_date' => null,
        'vote_average' => 0,
        'vote_count' => $videoDetails['view_count'] ?? 0,
        'runtime' => intval($videoDetails['duration'] ?? 0),
        'genres' => json_encode([]),
        'cast' => json_encode([]),
        'crew' => json_encode([]),
        'trailer_youtube_id' => $youtubeId,
        'adult' => false,
        'video_format' => 'youtube',
        'language' => 'en'
    ];
    
    $movieId = insertMovieToDatabase($movieData);
    
    Logger::adminActivity(Security::getCurrentAdminId(), 'CREATE', 'movie', $movieId, [
        'title' => $title,
        'youtube_id' => $youtubeId
    ]);
    
    $message = "YouTube movie added successfully";
}

// Insert movie to database
function insertMovieToDatabase($movieData) {
    global $db;
    
    $sql = "INSERT INTO movies (
        tmdb_id, title, original_title, overview, poster_path, backdrop_path,
        release_date, vote_average, vote_count, popularity, runtime, status,
        genres, cast, crew, trailer_youtube_id, imdb_id, adult, video_format,
        duration, language
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $params = [
        $movieData['tmdb_id'], $movieData['title'], $movieData['original_title'],
        $movieData['overview'], $movieData['poster_path'], $movieData['backdrop_path'],
        $movieData['release_date'] ?: null, $movieData['vote_average'], $movieData['vote_count'],
        $movieData['popularity'] ?? 0, $movieData['runtime'], $movieData['status'] ?? 'released',
        $movieData['genres'] ?? '', $movieData['cast'] ?? '', $movieData['crew'] ?? '',
        $movieData['trailer_youtube_id'] ?? '', $movieData['imdb_id'] ?? '',
        $movieData['adult'], $movieData['video_format'], $movieData['runtime'] * 60,
        $movieData['language'] ?? 'en'
    ];
    
    return $db->insert($sql, $params);
}

// Get movie for editing
function getMovieForEdit($movieId) {
    global $db;
    return $db->fetch("SELECT * FROM movies WHERE id = ?", [$movieId]);
}

// Get available genres for filtering
function getGenres() {
    try {
        $tmdbApi = new TMDBApi();
        $genresData = $tmdbApi->getGenres();
        return $genresData['genres'] ?? [];
    } catch (Exception $e) {
        return [];
    }
}

// Get years for filtering
function getYears() {
    global $db;
    $years = $db->fetchAll("SELECT DISTINCT YEAR(release_date) as year FROM movies WHERE release_date IS NOT NULL ORDER BY year DESC");
    return array_column($years, 'year');
}

// Initialize variables
$page = intval($_GET['page'] ?? 1);
$search = $_GET['search'] ?? '';
$genre = $_GET['genre'] ?? '';
$year = $_GET['year'] ?? '';

// Generate CSRF token
$csrfToken = Security::generateCSRFToken();
?>