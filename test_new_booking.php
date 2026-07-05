<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'helpers/functions.php';
require_once 'controllers/BookingController.php';

$customerId = 24; // John Customer

// Mock POST request for BookingController::create:
$_POST = [
    'booking_type' => 'vehicle_only',
    'full_name' => 'John Customer',
    'phone' => '+255712345678',
    'email' => 'customer1@gmail.com',
    'travel_date' => date('Y-m-d', strtotime('+2 days')),
    'travel_time' => '10:00',
    'duration_hours' => '3', // 3 days
    'duration_type' => 'days',
    'vip_required' => 'no',
    'passenger_count' => '1',
    'special_instructions' => 'Test days booking feature'
];

$result = BookingController::create($customerId);

header('Content-Type: application/json');
echo json_encode($result);
