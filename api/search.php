<?php
/**
 * Global search API
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/AdminController.php';

Auth::requireRole('admin');

$q = Security::clean(get('q', ''));
if (strlen($q) < 2) { Security::jsonResponse(['bookings'=>[],'drivers'=>[],'customers'=>[]]); }

$results = AdminController::globalSearch($q);
Security::jsonResponse($results);
