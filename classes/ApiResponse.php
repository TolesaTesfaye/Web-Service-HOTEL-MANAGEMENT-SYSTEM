<?php
/**
 * ApiResponse Class
 * 
 * Provides standardized JSON response formatting for the REST API.
 * Ensures consistent response structure across all API endpoints.
 */

class ApiResponse {
    
    /**
     * Send success response
     * 
     * @param mixed $data Response data
     * @param string $message Success message
     * @param int $http_code HTTP status code (default: 200)
     */
    public static function success($data = null, $message = "Success", $http_code = 200) {
        http_response_code($http_code);
        
        $response = [
            'success' => true,
            'message' => $message
        ];
        
        if ($data !== null) {
            // If data is array and has count
            if (is_array($data)) {
                $response['count'] = count($data);
            }
            $response['data'] = $data;
        }
        
        echo json_encode($response, JSON_PRETTY_PRINT);
        exit;
    }
    
    /**
     * Send error response
     * 
     * @param string $message Error message
     * @param mixed $errors Detailed error information
     * @param int $http_code HTTP status code (default: 400)
     */
    public static function error($message = "An error occurred", $errors = null, $http_code = 400) {
        http_response_code($http_code);
        
        $response = [
            'success' => false,
            'message' => $message
        ];
        
        if ($errors !== null) {
            $response['errors'] = $errors;
        }
        
        echo json_encode($response, JSON_PRETTY_PRINT);
        exit;
    }
    
    /**
     * Send not found response (404)
     * 
     * @param string $message Not found message
     */
    public static function notFound($message = "Resource not found") {
        self::error($message, null, 404);
    }
    
    /**
     * Send unauthorized response (401)
     * 
     * @param string $message Unauthorized message
     */
    public static function unauthorized($message = "Unauthorized access") {
        self::error($message, null, 401);
    }
    
    /**
     * Send forbidden response (403)
     * 
     * @param string $message Forbidden message
     */
    public static function forbidden($message = "Access forbidden") {
        self::error($message, null, 403);
    }
    
    /**
     * Send validation error response (422)
     * 
     * @param array $errors Validation errors
     * @param string $message Main error message
     */
    public static function validationError($errors, $message = "Validation failed") {
        self::error($message, $errors, 422);
    }
    
    /**
     * Send method not allowed response (405)
     * 
     * @param string $allowed Allowed methods
     */
    public static function methodNotAllowed($allowed = "GET, POST") {
        http_response_code(405);
        header("Allow: $allowed");
        
        $response = [
            'success' => false,
            'message' => "Method not allowed",
            'allowed_methods' => $allowed
        ];
        
        echo json_encode($response, JSON_PRETTY_PRINT);
        exit;
    }
    
    /**
     * Send server error response (500)
     * 
     * @param string $message Error message
     */
    public static function serverError($message = "Internal server error") {
        self::error($message, null, 500);
    }
    
    /**
     * Send created response (201)
     * 
     * @param mixed $data Created resource data
     * @param string $message Success message
     */
    public static function created($data, $message = "Resource created successfully") {
        self::success($data, $message, 201);
    }
    
    /**
     * Send no content response (204)
     */
    public static function noContent() {
        http_response_code(204);
        exit;
    }
    
    /**
     * Log API request (optional)
     * 
     * @param string $endpoint API endpoint
     * @param string $method HTTP method
     * @param array $request_data Request data
     * @param array $response_data Response data
     * @param PDO $conn Database connection
     */
    public static function logRequest($endpoint, $method, $request_data, $response_data, $conn) {
        try {
            $query = "INSERT INTO api_logs (endpoint, method, request_data, response_data, ip_address)
                      VALUES (:endpoint, :method, :request_data, :response_data, :ip_address)";
            
            $stmt = $conn->prepare($query);
            
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            $request_json = json_encode($request_data);
            $response_json = json_encode($response_data);
            
            $stmt->bindParam(':endpoint', $endpoint);
            $stmt->bindParam(':method', $method);
            $stmt->bindParam(':request_data', $request_json);
            $stmt->bindParam(':response_data', $response_json);
            $stmt->bindParam(':ip_address', $ip_address);
            
            $stmt->execute();
        } catch (Exception $e) {
            // Silently fail - don't break API if logging fails
            error_log("API logging failed: " . $e->getMessage());
        }
    }
}
?>
