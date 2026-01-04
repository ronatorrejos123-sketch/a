-- Movie Streaming Platform Database Schema
-- Compatible with MySQL 5.7+

CREATE DATABASE IF NOT EXISTS movie_streaming CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE movie_streaming;

-- Movies table with comprehensive metadata
CREATE TABLE movies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tmdb_id INT UNIQUE NOT NULL,
    title VARCHAR(255) NOT NULL,
    original_title VARCHAR(255),
    overview TEXT,
    poster_path VARCHAR(500),
    backdrop_path VARCHAR(500),
    release_date DATE,
    vote_average DECIMAL(3,1),
    vote_count INT,
    popularity DECIMAL(8,3),
    runtime INT,
    status VARCHAR(50) DEFAULT 'released',
    genres JSON,
    cast JSON,
    crew JSON,
    trailer_youtube_id VARCHAR(20),
    imdb_id VARCHAR(15),
    adult BOOLEAN DEFAULT FALSE,
    video_format ENUM('mp4', 'webm', 'mpd', 'youtube') DEFAULT 'mp4',
    duration INT DEFAULT 0,
    language VARCHAR(10) DEFAULT 'en',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_tmdb_id (tmdb_id),
    INDEX idx_title (title),
    INDEX idx_release_date (release_date),
    INDEX idx_vote_average (vote_average),
    INDEX idx_popularity (popularity)
) ENGINE=InnoDB;

-- Streaming sources table for multiple server support
CREATE TABLE streaming_sources (
    id INT AUTO_INCREMENT PRIMARY KEY,
    movie_id INT NOT NULL,
    server_name VARCHAR(100) NOT NULL,
    server_url TEXT NOT NULL,
    server_type ENUM('vidsrc', 'youtube', 'direct', 'other') NOT NULL,
    quality VARCHAR(20) DEFAULT '720p',
    is_active BOOLEAN DEFAULT TRUE,
    priority INT DEFAULT 1,
    last_checked TIMESTAMP NULL,
    is_working BOOLEAN DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (movie_id) REFERENCES movies(id) ON DELETE CASCADE,
    INDEX idx_movie_id (movie_id),
    INDEX idx_server_type (server_type),
    INDEX idx_priority (priority)
) ENGINE=InnoDB;

-- Admin users table
CREATE TABLE admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('super_admin', 'admin', 'editor') DEFAULT 'admin',
    is_active BOOLEAN DEFAULT TRUE,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_email (email)
) ENGINE=InnoDB;

-- API cache table for performance optimization
CREATE TABLE api_cache (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cache_key VARCHAR(255) UNIQUE NOT NULL,
    cache_data LONGTEXT NOT NULL,
    cache_type ENUM('tmdb', 'youtube', 'search') NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_cache_key (cache_key),
    INDEX idx_expires_at (expires_at),
    INDEX idx_cache_type (cache_type)
) ENGINE=InnoDB;

-- Admin activity logs
CREATE TABLE admin_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    target_type VARCHAR(50),
    target_id INT,
    details JSON,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admin_users(id) ON DELETE CASCADE,
    INDEX idx_admin_id (admin_id),
    INDEX idx_action (action),
    INDEX idx_target (target_type, target_id),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB;

-- Server configuration table
CREATE TABLE server_config (
    id INT AUTO_INCREMENT PRIMARY KEY,
    server_name VARCHAR(100) UNIQUE NOT NULL,
    server_url_template VARCHAR(500) NOT NULL,
    server_type ENUM('vidsrc', 'youtube', 'direct', 'other') NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    priority INT DEFAULT 1,
    timeout_seconds INT DEFAULT 10,
    max_retries INT DEFAULT 3,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_server_name (server_name),
    INDEX idx_server_type (server_type),
    INDEX idx_priority (priority)
) ENGINE=InnoDB;

-- User preferences table (for future user system)
CREATE TABLE user_preferences (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id VARCHAR(255) UNIQUE NOT NULL,
    preferred_language VARCHAR(10) DEFAULT 'en',
    preferred_quality VARCHAR(20) DEFAULT '720p',
    autoplay BOOLEAN DEFAULT TRUE,
    subtitles BOOLEAN DEFAULT FALSE,
    theme VARCHAR(20) DEFAULT 'dark',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_session_id (session_id)
) ENGINE=InnoDB;

-- Insert default admin user (password: admin123)
INSERT INTO admin_users (username, email, password_hash, role) VALUES 
('admin', 'admin@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'super_admin');

-- Insert default streaming servers
INSERT INTO server_config (server_name, server_url_template, server_type, priority) VALUES 
('VidSrc Primary', 'https://vidsrc.to/embed/movie/{tmdb_id}', 'vidsrc', 1),
('VidSrc Backup', 'https://vidsrc.vip/embed/movie/{tmdb_id}', 'vidsrc', 2),
('VidSrc Alt', 'https://vidsrc.xyz/embed/movie/{tmdb_id}', 'vidsrc', 3),
('YouTube Embed', 'https://www.youtube.com/embed/{youtube_id}', 'youtube', 4),
('Direct MP4', 'https://example.com/movies/{tmdb_id}.mp4', 'direct', 5);

-- Sample movie data (will be populated via TMDB API)
-- INSERT INTO movies (tmdb_id, title, overview, poster_path, release_date, vote_average) VALUES 
-- (238, 'The Godfather', 'Spanning the years 1945 to 1955, a chronicle of the fictional Italian-American Corleone crime family.', '/3bhkrj58Vtu7enYsRolD1fZdja1.jpg', '1972-03-14', 8.7);