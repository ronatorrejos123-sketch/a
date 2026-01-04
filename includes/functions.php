<?php
/**
 * Utility Functions
 * Common functions used throughout the application
 */

class Utils {
    
    /**
     * Generate URL-friendly slug from string
     */
    public static function generateSlug($string) {
        // Replace non letter or digits by -
        $string = preg_replace('~[^\pL\d]+~u', '-', $string);
        
        // Transliterate
        $string = iconv('utf-8', 'us-ascii//TRANSLIT', $string);
        
        // Remove unwanted characters
        $string = preg_replace('~[^-\w]+~', '', $string);
        
        // Trim
        $string = trim($string, '-');
        
        // Remove duplicate -
        $string = preg_replace('~-+~', '-', $string);
        
        // Lowercase
        $string = strtolower($string);
        
        return empty($string) ? 'n-a' : $string;
    }

    /**
     * Format file size for display
     */
    public static function formatFileSize($bytes) {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, 2) . ' ' . $units[$i];
    }

    /**
     * Format duration in seconds to HH:MM:SS
     */
    public static function formatDuration($seconds) {
        $hours = floor($seconds / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        $seconds = $seconds % 60;
        
        if ($hours > 0) {
            return sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
        } else {
            return sprintf('%02d:%02d', $minutes, $seconds);
        }
    }

    /**
     * Format date for display
     */
    public static function formatDate($date, $format = 'Y-m-d') {
        if (empty($date) || $date === '0000-00-00' || $date === '0000-00-00 00:00:00') {
            return 'N/A';
        }
        
        return date($format, strtotime($date));
    }

    /**
     * Get relative time (e.g., "2 hours ago")
     */
    public static function getRelativeTime($datetime) {
        $time = time() - strtotime($datetime);
        
        if ($time < 60) {
            return 'just now';
        } elseif ($time < 3600) {
            $mins = floor($time / 60);
            return $mins . ' minute' . ($mins > 1 ? 's' : '') . ' ago';
        } elseif ($time < 86400) {
            $hours = floor($time / 3600);
            return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
        } elseif ($time < 2592000) {
            $days = floor($time / 86400);
            return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
        } elseif ($time < 31536000) {
            $months = floor($time / 2592000);
            return $months . ' month' . ($months > 1 ? 's' : '') . ' ago';
        } else {
            $years = floor($time / 31536000);
            return $years . ' year' . ($years > 1 ? 's' : '') . ' ago';
        }
    }

    /**
     * Truncate text to specified length
     */
    public static function truncateText($text, $length = 150, $suffix = '...') {
        if (strlen($text) <= $length) {
            return $text;
        }
        
        return substr($text, 0, $length) . $suffix;
    }

    /**
     * Generate random string
     */
    public static function generateRandomString($length = 10, $characters = null) {
        if ($characters === null) {
            $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        }
        
        $randomString = '';
        for ($i = 0; $i < $length; $i++) {
            $randomString .= $characters[rand(0, strlen($characters) - 1)];
        }
        
        return $randomString;
    }

    /**
     * Validate and sanitize filename
     */
    public static function sanitizeFilename($filename) {
        // Remove any path information
        $filename = basename($filename);
        
        // Remove special characters
        $filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
        
        // Remove multiple underscores
        $filename = preg_replace('/_+/', '_', $filename);
        
        return $filename;
    }

    /**
     * Check if string is valid JSON
     */
    public static function isValidJson($string) {
        json_decode($string);
        return (json_last_error() === JSON_ERROR_NONE);
    }

    /**
     * Convert array to CSV string
     */
    public static function arrayToCsv($array, $delimiter = ',', $enclosure = '"') {
        $output = [];
        foreach ($array as $row) {
            $output[] = self::csvRow($row, $delimiter, $enclosure);
        }
        return implode("\n", $output);
    }

    /**
     * Convert single row to CSV
     */
    private static function csvRow($row, $delimiter, $enclosure) {
        $output = [];
        foreach ($row as $cell) {
            $cell = str_replace($enclosure, $enclosure . $enclosure, $cell);
            $output[] = $enclosure . $cell . $enclosure;
        }
        return implode($delimiter, $output);
    }

    /**
     * Get client user agent
     */
    public static function getUserAgent() {
        return $_SERVER['HTTP_USER_AGENT'] ?? '';
    }

    /**
     * Check if request is from mobile device
     */
    public static function isMobile() {
        $userAgent = self::getUserAgent();
        return preg_match('/android|webos|iphone|ipad|ipod|blackberry|iemobile|opera mini/i', $userAgent);
    }

    /**
     * Check if request is from tablet
     */
    public static function isTablet() {
        $userAgent = self::getUserAgent();
        return preg_match('/ipad|android(?!.*mobile)/i', $userAgent);
    }

    /**
     * Get device type
     */
    public static function getDeviceType() {
        if (self::isTablet()) {
            return 'tablet';
        } elseif (self::isMobile()) {
            return 'mobile';
        } else {
            return 'desktop';
        }
    }

    /**
     * Validate TMDB ID
     */
    public static function isValidTmdbId($id) {
        return is_numeric($id) && $id > 0;
    }

    /**
     * Validate YouTube video ID
     */
    public static function isValidYouTubeId($id) {
        return preg_match('/^[a-zA-Z0-9_-]{11}$/', $id);
    }

    /**
     * Extract YouTube video ID from URL
     */
    public static function extractYouTubeId($url) {
        $patterns = [
            '/youtube\.com\/watch\?v=([a-zA-Z0-9_-]{11})/',
            '/youtube\.com\/embed\/([a-zA-Z0-9_-]{11})/',
            '/youtu\.be\/([a-zA-Z0-9_-]{11})/',
            '/youtube\.com\/v\/([a-zA-Z0-9_-]{11})/'
        ];
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $url, $matches)) {
                return $matches[1];
            }
        }
        
        return false;
    }

    /**
     * Clean HTML output for display
     */
    public static function cleanHtml($html, $allowedTags = '<p><br><strong><em><ul><ol><li><a>') {
        return strip_tags($html, $allowedTags);
    }

    /**
     * Generate pagination HTML
     */
    public static function generatePagination($currentPage, $totalPages, $baseUrl, $queryParams = []) {
        if ($totalPages <= 1) {
            return '';
        }
        
        $html = '<nav class="pagination"><ul class="pagination-list">';
        
        // Previous button
        if ($currentPage > 1) {
            $prevParams = array_merge($queryParams, ['page' => $currentPage - 1]);
            $prevUrl = $baseUrl . '?' . http_build_query($prevParams);
            $html .= '<li><a href="' . htmlspecialchars($prevUrl) . '" class="pagination-btn">&laquo; Previous</a></li>';
        }
        
        // Page numbers
        $start = max(1, $currentPage - 2);
        $end = min($totalPages, $currentPage + 2);
        
        for ($i = $start; $i <= $end; $i++) {
            $pageParams = array_merge($queryParams, ['page' => $i]);
            $pageUrl = $baseUrl . '?' . http_build_query($pageParams);
            $active = ($i == $currentPage) ? ' active' : '';
            
            $html .= '<li><a href="' . htmlspecialchars($pageUrl) . '" class="pagination-btn' . $active . '">' . $i . '</a></li>';
        }
        
        // Next button
        if ($currentPage < $totalPages) {
            $nextParams = array_merge($queryParams, ['page' => $currentPage + 1]);
            $nextUrl = $baseUrl . '?' . http_build_query($nextParams);
            $html .= '<li><a href="' . htmlspecialchars($nextUrl) . '" class="pagination-btn">Next &raquo;</a></li>';
        }
        
        $html .= '</ul></nav>';
        
        return $html;
    }

    /**
     * Convert bytes to human readable format
     */
    public static function bytesToHuman($bytes) {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, 2) . ' ' . $units[$i];
    }

    /**
     * Check if URL is accessible
     */
    public static function isUrlAccessible($url, $timeout = 10) {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_NOBODY => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; MoviePlatform/1.0)'
        ]);
        
        curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        return $httpCode >= 200 && $httpCode < 400;
    }

    /**
     * Get image dimensions
     */
    public static function getImageDimensions($filePath) {
        if (!file_exists($filePath)) {
            return null;
        }
        
        $info = getimagesize($filePath);
        if ($info === false) {
            return null;
        }
        
        return [
            'width' => $info[0],
            'height' => $info[1],
            'type' => $info[2],
            'mime' => $info['mime']
        ];
    }

    /**
     * Resize image maintaining aspect ratio
     */
    public static function resizeImage($sourcePath, $destinationPath, $maxWidth, $maxHeight, $quality = 85) {
        $imageInfo = self::getImageDimensions($sourcePath);
        if (!$imageInfo) {
            return false;
        }
        
        $sourceWidth = $imageInfo['width'];
        $sourceHeight = $imageInfo['height'];
        
        // Calculate new dimensions
        $ratio = min($maxWidth / $sourceWidth, $maxHeight / $sourceHeight);
        $newWidth = intval($sourceWidth * $ratio);
        $newHeight = intval($sourceHeight * $ratio);
        
        // Create source image
        switch ($imageInfo['type']) {
            case IMAGETYPE_JPEG:
                $sourceImage = imagecreatefromjpeg($sourcePath);
                break;
            case IMAGETYPE_PNG:
                $sourceImage = imagecreatefrompng($sourcePath);
                break;
            case IMAGETYPE_WEBP:
                $sourceImage = imagecreatefromwebp($sourcePath);
                break;
            default:
                return false;
        }
        
        if (!$sourceImage) {
            return false;
        }
        
        // Create resized image
        $resizedImage = imagecreatetruecolor($newWidth, $newHeight);
        
        // Preserve transparency for PNG and WebP
        if ($imageInfo['type'] == IMAGETYPE_PNG || $imageInfo['type'] == IMAGETYPE_WEBP) {
            imagealphablending($resizedImage, false);
            imagesavealpha($resizedImage, true);
            $transparent = imagecolorallocatealpha($resizedImage, 255, 255, 255, 127);
            imagefill($resizedImage, 0, 0, $transparent);
        }
        
        imagecopyresampled($resizedImage, $sourceImage, 0, 0, 0, 0, $newWidth, $newHeight, $sourceWidth, $sourceHeight);
        
        // Save resized image
        $result = false;
        switch ($imageInfo['type']) {
            case IMAGETYPE_JPEG:
                $result = imagejpeg($resizedImage, $destinationPath, $quality);
                break;
            case IMAGETYPE_PNG:
                $result = imagepng($resizedImage, $destinationPath, intval((100 - $quality) / 10));
                break;
            case IMAGETYPE_WEBP:
                $result = imagewebp($resizedImage, $destinationPath, $quality);
                break;
        }
        
        imagedestroy($sourceImage);
        imagedestroy($resizedImage);
        
        return $result;
    }
}