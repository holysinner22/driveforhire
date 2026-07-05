<?php
/**
 * Driver Availability/Status API
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/DriverController.php';

Auth::requireRole('driver');

$action = post('action', get('action', ''));
$userId = Auth::id();
$driver = DriverController::getDriverByUserId($userId);

if (!$driver) { Security::jsonResponse(['success'=>false,'message'=>'Driver not found'], 404); }

switch ($action) {
    case 'update_availability':
        $status   = Security::clean(post('status', 'offline'));
        $location = Security::clean(post('location', ''));
        $ok = DriverController::updateAvailability($driver['id'], $status, $location);
        Security::jsonResponse(['success' => $ok]);
        break;

    case 'update_profile':
        if (!Auth::verifyCsrf(post('csrf_token'))) { Security::jsonResponse(['success'=>false,'message'=>'Invalid token'], 403); }
        $result = DriverController::updateProfile($driver['id'], $userId, $_POST);
        if (isAjax()) Security::jsonResponse($result);
        flash($result['success'] ? 'Profile updated!' : implode(' ', $result['errors']??[]), $result['success']?'success':'danger');
        redirect(APP_URL . '/driver/profile.php');
        break;

    case 'ratings':
        $page    = max(1, (int)get('page', 1));
        $ratings = DriverController::getRatings($driver['id'], $page);
        Security::jsonResponse(['success' => true, 'data' => $ratings]);
        break;

    default:
        Security::jsonResponse(['success'=>false,'message'=>'Unknown action'], 400);
}
