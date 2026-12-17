<?php
/**
 * Helper Functions for Authentication and General Use
 */

require_once __DIR__ . '/../classes/Database.php';

/**
 * Start session if not already started
 */
function initSession() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    initSession();
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

/**
 * Check if user has specific role
 * Checks database for latest role to handle admin role changes
 */
function hasRole($role) {
    initSession();
    if (!isLoggedIn()) {
        return false;
    }
    
    // Refresh role from database to get latest changes
    try {
        $db = new Database();
        $conn = $db->getConnection();
        if ($conn !== null) {
            $stmt = $conn->prepare("SELECT role FROM users WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($result) {
                $_SESSION['role'] = $result['role'];
                return $result['role'] === $role;
            }
        }
    } catch (Throwable $exception) {
        error_log("Error checking role: " . $exception->getMessage());
    }
    
    // Fallback to session data if database query fails
    return $_SESSION['role'] === $role;
}

/**
 * Require login - redirect to login page if not logged in
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /HotelManagementSystem/auth/login.php');
        exit();
    }
}

/**
 * Require specific role - redirect if user doesn't have permission
 */
function requireRole($role) {
    requireLogin();
    if (!hasRole($role)) {
        header('Location: /HotelManagementSystem/auth/unauthorized.php');
        exit();
    }
}

/**
 * Get current user data from session
 * Refreshes role from database to handle admin role changes
 */
function getCurrentUser() {
    initSession();
    if (!isLoggedIn()) {
        return null;
    }
    
    // Refresh user data from database on every request to get latest role
    try {
        $db = new Database();
        $conn = $db->getConnection();
        if ($conn !== null) {
            $stmt = $conn->prepare("SELECT user_id, username, role, full_name, email FROM users WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $userData = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($userData) {
                // Update session with latest data from database
                $_SESSION['role'] = $userData['role'];
                $_SESSION['full_name'] = $userData['full_name'];
                $_SESSION['email'] = $userData['email'];
                
                return [
                    'user_id' => $userData['user_id'],
                    'username' => $userData['username'],
                    'role' => $userData['role'],
                    'full_name' => $userData['full_name'] ?? '',
                    'email' => $userData['email'] ?? ''
                ];
            }
        }
    } catch (Throwable $exception) {
        error_log("Error refreshing user data: " . $exception->getMessage());
    }
    
    // Fallback to session data if database query fails
    return [
        'user_id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'role' => $_SESSION['role'],
        'full_name' => $_SESSION['full_name'] ?? '',
        'email' => $_SESSION['email'] ?? ''
    ];
}

/**
 * Redirect based on user role
 * Checks database for latest role to handle admin role changes
 */
function redirectByRole() {
    initSession();
    if (!isLoggedIn()) {
        header('Location: /HotelManagementSystem/auth/login.php');
        exit();
    }
    
    // Refresh role from database to get latest changes made by admin
    try {
        $db = new Database();
        $conn = $db->getConnection();
        if ($conn !== null) {
            $stmt = $conn->prepare("SELECT role FROM users WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($result) {
                $_SESSION['role'] = $result['role'];
            }
        }
    } catch (Throwable $exception) {
        error_log("Error refreshing role: " . $exception->getMessage());
    }
    
    // Redirect based on current role
    switch ($_SESSION['role']) {
        case 'admin':
            header('Location: /HotelManagementSystem/admin/dashboard.php');
            break;
        case 'manager':
            header('Location: /HotelManagementSystem/manager/dashboard.php');
            break;
        case 'customer':
            header('Location: /HotelManagementSystem/customer/index.php');
            break;
        default:
            header('Location: /HotelManagementSystem/index.php');
    }
    exit();
}

/**
 * Sanitize input data
 */
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Validate email format
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate phone number (Ethiopian format)
 */
function isValidPhone($phone) {
    // Ethiopian phone format: +251XXXXXXXXX or 09XXXXXXXX or 07XXXXXXXX
    $pattern = '/^(\+251|0)?[79]\d{8}$/';
    return preg_match($pattern, $phone);
}

/**
 * Generate CSRF token
 */
function generateCsrfToken() {
    initSession();
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verifyCsrfToken($token) {
    initSession();
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Format date for display
 */
function formatDate($date, $format = 'M d, Y') {
    return date($format, strtotime($date));
}

/**
 * Format currency (Ethiopian Birr)
 */
function formatCurrency($amount) {
    return number_format($amount, 2) . ' ETB';
}

/**
 * Calculate nights between two dates
 */
function calculateNights($checkIn, $checkOut) {
    $start = new DateTime($checkIn);
    $end = new DateTime($checkOut);
    $diff = $start->diff($end);
    return $diff->days;
}

/**
 * Flash message functions
 */
function setFlashMessage($type, $message) {
    initSession();
    $_SESSION['flash_message'] = [
        'type' => $type,
        'message' => $message
    ];
}

function getFlashMessage() {
    initSession();
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $message;
    }
    return null;
}

/**
 * Get hotels assigned to a manager
 * 
 * @param int $manager_id Manager user ID
 * @return array List of hotels assigned to manager
 */
function getManagerHotels($manager_id) {
    try {
        $db = new Database();
        $conn = $db->getConnection();
        if ($conn !== null) {
            $stmt = $conn->prepare("SELECT hotel_id, hotel_name, city, country, status 
                                    FROM hotels 
                                    WHERE manager_id = ? 
                                    ORDER BY hotel_name ASC");
            $stmt->execute([$manager_id]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (Throwable $exception) {
        error_log("Error fetching manager hotels: " . $exception->getMessage());
    }
    return [];
}

/**
 * Get current working hotel for manager
 * Returns the selected hotel or first assigned hotel
 * 
 * @param int $manager_id Manager user ID
 * @return array|null Hotel data or null if no hotels assigned
 */
function getManagerCurrentHotel($manager_id) {
    initSession();
    
    // Check if manager has selected a hotel in session
    if (isset($_SESSION['selected_hotel_id']) && is_numeric($_SESSION['selected_hotel_id'])) {
        $selectedHotelId = (int) $_SESSION['selected_hotel_id'];
        
        try {
            $db = new Database();
            $conn = $db->getConnection();
            if ($conn !== null) {
                $stmt = $conn->prepare("SELECT * FROM hotels 
                                        WHERE hotel_id = ? AND manager_id = ? 
                                        LIMIT 1");
                $stmt->execute([$selectedHotelId, $manager_id]);
                $hotel = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($hotel) {
                    return $hotel;
                }
            }
        } catch (Throwable $exception) {
            error_log("Error fetching selected hotel: " . $exception->getMessage());
        }
    }
    
    // Return first assigned hotel if no session selection
    $hotels = getManagerHotels($manager_id);
    return !empty($hotels) ? $hotels[0] : null;
}

/**
 * Set manager's current working hotel in session
 * 
 * @param int $manager_id Manager user ID
 * @param int $hotel_id Hotel ID to select
 * @return bool True if hotel belongs to manager and was set
 */
function setManagerCurrentHotel($manager_id, $hotel_id) {
    initSession();
    
    try {
        $db = new Database();
        $conn = $db->getConnection();
        if ($conn !== null) {
            $stmt = $conn->prepare("SELECT hotel_id FROM hotels 
                                    WHERE hotel_id = ? AND manager_id = ? 
                                    LIMIT 1");
            $stmt->execute([$hotel_id, $manager_id]);
            if ($stmt->fetch(PDO::FETCH_ASSOC)) {
                $_SESSION['selected_hotel_id'] = $hotel_id;
                return true;
            }
        }
    } catch (Throwable $exception) {
        error_log("Error setting manager hotel: " . $exception->getMessage());
    }
    return false;
}



/**
 * Log user activity (for security audit and tracking)
 * 
 * @param int $user_id User ID performing the action
 * @param string $action Action type (LOGIN, LOGOUT, CREATE, UPDATE, DELETE, etc.)
 * @param string $description Description of the activity
 * @return bool True if logged successfully
 */
function logActivity($user_id, $action, $description) {
    try {
        $db = new Database();
        $conn = $db->getConnection();
        if ($conn !== null) {
            $stmt = $conn->prepare("INSERT INTO activity_logs (user_id, action, description, timestamp) 
                                    VALUES (?, ?, ?, NOW())");
            return $stmt->execute([$user_id, $action, $description]);
        }
    } catch (Throwable $exception) {
        error_log("Error logging activity: " . $exception->getMessage());
    }
    return false;
}
