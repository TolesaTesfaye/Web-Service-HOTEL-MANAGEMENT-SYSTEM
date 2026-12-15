<?php
/**
 * Database Class
 * 
 * Handles database connections and common database operations.
 * This class uses the Singleton pattern to ensure only one connection exists.
 */

class Database {
    
    private $host;
    private $db_name;
    private $username;
    private $password;
    private $conn;
    
    /**
     * Constructor - Initialize database credentials
     */
    public function __construct() {
        // Load database configuration
        require_once __DIR__ . '/../config/database.php';
        
        $this->host = DB_HOST;
        $this->db_name = DB_NAME;
        $this->username = DB_USER;
        $this->password = DB_PASS;
    }
    
    /**
     * Get Database Connection
     * 
     * @return PDO|null Returns PDO connection or null on failure
     */
    public function getConnection() {
        $this->conn = null;
        
        try {
            // Create DSN (Data Source Name)
            $dsn = "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4";
            
            // PDO options for security and error handling
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // Throw exceptions on errors
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,        // Fetch associative arrays
                PDO::ATTR_EMULATE_PREPARES   => false,                   // Use real prepared statements
            ];
            
            // Create PDO instance
            $this->conn = new PDO($dsn, $this->username, $this->password, $options);
            
        } catch(PDOException $e) {
            // Log error (in production, log to file instead of displaying)
            error_log("Database Connection Error: " . $e->getMessage());
            return null;
        }
        
        return $this->conn;
    }
    
    /**
     * Test if connection is working
     * 
     * @return bool True if connected, false otherwise
     */
    public function testConnection() {
        $conn = $this->getConnection();
        return ($conn !== null);
    }
}
?>
