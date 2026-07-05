<?php
/**
 * Payments API endpoint
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/PaymentController.php';

Auth::requireLogin();

$action = post('action', get('action', 'pay'));
$userId = Auth::id();

switch ($action) {
    case 'pay':
    case '':
        Auth::requireRole('customer');
        if (!Auth::verifyCsrf(post('csrf_token'))) {
            Security::jsonResponse(['success'=>false,'message'=>'Invalid token'], 403);
        }
        $bookingId = Security::sanitizeInt(post('booking_id'));
        $result = PaymentController::submit($bookingId, $userId);
        if (isAjax()) {
            Security::jsonResponse($result);
        }
        if ($result['success']) { flash('Payment submitted successfully! Our team will verify shortly.', 'success'); }
        else { flash(implode(' ', $result['errors']), 'danger'); }
        redirect(APP_URL . '/customer/bookings.php');
        break;

    case 'reupload':
        Auth::requireRole('customer');
        if (!Auth::verifyCsrf(post('csrf_token'))) {
            Security::jsonResponse(['success'=>false,'message'=>'Invalid token'], 403);
        }
        $paymentId = Security::sanitizeInt(post('payment_id'));
        $result = PaymentController::reUploadProof($paymentId, $userId);
        if ($result['success']) { flash('Payment proof re-uploaded.', 'success'); }
        else { flash(implode(' ', $result['errors']), 'danger'); }
        redirect(APP_URL . '/customer/bookings.php');
        break;

    case 'verify':
        Auth::requireRole('admin');
        if (!Auth::verifyCsrf(post('csrf_token'))) {
            Security::jsonResponse(['success'=>false,'message'=>'Invalid token'], 403);
        }
        $paymentId = Security::sanitizeInt(post('payment_id'));
        $notes     = Security::clean(post('notes', ''));
        $result = PaymentController::verify($paymentId, $userId, $notes);
        if (isAjax()) Security::jsonResponse($result);
        flash($result['success'] ? 'Payment verified!' : $result['message'], $result['success'] ? 'success' : 'danger');
        redirect(APP_URL . '/admin/payments.php');
        break;

    case 'reject':
        Auth::requireRole('admin');
        if (!Auth::verifyCsrf(post('csrf_token'))) {
            Security::jsonResponse(['success'=>false,'message'=>'Invalid token'], 403);
        }
        $paymentId = Security::sanitizeInt(post('payment_id'));
        $reason    = Security::clean(post('reason', ''));
        $result = PaymentController::reject($paymentId, $userId, $reason);
        if (isAjax()) Security::jsonResponse($result);
        flash($result['success'] ? 'Payment rejected.' : $result['message'], $result['success'] ? 'warning' : 'danger');
        redirect(APP_URL . '/admin/payments.php');
        break;

    default:
        Security::jsonResponse(['success'=>false,'message'=>'Unknown action'], 400);
}
