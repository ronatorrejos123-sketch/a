/**
 * Admin Panel JavaScript
 * Handles all admin panel interactions and AJAX requests
 */

class AdminApp {
    constructor() {
        this.init();
    }

    init() {
        this.initEventListeners();
        this.initTooltips();
        this.initModals();
        this.initForms();
        this.initDataTables();
    }

    initEventListeners() {
        // Sidebar toggle for mobile
        const sidebarToggle = document.getElementById('sidebarToggle');
        if (sidebarToggle) {
            sidebarToggle.addEventListener('click', this.toggleSidebar);
        }

        // Confirm dialogs
        document.addEventListener('click', (e) => {
            if (e.target.matches('[data-confirm]')) {
                e.preventDefault();
                this.showConfirmDialog(e.target);
            }
        });

        // Auto-save forms
        document.addEventListener('change', (e) => {
            if (e.target.closest('.auto-save')) {
                this.autoSave(e.target.closest('form'));
            }
        });

        // Search debounce
        let searchTimeout;
        document.addEventListener('input', (e) => {
            if (e.target.matches('.search-input')) {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    this.performSearch(e.target);
                }, 500);
            }
        });
    }

    initTooltips() {
        // Initialize tooltips
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[title]'));
        tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    }

    initModals() {
        // Close modals on ESC key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                const openModals = document.querySelectorAll('.modal[style*="flex"]');
                openModals.forEach(modal => {
                    modal.style.display = 'none';
                });
            }
        });

        // Close modals on backdrop click
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('modal')) {
                e.target.style.display = 'none';
            }
        });
    }

    initForms() {
        // Form validation
        document.addEventListener('submit', (e) => {
            if (e.target.matches('.admin-form')) {
                if (!this.validateForm(e.target)) {
                    e.preventDefault();
                }
            }
        });

        // File upload handling
        document.addEventListener('change', (e) => {
            if (e.target.type === 'file') {
                this.handleFileUpload(e.target);
            }
        });
    }

    initDataTables() {
        // Initialize data tables
        const tables = document.querySelectorAll('.data-table');
        tables.forEach(table => {
            this.initDataTable(table);
        });
    }

    toggleSidebar() {
        const sidebar = document.querySelector('.sidebar');
        sidebar.classList.toggle('open');
    }

    showConfirmDialog(element) {
        const message = element.getAttribute('data-confirm') || 'Are you sure?';
        const callback = element.getAttribute('data-callback');
        
        if (confirm(message)) {
            if (callback && typeof AdminApp[callback] === 'function') {
                AdminApp[callback](element);
            } else if (element.href) {
                window.location.href = element.href;
            } else if (element.form) {
                element.form.submit();
            }
        }
    }

    validateForm(form) {
        const requiredFields = form.querySelectorAll('[required]');
        let isValid = true;

        requiredFields.forEach(field => {
            if (!field.value.trim()) {
                this.showFieldError(field, 'This field is required');
                isValid = false;
            } else {
                this.clearFieldError(field);
            }
        });

        // Validate specific field types
        requiredFields.forEach(field => {
            if (field.type === 'email' && field.value) {
                if (!this.isValidEmail(field.value)) {
                    this.showFieldError(field, 'Please enter a valid email address');
                    isValid = false;
                }
            }
            
            if (field.type === 'url' && field.value) {
                if (!this.isValidUrl(field.value)) {
                    this.showFieldError(field, 'Please enter a valid URL');
                    isValid = false;
                }
            }
        });

        return isValid;
    }

    showFieldError(field, message) {
        field.classList.add('is-invalid');
        
        let errorDiv = field.parentNode.querySelector('.field-error');
        if (!errorDiv) {
            errorDiv = document.createElement('div');
            errorDiv.className = 'field-error text-danger mt-1';
            field.parentNode.appendChild(errorDiv);
        }
        errorDiv.textContent = message;
    }

    clearFieldError(field) {
        field.classList.remove('is-invalid');
        const errorDiv = field.parentNode.querySelector('.field-error');
        if (errorDiv) {
            errorDiv.remove();
        }
    }

    isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }

    isValidUrl(url) {
        try {
            new URL(url);
            return true;
        } catch {
            return false;
        }
    }

    handleFileUpload(input) {
        const file = input.files[0];
        if (!file) return;

        // Validate file size (50MB max)
        if (file.size > 50 * 1024 * 1024) {
            this.showAlert('File size must be less than 50MB', 'error');
            input.value = '';
            return;
        }

        // Validate file type
        const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        if (!allowedTypes.includes(file.type)) {
            this.showAlert('Only JPEG, PNG, and WebP images are allowed', 'error');
            input.value = '';
            return;
        }

        // Show preview for images
        if (file.type.startsWith('image/')) {
            this.showImagePreview(input);
        }
    }

    showImagePreview(input) {
        const file = input.files[0];
        const reader = new FileReader();

        reader.onload = (e) => {
            let preview = input.parentNode.querySelector('.image-preview');
            if (!preview) {
                preview = document.createElement('div');
                preview.className = 'image-preview mt-2';
                input.parentNode.appendChild(preview);
            }

            preview.innerHTML = `
                <img src="${e.target.result}" alt="Preview" style="max-width: 200px; max-height: 200px; border-radius: 8px;">
                <button type="button" class="btn btn-sm btn-danger mt-1" onclick="this.parentNode.remove()">Remove</button>
            `;
        };

        reader.readAsDataURL(file);
    }

    performSearch(input) {
        const query = input.value.trim();
        const searchType = input.getAttribute('data-search-type') || 'movies';
        
        if (query.length < 2) return;

        // Show loading state
        const resultsContainer = document.querySelector('.search-results');
        if (resultsContainer) {
            resultsContainer.innerHTML = '<div class="loading"><i class="fas fa-spinner fa-spin"></i> Searching...</div>';
        }

        // Perform AJAX search
        fetch(`../api/search.php?type=${searchType}&q=${encodeURIComponent(query)}`)
            .then(response => response.json())
            .then(data => {
                if (resultsContainer) {
                    this.displaySearchResults(data, resultsContainer);
                }
            })
            .catch(error => {
                console.error('Search error:', error);
                if (resultsContainer) {
                    resultsContainer.innerHTML = '<div class="error">Search failed. Please try again.</div>';
                }
            });
    }

    displaySearchResults(data, container) {
        if (!data || data.length === 0) {
            container.innerHTML = '<div class="no-results">No results found</div>';
            return;
        }

        let html = '<div class="search-results-list">';
        data.forEach(item => {
            html += `
                <div class="search-result-item" onclick="AdminApp.selectSearchResult('${item.type}', ${item.id})">
                    <div class="result-poster">
                        ${item.poster ? `<img src="${item.poster}" alt="${item.title}">` : '<div class="no-poster">No Image</div>'}
                    </div>
                    <div class="result-info">
                        <h5>${item.title}</h5>
                        <p>${item.description || ''}</p>
                    </div>
                </div>
            `;
        });
        html += '</div>';

        container.innerHTML = html;
    }

    selectSearchResult(type, id) {
        // This would typically populate a form or redirect
        window.location.href = `movies.php?action=edit&id=${id}`;
    }

    autoSave(form) {
        const formData = new FormData(form);
        formData.append('action', 'autosave');
        
        fetch('movies.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                this.showToast('Changes saved automatically', 'success');
            }
        })
        .catch(error => {
            console.error('Auto-save failed:', error);
        });
    }

    initDataTable(table) {
        // Basic data table functionality
        const searchInput = table.parentNode.querySelector('.table-search');
        if (searchInput) {
            searchInput.addEventListener('input', (e) => {
                this.filterTable(table, e.target.value);
            });
        }

        const sortHeaders = table.querySelectorAll('th[data-sort]');
        sortHeaders.forEach(header => {
            header.style.cursor = 'pointer';
            header.addEventListener('click', () => {
                this.sortTable(table, header.getAttribute('data-sort'));
            });
        });
    }

    filterTable(table, query) {
        const rows = table.querySelectorAll('tbody tr');
        query = query.toLowerCase();

        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(query) ? '' : 'none';
        });
    }

    sortTable(table, column) {
        const tbody = table.querySelector('tbody');
        const rows = Array.from(tbody.querySelectorAll('tr'));
        
        const isAscending = table.getAttribute('data-sort-direction') !== 'asc';
        table.setAttribute('data-sort-direction', isAscending ? 'asc' : 'desc');

        rows.sort((a, b) => {
            const aText = a.cells[column].textContent.trim();
            const bText = b.cells[column].textContent.trim();
            
            // Try numeric comparison first
            const aNum = parseFloat(aText);
            const bNum = parseFloat(bText);
            
            if (!isNaN(aNum) && !isNaN(bNum)) {
                return isAscending ? aNum - bNum : bNum - aNum;
            }
            
            // String comparison
            return isAscending ? 
                aText.localeCompare(bText) : 
                bText.localeCompare(aText);
        });

        // Re-append sorted rows
        rows.forEach(row => tbody.appendChild(row));
    }

    showAlert(message, type = 'info') {
        const alertDiv = document.createElement('div');
        alertDiv.className = `alert alert-${type} alert-dismissible`;
        alertDiv.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;

        const container = document.querySelector('.content-header') || document.body;
        container.insertBefore(alertDiv, container.firstChild);

        // Auto-dismiss after 5 seconds
        setTimeout(() => {
            if (alertDiv.parentNode) {
                alertDiv.remove();
            }
        }, 5000);
    }

    showToast(message, type = 'info') {
        const toast = document.createElement('div');
        toast.className = `toast align-items-center text-white bg-${type} border-0`;
        toast.setAttribute('role', 'alert');
        toast.innerHTML = `
            <div class="d-flex">
                <div class="toast-body">
                    ${message}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        `;

        let toastContainer = document.querySelector('.toast-container');
        if (!toastContainer) {
            toastContainer = document.createElement('div');
            toastContainer.className = 'toast-container position-fixed top-0 end-0 p-3';
            document.body.appendChild(toastContainer);
        }

        toastContainer.appendChild(toast);
        const bsToast = new bootstrap.Toast(toast);
        bsToast.show();

        // Remove toast element after it's hidden
        toast.addEventListener('hidden.bs.toast', () => {
            toast.remove();
        });
    }

    // Bulk operations
    selectAllItems(checkbox) {
        const checkboxes = document.querySelectorAll('.item-checkbox');
        checkboxes.forEach(cb => cb.checked = checkbox.checked);
        this.updateBulkActions();
    }

    updateBulkActions() {
        const checkboxes = document.querySelectorAll('.item-checkbox:checked');
        const bulkActions = document.querySelector('.bulk-actions');
        
        if (bulkActions) {
            bulkActions.style.display = checkboxes.length > 0 ? 'block' : 'none';
            
            const countElement = bulkActions.querySelector('.selected-count');
            if (countElement) {
                countElement.textContent = checkboxes.length;
            }
        }
    }

    performBulkAction(action) {
        const checkboxes = document.querySelectorAll('.item-checkbox:checked');
        if (checkboxes.length === 0) {
            this.showAlert('Please select items first', 'warning');
            return;
        }

        const ids = Array.from(checkboxes).map(cb => cb.value);
        
        if (!confirm(`Are you sure you want to ${action} ${ids.length} items?`)) {
            return;
        }

        fetch('movies.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: `bulk_${action}`,
                ids: ids,
                csrf_token: document.querySelector('input[name="csrf_token"]').value
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                this.showAlert(data.message, 'success');
                setTimeout(() => location.reload(), 1500);
            } else {
                this.showAlert(data.message || 'Operation failed', 'error');
            }
        })
        .catch(error => {
            console.error('Bulk operation error:', error);
            this.showAlert('Operation failed', 'error');
        });
    }

    // Movie-specific functions
    deleteMovie(movieId, title) {
        if (confirm(`Are you sure you want to delete "${title}"?`)) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="movie_id" value="${movieId}">
                <input type="hidden" name="csrf_token" value="${document.querySelector('input[name="csrf_token"]').value}">
            `;
            
            document.body.appendChild(form);
            form.submit();
        }
    }

    syncWithTMDB(movieId) {
        this.showAlert('Starting TMDB sync...', 'info');
        
        fetch('tmdb-sync.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'sync_movie',
                movie_id: movieId,
                csrf_token: document.querySelector('input[name="csrf_token"]').value
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                this.showAlert('Movie synced successfully', 'success');
                setTimeout(() => location.reload(), 1500);
            } else {
                this.showAlert(data.message || 'Sync failed', 'error');
            }
        })
        .catch(error => {
            console.error('TMDB sync error:', error);
            this.showAlert('Sync failed', 'error');
        });
    }

    // Utility functions
    formatFileSize(bytes) {
        const units = ['B', 'KB', 'MB', 'GB'];
        let size = bytes;
        let unitIndex = 0;

        while (size >= 1024 && unitIndex < units.length - 1) {
            size /= 1024;
            unitIndex++;
        }

        return `${size.toFixed(1)} ${units[unitIndex]}`;
    }

    copyToClipboard(text) {
        navigator.clipboard.writeText(text).then(() => {
            this.showToast('Copied to clipboard', 'success');
        }).catch(() => {
            // Fallback for older browsers
            const textArea = document.createElement('textarea');
            textArea.value = text;
            document.body.appendChild(textArea);
            textArea.select();
            document.execCommand('copy');
            document.body.removeChild(textArea);
            this.showToast('Copied to clipboard', 'success');
        });
    }

    downloadFile(url, filename) {
        const link = document.createElement('a');
        link.href = url;
        link.download = filename;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }
}

// Initialize admin app when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    window.AdminApp = new AdminApp();
});

// Global utility functions for backward compatibility
window.toggleSidebar = () => AdminApp.toggleSidebar();
window.deleteMovie = (id, title) => AdminApp.deleteMovie(id, title);
window.syncWithTMDB = (id) => AdminApp.syncWithTMDB(id);
window.selectAllItems = (checkbox) => AdminApp.selectAllItems(checkbox);
window.performBulkAction = (action) => AdminApp.performBulkAction(action);
window.copyToClipboard = (text) => AdminApp.copyToClipboard(text);
window.downloadFile = (url, filename) => AdminApp.downloadFile(url, filename);

// Export for use in other scripts
if (typeof module !== 'undefined' && module.exports) {
    module.exports = AdminApp;
}