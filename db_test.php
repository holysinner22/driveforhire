<?php
header('Content-Type: text/plain');
$hosts = ['127.0.0.1', 'localhost', '::1'];
foreach ($hosts as $host) {
    echo "Testing $host...\n";
    try {
        $pdo = new PDO("mysql:host=$host;dbname=driveforhire_db;port=3306", 'root', '');
        echo "SUCCESS: Connected to $host\n\n";
    } catch (PDOException $e) {
        echo "FAILED: " . $e->getMessage() . "\n\n";
    }
}
