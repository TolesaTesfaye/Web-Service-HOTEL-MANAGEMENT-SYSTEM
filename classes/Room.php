<?php
/**
 * Room Class
 * 
 * Handles room management and availability checking.
 * Critical for the booking system and API.
 */

require_once 'Database.php';

class Room {
    
    private $conn;
    private $table_name = "rooms";
    
    // Room properties
    public $room_id;
    public $hotel_id;
    public $room_type_id;
    public $room_number;
    public $floor_number;
    public $price_per_night;
    public $status;
    public $description;
    public $created_at;
    
    /**
     * Constructor - Initialize database connection
     */
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }
    
    /**
     * Get all rooms for a hotel
     * 
     * @param int $hotel_id Hotel ID
     * @return array List of rooms
     */
    public function getByHotel($hotel_id) {
        $query = "SELECT 
                    r.room_id,
                    r.hotel_id,
                    r.room_number,
                    r.floor_number,
                    r.price_per_night,
                    r.status,
                    r.description,
                    rt.type_name,
                    rt.max_occupancy,
                    h.hotel_name
                  FROM " . $this->table_name . " r
                  INNER JOIN room_types rt ON r.room_type_id = rt.room_type_id
                  INNER JOIN hotels h ON r.hotel_id = h.hotel_id
                  WHERE r.hotel_id = :hotel_id
                  ORDER BY r.floor_number ASC, r.room_number ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':hotel_id', $hotel_id);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get room by ID with full details
     * 
     * @param int $room_id Room ID
     * @return array|false Room data or false
     */
    public function getById($room_id) {
        $query = "SELECT 
                    r.room_id,
                    r.hotel_id,
                    r.room_number,
                    r.floor_number,
                    r.price_per_night,
                    r.status,
                    r.description,
                    r.created_at,
                    rt.room_type_id,
                    rt.type_name,
                    rt.max_occupancy,
                    h.hotel_name,
                    h.city
                  FROM " . $this->table_name . " r
                  INNER JOIN room_types rt ON r.room_type_id = rt.room_type_id
                  INNER JOIN hotels h ON r.hotel_id = h.hotel_id
                  WHERE r.room_id = :room_id
                  LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':room_id', $room_id);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Check room availability for specific dates
     * 
     * @param array $params Parameters: hotel_id, check_in, check_out, room_type, min_price, max_price
     * @return array List of available rooms
     */
    public function checkAvailability($params) {
        $check_in = $params['check_in'];
        $check_out = $params['check_out'];
        
        // Calculate nights
        $nights = (strtotime($check_out) - strtotime($check_in)) / (60 * 60 * 24);
        
        $query = "SELECT 
                    r.room_id,
                    r.hotel_id,
                    r.room_number,
                    r.floor_number,
                    r.price_per_night,
                    r.description,
                    rt.type_name as room_type,
                    rt.max_occupancy,
                    h.hotel_name,
                    h.city,
                    h.star_rating,
                    ? as num_nights,
                    (r.price_per_night * ?) as total_price
                  FROM " . $this->table_name . " r
                  INNER JOIN room_types rt ON r.room_type_id = rt.room_type_id
                  INNER JOIN hotels h ON r.hotel_id = h.hotel_id
                  WHERE r.status = 'available'
                  AND h.status = 'active'
                  AND r.room_id NOT IN (
                      SELECT room_id FROM bookings
                      WHERE booking_status IN ('confirmed', 'pending')
                      AND (
                          (check_in_date <= ? AND check_out_date > ?)
                          OR (check_in_date < ? AND check_out_date >= ?)
                          OR (check_in_date >= ? AND check_out_date <= ?)
                      )
                  )";
        
        $bind_params = [$nights, $nights, $check_in, $check_in, $check_out, $check_out, $check_in, $check_out];
        
        if (!empty($params['hotel_id'])) {
            $query .= " AND r.hotel_id = ?";
            $bind_params[] = $params['hotel_id'];
        }
        
        if (!empty($params['room_type'])) {
            $query .= " AND rt.type_name LIKE ?";
            $bind_params[] = "%{$params['room_type']}%";
        }
        
        if (!empty($params['min_price'])) {
            $query .= " AND r.price_per_night >= ?";
            $bind_params[] = $params['min_price'];
        }
        
        if (!empty($params['max_price'])) {
            $query .= " AND r.price_per_night <= ?";
            $bind_params[] = $params['max_price'];
        }
        
        $query .= " ORDER BY h.star_rating DESC, r.price_per_night ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute($bind_params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Create new room
     * 
     * @return bool|int Returns room_id on success, false on failure
     */
    public function create() {
        // Check if room number already exists in this hotel
        if ($this->roomNumberExists()) {
            return false;
        }
        
        $query = "INSERT INTO " . $this->table_name . "
                  (hotel_id, room_type_id, room_number, floor_number, price_per_night, status, description)
                  VALUES 
                  (:hotel_id, :room_type_id, :room_number, :floor_number, :price_per_night, :status, :description)";
        
        $stmt = $this->conn->prepare($query);
        
        // Set default status if not provided
        $this->status = $this->status ?? 'available';
        
        $stmt->bindParam(':hotel_id', $this->hotel_id);
        $stmt->bindParam(':room_type_id', $this->room_type_id);
        $stmt->bindParam(':room_number', $this->room_number);
        $stmt->bindParam(':floor_number', $this->floor_number);
        $stmt->bindParam(':price_per_night', $this->price_per_night);
        $stmt->bindParam(':status', $this->status);
        $stmt->bindParam(':description', $this->description);
        
        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        
        return false;
    }
    
    /**
     * Update room information
     * 
     * @return bool True on success
     */
    public function update() {
        $query = "UPDATE " . $this->table_name . "
                  SET room_type_id = :room_type_id,
                      room_number = :room_number,
                      floor_number = :floor_number,
                      price_per_night = :price_per_night,
                      status = :status,
                      description = :description
                  WHERE room_id = :room_id";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(':room_type_id', $this->room_type_id);
        $stmt->bindParam(':room_number', $this->room_number);
        $stmt->bindParam(':floor_number', $this->floor_number);
        $stmt->bindParam(':price_per_night', $this->price_per_night);
        $stmt->bindParam(':status', $this->status);
        $stmt->bindParam(':description', $this->description);
        $stmt->bindParam(':room_id', $this->room_id);
        
        return $stmt->execute();
    }
    
    /**
     * Update room status
     * 
     * @param int $room_id Room ID
     * @param string $status New status (available, occupied, maintenance, reserved)
     * @return bool True on success
     */
    public function updateStatus($room_id, $status) {
        $query = "UPDATE " . $this->table_name . "
                  SET status = :status
                  WHERE room_id = :room_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':room_id', $room_id);
        
        return $stmt->execute();
    }
    
    /**
     * Delete room
     * 
     * @param int $room_id Room ID
     * @return bool True on success
     */
    public function delete($room_id) {
        $query = "DELETE FROM " . $this->table_name . "
                  WHERE room_id = :room_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':room_id', $room_id);
        
        return $stmt->execute();
    }
    
    /**
     * Check if room number already exists in hotel
     * 
     * @return bool True if exists
     */
    private function roomNumberExists() {
        $query = "SELECT room_id FROM " . $this->table_name . "
                  WHERE hotel_id = :hotel_id 
                  AND room_number = :room_number
                  AND room_id != :room_id
                  LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':hotel_id', $this->hotel_id);
        $stmt->bindParam(':room_number', $this->room_number);
        $room_id = $this->room_id ?? 0;
        $stmt->bindParam(':room_id', $room_id);
        $stmt->execute();
        
        return ($stmt->rowCount() > 0);
    }
    
    /**
     * Get all room types
     * 
     * @return array List of room types
     */
    public function getRoomTypes() {
        $query = "SELECT room_type_id, type_name, description, max_occupancy
                  FROM room_types
                  ORDER BY type_name ASC";
        
        $stmt = $this->conn->query($query);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get room statistics for a hotel
     * 
     * @param int $hotel_id Hotel ID
     * @return array Statistics
     */
    public function getHotelRoomStats($hotel_id) {
        $query = "SELECT 
                    COUNT(*) as total_rooms,
                    SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) as available,
                    SUM(CASE WHEN status = 'occupied' THEN 1 ELSE 0 END) as occupied,
                    SUM(CASE WHEN status = 'maintenance' THEN 1 ELSE 0 END) as maintenance,
                    SUM(CASE WHEN status = 'reserved' THEN 1 ELSE 0 END) as reserved,
                    AVG(price_per_night) as avg_price,
                    MIN(price_per_night) as min_price,
                    MAX(price_per_night) as max_price
                  FROM " . $this->table_name . "
                  WHERE hotel_id = :hotel_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':hotel_id', $hotel_id);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>
