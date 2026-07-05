<?php
/**
 * DriveForHire - AuthController
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

class AuthController {

    // ── Customer Registration ─────────────────────────────────────────────────
    public static function register(): array {
        $errors = [];
        $username = Security::clean(post('username'));
        $email    = Security::sanitizeEmail(post('email'));
        $fullName = Security::clean(post('full_name'));
        $phone    = Security::clean(post('phone'));
        $password = post('password');
        $confirm  = post('confirm_password');

        if (strlen($username) < 3)          $errors[] = 'Username must be at least 3 characters.';
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) $errors[] = 'Username may only contain letters, numbers, and underscores.';
        if (!Security::validateEmail($email)) $errors[] = 'Invalid email address.';
        if (strlen($fullName) < 2)           $errors[] = 'Full name is required.';
        if (!Security::validatePhone($phone)) $errors[] = 'Invalid phone number.';

        $pwErrors = Security::validatePassword($password);
        $errors   = array_merge($errors, $pwErrors);
        if ($password !== $confirm) $errors[] = 'Passwords do not match.';

        if (!$errors) {
            // Check uniqueness
            if (db()->fetchOne("SELECT id FROM users WHERE username=?", [$username])) $errors[] = 'Username already taken.';
            if (db()->fetchOne("SELECT id FROM users WHERE email=?", [$email]))       $errors[] = 'Email already registered.';
        }

        if ($errors) return ['success' => false, 'errors' => $errors];

        try {
            db()->beginTransaction();
            $hash   = Security::hashPassword($password);
            $userId = db()->insert(
                "INSERT INTO users (username, email, password_hash, role, status, created_at) VALUES (?,?,?,'customer','active',NOW())",
                [$username, $email, $hash]
            );
            db()->execute(
                "INSERT INTO user_profiles (user_id, full_name, phone, created_at) VALUES (?,?,?,NOW())",
                [$userId, $fullName, $phone]
            );
            db()->commit();

            Mailer::registrationConfirmation($email, $fullName);
            return ['success' => true, 'user_id' => $userId];
        } catch (Exception $e) {
            db()->rollback();
            error_log('Register error: ' . $e->getMessage());
            return ['success' => false, 'errors' => ['Registration failed. Please try again.']];
        }
    }

    // ── Driver Registration ────────────────────────────────────────────────────
    public static function registerDriver(): array {
        $errors = [];

        // Section 1 - Personal
        $fullName    = Security::clean(post('full_name'));
        $dob         = post('date_of_birth');
        $gender      = post('gender');
        $phone       = Security::clean(post('phone'));
        $email       = Security::sanitizeEmail(post('email'));
        $address     = Security::clean(post('physical_address'));
        $nationality = Security::clean(post('nationality'));

        // Section 2 - Documents
        $nidaNo      = Security::clean(post('nida_number'));

        // Section 3 - Driving
        $licenceNo   = Security::clean(post('licence_number'));
        $licenceExp  = post('licence_expiry');
        $licenceClass= post('licence_class');

        // Section 5 - Experience
        $yearsExp    = Security::sanitizeInt(post('years_experience', 0));

        // Section 6 - Languages
        $languages   = post('languages', []);
        if (!is_array($languages)) $languages = [];

        // Section 7 - Emergency
        $emName      = Security::clean(post('emergency_name'));
        $emRelation  = Security::clean(post('emergency_relationship'));
        $emPhone     = Security::clean(post('emergency_phone'));

        // Section 10 - Account
        $username    = Security::clean(post('username'));
        $password    = post('password');
        $confirm     = post('confirm_password');

        // Validate
        if (strlen($fullName) < 2)            $errors[] = 'Full name is required.';
        if (!$dob || !Security::validateDate($dob)) $errors[] = 'Valid date of birth is required.';
        elseif (!Security::validateAge($dob, 21))   $errors[] = 'Driver must be at least 21 years old.';
        if (!in_array($gender, ['male','female']))   $errors[] = 'Gender is required.';
        if (!Security::validatePhone($phone))        $errors[] = 'Invalid phone number.';
        if (!Security::validateEmail($email))        $errors[] = 'Invalid email address.';
        if (strlen($address) < 5)                    $errors[] = 'Physical address is required.';
        if (strlen($nationality) < 2)                $errors[] = 'Nationality is required.';
        if (strlen($nidaNo) < 5)                     $errors[] = 'NIDA number is required.';
        if (strlen($licenceNo) < 3)                  $errors[] = 'Driving licence number is required.';
        if (!$licenceExp)                            $errors[] = 'Licence expiry date is required.';
        if (!$licenceClass)                          $errors[] = 'Licence class is required.';
        if (empty($languages))                       $errors[] = 'At least one language is required.';
        if (strlen($emName) < 2)                     $errors[] = 'Emergency contact name is required.';
        if (strlen($emRelation) < 2)                 $errors[] = 'Emergency contact relationship is required.';
        if (!Security::validatePhone($emPhone))      $errors[] = 'Invalid emergency phone number.';
        if (strlen($username) < 3)                   $errors[] = 'Username must be at least 3 characters.';

        $pwErrors = Security::validatePassword($password);
        $errors   = array_merge($errors, $pwErrors);
        if ($password !== $confirm)                  $errors[] = 'Passwords do not match.';

        if (!$errors) {
            if (db()->fetchOne("SELECT id FROM users WHERE username=?", [$username]))   $errors[] = 'Username already taken.';
            if (db()->fetchOne("SELECT id FROM users WHERE email=?", [$email]))         $errors[] = 'Email already registered.';
            if (db()->fetchOne("SELECT id FROM driver_documents WHERE document_number=? AND document_type='nida'", [$nidaNo])) $errors[] = 'NIDA number already registered.';
            if (db()->fetchOne("SELECT id FROM driver_documents WHERE document_number=? AND document_type='licence'", [$licenceNo])) $errors[] = 'Licence number already registered.';
        }

        if ($errors) return ['success' => false, 'errors' => $errors];

        try {
            db()->beginTransaction();

            // Create user
            $hash   = Security::hashPassword($password);
            $userId = db()->insert(
                "INSERT INTO users (username, email, password_hash, role, status) VALUES (?,?,?,'driver','active')",
                [$username, $email, $hash]
            );
            db()->execute(
                "INSERT INTO user_profiles (user_id, full_name, phone) VALUES (?,?,?)",
                [$userId, $fullName, $phone]
            );

            // Create driver record
            $driverId = db()->insert(
                "INSERT INTO drivers (user_id, full_name, date_of_birth, gender, phone, email, address, nationality, status)
                 VALUES (?,?,?,?,?,?,?,?,'pending')",
                [$userId, $fullName, $dob, $gender, $phone, $email, $address, $nationality]
            );

            // Documents
            self::handleDriverDoc($driverId, 'nida',    $nidaNo,    $_FILES['nida_card']   ?? null, $licenceExp);
            self::handleDriverDoc($driverId, 'licence',  $licenceNo, $_FILES['licence_file']?? null, $licenceExp);
            if (!empty($_FILES['passport_photo']['tmp_name'])) {
                $pp = Security::moveUpload($_FILES['passport_photo'], 'driver-docs', 'passport');
                if ($pp) db()->execute("INSERT INTO driver_documents (driver_id, document_type, file_path, status) VALUES (?,?,?,'pending')", [$driverId,'passport_photo',$pp]);
            }
            if (!empty($_FILES['police_clearance']['tmp_name'])) {
                $pc = Security::moveUpload($_FILES['police_clearance'], 'driver-docs', 'police');
                if ($pc) db()->execute("INSERT INTO driver_documents (driver_id, document_type, file_path, status) VALUES (?,?,?,'pending')", [$driverId,'police_clearance',$pc]);
            }
            if (!empty($_FILES['recommendation_letter']['tmp_name'])) {
                $rl = Security::moveUpload($_FILES['recommendation_letter'], 'driver-docs', 'rec');
                if ($rl) db()->execute("INSERT INTO driver_documents (driver_id, document_type, file_path, status) VALUES (?,?,?,'pending')", [$driverId,'recommendation_letter',$rl]);
            }

            // Experience
            db()->execute(
                "INSERT INTO driver_experience (driver_id, years_experience, previous_employer, previous_role, reference_contact) VALUES (?,?,?,?,?)",
                [$driverId, $yearsExp, Security::clean(post('previous_employer','')), Security::clean(post('previous_role','')), Security::clean(post('reference_contact',''))]
            );

            // Languages
            foreach ($languages as $lang) {
                db()->execute("INSERT INTO driver_languages (driver_id, language, proficiency) VALUES (?,?,'fluent')", [$driverId, Security::clean($lang)]);
            }

            // Emergency contact
            db()->execute(
                "INSERT INTO driver_emergency_contact (driver_id, name, relationship, phone) VALUES (?,?,?,?)",
                [$driverId, $emName, $emRelation, $emPhone]
            );

            // Availability
            db()->execute("INSERT INTO driver_availability (driver_id, is_available) VALUES (?,'offline')", [$driverId]);

            db()->commit();

            Mailer::driverRegistered($email, $fullName);
            return ['success' => true, 'driver_id' => $driverId];
        } catch (Exception $e) {
            db()->rollback();
            error_log('Driver register error: ' . $e->getMessage());
            return ['success' => false, 'errors' => ['Registration failed: ' . $e->getMessage()]];
        }
    }

    // ── Owner Registration ─────────────────────────────────────────────────────
    public static function registerOwner(): array {
        $errors = [];

        // Account Details
        $fullName = Security::clean(post('full_name'));
        $phone    = Security::clean(post('phone'));
        $email    = Security::sanitizeEmail(post('email'));
        $username = Security::clean(post('username'));
        $password = post('password');
        $confirm  = post('confirm_password');
        $isDriver = post('is_driver') === 'yes';

        // Basic Validations
        if (strlen($fullName) < 2)            $errors[] = 'Full name is required.';
        if (!Security::validatePhone($phone))        $errors[] = 'Invalid phone number.';
        if (!Security::validateEmail($email))        $errors[] = 'Invalid email address.';
        if (strlen($username) < 3)                   $errors[] = 'Username must be at least 3 characters.';
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) $errors[] = 'Username may only contain letters, numbers, and underscores.';
        
        $pwErrors = Security::validatePassword($password);
        $errors   = array_merge($errors, $pwErrors);
        if ($password !== $confirm)                  $errors[] = 'Passwords do not match.';

        // Additional Driver Details validation (only if isDriver is true)
        if ($isDriver) {
            $dob         = post('date_of_birth');
            $gender      = post('gender');
            $address     = Security::clean(post('physical_address'));
            $nationality = Security::clean(post('nationality'));
            $nidaNo      = Security::clean(post('nida_number'));
            $licenceNo   = Security::clean(post('licence_number'));
            $licenceExp  = post('licence_expiry');
            $licenceClass= post('licence_class');
            $yearsExp    = Security::sanitizeInt(post('years_experience', 0));
            $languages   = post('languages', []);
            if (!is_array($languages)) $languages = [];
            $emName      = Security::clean(post('emergency_name'));
            $emRelation  = Security::clean(post('emergency_relationship'));
            $emPhone     = Security::clean(post('emergency_phone'));

            if (!$dob || !Security::validateDate($dob)) $errors[] = 'Valid date of birth is required.';
            elseif (!Security::validateAge($dob, 21))   $errors[] = 'Driver must be at least 21 years old.';
            if (!in_array($gender, ['male','female']))   $errors[] = 'Gender is required.';
            if (strlen($address) < 5)                    $errors[] = 'Physical address is required.';
            if (strlen($nationality) < 2)                $errors[] = 'Nationality is required.';
            if (strlen($nidaNo) < 5)                     $errors[] = 'NIDA number is required.';
            if (strlen($licenceNo) < 3)                  $errors[] = 'Driving licence number is required.';
            if (!$licenceExp)                            $errors[] = 'Licence expiry date is required.';
            if (!$licenceClass)                          $errors[] = 'Licence class is required.';
            if (empty($languages))                       $errors[] = 'At least one language is required.';
            if (strlen($emName) < 2)                     $errors[] = 'Emergency contact name is required.';
            if (strlen($emRelation) < 2)                 $errors[] = 'Emergency contact relationship is required.';
            if (!Security::validatePhone($emPhone))      $errors[] = 'Invalid emergency phone number.';
        }

        if (!$errors) {
            if (db()->fetchOne("SELECT id FROM users WHERE username=?", [$username]))   $errors[] = 'Username already taken.';
            if (db()->fetchOne("SELECT id FROM users WHERE email=?", [$email]))         $errors[] = 'Email already registered.';
            if ($isDriver) {
                if (db()->fetchOne("SELECT id FROM driver_documents WHERE document_number=? AND document_type='nida'", [$nidaNo])) $errors[] = 'NIDA number already registered.';
                if (db()->fetchOne("SELECT id FROM driver_documents WHERE document_number=? AND document_type='licence'", [$licenceNo])) $errors[] = 'Licence number already registered.';
            }
        }

        if ($errors) return ['success' => false, 'errors' => $errors];

        try {
            db()->beginTransaction();

            // Create user
            $hash   = Security::hashPassword($password);
            $userId = db()->insert(
                "INSERT INTO users (username, email, password_hash, role, status) VALUES (?,?,?,'owner','active')",
                [$username, $email, $hash]
            );
            db()->execute(
                "INSERT INTO user_profiles (user_id, full_name, phone) VALUES (?,?,?)",
                [$userId, $fullName, $phone]
            );

            if ($isDriver) {
                // Create driver record
                $driverId = db()->insert(
                    "INSERT INTO drivers (user_id, full_name, date_of_birth, gender, phone, email, address, nationality, status)
                     VALUES (?,?,?,?,?,?,?,?,'pending')",
                    [$userId, $fullName, $dob, $gender, $phone, $email, $address, $nationality]
                );

                // Documents
                self::handleDriverDoc($driverId, 'nida',    $nidaNo,    $_FILES['nida_card']   ?? null, $licenceExp);
                self::handleDriverDoc($driverId, 'licence',  $licenceNo, $_FILES['licence_file']?? null, $licenceExp);
                if (!empty($_FILES['passport_photo']['tmp_name'])) {
                    $pp = Security::moveUpload($_FILES['passport_photo'], 'driver-docs', 'passport');
                    if ($pp) db()->execute("INSERT INTO driver_documents (driver_id, document_type, file_path, status) VALUES (?,?,?,'pending')", [$driverId,'passport_photo',$pp]);
                }
                if (!empty($_FILES['police_clearance']['tmp_name'])) {
                    $pc = Security::moveUpload($_FILES['police_clearance'], 'driver-docs', 'police');
                    if ($pc) db()->execute("INSERT INTO driver_documents (driver_id, document_type, file_path, status) VALUES (?,?,?,'pending')", [$driverId,'police_clearance',$pc]);
                }
                if (!empty($_FILES['recommendation_letter']['tmp_name'])) {
                    $rl = Security::moveUpload($_FILES['recommendation_letter'], 'driver-docs', 'rec');
                    if ($rl) db()->execute("INSERT INTO driver_documents (driver_id, document_type, file_path, status) VALUES (?,?,?,'pending')", [$driverId,'recommendation_letter',$rl]);
                }

                // Experience
                db()->execute(
                    "INSERT INTO driver_experience (driver_id, years_experience, previous_employer, previous_role, reference_contact) VALUES (?,?,?,?,?)",
                    [$driverId, $yearsExp, Security::clean(post('previous_employer','')), Security::clean(post('previous_role','')), Security::clean(post('reference_contact',''))]
                );

                // Languages
                foreach ($languages as $lang) {
                    db()->execute("INSERT INTO driver_languages (driver_id, language, proficiency) VALUES (?,?,'fluent')", [$driverId, Security::clean($lang)]);
                }

                // Emergency contact
                db()->execute(
                    "INSERT INTO driver_emergency_contact (driver_id, name, relationship, phone) VALUES (?,?,?,?)",
                    [$driverId, $emName, $emRelation, $emPhone]
                );

                // Availability
                db()->execute("INSERT INTO driver_availability (driver_id, is_available) VALUES (?,'offline')", [$driverId]);
            }

            db()->commit();

            Mailer::registrationConfirmation($email, $fullName);
            return ['success' => true, 'user_id' => $userId];
        } catch (Exception $e) {
            db()->rollback();
            error_log('Owner register error: ' . $e->getMessage());
            return ['success' => false, 'errors' => ['Registration failed: ' . $e->getMessage()]];
        }
    }

    private static function handleDriverDoc(int $driverId, string $type, string $number, ?array $file, ?string $expiry): void {
        $filePath = null;
        if ($file && !empty($file['tmp_name'])) {
            $filePath = Security::moveUpload($file, 'driver-docs', $type);
        }
        db()->execute(
            "INSERT INTO driver_documents (driver_id, document_type, document_number, file_path, expiry_date, status) VALUES (?,?,?,?,?,'pending')",
            [$driverId, $type, $number, $filePath, $expiry ?: null]
        );
    }

    // ── Forgot Password ───────────────────────────────────────────────────────
    public static function forgotPassword(string $email): bool {
        $token = Auth::generateResetToken($email);
        if (!$token) return false;
        $user = db()->fetchOne("SELECT full_name FROM user_profiles up JOIN users u ON u.id=up.user_id WHERE u.email=?", [$email]);
        Mailer::passwordReset($email, $user['full_name'] ?? 'User', $token);
        return true;
    }

    // ── Reset Password ────────────────────────────────────────────────────────
    public static function resetPassword(string $token, string $password, string $confirm): array {
        $errors   = Security::validatePassword($password);
        if ($password !== $confirm) $errors[] = 'Passwords do not match.';
        if ($errors) return ['success' => false, 'errors' => $errors];
        if (!Auth::resetPassword($token, $password)) return ['success' => false, 'errors' => ['Invalid or expired reset link.']];
        return ['success' => true];
    }
}
