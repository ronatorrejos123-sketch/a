<?php
/**
 * Logger Class
 * Handles all logging operations with rotation and levels
 */

class Logger {
    private static $logFile;
    private static $maxFileSize = 10 * 1024 * 1024; // 10MB
    private static $maxFiles = 5;

    /**
     * Initialize logger
     */
    public static function init() {
        self::$logFile = LOGS_PATH . '/app.log';
        
        // Create logs directory if it doesn't exist
        if (!is_dir(LOGS_PATH)) {
            mkdir(LOGS_PATH, 0755, true);
        }

        // Check file size and rotate if needed
        if (file_exists(self::$logFile) && filesize(self::$logFile) > self::$maxFileSize) {
            self::rotateLogs();
        }
    }

    /**
     * Log debug message
     */
    public static function debug($message, $context = []) {
        if (LOG_LEVEL === 'DEBUG' || DEBUG_MODE) {
            self::write('DEBUG', $message, $context);
        }
    }

    /**
     * Log info message
     */
    public static function info($message, $context = []) {
        if (in_array(LOG_LEVEL, ['DEBUG', 'INFO']) || DEBUG_MODE) {
            self::write('INFO', $message, $context);
        }
    }

    /**
     * Log warning message
     */
    public static function warning($message, $context = []) {
        if (in_array(LOG_LEVEL, ['DEBUG', 'INFO', 'WARNING']) || DEBUG_MODE) {
            self::write('WARNING', $message, $context);
        }
    }

    /**
     * Log error message
     */
    public static function error($message, $context = []) {
        self::write('ERROR', $message, $context);
    }

    /**
     * Log critical message
     */
    public static function critical($message, $context = []) {
        self::write('CRITICAL', $message, $context);
    }

    /**
     * Write log entry
     */
    private static function write($level, $message, $context = []) {
        if (!LOG_ERRORS && $level === 'ERROR') {
            return;
        }

        self::init();
        
        $timestamp = date('Y-m-d H:i:s');
        $contextStr = empty($context) ? '' : ' ' . json_encode($context);
        $logEntry = "[{$timestamp}] [{$level}] {$message}{$contextStr}" . PHP_EOL;
        
        // Add to log file
        file_put_contents(self::$logFile, $logEntry, FILE_APPEND | LOCK_EX);
        
        // Also log to PHP error log in production for critical errors
        if ($level === 'CRITICAL' || ($level === 'ERROR' && !DEBUG_MODE)) {
            error_log("MoviePlatform [{$level}]: {$message}");
        }
    }

    /**
     * Rotate log files
     */
    private static function rotateLogs() {
        for ($i = self::$maxFiles - 1; $i >= 1; $i--) {
            $oldFile = self::$logFile . '.' . $i;
            $newFile = self::$logFile . '.' . ($i + 1);
            
            if (file_exists($oldFile)) {
                if ($i === self::$maxFiles - 1) {
                    unlink($oldFile); // Remove oldest file
                } else {
                    rename($oldFile, $newFile);
                }
            }
        }
        
        // Rename current log file
        rename(self::$logFile, self::$logFile . '.1');
    }

    /**
     * Get recent log entries
     */
    public static function getRecentLogs($lines = 100) {
        if (!file_exists(self::$logFile)) {
            return [];
        }

        $logs = [];
        $file = new SplFileObject(self::$logFile);
        $file->seek(PHP_INT_MAX);
        $totalLines = $file->key();

        $startLine = max(0, $totalLines - $lines);
        $file->seek($startLine);

        while (!$file->eof()) {
            $logs[] = trim($file->fgets());
        }

        return array_reverse($logs);
    }

    /**
     * Clear old log entries
     */
    public static function clearOldLogs($days = 30) {
        $cutoffTime = time() - ($days * 24 * 60 * 60);
        
        // Clear main log file
        if (file_exists(self::$logFile) && filemtime(self::$logFile) < $cutoffTime) {
            file_put_contents(self::$logFile, '');
        }

        // Clear rotated log files
        for ($i = 1; $i <= self::$maxFiles; $i++) {
            $rotatedFile = self::$logFile . '.' . $i;
            if (file_exists($rotatedFile) && filemtime($rotatedFile) < $cutoffTime) {
                unlink($rotatedFile);
            }
        }
    }

    /**
     * Log admin activity
     */
    public static function adminActivity($adminId, $action, $targetType = null, $targetId = null, $details = []) {
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("
                INSERT INTO admin_logs (admin_id, action, target_type, target_id, details, ip_address, user_agent) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $adminId,
                $action,
                $targetType,
                $targetId,
                json_encode($details),
                $_SERVER['REMOTE_ADDR'] ?? '',
                $_SERVER['HTTP_USER_AGENT'] ?? ''
            ]);
        } catch (Exception $e) {
            self::error('Failed to log admin activity: ' . $e->getMessage());
        }
    }
}