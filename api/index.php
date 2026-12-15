<?php
/**
 * API Documentation / Index
 * 
 * Welcome page for the Hotel Management Web Service API
 */

header('Content-Type: application/json');

$apiInfo = [
    'service' => 'Hotel Management Web Service',
    'version' => '1.0',
    'description' => 'REST API for hotel management and room reservations',
    'base_url' => 'http://localhost/HotelManagementSystem/api/',
    'documentation' => [
        'hotels' => [
            'endpoint' => '/api/hotels.php',
            'methods' => ['GET', 'POST', 'PUT', 'DELETE'],
            'description' => 'Manage hotel information',
            'examples' => [
                'GET /api/hotels.php - Get all hotels',
                'GET /api/hotels.php?id=1 - Get specific hotel',
                'GET /api/hotels.php?city=Addis%20Ababa - Search by city'
            ]
        ],
        'rooms' => [
            'endpoint' => '/api/rooms.php',
            'methods' => ['GET', 'POST', 'PUT', 'DELETE'],
            'description' => 'Manage room information',
            'examples' => [
                'GET /api/rooms.php?hotel_id=1 - Get rooms for a hotel',
                'GET /api/rooms.php?id=1 - Get specific room',
                'GET /api/rooms.php?types - Get all room types'
            ]
        ],
        'availability' => [
            'endpoint' => '/api/availability.php',
            'methods' => ['GET'],
            'description' => 'Check room availability for specific dates',
            'examples' => [
                'GET /api/availability.php?check_in=2026-12-20&check_out=2026-12-25',
                'GET /api/availability.php?hotel_id=1&check_in=2026-12-20&check_out=2026-12-25'
            ],
            'required_params' => ['check_in', 'check_out'],
            'optional_params' => ['hotel_id', 'room_type', 'min_price', 'max_price']
        ],
        'bookings' => [
            'endpoint' => '/api/bookings.php',
            'methods' => ['GET', 'POST', 'DELETE'],
            'description' => 'Create and manage room reservations',
            'examples' => [
                'POST /api/bookings.php - Create new booking',
                'GET /api/bookings.php?id=1 - Get booking details',
                'DELETE /api/bookings.php?id=1 - Cancel booking'
            ],
            'required_fields_for_booking' => [
                'customer_name',
                'customer_email',
                'room_id',
                'check_in_date',
                'check_out_date'
            ]
        ]
    ],
    'response_format' => [
        'success' => [
            'success' => true,
            'message' => 'Operation successful',
            'data' => '...'
        ],
        'error' => [
            'success' => false,
            'message' => 'Error message',
            'errors' => '...'
        ]
    ],
    'status_codes' => [
        '200' => 'Success',
        '201' => 'Created',
        '400' => 'Bad Request',
        '404' => 'Not Found',
        '405' => 'Method Not Allowed',
        '500' => 'Internal Server Error'
    ],
    'contact' => [
        'project' => 'Tourism Management System - Hotel Service',
        'institution' => 'University Course Project'
    ]
];

echo json_encode($apiInfo, JSON_PRETTY_PRINT);
?>
