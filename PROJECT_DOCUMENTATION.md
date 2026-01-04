# Movie Streaming Platform

A complete, production-ready movie streaming web application built with pure PHP, MySQL, and modern web technologies.

## 🎬 Features

### Core Functionality
- **Multi-Player Video System**: Plyr.io, YouTube embed, and Shaka Player with DRM support
- **Multi-Server Streaming**: Primary and fallback streaming servers with automatic failover
- **Admin Panel**: Complete CRUD operations with TMDB and YouTube API integration
- **PWA Support**: Offline functionality, app-like experience, and push notifications
- **Responsive Design**: Mobile-first approach with Smart TV compatibility

### Security & Performance
- **SQL Injection Prevention**: Using prepared statements
- **XSS Protection**: Input sanitization and output encoding
- **CSRF Protection**: Token-based form security
- **Rate Limiting**: API and login attempt protection
- **Caching System**: Optimized performance with API response caching
- **Error Handling**: Comprehensive logging and error management

### APIs Integration
- **TMDB API**: Automatic movie metadata fetching with cast, crew, and ratings
- **YouTube API**: Trailer integration and direct video streaming
- **VidSrc Integration**: Multiple streaming server fallbacks

## 🏗️ Architecture

### Technology Stack
- **Backend**: Pure PHP (no frameworks)
- **Database**: MySQL with optimized schema
- **Frontend**: Modern CSS with Grid, Flexbox, and clamp() functions
- **Video Players**: Plyr.io, YouTube embed, Shaka Player with DRM
- **PWA**: Service worker and web app manifest

### Database Schema
- **movies**: Movie metadata with TMDB integration
- **streaming_sources**: Multiple server configurations
- **admin_users**: Secure admin authentication
- **api_cache**: Performance optimization
- **admin_logs**: Activity tracking
- **server_config**: Streaming server management

## 📁 Project Structure

```
movie-platform/
├── admin/                    # Admin panel interface
│   ├── index.php            # Login page
│   ├── dashboard.php        # Admin dashboard
│   ├── movies.php           # Movie management
│   ├── movie-forms.php      # Add/edit forms
│   └── movie-list.php       # Movie listing
├── api/                     # API integrations
│   ├── tmdb.php            # TMDB API class
│   ├── youtube.php         # YouTube API class
│   ├── cache.php           # API caching
│   ├── tmdb-proxy.php      # TMDB proxy endpoint
│   └── youtube-proxy.php   # YouTube proxy endpoint
├── assets/                 # Static assets
│   ├── css/               # Stylesheets
│   │   ├── main.css       # Frontend styles
│   │   └── admin.css      # Admin styles
│   ├── js/                # JavaScript
│   │   ├── main.js        # Frontend functionality
│   │   └── admin.js       # Admin functionality
│   ├── images/            # Images and icons
│   └── icons/             # PWA icons
├── includes/               # Core PHP classes
│   ├── config.php         # Configuration
│   ├── database.php       # Database connection
│   ├── functions.php      # Utility functions
│   ├── security.php       # Security functions
│   └── logger.php         # Logging system
├── player/                 # Video player components
│   └── VideoPlayer.php    # Player management
├── pwa/                    # PWA files
│   ├── manifest.json      # Web app manifest
│   └── service-worker.js  # Service worker
├── database/               # Database files
│   └── setup.sql          # Database schema
├── scripts/                # Utility scripts
│   └── create_admin.php   # Admin creation
├── logs/                   # Log files
├── cache/                  # Cache directory
└── docs/                   # Documentation
    └── installation.md    # Setup guide
```

## 🚀 Quick Start

### 1. Installation
```bash
# 1. Upload files to web server
# 2. Import database
mysql -u root -p < database/setup.sql

# 3. Configure API keys in includes/config.php
# 4. Create admin user
php scripts/create_admin.php
```

### 2. API Keys Setup
- **TMDB API**: Get from [themoviedb.org](https://www.themoviedb.org/)
- **YouTube API**: Get from [Google Cloud Console](https://console.cloud.google.com/)

### 3. Access
- **Frontend**: `https://yourdomain.com/`
- **Admin Panel**: `https://yourdomain.com/admin/`

## 🎯 Key Features

### Admin Panel
- **Movie Management**: Add, edit, delete movies
- **Bulk Operations**: Import multiple movies
- **TMDB Integration**: Auto-fetch metadata
- **YouTube Integration**: Add trailers and videos
- **Server Management**: Configure streaming sources
- **Activity Logs**: Track all admin actions

### Frontend Features
- **Search & Filter**: Advanced movie discovery
- **Multiple Players**: Automatic player selection
- **Responsive Design**: Mobile and TV optimized
- **PWA Support**: Offline functionality
- **Performance**: Optimized loading and caching

### Video Players
1. **Plyr.io**: MP4/WebM files with quality controls
2. **YouTube**: Embedded player for YouTube videos
3. **Shaka Player**: DASH with DRM support

### Streaming Servers
- Primary: VidSrc API
- Fallbacks: Multiple backup servers
- Health monitoring and automatic failover

## 🔧 Configuration

### Database Settings
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'movie_streaming');
define('DB_USER', 'your_user');
define('DB_PASS', 'your_password');
```

### API Keys
```php
define('TMDB_API_KEY', 'your_tmdb_key');
define('YOUTUBE_API_KEY', 'your_youtube_key');
```

### Security
```php
define('SECRET_KEY', 'your-secret-key');
define('CSRF_TOKEN_NAME', 'csrf_token');
```

## 📱 PWA Features

### Capabilities
- **Offline Mode**: Cache important content
- **App-like Experience**: Install to home screen
- **Push Notifications**: New movie alerts
- **Background Sync**: Sync data when online
- **Auto Updates**: Seamless app updates

### Installation
Users can install the app from their browser's menu or when prompted.

## 🛡️ Security Features

### Authentication
- Secure admin login with rate limiting
- Password hashing with PHP's password_hash()
- Session management with secure cookies
- CSRF protection for all forms

### Input Validation
- SQL injection prevention with prepared statements
- XSS protection with input sanitization
- File upload validation and security
- URL validation and sanitization

### Security Headers
- X-Content-Type-Options
- X-Frame-Options
- X-XSS-Protection
- Content Security Policy

## 📊 Performance

### Optimization
- **Caching**: API responses and database queries
- **Image Optimization**: Lazy loading and compression
- **Minification**: CSS and JavaScript optimization
- **CDN Ready**: Static asset delivery optimization

### Monitoring
- **Error Logging**: Comprehensive error tracking
- **Performance Logs**: Response time monitoring
- **Health Checks**: Server status monitoring

## 🔄 Updates & Maintenance

### Regular Tasks
- Database cleanup and optimization
- Cache clearing and refresh
- Log rotation and archival
- Security updates and patches

### Backup Strategy
- Database backups (daily)
- File backups (weekly)
- Configuration backups
- Recovery procedures

## 🎨 Customization

### Theming
- CSS variables for easy customization
- Modular CSS architecture
- Responsive breakpoints
- Dark/light theme support

### Branding
- Logo and icon customization
- Color scheme modification
- Typography adjustments
- Content management

## 📈 Analytics & Monitoring

### Built-in Features
- Admin activity logging
- Video view tracking
- Performance monitoring
- Error reporting

### Integration Ready
- Google Analytics
- Custom analytics
- Monitoring services
- Alert systems

## 🤝 Support

### Documentation
- Installation guide
- API documentation
- Configuration reference
- Troubleshooting guide

### Common Issues
- Database connection problems
- API key configuration
- Video player issues
- PWA installation problems

## 📄 License

This project is provided as-is for educational and commercial use. Please ensure compliance with all applicable API terms of service and content licensing agreements.

## 🚀 Production Deployment

### Checklist
- [ ] SSL certificate installed
- [ ] API keys configured
- [ ] Admin credentials changed
- [ ] Database optimized
- [ ] Caching enabled
- [ ] Security headers configured
- [ ] Backup system implemented
- [ ] Monitoring setup
- [ ] Error logging configured
- [ ] Performance optimized

### Performance Tuning
- Enable OPcache
- Configure database indexes
- Set up Redis/Memcached
- Optimize images
- Enable gzip compression
- Configure CDN (optional)

---

Built with ❤️ using pure PHP, MySQL, and modern web technologies.