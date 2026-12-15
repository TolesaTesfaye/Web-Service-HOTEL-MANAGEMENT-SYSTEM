<?php
/**
 * User Class
 * 
 * Handles user registration, authentication, and management.
 */

require_once 'Database.php';

class User {
    
    private $conn;
    private $table_name = "users";
    
    // User properties
    public $user_id;
    public $username;
    public $email;
    public $password;
    public $full_name;
    public $phone;
    public $role;
    public $status;
    
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }
    
    /**
     * Login user
     */
    public function login($username, $password) {
        $query = "SELECT user_id, username, email, password, full_name, phone, role, status
                  FROM " . $this->table_name . "
                  WHERE (username = ? OR email = ?)
                  AND status = 'active'
                  LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$username, $username]);
        
        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (password_verify($password, $row['password'])) {
                unset($row['password']);
                return $row;
            }
        }
        
        return false;
    }
    
    /**
     * Register new user
     */
    public function register() {
        if (empty($this->username) || empty($this->email) || empty($this->password)) {
            return "All fields are required";
        }
        
        if (!filter_var($this->email, FILTER_VALIDATE_EMAIL)) {
            return "Invalid email format";
        }
        
        $query = "INSERT INTO " . $this->table_name . "
                  (username, email, password, full_name, phone, role, status)
                  VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->conn->prepare($query);
        
        $hashed_password = password_hash($this->password, PASSWORD_BCRYPT);
        $this->role = $this->role ?? 'customer';
        $this->status = $this->status ?? 'active';
        
        if ($stmt->execute([$this->username, $this->email, $hashed_password, $this->full_name, $this->phone, $this->role, $this->status])) {
            $this->user_id = $this->conn->lastInsertId();
            return true;
        }
        
        return "Registration failed";
    }
    
    /**
     * Get user by ID
     */
    public function getUserById($user_id) {
        $query = "SELECT user_id, username, email, full_name, phone, role, status, created_at
                  FROM " . $this->table_name . "
                  WHERE user_id = ?
                  LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$user_id]);
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get all users
     */
    public function getAllUsers($role = null) {
        $query = "SELECT user_id, username, email, full_name, phone, role, status, created_at
                  FROM " . $this->table_name;
        
        $params = [];
        if ($role) {
            $query .= " WHERE role = ?";
            $params[] = $role;
        }
        
        $query .= " ORDER BY created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Update user
     */
    public function update() {
        $query = "UPDATE " . $this->table_name . "
                  SET full_name = ?, phone = ?, email = ?
                  WHERE user_id = ?";
        
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([$this->full_name, $this->phone, $this->email, $this->user_id]);
    }
    
    /**
     * Delete user
     */
    public function delete($user_id) {
        $query = "DELETE FROM " . $this->table_name . " WHERE user_id = ?";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([$user_id]);
    }
    
    /**
     * Create user (used for registration and admin creating users)
     */
    public function create($userData) {
        $query = "INSERT INTO " . $this->table_name . "
                  (username, email, password, full_name, phone, role, status)
                  VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->conn->prepare($query);
        
        $hashed_password = password_hash($userData['password'], PASSWORD_BCRYPT);
        $role = $userData['role'] ?? 'customer';
        $status = $userData['status'] ?? 'active';
        
        if ($stmt->execute([
            $userData['username'], 
            $userData['email'], 
            $hashed_password, 
            $userData['full_name'], 
            $userData['phone'] ?? null, 
            $role, 
            $status
        ])) {
            return $this->conn->lastInsertId();
        }
        
        return false;
    }
    
    /**
     * Check if username exists
     */
    public function usernameExists($username) {
        $query = "SELECT user_id FROM " . $this->table_name . " WHERE username = ? LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$username]);
        return $stmt->rowCount() > 0;
    }
    
    /**
     * Check if email exists
     */
    public function emailExists($email) {
        $query = "SELECT user_id FROM " . $this->table_name . " WHERE email = ? LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$email]);
        return $stmt->rowCount() > 0;
    }
}
?>
