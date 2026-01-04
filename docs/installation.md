# Movie Streaming Platform - Installation Guide

## Overview
This is a complete movie streaming platform built with pure PHP, MySQL, and modern web technologies including PWA capabilities.

## System Requirements

### Server Requirements
- **PHP**: 7.4 or higher (8.0+ recommended)
- **MySQL**: 5.7 or higher (8.0+ recommended)
- **Web Server**: Apache 2.4+ or Nginx 1.18+
- **SSL Certificate**: Required for PWA features and video streaming
- **Disk Space**: Minimum 1GB (depends on content)

### PHP Extensions Required
- `pdo_mysql`
- `curl`
- `json`
- `mbstring`
- `gd` (for image processing)
- `zip` (for file uploads)

### Optional but Recommended
- `opcache` (for performance)
- `redis` (for caching)
- `ffmpeg` (for video processing)

## Installation Steps

### 1. Download and Extract
```bash
# Download the project files
# Extract to your web server directory
cd /var/www/html/movie-platform
```

### 2. Database Setup
```bash
# Import the database schema
mysql -u root -p < database/setup.sql

# Or via phpMyAdmin:
# Import database/setup.sql
```

### 3. Configuration
```bash
# Copy and edit configuration
cp includes/config.php.example includes/config.php

# Edit the configuration file
nano includes/config.php
```

#### Required Configuration
```php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'movie_streaming');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_password');

// API Keys (Get from respective services)
define('TMDB_API_KEY', 'your_tmdb_api_key');
define('YOUTUBE_API_KEY', 'your_youtube_api_key');

// Base URL (Change to your domain)
define('BASE_URL', 'https://yourdomain.com');

// Security
define('SECRET_KEY', 'your-secret-key-change-this-in-production');
```

### 4. API Keys Setup

#### TMDB API Key
1. Visit [TMDB](https://www.themoviedb.org/)
2. Create an account
3. Go to Settings > API
4. Request an API key
5. Add to configuration

#### YouTube Data API Key
1. Visit [Google Cloud Console](https://console.cloud.google.com/)
2. Create a new project or select existing
3. Enable YouTube Data API v3
4. Create credentials (API Key)
5. Add to configuration

### 5. File Permissions
```bash
# Set proper permissions
chmod 755 .
chmod 644 includes/*.php
chmod 755 admin/
chmod 755 api/
chmod 755 assets/
chmod 755 logs/
chmod 755 cache/

# Create writable directories
mkdir -p logs
mkdir -p cache
chmod 755 logs cache
```

### 6. Create Admin User
```bash
# Run the admin creation script
php scripts/create_admin.php

# Or manually create admin user in database:
# Use default credentials: admin / admin123
```

### 7. Web Server Configuration

#### Apache Configuration
Create `.htaccess` in root directory:
```apache
RewriteEngine On

# Enable HTTPS redirect
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]

# Security headers
Header always set X-Content-Type-Options nosniff
Header always set X-Frame-Options DENY
Header always set X-XSS-Protection "1; mode=block"

# Pretty URLs (optional)
RewriteRule ^movie/([^/]+)/?$ movie.php?id=$1 [L,QSA]
```

#### Nginx Configuration
```nginx
server {
    listen 443 ssl http2;
    server_name yourdomain.com;
    root /var/www/html/movie-platform;
    index index.php index.html;

    # SSL configuration
    ssl_certificate /path/to/certificate.crt;
    ssl_certificate_key /path/to/private.key;

    # PHP handling
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.0-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    # Security headers
    add_header X-Content-Type-Options nosniff;
    add_header X-Frame-Options DENY;
    add_header X-XSS-Protection "1; mode=block";

    # PWA headers
    add_header Service-Worker-Allowed "/";

    # Cache static assets
    location ~* \.(css|js|png|jpg|jpeg|gif|ico|svg)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
    }
}
```

### 8. SSL Certificate
Install SSL certificate for HTTPS:
```bash
# Using Let's Encrypt
certbot --apache -d yourdomain.com
# OR
certbot --nginx -d yourdomain.com
```

### 9. Testing Installation
1. Visit your domain
2. Check if frontend loads
3. Access admin panel: `https://yourdomain.com/admin/`
4. Login with created credentials
5. Test adding a movie via TMDB

## Troubleshooting

### Common Issues

#### Database Connection Failed
- Check database credentials
- Ensure MySQL service is running
- Verify database exists
- Check PHP MySQL extension

#### API Errors
- Verify API keys are correct
- Check internet connection
- Ensure API rate limits aren't exceeded
- Check server logs

#### Permission Denied
- Check file/folder permissions
- Ensure web server can write to logs/cache
- Verify SELinux/AppArmor settings

#### Video Player Issues
- Check CORS headers
- Verify HTTPS is enabled
- Test different video sources
- Check browser console for errors

#### PWA Not Working
- Ensure HTTPS is enabled
- Check service worker registration
- Verify manifest.json is accessible
- Clear browser cache

### Log Files
Check these log files for errors:
- `logs/app.log` - Application logs
- `logs/error.log` - PHP error log
- Web server error log
- Browser console (F12)

### Performance Optimization

#### Enable OPcache
```ini
; In php.ini
opcache.enable=1
opcache.memory_consumption=128
opcache.max_accelerated_files=4000
opcache.revalidate_freq=2
```

#### Database Optimization
```sql
-- Add indexes for better performance
CREATE INDEX idx_movies_search ON movies(title, original_title);
CREATE INDEX idx_movies_release_date ON movies(release_date);
CREATE INDEX idx_movies_rating ON movies(vote_average);
```

#### Caching
Enable Redis or Memcached for better performance:
```php
// In config.php
define('USE_REDIS', true);
define('REDIS_HOST', 'localhost');
define('REDIS_PORT', 6379);
```

## Security Checklist

- [ ] Change default admin password
- [ ] Use strong SECRET_KEY
- [ ] Enable HTTPS
- [ ] Update PHP to latest version
- [ ] Configure firewall
- [ ] Regular security updates
- [ ] Monitor logs for suspicious activity
- [ ] Use secure database credentials
- [ ] Enable server security headers
- [ ] Regular backups

## Backup and Maintenance

### Database Backup
```bash
# Daily backup script
mysqldump -u root -p movie_streaming > backup_$(date +%Y%m%d).sql
```

### File Backup
```bash
# Backup uploaded files and logs
tar -czf files_backup_$(date +%Y%m%d).tar.gz cache/ logs/ assets/uploads/
```

### Maintenance Tasks
- Regular database cleanup
- Log rotation
- Cache clearing
- Security updates
- Performance monitoring

## Support

For issues and support:
1. Check logs for errors
2. Review this documentation
3. Check GitHub issues
4. Contact support team

## Next Steps

After installation:
1. Configure streaming servers
2. Import initial movie content
3. Customize branding
4. Set up monitoring
5. Configure backups
6. Security hardening