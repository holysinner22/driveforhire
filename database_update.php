<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'helpers/functions.php';

header('Content-Type: text/plain');

$db = db();
try {
    $columns = $db->fetchAll("SHOW COLUMNS FROM bookings");
    $hasDurationType = false;
    foreach ($columns as $col) {
        if ($col['Field'] === 'duration_type') {
            $hasDurationType = true;
            break;
        }
    }
    if (!$hasDurationType) {
        $db->execute("ALTER TABLE bookings ADD COLUMN duration_type ENUM('hours', 'days') NOT NULL DEFAULT 'hours' AFTER duration_hours");
        echo "Column duration_type added successfully.\n";
    } else {
        echo "Column duration_type already exists.\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
