<?php
// Test script for admin authentication

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/lib/auth.php';

echo "Testing admin authentication...\n";

try {
    $pdo = getDbConnection();
    echo "Database connection successful\n";
    
    // Test password hashing
    $password = 'admin123';
    $hashed = password_hash($password, PASSWORD_DEFAULT);
    echo "Hashed password for 'admin123': " . $hashed . "\n";
    
    // Verify password
    if (password_verify($password, $hashed)) {
        echo "Password verification successful\n";
    } else {
        echo "Password verification failed\n";
    }
    
    echo "Test completed successfully\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>