<?php
/**
 * Database Configuration File
 * 
 * This file contains database connection settings for the Hotel Management System.
 * Update these values according to your local MySQL setup.
 */

// Database configuration constants
define('DB_HOST', 'localhost');        // MySQL server (usually localhost for XAMPP)
define('DB_NAME', 'hotel_management_system');  // Database name
define('DB_USER', 'root');             // MySQL username (default: root for XAMPP)
define('DB_PASS', '');                 // MySQL password (default: empty for XAMPP)
define('DB_CHARSET', 'utf8mb4');       // Character set for proper text encoding

/**
 * Get PDO Database Connection
 * 
 * This function creates and returns a PDO connection to the database.
 * PDO (PHP Data Objects) provides a secure way to interact with MySQL.
 * 
 * @return PDO Database connection object
 * @throws PDOException If connection fails
 */
function getDBConnection() {
    try {
        // Create DSN (Data Source Name) string
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        
        // PDO options for better security and error handling
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // Throw exceptions on errors
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,        // Fetch associative arrays
            PDO::ATTR_EMULATE_PREPARES   => false,                   // Use real prepared statements
        ];
        
        // Create and return PDO connection
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        
        return $pdo;
        
    } catch (PDOException $e) {
        // Log error message (in production, log to file instead of displaying)
        error_log("Database Connection Error: " . $e->getMessage());
        
        // Show user-friendly error message
        die("Database connection failed. Please check your configuration.");
    }
}

/**
 * Test database connection
 * Returns true if connection successful, false otherwise
 */
function testConnection() {
    try {
        $pdo = getDBConnection();
        return true;
    } catch (Exception $e) {
        return false;
    }
}
?>
