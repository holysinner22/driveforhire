<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

try {
    $sql = file_get_contents(__DIR__ . '/database/ecommerce_migrations.sql');
    $pdo = db()->getConnection();
    $pdo->exec($sql);
    echo "Migrations ran successfully.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
