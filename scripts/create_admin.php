<?php
/**
 * Admin User Creation Script
 * Creates initial admin user for the movie platform
 */

// Include configuration
define('MOVIE_PLATFORM', true);
require_once '../includes/config.php';

try {
    $db = Database::getInstance();
    
    // Check if admin already exists
    $existing = $db->fetch("SELECT COUNT(*) as count FROM admin_users");
    
    if ($existing['count'] > 0) {
        echo "Admin user already exists. This script is for initial setup only.\n";
        echo "Existing admin users:\n";
        
        $admins = $db->fetchAll("SELECT username, email, role, created_at FROM admin_users");
        foreach ($admins as $admin) {
            echo "- {$admin['username']} ({$admin['email']}) - {$admin['role']} - Created: {$admin['created_at']}\n";
        }
        exit(1);
    }
    
    // Get admin credentials
    echo "=== Movie Platform Admin Setup ===\n\n";
    
    $username = readline("Enter admin username (default: admin): ") ?: 'admin';
    $email = readline("Enter admin email (default: admin@example.com): ") ?: 'admin@example.com';
    $password = readline("Enter admin password (default: admin123): ") ?: 'admin123';
    $role = readline("Enter role (super_admin/admin/editor, default: super_admin): ") ?: 'super_admin';
    
    // Validate input
    if (empty($username) || empty($email) || empty($password)) {
        throw new Exception("Username, email, and password are required");
    }
    
    if (!in_array($role, ['super_admin', 'admin', 'editor'])) {
        throw new Exception("Invalid role. Must be super_admin, admin, or editor");
    }
    
    if (!Security::validateEmail($email)) {
        throw new Exception("Invalid email address");
    }
    
    if (strlen($password) < 6) {
        throw new Exception("Password must be at least 6 characters long");
    }
    
    // Check if username or email already exists
    $existing = $db->fetch("SELECT id FROM admin_users WHERE username = ? OR email = ?", [$username, $email]);
    if ($existing) {
        throw new Exception("Username or email already exists");
    }
    
    // Hash password
    $passwordHash = Security::hashPassword($password);
    
    // Insert admin user
    $sql = "INSERT INTO admin_users (username, email, password_hash, role) VALUES (?, ?, ?, ?)";
    $adminId = $db->insert($sql, [$username, $email, $passwordHash, $role]);
    
    // Log the creation
    Logger::info('Admin user created via setup script', [
        'admin_id' => $adminId,
        'username' => $username,
        'email' => $email,
        'role' => $role
    ]);
    
    echo "\n=== Setup Complete ===\n";
    echo "Admin user created successfully!\n\n";
    echo "Credentials:\n";
    echo "Username: {$username}\n";
    echo "Email: {$email}\n";
    echo "Password: {$password}\n";
    echo "Role: {$role}\n";
    echo "Admin ID: {$adminId}\n\n";
    echo "You can now login at: " . BASE_URL . "/admin/\n\n";
    echo "IMPORTANT: Please change the default password after first login!\n";
    
} catch (Exception $e) {
    echo "Setup failed: " . $e->getMessage() . "\n";
    exit(1);
}