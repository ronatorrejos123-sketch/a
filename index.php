<?php
/**
 * Main Frontend Index Page
 * Displays movies with search, filtering, and video player integration
 */

// Include configuration and initialization
define('MOVIE_PLATFORM', true);
require_once 'includes/config.php';

// Initialize database and player
$db = Database::getInstance();
$videoPlayer = new VideoPlayer();

// Get movies list with pagination
$page = intval($_GET['page'] ?? 1);
$search = $_GET['search'] ?? '';
$genre = $_GET['genre'] ?? '';
$year = $_GET['year'] ?? '';
$featured = isset($_GET['featured']);

// Build query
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

if ($featured) {
    $where[] = "vote_average >= 8.0";
}

$whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Pagination
$limit = 20;
$offset = ($page - 1) * $limit;

// Get total count
$totalCount = $db->fetch("SELECT COUNT(*) as count FROM movies {$whereClause}", $params);

// Get movies
$sql = "SELECT * FROM movies {$whereClause} ORDER BY 
    CASE WHEN featured = 1 THEN 1 ELSE 2 END,
    popularity DESC, 
    vote_average DESC, 
    created_at DESC 
    LIMIT {$limit} OFFSET {$offset}";
$movies = $db->fetchAll($sql, $params);

// Get genres for filtering
try {
    $tmdbApi = new TMDBApi();
    $genresData = $tmdbApi->getGenres();
    $genres = $genresData['genres'] ?? [];
} catch (Exception $e) {
    $genres = [];
}

// Get years for filtering
$years = $db->fetchAll("SELECT DISTINCT YEAR(release_date) as year FROM movies WHERE release_date IS NOT NULL ORDER BY year DESC LIMIT 20");

// Get featured movies
$featuredMovies = $db->fetchAll("SELECT * FROM movies WHERE vote_average >= 8.5 ORDER BY vote_average DESC, popularity DESC LIMIT 6");

// Get statistics
$stats = [
    'total_movies' => $db->getTableCount('movies'),
    'total_ratings' => $db->fetch("SELECT SUM(vote_count) as total FROM movies")['total'] ?? 0,
    'avg_rating' => $db->fetch("SELECT AVG(vote_average) as avg FROM movies WHERE vote_average > 0")['avg'] ?? 0
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo !empty($search) ? htmlspecialchars($search) . ' - ' : ''; ?>Movie Streaming Platform</title>
    <meta name="description" content="Watch your favorite movies online. Stream high-quality movies with multiple server options and multiple video players.">
    
    <!-- PWA Meta Tags -->
    <meta name="theme-color" content="#000000">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Movie Platform">
    <link rel="manifest" href="/pwa/manifest.json">
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- CSS -->
    <link rel="stylesheet" href="/assets/css/main.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Plyr CSS -->
    <link rel="stylesheet" href="https://cdn.plyr.io/3.7.8/plyr.css">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="/assets/icons/favicon.ico">
    <link rel="apple-touch-icon" href="/assets/icons/icon-192x192.png">
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <a href="/">
                        <i class="fas fa-film"></i>
                        <span>Movie Platform</span>
                    </a>
                </div>
                
                <nav class="nav">
                    <a href="/" class="nav-link active">Home</a>
                    <a href="/?featured=1" class="nav-link">Featured</a>
                    <a href="/movies.php" class="nav-link">All Movies</a>
                </nav>
                
                <div class="header-actions">
                    <button class="search-toggle" id="searchToggle">
                        <i class="fas fa-search"></i>
                    </button>
                    <button class="menu-toggle" id="menuToggle">
                        <i class="fas fa-bars"></i>
                    </button>
                </div>
            </div>
            
            <!-- Search Bar -->
            <div class="search-bar" id="searchBar">
                <form method="GET" class="search-form">
                    <div class="search-input-group">
                        <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                               placeholder="Search movies..." class="search-input">
                        <button type="submit" class="search-btn">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="main">
        <div class="container">
            <!-- Hero Section -->
            <?php if (empty($search) && !$featured && $page == 1): ?>
                <section class="hero">
                    <div class="hero-content">
                        <h1 class="hero-title">Watch Movies Online</h1>
                        <p class="hero-subtitle">Stream your favorite movies with multiple server options and high-quality video players</p>
                        <div class="hero-stats">
                            <div class="stat">
                                <span class="stat-number"><?php echo number_format($stats['total_movies']); ?></span>
                                <span class="stat-label">Movies</span>
                            </div>
                            <div class="stat">
                                <span class="stat-number"><?php echo number_format($stats['avg_rating'], 1); ?></span>
                                <span class="stat-label">Avg Rating</span>
                            </div>
                            <div class="stat">
                                <span class="stat-number"><?php echo number_format($stats['total_ratings']); ?></span>
                                <span class="stat-label">Reviews</span>
                            </div>
                        </div>
                    </div>
                    <?php if (!empty($featuredMovies)): ?>
                        <div class="hero-featured">
                            <h3>Featured Movies</h3>
                            <div class="featured-grid">
                                <?php foreach (array_slice($featuredMovies, 0, 3) as $movie): ?>
                                    <a href="/movie.php?id=<?php echo $movie['id']; ?>" class="featured-card">
                                        <img src="<?php echo htmlspecialchars($movie['poster_path']); ?>" 
                                             alt="<?php echo htmlspecialchars($movie['title']); ?>" loading="lazy">
                                        <div class="featured-overlay">
                                            <h4><?php echo htmlspecialchars($movie['title']); ?></h4>
                                            <div class="featured-rating">
                                                <i class="fas fa-star"></i>
                                                <?php echo number_format($movie['vote_average'], 1); ?>
                                            </div>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endif; ?>

            <!-- Filters -->
            <section class="filters">
                <div class="filters-content">
                    <h2 class="section-title">
                        <?php echo !empty($search) ? 'Search Results' : ($featured ? 'Featured Movies' : 'All Movies'); ?>
                        <span class="count">(<?php echo number_format($totalCount['count']); ?>)</span>
                    </h2>
                    
                    <div class="filter-controls">
                        <form method="GET" class="filter-form">
                            <?php if (!empty($search)): ?>
                                <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                            <?php endif; ?>
                            <?php if ($featured): ?>
                                <input type="hidden" name="featured" value="1">
                            <?php endif; ?>
                            
                            <div class="filter-group">
                                <select name="genre" class="filter-select" onchange="this.form.submit()">
                                    <option value="">All Genres</option>
                                    <?php foreach ($genres as $genreOption): ?>
                                        <option value="<?php echo $genreOption['id']; ?>" 
                                                <?php echo $genre == $genreOption['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($genreOption['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="filter-group">
                                <select name="year" class="filter-select" onchange="this.form.submit()">
                                    <option value="">All Years</option>
                                    <?php foreach ($years as $yearOption): ?>
                                        <option value="<?php echo $yearOption['year']; ?>" 
                                                <?php echo $year == $yearOption['year'] ? 'selected' : ''; ?>>
                                            <?php echo $yearOption['year']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="filter-group">
                                <select name="sort" class="filter-select" onchange="this.form.submit()">
                                    <option value="popularity">Most Popular</option>
                                    <option value="rating">Highest Rated</option>
                                    <option value="newest">Newest</option>
                                    <option value="oldest">Oldest</option>
                                </select>
                            </div>
                        </form>
                    </div>
                </div>
            </section>

            <!-- Movies Grid -->
            <section class="movies-section">
                <?php if (empty($movies)): ?>
                    <div class="no-results">
                        <div class="no-results-content">
                            <i class="fas fa-film"></i>
                            <h3>No movies found</h3>
                            <p>Try adjusting your search criteria or browse our <a href="/">featured movies</a></p>
                            <a href="/" class="btn btn-primary">Browse Movies</a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="movies-grid" id="moviesGrid">
                        <?php foreach ($movies as $movie): ?>
                            <div class="movie-card" data-movie-id="<?php echo $movie['id']; ?>">
                                <div class="movie-poster">
                                    <?php if ($movie['poster_path']): ?>
                                        <img src="<?php echo htmlspecialchars($movie['poster_path']); ?>" 
                                             alt="<?php echo htmlspecialchars($movie['title']); ?>" 
                                             loading="lazy">
                                    <?php else: ?>
                                        <div class="no-poster">
                                            <i class="fas fa-film"></i>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="movie-overlay">
                                        <div class="movie-rating">
                                            <?php if ($movie['vote_average'] > 0): ?>
                                                <i class="fas fa-star"></i>
                                                <?php echo number_format($movie['vote_average'], 1); ?>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="movie-actions">
                                            <a href="/movie.php?id=<?php echo $movie['id']; ?>" 
                                               class="btn btn-primary play-btn" title="Watch Now">
                                                <i class="fas fa-play"></i>
                                            </a>
                                            <button class="btn btn-secondary info-btn" 
                                                    onclick="showMovieInfo(<?php echo $movie['id']; ?>)" 
                                                    title="More Info">
                                                <i class="fas fa-info-circle"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="movie-info">
                                    <h3 class="movie-title">
                                        <a href="/movie.php?id=<?php echo $movie['id']; ?>">
                                            <?php echo htmlspecialchars($movie['title']); ?>
                                        </a>
                                    </h3>
                                    
                                    <?php if ($movie['original_title'] !== $movie['title']): ?>
                                        <p class="movie-original-title">
                                            <?php echo htmlspecialchars($movie['original_title']); ?>
                                        </p>
                                    <?php endif; ?>
                                    
                                    <div class="movie-meta">
                                        <?php if ($movie['release_date']): ?>
                                            <span class="movie-year">
                                                <?php echo date('Y', strtotime($movie['release_date'])); ?>
                                            </span>
                                        <?php endif; ?>
                                        
                                        <?php if ($movie['runtime'] > 0): ?>
                                            <span class="movie-runtime">
                                                <?php echo Utils::formatDuration($movie['runtime'] * 60); ?>
                                            </span>
                                        <?php endif; ?>
                                        
                                        <span class="movie-format">
                                            <?php echo strtoupper($movie['video_format']); ?>
                                        </span>
                                    </div>
                                    
                                    <div class="movie-overview">
                                        <?php echo Utils::truncateText($movie['overview'], 100); ?>
                                    </div>
                                    
                                    <div class="movie-footer">
                                        <div class="movie-stats">
                                            <?php if ($movie['vote_count'] > 0): ?>
                                                <span class="vote-count">
                                                    <i class="fas fa-thumbs-up"></i>
                                                    <?php echo number_format($movie['vote_count']); ?>
                                                </span>
                                            <?php endif; ?>
                                            
                                            <?php if ($movie['tmdb_id'] > 0): ?>
                                                <span class="tmdb-badge" title="From TMDB">
                                                    TMDB
                                                </span>
                                            <?php endif; ?>
                                            
                                            <?php if ($movie['trailer_youtube_id']): ?>
                                                <span class="youtube-badge" title="YouTube Trailer">
                                                    <i class="fab fa-youtube"></i>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <span class="movie-date">
                                            <?php echo Utils::getRelativeTime($movie['created_at']); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Load More Button -->
                    <?php if ($totalCount['count'] > ($page * $limit)): ?>
                        <div class="load-more-container">
                            <button class="btn btn-outline load-more-btn" onclick="loadMoreMovies()">
                                <i class="fas fa-plus"></i>
                                Load More Movies
                            </button>
                        </div>
                    <?php endif; ?>

                    <!-- Pagination -->
                    <?php if ($totalCount['count'] > $limit): ?>
                        <div class="pagination">
                            <?php
                            $paginationParams = [];
                            if ($search) $paginationParams['search'] = $search;
                            if ($genre) $paginationParams['genre'] = $genre;
                            if ($year) $paginationParams['year'] = $year;
                            if ($featured) $paginationParams['featured'] = '1';
                            
                            $totalPages = ceil($totalCount['count'] / $limit);
                            echo Utils::generatePagination($page, $totalPages, '/', $paginationParams);
                            ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
        </div>
    </main>

    <!-- Movie Info Modal -->
    <div id="movieModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle">Movie Details</h3>
                <button class="modal-close" onclick="closeMovieModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body" id="modalBody">
                <!-- Movie details will be loaded here -->
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h4>Movie Platform</h4>
                    <p>Your ultimate destination for streaming movies online with multiple server options and high-quality video players.</p>
                </div>
                
                <div class="footer-section">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="/">Home</a></li>
                        <li><a href="/?featured=1">Featured</a></li>
                        <li><a href="/movies.php">All Movies</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4>Features</h4>
                    <ul>
                        <li>Multiple Video Players</li>
                        <li>Multiple Streaming Servers</li>
                        <li>TMDB Integration</li>
                        <li>YouTube Integration</li>
                        <li>Progressive Web App</li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4>Connect</h4>
                    <div class="social-links">
                        <a href="#" class="social-link"><i class="fab fa-facebook"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-youtube"></i></a>
                    </div>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> Movie Platform. Built with PHP, MySQL, and modern web technologies.</p>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="https://cdn.plyr.io/3.7.8/plyr.polyfilled.js"></script>
    <script src="/assets/js/main.js"></script>
    
    <!-- Service Worker Registration -->
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function() {
                navigator.serviceWorker.register('/pwa/service-worker.js')
                    .then(function(registration) {
                        console.log('ServiceWorker registration successful');
                    })
                    .catch(function(err) {
                        console.log('ServiceWorker registration failed');
                    });
            });
        }
    </script>
</body>
</html>