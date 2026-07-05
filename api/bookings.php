<?php
/**
 * Bookings API endpoint
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/BookingController.php';

if (!isAjax() && !isPost()) {
    header('HTTP/1.1 403 Forbidden');
    exit;
}

Auth::requireLogin();

$action = post('action', get('action', ''));
$userId = Auth::id();
$role   = Auth::role();

switch ($action) {
    case 'create':
    case '':
        // New booking (from wizard)
        if (!Auth::verifyCsrf(post('csrf_token'))) {
            Security::jsonResponse(['success'=>false,'message'=>'Invalid token'], 403);
        }
        Auth::requireRole('customer');
        $result = BookingController::create($userId);
        if ($result['success']) {
            BookingController::proceedToPayment($result['booking_id'], $userId);
            BookingController::generateInvoice($result['booking_id']);
        }
        Security::jsonResponse($result);
        break;

    case 'cancel':
        if (!Auth::verifyCsrf(post('csrf_token'))) {
            Security::jsonResponse(['success'=>false,'message'=>'Invalid token'], 403);
        }
        Auth::requireRole('customer');
        $bookingId = Security::sanitizeInt(post('booking_id'));
        $reason    = Security::clean(post('reason', ''));
        $result    = BookingController::cancel($bookingId, $userId, $reason);
        if ($result['success']) {
            flash('Booking cancelled successfully.', 'success');
        }
        redirect(APP_URL . '/customer/bookings.php');
        break;

    case 'assign':
        // Admin assigns driver/vehicle
        Auth::requireRole('admin');
        if (!Auth::verifyCsrf(post('csrf_token'))) {
            Security::jsonResponse(['success'=>false,'message'=>'Invalid token'], 403);
        }
        $bookingId = Security::sanitizeInt(post('booking_id'));
        $driverId  = Security::sanitizeInt(post('driver_id')) ?: null;
        $vehicleId = Security::sanitizeInt(post('vehicle_id')) ?: null;
        $result    = BookingController::assignResources($bookingId, $driverId, $vehicleId, $userId);
        Security::jsonResponse($result);
        break;

    case 'status':
        // Admin update status
        Auth::requireRole('admin');
        if (!Auth::verifyCsrf(post('csrf_token'))) {
            Security::jsonResponse(['success'=>false,'message'=>'Invalid token'], 403);
        }
        $bookingId = Security::sanitizeInt(post('booking_id'));
        $newStatus = Security::clean(post('status'));
        $note      = Security::clean(post('note', ''));
        $ok = BookingController::updateStatus($bookingId, $newStatus, $note);
        Security::jsonResponse(['success' => $ok]);
        break;

    case 'driver_accept':
        Auth::requireRole('driver');
        $bookingId = Security::sanitizeInt(post('booking_id'));
        require_once __DIR__ . '/../controllers/DriverController.php';
        $driver = DriverController::getDriverByUserId($userId);
        if (!$driver) Security::jsonResponse(['success'=>false,'message'=>'Driver not found.']);
        $result = DriverController::acceptBooking($bookingId, $driver['id']);
        Security::jsonResponse($result);
        break;

    case 'start_trip':
        Auth::requireRole('driver');
        if (!Auth::verifyCsrf(post('csrf_token'))) { Security::jsonResponse(['success'=>false,'message'=>'Invalid token'], 403); }
        $bookingId = Security::sanitizeInt(post('booking_id'));
        require_once __DIR__ . '/../controllers/DriverController.php';
        $driver = DriverController::getDriverByUserId($userId);
        $result = DriverController::startTrip($bookingId, $driver['id']);
        Security::jsonResponse($result);
        break;

    case 'complete_trip':
        Auth::requireRole('driver');
        if (!Auth::verifyCsrf(post('csrf_token'))) { Security::jsonResponse(['success'=>false,'message'=>'Invalid token'], 403); }
        $bookingId = Security::sanitizeInt(post('booking_id'));
        require_once __DIR__ . '/../controllers/DriverController.php';
        $driver = DriverController::getDriverByUserId($userId);
        $result = DriverController::completeTrip($bookingId, $driver['id']);
        Security::jsonResponse($result);
        break;

    case 'available_drivers':
        Auth::requireRole('admin');
        $travelDate = Security::clean(get('date', date('Y-m-d')));
        $drivers = db()->fetchAll(
            "SELECT d.id, d.full_name, d.phone, d.rating, da.is_available,
                    (SELECT COUNT(*) FROM booking_services bs JOIN bookings b ON b.id=bs.booking_id WHERE bs.driver_id=d.id AND b.travel_date=? AND b.status NOT IN ('cancelled','completed')) AS conflict
             FROM drivers d LEFT JOIN driver_availability da ON da.driver_id=d.id
             WHERE d.status='approved' ORDER BY d.rating DESC",
            [$travelDate]
        );
        Security::jsonResponse(['success' => true, 'drivers' => $drivers]);
        break;

    case 'available_vehicles':
        Auth::requireRole('admin');
        $travelDate = Security::clean(get('date', date('Y-m-d')));
        $vehicles = db()->fetchAll(
            "SELECT v.id, v.make, v.model, v.registration_no, v.passenger_capacity, v.hourly_rate, vc.name AS category_name,
                    (SELECT COUNT(*) FROM booking_services bs JOIN bookings b ON b.id=bs.booking_id WHERE bs.vehicle_id=v.id AND b.travel_date=? AND b.status NOT IN ('cancelled','completed')) AS conflict
             FROM vehicles v LEFT JOIN vehicle_categories vc ON vc.id=v.category_id
             WHERE v.status='available' ORDER BY vc.name, v.make",
            [$travelDate]
        );
        Security::jsonResponse(['success' => true, 'vehicles' => $vehicles]);
        break;

    default:
        Security::jsonResponse(['success' => false, 'message' => 'Unknown action.'], 400);
}
