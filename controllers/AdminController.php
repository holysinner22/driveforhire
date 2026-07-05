<?php
/**
 * DriveForHire - AdminController
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

class AdminController {

    // ── Dashboard Stats ───────────────────────────────────────────────────────
    public static function getDashboardStats(): array {
        return [
            'total_bookings'          => db()->fetchColumn("SELECT COUNT(*) FROM bookings"),
            'today_bookings'          => db()->fetchColumn("SELECT COUNT(*) FROM bookings WHERE DATE(created_at)=CURDATE()"),
            'pending_payments'        => db()->fetchColumn("SELECT COUNT(*) FROM payments WHERE payment_status IN ('uploaded','pending')"),
            'pending_payment_amount'  => db()->fetchColumn("SELECT COALESCE(SUM(amount),0) FROM payments WHERE payment_status IN ('uploaded','pending')"),
            'active_drivers'          => db()->fetchColumn("SELECT COUNT(*) FROM drivers WHERE status='approved'"),
            'available_drivers'       => db()->fetchColumn("SELECT COUNT(*) FROM driver_availability WHERE is_available='available'"),
            'available_vehicles'      => db()->fetchColumn("SELECT COUNT(*) FROM vehicles WHERE status='available'"),
            'pending_verifications'   => db()->fetchColumn("SELECT COUNT(*) FROM drivers WHERE status='pending'"),
            'total_customers'         => db()->fetchColumn("SELECT COUNT(*) FROM users WHERE role='customer'"),
            'monthly_revenue'         => db()->fetchColumn("SELECT COALESCE(SUM(p.amount),0) FROM payments p WHERE p.payment_status='verified' AND MONTH(p.verified_at)=MONTH(NOW()) AND YEAR(p.verified_at)=YEAR(NOW())"),
            'total_revenue'           => db()->fetchColumn("SELECT COALESCE(SUM(p.amount),0) FROM payments p WHERE p.payment_status='verified'"),
            'active_bookings'         => db()->fetchColumn("SELECT COUNT(*) FROM bookings WHERE status IN ('confirmed','assigned','in_progress')"),
        ];
    }

    // ── Monthly Revenue Chart ─────────────────────────────────────────────────
    public static function getMonthlyRevenue(): array {
        $rows = db()->fetchAll(
            "SELECT MONTH(verified_at) AS month, YEAR(verified_at) AS year, SUM(amount) AS revenue
             FROM payments WHERE payment_status='verified' AND verified_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
             GROUP BY YEAR(verified_at), MONTH(verified_at) ORDER BY year, month"
        );
        $months = [];
        $values = [];
        foreach ($rows as $r) {
            $months[] = date('M Y', mktime(0,0,0,$r['month'],1,$r['year']));
            $values[] = (float)$r['revenue'];
        }
        return ['labels' => $months, 'data' => $values];
    }

    // ── Driver Verification ───────────────────────────────────────────────────
    public static function getPendingDrivers(int $page = 1, string $search = '', string $status = 'pending'): array {
        $allowedStatuses = ['pending', 'approved', 'rejected'];
        if (!in_array($status, $allowedStatuses)) $status = 'pending';
        $where  = "WHERE d.status=?";
        $params = [$status];
        if ($search) {
            $where .= " AND (d.full_name LIKE ? OR d.phone LIKE ? OR d.email LIKE ?)";
            $s = "%{$search}%";
            $params[] = $s; $params[] = $s; $params[] = $s;
        }
        $sql = "SELECT d.*, u.username, u.email AS user_email,
                       da.is_available
                FROM drivers d
                JOIN users u ON u.id=d.user_id
                LEFT JOIN driver_availability da ON da.driver_id=d.id
                {$where} ORDER BY d.created_at DESC";
        return db()->paginate($sql, $params, $page, 15);
    }

    public static function getDriverDocuments(int $driverId): array {
        return db()->fetchAll("SELECT * FROM driver_documents WHERE driver_id=? ORDER BY document_type", [$driverId]);
    }

    public static function approveDriver(int $driverId, int $adminId, string $notes = ''): array {
        $driver = db()->fetchOne("SELECT * FROM drivers WHERE id=?", [$driverId]);
        if (!$driver) return ['success' => false, 'message' => 'Driver not found.'];

        db()->execute(
            "UPDATE drivers SET status='approved', approved_by=?, approved_at=NOW() WHERE id=?",
            [$adminId, $driverId]
        );
        db()->execute("UPDATE driver_availability SET is_available='available' WHERE driver_id=?", [$driverId]);

        $user = db()->fetchOne("SELECT u.email, up.full_name FROM users u LEFT JOIN user_profiles up ON up.user_id=u.id WHERE u.id=?", [$driver['user_id']]);
        if ($user) {
            Mailer::driverApproved($user['email'], $user['full_name']??'');
            Notification::send($driver['user_id'], 'Application Approved!',
                'Congratulations! Your driver application has been approved. You can now accept bookings.',
                'success'
            );
        }
        db()->execute(
            "INSERT INTO activity_logs (user_id, action, description, ip_address, created_at) VALUES (?,?,?,?,NOW())",
            [$adminId, 'approve_driver', "Approved driver ID {$driverId}", $_SERVER['REMOTE_ADDR']??'']
        );
        return ['success' => true];
    }

    public static function rejectDriver(int $driverId, int $adminId, string $reason): array {
        if (!$reason) return ['success' => false, 'message' => 'Rejection reason is required.'];
        $driver = db()->fetchOne("SELECT * FROM drivers WHERE id=?", [$driverId]);
        if (!$driver) return ['success' => false, 'message' => 'Driver not found.'];

        db()->execute(
            "UPDATE drivers SET status='rejected', rejection_reason=? WHERE id=?",
            [$reason, $driverId]
        );
        $user = db()->fetchOne("SELECT u.email, up.full_name FROM users u LEFT JOIN user_profiles up ON up.user_id=u.id WHERE u.id=?", [$driver['user_id']]);
        if ($user) {
            Notification::send($driver['user_id'], 'Application Update',
                "Your driver application was not approved. Reason: {$reason}. Contact support for assistance.", 'danger'
            );
        }
        return ['success' => true];
    }

    // ── Vehicle Management ────────────────────────────────────────────────────
    public static function getAllVehicles(int $page = 1, string $search = '', string $status = ''): array {
        $where  = "WHERE 1=1";
        $params = [];
        if ($search) { $where .= " AND (v.make LIKE ? OR v.model LIKE ? OR v.registration_no LIKE ?)"; $s="%{$search}%"; $params=[$s,$s,$s]; }
        if ($status) { $where .= " AND v.status=?"; $params[] = $status; }
        $sql = "SELECT v.*, vc.name AS category_name FROM vehicles v LEFT JOIN vehicle_categories vc ON vc.id=v.category_id {$where} ORDER BY v.created_at DESC";
        return db()->paginate($sql, $params, $page, 15);
    }

    public static function addVehicle(array $data, ?array $imageFile = null): array {
        $errors = [];
        if (empty($data['make']))            $errors[] = 'Make is required.';
        if (empty($data['model']))           $errors[] = 'Model is required.';
        if (empty($data['registration_no'])) $errors[] = 'Registration number is required.';
        if ($errors) return ['success' => false, 'errors' => $errors];

        if (db()->fetchOne("SELECT id FROM vehicles WHERE registration_no=?", [$data['registration_no']])) {
            return ['success' => false, 'errors' => ['Registration number already exists.']];
        }

        $imagePath = null;
        if ($imageFile && !empty($imageFile['tmp_name'])) {
            $imagePath = Security::moveUpload($imageFile, 'vehicle-images', 'vehicle');
        }

        $vehicleId = db()->insert(
            "INSERT INTO vehicles (make, model, year, registration_no, color, category_id, passenger_capacity, fuel_type, status, hourly_rate, daily_rate, primary_image)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?)",
            [$data['make'], $data['model'], $data['year']??date('Y'), $data['registration_no'],
             $data['color']??'', $data['category_id']??null, $data['passenger_capacity']??4,
             $data['fuel_type']??'petrol', 'available', $data['hourly_rate']??0, $data['daily_rate']??0, $imagePath]
        );

        if ($imagePath) {
            db()->execute("INSERT INTO vehicle_images (vehicle_id, image_path, is_primary) VALUES (?,?,1)", [$vehicleId, $imagePath]);
        }

        return ['success' => true, 'vehicle_id' => $vehicleId];
    }

    // ── Customer Management ───────────────────────────────────────────────────
    public static function getAllCustomers(int $page = 1, string $search = ''): array {
        $where  = "WHERE u.role='customer'";
        $params = [];
        if ($search) {
            $where .= " AND (up.full_name LIKE ? OR u.email LIKE ? OR up.phone LIKE ? OR up.organization LIKE ?)";
            $s = "%{$search}%";
            $params = [$s, $s, $s, $s];
        }
        $sql = "SELECT u.*, up.full_name, up.phone, up.organization,
                       COUNT(b.id) AS booking_count,
                       COALESCE(SUM(CASE WHEN p.payment_status='verified' THEN p.amount ELSE 0 END),0) AS total_spent
                FROM users u
                LEFT JOIN user_profiles up ON up.user_id=u.id
                LEFT JOIN bookings b ON b.customer_id=u.id
                LEFT JOIN payments p ON p.booking_id=b.id
                {$where} GROUP BY u.id ORDER BY u.created_at DESC";
        return db()->paginate($sql, $params, $page, 15);
    }

    public static function toggleCustomerStatus(int $userId, int $adminId): array {
        $user = db()->fetchOne("SELECT status FROM users WHERE id=? AND role='customer'", [$userId]);
        if (!$user) return ['success' => false, 'message' => 'User not found.'];
        $newStatus = $user['status'] === 'active' ? 'suspended' : 'active';
        db()->execute("UPDATE users SET status=? WHERE id=?", [$newStatus, $userId]);
        db()->execute(
            "INSERT INTO activity_logs (user_id, action, description, ip_address, created_at) VALUES (?,?,?,?,NOW())",
            [$adminId, 'toggle_customer', "Changed user {$userId} status to {$newStatus}", $_SERVER['REMOTE_ADDR']??'']
        );
        return ['success' => true, 'new_status' => $newStatus];
    }

    // ── All Bookings ──────────────────────────────────────────────────────────
    public static function getAllBookings(int $page = 1, array $filters = []): array {
        $where  = "WHERE 1=1";
        $params = [];
        if (!empty($filters['status']))   { $where .= " AND b.status=?";       $params[] = $filters['status']; }
        if (!empty($filters['type']))     { $where .= " AND b.booking_type=?"; $params[] = $filters['type']; }
        if (!empty($filters['date_from']))  { $where .= " AND b.travel_date>=?"; $params[] = $filters['date_from']; }
        if (!empty($filters['date_to']))    { $where .= " AND b.travel_date<=?"; $params[] = $filters['date_to']; }
        if (!empty($filters['search'])) {
            $where .= " AND (b.booking_ref LIKE ? OR up.full_name LIKE ? OR b.email LIKE ? OR b.phone LIKE ?)";
            $s = "%{$filters['search']}%"; $params = array_merge($params, [$s,$s,$s,$s]);
        }
        $sql = "SELECT b.*, up.full_name AS customer_name,
                       MAX(p.payment_status) AS payment_status, MAX(i.invoice_no) AS invoice_no,
                       MAX(d.full_name) AS driver_name, MAX(bs.vehicle_id) AS vehicle_id,
                       MAX(v.make) AS vehicle_make, MAX(v.model) AS vehicle_model,
                       MAX(v.registration_no) AS vehicle_reg
                FROM bookings b
                JOIN users u ON u.id=b.customer_id
                LEFT JOIN user_profiles up ON up.user_id=u.id
                LEFT JOIN payments p ON p.booking_id=b.id
                LEFT JOIN invoices i ON i.booking_id=b.id
                LEFT JOIN booking_services bs ON bs.booking_id=b.id
                LEFT JOIN drivers d ON d.id=bs.driver_id
                LEFT JOIN vehicles v ON v.id=bs.vehicle_id
                {$where} GROUP BY b.id ORDER BY b.created_at DESC";
        return db()->paginate($sql, $params, $page, 15);
    }


    // ── Reports ───────────────────────────────────────────────────────────────
    public static function getRevenueReport(string $from, string $to): array {
        return db()->fetchAll(
            "SELECT DATE(p.verified_at) AS date, COUNT(*) AS transactions, SUM(p.amount) AS revenue
             FROM payments p WHERE p.payment_status='verified' AND p.verified_at BETWEEN ? AND ?
             GROUP BY DATE(p.verified_at) ORDER BY date",
            [$from, $to . ' 23:59:59']
        );
    }

    public static function getDriverPerformance(): array {
        return db()->fetchAll(
            "SELECT d.full_name, d.rating, d.total_trips, da.is_available,
                    COUNT(DISTINCT b.id) AS bookings_this_month,
                    AVG(r.driver_rating) AS avg_rating
             FROM drivers d
             LEFT JOIN driver_availability da ON da.driver_id=d.id
             LEFT JOIN booking_services bs ON bs.driver_id=d.id
             LEFT JOIN bookings b ON b.id=bs.booking_id AND MONTH(b.travel_date)=MONTH(NOW())
             LEFT JOIN ratings r ON r.driver_id=d.id
             WHERE d.status='approved'
             GROUP BY d.id ORDER BY d.rating DESC"
        );
    }

    // ── Global Search ─────────────────────────────────────────────────────────
    public static function globalSearch(string $query): array {
        $s = "%{$query}%";
        return [
            'bookings' => db()->fetchAll(
                "SELECT b.id, b.booking_ref, b.status, b.travel_date, up.full_name AS customer_name
                 FROM bookings b LEFT JOIN user_profiles up ON up.user_id=b.customer_id
                 WHERE b.booking_ref LIKE ? OR up.full_name LIKE ? OR b.email LIKE ? OR b.phone LIKE ?
                 LIMIT 5",
                [$s, $s, $s, $s]
            ),
            'drivers' => db()->fetchAll(
                "SELECT id, full_name, phone, status FROM drivers WHERE full_name LIKE ? OR phone LIKE ? OR email LIKE ? LIMIT 5",
                [$s, $s, $s]
            ),
            'customers' => db()->fetchAll(
                "SELECT u.id, up.full_name, u.email, up.phone FROM users u LEFT JOIN user_profiles up ON up.user_id=u.id
                 WHERE u.role='customer' AND (up.full_name LIKE ? OR u.email LIKE ? OR up.phone LIKE ?) LIMIT 5",
                [$s, $s, $s]
            ),
        ];
    }
}
