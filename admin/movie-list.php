<?php
/**
 * Movie List View
 * Displays movies with search, filtering, and bulk operations
 */

// Get movies list
$moviesData = getMoviesList($page, $search, $genre, $year);
$movies = $moviesData['movies'];
$totalPages = $moviesData['pages'];
$currentPage = $moviesData['current_page'];
$totalMovies = $moviesData['total'];

// Get filter options
$genres = getGenres();
$years = getYears();
?>

<!-- Search and Filter Bar -->
<div class="content-card">
    <div class="card-header">
        <h3><i class="fas fa-search"></i> Search & Filter</h3>
    </div>
    <div class="card-content">
        <form method="GET" class="search-form">
            <div class="search-grid">
                <div class="search-group">
                    <label for="search">Search Movies</label>
                    <input type="text" id="search" name="search" 
                           value="<?php echo htmlspecialchars($search); ?>" 
                           placeholder="Search by title, original title, or description...">
                </div>
                
                <div class="search-group">
                    <label for="genre">Genre</label>
                    <select id="genre" name="genre">
                        <option value="">All Genres</option>
                        <?php foreach ($genres as $genreOption): ?>
                            <option value="<?php echo $genreOption['id']; ?>" 
                                    <?php echo $genre == $genreOption['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($genreOption['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="search-group">
                    <label for="year">Year</label>
                    <select id="year" name="year">
                        <option value="">All Years</option>
                        <?php foreach ($years as $yearOption): ?>
                            <option value="<?php echo $yearOption; ?>" 
                                    <?php echo $year == $yearOption ? 'selected' : ''; ?>>
                                <?php echo $yearOption; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="search-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Search
                    </button>
                    <a href="movies.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Clear
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Movies List -->
<div class="content-card">
    <div class="card-header">
        <h3>
            <i class="fas fa-list"></i> Movies 
            <span class="count">(<?php echo number_format($totalMovies); ?> total)</span>
        </h3>
        <div class="header-actions">
            <?php if (!empty($movies)): ?>
                <button type="button" class="btn btn-sm btn-outline" onclick="toggleBulkActions()">
                    <i class="fas fa-check-square"></i> Bulk Actions
                </button>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="card-content">
        <?php if (empty($movies)): ?>
            <div class="no-data">
                <i class="fas fa-video"></i>
                <h3>No movies found</h3>
                <p>
                    <?php if ($search || $genre || $year): ?>
                        Try adjusting your search criteria or 
                        <a href="movies.php">view all movies</a>
                    <?php else: ?>
                        Start by <a href="movies.php?action=add">adding your first movie</a>
                    <?php endif; ?>
                </p>
            </div>
        <?php else: ?>
            <!-- Bulk Actions Bar -->
            <div class="bulk-actions" style="display: none;">
                <form method="POST" action="movies.php" onsubmit="return confirmBulkAction()">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    <input type="hidden" name="action" value="bulk_delete">
                    
                    <div class="bulk-bar">
                        <span class="bulk-info">
                            <i class="fas fa-info-circle"></i>
                            <span id="selected-count">0</span> movies selected
                        </span>
                        
                        <div class="bulk-buttons">
                            <button type="submit" class="btn btn-danger btn-sm">
                                <i class="fas fa-trash"></i> Delete Selected
                            </button>
                            <button type="button" class="btn btn-secondary btn-sm" onclick="clearSelection()">
                                <i class="fas fa-times"></i> Clear Selection
                            </button>
                        </div>
                    </div>
                    
                    <div class="selected-movies">
                        <?php foreach ($movies as $movie): ?>
                            <input type="checkbox" name="movie_ids[]" value="<?php echo $movie['id']; ?>" 
                                   id="movie_<?php echo $movie['id']; ?>" class="movie-checkbox">
                        <?php endforeach; ?>
                    </div>
                </form>
            </div>

            <!-- Movies Grid -->
            <div class="movies-grid">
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
                                    <a href="movies.php?action=edit&id=<?php echo $movie['id']; ?>" 
                                       class="btn btn-sm btn-primary" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <button type="button" class="btn btn-sm btn-danger" 
                                            onclick="deleteMovie(<?php echo $movie['id']; ?>, '<?php echo htmlspecialchars($movie['title'], ENT_QUOTES); ?>')"
                                            title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <div class="movie-info">
                            <h4 class="movie-title">
                                <a href="movies.php?action=edit&id=<?php echo $movie['id']; ?>">
                                    <?php echo htmlspecialchars($movie['title']); ?>
                                </a>
                            </h4>
                            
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
                                        <?php echo Utils::formatDuration($movie['runtime']); ?>
                                    </span>
                                <?php endif; ?>
                                
                                <span class="movie-format">
                                    <?php echo strtoupper($movie['video_format']); ?>
                                </span>
                            </div>
                            
                            <div class="movie-overview">
                                <?php echo Utils::truncateText($movie['overview'], 120); ?>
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
                                        <span class="tmdb-id" title="TMDB ID">
                                            TMDB: <?php echo $movie['tmdb_id']; ?>
                                        </span>
                                    <?php endif; ?>
                                    
                                    <?php if ($movie['trailer_youtube_id']): ?>
                                        <span class="youtube-id" title="YouTube Trailer">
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

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="pagination-wrapper">
                    <?php
                    $paginationParams = [];
                    if ($search) $paginationParams['search'] = $search;
                    if ($genre) $paginationParams['genre'] = $genre;
                    if ($year) $paginationParams['year'] = $year;
                    
                    echo Utils::generatePagination($currentPage, $totalPages, 'movies.php', $paginationParams);
                    ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-exclamation-triangle"></i> Confirm Delete</h3>
            <button type="button" class="modal-close" onclick="closeDeleteModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <p>Are you sure you want to delete this movie?</p>
            <p><strong id="deleteMovieTitle"></strong></p>
            <p class="text-danger">
                <i class="fas fa-warning"></i>
                This action cannot be undone. All associated streaming sources will also be deleted.
            </p>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeDeleteModal()">
                Cancel
            </button>
            <form method="POST" action="movies.php" style="display: inline;">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="movie_id" id="deleteMovieId">
                <button type="submit" class="btn btn-danger">
                    <i class="fas fa-trash"></i> Delete Movie
                </button>
            </form>
        </div>
    </div>
</div>

<script>
let selectedMovies = [];

function toggleBulkActions() {
    const bulkActions = document.querySelector('.bulk-actions');
    const isVisible = bulkActions.style.display !== 'none';
    
    bulkActions.style.display = isVisible ? 'none' : 'block';
    
    if (!isVisible) {
        // Show checkboxes
        document.querySelectorAll('.movie-checkbox').forEach(checkbox => {
            checkbox.style.display = 'inline-block';
        });
    } else {
        // Hide checkboxes and clear selection
        document.querySelectorAll('.movie-checkbox').forEach(checkbox => {
            checkbox.style.display = 'none';
            checkbox.checked = false;
        });
        selectedMovies = [];
        updateSelectedCount();
    }
}

function updateSelectedCount() {
    const count = selectedMovies.length;
    const countElement = document.getElementById('selected-count');
    if (countElement) {
        countElement.textContent = count;
    }
}

function clearSelection() {
    document.querySelectorAll('.movie-checkbox').forEach(checkbox => {
        checkbox.checked = false;
    });
    selectedMovies = [];
    updateSelectedCount();
}

function confirmBulkAction() {
    if (selectedMovies.length === 0) {
        alert('Please select at least one movie to delete.');
        return false;
    }
    
    return confirm(`Are you sure you want to delete ${selectedMovies.length} movies? This action cannot be undone.`);
}

// Initialize checkbox listeners
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.movie-checkbox').forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const movieId = this.value;
            
            if (this.checked) {
                if (!selectedMovies.includes(movieId)) {
                    selectedMovies.push(movieId);
                }
            } else {
                selectedMovies = selectedMovies.filter(id => id !== movieId);
            }
            
            updateSelectedCount();
        });
    });
});

function deleteMovie(movieId, movieTitle) {
    document.getElementById('deleteMovieId').value = movieId;
    document.getElementById('deleteMovieTitle').textContent = movieTitle;
    document.getElementById('deleteModal').style.display = 'flex';
}

function closeDeleteModal() {
    document.getElementById('deleteModal').style.display = 'none';
}

// Close modal when clicking outside
window.addEventListener('click', function(event) {
    const modal = document.getElementById('deleteModal');
    if (event.target === modal) {
        closeDeleteModal();
    }
});
</script>