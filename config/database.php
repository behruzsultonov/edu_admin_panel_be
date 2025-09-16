<?php
// Educational Platform Database Configuration

// Enable error display for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

function getDbConnection() {
    $host = 'k98108ya.beget.tech';
    $db   = 'k98108ya_edu';
    $user = 'k98108ya_edu';
    $pass = '0O!MPiBGK%H%';
    $charset = 'utf8mb4';
    
    $dsn = "mysql:host=$host;dbname=$db;charset=$charset";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    
    try {
        return new PDO($dsn, $user, $pass, $options);
    } catch (PDOException $e) {
        // Return error as JSON response instead of exiting
        http_response_code(500);
        echo json_encode([
            'error' => true,
            'message' => 'Database connection failed',
            'details' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
        exit;
    }
}
?>