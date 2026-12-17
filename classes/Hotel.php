<?php
/**
 * Hotel Class
 * 
 * Handles hotel CRUD operations and hotel-related data.
 * Used by both internal management and REST API.
 */

require_once 'Database.php';

class Hotel {
    
    private $conn;
    private $table_name = "hotels";
    
    // Hotel properties
    public $hotel_id;
    public $hotel_name;
    public $description;
    public $address;
    public $city;
    public $country;
    public $phone;
    public $email;
    public $star_rating;
    public $manager_id;
    public $status;
    public $created_at;
    
    /**
     * Constructor - Initialize database connection
     */
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }
    
    /**
     * Get all active hotels
     * 
     * @param string $city Optional - filter by city
     * @return array List of hotels
     */
    public function getAll($city = null) {
        $query = "SELECT 
                    h.hotel_id, 
                    h.hotel_name, 
                    h.description, 
                    h.address, 
                    h.city, 
                    h.country, 
                    h.phone, 
                    h.email, 
                    h.star_rating,
                    h.manager_id,
                    u.full_name as manager_name,
                    (SELECT COUNT(*) FROM rooms WHERE hotel_id = h.hotel_id) as total_rooms,
                    (SELECT COUNT(*) FROM rooms WHERE hotel_id = h.hotel_id AND status = 'available') as available_rooms
                  FROM " . $this->table_name . " h
                  LEFT JOIN users u ON h.manager_id = u.user_id
                  WHERE h.status = 'active'";
        
        if ($city) {
            $query .= " AND h.city LIKE :city";
        }
        
        $query .= " ORDER BY h.star_rating DESC, h.hotel_name ASC";
        
        $stmt = $this->conn->prepare($query);
        
        if ($city) {
            $city_param = "%{$city}%";
            $stmt->bindParam(':city', $city_param);
        }
        
        $stmt->execute();
        $hotels = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get amenities for each hotel
        foreach ($hotels as &$hotel) {
            $hotel['amenities'] = $this->getHotelAmenities($hotel['hotel_id']);
        }
        
        return $hotels;
    }
    
    /**
     * Get hotel by ID with full details
     * 
     * @param int $hotel_id Hotel ID
     * @return array|false Hotel data or false
     */
    public function getById($hotel_id) {
        $query = "SELECT 
                    h.hotel_id, 
                    h.hotel_name, 
                    h.description, 
                    h.address, 
                    h.city, 
                    h.country, 
                    h.phone, 
                    h.email, 
                    h.star_rating,
                    h.manager_id,
                    h.status,
                    h.created_at,
                    u.full_name as manager_name,
                    u.email as manager_email,
                    (SELECT COUNT(*) FROM rooms WHERE hotel_id = h.hotel_id) as total_rooms,
                    (SELECT COUNT(*) FROM rooms WHERE hotel_id = h.hotel_id AND status = 'available') as available_rooms
                  FROM " . $this->table_name . " h
                  LEFT JOIN users u ON h.manager_id = u.user_id
                  WHERE h.hotel_id = :hotel_id
                  LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':hotel_id', $hotel_id);
        $stmt->execute();
        
        $hotel = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($hotel) {
            // Get amenities
            $hotel['amenities'] = $this->getHotelAmenities($hotel_id);
            
            // Get room types with counts
            $hotel['room_types'] = $this->getHotelRoomTypes($hotel_id);
        }
        
        return $hotel;
    }
    
    /**
     * Create new hotel
     * 
     * @return bool|int Returns hotel_id on success, false on failure
     */
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                  (hotel_name, description, address, city, country, phone, email, star_rating, manager_id, status)
                  VALUES 
                  (:hotel_name, :description, :address, :city, :country, :phone, :email, :star_rating, :manager_id, :status)";
        
        $stmt = $this->conn->prepare($query);
        
        // Set default status if not provided
        $this->status = $this->status ?? 'active';
        
        // Bind parameters
        $stmt->bindParam(':hotel_name', $this->hotel_name);
        $stmt->bindParam(':description', $this->description);
        $stmt->bindParam(':address', $this->address);
        $stmt->bindParam(':city', $this->city);
        $stmt->bindParam(':country', $this->country);
        $stmt->bindParam(':phone', $this->phone);
        $stmt->bindParam(':email', $this->email);
        $stmt->bindParam(':star_rating', $this->star_rating);
        $stmt->bindParam(':manager_id', $this->manager_id);
        $stmt->bindParam(':status', $this->status);
        
        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        
        return false;
    }
    
    /**
     * Update hotel information
     * 
     * @return bool True on success
     */
    public function update() {
        // Always update all set properties
        $query = "UPDATE " . $this->table_name . "
                  SET hotel_name = COALESCE(:hotel_name, hotel_name),
                      description = COALESCE(:description, description),
                      address = COALESCE(:address, address),
                      city = COALESCE(:city, city),
                      country = COALESCE(:country, country),
                      phone = COALESCE(:phone, phone),
                      email = COALESCE(:email, email),
                      star_rating = COALESCE(:star_rating, star_rating),
                      manager_id = :manager_id
                  WHERE hotel_id = :hotel_id";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindValue(':hotel_name', $this->hotel_name ?? null);
        $stmt->bindValue(':description', $this->description ?? null);
        $stmt->bindValue(':address', $this->address ?? null);
        $stmt->bindValue(':city', $this->city ?? null);
        $stmt->bindValue(':country', $this->country ?? null);
        $stmt->bindValue(':phone', $this->phone ?? null);
        $stmt->bindValue(':email', $this->email ?? null);
        $stmt->bindValue(':star_rating', $this->star_rating ?? null);
        $stmt->bindValue(':manager_id', $this->manager_id ?? null);
        $stmt->bindValue(':hotel_id', $this->hotel_id);
        
        return $stmt->execute();
    }
    
    /**
     * Delete hotel
     * 
     * @param int $hotel_id Hotel ID
     * @return bool True on success
     */
    public function delete($hotel_id) {
        $query = "DELETE FROM " . $this->table_name . "
                  WHERE hotel_id = :hotel_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':hotel_id', $hotel_id);
        
        return $stmt->execute();
    }
    
    /**
     * Get hotels managed by specific manager
     * 
     * @param int $manager_id Manager user ID
     * @return array List of hotels
     */
    public function getByManager($manager_id) {
        $query = "SELECT 
                    h.hotel_id, 
                    h.hotel_name, 
                    h.description, 
                    h.city, 
                    h.country, 
                    h.star_rating,
                    h.status,
                    (SELECT COUNT(*) FROM rooms WHERE hotel_id = h.hotel_id) as total_rooms,
                    (SELECT COUNT(*) FROM rooms WHERE hotel_id = h.hotel_id AND status = 'available') as available_rooms
                  FROM " . $this->table_name . " h
                  WHERE h.manager_id = :manager_id
                  ORDER BY h.hotel_name ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':manager_id', $manager_id);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get hotel amenities
     * 
     * @param int $hotel_id Hotel ID
     * @return array List of amenities
     */
    private function getHotelAmenities($hotel_id) {
        $query = "SELECT a.amenity_id, a.amenity_name, a.description, a.icon
                  FROM amenities a
                  INNER JOIN hotel_amenities ha ON a.amenity_id = ha.amenity_id
                  WHERE ha.hotel_id = :hotel_id
                  ORDER BY a.amenity_name ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':hotel_id', $hotel_id);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get hotel room types with availability
     * 
     * @param int $hotel_id Hotel ID
     * @return array List of room types
     */
    private function getHotelRoomTypes($hotel_id) {
        $query = "SELECT 
                    rt.room_type_id,
                    rt.type_name,
                    rt.max_occupancy,
                    MIN(r.price_per_night) as min_price,
                    MAX(r.price_per_night) as max_price,
                    COUNT(r.room_id) as total_rooms,
                    SUM(CASE WHEN r.status = 'available' THEN 1 ELSE 0 END) as available_count
                  FROM room_types rt
                  INNER JOIN rooms r ON rt.room_type_id = r.room_type_id
                  WHERE r.hotel_id = :hotel_id
                  GROUP BY rt.room_type_id, rt.type_name, rt.max_occupancy
                  ORDER BY rt.type_name ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':hotel_id', $hotel_id);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Search hotels by multiple criteria
     * 
     * @param array $params Search parameters (city, min_price, max_price, star_rating)
     * @return array List of matching hotels
     */
    public function search($params) {
        $query = "SELECT DISTINCT
                    h.hotel_id, 
                    h.hotel_name, 
                    h.city, 
                    h.country, 
                    h.star_rating,
                    MIN(r.price_per_night) as min_price,
                    (SELECT COUNT(*) FROM rooms WHERE hotel_id = h.hotel_id AND status = 'available') as available_rooms
                  FROM " . $this->table_name . " h
                  LEFT JOIN rooms r ON h.hotel_id = r.hotel_id
                  WHERE h.status = 'active'";
        
        $conditions = [];
        $bind_params = [];
        
        if (!empty($params['city'])) {
            $conditions[] = "h.city LIKE :city";
            $bind_params[':city'] = "%{$params['city']}%";
        }
        
        if (!empty($params['star_rating'])) {
            $conditions[] = "h.star_rating >= :star_rating";
            $bind_params[':star_rating'] = $params['star_rating'];
        }
        
        if (!empty($params['min_price'])) {
            $conditions[] = "r.price_per_night >= :min_price";
            $bind_params[':min_price'] = $params['min_price'];
        }
        
        if (!empty($params['max_price'])) {
            $conditions[] = "r.price_per_night <= :max_price";
            $bind_params[':max_price'] = $params['max_price'];
        }
        
        if (count($conditions) > 0) {
            $query .= " AND " . implode(" AND ", $conditions);
        }
        
        $query .= " GROUP BY h.hotel_id, h.hotel_name, h.city, h.country, h.star_rating";
        $query .= " HAVING available_rooms > 0";
        $query .= " ORDER BY h.star_rating DESC, h.hotel_name ASC";
        
        $stmt = $this->conn->prepare($query);
        
        foreach ($bind_params as $param => $value) {
            $stmt->bindValue($param, $value);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
