<?php
/**
 * System Constants
 * 
 * This file defines constants used throughout the application.
 * These values can be changed based on your environment.
 */

// ============================================
// SITE CONFIGURATION
// ============================================

// Base URL of your application
define('BASE_URL', 'http://localhost/HotelManagementSystem/');

// Site name
define('SITE_NAME', 'Hotel Management Web Service');

// Site title
define('SITE_TITLE', 'HMS - Hotel Management System');

// API Base URL (for external systems)
define('API_URL', BASE_URL . 'api/');

// ============================================
// PATHS
// ============================================

// Root directory path
define('ROOT_PATH', dirname(__DIR__) . '/');

// Upload directory for hotel images
define('UPLOAD_PATH', ROOT_PATH . 'uploads/hotels/');

// ============================================
// SESSION CONFIGURATION
// ============================================

// Session timeout (in seconds) - 24 hours
define('SESSION_TIMEOUT', 86400);

// Session name
define('SESSION_NAME', 'HMS_SESSION');

// ============================================
// PAGINATION
// ============================================

// Items per page for listings
define('ITEMS_PER_PAGE', 10);

// ============================================
// DATE & TIME
// ============================================

// Default timezone
define('TIMEZONE', 'Africa/Addis_Ababa');

// Date format for display
define('DATE_FORMAT', 'Y-m-d');

// DateTime format for display
define('DATETIME_FORMAT', 'Y-m-d H:i:s');

// ============================================
// BOOKING RULES
// ============================================

// Minimum days advance booking required
define('MIN_ADVANCE_BOOKING_DAYS', 0);  // Can book for today

// Maximum days advance booking allowed
define('MAX_ADVANCE_BOOKING_DAYS', 365);  // One year ahead

// Minimum nights per booking
define('MIN_NIGHTS', 1);

// Maximum nights per booking
define('MAX_NIGHTS', 30);

// ============================================
// USER ROLES
// ============================================

define('ROLE_ADMIN', 'admin');
define('ROLE_MANAGER', 'manager');
define('ROLE_CUSTOMER', 'customer');

// ============================================
// STATUS VALUES
// ============================================

// User status
define('STATUS_ACTIVE', 'active');
define('STATUS_INACTIVE', 'inactive');

// Room status
define('ROOM_AVAILABLE', 'available');
define('ROOM_OCCUPIED', 'occupied');
define('ROOM_MAINTENANCE', 'maintenance');
define('ROOM_RESERVED', 'reserved');

// Booking status
define('BOOKING_PENDING', 'pending');
define('BOOKING_CONFIRMED', 'confirmed');
define('BOOKING_CANCELLED', 'cancelled');
define('BOOKING_COMPLETED', 'completed');

// ============================================
// ERROR MESSAGES
// ============================================

define('ERROR_REQUIRED_FIELDS', 'Please fill in all required fields.');
define('ERROR_INVALID_EMAIL', 'Please enter a valid email address.');
define('ERROR_INVALID_PHONE', 'Please enter a valid phone number.');
define('ERROR_PASSWORD_LENGTH', 'Password must be at least 6 characters long.');
define('ERROR_EMAIL_EXISTS', 'This email address is already registered.');
define('ERROR_USERNAME_EXISTS', 'This username is already taken.');
define('ERROR_LOGIN_FAILED', 'Invalid username or password.');
define('ERROR_UNAUTHORIZED', 'You do not have permission to access this resource.');
define('ERROR_SESSION_EXPIRED', 'Your session has expired. Please login again.');

// ============================================
// SUCCESS MESSAGES
// ============================================

define('SUCCESS_REGISTRATION', 'Registration successful! You can now login.');
define('SUCCESS_LOGIN', 'Login successful! Welcome back.');
define('SUCCESS_LOGOUT', 'You have been logged out successfully.');
define('SUCCESS_UPDATE', 'Information updated successfully.');
define('SUCCESS_DELETE', 'Item deleted successfully.');
define('SUCCESS_BOOKING', 'Booking created successfully!');
define('SUCCESS_CANCELLATION', 'Booking cancelled successfully.');

// ============================================
// API SETTINGS
// ============================================

// Enable CORS for external systems
define('ENABLE_CORS', true);

// API version
define('API_VERSION', 'v1');

// API request logging
define('LOG_API_REQUESTS', true);

// ============================================
// DEVELOPMENT MODE
// ============================================

// Set to true for development, false for production
define('DEBUG_MODE', true);

// Display errors (only in development)
if (DEBUG_MODE) {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
}

// Set default timezone
date_default_timezone_set(TIMEZONE);
?>
