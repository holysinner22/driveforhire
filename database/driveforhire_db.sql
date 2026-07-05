-- ============================================================
-- DriveForHire Executive Transport Management System
-- Database Schema + Sample Data
-- MySQL 8.0+ | UTF8MB4
-- ============================================================

CREATE DATABASE IF NOT EXISTS driveforhire_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE driveforhire_db;

SET FOREIGN_KEY_CHECKS = 0;

-- ── Users ─────────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(60)  NOT NULL UNIQUE,
    email         VARCHAR(120) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('admin','driver','customer') NOT NULL DEFAULT 'customer',
    status        ENUM('active','inactive','suspended','deleted') NOT NULL DEFAULT 'active',
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_role(role),
    INDEX idx_status(status)
) ENGINE=InnoDB;

-- ── User Profiles ─────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS user_profiles (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id      INT UNSIGNED NOT NULL UNIQUE,
    full_name    VARCHAR(120),
    phone        VARCHAR(30),
    organization VARCHAR(150),
    address      TEXT,
    profile_pic  VARCHAR(255),
    notify_email TINYINT(1) NOT NULL DEFAULT 1,
    notify_sms   TINYINT(1) NOT NULL DEFAULT 0,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user(user_id)
) ENGINE=InnoDB;

-- ── Password Resets ───────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS password_resets (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,
    token      VARCHAR(64)  NOT NULL,
    expires_at DATETIME     NOT NULL,
    used       TINYINT(1)   NOT NULL DEFAULT 0,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_token(token)
) ENGINE=InnoDB;

-- ── Corporate Accounts ────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS corporate_accounts (
    id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    company_name       VARCHAR(200) NOT NULL,
    registration_no    VARCHAR(60),
    address            TEXT,
    phone              VARCHAR(30),
    email              VARCHAR(120),
    credit_limit       DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    account_manager_id INT UNSIGNED,
    status             ENUM('active','suspended') NOT NULL DEFAULT 'active',
    created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (account_manager_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ── Corporate Users ────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS corporate_users (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    corporate_id INT UNSIGNED NOT NULL,
    user_id      INT UNSIGNED NOT NULL,
    position     VARCHAR(100),
    department   VARCHAR(100),
    permissions  VARCHAR(255) DEFAULT 'book',
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (corporate_id) REFERENCES corporate_accounts(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ── Drivers ───────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS drivers (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL UNIQUE,
    full_name   VARCHAR(120) NOT NULL,
    date_of_birth DATE,
    gender      ENUM('male','female') NOT NULL DEFAULT 'male',
    phone       VARCHAR(30)  NOT NULL,
    email       VARCHAR(120) NOT NULL,
    address     TEXT,
    nationality VARCHAR(60),
    status      ENUM('pending','approved','rejected','suspended') NOT NULL DEFAULT 'pending',
    rating      DECIMAL(3,2) NOT NULL DEFAULT 0.00,
    total_trips INT UNSIGNED NOT NULL DEFAULT 0,
    rejection_reason TEXT,
    approved_by INT UNSIGNED,
    approved_at DATETIME,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_status(status)
) ENGINE=InnoDB;

-- ── Driver Documents ──────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS driver_documents (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    driver_id       INT UNSIGNED NOT NULL,
    document_type   VARCHAR(60)  NOT NULL,  -- nida, licence, police_clearance, recommendation, good_conduct, passport_photo
    document_number VARCHAR(80),
    file_path       VARCHAR(255),
    expiry_date     DATE,
    verified_by     INT UNSIGNED,
    verified_at     DATETIME,
    status          ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',
    notes           TEXT,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (driver_id) REFERENCES drivers(id) ON DELETE CASCADE,
    FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_driver(driver_id),
    INDEX idx_type(document_type)
) ENGINE=InnoDB;

-- ── Driver Certifications ─────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS driver_certifications (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    driver_id           INT UNSIGNED NOT NULL,
    certification_type  VARCHAR(80)  NOT NULL, -- vip_driving, defensive_driving, first_aid, customer_service
    institute_name      VARCHAR(200),
    issue_date          DATE,
    expiry_date         DATE,
    certificate_file    VARCHAR(255),
    verified_status     ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',
    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (driver_id) REFERENCES drivers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ── Driver Experience ─────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS driver_experience (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    driver_id         INT UNSIGNED NOT NULL UNIQUE,
    years_experience  INT UNSIGNED NOT NULL DEFAULT 0,
    previous_employer VARCHAR(200),
    previous_role     VARCHAR(100),
    reference_contact VARCHAR(200),
    created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (driver_id) REFERENCES drivers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ── Driver Languages ──────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS driver_languages (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    driver_id   INT UNSIGNED NOT NULL,
    language    VARCHAR(50)  NOT NULL,
    proficiency ENUM('basic','fluent','native') NOT NULL DEFAULT 'fluent',
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (driver_id) REFERENCES drivers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ── Driver Availability ───────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS driver_availability (
    id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    driver_id            INT UNSIGNED NOT NULL UNIQUE,
    is_available         ENUM('available','busy','offline','vacation') NOT NULL DEFAULT 'offline',
    current_location     VARCHAR(200),
    last_location_update DATETIME,
    created_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (driver_id) REFERENCES drivers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ── Driver Emergency Contact ──────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS driver_emergency_contact (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    driver_id    INT UNSIGNED NOT NULL UNIQUE,
    name         VARCHAR(120) NOT NULL,
    relationship VARCHAR(60)  NOT NULL,
    phone        VARCHAR(30)  NOT NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (driver_id) REFERENCES drivers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ── Vehicle Categories ────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS vehicle_categories (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name           VARCHAR(80)   NOT NULL,
    description    TEXT,
    base_price     DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    price_per_km   DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    price_per_hour DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ── Vehicles ──────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS vehicles (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    make              VARCHAR(80)   NOT NULL,
    model             VARCHAR(80)   NOT NULL,
    year              YEAR          NOT NULL,
    registration_no   VARCHAR(40)   NOT NULL UNIQUE,
    color             VARCHAR(40),
    category_id       INT UNSIGNED,
    passenger_capacity INT UNSIGNED NOT NULL DEFAULT 4,
    fuel_type         ENUM('petrol','diesel','electric','hybrid') NOT NULL DEFAULT 'petrol',
    status            ENUM('available','in_use','maintenance','inactive') NOT NULL DEFAULT 'available',
    hourly_rate       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    daily_rate        DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    primary_image     VARCHAR(255),
    created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES vehicle_categories(id) ON DELETE SET NULL,
    INDEX idx_status(status),
    INDEX idx_category(category_id)
) ENGINE=InnoDB;

-- ── Vehicle Documents ─────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS vehicle_documents (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vehicle_id      INT UNSIGNED NOT NULL,
    document_type   VARCHAR(60)  NOT NULL,  -- insurance, inspection, registration
    file_path       VARCHAR(255),
    expiry_date     DATE,
    verified_status ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ── Vehicle Images ────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS vehicle_images (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vehicle_id INT UNSIGNED NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    is_primary TINYINT(1)   NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ── Vehicle Assignments ───────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS vehicle_assignments (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vehicle_id    INT UNSIGNED NOT NULL,
    driver_id     INT UNSIGNED,
    assigned_date DATE         NOT NULL,
    end_date      DATE,
    is_active     TINYINT(1)   NOT NULL DEFAULT 1,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE,
    FOREIGN KEY (driver_id) REFERENCES drivers(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ── Bookings ──────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS bookings (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_ref         VARCHAR(30)  NOT NULL UNIQUE,
    customer_id         INT UNSIGNED NOT NULL,
    corporate_id        INT UNSIGNED,
    booking_type        ENUM('driver_only','vehicle_only','driver_vehicle') NOT NULL,
    full_name           VARCHAR(120) NOT NULL,
    phone               VARCHAR(30)  NOT NULL,
    email               VARCHAR(120) NOT NULL,
    organization        VARCHAR(200),
    pickup_location     VARCHAR(255) NOT NULL,
    destination         VARCHAR(255) NOT NULL,
    travel_date         DATE         NOT NULL,
    travel_time         TIME         NOT NULL,
    end_time            TIME,
    duration_hours      INT UNSIGNED NOT NULL DEFAULT 1,
    duration_type       ENUM('hours','days') NOT NULL DEFAULT 'hours',
    passenger_count     INT UNSIGNED NOT NULL DEFAULT 1,
    special_instructions TEXT,
    status              ENUM('pending','awaiting_payment','payment_verification','confirmed','assigned','in_progress','completed','cancelled') NOT NULL DEFAULT 'pending',
    total_amount        DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    cancellation_reason TEXT,
    cancelled_at        DATETIME,
    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (corporate_id) REFERENCES corporate_accounts(id) ON DELETE SET NULL,
    INDEX idx_customer(customer_id),
    INDEX idx_status(status),
    INDEX idx_date(travel_date),
    INDEX idx_ref(booking_ref)
) ENGINE=InnoDB;

-- ── Booking Services ──────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS booking_services (
    id                    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id            INT UNSIGNED NOT NULL UNIQUE,
    driver_id             INT UNSIGNED,
    vehicle_id            INT UNSIGNED,
    driver_gender_preference ENUM('male','female','no_preference') DEFAULT 'no_preference',
    vip_required          TINYINT(1) NOT NULL DEFAULT 0,
    security_escort       TINYINT(1) NOT NULL DEFAULT 0,
    accepted_by_driver    TINYINT(1) NOT NULL DEFAULT 0,
    assigned_at           DATETIME,
    started_at            DATETIME,
    completed_at          DATETIME,
    created_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    FOREIGN KEY (driver_id)  REFERENCES drivers(id)  ON DELETE SET NULL,
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id)  ON DELETE SET NULL
) ENGINE=InnoDB;

-- ── Booking Driver Only Details ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS booking_driver_only_details (
    id                     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id             INT UNSIGNED NOT NULL UNIQUE,
    vehicle_type_owned     VARCHAR(60),
    driver_gender_selected VARCHAR(30),
    vip_service            TINYINT(1) NOT NULL DEFAULT 0,
    preferred_language     VARCHAR(30),
    created_at             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ── Booking Vehicle Only Details ───────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS booking_vehicle_only_details (
    id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id           INT UNSIGNED NOT NULL UNIQUE,
    vehicle_category     VARCHAR(60),
    dropoff_location     VARCHAR(255),
    special_requirements TEXT,
    created_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ── Booking Driver+Vehicle Details ────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS booking_driver_vehicle_details (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id       INT UNSIGNED NOT NULL UNIQUE,
    vehicle_category VARCHAR(60),
    security_escort  TINYINT(1) NOT NULL DEFAULT 0,
    special_occasion VARCHAR(80),
    additional_notes TEXT,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ── Payments ──────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS payments (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id        INT UNSIGNED NOT NULL,
    payment_method    ENUM('bank_transfer','cheque') NOT NULL,
    amount            DECIMAL(15,2) NOT NULL,
    payment_status    ENUM('pending','uploaded','verified','rejected') NOT NULL DEFAULT 'pending',
    bank_name         VARCHAR(80),
    account_name      VARCHAR(120),
    account_number    VARCHAR(60),
    reference_no      VARCHAR(80),
    cheque_number     VARCHAR(60),
    payment_date      DATE,
    verification_notes TEXT,
    rejection_reason  TEXT,
    verified_by       INT UNSIGNED,
    verified_at       DATETIME,
    created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_booking(booking_id),
    INDEX idx_status(payment_status)
) ENGINE=InnoDB;

-- ── Payment Proofs ────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS payment_proofs (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    payment_id    INT UNSIGNED NOT NULL,
    proof_file_path VARCHAR(255) NOT NULL,
    uploaded_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ── Invoices ──────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS invoices (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    invoice_no   VARCHAR(30)   NOT NULL UNIQUE,
    booking_id   INT UNSIGNED  NOT NULL,
    payment_id   INT UNSIGNED,
    issue_date   DATE          NOT NULL,
    due_date     DATE          NOT NULL,
    subtotal     DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    tax          DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    total_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    pdf_path     VARCHAR(255),
    status       ENUM('draft','sent','paid','overdue','cancelled') NOT NULL DEFAULT 'draft',
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE SET NULL,
    INDEX idx_booking(booking_id),
    INDEX idx_invoice_no(invoice_no)
) ENGINE=InnoDB;

-- ── Ratings ───────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS ratings (
    id                          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id                  INT UNSIGNED NOT NULL UNIQUE,
    reviewer_id                 INT UNSIGNED NOT NULL,
    driver_id                   INT UNSIGNED,
    vehicle_id                  INT UNSIGNED,
    driver_rating               TINYINT UNSIGNED,
    vehicle_rating_cleanliness  TINYINT UNSIGNED,
    vehicle_rating_comfort      TINYINT UNSIGNED,
    vehicle_rating_condition    TINYINT UNSIGNED,
    comment                     TEXT,
    created_at                  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at                  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id)   REFERENCES bookings(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewer_id)  REFERENCES users(id)    ON DELETE CASCADE,
    FOREIGN KEY (driver_id)    REFERENCES drivers(id)  ON DELETE SET NULL,
    FOREIGN KEY (vehicle_id)   REFERENCES vehicles(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ── Notifications ─────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS notifications (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,
    title      VARCHAR(200) NOT NULL,
    message    TEXT         NOT NULL,
    type       ENUM('info','success','warning','danger') NOT NULL DEFAULT 'info',
    is_read    TINYINT(1)   NOT NULL DEFAULT 0,
    related_id INT UNSIGNED,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user(user_id),
    INDEX idx_read(is_read)
) ENGINE=InnoDB;

-- ── Activity Logs ─────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS activity_logs (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED,
    action      VARCHAR(80)  NOT NULL,
    description TEXT,
    ip_address  VARCHAR(45),
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user(user_id),
    INDEX idx_action(action),
    INDEX idx_created(created_at)
) ENGINE=InnoDB;

-- ── Settings ──────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS settings (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    setting_key   VARCHAR(80)  NOT NULL UNIQUE,
    setting_value TEXT,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- SAMPLE DATA
-- ============================================================

-- ── Vehicle Categories ────────────────────────────────────────────────────────
INSERT INTO vehicle_categories (name, description, base_price, price_per_km, price_per_hour) VALUES
('Sedan',         'Standard sedan for up to 4 passengers',              15000, 1200, 20000),
('Executive Sedan','Premium executive sedan for corporate travel',       25000, 1800, 35000),
('SUV',           'Sports utility vehicle for up to 7 passengers',      20000, 1500, 28000),
('Luxury SUV',    'Premium SUV with full amenities',                    40000, 2500, 55000),
('Van',           'Standard van for group travel, up to 10 passengers', 25000, 1500, 30000),
('Executive Van', 'Premium van with executive fittings',               45000, 2800, 60000),
('Minibus',       'Minibus for groups up to 25 passengers',             35000, 2000, 45000),
('Coach Bus',     'Full coach bus for large groups',                    60000, 3000, 80000);

-- ── Settings ──────────────────────────────────────────────────────────────────
INSERT INTO settings (setting_key, setting_value) VALUES
('site_name',        'DriveForHire'),
('site_email',       'info@driveforhire.co.tz'),
('site_phone',       '+255 700 000 000'),
('site_address',     'Plot 42, Masaki, Dar es Salaam, Tanzania'),
('base_fare',        '5000'),
('price_per_km',     '1000'),
('price_per_hour',   '15000'),
('tax_rate',         '18'),
('vip_surcharge',    '25'),
('booking_limit',    '30'),
('currency',         'TZS'),
('maintenance_mode', '0');

-- ── Admin Users ───────────────────────────────────────────────────────────────
-- Passwords: Admin@123 (bcrypt)
INSERT INTO users (username, email, password_hash, role, status) VALUES
('admin',       'admin@driveforhire.co.tz',        '$2y$12$IMLFCL3LaFvl0XfZ3gqBm.y65ce01RNacsj9Oj/d9YjLK0sg5jvES', 'admin',    'active'),
('superadmin',  'superadmin@driveforhire.co.tz',   '$2y$12$IMLFCL3LaFvl0XfZ3gqBm.y65ce01RNacsj9Oj/d9YjLK0sg5jvES', 'admin',    'active'),
('manager',     'manager@driveforhire.co.tz',      '$2y$12$IMLFCL3LaFvl0XfZ3gqBm.y65ce01RNacsj9Oj/d9YjLK0sg5jvES', 'admin',    'active');

INSERT INTO user_profiles (user_id, full_name, phone, organization) VALUES
(1, 'System Administrator', '+255 700 000 001', 'DriveForHire Ltd'),
(2, 'Super Administrator',  '+255 700 000 002', 'DriveForHire Ltd'),
(3, 'Operations Manager',   '+255 700 000 003', 'DriveForHire Ltd');

-- ── Customer Users ────────────────────────────────────────────────────────────
-- Password: Customer@123
INSERT INTO users (username, email, password_hash, role, status) VALUES
('john_doe',      'john.doe@gmail.com',        '$2y$12$Umu37JaaYd54AHSuL.GxDe0M1K3CBX72HuS1LhvEtilPSW35oaeoW', 'customer', 'active'),
('amina_omar',    'amina.omar@yahoo.com',       '$2y$12$Umu37JaaYd54AHSuL.GxDe0M1K3CBX72HuS1LhvEtilPSW35oaeoW', 'customer', 'active'),
('david_mwangi',  'david.mwangi@company.co.tz', '$2y$12$Umu37JaaYd54AHSuL.GxDe0M1K3CBX72HuS1LhvEtilPSW35oaeoW', 'customer', 'active'),
('grace_kimaro',  'grace.kimaro@ngo.org',       '$2y$12$Umu37JaaYd54AHSuL.GxDe0M1K3CBX72HuS1LhvEtilPSW35oaeoW', 'customer', 'active'),
('hassan_said',   'hassan.said@gov.go.tz',      '$2y$12$Umu37JaaYd54AHSuL.GxDe0M1K3CBX72HuS1LhvEtilPSW35oaeoW', 'customer', 'active'),
('mary_lema',     'mary.lema@corp.co.tz',       '$2y$12$Umu37JaaYd54AHSuL.GxDe0M1K3CBX72HuS1LhvEtilPSW35oaeoW', 'customer', 'active'),
('peter_mgaya',   'peter.mgaya@outlook.com',    '$2y$12$Umu37JaaYd54AHSuL.GxDe0M1K3CBX72HuS1LhvEtilPSW35oaeoW', 'customer', 'active'),
('fatuma_juma',   'fatuma.juma@gmail.com',      '$2y$12$Umu37JaaYd54AHSuL.GxDe0M1K3CBX72HuS1LhvEtilPSW35oaeoW', 'customer', 'active'),
('james_moshi',   'james.moshi@bank.co.tz',     '$2y$12$Umu37JaaYd54AHSuL.GxDe0M1K3CBX72HuS1LhvEtilPSW35oaeoW', 'customer', 'active'),
('catherine_ng',  'catherine.ng@hospital.tz',  '$2y$12$Umu37JaaYd54AHSuL.GxDe0M1K3CBX72HuS1LhvEtilPSW35oaeoW', 'customer', 'active');

INSERT INTO user_profiles (user_id, full_name, phone, organization, address) VALUES
(4,  'John Doe',          '+255 712 345 678', NULL,                   'Kinondoni, Dar es Salaam'),
(5,  'Amina Omar',        '+255 754 321 987', NULL,                   'Ilala, Dar es Salaam'),
(6,  'David Mwangi',      '+255 765 432 100', 'TZ Corporate Ltd',     'Masaki, Dar es Salaam'),
(7,  'Grace Kimaro',      '+255 786 543 210', 'Karibu NGO',           'Mikocheni, Dar es Salaam'),
(8,  'Hassan Said',       '+255 713 654 321', 'Ministry of Finance',  'Kivukoni, Dar es Salaam'),
(9,  'Mary Lema',         '+255 758 765 432', 'TZ Holdings Corp',     'Msasani, Dar es Salaam'),
(10, 'Peter Mgaya',       '+255 697 876 543', NULL,                   'Kijitonyama, Dar es Salaam'),
(11, 'Fatuma Juma',       '+255 782 987 654', NULL,                   'Temeke, Dar es Salaam'),
(12, 'James Moshi',       '+255 741 098 765', 'NMB Bank Tanzania',    'CBD, Dar es Salaam'),
(13, 'Catherine Ngemera', '+255 763 109 876', 'Muhimbili Hospital',   'Upanga, Dar es Salaam');

-- ── Corporate Accounts ────────────────────────────────────────────────────────
INSERT INTO corporate_accounts (company_name, registration_no, address, phone, email, credit_limit, account_manager_id) VALUES
('TZ Corporate Ltd',    'TZC-2020-001', 'Plot 15, Masaki, Dar es Salaam',   '+255 22 260 0001', 'transport@tzcorp.co.tz', 5000000.00, 1),
('Ministry of Finance', 'GOV-FIN-001',  'Treasury Square, Kivukoni, DSM',    '+255 22 213 0001', 'transport@finance.go.tz',10000000.00, 2),
('Karibu NGO',          'NGO-2019-054', 'Mikocheni B, Dar es Salaam',        '+255 22 277 0001', 'admin@karibungo.org',    2000000.00, 1);

INSERT INTO corporate_users (corporate_id, user_id, position, department) VALUES
(1, 6,  'Transport Coordinator', 'Operations'),
(2, 8,  'Senior Accountant',     'Finance'),
(3, 7,  'Programme Officer',     'Programmes');

-- ── Driver Users ──────────────────────────────────────────────────────────────
-- Password: Driver@123
INSERT INTO users (username, email, password_hash, role, status) VALUES
('driver_mwamba',   'mwamba.peter@driver.co.tz',    '$2y$12$A7tr0vtQBTWmT/IVSGLE.OBp9HT27eEQSLpSU008u8/bKqDSB06iu', 'driver', 'active'),
('driver_salima',   'salima.hassan@driver.co.tz',   '$2y$12$A7tr0vtQBTWmT/IVSGLE.OBp9HT27eEQSLpSU008u8/bKqDSB06iu', 'driver', 'active'),
('driver_charles',  'charles.mlay@driver.co.tz',    '$2y$12$A7tr0vtQBTWmT/IVSGLE.OBp9HT27eEQSLpSU008u8/bKqDSB06iu', 'driver', 'active'),
('driver_pending1', 'john.mwita@driver.co.tz',      '$2y$12$A7tr0vtQBTWmT/IVSGLE.OBp9HT27eEQSLpSU008u8/bKqDSB06iu', 'driver', 'active'),
('driver_pending2', 'anna.kessy@driver.co.tz',      '$2y$12$A7tr0vtQBTWmT/IVSGLE.OBp9HT27eEQSLpSU008u8/bKqDSB06iu', 'driver', 'active');

INSERT INTO user_profiles (user_id, full_name, phone) VALUES
(14, 'Mwamba Peter',     '+255 742 111 222'),
(15, 'Salima Hassan',    '+255 754 222 333'),
(16, 'Charles Mlay',     '+255 765 333 444'),
(17, 'John Mwita',       '+255 776 444 555'),
(18, 'Anna Kessy',       '+255 787 555 666');

INSERT INTO drivers (user_id, full_name, date_of_birth, gender, phone, email, address, nationality, status, rating, total_trips) VALUES
(14, 'Mwamba Peter',  '1988-03-15', 'male',   '+255 742 111 222', 'mwamba.peter@driver.co.tz',  'Kinondoni, DSM', 'Tanzanian', 'approved', 4.80, 127),
(15, 'Salima Hassan', '1992-07-22', 'female', '+255 754 222 333', 'salima.hassan@driver.co.tz', 'Ilala, DSM',     'Tanzanian', 'approved', 4.65, 89),
(16, 'Charles Mlay',  '1985-11-08', 'male',   '+255 765 333 444', 'charles.mlay@driver.co.tz',  'Temeke, DSM',    'Tanzanian', 'approved', 4.90, 203),
(17, 'John Mwita',    '1995-05-30', 'male',   '+255 776 444 555', 'john.mwita@driver.co.tz',    'Kijitonyama, DSM','Tanzanian','pending',  0.00, 0),
(18, 'Anna Kessy',    '1993-09-14', 'female', '+255 787 555 666', 'anna.kessy@driver.co.tz',    'Msasani, DSM',   'Tanzanian', 'pending',  0.00, 0);

INSERT INTO driver_availability (driver_id, is_available, current_location) VALUES
(1, 'available', 'Masaki, Dar es Salaam'),
(2, 'available', 'Ilala, Dar es Salaam'),
(3, 'busy',      'In Transit - CBD'),
(4, 'offline',   NULL),
(5, 'offline',   NULL);

INSERT INTO driver_experience (driver_id, years_experience, previous_employer, previous_role) VALUES
(1, 8, 'Safari Tours Tanzania', 'Senior Driver'),
(2, 5, 'Precision Air',         'VIP Chauffeur'),
(3,12, 'State House Protocol',  'Executive Driver'),
(4, 2, NULL,                    NULL),
(5, 3, 'Uber Tanzania',         'Driver Partner');

INSERT INTO driver_emergency_contact (driver_id, name, relationship, phone) VALUES
(1, 'Zena Mwamba',   'Spouse',  '+255 742 999 000'),
(2, 'Omar Hassan',   'Brother', '+255 754 888 111'),
(3, 'Judith Mlay',   'Spouse',  '+255 765 777 222'),
(4, 'Rose Mwita',    'Mother',  '+255 776 666 333'),
(5, 'Fred Kessy',    'Father',  '+255 787 555 444');

INSERT INTO driver_languages (driver_id, language, proficiency) VALUES
(1,'English','fluent'),(1,'Kiswahili','native'),
(2,'English','fluent'),(2,'Kiswahili','native'),(2,'Arabic','basic'),
(3,'English','native'),(3,'Kiswahili','native'),(3,'French','basic'),
(4,'English','basic'), (4,'Kiswahili','native'),
(5,'English','fluent'),(5,'Kiswahili','native');

INSERT INTO driver_certifications (driver_id, certification_type, institute_name, issue_date, expiry_date, verified_status) VALUES
(1,'vip_driving',       'VETA Tanzania',         '2019-06-15','2024-06-15','verified'),
(1,'defensive_driving', 'NIT Dar es Salaam',      '2020-01-10','2025-01-10','verified'),
(2,'first_aid',         'Red Cross Tanzania',     '2021-03-20','2026-03-20','verified'),
(3,'vip_driving',       'State House Training',   '2015-08-01','2025-08-01','verified'),
(3,'customer_service',  'TRA Training Institute', '2018-05-15','2028-05-15','verified'),
(3,'defensive_driving', 'NIT Dar es Salaam',      '2017-09-10','2027-09-10','verified');

-- ── Vehicles ──────────────────────────────────────────────────────────────────
INSERT INTO vehicles (make, model, year, registration_no, color, category_id, passenger_capacity, fuel_type, status, hourly_rate, daily_rate) VALUES
('Toyota',   'Prado VX',       2022, 'T 123 ABC', 'Pearl White',   3, 7,  'petrol',  'available', 55000, 380000),
('Mercedes', 'E-Class',        2021, 'T 456 DEF', 'Obsidian Black',2, 4,  'petrol',  'available', 70000, 500000),
('Toyota',   'Hiace Executive',2023, 'T 789 GHI', 'Silver',        6, 11, 'diesel',  'available', 80000, 560000),
('Land Rover','Range Rover',   2022, 'T 321 JKL', 'Santorini Black',4, 5, 'petrol',  'available', 95000, 680000),
('Toyota',   'Camry',          2021, 'T 654 MNO', 'White',         1, 4,  'hybrid',  'available', 35000, 250000),
('Toyota',   'Coaster',        2020, 'T 987 PQR', 'White/Blue',    7,26,  'diesel',  'available', 70000, 490000),
('Mitsubishi','Pajero',        2020, 'T 147 STU', 'Dark Grey',     3, 7,  'diesel',  'in_use',    48000, 340000),
('BMW',      '5 Series',       2023, 'T 258 VWX', 'Alpine White',  2, 4,  'petrol',  'available', 80000, 580000);

-- ── Bookings Sample Data ──────────────────────────────────────────────────────
INSERT INTO bookings (booking_ref, customer_id, booking_type, full_name, phone, email, organization, pickup_location, destination, travel_date, travel_time, duration_hours, passenger_count, status, total_amount) VALUES
('BK/2025/00001', 4,  'driver_only',    'John Doe',          '+255 712 345 678', 'john.doe@gmail.com',        NULL,                  'Julius Nyerere Airport, DSM',   'Serena Hotel, CBD',           '2025-01-15', '08:00', 3, 2, 'completed',         82080.00),
('BK/2025/00002', 5,  'vehicle_only',   'Amina Omar',        '+255 754 321 987', 'amina.omar@yahoo.com',      NULL,                  'Msasani Peninsula, DSM',        'Kariakoo Market, DSM',        '2025-01-20', '10:00', 2, 1, 'completed',         61240.00),
('BK/2025/00003', 6,  'driver_vehicle', 'David Mwangi',      '+255 765 432 100', 'david.mwangi@company.co.tz','TZ Corporate Ltd',    'TZ Corporate HQ, Masaki',       'State House, Kivukoni',       '2025-02-05', '09:00', 4, 3, 'completed',        177120.00),
('BK/2025/00004', 8,  'driver_vehicle', 'Hassan Said',       '+255 713 654 321', 'hassan.said@gov.go.tz',     'Ministry of Finance', 'Treasury Building, Kivukoni',   'JNIA Terminal 2',             '2025-02-18', '06:00', 2, 1, 'completed',         82080.00),
('BK/2025/00005', 7,  'driver_only',    'Grace Kimaro',      '+255 786 543 210', 'grace.kimaro@ngo.org',      'Karibu NGO',          'Karibu NGO Office, Mikocheni',  'UN Complex, Msasani',         '2025-03-01', '14:00', 3, 2, 'completed',         82080.00),
('BK/2025/00006', 9,  'vehicle_only',   'Mary Lema',         '+255 758 765 432', 'mary.lema@corp.co.tz',      'TZ Holdings Corp',    'TZ Holdings Tower, Masaki',     'Diamond Jubilee Hall, CBD',   '2025-03-12', '11:00', 5,12, 'confirmed',        195440.00),
('BK/2025/00007', 10, 'driver_vehicle', 'Peter Mgaya',       '+255 697 876 543', 'peter.mgaya@outlook.com',   NULL,                  'Kijitonyama, DSM',              'UDSM Main Gate, Ubungo',      '2025-03-20', '07:30', 2, 1, 'assigned',          82080.00),
('BK/2025/00008', 12, 'driver_only',    'James Moshi',       '+255 741 098 765', 'james.moshi@bank.co.tz',    'NMB Bank Tanzania',   'NMB Head Office, Azikiwe St',   'Dar es Salaam Port',          '2025-04-02', '08:30', 3, 2, 'confirmed',         82080.00),
('BK/2025/00009', 4,  'vehicle_only',   'John Doe',          '+255 712 345 678', 'john.doe@gmail.com',        NULL,                  'Tegeta, DSM',                   'Mwenge Market, DSM',          '2025-04-10', '16:00', 2, 4, 'awaiting_payment',  61240.00),
('BK/2025/00010', 13, 'driver_vehicle', 'Catherine Ngemera', '+255 763 109 876', 'catherine.ng@hospital.tz',  'Muhimbili Hospital',  'Muhimbili National Hospital',   'Aga Khan Hospital, Upanga',   '2025-04-15', '09:00', 2, 2, 'pending',           82080.00),
('BK/2025/00011', 5,  'driver_vehicle', 'Amina Omar',        '+255 754 321 987', 'amina.omar@yahoo.com',      NULL,                  'Kinondoni, DSM',                'Slipway Shopping Centre, DSM','2025-04-20', '10:00', 3, 1, 'payment_verification',82080.00),
('BK/2025/00012', 6,  'driver_only',    'David Mwangi',      '+255 765 432 100', 'david.mwangi@company.co.tz','TZ Corporate Ltd',    'Masaki, DSM',                   'TanzaniaInvest Forum, Ubungo','2025-04-25', '07:00', 6, 5, 'confirmed',        224480.00),
('BK/2025/00013', 11, 'driver_vehicle', 'Fatuma Juma',       '+255 782 987 654', 'fatuma.juma@gmail.com',     NULL,                  'Temeke, DSM',                   'Kariakoo Market, DSM',        '2025-04-30', '08:00', 2, 2, 'in_progress',       82080.00),
('BK/2025/00014', 9,  'vehicle_only',   'Mary Lema',         '+255 758 765 432', 'mary.lema@corp.co.tz',      'TZ Holdings Corp',    'Masaki Peninsula, DSM',         'Julius Nyerere Airport T3',   '2025-05-05', '11:00', 4, 8, 'pending',          143920.00),
('BK/2025/00015', 10, 'driver_only',    'Peter Mgaya',       '+255 697 876 543', 'peter.mgaya@outlook.com',   NULL,                  'Kijitonyama, DSM',              'Muhimbili Hospital, Upanga',  '2025-05-10', '09:30', 2, 1, 'pending',           61240.00);

-- ── Booking Services ──────────────────────────────────────────────────────────
INSERT INTO booking_services (booking_id, driver_id, vehicle_id, vip_required, accepted_by_driver, assigned_at, started_at, completed_at) VALUES
(1,  1, 5, 0, 1, '2025-01-14 15:00:00', '2025-01-15 08:05:00', '2025-01-15 11:10:00'),
(2,  2, 1, 0, 1, '2025-01-19 10:00:00', '2025-01-20 10:10:00', '2025-01-20 12:15:00'),
(3,  3, 4, 1, 1, '2025-02-04 12:00:00', '2025-02-05 09:05:00', '2025-02-05 13:20:00'),
(4,  1, 2, 1, 1, '2025-02-17 18:00:00', '2025-02-18 06:10:00', '2025-02-18 08:15:00'),
(5,  2, NULL,0,1, '2025-02-28 10:00:00', '2025-03-01 14:05:00', '2025-03-01 17:10:00'),
(6,  NULL,3,0, 0, NULL, NULL, NULL),
(7,  1, 5, 0, 1, '2025-03-19 12:00:00', NULL, NULL),
(8,  2, NULL,0,1,'2025-04-01 10:00:00', NULL, NULL),
(13, 3, 8, 0, 1, '2025-04-29 16:00:00', '2025-04-30 08:05:00', NULL);

-- ── Payments ──────────────────────────────────────────────────────────────────
INSERT INTO payments (booking_id, payment_method, amount, payment_status, bank_name, account_name, account_number, reference_no, payment_date, verified_by, verified_at) VALUES
(1, 'bank_transfer',  82080.00, 'verified', 'CRDB',    'John Doe',     '01234567890', 'REF202501001', '2025-01-14', 1, '2025-01-14 16:00:00'),
(2, 'cheque',         61240.00, 'verified', 'NMB',     'Amina Omar',   NULL,          NULL,           '2025-01-19', 1, '2025-01-19 11:00:00'),
(3, 'bank_transfer', 177120.00, 'verified', 'ABSAT',   'TZ Corporate', '09876543210', 'REF202502003', '2025-02-04', 2, '2025-02-04 14:00:00'),
(4, 'bank_transfer',  82080.00, 'verified', 'NBC',     'Hassan Said',  '11122233344', 'REF202502004', '2025-02-17', 1, '2025-02-17 20:00:00'),
(5, 'cheque',         82080.00, 'verified', 'NMB',     'Karibu NGO',   NULL,          NULL,           '2025-02-28', 2, '2025-02-28 12:00:00'),
(6, 'bank_transfer', 195440.00, 'verified', 'Stanbic', 'TZ Holdings',  '55566677788', 'REF202503006', '2025-03-11', 1, '2025-03-11 15:00:00'),
(7, 'bank_transfer',  82080.00, 'verified', 'CRDB',    'Peter Mgaya',  '44455566677', 'REF202503007', '2025-03-19', 1, '2025-03-19 09:00:00'),
(8, 'bank_transfer',  82080.00, 'verified', 'NMB',     'NMB Bank TZ',  '33344455566', 'REF202504008', '2025-04-01', 2, '2025-04-01 12:00:00'),
(9, 'bank_transfer',  61240.00, 'pending',  'CRDB',    'John Doe',     '01234567890', 'REF202504009', '2025-04-09', NULL, NULL),
(11,'cheque',         82080.00, 'uploaded', 'NBC',     'Amina Omar',   NULL,          NULL,           '2025-04-19', NULL, NULL),
(13,'bank_transfer',  82080.00, 'verified', 'Equity',  'Fatuma Juma',  '77788899900', 'REF202504013', '2025-04-29', 1, '2025-04-29 18:00:00');

-- ── Invoices ──────────────────────────────────────────────────────────────────
INSERT INTO invoices (invoice_no, booking_id, payment_id, issue_date, due_date, subtotal, tax, total_amount, status) VALUES
('INV/2025/00001', 1,  1,  '2025-01-14', '2025-01-21', 69559.32,  12520.68,  82080.00, 'paid'),
('INV/2025/00002', 2,  2,  '2025-01-19', '2025-01-26', 51898.31,  9341.69,   61240.00, 'paid'),
('INV/2025/00003', 3,  3,  '2025-02-04', '2025-02-11',150101.69, 27018.31,  177120.00, 'paid'),
('INV/2025/00004', 4,  4,  '2025-02-17', '2025-02-24', 69559.32,  12520.68,  82080.00, 'paid'),
('INV/2025/00005', 5,  5,  '2025-02-28', '2025-03-07', 69559.32,  12520.68,  82080.00, 'paid'),
('INV/2025/00006', 6,  6,  '2025-03-11', '2025-03-18',165627.12, 29812.88,  195440.00, 'paid'),
('INV/2025/00007', 7,  7,  '2025-03-19', '2025-03-26', 69559.32,  12520.68,  82080.00, 'paid'),
('INV/2025/00008', 8,  8,  '2025-04-01', '2025-04-08', 69559.32,  12520.68,  82080.00, 'paid'),
('INV/2025/00009', 9,  9,  '2025-04-09', '2025-04-16', 51898.31,  9341.69,   61240.00, 'sent'),
('INV/2025/00011', 11, 11, '2025-04-19', '2025-04-26', 69559.32,  12520.68,  82080.00, 'sent'),
('INV/2025/00013', 13, 11, '2025-04-29', '2025-05-06', 69559.32,  12520.68,  82080.00, 'paid');

-- ── Ratings ───────────────────────────────────────────────────────────────────
INSERT INTO ratings (booking_id, reviewer_id, driver_id, vehicle_id, driver_rating, vehicle_rating_cleanliness, vehicle_rating_comfort, vehicle_rating_condition, comment) VALUES
(1, 4,  1, 5, 5, 5, 4, 5, 'Mwamba was very professional and punctual. Highly recommend!'),
(2, 5,  2, 1, 4, 5, 5, 4, 'Salima was great, very knowledgeable about Dar es Salaam routes.'),
(3, 6,  3, 4, 5, 5, 5, 5, 'Charles is exceptional — VIP service at its finest. The Range Rover was immaculate.'),
(4, 8,  1, 2, 5, 4, 5, 5, 'Excellent service, very reliable for government travel.'),
(5, 7,  2, NULL, 4, NULL, NULL, NULL, 'Good driver, friendly and knows the city well.');

-- ── Notifications ─────────────────────────────────────────────────────────────
INSERT INTO notifications (user_id, title, message, type, is_read, related_id) VALUES
(4,  'Booking Confirmed',   'Your booking BK/2025/00001 has been confirmed.',           'success', 1, 1),
(4,  'Trip Completed',      'Your trip BK/2025/00001 is complete. Rate your experience.','success', 1, 1),
(5,  'Payment Verified',    'Payment for BK/2025/00002 has been verified.',             'success', 1, 2),
(6,  'Driver Assigned',     'Charles Mlay has been assigned to BK/2025/00003.',         'info',    1, 3),
(8,  'Booking Confirmed',   'Your booking BK/2025/00004 has been confirmed.',           'success', 1, 4),
(4,  'Payment Pending',     'Please upload payment proof for BK/2025/00009.',           'warning', 0, 9),
(5,  'Payment Under Review','Your payment for BK/2025/00011 is being reviewed.',        'info',    0, 11),
(13, 'Booking Received',    'Your booking BK/2025/00010 has been received.',            'info',    0, 10),
(10, 'New Booking Assigned','You have been assigned to booking BK/2025/00007.',         'info',    0, 7);
