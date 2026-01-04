# Movie Streaming Platform

A comprehensive movie streaming web application built with pure PHP, MySQL, and modern web technologies.

## Features

- **Admin Panel**: Complete CRUD operations for movies with TMDB and YouTube API integration
- **Frontend**: Multi-player video system with Plyr.io, YouTube embed, and Shaka Player
- **PWA**: Progressive Web App with offline capabilities
- **Multi-Server**: Primary and fallback streaming servers
- **Security**: SQL injection prevention, XSS protection, CSRF tokens
- **Responsive**: Mobile-first design with Smart TV compatibility

## Tech Stack

- Backend: Pure PHP (no frameworks)
- Database: MySQL
- Frontend: CSS Grid, Flexbox, clamp() functions
- Video Players: Plyr.io, YouTube, Shaka Player with DRM
- APIs: TMDB and YouTube integration
- PWA: Service worker and manifest

## Quick Start

1. Upload files to your web server
2. Import `database/setup.sql` to MySQL
3. Configure `includes/config.php` with your API keys
4. Run `scripts/create_admin.php` to create admin user
5. Access admin panel at `/admin/`

## Requirements

- PHP 7.4+
- MySQL 5.7+
- Apache/Nginx web server
- TMDB API key
- YouTube Data API key

## Documentation

See `/docs/` directory for detailed setup and configuration guides.