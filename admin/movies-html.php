<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Movies - Movie Streaming Platform</title>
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
                <li>
                    <a href="dashboard.php">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                </li>
                <li class="active">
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
                <a href="index.php?action=logout" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </nav>

        <!-- Main Content -->
        <main class="main-content">
            <header class="content-header">
                <h1><i class="fas fa-video"></i> Movie Management</h1>
                <div class="header-actions">
                    <?php if ($action === 'list'): ?>
                        <a href="movies.php?action=add" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Add Movie
                        </a>
                        <a href="movies.php?action=bulk_import" class="btn btn-secondary">
                            <i class="fas fa-download"></i> Bulk Import
                        </a>
                    <?php else: ?>
                        <a href="movies.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Back to List
                        </a>
                    <?php endif; ?>
                </div>
            </header>

            <!-- Messages -->
            <?php if ($message): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php
            switch ($action) {
                case 'add':
                    include 'movie-forms.php';
                    break;
                case 'edit':
                    include 'movie-forms.php';
                    break;
                case 'bulk_import':
                    include 'bulk-import.php';
                    break;
                case 'delete':
                    include 'movie-delete.php';
                    break;
                default:
                    include 'movie-list.php';
                    break;
            }
            ?>
        </main>
    </div>

    <script src="../assets/js/admin.js"></script>
    <script>
        // Initialize components
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize movie forms
            if (document.querySelector('.movie-form')) {
                initMovieForm();
            }
            
            // Initialize bulk operations
            if (document.querySelector('.bulk-actions')) {
                initBulkActions();
            }
            
            // Initialize search
            if (document.querySelector('.search-form')) {
                initSearchForm();
            }
        });
    </script>
</body>
</html>