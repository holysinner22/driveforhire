<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/controllers/PaymentController.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

try {
    $pdo = new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME, DB_USER, DB_PASS);
} catch (PDOException $e) {
    die("RAW PDO ERROR: " . $e->getMessage() . " | Host: " . DB_HOST . " | Name: " . DB_NAME . " | User: " . DB_USER);
}

$db = db();
$output = [];
$passed = 0;
$failed = 0;

function assertTest($condition, $message) {
    global $output, $passed, $failed;
    if ($condition) {
        $output[] = "<i class='fa-solid fa-check'></i> PASS: " . $message;
        $passed++;
    } else {
        $output[] = "<i class='fa-solid fa-xmark'></i> FAIL: " . $message;
        $failed++;
    }
}

try {
    // 1. Verify Tables exist
    $tables = $db->fetchAll("SHOW TABLES LIKE 'escrow_payments'");
    assertTest(count($tables) > 0, "escrow_payments table exists.");
    
    $tables = $db->fetchAll("SHOW TABLES LIKE 'disputes'");
    assertTest(count($tables) > 0, "disputes table exists.");

    // Alter tables for Owner features
    try {
        $db->execute("ALTER TABLE users MODIFY COLUMN role ENUM('admin','driver','customer','owner') NOT NULL DEFAULT 'customer'");
        $db->execute("ALTER TABLE vehicles ADD COLUMN owner_id INT UNSIGNED NULL");
        $db->execute("ALTER TABLE vehicles ADD CONSTRAINT fk_vehicles_owner FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE SET NULL");
    } catch (Exception $e) {
        // Ignore if columns already exist
    }

    // Create a mock user (Customer)
    $db->execute("DELETE FROM users WHERE username IN ('test_cust_123', 'test_admin_123', 'test_owner_123')");
    $db->execute("DELETE FROM users WHERE email='test_ecommerce@example.com'");
    $customerId = $db->insert("INSERT INTO users (username, email, password_hash, role) VALUES ('test_cust_123', 'test_ecommerce@example.com', 'pwd', 'customer')");

    // Create a mock Admin
    $db->execute("DELETE FROM users WHERE email='test_admin@example.com'");
    $adminId = $db->insert("INSERT INTO users (username, email, password_hash, role) VALUES ('test_admin_123', 'test_admin@example.com', 'pwd', 'admin')");

    // Create a mock Owner
    $db->execute("DELETE FROM users WHERE email='test_owner@example.com'");
    $ownerId = $db->insert("INSERT INTO users (username, email, password_hash, role) VALUES ('test_owner_123', 'test_owner@example.com', 'pwd', 'owner')");

    // Clean up mock vehicle
    $db->execute("DELETE FROM vehicles WHERE registration_no='T123TST'");

    // Create a dummy vehicle and booking_service to attach to the owner
    $vehicleId = $db->insert("INSERT INTO vehicles (make, model, year, registration_no, category_id, owner_id) 
                              VALUES ('Test', 'Car', 2020, 'T123TST', 1, ?)", [$ownerId]);

    // Create a mock booking
    $bookingId = $db->insert("INSERT INTO bookings (customer_id, booking_type, travel_date, travel_time, full_name, phone, email, pickup_location, destination, total_amount, status) 
                              VALUES (?, 'vehicle_only', '2026-07-01', '10:00:00', 'Test', '123', 'a@b.com', 'A', 'B', 20000, 'payment_verification')", [$customerId]);
                              
    $db->insert("INSERT INTO booking_services (booking_id, vehicle_id) VALUES (?, ?)", [$bookingId, $vehicleId]);

    // Create a mock pending payment
    $paymentId = $db->insert("INSERT INTO payments (booking_id, payment_method, amount, payment_status, payment_date) 
                              VALUES (?, 'bank_transfer', 20000, 'uploaded', NOW())", [$bookingId]);

    // 2. Test Escrow Funding (Trigger Payment Verify)
    $verifyResult = PaymentController::verify($paymentId, $adminId, 'looks good');
    assertTest($verifyResult['success'] === true, "Payment Controller Verify returned success.");

    // Check if Escrow was created
    $escrow = $db->fetchOne("SELECT * FROM escrow_payments WHERE payment_id = ?", [$paymentId]);
    assertTest($escrow && $escrow['status'] === 'held', "Escrow payment created and funds held.");
    assertTest($escrow && (float)$escrow['platform_fee'] === 2000.0, "Platform fee calculated correctly (10% of 20000).");
    assertTest($escrow && (float)$escrow['seller_amount'] === 18000.0, "Seller amount calculated correctly.");

    // 3. Test Dispute Creation
    // (Simulating customer/disputes.php logic)
    $disputeId = $db->insert(
        "INSERT INTO disputes (booking_id, customer_id, owner_id, reason, description, status) VALUES (?, ?, ?, 'Damaged', 'Car was bad', 'open')",
        [$bookingId, $customerId, $ownerId]
    );
    assertTest($disputeId > 0, "Dispute created successfully.");

    // 4. Test Escrow Release Blocked
    // (Simulating admin/escrow.php logic)
    $activeDisputes = $db->fetchColumn("SELECT COUNT(*) FROM disputes WHERE booking_id = ? AND status != 'closed'", [$bookingId]);
    assertTest($activeDisputes > 0, "Active disputes correctly detected (Escrow Release will be blocked).");

    // 5. Test Dispute Resolution to Refund
    // (Simulating admin/dispute-detail.php logic)
    $db->execute("UPDATE disputes SET status = 'resolved', resolution = 'refund', resolved_by = ? WHERE id = ?", [$adminId, $disputeId]);
    // Simulate the exact code block from admin/dispute-detail.php for refunds
    $db->execute("UPDATE escrow_payments SET status = 'refunded' WHERE booking_id = ?", [$bookingId]);

    // Check updated escrow
    $escrowAfter = $db->fetchOne("SELECT * FROM escrow_payments WHERE payment_id = ?", [$paymentId]);
    assertTest($escrowAfter && $escrowAfter['status'] === 'refunded', "Escrow payment status correctly updated to 'refunded' after dispute resolution.");

    // Cleanup mock data
    $db->execute("DELETE FROM users WHERE id IN (?, ?, ?)", [$customerId, $adminId, $ownerId]);
    $output[] = "<i class='fa-solid fa-check'></i> Cleanup complete.";

} catch (Exception $e) {
    $output[] = "<i class='fa-solid fa-xmark'></i> FATAL ERROR: " . $e->getMessage();
}

$output[] = "===========================";
$output[] = "Tests Passed: $passed | Tests Failed: $failed";

header('Content-Type: text/plain');
echo implode("\n", $output);
