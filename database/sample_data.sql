-- ============================================
-- Hotel Management Web Service - Sample Data
-- Purpose: Test data for development and demonstration
-- ============================================

USE hotel_management_system;

-- ============================================
-- 1. INSERT USERS (Admin, Managers, Customers)
-- ============================================

-- Default Admin User
-- Username: admin, Password: admin123
INSERT IGNORE INTO users (username, email, password, full_name, phone, role, status) VALUES
('admin', 'admin@hotel.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', '+251-11-1234567', 'admin', 'active');

-- Hotel Managers
-- Password for all: manager123
INSERT IGNORE INTO users (username, email, password, full_name, phone, role, status) VALUES
('manager1', 'manager1@hotel.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Abebe Kebede', '+251-11-2345678', 'manager', 'active'),
('manager2', 'manager2@hotel.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Tigist Alemayehu', '+251-11-3456789', 'manager', 'active'),
('manager3', 'manager3@hotel.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Yohannes Tadesse', '+251-11-4567890', 'manager', 'active'),
('manager4', 'manager4@hotel.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Marta Tesfaye', '+251-11-5678901', 'manager', 'active'),
('manager5', 'manager5@hotel.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Daniel Girma', '+251-11-6789012', 'manager', 'active');

-- Sample Customers
-- Password for all: customer123
INSERT IGNORE INTO users (username, email, password, full_name, phone, role, status) VALUES
('john_doe', 'john@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John Doe', '+251-911-123456', 'customer', 'active'),
('sarah_smith', 'sarah@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Sarah Smith', '+251-911-234567', 'customer', 'active'),
('david_jones', 'david@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'David Jones', '+251-911-345678', 'customer', 'active');

-- ============================================
-- 2. INSERT ROOM TYPES
-- ============================================

INSERT INTO room_types (type_name, description, max_occupancy) VALUES
('Single Room', 'Comfortable room with a single bed, perfect for solo travelers', 1),
('Double Room', 'Spacious room with one double bed or two single beds', 2),
('Twin Room', 'Room with two separate single beds', 2),
('Deluxe Room', 'Premium room with extra space and upgraded amenities', 3),
('Suite', 'Luxury suite with separate living area and bedroom', 4),
('Family Room', 'Large room designed for families with multiple beds', 5);

-- ============================================
-- 3. INSERT AMENITIES
-- ============================================

INSERT INTO amenities (amenity_name, description, icon) VALUES
('Free WiFi', 'High-speed wireless internet access', 'wifi'),
('Swimming Pool', 'Outdoor swimming pool with sun loungers', 'pool'),
('Free Parking', 'Complimentary on-site parking', 'parking'),
('Restaurant', '24-hour restaurant with local and international cuisine', 'restaurant'),
('Fitness Center', 'Modern gym with cardio and weight equipment', 'gym'),
('Spa & Wellness', 'Full-service spa and wellness center', 'spa'),
('Room Service', '24-hour in-room dining service', 'room-service'),
('Airport Shuttle', 'Free airport transportation service', 'shuttle'),
('Laundry Service', 'Professional laundry and dry cleaning', 'laundry'),
('Conference Room', 'Business meeting and conference facilities', 'conference'),
('Bar & Lounge', 'Cocktail bar and lounge area', 'bar'),
('Kids Play Area', 'Safe play area for children', 'kids');

-- ============================================
-- 4. INSERT HOTELS (Ethiopian Cities)
-- ============================================

INSERT INTO hotels (hotel_name, description, address, city, country, phone, email, star_rating, manager_id, status) VALUES
(
    'Skyline Grand Hotel',
    'Modern luxury hotel in the heart of Addis Ababa. Features stunning city views, world-class dining, and state-of-the-art facilities. Perfect for both business and leisure travelers.',
    'Bole Road, Near Bole International Airport',
    'Addis Ababa',
    'Ethiopia',
    '+251-11-6611000',
    'info@skylinegrand.com',
    5,
    5,  -- Managed by manager1 (user_id 5)
    'active'
),
(
    'Lake View Resort',
    'Peaceful resort on the shores of Lake Tana. Enjoy breathtaking sunset views, boat tours, and traditional Ethiopian hospitality in a serene environment.',
    'Lake Tana Shore, Kebele 03',
    'Bahir Dar',
    'Ethiopia',
    '+251-58-2200100',
    'reservations@lakeviewresort.com',
    4,
    6,  -- Managed by manager2 (user_id 6)
    'active'
),
(
    'Mountain Heritage Hotel',
    'Historic hotel in the ancient city of Gondar. Located near the Royal Enclosure and Fasil Ghebbi castles. Experience history and comfort combined.',
    'Fasil Ghebbi Area, Main Street',
    'Gondar',
    'Ethiopia',
    '+251-58-1110200',
    'info@mountainheritage.com',
    4,
    7,  -- Managed by manager3 (user_id 7)
    'active'
),
(
    'Sidama Eco Lodge',
    'Eco-friendly lodge in the beautiful lakeside city of Hawassa. Surrounded by nature, perfect for relaxation and bird watching enthusiasts.',
    'Amora Gedel Beach Road',
    'Hawassa',
    'Ethiopia',
    '+251-46-2200300',
    'contact@sidamaeco.com',
    3,
    8,  -- Managed by manager4 (user_id 8)
    'active'
),
(
    'Axum Palace Hotel',
    'Comfortable hotel near the ancient obelisks of Axum. Ideal base for exploring historical sites and archaeological wonders of northern Ethiopia.',
    'Aksum Town Center, Near Church of St. Mary',
    'Axum',
    'Ethiopia',
    '+251-34-7750100',
    'reservations@axumpalace.com',
    3,
    9,  -- Managed by manager5 (user_id 9)
    'active'
);

-- ============================================
-- 5. INSERT HOTEL AMENITIES (Link hotels with amenities)
-- ============================================

-- Skyline Grand Hotel (5-star) - All amenities
INSERT INTO hotel_amenities (hotel_id, amenity_id) VALUES
(1, 1), (1, 2), (1, 3), (1, 4), (1, 5), (1, 6), (1, 7), (1, 8), (1, 9), (1, 10), (1, 11);

-- Lake View Resort (4-star) - Most amenities
INSERT INTO hotel_amenities (hotel_id, amenity_id) VALUES
(2, 1), (2, 2), (2, 3), (2, 4), (2, 5), (2, 7), (2, 8), (2, 9), (2, 11);

-- Mountain Heritage Hotel (4-star) - Most amenities
INSERT INTO hotel_amenities (hotel_id, amenity_id) VALUES
(3, 1), (3, 3), (3, 4), (3, 5), (3, 7), (3, 8), (3, 9), (3, 10);

-- Sidama Eco Lodge (3-star) - Basic amenities
INSERT INTO hotel_amenities (hotel_id, amenity_id) VALUES
(4, 1), (4, 3), (4, 4), (4, 7), (4, 9);

-- Axum Palace Hotel (3-star) - Basic amenities
INSERT INTO hotel_amenities (hotel_id, amenity_id) VALUES
(5, 1), (5, 3), (5, 4), (5, 7), (5, 9), (5, 10);

-- ============================================
-- 6. INSERT ROOMS (Multiple rooms per hotel)
-- ============================================

-- Skyline Grand Hotel - 15 rooms
INSERT INTO rooms (hotel_id, room_type_id, room_number, floor_number, price_per_night, status, description) VALUES
(1, 1, '101', 1, 1500.00, 'available', 'Cozy single room with city view'),
(1, 1, '102', 1, 1500.00, 'available', 'Cozy single room with city view'),
(1, 2, '103', 1, 2500.00, 'available', 'Comfortable double room'),
(1, 2, '104', 1, 2500.00, 'available', 'Comfortable double room'),
(1, 2, '201', 2, 2800.00, 'available', 'Double room with balcony'),
(1, 2, '202', 2, 2800.00, 'available', 'Double room with balcony'),
(1, 4, '203', 2, 3500.00, 'available', 'Deluxe room with premium amenities'),
(1, 4, '204', 2, 3500.00, 'available', 'Deluxe room with premium amenities'),
(1, 4, '301', 3, 4000.00, 'available', 'Deluxe room on high floor'),
(1, 5, '302', 3, 5500.00, 'available', 'Executive suite with living room'),
(1, 5, '303', 3, 5500.00, 'available', 'Executive suite with living room'),
(1, 5, '401', 4, 6000.00, 'available', 'Premium suite with panoramic view'),
(1, 6, '402', 4, 4500.00, 'available', 'Family room with multiple beds'),
(1, 6, '403', 4, 4500.00, 'available', 'Family room with multiple beds'),
(1, 5, '501', 5, 8000.00, 'available', 'Presidential suite - luxury accommodation');

-- Lake View Resort - 12 rooms
INSERT INTO rooms (hotel_id, room_type_id, room_number, floor_number, price_per_night, status, description) VALUES
(2, 1, 'A1', 1, 1200.00, 'available', 'Lake view single room'),
(2, 1, 'A2', 1, 1200.00, 'available', 'Lake view single room'),
(2, 2, 'A3', 1, 2000.00, 'available', 'Lake view double room'),
(2, 2, 'A4', 1, 2000.00, 'available', 'Lake view double room'),
(2, 2, 'B1', 2, 2200.00, 'available', 'Lake view double with balcony'),
(2, 2, 'B2', 2, 2200.00, 'available', 'Lake view double with balcony'),
(2, 4, 'B3', 2, 3000.00, 'available', 'Deluxe room facing lake'),
(2, 4, 'B4', 2, 3000.00, 'available', 'Deluxe room facing lake'),
(2, 5, 'C1', 3, 4500.00, 'available', 'Lakefront suite'),
(2, 5, 'C2', 3, 4500.00, 'available', 'Lakefront suite'),
(2, 6, 'C3', 3, 3500.00, 'available', 'Family room lake view'),
(2, 6, 'C4', 3, 3500.00, 'available', 'Family room lake view');

-- Mountain Heritage Hotel - 10 rooms
INSERT INTO rooms (hotel_id, room_type_id, room_number, floor_number, price_per_night, status, description) VALUES
(3, 1, '11', 1, 1000.00, 'available', 'Traditional single room'),
(3, 1, '12', 1, 1000.00, 'available', 'Traditional single room'),
(3, 2, '13', 1, 1800.00, 'available', 'Double room with traditional decor'),
(3, 2, '14', 1, 1800.00, 'available', 'Double room with traditional decor'),
(3, 2, '21', 2, 2000.00, 'available', 'Castle view double room'),
(3, 2, '22', 2, 2000.00, 'available', 'Castle view double room'),
(3, 4, '23', 2, 2800.00, 'available', 'Deluxe heritage room'),
(3, 4, '24', 2, 2800.00, 'available', 'Deluxe heritage room'),
(3, 5, '31', 3, 4000.00, 'available', 'Royal suite with antique furniture'),
(3, 6, '32', 3, 3200.00, 'available', 'Family room traditional style');

-- Sidama Eco Lodge - 8 rooms
INSERT INTO rooms (hotel_id, room_type_id, room_number, floor_number, price_per_night, status, description) VALUES
(4, 1, 'E1', 1, 800.00, 'available', 'Eco-friendly single cabin'),
(4, 1, 'E2', 1, 800.00, 'available', 'Eco-friendly single cabin'),
(4, 2, 'E3', 1, 1500.00, 'available', 'Garden view double cabin'),
(4, 2, 'E4', 1, 1500.00, 'available', 'Garden view double cabin'),
(4, 3, 'E5', 1, 1600.00, 'available', 'Twin cabin with nature view'),
(4, 3, 'E6', 1, 1600.00, 'available', 'Twin cabin with nature view'),
(4, 6, 'E7', 2, 2500.00, 'available', 'Family eco lodge'),
(4, 6, 'E8', 2, 2500.00, 'available', 'Family eco lodge');

-- Axum Palace Hotel - 10 rooms
INSERT INTO rooms (hotel_id, room_type_id, room_number, floor_number, price_per_night, status, description) VALUES
(5, 1, 'R101', 1, 900.00, 'available', 'Standard single room'),
(5, 1, 'R102', 1, 900.00, 'available', 'Standard single room'),
(5, 2, 'R103', 1, 1600.00, 'available', 'Standard double room'),
(5, 2, 'R104', 1, 1600.00, 'available', 'Standard double room'),
(5, 2, 'R201', 2, 1800.00, 'available', 'Superior double room'),
(5, 2, 'R202', 2, 1800.00, 'available', 'Superior double room'),
(5, 4, 'R203', 2, 2500.00, 'available', 'Deluxe room near monuments'),
(5, 4, 'R204', 2, 2500.00, 'available', 'Deluxe room near monuments'),
(5, 5, 'R301', 3, 3500.00, 'available', 'Suite with historical view'),
(5, 6, 'R302', 3, 2800.00, 'available', 'Family room spacious');

-- ============================================
-- 7. INSERT SAMPLE BOOKINGS
-- ============================================

-- Past completed bookings
INSERT INTO bookings (customer_id, room_id, check_in_date, check_out_date, num_guests, total_price, booking_status, special_requests, booking_date) VALUES
(10, 1, '2026-11-01', '2026-11-05', 1, 6000.00, 'completed', 'Early check-in requested', '2026-10-25 10:30:00'),
(11, 15, '2026-11-10', '2026-11-15', 2, 10000.00, 'completed', 'Honeymoon package', '2026-11-05 14:20:00');

-- Current active bookings
INSERT INTO bookings (customer_id, room_id, check_in_date, check_out_date, num_guests, total_price, booking_status, special_requests, booking_date) VALUES
(10, 20, '2026-12-15', '2026-12-20', 2, 10000.00, 'confirmed', 'Lake view room preferred', '2026-12-10 09:15:00'),
(12, 30, '2026-12-18', '2026-12-22', 1, 4000.00, 'confirmed', 'Quiet room please', '2026-12-12 16:45:00');

-- Future bookings
INSERT INTO bookings (customer_id, room_id, check_in_date, check_out_date, num_guests, total_price, booking_status, special_requests, booking_date) VALUES
(11, 45, '2027-01-05', '2027-01-10', 2, 8000.00, 'confirmed', 'Airport pickup needed', '2026-12-14 11:00:00');

-- ============================================
-- SUCCESS MESSAGE
-- ============================================

SELECT 'Sample data inserted successfully!' AS Message;
SELECT 'Total Users:' AS Info, COUNT(*) AS Count FROM users;
SELECT 'Total Hotels:' AS Info, COUNT(*) AS Count FROM hotels;
SELECT 'Total Rooms:' AS Info, COUNT(*) AS Count FROM rooms;
SELECT 'Total Bookings:' AS Info, COUNT(*) AS Count FROM bookings;
