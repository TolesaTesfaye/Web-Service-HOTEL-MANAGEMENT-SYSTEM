<?php
/**
 * Booking Class
 * 
 * Handles room reservations and booking management.
 * Core class for the booking system and API.
 */

require_once 'Database.php';

class Booking {
    
    private $conn;
    private $table_name = "bookings";
    
    // Booking properties
    public $booking_id;
    public $customer_id;
    public $room_id;
    public $check_in_date;
    public $check_out_date;
    public $num_guests;
    public $total_price;
    public $booking_status;
    public $special_requests;
    public $booking_date;
    
    /**
     * Constructor - Initialize database connection
     */
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }
    
    /**
     * Create new booking
     * 
     * @return bool|int Returns booking_id on success, false or error message on failure
     */
    public function create() {
        // Validate dates
        $validation = $this->validateBooking();
        if ($validation !== true) {
            return $validation; // Return error message
        }
        
        // Check room availability
        if (!$this->isRoomAvailable()) {
            return "Room is not available for the selected dates";
        }
        
        // Calculate total price
        $this->total_price = $this->calculateTotalPrice();
        
        $query = "INSERT INTO " . $this->table_name . "
                  (customer_id, room_id, check_in_date, check_out_date, num_guests, total_price, booking_status, special_requests)
                  VALUES 
                  (:customer_id, :room_id, :check_in_date, :check_out_date, :num_guests, :total_price, :booking_status, :special_requests)";
        
        $stmt = $this->conn->prepare($query);
        
        // Set default status
        $this->booking_status = $this->booking_status ?? 'confirmed';
        
        $stmt->bindParam(':customer_id', $this->customer_id);
        $stmt->bindParam(':room_id', $this->room_id);
        $stmt->bindParam(':check_in_date', $this->check_in_date);
        $stmt->bindParam(':check_out_date', $this->check_out_date);
        $stmt->bindParam(':num_guests', $this->num_guests);
        $stmt->bindParam(':total_price', $this->total_price);
        $stmt->bindParam(':booking_status', $this->booking_status);
        $stmt->bindParam(':special_requests', $this->special_requests);
        
        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        
        return false;
    }
    
    /**
     * Get booking by ID with full details
     * 
     * @param int $booking_id Booking ID
     * @return array|false Booking data or false
     */
    public function getById($booking_id) {
        $query = "SELECT 
                    b.booking_id,
                    b.customer_id,
                    b.room_id,
                    b.check_in_date,
                    b.check_out_date,
                    b.num_guests,
                    b.total_price,
                    b.booking_status,
                    b.special_requests,
                    b.booking_date,
                    u.full_name as customer_name,
                    u.email as customer_email,
                    u.phone as customer_phone,
                    r.room_number,
                    r.price_per_night,
                    rt.type_name as room_type,
                    h.hotel_id,
                    h.hotel_name,
                    h.address as hotel_address,
                    h.city as hotel_city,
                    h.phone as hotel_phone,
                    DATEDIFF(b.check_out_date, b.check_in_date) as num_nights
                  FROM " . $this->table_name . " b
                  INNER JOIN users u ON b.customer_id = u.user_id
                  INNER JOIN rooms r ON b.room_id = r.room_id
                  INNER JOIN room_types rt ON r.room_type_id = rt.room_type_id
                  INNER JOIN hotels h ON r.hotel_id = h.hotel_id
                  WHERE b.booking_id = :booking_id
                  LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':booking_id', $booking_id);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get all bookings for a customer
     * 
     * @param int $customer_id Customer user ID
     * @return array List of bookings
     */
    public function getByCustomer($customer_id) {
        $query = "SELECT 
                    b.booking_id,
                    b.check_in_date,
                    b.check_out_date,
                    b.num_guests,
                    b.total_price,
                    b.booking_status,
                    b.booking_date,
                    r.room_number,
                    rt.type_name as room_type,
                    h.hotel_name,
                    h.city,
                    DATEDIFF(b.check_out_date, b.check_in_date) as num_nights
                  FROM " . $this->table_name . " b
                  INNER JOIN rooms r ON b.room_id = r.room_id
                  INNER JOIN room_types rt ON r.room_type_id = rt.room_type_id
                  INNER JOIN hotels h ON r.hotel_id = h.hotel_id
                  WHERE b.customer_id = :customer_id
                  ORDER BY b.booking_date DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':customer_id', $customer_id);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get all bookings for a hotel
     * 
     * @param int $hotel_id Hotel ID
     * @param string $status Optional - filter by status
     * @return array List of bookings
     */
    public function getByHotel($hotel_id, $status = null) {
        $query = "SELECT 
                    b.booking_id,
                    b.check_in_date,
                    b.check_out_date,
                    b.num_guests,
                    b.total_price,
                    b.booking_status,
                    b.booking_date,
                    u.full_name as customer_name,
                    u.phone as customer_phone,
                    r.room_number,
                    rt.type_name as room_type,
                    DATEDIFF(b.check_out_date, b.check_in_date) as num_nights
                  FROM " . $this->table_name . " b
                  INNER JOIN users u ON b.customer_id = u.user_id
                  INNER JOIN rooms r ON b.room_id = r.room_id
                  INNER JOIN room_types rt ON r.room_type_id = rt.room_type_id
                  WHERE r.hotel_id = :hotel_id";
        
        if ($status) {
            $query .= " AND b.booking_status = :status";
        }
        
        $query .= " ORDER BY b.check_in_date DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':hotel_id', $hotel_id);
        
        if ($status) {
            $stmt->bindParam(':status', $status);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get all bookings (admin)
     * 
     * @return array List of all bookings
     */
    public function getAll() {
        $query = "SELECT 
                    b.booking_id,
                    b.check_in_date,
                    b.check_out_date,
                    b.num_guests,
                    b.total_price,
                    b.booking_status,
                    b.booking_date,
                    u.full_name as customer_name,
                    r.room_number,
                    h.hotel_name,
                    h.city,
                    DATEDIFF(b.check_out_date, b.check_in_date) as num_nights
                  FROM " . $this->table_name . " b
                  INNER JOIN users u ON b.customer_id = u.user_id
                  INNER JOIN rooms r ON b.room_id = r.room_id
                  INNER JOIN hotels h ON r.hotel_id = h.hotel_id
                  ORDER BY b.booking_date DESC
                  LIMIT 100";
        
        $stmt = $this->conn->query($query);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Update booking status
     * 
     * @param int $booking_id Booking ID
     * @param string $status New status
     * @return bool True on success
     */
    public function updateStatus($booking_id, $status) {
        $query = "UPDATE " . $this->table_name . "
                  SET booking_status = :status
                  WHERE booking_id = :booking_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':booking_id', $booking_id);
        
        return $stmt->execute();
    }
    
    /**
     * Cancel booking
     * 
     * @param int $booking_id Booking ID
     * @return bool True on success
     */
    public function cancel($booking_id) {
        return $this->updateStatus($booking_id, 'cancelled');
    }
    
    /**
     * Validate booking data
     * 
     * @return bool|string True if valid, error message if invalid
     */
    private function validateBooking() {
        // Check required fields
        if (empty($this->room_id) || empty($this->check_in_date) || empty($this->check_out_date)) {
            return "Missing required fields";
        }
        
        // Validate dates
        $check_in = strtotime($this->check_in_date);
        $check_out = strtotime($this->check_out_date);
        $today = strtotime(date('Y-m-d'));
        
        if ($check_in === false || $check_out === false) {
            return "Invalid date format";
        }
        
        if ($check_in < $today) {
            return "Check-in date cannot be in the past";
        }
        
        if ($check_out <= $check_in) {
            return "Check-out date must be after check-in date";
        }
        
        // Calculate nights
        $nights = ($check_out - $check_in) / (60 * 60 * 24);
        
        if ($nights < 1) {
            return "Minimum stay is 1 night";
        }
        
        if ($nights > 30) {
            return "Maximum stay is 30 nights";
        }
        
        return true;
    }
    
    /**
     * Check if room is available for booking dates
     * 
     * @return bool True if available
     */
    private function isRoomAvailable() {
        $query = "SELECT booking_id FROM " . $this->table_name . "
                  WHERE room_id = :room_id
                  AND booking_status IN ('confirmed', 'pending')
                  AND (
                      (check_in_date <= :check_in AND check_out_date > :check_in)
                      OR (check_in_date < :check_out AND check_out_date >= :check_out)
                      OR (check_in_date >= :check_in AND check_out_date <= :check_out)
                  )
                  LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':room_id', $this->room_id);
        $stmt->bindParam(':check_in', $this->check_in_date);
        $stmt->bindParam(':check_out', $this->check_out_date);
        $stmt->execute();
        
        // If no overlapping bookings found, room is available
        return ($stmt->rowCount() === 0);
    }
    
    /**
     * Calculate total price based on room rate and number of nights
     * 
     * @return float Total price
     */
    private function calculateTotalPrice() {
        // Get room price
        $query = "SELECT price_per_night FROM rooms WHERE room_id = :room_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':room_id', $this->room_id);
        $stmt->execute();
        $room = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $price_per_night = $room['price_per_night'];
        
        // Calculate nights
        $check_in = strtotime($this->check_in_date);
        $check_out = strtotime($this->check_out_date);
        $nights = ($check_out - $check_in) / (60 * 60 * 24);
        
        return $price_per_night * $nights;
    }
    
    /**
     * Get booking statistics
     * 
     * @param int $hotel_id Optional - filter by hotel
     * @return array Statistics
     */
    public function getStatistics($hotel_id = null) {
        $query = "SELECT 
                    COUNT(*) as total_bookings,
                    SUM(CASE WHEN booking_status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
                    SUM(CASE WHEN booking_status = 'pending' THEN 1 ELSE 0 END) as pending,
                    SUM(CASE WHEN booking_status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
                    SUM(CASE WHEN booking_status = 'completed' THEN 1 ELSE 0 END) as completed,
                    SUM(total_price) as total_revenue,
                    AVG(total_price) as avg_booking_value
                  FROM " . $this->table_name . " b";
        
        if ($hotel_id) {
            $query .= " INNER JOIN rooms r ON b.room_id = r.room_id
                        WHERE r.hotel_id = :hotel_id";
        }
        
        $stmt = $this->conn->prepare($query);
        
        if ($hotel_id) {
            $stmt->bindParam(':hotel_id', $hotel_id);
        }
        
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>
