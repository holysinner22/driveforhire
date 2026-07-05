<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'helpers/functions.php';

$db = db();
$booking = $db->fetchOne("SELECT * FROM bookings WHERE booking_ref = 'BK/2026/99180'");
$payments = [];
if ($booking) {
    $payments = $db->fetchAll("SELECT * FROM payments WHERE booking_id = ?", [$booking['id']]);
}
header('Content-Type: application/json');
echo json_encode(['booking' => $booking, 'payments' => $payments]);
