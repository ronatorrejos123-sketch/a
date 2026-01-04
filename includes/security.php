<?php
/**
 * Security Functions
 * CSRF protection, input sanitization, and authentication
 */

class Security {
    
    /**
     * Generate CSRF token
     */
    public static function generateCSRFToken() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $token = bin2hex(random_bytes(32));
        $_SESSION['csrf_token'] = $token;
        $_SESSION['csrf_token_time'] = time();
        
        return $token;
    }

    /**
     * Validate CSRF token
     */
    public static function validateCSRFToken($token) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION['csrf_token']) || !isset($_SESSION['csrf_token_time'])) {
            return false;
        }
        
        // Check if token is expired (1 hour)
        if (time() - $_SESSION['csrf_token_time'] > 3600) {
            unset($_SESSION['csrf_token']);
            unset($_SESSION['csrf_token_time']);
            return false;
        }
        
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Sanitize input data
     */
    public static function sanitizeInput($data) {
        if (is_array($data)) {
            return array_map([self::class, 'sanitizeInput'], $data);
        }
        
        // Remove null bytes
        $data = str_replace(chr(0), '', $data);
        
        // Trim whitespace
        $data = trim($data);
        
        // Remove dangerous characters for XSS prevention
        $data = strip_tags($data);
        
        // Convert special characters to HTML entities
        $data = htmlspecialchars($data, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        
        return $data;
    }

    /**
     * Sanitize for database insertion
     */
    public static function sanitizeForDB($data) {
        if (is_array($data)) {
            return array_map([self::class, 'sanitizeForDB'], $data);
        }
        
        // For database, we use prepared statements, so basic sanitization
        return addslashes(trim($data));
    }

    /**
     * Validate email address
     */
    public static function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Validate URL
     */
    public static function validateURL($url) {
        return filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

    /**
     * Generate secure random password
     */
    public static function generatePassword($length = 12) {
        $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*';
        return substr(str_shuffle($chars), 0, $length);
    }

    /**
     * Hash password
     */
    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    /**
     * Verify password
     */
    public static function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }

    /**
     * Rate limiting check
     */
    public static function checkRateLimit($identifier, $maxAttempts = 5, $timeWindow = 300) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $key = 'rate_limit_' . md5($identifier);
        
        if (!isset($_SESSION[$key])) {
            $_SESSION[$key] = [
                'attempts' => 1,
                'first_attempt' => time()
            ];
            return true;
        }
        
        $rateData = $_SESSION[$key];
        
        // Reset if time window has passed
        if (time() - $rateData['first_attempt'] > $timeWindow) {
            $_SESSION[$key] = [
                'attempts' => 1,
                'first_attempt' => time()
            ];
            return true;
        }
        
        // Check if limit exceeded
        if ($rateData['attempts'] >= $maxAttempts) {
            return false;
        }
        
        // Increment attempts
        $_SESSION[$key]['attempts']++;
        return true;
    }

    /**
     * Get client IP address
     */
    public static function getClientIP() {
        $ipKeys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
        
        foreach ($ipKeys as $key) {
            if (array_key_exists($key, $_SERVER) === true) {
                foreach (explode(',', $_SERVER[$key]) as $ip) {
                    $ip = trim($ip);
                    
                    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                        return $ip;
                    }
                }
            }
        }
        
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    /**
     * Check if request is AJAX
     */
    public static function isAjax() {
        return isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    /**
     * Validate file upload
     */
    public static function validateFileUpload($file, $allowedTypes = ['jpg', 'jpeg', 'png', 'webp'], $maxSize = 5242880) {
        $errors = [];
        
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'File upload error';
            return $errors;
        }
        
        if ($file['size'] > $maxSize) {
            $errors[] = 'File too large';
        }
        
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, $allowedTypes)) {
            $errors[] = 'Invalid file type';
        }
        
        // Check MIME type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        $allowedMimes = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp'
        ];
        
        if ($mimeType !== $allowedMimes[$extension]) {
            $errors[] = 'Invalid MIME type';
        }
        
        return $errors;
    }

    /**
     * Secure session start
     */
    public static function secureSessionStart() {
        if (session_status() === PHP_SESSION_NONE) {
            // Secure session configuration
            ini_set('session.cookie_httponly', 1);
            ini_set('session.cookie_secure', isset($_SERVER['HTTPS']));
            ini_set('session.cookie_samesite', 'Strict');
            ini_set('session.use_strict_mode', 1);
            ini_set('session.gc_maxlifetime', SESSION_LIFETIME);
            
            session_start();
            
            // Regenerate session ID periodically
            if (!isset($_SESSION['last_regeneration'])) {
                $_SESSION['last_regeneration'] = time();
            } elseif (time() - $_SESSION['last_regeneration'] > 300) {
                session_regenerate_id(true);
                $_SESSION['last_regeneration'] = time();
            }
        }
    }

    /**
     * Check admin authentication
     */
    public static function checkAdminAuth() {
        self::secureSessionStart();
        
        if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
            return false;
        }
        
        // Check session timeout
        if (isset($_SESSION['admin_last_activity'])) {
            if (time() - $_SESSION['admin_last_activity'] > SESSION_LIFETIME) {
                self::adminLogout();
                return false;
            }
        }
        
        $_SESSION['admin_last_activity'] = time();
        return true;
    }

    /**
     * Admin login
     */
    public static function adminLogin($username, $password) {
        $db = Database::getInstance();
        
        // Rate limiting
        $ip = self::getClientIP();
        if (!self::checkRateLimit($ip . '_login', MAX_LOGIN_ATTEMPTS, LOGIN_LOCKOUT_TIME)) {
            throw new Exception('Too many login attempts. Please try again later.');
        }
        
        // Get admin user
        $admin = $db->fetch("SELECT * FROM admin_users WHERE username = ? AND is_active = 1", [$username]);
        
        if (!$admin || !self::verifyPassword($password, $admin['password_hash'])) {
            Logger::warning('Failed admin login attempt', [
                'username' => $username,
                'ip' => $ip
            ]);
            throw new Exception('Invalid credentials');
        }
        
        // Update last login
        $db->update("UPDATE admin_users SET last_login = NOW() WHERE id = ?", [$admin['id']]);
        
        // Set session
        self::secureSessionStart();
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        $_SESSION['admin_role'] = $admin['role'];
        $_SESSION['admin_last_activity'] = time();
        
        Logger::adminActivity($admin['id'], 'LOGIN', null, null, ['username' => $username]);
        
        return true;
    }

    /**
     * Admin logout
     */
    public static function adminLogout() {
        self::secureSessionStart();
        
        if (isset($_SESSION['admin_id'])) {
            Logger::adminActivity($_SESSION['admin_id'], 'LOGOUT');
        }
        
        session_destroy();
        session_start();
        session_regenerate_id(true);
    }

    /**
     * Get current admin ID
     */
    public static function getCurrentAdminId() {
        self::secureSessionStart();
        return $_SESSION['admin_id'] ?? null;
    }

    /**
     * Check admin permission
     */
    public static function checkAdminPermission($requiredRole = 'admin') {
        if (!self::checkAdminAuth()) {
            return false;
        }
        
        $roles = ['editor' => 1, 'admin' => 2, 'super_admin' => 3];
        $currentRole = $_SESSION['admin_role'] ?? '';
        
        return ($roles[$currentRole] ?? 0) >= ($roles[$requiredRole] ?? 0);
    }
}