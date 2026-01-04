<?php
/**
 * Movie Forms
 * Add/Edit movie forms with TMDB and YouTube integration
 */

$movie = null;
$isEdit = false;

if ($action === 'edit') {
    $movieId = intval($_GET['id'] ?? 0);
    if ($movieId > 0) {
        $movie = getMovieForEdit($movieId);
        if ($movie) {
            $isEdit = true;
        }
    }
}

// Get genres for form
$genres = getGenres();
?>

<!-- Add/Edit Movie Form -->
<div class="content-card">
    <div class="card-header">
        <h3>
            <i class="fas fa-<?php echo $isEdit ? 'edit' : 'plus'; ?>"></i>
            <?php echo $isEdit ? 'Edit Movie' : 'Add New Movie'; ?>
        </h3>
    </div>
    <div class="card-content">
        <form method="POST" action="movies.php" class="movie-form" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
            <input type="hidden" name="action" value="<?php echo $isEdit ? 'update' : 'add'; ?>">
            <?php if ($isEdit): ?>
                <input type="hidden" name="movie_id" value="<?php echo $movie['id']; ?>">
            <?php endif; ?>
            
            <!-- Tab Navigation -->
            <div class="form-tabs">
                <button type="button" class="tab-btn active" data-tab="basic">
                    <i class="fas fa-info-circle"></i> Basic Info
                </button>
                <button type="button" class="tab-btn" data-tab="tmdb">
                    <i class="fas fa-database"></i> TMDB Import
                </button>
                <button type="button" class="tab-btn" data-tab="youtube">
                    <i class="fab fa-youtube"></i> YouTube
                </button>
                <button type="button" class="tab-btn" data-tab="manual">
                    <i class="fas fa-edit"></i> Manual Entry
                </button>
            </div>
            
            <!-- Basic Info Tab -->
            <div class="tab-content active" id="tab-basic">
                <div class="form-grid">
                    <div class="form-group full-width">
                        <label for="title">Movie Title *</label>
                        <input type="text" id="title" name="title" 
                               value="<?php echo $movie ? htmlspecialchars($movie['title']) : ''; ?>" 
                               required>
                    </div>
                    
                    <div class="form-group full-width">
                        <label for="original_title">Original Title</label>
                        <input type="text" id="original_title" name="original_title" 
                               value="<?php echo $movie ? htmlspecialchars($movie['original_title']) : ''; ?>">
                    </div>
                    
                    <div class="form-group full-width">
                        <label for="overview">Overview</label>
                        <textarea id="overview" name="overview" rows="4" 
                                  placeholder="Movie description..."><?php echo $movie ? htmlspecialchars($movie['overview']) : ''; ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="release_date">Release Date</label>
                        <input type="date" id="release_date" name="release_date" 
                               value="<?php echo $movie && $movie['release_date'] ? date('Y-m-d', strtotime($movie['release_date'])) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="runtime">Runtime (minutes)</label>
                        <input type="number" id="runtime" name="runtime" min="0" 
                               value="<?php echo $movie ? $movie['runtime'] : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="vote_average">Rating (0-10)</label>
                        <input type="number" id="vote_average" name="vote_average" min="0" max="10" step="0.1" 
                               value="<?php echo $movie ? $movie['vote_average'] : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="vote_count">Vote Count</label>
                        <input type="number" id="vote_count" name="vote_count" min="0" 
                               value="<?php echo $movie ? $movie['vote_count'] : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="video_format">Video Format</label>
                        <select id="video_format" name="video_format">
                            <option value="mp4" <?php echo $movie && $movie['video_format'] === 'mp4' ? 'selected' : ''; ?>>MP4</option>
                            <option value="webm" <?php echo $movie && $movie['video_format'] === 'webm' ? 'selected' : ''; ?>>WebM</option>
                            <option value="mpd" <?php echo $movie && $movie['video_format'] === 'mpd' ? 'selected' : ''; ?>>DASH (MPD)</option>
                            <option value="youtube" <?php echo $movie && $movie['video_format'] === 'youtube' ? 'selected' : ''; ?>>YouTube</option>
                        </select>
                    </div>
                    
                    <div class="form-group full-width">
                        <label for="poster_path">Poster Image URL</label>
                        <input type="url" id="poster_path" name="poster_path" 
                               value="<?php echo $movie ? htmlspecialchars($movie['poster_path']) : ''; ?>" 
                               placeholder="https://example.com/poster.jpg">
                    </div>
                    
                    <div class="form-group full-width">
                        <label for="backdrop_path">Backdrop Image URL</label>
                        <input type="url" id="backdrop_path" name="backdrop_path" 
                               value="<?php echo $movie ? htmlspecialchars($movie['backdrop_path']) : ''; ?>" 
                               placeholder="https://example.com/backdrop.jpg">
                    </div>
                    
                    <div class="form-group full-width">
                        <label for="trailer_youtube_id">YouTube Trailer ID</label>
                        <input type="text" id="trailer_youtube_id" name="trailer_youtube_id" 
                               value="<?php echo $movie ? htmlspecialchars($movie['trailer_youtube_id']) : ''; ?>" 
                               placeholder="e.g., dQw4w9WgXcQ">
                    </div>
                </div>
            </div>
            
            <!-- TMDB Import Tab -->
            <div class="tab-content" id="tab-tmdb">
                <div class="form-group">
                    <label for="tmdb_id">TMDB Movie ID</label>
                    <div class="input-group">
                        <input type="number" id="tmdb_id" name="tmdb_id" min="1" 
                               placeholder="Enter TMDB movie ID (e.g., 238)">
                        <button type="button" class="btn btn-secondary" onclick="fetchFromTMDB()">
                            <i class="fas fa-download"></i> Fetch from TMDB
                        </button>
                    </div>
                    <small class="form-help">
                        Enter a TMDB movie ID to automatically fetch all movie data including cast, crew, and metadata.
                        <a href="https://www.themoviedb.org/" target="_blank">Find TMDB IDs</a>
                    </small>
                </div>
                
                <div id="tmdb-preview" class="tmdb-preview" style="display: none;">
                    <h4><i class="fas fa-eye"></i> TMDB Preview</h4>
                    <div id="tmdb-data"></div>
                </div>
            </div>
            
            <!-- YouTube Tab -->
            <div class="tab-content" id="tab-youtube">
                <div class="form-group">
                    <label for="youtube_search">Search YouTube</label>
                    <div class="input-group">
                        <input type="text" id="youtube_search" placeholder="Search for movies on YouTube...">
                        <button type="button" class="btn btn-secondary" onclick="searchYouTube()">
                            <i class="fas fa-search"></i> Search
                        </button>
                    </div>
                </div>
                
                <div id="youtube-results" class="youtube-results"></div>
                
                <div class="youtube-form">
                    <h4><i class="fab fa-youtube"></i> Manual YouTube Entry</h4>
                    <div class="form-group">
                        <label for="youtube_id">YouTube Video ID</label>
                        <input type="text" id="youtube_id" name="youtube_id" 
                               placeholder="e.g., dQw4w9WgXcQ">
                        <small class="form-help">
                            Extract video ID from YouTube URL: youtube.com/watch?v=<strong>VIDEO_ID</strong>
                        </small>
                    </div>
                </div>
            </div>
            
            <!-- Manual Entry Tab -->
            <div class="tab-content" id="tab-manual">
                <div class="manual-entry-info">
                    <div class="info-box">
                        <i class="fas fa-info-circle"></i>
                        <div>
                            <h4>Manual Entry Mode</h4>
                            <p>Use this mode to add movies not available in TMDB or for custom entries. All fields must be filled manually.</p>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>
                        <input type="checkbox" id="manual_data" name="manual_data" value="1">
                        Enable manual entry mode
                    </label>
                </div>
            </div>
            
            <!-- Form Actions -->
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-<?php echo $isEdit ? 'save' : 'plus'; ?>"></i>
                    <?php echo $isEdit ? 'Update Movie' : 'Add Movie'; ?>
                </button>
                
                <a href="movies.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancel
                </a>
                
                <?php if ($isEdit): ?>
                    <button type="button" class="btn btn-info" onclick="previewMovie()">
                        <i class="fas fa-eye"></i> Preview
                    </button>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Image Preview Modal -->
<div id="previewModal" class="modal" style="display: none;">
    <div class="modal-content modal-large">
        <div class="modal-header">
            <h3><i class="fas fa-eye"></i> Movie Preview</h3>
            <button type="button" class="modal-close" onclick="closePreviewModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <div id="moviePreview"></div>
        </div>
    </div>
</div>

<script>
// Tab functionality
document.addEventListener('DOMContentLoaded', function() {
    const tabButtons = document.querySelectorAll('.tab-btn');
    const tabContents = document.querySelectorAll('.tab-content');
    
    tabButtons.forEach(button => {
        button.addEventListener('click', function() {
            const tabName = this.dataset.tab;
            
            // Remove active class from all tabs
            tabButtons.forEach(btn => btn.classList.remove('active'));
            tabContents.forEach(content => content.classList.remove('active'));
            
            // Add active class to clicked tab
            this.classList.add('active');
            document.getElementById(`tab-${tabName}`).classList.add('active');
        });
    });
});

function fetchFromTMDB() {
    const tmdbId = document.getElementById('tmdb_id').value;
    if (!tmdbId) {
        alert('Please enter a TMDB movie ID');
        return;
    }
    
    const preview = document.getElementById('tmdb-preview');
    const dataDiv = document.getElementById('tmdb-data');
    
    // Show loading state
    preview.style.display = 'block';
    dataDiv.innerHTML = '<div class="loading"><i class="fas fa-spinner fa-spin"></i> Fetching movie data...</div>';
    
    // Fetch from TMDB API
    fetch(`../api/tmdb-proxy.php?id=${tmdbId}`)
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                dataDiv.innerHTML = `<div class="error"><i class="fas fa-exclamation-circle"></i> ${data.error}</div>`;
                return;
            }
            
            // Populate form with TMDB data
            document.getElementById('title').value = data.title || '';
            document.getElementById('original_title').value = data.original_title || '';
            document.getElementById('overview').value = data.overview || '';
            document.getElementById('release_date').value = data.release_date || '';
            document.getElementById('runtime').value = data.runtime || '';
            document.getElementById('vote_average').value = data.vote_average || '';
            document.getElementById('vote_count').value = data.vote_count || '';
            document.getElementById('poster_path').value = data.poster_path || '';
            document.getElementById('backdrop_path').value = data.backdrop_path || '';
            document.getElementById('trailer_youtube_id').value = data.trailer_youtube_id || '';
            
            // Show preview
            dataDiv.innerHTML = `
                <div class="tmdb-movie-preview">
                    <div class="preview-poster">
                        ${data.poster_path ? `<img src="${data.poster_path}" alt="${data.title}">` : '<div class="no-poster">No Poster</div>'}
                    </div>
                    <div class="preview-info">
                        <h4>${data.title}</h4>
                        ${data.original_title && data.original_title !== data.title ? `<p class="original-title">${data.original_title}</p>` : ''}
                        <p class="release-date">Release: ${data.release_date || 'Unknown'}</p>
                        <p class="runtime">Runtime: ${data.runtime ? data.runtime + ' minutes' : 'Unknown'}</p>
                        <p class="rating">Rating: ${data.vote_average ? data.vote_average + '/10' : 'Not rated'}</p>
                        <div class="overview">${data.overview || 'No overview available.'}</div>
                    </div>
                </div>
            `;
        })
        .catch(error => {
            dataDiv.innerHTML = `<div class="error"><i class="fas fa-exclamation-circle"></i> Error: ${error.message}</div>`;
        });
}

function searchYouTube() {
    const query = document.getElementById('youtube_search').value;
    if (!query) {
        alert('Please enter a search term');
        return;
    }
    
    const resultsDiv = document.getElementById('youtube-results');
    resultsDiv.innerHTML = '<div class="loading"><i class="fas fa-spinner fa-spin"></i> Searching YouTube...</div>';
    
    // Search YouTube
    fetch(`../api/youtube-proxy.php?search=${encodeURIComponent(query)}`)
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                resultsDiv.innerHTML = `<div class="error"><i class="fas fa-exclamation-circle"></i> ${data.error}</div>`;
                return;
            }
            
            if (data.length === 0) {
                resultsDiv.innerHTML = '<div class="no-results">No videos found</div>';
                return;
            }
            
            let html = '<div class="youtube-search-results">';
            data.forEach(video => {
                html += `
                    <div class="youtube-result" onclick="selectYouTubeVideo('${video.video_id}', '${video.title.replace(/'/g, "\\'")}')">
                        <img src="${video.thumbnail.medium}" alt="${video.title}" class="result-thumbnail">
                        <div class="result-info">
                            <h5>${video.title}</h5>
                            <p class="result-channel">${video.channel_title}</p>
                            <p class="result-duration">${formatDuration(video.duration)}</p>
                        </div>
                    </div>
                `;
            });
            html += '</div>';
            
            resultsDiv.innerHTML = html;
        })
        .catch(error => {
            resultsDiv.innerHTML = `<div class="error"><i class="fas fa-exclamation-circle"></i> Error: ${error.message}</div>`;
        });
}

function selectYouTubeVideo(videoId, title) {
    document.getElementById('youtube_id').value = videoId;
    document.getElementById('title').value = title;
    document.getElementById('video_format').value = 'youtube';
    
    // Switch to basic tab
    document.querySelector('.tab-btn[data-tab="basic"]').click();
}

function formatDuration(seconds) {
    const hours = Math.floor(seconds / 3600);
    const minutes = Math.floor((seconds % 3600) / 60);
    
    if (hours > 0) {
        return `${hours}:${minutes.toString().padStart(2, '0')}:${(seconds % 60).toString().padStart(2, '0')}`;
    } else {
        return `${minutes}:${(seconds % 60).toString().padStart(2, '0')}`;
    }
}

<?php if ($isEdit): ?>
function previewMovie() {
    const movieData = {
        title: document.getElementById('title').value,
        overview: document.getElementById('overview').value,
        poster_path: document.getElementById('poster_path').value,
        backdrop_path: document.getElementById('backdrop_path').value,
        release_date: document.getElementById('release_date').value,
        runtime: document.getElementById('runtime').value,
        vote_average: document.getElementById('vote_average').value
    };
    
    const previewDiv = document.getElementById('moviePreview');
    previewDiv.innerHTML = `
        <div class="movie-preview-card">
            <div class="preview-backdrop">
                ${movieData.backdrop_path ? `<img src="${movieData.backdrop_path}" alt="Backdrop">` : ''}
            </div>
            <div class="preview-content">
                <div class="preview-poster">
                    ${movieData.poster_path ? `<img src="${movieData.poster_path}" alt="${movieData.title}">` : '<div class="no-poster">No Poster</div>'}
                </div>
                <div class="preview-details">
                    <h2>${movieData.title}</h2>
                    ${movieData.release_date ? `<p class="release-year">${new Date(movieData.release_date).getFullYear()}</p>` : ''}
                    ${movieData.runtime ? `<p class="runtime">${movieData.runtime} min</p>` : ''}
                    ${movieData.vote_average ? `<div class="rating"><i class="fas fa-star"></i> ${movieData.vote_average}/10</div>` : ''}
                    <p class="overview">${movieData.overview || 'No overview available.'}</p>
                </div>
            </div>
        </div>
    `;
    
    document.getElementById('previewModal').style.display = 'flex';
}

function closePreviewModal() {
    document.getElementById('previewModal').style.display = 'none';
}
<?php endif; ?>
</script>