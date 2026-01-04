<?php
/**
 * Admin Dashboard
 * Main admin panel with movie management and system overview
 */

// Include configuration and check authentication
define('MOVIE_PLATFORM', true);
require_once '../includes/config.php';

// Require admin authentication
if (!Security::checkAdminAuth()) {
    header('Location: index.php');
    exit;
}

// Get dashboard statistics
$db = Database::getInstance();

// Get movie statistics
$movieStats = $db->fetch("
    SELECT 
        COUNT(*) as total_movies,
        COUNT(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) as recent_movies,
        AVG(vote_average) as avg_rating,
        COUNT(CASE WHEN vote_average >= 8.0 THEN 1 END) as highly_rated
    FROM movies
");

// Get streaming server statistics
$serverStats = $db->fetch("
    SELECT 
        COUNT(*) as total_servers,
        COUNT(CASE WHEN is_active = 1 THEN 1 END) as active_servers,
        COUNT(CASE WHEN is_working = 1 THEN 1 END) as working_servers
    FROM streaming_sources
");

// Get recent admin activities
$recentActivities = $db->fetchAll("
    SELECT al.*, au.username 
    FROM admin_logs al
    JOIN admin_users au ON al.admin_id = au.id
    ORDER BY al.created_at DESC
    LIMIT 10
");

// Get system information
$systemInfo = [
    'php_version' => PHP_VERSION,
    'mysql_version' => $db->fetch("SELECT VERSION() as version")['version'] ?? 'Unknown',
    'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
    'disk_space' => disk_free_space('.') ? round(disk_free_space('.') / (1024*1024*1024), 2) . ' GB' : 'Unknown',
    'upload_max_filesize' => ini_get('upload_max_filesize'),
    'max_execution_time' => ini_get('max_execution_time') . 's'
];

// Handle logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    Security::adminLogout();
    header('Location: index.php');
    exit;
}

// Generate CSRF token for forms
$csrfToken = Security::generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Movie Streaming Platform</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="admin-layout">
        <!-- Sidebar -->
        <nav class="sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-film"></i> Movie Platform</h2>
                <p>Admin Panel</p>
            </div>
            
            <ul class="sidebar-menu">
                <li class="active">
                    <a href="dashboard.php">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                </li>
                <li>
                    <a href="movies.php">
                        <i class="fas fa-video"></i> Movies
                    </a>
                </li>
                <li>
                    <a href="movies.php?action=add">
                        <i class="fas fa-plus"></i> Add Movie
                    </a>
                </li>
                <li>
                    <a href="movies.php?action=bulk_import">
                        <i class="fas fa-download"></i> Bulk Import
                    </a>
                </li>
                <li>
                    <a href="streaming.php">
                        <i class="fas fa-server"></i> Streaming Servers
                    </a>
                </li>
                <li>
                    <a href="tmdb_sync.php">
                        <i class="fas fa-sync"></i> TMDB Sync
                    </a>
                </li>
                <li>
                    <a href="youtube_sync.php">
                        <i class="fab fa-youtube"></i> YouTube Sync
                    </a>
                </li>
                <li>
                    <a href="cache.php">
                        <i class="fas fa-database"></i> Cache Management
                    </a>
                </li>
                <li>
                    <a href="logs.php">
                        <i class="fas fa-list"></i> Activity Logs
                    </a>
                </li>
                <li>
                    <a href="settings.php">
                        <i class="fas fa-cog"></i> Settings
                    </a>
                </li>
            </ul>
            
            <div class="sidebar-footer">
                <div class="admin-info">
                    <i class="fas fa-user"></i>
                    <span><?php echo htmlspecialchars($_SESSION['admin_username']); ?></span>
                </div>
                <a href="?action=logout" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </nav>

        <!-- Main Content -->
        <main class="main-content">
            <header class="content-header">
                <h1><i class="fas fa-tachometer-alt"></i> Dashboard</h1>
                <div class="header-actions">
                    <button onclick="location.reload()" class="btn btn-secondary">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                    <a href="movies.php?action=add" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add Movie
                    </a>
                </div>
            </header>

            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-video"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo number_format($movieStats['total_movies'] ?? 0); ?></h3>
                        <p>Total Movies</p>
                        <span class="stat-subtitle">
                            +<?php echo number_format($movieStats['recent_movies'] ?? 0); ?> this month
                        </span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-star"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo number_format($movieStats['avg_rating'] ?? 0, 1); ?></h3>
                        <p>Average Rating</p>
                        <span class="stat-subtitle">
                            <?php echo number_format($movieStats['highly_rated'] ?? 0); ?> highly rated
                        </span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-server"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo number_format($serverStats['total_servers'] ?? 0); ?></h3>
                        <p>Streaming Servers</p>
                        <span class="stat-subtitle">
                            <?php echo number_format($serverStats['active_servers'] ?? 0); ?> active
                        </span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo number_format($serverStats['working_servers'] ?? 0); ?></h3>
                        <p>Working Servers</p>
                        <span class="stat-subtitle">
                            Health: <?php echo $serverStats['total_servers'] > 0 ? round(($serverStats['working_servers'] / $serverStats['total_servers']) * 100) : 0; ?>%
                        </span>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="quick-actions">
                <h2><i class="fas fa-bolt"></i> Quick Actions</h2>
                <div class="action-buttons">
                    <a href="movies.php?action=add" class="action-btn">
                        <i class="fas fa-plus-circle"></i>
                        <span>Add New Movie</span>
                    </a>
                    <a href="tmdb_sync.php" class="action-btn">
                        <i class="fas fa-sync"></i>
                        <span>Sync TMDB</span>
                    </a>
                    <a href="youtube_sync.php" class="action-btn">
                        <i class="fab fa-youtube"></i>
                        <span>YouTube Sync</span>
                    </a>
                    <a href="streaming.php" class="action-btn">
                        <i class="fas fa-server"></i>
                        <span>Manage Servers</span>
                    </a>
                    <a href="cache.php?action=clear" class="action-btn">
                        <i class="fas fa-trash"></i>
                        <span>Clear Cache</span>
                    </a>
                    <a href="movies.php?action=bulk_import" class="action-btn">
                        <i class="fas fa-download"></i>
                        <span>Bulk Import</span>
                    </a>
                </div>
            </div>

            <div class="content-grid">
                <!-- Recent Activity -->
                <div class="content-card">
                    <div class="card-header">
                        <h3><i class="fas fa-clock"></i> Recent Activity</h3>
                        <a href="logs.php" class="btn btn-sm btn-outline">View All</a>
                    </div>
                    <div class="card-content">
                        <?php if (empty($recentActivities)): ?>
                            <p class="no-data">No recent activity</p>
                        <?php else: ?>
                            <div class="activity-list">
                                <?php foreach ($recentActivities as $activity): ?>
                                    <div class="activity-item">
                                        <div class="activity-icon">
                                            <i class="fas fa-<?php echo getActivityIcon($activity['action']); ?>"></i>
                                        </div>
                                        <div class="activity-content">
                                            <p class="activity-title">
                                                <strong><?php echo htmlspecialchars($activity['username']); ?></strong>
                                                <?php echo htmlspecialchars($activity['action']); ?>
                                                <?php if ($activity['target_type']): ?>
                                                    <?php echo htmlspecialchars($activity['target_type']); ?>
                                                <?php endif; ?>
                                            </p>
                                            <span class="activity-time">
                                                <?php echo Utils::getRelativeTime($activity['created_at']); ?>
                                            </span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- System Information -->
                <div class="content-card">
                    <div class="card-header">
                        <h3><i class="fas fa-info-circle"></i> System Information</h3>
                    </div>
                    <div class="card-content">
                        <div class="info-grid">
                            <div class="info-item">
                                <span class="info-label">PHP Version:</span>
                                <span class="info-value"><?php echo htmlspecialchars($systemInfo['php_version']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">MySQL Version:</span>
                                <span class="info-value"><?php echo htmlspecialchars($systemInfo['mysql_version']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Server:</span>
                                <span class="info-value"><?php echo htmlspecialchars($systemInfo['server_software']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Disk Space:</span>
                                <span class="info-value"><?php echo htmlspecialchars($systemInfo['disk_space']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Upload Max:</span>
                                <span class="info-value"><?php echo htmlspecialchars($systemInfo['upload_max_filesize']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Exec Time:</span>
                                <span class="info-value"><?php echo htmlspecialchars($systemInfo['max_execution_time']); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Auto-refresh dashboard every 5 minutes
        setInterval(function() {
            location.reload();
        }, 300000);

        // Show loading state for action buttons
        document.querySelectorAll('.action-btn, .btn').forEach(btn => {
            btn.addEventListener('click', function() {
                this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
            });
        });
    </script>
</body>
</html>

<?php
function getActivityIcon($action) {
    $icons = [
        'LOGIN' => 'sign-in-alt',
        'LOGOUT' => 'sign-out-alt',
        'CREATE' => 'plus',
        'UPDATE' => 'edit',
        'DELETE' => 'trash',
        'SYNC' => 'sync',
        'IMPORT' => 'download',
        'EXPORT' => 'upload'
    ];
    
    foreach ($icons as $key => $icon) {
        if (stripos($action, $key) !== false) {
            return $icon;
        }
    }
    
    return 'circle';
}
?>