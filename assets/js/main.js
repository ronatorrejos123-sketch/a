/**
 * Main Frontend JavaScript
 * Handles UI interactions, video player integration, and PWA functionality
 */

class MoviePlatform {
    constructor() {
        this.currentPage = 1;
        this.isLoading = false;
        this.observers = [];
        
        this.init();
    }

    init() {
        this.initEventListeners();
        this.initLazyLoading();
        this.initVideoPlayers();
        this.initPWA();
        this.initSearch();
        this.initModals();
        this.initInfiniteScroll();
    }

    initEventListeners() {
        // Header interactions
        this.initHeaderInteractions();
        
        // Movie card interactions
        this.initMovieCardInteractions();
        
        // Filter interactions
        this.initFilterInteractions();
        
        // Pagination
        this.initPagination();
        
        // Keyboard shortcuts
        this.initKeyboardShortcuts();
        
        // Window events
        window.addEventListener('resize', this.debounce(() => this.handleResize(), 250));
        window.addEventListener('scroll', this.throttle(() => this.handleScroll(), 100));
    }

    initHeaderInteractions() {
        const searchToggle = document.getElementById('searchToggle');
        const searchBar = document.getElementById('searchBar');
        const menuToggle = document.getElementById('menuToggle');

        if (searchToggle && searchBar) {
            searchToggle.addEventListener('click', () => {
                searchBar.classList.toggle('active');
                if (searchBar.classList.contains('active')) {
                    const searchInput = searchBar.querySelector('.search-input');
                    if (searchInput) searchInput.focus();
                }
            });
        }

        if (menuToggle) {
            menuToggle.addEventListener('click', () => {
                // Toggle mobile menu
                document.body.classList.toggle('mobile-menu-open');
            });
        }

        // Close search bar when clicking outside
        document.addEventListener('click', (e) => {
            if (searchBar && searchBar.classList.contains('active')) {
                if (!searchBar.contains(e.target) && !searchToggle.contains(e.target)) {
                    searchBar.classList.remove('active');
                }
            }
        });
    }

    initMovieCardInteractions() {
        // Movie card hover effects
        document.addEventListener('mouseenter', (e) => {
            if (e.target.closest('.movie-card')) {
                const card = e.target.closest('.movie-card');
                this.animateMovieCard(card, 'hover-in');
            }
        }, true);

        document.addEventListener('mouseleave', (e) => {
            if (e.target.closest('.movie-card')) {
                const card = e.target.closest('.movie-card');
                this.animateMovieCard(card, 'hover-out');
            }
        }, true);

        // Movie card click handlers
        document.addEventListener('click', (e) => {
            if (e.target.closest('.play-btn')) {
                e.preventDefault();
                const card = e.target.closest('.movie-card');
                const movieId = card.dataset.movieId;
                this.playMovie(movieId);
            } else if (e.target.closest('.info-btn')) {
                e.preventDefault();
                const card = e.target.closest('.movie-card');
                const movieId = card.dataset.movieId;
                this.showMovieInfo(movieId);
            }
        });
    }

    initFilterInteractions() {
        // Auto-submit filter forms
        const filterSelects = document.querySelectorAll('.filter-select');
        filterSelects.forEach(select => {
            select.addEventListener('change', (e) => {
                const form = e.target.closest('form');
                if (form) form.submit();
            });
        });

        // Advanced filter toggles
        const filterToggle = document.getElementById('filterToggle');
        if (filterToggle) {
            filterToggle.addEventListener('click', () => {
                const filters = document.querySelector('.advanced-filters');
                if (filters) {
                    filters.classList.toggle('active');
                }
            });
        }
    }

    initPagination() {
        // Load more button
        const loadMoreBtn = document.querySelector('.load-more-btn');
        if (loadMoreBtn) {
            loadMoreBtn.addEventListener('click', () => this.loadMoreMovies());
        }

        // Pagination links
        document.addEventListener('click', (e) => {
            if (e.target.matches('.pagination-btn')) {
                e.preventDefault();
                const page = parseInt(e.target.textContent);
                if (page && page !== this.currentPage) {
                    this.goToPage(page);
                }
            }
        });
    }

    initSearch() {
        const searchInputs = document.querySelectorAll('.search-input');
        searchInputs.forEach(input => {
            // Debounced search
            let searchTimeout;
            input.addEventListener('input', (e) => {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    this.performSearch(e.target.value);
                }, 500);
            });

            // Clear search
            input.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    e.target.value = '';
                    this.performSearch('');
                }
            });
        });
    }

    initModals() {
        // Close modals on escape key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                this.closeAllModals();
            }
        });

        // Close modals on backdrop click
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('modal')) {
                this.closeModal(e.target);
            }
        });

        // Modal close buttons
        document.addEventListener('click', (e) => {
            if (e.target.matches('.modal-close, .close-modal')) {
                const modal = e.target.closest('.modal');
                if (modal) this.closeModal(modal);
            }
        });
    }

    initVideoPlayers() {
        // Initialize video players when needed
        this.videoPlayers = new Map();

        // YouTube API ready callback
        window.onYouTubeIframeAPIReady = () => {
            console.log('YouTube API ready');
        };
    }

    initPWA() {
        // Register service worker
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/pwa/service-worker.js')
                .then(registration => {
                    console.log('Service Worker registered:', registration);
                    
                    // Check for updates
                    registration.addEventListener('updatefound', () => {
                        const newWorker = registration.installing;
                        newWorker.addEventListener('statechange', () => {
                            if (newWorker.state === 'installed' && navigator.serviceWorker.controller) {
                                this.showUpdateAvailable();
                            }
                        });
                    });
                })
                .catch(error => {
                    console.error('Service Worker registration failed:', error);
                });
        }

        // PWA install prompt
        let deferredPrompt;
        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            deferredPrompt = e;
            this.showInstallPrompt();
        });

        // Handle app installed
        window.addEventListener('appinstalled', (e) => {
            console.log('PWA installed');
            this.hideInstallPrompt();
        });
    }

    initLazyLoading() {
        // Intersection Observer for lazy loading images
        const imageObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    this.loadImage(img);
                    imageObserver.unobserve(img);
                }
            });
        }, {
            rootMargin: '50px 0px',
            threshold: 0.1
        });

        // Observe all images with data-src
        document.querySelectorAll('img[data-src]').forEach(img => {
            imageObserver.observe(img);
        });

        this.observers.push(imageObserver);
    }

    initInfiniteScroll() {
        if (window.innerWidth > 768) return; // Only on mobile/tablet

        const sentinel = document.querySelector('.load-more-container');
        if (!sentinel) return;

        const scrollObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting && !this.isLoading) {
                    this.loadMoreMovies();
                }
            });
        }, {
            rootMargin: '100px'
        });

        scrollObserver.observe(sentinel);
        this.observers.push(scrollObserver);
    }

    initKeyboardShortcuts() {
        document.addEventListener('keydown', (e) => {
            // Skip if user is typing in an input
            if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') {
                return;
            }

            switch (e.key) {
                case '/':
                    e.preventDefault();
                    this.focusSearch();
                    break;
                    
                case 'Escape':
                    this.closeAllModals();
                    break;
                    
                case 'ArrowLeft':
                    this.navigateMovies(-1);
                    break;
                    
                case 'ArrowRight':
                    this.navigateMovies(1);
                    break;
            }
        });
    }

    // Search functionality
    async performSearch(query) {
        const resultsContainer = document.querySelector('.search-results');
        if (!resultsContainer) return;

        if (query.length < 2) {
            resultsContainer.innerHTML = '';
            resultsContainer.style.display = 'none';
            return;
        }

        try {
            const response = await fetch(`/api/search.php?q=${encodeURIComponent(query)}`);
            const results = await response.json();
            
            this.displaySearchResults(results, resultsContainer);
        } catch (error) {
            console.error('Search failed:', error);
        }
    }

    displaySearchResults(results, container) {
        if (!results || results.length === 0) {
            container.innerHTML = '<div class="no-results">No movies found</div>';
            container.style.display = 'block';
            return;
        }

        let html = '<div class="search-results-list">';
        results.forEach(movie => {
            html += `
                <div class="search-result-item" onclick="MoviePlatform.selectMovie(${movie.id})">
                    <img src="${movie.poster_path}" alt="${movie.title}" class="result-poster">
                    <div class="result-info">
                        <h4>${movie.title}</h4>
                        <p>${movie.release_date ? new Date(movie.release_date).getFullYear() : 'Unknown'}</p>
                        ${movie.overview ? `<p class="result-overview">${this.truncateText(movie.overview, 100)}</p>` : ''}
                    </div>
                </div>
            `;
        });
        html += '</div>';

        container.innerHTML = html;
        container.style.display = 'block';
    }

    selectMovie(movieId) {
        window.location.href = `/movie.php?id=${movieId}`;
    }

    // Movie interactions
    async playMovie(movieId) {
        try {
            // Track video view
            this.trackVideoView(movieId);
            
            // Navigate to movie page with autoplay
            window.location.href = `/movie.php?id=${movieId}&autoplay=1`;
        } catch (error) {
            console.error('Failed to play movie:', error);
            this.showToast('Failed to play movie', 'error');
        }
    }

    async showMovieInfo(movieId) {
        try {
            const response = await fetch(`/api/movie-details.php?id=${movieId}`);
            const movie = await response.json();
            
            this.displayMovieModal(movie);
        } catch (error) {
            console.error('Failed to load movie details:', error);
            this.showToast('Failed to load movie details', 'error');
        }
    }

    displayMovieModal(movie) {
        const modal = document.getElementById('movieModal');
        const title = document.getElementById('modalTitle');
        const body = document.getElementById('modalBody');

        if (!modal || !title || !body) return;

        title.textContent = movie.title;
        
        body.innerHTML = `
            <div class="movie-details">
                <div class="movie-poster-large">
                    ${movie.poster_path ? `<img src="${movie.poster_path}" alt="${movie.title}">` : '<div class="no-poster">No Poster</div>'}
                </div>
                <div class="movie-info-large">
                    <div class="movie-meta-large">
                        ${movie.release_date ? `<span class="year">${new Date(movie.release_date).getFullYear()}</span>` : ''}
                        ${movie.runtime ? `<span class="runtime">${this.formatDuration(movie.runtime * 60)}</span>` : ''}
                        ${movie.vote_average ? `<span class="rating"><i class="fas fa-star"></i> ${movie.vote_average.toFixed(1)}</span>` : ''}
                    </div>
                    <p class="overview">${movie.overview || 'No overview available.'}</p>
                    <div class="movie-actions-large">
                        <button class="btn btn-primary" onclick="MoviePlatform.playMovie(${movie.id})">
                            <i class="fas fa-play"></i> Watch Now
                        </button>
                        <a href="/movie.php?id=${movie.id}" class="btn btn-outline">View Details</a>
                    </div>
                </div>
            </div>
        `;

        this.showModal(modal);
    }

    // Loading and pagination
    async loadMoreMovies() {
        if (this.isLoading) return;

        this.isLoading = true;
        const loadMoreBtn = document.querySelector('.load-more-btn');
        
        if (loadMoreBtn) {
            loadMoreBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
            loadMoreBtn.disabled = true;
        }

        try {
            this.currentPage++;
            const response = await fetch(`/api/movies.php?page=${this.currentPage}`);
            const data = await response.json();
            
            if (data.movies && data.movies.length > 0) {
                this.appendMovies(data.movies);
                
                // Hide load more button if no more movies
                if (this.currentPage >= data.totalPages) {
                    const container = document.querySelector('.load-more-container');
                    if (container) container.style.display = 'none';
                }
            } else {
                // No more movies
                const container = document.querySelector('.load-more-container');
                if (container) container.style.display = 'none';
            }
        } catch (error) {
            console.error('Failed to load more movies:', error);
            this.showToast('Failed to load more movies', 'error');
        } finally {
            this.isLoading = false;
            
            if (loadMoreBtn) {
                loadMoreBtn.innerHTML = '<i class="fas fa-plus"></i> Load More Movies';
                loadMoreBtn.disabled = false;
            }
        }
    }

    appendMovies(movies) {
        const grid = document.getElementById('moviesGrid');
        if (!grid) return;

        const fragment = document.createDocumentFragment();
        
        movies.forEach(movie => {
            const movieCard = this.createMovieCard(movie);
            fragment.appendChild(movieCard);
        });

        grid.appendChild(fragment);
    }

    createMovieCard(movie) {
        const div = document.createElement('div');
        div.className = 'movie-card';
        div.dataset.movieId = movie.id;
        
        div.innerHTML = `
            <div class="movie-poster">
                ${movie.poster_path ? `
                    <img src="${movie.poster_path}" alt="${movie.title}" loading="lazy">
                ` : `
                    <div class="no-poster">
                        <i class="fas fa-film"></i>
                    </div>
                `}
                
                <div class="movie-overlay">
                    <div class="movie-rating">
                        ${movie.vote_average > 0 ? `
                            <i class="fas fa-star"></i>
                            ${movie.vote_average.toFixed(1)}
                        ` : ''}
                    </div>
                    
                    <div class="movie-actions">
                        <a href="/movie.php?id=${movie.id}" class="btn btn-primary play-btn" title="Watch Now">
                            <i class="fas fa-play"></i>
                        </a>
                        <button class="btn btn-secondary info-btn" onclick="MoviePlatform.showMovieInfo(${movie.id})" title="More Info">
                            <i class="fas fa-info-circle"></i>
                        </button>
                    </div>
                </div>
            </div>
            
            <div class="movie-info">
                <h3 class="movie-title">
                    <a href="/movie.php?id=${movie.id}">${movie.title}</a>
                </h3>
                
                ${movie.original_title !== movie.title ? `
                    <p class="movie-original-title">${movie.original_title}</p>
                ` : ''}
                
                <div class="movie-meta">
                    ${movie.release_date ? `
                        <span class="movie-year">${new Date(movie.release_date).getFullYear()}</span>
                    ` : ''}
                    ${movie.runtime ? `
                        <span class="movie-runtime">${this.formatDuration(movie.runtime * 60)}</span>
                    ` : ''}
                    <span class="movie-format">${movie.video_format.toUpperCase()}</span>
                </div>
                
                <div class="movie-overview">
                    ${this.truncateText(movie.overview, 100)}
                </div>
                
                <div class="movie-footer">
                    <div class="movie-stats">
                        ${movie.vote_count > 0 ? `
                            <span class="vote-count">
                                <i class="fas fa-thumbs-up"></i>
                                ${this.formatNumber(movie.vote_count)}
                            </span>
                        ` : ''}
                        ${movie.tmdb_id > 0 ? `
                            <span class="tmdb-badge" title="From TMDB">TMDB</span>
                        ` : ''}
                        ${movie.trailer_youtube_id ? `
                            <span class="youtube-badge" title="YouTube Trailer">
                                <i class="fab fa-youtube"></i>
                            </span>
                        ` : ''}
                    </div>
                    <span class="movie-date">${this.getRelativeTime(movie.created_at)}</span>
                </div>
            </div>
        `;

        return div;
    }

    // Modal management
    showModal(modal) {
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
        
        // Focus management
        const focusable = modal.querySelector('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])');
        if (focusable) focusable.focus();
    }

    closeModal(modal) {
        modal.classList.remove('active');
        document.body.style.overflow = '';
    }

    closeAllModals() {
        document.querySelectorAll('.modal.active').forEach(modal => {
            this.closeModal(modal);
        });
    }

    // Video player management
    initPlayer(movieId, config) {
        const playerContainer = document.getElementById(`player-${movieId}`);
        if (!playerContainer) return;

        switch (config.player_type) {
            case 'youtube':
                this.initYouTubePlayer(playerContainer, config);
                break;
            case 'shaka':
                this.initShakaPlayer(playerContainer, config);
                break;
            default:
                this.initPlyrPlayer(playerContainer, config);
        }
    }

    initPlyrPlayer(container, config) {
        const video = container.querySelector('video');
        if (!video) return;

        const player = new Plyr(video, config.options);
        this.videoPlayers.set(container.id, player);

        // Event listeners
        player.on('ready', () => {
            console.log('Plyr player ready');
        });

        player.on('error', (event) => {
            console.error('Plyr error:', event.detail);
            this.handlePlayerError(container, 'Plyr player error');
        });
    }

    initYouTubePlayer(container, config) {
        // YouTube player is handled by YouTube IFrame API
        console.log('YouTube player initialized');
    }

    initShakaPlayer(container, config) {
        if (!window.shaka) {
            console.error('Shaka Player not loaded');
            return;
        }

        const video = container.querySelector('video');
        if (!video) return;

        const player = new shaka.Player(video);
        this.videoPlayers.set(container.id, player);

        player.addEventListener('error', (event) => {
            console.error('Shaka player error:', event);
            this.handlePlayerError(container, 'Shaka player error');
        });
    }

    handlePlayerError(container, message) {
        // Show error message or switch to fallback player
        console.error(message);
        this.showToast('Video player error. Trying alternative source...', 'warning');
    }

    // Utility functions
    formatDuration(seconds) {
        const hours = Math.floor(seconds / 3600);
        const minutes = Math.floor((seconds % 3600) / 60);
        
        if (hours > 0) {
            return `${hours}:${minutes.toString().padStart(2, '0')}:${(seconds % 60).toString().padStart(2, '0')}`;
        } else {
            return `${minutes}:${(seconds % 60).toString().padStart(2, '0')}`;
        }
    }

    formatNumber(num) {
        if (num >= 1000000) {
            return (num / 1000000).toFixed(1) + 'M';
        } else if (num >= 1000) {
            return (num / 1000).toFixed(1) + 'K';
        }
        return num.toString();
    }

    truncateText(text, length) {
        if (!text || text.length <= length) return text;
        return text.substring(0, length) + '...';
    }

    getRelativeTime(date) {
        const now = new Date();
        const past = new Date(date);
        const diffInSeconds = Math.floor((now - past) / 1000);

        if (diffInSeconds < 60) return 'just now';
        if (diffInSeconds < 3600) return Math.floor(diffInSeconds / 60) + ' minutes ago';
        if (diffInSeconds < 86400) return Math.floor(diffInSeconds / 3600) + ' hours ago';
        if (diffInSeconds < 2592000) return Math.floor(diffInSeconds / 86400) + ' days ago';
        if (diffInSeconds < 31536000) return Math.floor(diffInSeconds / 2592000) + ' months ago';
        return Math.floor(diffInSeconds / 31536000) + ' years ago';
    }

    animateMovieCard(card, type) {
        if (type === 'hover-in') {
            card.style.transform = 'translateY(-8px)';
        } else if (type === 'hover-out') {
            card.style.transform = 'translateY(0)';
        }
    }

    // Event handlers
    handleResize() {
        // Handle responsive changes
        this.checkMobileMenu();
    }

    handleScroll() {
        const header = document.querySelector('.header');
        if (header) {
            if (window.scrollY > 100) {
                header.classList.add('scrolled');
            } else {
                header.classList.remove('scrolled');
            }
        }
    }

    checkMobileMenu() {
        if (window.innerWidth > 768) {
            document.body.classList.remove('mobile-menu-open');
        }
    }

    focusSearch() {
        const searchInput = document.querySelector('.search-input');
        if (searchInput) {
            searchInput.focus();
            const searchBar = document.getElementById('searchBar');
            if (searchBar) searchBar.classList.add('active');
        }
    }

    navigateMovies(direction) {
        // Navigate between movies using arrow keys
        const focusedCard = document.querySelector('.movie-card:focus');
        const cards = Array.from(document.querySelectorAll('.movie-card'));
        
        if (cards.length === 0) return;

        let currentIndex = cards.indexOf(focusedCard);
        if (currentIndex === -1) currentIndex = 0;

        let newIndex = currentIndex + direction;
        if (newIndex < 0) newIndex = cards.length - 1;
        if (newIndex >= cards.length) newIndex = 0;

        cards[newIndex].focus();
    }

    // PWA functions
    showUpdateAvailable() {
        this.showToast('Update available! Refresh to get the latest version.', 'info', 5000);
    }

    showInstallPrompt() {
        const installBanner = document.createElement('div');
        installBanner.className = 'install-banner';
        installBanner.innerHTML = `
            <div class="install-content">
                <i class="fas fa-download"></i>
                <span>Install Movie Platform for the best experience</span>
                <button class="btn btn-sm btn-primary" onclick="MoviePlatform.installPWA()">Install</button>
                <button class="btn btn-sm btn-outline" onclick="MoviePlatform.hideInstallPrompt()">Later</button>
            </div>
        `;
        
        document.body.appendChild(installBanner);
        
        // Auto-hide after 10 seconds
        setTimeout(() => this.hideInstallPrompt(), 10000);
    }

    hideInstallPrompt() {
        const banner = document.querySelector('.install-banner');
        if (banner) banner.remove();
    }

    async installPWA() {
        if (!window.deferredPrompt) return;

        window.deferredPrompt.prompt();
        const { outcome } = await window.deferredPrompt.userChoice;
        
        if (outcome === 'accepted') {
            this.showToast('App installed successfully!', 'success');
        }
        
        window.deferredPrompt = null;
        this.hideInstallPrompt();
    }

    // Analytics and tracking
    trackVideoView(movieId, source = null) {
        // Track video view for analytics
        fetch('/api/track-view.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                movie_id: movieId,
                source: source,
                timestamp: new Date().toISOString()
            })
        }).catch(() => {}); // Silent fail for analytics
    }

    // Toast notifications
    showToast(message, type = 'info', duration = 3000) {
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.innerHTML = `
            <div class="toast-content">
                <i class="fas fa-${this.getToastIcon(type)}"></i>
                <span>${message}</span>
                <button class="toast-close" onclick="this.parentElement.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `;

        document.body.appendChild(toast);

        // Auto-remove after duration
        setTimeout(() => {
            if (toast.parentNode) {
                toast.remove();
            }
        }, duration);
    }

    getToastIcon(type) {
        const icons = {
            success: 'check-circle',
            error: 'exclamation-circle',
            warning: 'exclamation-triangle',
            info: 'info-circle'
        };
        return icons[type] || 'info-circle';
    }

    // Debounce and throttle utilities
    debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }

    throttle(func, limit) {
        let inThrottle;
        return function() {
            const args = arguments;
            const context = this;
            if (!inThrottle) {
                func.apply(context, args);
                inThrottle = true;
                setTimeout(() => inThrottle = false, limit);
            }
        };
    }

    // Image loading
    loadImage(img) {
        if (img.dataset.src) {
            img.src = img.dataset.src;
            img.removeAttribute('data-src');
        }
    }

    // Cleanup
    destroy() {
        this.observers.forEach(observer => observer.disconnect());
        this.observers = [];
        
        this.videoPlayers.forEach(player => {
            if (player && player.destroy) {
                player.destroy();
            }
        });
        this.videoPlayers.clear();
    }
}

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    window.MoviePlatform = new MoviePlatform();
});

// Cleanup on page unload
window.addEventListener('beforeunload', () => {
    if (window.MoviePlatform) {
        window.MoviePlatform.destroy();
    }
});

// Export for use in other scripts
if (typeof module !== 'undefined' && module.exports) {
    module.exports = MoviePlatform;
}