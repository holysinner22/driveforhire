# DriveForHire — Executive Transport Management System

## Full System Documentation

**Version:** 1.0.0  
**Last Updated:** July 2026  
**Technology Stack:** PHP 8.x · MySQL 8.0+ · Bootstrap 5.3 · Font Awesome 6 · Poppins (Google Fonts)  
**Runtime:** XAMPP (Apache + MySQL) — localhost  
**Timezone:** Africa/Dar_es_Salaam  
**Currency:** TZS (Tanzanian Shilling)

---

## Table of Contents

1. [System Overview](#1-system-overview)
2. [Architecture & Directory Structure](#2-architecture--directory-structure)
3. [Configuration](#3-configuration)
4. [Database Schema](#4-database-schema)
5. [Core Classes](#5-core-classes)
6. [Controllers](#6-controllers)
7. [API Endpoints](#7-api-endpoints)
8. [Helper Functions](#8-helper-functions)
9. [User Roles & Dashboards](#9-user-roles--dashboards)
10. [Booking System](#10-booking-system)
11. [Payment System](#11-payment-system)
12. [Invoice & PDF Generation](#12-invoice--pdf-generation)
13. [Escrow & Disputes](#13-escrow--disputes)
14. [Notification System](#14-notification-system)
15. [Email System](#15-email-system)
16. [Security](#16-security)
17. [Frontend Assets](#17-frontend-assets)
18. [Installation & Setup](#18-installation--setup)
19. [Sample / Seed Data](#19-sample--seed-data)
20. [Pricing Logic](#20-pricing-logic)

---

## 1. System Overview

**DriveForHire** is a web-based executive transport management platform built for the Dar es Salaam (Tanzania) market. It connects customers (individuals, corporates, government, and NGOs) with professional drivers and premium vehicles through three core service types:

| Service Type       | Code              | Description                                      |
|--------------------|-------------------|--------------------------------------------------|
| Driver Only        | `driver_only`     | Customer owns a vehicle and needs a professional driver |
| Vehicle Only       | `vehicle_only`    | Customer rents a vehicle without a specific driver |
| Driver + Vehicle   | `driver_vehicle`  | Full-service: professional driver with a company vehicle |

### Key Capabilities

- **Multi-role authentication** — Admin, Driver, Customer, Owner
- **Multi-step booking wizard** — with type-specific forms
- **Payment verification** — bank transfer & cheque with uploaded proof
- **Escrow payment flow** — funds held until trip completion
- **Dispute management** — customer & owner mediation by admin
- **Invoice generation** — PDF (FPDF) and HTML fallback
- **Driver management** — document verification, certifications, availability tracking
- **Vehicle fleet management** — categories, images, documents, assignments
- **Corporate accounts** — credit limits and department-level booking
- **Ratings & reviews** — driver and vehicle ratings per booking
- **Real-time notifications** — in-app notification system
- **Email notifications** — templated HTML emails (logged locally in development)
- **Admin dashboard** — KPI stats, revenue charts, reports, global search
- **Activity logging** — all critical actions are logged with IP addresses

---

## 2. Architecture & Directory Structure

The application follows a simple **MVC-inspired** pattern without a framework:

```
driveforhire/
├── config/                 # Configuration files
│   ├── config.php          # Main configuration (constants, session, autoload)
│   └── database.php        # PDO Singleton database class
│
├── core/                   # Core service classes
│   ├── Auth.php            # Authentication (login, logout, session, CSRF, password reset)
│   ├── Security.php        # Input sanitization, validation, file uploads, hashing
│   ├── Mailer.php          # Email sending (file-logged in development)
│   ├── Notification.php    # In-app notification management
│   └── PDF.php             # Invoice PDF/HTML generation
│
├── controllers/            # Business logic controllers
│   ├── AdminController.php     # Admin dashboard, drivers, vehicles, bookings, reports
│   ├── AuthController.php      # Registration (customer, driver, owner)
│   ├── BookingController.php   # Booking CRUD, status management, invoice generation
│   ├── CustomerController.php  # Customer dashboard, profile, ratings
│   ├── DriverController.php    # Driver profile, bookings, earnings, trip management
│   └── PaymentController.php   # Payment submission, verification, rejection
│
├── api/                    # AJAX/API endpoints
│   ├── bookings.php        # Booking actions (create, cancel, assign, status, trips)
│   ├── payments.php        # Payment actions (pay, reupload, verify, reject)
│   ├── driver.php          # Driver actions (availability, profile, ratings)
│   ├── notifications.php   # Notification actions (mark read, count, list)
│   └── search.php          # Admin global search
│
├── helpers/
│   └── functions.php       # Global utility functions
│
├── includes/               # Shared UI components
│   ├── header.php          # Public-facing HTML head + navbar
│   ├── footer.php          # Public-facing footer
│   ├── admin-header.php    # Admin panel HTML head
│   ├── admin-sidebar.php   # Admin sidebar navigation
│   ├── customer-sidebar.php# Customer sidebar navigation
│   ├── driver-sidebar.php  # Driver sidebar navigation
│   ├── owner-sidebar.php   # Owner sidebar navigation
│   └── dispute-policy.php  # Rental & dispute rules/regulations component
│
├── admin/                  # Admin panel pages
│   ├── dashboard.php       # KPI dashboard with charts
│   ├── bookings.php        # All bookings management
│   ├── drivers.php         # Driver verification & management
│   ├── vehicles.php        # Vehicle fleet management
│   ├── customers.php       # Customer management
│   ├── payments.php        # Payment verification queue
│   ├── escrow.php          # Escrow payment management
│   ├── disputes.php        # Dispute management list
│   ├── dispute-detail.php  # Individual dispute detail & resolution
│   ├── notifications.php   # Admin notification center
│   ├── reports.php         # Revenue & performance reports
│   └── corporate.php       # Corporate account management
│
├── auth/                   # Authentication pages
│   ├── login.php           # Login form
│   ├── register.php        # Customer registration
│   ├── driver-register.php # Driver registration (multi-step wizard)
│   ├── owner-register.php  # Vehicle owner registration (with optional driver profile)
│   ├── forgot-password.php # Password reset request
│   ├── reset-password.php  # Password reset form
│   └── logout.php          # Session destruction
│
├── customer/               # Customer panel pages
│   ├── dashboard.php       # Customer overview dashboard
│   ├── book.php            # Multi-step booking wizard
│   ├── bookings.php        # My bookings list
│   ├── booking-detail.php  # Individual booking detail
│   ├── payment.php         # Payment submission form
│   ├── invoice.php         # Invoice viewer
│   ├── disputes.php        # My disputes list
│   ├── dispute-detail.php  # Dispute detail & messaging
│   ├── ratings.php         # Rate completed trips
│   ├── profile.php         # Profile management
│   └── notifications.php   # Customer notification center
│
├── driver/                 # Driver panel pages
│   ├── dashboard.php       # Driver overview dashboard
│   ├── bookings.php        # Assigned bookings
│   ├── earnings.php        # Earnings breakdown with charts
│   ├── ratings.php         # My ratings & reviews
│   ├── documents.php       # Document upload & status
│   ├── profile.php         # Profile management
│   └── notifications.php   # Driver notification center
│
├── owner/                  # Vehicle owner panel pages
│   ├── dashboard.php       # Owner overview dashboard
│   ├── vehicles.php        # My vehicles list
│   ├── vehicle-add.php     # Add new vehicle form
│   ├── earnings.php        # Owner earnings breakdown
│   ├── disputes.php        # Owner disputes list
│   ├── dispute-detail.php  # Dispute detail & reply
│   ├── profile.php         # Profile management
│   └── notifications.php   # Owner notification center
│
├── assets/
│   ├── css/
│   │   ├── style.css       # Main public stylesheet (21KB)
│   │   ├── admin.css       # Admin panel stylesheet (13KB)
│   │   ├── auth.css        # Auth pages stylesheet (8KB)
│   │   └── booking.css     # Booking wizard stylesheet (9KB)
│   └── js/
│       ├── main.js         # Main JavaScript (14KB)
│       └── notifications.js# Notification polling JS (2KB)
│
├── database/
│   ├── driveforhire_db.sql          # Full database schema + seed data
│   └── ecommerce_migrations_done.sql # Escrow & dispute tables migration
│
├── uploads/                # User-uploaded files (auto-created)
│   ├── profiles/           # Profile pictures
│   ├── driver-docs/        # Driver documents (NIDA, licence, etc.)
│   ├── driver-certs/       # Driver certifications
│   ├── payment-proofs/     # Payment proof files
│   ├── vehicle-images/     # Vehicle photos
│   └── vehicle-docs/       # Vehicle documents (insurance, etc.)
│
├── logs/                   # Application logs
│   ├── error.log           # PHP error log
│   └── email.log           # Email log (development)
│
└── index.php               # Public landing page
```

### Request Flow

```
Browser Request
    ↓
index.php / auth/*.php / {role}/*.php     (View Layer)
    ↓
controllers/*Controller.php               (Business Logic)
    ↓
core/*.php                                (Services: Auth, Security, Mailer, Notification, PDF)
    ↓
config/database.php → Database (PDO)      (Data Layer)
```

API requests follow a similar path through `api/*.php` → Controllers → Core → Database.

---

## 3. Configuration

### `config/config.php`

This is the application bootstrap file. Every page includes it, and it:

1. **Defines environment constants:**
   - `APP_ENV` — `development` or `production`
   - `APP_NAME` — `DriveForHire`
   - `APP_VERSION` — `1.0.0`
   - `APP_URL` — `http://localhost/driveforhire`
   - `APP_TIMEZONE` — `Africa/Dar_es_Salaam`

2. **Database credentials:**
   - `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_CHARSET`

3. **Path constants:**
   - `ROOT_PATH`, `CONFIG_PATH`, `CORE_PATH`, `HELPERS_PATH`, `CTRL_PATH`, `UPLOAD_PATH`, `LOG_PATH`, `VENDOR_PATH`, `TEMPLATE_PATH`

4. **Upload settings:**
   - `MAX_FILE_SIZE` — 5 MB
   - `ALLOWED_IMAGE_TYPES` — JPEG, PNG
   - `ALLOWED_DOC_TYPES` — JPEG, PNG, PDF
   - `ALLOWED_EXTENSIONS` — jpg, jpeg, png, pdf

5. **Session settings:**
   - `SESSION_LIFETIME` — 3600 seconds (1 hour)
   - `SESSION_NAME` — `dfh_session`
   - `MAX_LOGIN_ATTEMPTS` — 5
   - `LOCKOUT_DURATION` — 900 seconds (15 minutes)

6. **Pricing constants (TZS):**
   - `BASE_FARE` — 5,000
   - `PRICE_PER_KM` — 1,000
   - `PRICE_PER_HOUR` — 15,000
   - `PRICE_PER_DAY` — 200,000
   - `TAX_RATE` — 0.18 (18% VAT)
   - `VIP_SURCHARGE` — 0.25 (25%)
   - `PLATFORM_FEE_RATE` — 0.10 (10% commission)

7. **Prefix constants:**
   - `INVOICE_PREFIX` — `INV`
   - `BOOKING_PREFIX` — `BK`

8. **Error handling** — Development mode shows all errors; production mode suppresses them. Errors are always logged to `logs/error.log`.

9. **Session initialization** — Secure cookie parameters with `httponly` and `SameSite=Lax`.

10. **Auto-creates upload directories** on first run.

11. **Autoloads** all core classes and helpers.

12. **Auto-runs pending database migrations** from `database/ecommerce_migrations.sql`.

### `config/database.php`

Implements a **PDO Singleton** (`Database` class) with:

| Method | Purpose |
|--------|---------|
| `getInstance()` | Returns the singleton Database instance |
| `getConnection()` | Returns the raw PDO object |
| `query($sql, $params)` | Executes a prepared statement, returns `PDOStatement` |
| `fetchOne($sql, $params)` | Fetches a single row (associative array or `null`) |
| `fetchAll($sql, $params)` | Fetches all rows |
| `fetchColumn($sql, $params)` | Fetches a single scalar value |
| `insert($sql, $params)` | Inserts a row, returns the `lastInsertId` |
| `execute($sql, $params)` | Executes UPDATE/DELETE, returns affected row count |
| `beginTransaction()` | Starts a transaction |
| `commit()` | Commits the current transaction |
| `rollback()` | Rolls back the current transaction |
| `paginate($sql, $params, $page, $perPage)` | Returns paginated results with metadata |

**Global helper:** `db()` — shorthand to get the Database singleton.

---

## 4. Database Schema

**Database:** `driveforhire_db` — MySQL 8.0+, `utf8mb4_unicode_ci`

### Tables Overview (30 tables)

#### User & Authentication

| Table | Purpose |
|-------|---------|
| `users` | Core user accounts (id, username, email, password_hash, role, status) |
| `user_profiles` | Extended profile info (full_name, phone, organization, address, profile_pic) |
| `password_resets` | Time-limited password reset tokens (SHA-256 hashed, 1-hour expiry) |

**User Roles:** `admin`, `driver`, `customer`, `owner`  
**User Statuses:** `active`, `inactive`, `suspended`, `deleted`

#### Driver Management

| Table | Purpose |
|-------|---------|
| `drivers` | Driver records (personal info, status, rating, total_trips) |
| `driver_documents` | Identity & licence documents (NIDA, licence, police clearance, passport photo, recommendation letter) |
| `driver_certifications` | Professional certifications (VIP driving, defensive driving, first aid, customer service) |
| `driver_experience` | Work history (years, previous employer, role, reference) |
| `driver_languages` | Spoken languages with proficiency (basic, fluent, native) |
| `driver_availability` | Real-time status (available, busy, offline, vacation) and location |
| `driver_emergency_contact` | Emergency contact info |

**Driver Statuses:** `pending`, `approved`, `rejected`, `suspended`

#### Vehicle Management

| Table | Purpose |
|-------|---------|
| `vehicle_categories` | Vehicle types (Sedan, Executive Sedan, SUV, Luxury SUV, Van, Executive Van, Minibus, Coach Bus) |
| `vehicles` | Individual vehicles (make, model, year, registration, capacity, fuel type, rates, images) |
| `vehicle_documents` | Vehicle documentation (insurance, inspection, registration) |
| `vehicle_images` | Vehicle photos (with primary flag) |
| `vehicle_assignments` | Driver-vehicle assignment history |

**Vehicle Statuses:** `available`, `in_use`, `maintenance`, `inactive`

#### Booking System

| Table | Purpose |
|-------|---------|
| `bookings` | Core booking records (ref, type, customer, dates, amounts, status) |
| `booking_services` | Resource assignments (driver_id, vehicle_id, timestamps, VIP flag, security escort) |
| `booking_driver_only_details` | Extra fields for "driver only" bookings |
| `booking_vehicle_only_details` | Extra fields for "vehicle only" bookings |
| `booking_driver_vehicle_details` | Extra fields for "driver + vehicle" bookings |

**Booking Statuses (lifecycle):**
```
pending → awaiting_payment → payment_verification → confirmed → assigned → in_progress → completed
                                                                                           ↘ cancelled
```

#### Financial

| Table | Purpose |
|-------|---------|
| `payments` | Payment records (method, amount, status, bank details, verification info) |
| `payment_proofs` | Uploaded proof files linked to payments |
| `invoices` | Generated invoices (invoice_no, dates, subtotal, tax, total, status) |
| `escrow_payments` | Escrow records (total_amount, platform_fee, seller_amount, status) |

**Payment Methods:** `bank_transfer`, `cheque`  
**Payment Statuses:** `pending`, `uploaded`, `verified`, `rejected`  
**Invoice Statuses:** `draft`, `sent`, `paid`, `overdue`, `cancelled`  
**Escrow Statuses:** `held`, `released`, `refunded`

#### Disputes

| Table | Purpose |
|-------|---------|
| `disputes` | Dispute cases (reason, description, status, resolution) |
| `dispute_messages` | Threaded messages with optional evidence file uploads |

**Dispute Statuses:** `open`, `seller_replied`, `investigating`, `resolved`, `closed`  
**Resolutions:** `pending`, `refund`, `replacement`, `penalty`, `dismissed`

#### Ratings & Notifications

| Table | Purpose |
|-------|---------|
| `ratings` | Per-booking reviews: driver_rating + vehicle ratings (cleanliness, comfort, condition) on a 1–5 scale |
| `notifications` | In-app notifications (user_id, title, message, type, is_read, related_id) |

#### System

| Table | Purpose |
|-------|---------|
| `activity_logs` | Audit trail (user_id, action, description, ip_address, timestamp) |
| `settings` | Key-value application settings |
| `corporate_accounts` | Corporate client accounts with credit limits |
| `corporate_users` | Links users to corporate accounts (position, department, permissions) |

---

## 5. Core Classes

### `Auth` — `core/Auth.php`

Handles all authentication and session management.

| Method | Signature | Description |
|--------|-----------|-------------|
| `login` | `(string $identifier, string $password, string $ip): array` | Authenticates via email or username; manages lockout, session regeneration, activity logging |
| `logout` | `(): void` | Destroys session, clears cookies, logs activity |
| `check` | `(): bool` | Validates active session with lifetime enforcement (refreshes on each check) |
| `requireLogin` | `(string $redirect): void` | Redirects unauthenticated users; stores intended URL |
| `requireRole` | `(string\|array $roles, string $redirect): void` | Enforces role-based access; owners with driver records can access driver pages |
| `getDashboard` | `(string $role): string` | Returns the dashboard URL for a given role |
| `user` | `(): ?array` | Fetches current user with profile from database |
| `id` | `(): int` | Returns current user ID |
| `role` | `(): string` | Returns current user role |
| `isAdmin` | `(): bool` | Admin role check |
| `isDriver` | `(): bool` | Driver role check (includes owners who are also drivers) |
| `isCustomer` | `(): bool` | Customer role check |
| `csrfToken` | `(): string` | Generates or returns the session CSRF token |
| `verifyCsrf` | `(string $token): bool` | Constant-time CSRF token comparison |
| `csrfField` | `(): string` | Returns an HTML hidden input with CSRF token |
| `generateResetToken` | `(string $email): ?string` | Creates a password reset token (1-hour expiry) |
| `validateResetToken` | `(string $token): ?array` | Validates an unexpired, unused reset token |
| `resetPassword` | `(string $token, string $password): bool` | Resets the user's password and marks token as used |

**Rate Limiting:** Login attempts are tracked per IP in the session. After `MAX_LOGIN_ATTEMPTS` (5), the IP is locked out for `LOCKOUT_DURATION` (15 minutes).

---

### `Security` — `core/Security.php`

Provides input sanitization, validation, and security utilities.

| Method | Signature | Description |
|--------|-----------|-------------|
| `escape` | `(mixed $value): string` | HTML entity escaping (XSS prevention) |
| `clean` | `(string $input): string` | Strips tags and trims whitespace |
| `sanitizeString` | `(string $input): string` | Combined `clean` + `escape` |
| `sanitizeEmail` | `(string $input): string\|false` | Email sanitization filter |
| `sanitizeInt` | `(mixed $input): int` | Integer sanitization |
| `sanitizeFloat` | `(mixed $input): float` | Float sanitization |
| `validateEmail` | `(string $email): bool` | Email format validation |
| `validatePhone` | `(string $phone): bool` | Phone number regex validation (7–20 chars, digits/spaces/hyphens) |
| `validatePassword` | `(string $password): array` | Password strength validation (≥8 chars, uppercase, number, special char) |
| `validateDate` | `(string $date, string $format): bool` | Date format validation |
| `validateAge` | `(string $dob, int $minAge): bool` | Minimum age check (default: 21 for drivers) |
| `validateUpload` | `(array $file, array $allowedTypes, int $maxSize): array` | File upload validation (size, MIME type, extension) |
| `moveUpload` | `(array $file, string $dir, string $prefix): string\|false` | Moves uploaded file with unique name; returns relative path |
| `hashPassword` | `(string $password): string` | Bcrypt hashing with cost 12 |
| `verifyPassword` | `(string $password, string $hash): bool` | Password verification |
| `generateToken` | `(int $length): string` | Cryptographically secure random token |
| `jsonResponse` | `(array $data, int $code): void` | Sends JSON response with HTTP status code |
| `flashAndRedirect` | `(string $message, string $type, string $url): void` | Sets flash message and redirects |

**Global shorthands:**
- `e($v)` — alias for `Security::escape()`
- `clean($v)` — alias for `Security::clean()`

---

### `Notification` — `core/Notification.php`

In-app notification management.

| Method | Signature | Description |
|--------|-----------|-------------|
| `send` | `(int $userId, string $title, string $message, string $type, ?int $relatedId): bool` | Creates a new notification |
| `sendBulk` | `(array $userIds, string $title, string $message, string $type): void` | Sends to multiple users |
| `getUnread` | `(int $userId, int $limit): array` | Fetches unread notifications |
| `getAll` | `(int $userId, int $page, int $perPage): array` | Fetches all notifications (paginated) |
| `getUnreadCount` | `(int $userId): int` | Count of unread notifications |
| `markRead` | `(int $notifId, int $userId): bool` | Marks a single notification as read |
| `markAllRead` | `(int $userId): void` | Marks all notifications as read |

**Booking-specific helpers** (convenience methods that call `send` with pre-formatted messages):
- `bookingConfirmed`, `paymentVerified`, `paymentRejected`, `driverAssigned`, `tripStarted`, `tripCompleted`, `bookingAssignedToDriver`

---

### `Mailer` — `core/Mailer.php`

Email system. In development mode, emails are **logged to file** (`logs/email.log`) and also attempted via PHP's `mail()` function.

| Method | Signature | Description |
|--------|-----------|-------------|
| `send` | `(string $to, string $subject, string $body, string $fromName): bool` | Sends an email (logs + mail()) |
| `registrationConfirmation` | `(string $to, string $name): void` | Welcome email for new customers |
| `driverRegistered` | `(string $to, string $name): void` | Driver application received email |
| `driverApproved` | `(string $to, string $name): void` | Driver application approved email |
| `bookingConfirmation` | `(string $to, string $name, string $bookingRef, array $details): void` | Booking confirmed with details table |
| `paymentStatus` | `(string $to, string $name, string $bookingRef, string $status, string $reason): void` | Payment verified/rejected notification |
| `passwordReset` | `(string $to, string $name, string $token): void` | Password reset link email (1-hour expiry) |

All emails use a branded HTML template with DriveForHire navy/gold branding.

> **Production Note:** Replace with PHPMailer or SMTP library for production deployments.

---

### `PDF` — `core/PDF.php`

Invoice generation with dual output support.

| Method | Signature | Description |
|--------|-----------|-------------|
| `generateInvoice` | `(array $invoice, array $booking, array $customer, array $payment): string` | Generates invoice file; returns relative path |
| `output` | `(string $filePath): void` | Streams a generated invoice file for download/display |

**Behavior:**
- If **FPDF** is present at `vendor/fpdf/fpdf.php`, generates a full PDF with navy/gold branding, bill-to section, line items table, tax breakdown, and payment terms.
- If FPDF is **not available**, falls back to a styled HTML invoice saved as `.html`.
- Invoices are saved to `uploads/invoices/`.

---

## 6. Controllers

### `AuthController` — `controllers/AuthController.php`

| Method | Description |
|--------|-------------|
| `register()` | Customer registration — validates input, checks uniqueness, creates user + profile in a transaction, sends welcome email |
| `registerDriver()` | Driver registration — multi-step validation (personal, documents, driving, experience, languages, emergency, account), creates user + driver + documents + experience + languages + emergency contact + availability |
| `registerOwner()` | Vehicle owner registration — creates owner account with optional dual driver profile (owners can also be drivers) |
| `forgotPassword(string $email)` | Generates reset token and sends password reset email |
| `resetPassword(string $token, string $password, string $confirm)` | Validates token and resets password |

**Registration Data Flow:**
```
Form POST → AuthController → validate → Transaction {
    1. Create users record
    2. Create user_profiles record
    3. (Driver) Create drivers record
    4. (Driver) Process & store document files
    5. (Driver) Create experience, languages, emergency, availability records
} → Send welcome email → Return result
```

---

### `BookingController` — `controllers/BookingController.php`

| Method | Description |
|--------|-------------|
| `create(int $customerId)` | Creates a new booking with type-specific details, services, and calculated pricing |
| `getById(int $id)` | Fetches complete booking with all related data (driver, vehicle, payment, invoice) via JOINs |
| `updateStatus(int $bookingId, string $newStatus, string $reason)` | Updates booking status with optional cancellation reason |
| `proceedToPayment(int $bookingId, int $customerId)` | Transitions booking from `pending` to `awaiting_payment` |
| `cancel(int $bookingId, int $customerId, string $reason)` | Cancels a booking (only from `pending`, `awaiting_payment`, `payment_verification`) |
| `getCustomerBookings(int $customerId, int $page, string $status)` | Paginated customer booking list with payment/invoice data |
| `generateInvoice(int $bookingId)` | Creates an invoice record (idempotent — returns existing if found) |
| `assignResources(int $bookingId, ?int $driverId, ?int $vehicleId, int $adminId)` | Admin assigns driver/vehicle with conflict checking, sends notifications |

---

### `PaymentController` — `controllers/PaymentController.php`

| Method | Description |
|--------|-------------|
| `submit(int $bookingId, int $customerId)` | Submits payment with proof file upload; creates payment + proof records, generates invoice, transitions booking to `payment_verification` |
| `reUploadProof(int $paymentId, int $customerId)` | Re-uploads proof after rejection; resets payment to `uploaded` status |
| `verify(int $paymentId, int $adminId, string $notes)` | Admin verifies payment; confirms booking, creates escrow record (10% platform fee), sends email & notification |
| `reject(int $paymentId, int $adminId, string $reason)` | Admin rejects payment; reverts booking to `awaiting_payment`, notifies customer with reason |
| `getPending(int $page, array $filters)` | Admin view of pending payment queue with filtering |

**Vehicle-Only Split Payment:** For `vehicle_only` bookings, payments are split 50/50. The booking is not fully paid until 2 verified payments are recorded.

**Escrow Flow:**
```
Payment Verified → Escrow record created (status: 'held')
    → total_amount = payment amount
    → platform_fee = 10% of amount
    → seller_amount = 90% of amount
```

---

### `AdminController` — `controllers/AdminController.php`

| Method | Description |
|--------|-------------|
| `getDashboardStats()` | Returns 12+ KPI metrics (bookings, payments, drivers, vehicles, revenue, etc.) |
| `getMonthlyRevenue()` | 12-month revenue chart data (labels + values) |
| `getPendingDrivers(int $page, string $search, string $status)` | Paginated driver list with search & status filter |
| `getDriverDocuments(int $driverId)` | Fetches all documents for a driver |
| `approveDriver(int $driverId, int $adminId, string $notes)` | Approves driver, sets availability to "available", sends email & notification |
| `rejectDriver(int $driverId, int $adminId, string $reason)` | Rejects driver with reason, sends notification |
| `getAllVehicles(int $page, string $search, string $status)` | Paginated vehicle list with category names |
| `addVehicle(array $data, ?array $imageFile)` | Adds new vehicle with optional image |
| `getAllCustomers(int $page, string $search)` | Customer list with booking count and total spent |
| `toggleCustomerStatus(int $userId, int $adminId)` | Toggles customer between active/suspended |
| `getAllBookings(int $page, array $filters)` | All bookings with comprehensive filtering and joined data |
| `getRevenueReport(string $from, string $to)` | Daily revenue breakdown for a date range |
| `getDriverPerformance()` | Driver performance metrics (rating, trips, bookings this month) |
| `globalSearch(string $query)` | Cross-entity search across bookings, drivers, and customers |

---

### `DriverController` — `controllers/DriverController.php`

| Method | Description |
|--------|-------------|
| `getDriverByUserId(int $userId)` | Fetches driver record with availability |
| `getAssignedBookings(int $driverId, int $page, string $status)` | Paginated assigned bookings with vehicle & customer info |
| `updateAvailability(int $driverId, string $status, string $location)` | Updates availability status and location |
| `acceptBooking(int $bookingId, int $driverId)` | Driver accepts an assigned booking |
| `startTrip(int $bookingId, int $driverId)` | Starts a trip — sets driver to "busy", booking to "in_progress", notifies customer |
| `completeTrip(int $bookingId, int $driverId)` | Completes trip — sets driver to "available", increments trip count, notifies customer |
| `getEarnings(int $driverId)` | Monthly earnings data (6-month window, 20% of booking amount) |
| `getRatings(int $driverId, int $page)` | Paginated driver ratings with reviewer info |
| `updateProfile(int $driverId, int $userId, array $data)` | Updates driver profile + user profile + optional profile picture |

---

### `CustomerController` — `controllers/CustomerController.php`

| Method | Description |
|--------|-------------|
| `getDashboardStats(int $userId)` | Customer KPIs (total bookings, active, completed, pending payments) |
| `getUpcomingBookings(int $userId, int $limit)` | Next upcoming bookings |
| `getRecentActivity(int $userId, int $limit)` | Recent notifications as activity feed |
| `updateProfile(int $userId, array $data)` | Profile update with optional picture upload |
| `changePassword(int $userId, string $current, string $newPw, string $confirm)` | Password change with current password verification |
| `submitRating(int $bookingId, int $userId)` | Submit or edit a rating (editable within 7 days). Updates driver average rating |

---

## 7. API Endpoints

All API endpoints are in the `api/` directory and use a `switch` statement on the `action` parameter.

### `api/bookings.php`

| Action | Method | Role | Description |
|--------|--------|------|-------------|
| `create` (default) | POST | customer | Creates a new booking, auto-proceeds to payment |
| `cancel` | POST | customer | Cancels a booking with reason |
| `assign` | POST | admin | Assigns driver/vehicle to a booking |
| `status` | POST | admin | Updates booking status |
| `driver_accept` | POST | driver | Driver accepts an assigned booking |
| `start_trip` | POST | driver | Driver starts a trip |
| `complete_trip` | POST | driver | Driver completes a trip |
| `available_drivers` | GET | admin | Lists available drivers with conflict info for a date |
| `available_vehicles` | GET | admin | Lists available vehicles with conflict info for a date |

### `api/payments.php`

| Action | Method | Role | Description |
|--------|--------|------|-------------|
| `pay` (default) | POST | customer | Submits a payment with proof file |
| `reupload` | POST | customer | Re-uploads rejected payment proof |
| `verify` | POST | admin | Verifies a payment |
| `reject` | POST | admin | Rejects a payment with reason |

### `api/driver.php`

| Action | Method | Role | Description |
|--------|--------|------|-------------|
| `update_availability` | POST | driver | Updates driver availability status & location |
| `update_profile` | POST | driver | Updates driver profile information |
| `ratings` | GET | driver | Fetches driver ratings (paginated) |

### `api/notifications.php`

| Action | Method | Role | Description |
|--------|--------|------|-------------|
| `mark_read` | GET | any | Marks a specific notification as read |
| `mark_all` | GET | any | Marks all notifications as read |
| `count` | GET | any | Returns unread notification count |
| `list` (default) | GET | any | Paginated notification list |

### `api/search.php`

| Action | Method | Role | Description |
|--------|--------|------|-------------|
| (default) | GET | admin | Global search across bookings, drivers, and customers |

**All endpoints require authentication.** CSRF verification is enforced on all POST actions.

---

## 8. Helper Functions

### `helpers/functions.php`

#### Navigation & Flash Messages

| Function | Signature | Description |
|----------|-----------|-------------|
| `redirect` | `(string $url): void` | HTTP redirect with exit |
| `flash` | `(string $message, string $type): void` | Sets a session flash message |
| `getFlash` | `(): ?array` | Retrieves and clears the flash message |
| `renderFlash` | `(): string` | Renders a Bootstrap alert from flash data |
| `flashMessage` | `(): string` | Backward-compatible alias for `renderFlash` |

#### Reference Generation

| Function | Signature | Description |
|----------|-----------|-------------|
| `generateBookingRef` | `(): string` | Generates a booking reference (e.g., `BK/2025/00042`) |
| `generateInvoiceNo` | `(): string` | Generates an invoice number (e.g., `INV/2025/00042`) |

#### Formatting

| Function | Signature | Description |
|----------|-----------|-------------|
| `formatCurrency` | `(float $amount, string $currency): string` | Formats as `TZS 1,500,000` |
| `timeAgo` | `(string $datetime): string` | Relative time (e.g., "3 hours ago") |
| `formatDate` | `(string $date, string $format): string` | Date formatting with fallback |
| `formatDateTime` | `(string $datetime, string $format): string` | DateTime formatting |
| `formatNumber` | `(int\|float $n): string` | Number with thousands separator |
| `truncate` | `(?string $str, int $len): string` | Truncates with ellipsis |

#### UI Components

| Function | Signature | Description |
|----------|-----------|-------------|
| `bookingStatusBadge` | `(string $status): string` | Bootstrap badge with icon for booking status |
| `paymentStatusBadge` | `(string $status): string` | Badge for payment status |
| `paymentMethodBadge` | `(string $method): string` | Badge for payment method (bank/cheque) |
| `driverStatusBadge` | `(string $status): string` | Badge for driver approval status |
| `availabilityBadge` | `(string $status): string` | Badge for driver availability |
| `bookingTypeLabel` | `(string $type): string` | Styled badge for booking type |
| `renderStars` | `(float $rating, int $fontSize, int $max): string` | Star rating component (full, half, empty) |
| `profilePic` | `(?string $path, string $name, int $size, string $extraStyle): string` | Profile picture or initial avatar |
| `renderPagination` | `(int $currentPage, int $totalPages, string $baseUrl): string` | Bootstrap pagination component |

#### Pricing

| Function | Signature | Description |
|----------|-----------|-------------|
| `calculateBookingAmount` | `(array $data): array` | Calculates booking amount — returns `base_fare`, `vip_fee`, `subtotal`, `tax`, `total` |

#### Request Helpers

| Function | Signature | Description |
|----------|-----------|-------------|
| `post` | `(string $key, mixed $default): mixed` | `$_POST` accessor with default |
| `get` | `(string $key, mixed $default): mixed` | `$_GET` accessor with default |
| `isPost` | `(): bool` | Checks if the request method is POST |
| `isAjax` | `(): bool` | Checks if the request is AJAX (XMLHttpRequest) |

---

## 9. User Roles & Dashboards

### Admin (`/admin/`)

Full platform management. Pages:

| Page | File | Description |
|------|------|-------------|
| Dashboard | `dashboard.php` | KPI cards, revenue charts, recent activity, booking pipeline |
| Bookings | `bookings.php` | All bookings with status/type/date filters, driver/vehicle assignment |
| Drivers | `drivers.php` | Driver verification queue, document review, approve/reject |
| Vehicles | `vehicles.php` | Fleet management, add/edit vehicles, status tracking |
| Customers | `customers.php` | Customer list with booking count, total spent, suspend/activate |
| Payments | `payments.php` | Payment verification queue, verify/reject with notes |
| Escrow | `escrow.php` | Escrow payments overview, release management |
| Disputes | `disputes.php` | Dispute management list |
| Dispute Detail | `dispute-detail.php` | Individual dispute investigation and resolution |
| Notifications | `notifications.php` | Admin notification center |
| Reports | `reports.php` | Revenue reports, driver performance |
| Corporate | `corporate.php` | Corporate account management |

### Customer (`/customer/`)

Booking and trip management. Pages:

| Page | File | Description |
|------|------|-------------|
| Dashboard | `dashboard.php` | Stats, upcoming bookings, recent activity |
| Book | `book.php` | Multi-step booking wizard (45KB — comprehensive form) |
| Bookings | `bookings.php` | My bookings list |
| Booking Detail | `booking-detail.php` | Full booking details, payment, invoice, driver info |
| Payment | `payment.php` | Payment submission form (bank transfer / cheque) |
| Invoice | `invoice.php` | Invoice viewer |
| Disputes | `disputes.php` | My disputes list and filing |
| Dispute Detail | `dispute-detail.php` | Dispute conversation thread |
| Ratings | `ratings.php` | Rate completed trips (driver + vehicle) |
| Profile | `profile.php` | Profile management, password change |
| Notifications | `notifications.php` | Customer notification center |

### Driver (`/driver/`)

Trip and earnings management. Pages:

| Page | File | Description |
|------|------|-------------|
| Dashboard | `dashboard.php` | Stats, availability toggle, assigned bookings, earnings chart |
| Bookings | `bookings.php` | Assigned bookings with accept/start/complete actions |
| Earnings | `earnings.php` | Monthly earnings breakdown with charts |
| Ratings | `ratings.php` | My ratings and reviews |
| Documents | `documents.php` | Document upload and verification status |
| Profile | `profile.php` | Profile management |
| Notifications | `notifications.php` | Driver notification center |

### Owner (`/owner/`)

Vehicle and earnings management. Pages:

| Page | File | Description |
|------|------|-------------|
| Dashboard | `dashboard.php` | Owner stats overview |
| Vehicles | `vehicles.php` | My vehicles list |
| Add Vehicle | `vehicle-add.php` | Add new vehicle form |
| Earnings | `earnings.php` | Vehicle earnings breakdown |
| Disputes | `disputes.php` | Owner disputes list |
| Dispute Detail | `dispute-detail.php` | Dispute detail and reply |
| Profile | `profile.php` | Profile management |
| Notifications | `notifications.php` | Owner notification center |

---

## 10. Booking System

### Booking Types

| Type | Description | Requires |
|------|-------------|----------|
| `driver_only` | Professional driver for customer's own vehicle | Vehicle type owned, driver gender preference, VIP option, preferred language |
| `vehicle_only` | Vehicle rental without driver | Vehicle category, dropoff location, special requirements |
| `driver_vehicle` | Complete package: driver + vehicle | Vehicle category, security escort, special occasion, additional notes |

### Booking Lifecycle

```
                    ┌─────────────────────────────────────────────────────────┐
                    │                                                         │
  Customer          │     PENDING ──→ AWAITING_PAYMENT                        │
  Creates           │         │              │                                │
  Booking           │         │     Customer uploads                          │
                    │         │     payment proof                             │
                    │         │              ↓                                │
                    │         │     PAYMENT_VERIFICATION                      │
                    │         │              │                                │
                    │         │     Admin verifies                            │
                    │         │              ↓                                │
                    │         │        CONFIRMED                              │
                    │         │              │                                │
                    │         │     Admin assigns                             │
                    │         │     driver/vehicle                            │
                    │         │              ↓                                │
                    │         │         ASSIGNED                              │
                    │         │              │                                │
                    │         │     Driver starts trip                        │
                    │         │              ↓                                │
                    │         │       IN_PROGRESS                             │
                    │         │              │                                │
                    │         │     Driver completes                          │
                    │         │              ↓                                │
                    │         │        COMPLETED                              │
                    │         │                                               │
                    │   CANCELLED ←── (from pending/awaiting/verification)    │
                    └─────────────────────────────────────────────────────────┘
```

### Booking Creation Flow

1. Customer fills multi-step booking form (`customer/book.php`)
2. Form submits to `api/bookings.php` (action: `create`)
3. `BookingController::create()` validates, calculates pricing, creates records in transaction
4. Automatically proceeds to `awaiting_payment` status
5. Invoice is auto-generated
6. Customer is notified

### Booking Reference Format

```
BK/{YEAR}/{5-digit-random}
Example: BK/2025/00042
```

---

## 11. Payment System

### Supported Methods

| Method | Fields Required |
|--------|-----------------|
| Bank Transfer | Bank name, account name, account number, reference number, payment date, proof file |
| Cheque | Cheque number, bank name, account name, payment date, proof file |

### Payment Flow

```
Customer submits payment + proof file
         ↓
  Payment record created (status: 'pending')
  Proof file stored in uploads/payment-proofs/
  Payment status → 'uploaded'
  Booking status → 'payment_verification'
  Invoice auto-generated
         ↓
  Admin reviews in Payments queue
         ↓
    ┌─── Verify ───┐     ┌─── Reject ────┐
    │               │     │                │
  'verified'        │   'rejected'         │
  Booking →         │   Booking →          │
  'confirmed'       │   'awaiting_payment' │
  Escrow created    │   Reason sent to     │
  Email sent        │   customer           │
  Invoice → 'paid'  │   Customer can       │
    │               │   re-upload proof     │
    └───────────────┘     └────────────────┘
```

### Vehicle-Only Split Payment

For `vehicle_only` bookings, the total is split into two 50% payments. The invoice is marked as `paid` only when both payments are verified.

---

## 12. Invoice & PDF Generation

### Invoice Number Format

```
INV/{YEAR}/{5-digit-random}
Example: INV/2025/00042
```

### Invoice Contents

- **Header:** DriveForHire branding (navy/gold)
- **Bill To:** Customer name, email, phone, organization
- **Invoice Details:** Invoice number, issue date, due date (7 days), status
- **Line Items:** Booking type, travel date, duration, amount
- **Totals:** Subtotal, VAT (18%), Grand Total
- **Payment Terms:** 7-day due, 5% monthly late surcharge

### Generation Methods

1. **FPDF** (if `vendor/fpdf/fpdf.php` exists) — Produces a properly formatted PDF file
2. **HTML Fallback** — Generates a styled HTML file saved as `.html`

Both are stored in `uploads/invoices/` and served via `PDF::output()`.

---

## 13. Escrow & Disputes

### Escrow System

When a payment is verified, an `escrow_payments` record is created:

| Field | Value |
|-------|-------|
| `total_amount` | Full payment amount |
| `platform_fee` | 10% (configurable via `PLATFORM_FEE_RATE`) |
| `seller_amount` | 90% (payout to driver/owner) |
| `status` | `held` → `released` (after trip completion) or `refunded` (if dispute) |

### Dispute System

Disputes can be filed by customers or vehicle owners with evidence.

**Dispute Statuses:**
```
open → seller_replied → investigating → resolved → closed
```

**Resolution Types:**
- `refund` — Full or partial refund from escrow
- `replacement` — Service replacement offered
- `penalty` — Penalty applied to the at-fault party
- `dismissed` — Dispute dismissed by admin

**Dispute Messages:** Threaded conversation system (`dispute_messages` table) allowing both parties and admin to communicate, with optional evidence file uploads.

### Policy Areas (documented in `includes/dispute-policy.php`):
1. Charges & Payment Schedules
2. Escrow Hold & Payout Release
3. Vehicle maintenance, fueling, repairs
4. Damage liability
5. Cancellation policies
6. Dispute filing & resolution process

---

## 14. Notification System

### In-App Notifications

- Stored in the `notifications` table
- Four types: `info`, `success`, `warning`, `danger`
- Each notification has `title`, `message`, `type`, `is_read`, and optional `related_id` (links to a booking)
- Notification count badge displayed in navigation bar across all dashboards
- Polling via `notifications.js` for real-time count updates

### Notification Triggers

| Event | Recipient | Type |
|-------|-----------|------|
| Booking created | Customer | info |
| Payment submitted | Customer | info |
| Payment verified | Customer | success |
| Payment rejected | Customer | danger |
| Booking confirmed | Customer | success |
| Driver assigned | Customer | info |
| Trip started | Customer | info |
| Trip completed | Customer | success |
| Booking assigned to driver | Driver | info |
| Driver approved | Driver | success |
| Driver rejected | Driver | danger |

---

## 15. Email System

### Development Mode

Emails are **logged to `logs/email.log`** with full details (date, to, subject, from, body). The PHP `mail()` function is also called as a fallback (may not work without SMTP).

### Email Templates

All emails use a branded HTML wrapper with:
- Navy gradient header with gold "DriveForHire" branding
- Styled content section
- CTA buttons linking back to the platform
- Footer with company info and copyright

### Planned Production Upgrade

Replace `Mailer::send()` internals with **PHPMailer** or an SMTP service for reliable delivery.

---

## 16. Security

### Authentication Security

| Feature | Implementation |
|---------|---------------|
| Password Hashing | bcrypt with cost 12 |
| Session Management | Regenerated on login, `httponly` cookies, `SameSite=Lax` |
| CSRF Protection | 64-char random token per session, constant-time comparison |
| Login Rate Limiting | 5 attempts per IP, 15-minute lockout |
| Session Lifetime | 1 hour with automatic refresh on activity |
| Password Reset | SHA-256 hashed tokens, 1-hour expiry, single-use |

### Input Security

| Feature | Implementation |
|---------|---------------|
| XSS Prevention | HTML entity escaping via `e()` / `Security::escape()` |
| SQL Injection | Prepared statements (PDO) throughout |
| File Upload Validation | MIME type checking (`finfo`), extension whitelist, 5MB limit |
| File Upload Security | Unique filenames with random suffix, stored outside webroot (relative paths) |
| Input Sanitization | `strip_tags`, `trim`, type-specific filters |

### Password Requirements

- Minimum 8 characters
- At least one uppercase letter
- At least one number
- At least one special character

### Error Handling

- **Development:** All errors displayed
- **Production:** Errors suppressed, logged to `logs/error.log`

---

## 17. Frontend Assets

### CSS Files

| File | Size | Purpose |
|------|------|---------|
| `style.css` | 21 KB | Main public-facing styles (hero, services, landing page, navigation) |
| `admin.css` | 13 KB | Admin/dashboard panel styles (sidebar, cards, tables, charts) |
| `auth.css` | 8 KB | Login/registration page styles |
| `booking.css` | 9 KB | Booking wizard multi-step form styles |

### JavaScript Files

| File | Size | Purpose |
|------|------|---------|
| `main.js` | 14 KB | Core JavaScript (form handling, animations, UI interactions) |
| `notifications.js` | 2 KB | Notification badge polling & update |

### External Dependencies (CDN)

| Library | Version | Usage |
|---------|---------|-------|
| Bootstrap | 5.3.2 | UI framework (grid, components, utilities) |
| Font Awesome | 6.5.0 | Icon library |
| Google Fonts: Poppins | 300–800 | Primary typeface |

---

## 18. Installation & Setup

### Prerequisites

- PHP 8.0+
- MySQL 8.0+
- Apache (XAMPP recommended)
- Optional: FPDF library for PDF invoices

### Step-by-Step Setup

1. **Clone/copy** the project into your web server's document root:
   ```
   /xampp/htdocs/driveforhire/
   ```

2. **Import the database:**
   ```sql
   -- Run in MySQL/phpMyAdmin:
   SOURCE /path/to/driveforhire/database/driveforhire_db.sql;
   ```
   This creates the `driveforhire_db` database with all tables and seed data.

3. **Run ecommerce migrations** (escrow & disputes):
   ```sql
   SOURCE /path/to/driveforhire/database/ecommerce_migrations_done.sql;
   ```

4. **Configure the application** — edit `config/config.php`:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'driveforhire_db');
   define('DB_USER', 'root');
   define('DB_PASS', '');          // Set your MySQL password
   define('APP_URL', 'http://localhost/driveforhire');
   ```

5. **Optional: Install FPDF** for PDF invoice generation:
   ```
   Download from http://www.fpdf.org/
   Place at: vendor/fpdf/fpdf.php
   ```

6. **Set directory permissions:**
   ```
   uploads/    → writable
   logs/       → writable
   ```
   (The application auto-creates subdirectories on first run.)

7. **Access the application:**
   ```
   http://localhost/driveforhire/
   ```

---

## 19. Sample / Seed Data

The SQL seed data includes:

### Default Accounts

| Role | Username | Email | Password |
|------|----------|-------|----------|
| Admin | `admin` | `admin@driveforhire.co.tz` | `Admin@123` |
| Admin | `superadmin` | `superadmin@driveforhire.co.tz` | `Admin@123` |
| Admin | `manager` | `manager@driveforhire.co.tz` | `Admin@123` |
| Customer | `john_doe` | `john.doe@gmail.com` | `Customer@123` |
| Customer | `amina_omar` | `amina.omar@yahoo.com` | `Customer@123` |
| Customer | *(8 more)* | *(various)* | `Customer@123` |
| Driver | `driver_mwamba` | `mwamba.peter@driver.co.tz` | `Driver@123` |
| Driver | `driver_salima` | `salima.hassan@driver.co.tz` | `Driver@123` |
| Driver | `driver_charles` | `charles.mlay@driver.co.tz` | `Driver@123` |
| Driver | *(2 pending)* | *(various)* | `Driver@123` |

### Seed Data Quantities

| Entity | Count |
|--------|-------|
| Users | 18 |
| Drivers | 5 (3 approved, 2 pending) |
| Vehicles | 8 |
| Vehicle Categories | 8 |
| Bookings | 15 (various statuses) |
| Payments | 11 |
| Invoices | 11 |
| Ratings | 5 |
| Corporate Accounts | 3 |
| Notifications | 9 |
| Settings | 12 |

---

## 20. Pricing Logic

### Fare Calculation Formula

```
if duration_type == 'days':
    base = BASE_FARE + (PRICE_PER_DAY × duration)
else:
    base = BASE_FARE + (PRICE_PER_HOUR × duration)

vip_fee   = base × VIP_SURCHARGE  (if VIP)   [25%]
subtotal  = base + vip_fee
tax       = subtotal × TAX_RATE              [18% VAT]
total     = subtotal + tax
```

### Example Calculations

**3-hour standard booking:**
```
base     = 5,000 + (15,000 × 3) = 50,000 TZS
vip_fee  = 0
subtotal = 50,000 TZS
tax      = 50,000 × 0.18 = 9,000 TZS
total    = 59,000 TZS
```

**3-hour VIP booking:**
```
base     = 5,000 + (15,000 × 3) = 50,000 TZS
vip_fee  = 50,000 × 0.25 = 12,500 TZS
subtotal = 62,500 TZS
tax      = 62,500 × 0.18 = 11,250 TZS
total    = 73,750 TZS
```

**2-day booking:**
```
base     = 5,000 + (200,000 × 2) = 405,000 TZS
vip_fee  = 0
subtotal = 405,000 TZS
tax      = 405,000 × 0.18 = 72,900 TZS
total    = 477,900 TZS
```

### Platform Commission

- **Platform Fee:** 10% of verified payment amount
- **Seller Payout:** 90% of verified payment amount
- **Driver Earnings:** 20% of booking amount (per `DriverController::getEarnings()`)

---

## Appendix: Key Constants Reference

| Constant | Value | Used In |
|----------|-------|---------|
| `APP_ENV` | `development` | Error handling |
| `APP_NAME` | `DriveForHire` | Emails, UI |
| `APP_URL` | `http://localhost/driveforhire` | Links, redirects |
| `SESSION_LIFETIME` | `3600` | Session expiry |
| `MAX_LOGIN_ATTEMPTS` | `5` | Rate limiting |
| `LOCKOUT_DURATION` | `900` | Rate limiting |
| `BASE_FARE` | `5000` | Pricing |
| `PRICE_PER_KM` | `1000` | Pricing |
| `PRICE_PER_HOUR` | `15000` | Pricing |
| `PRICE_PER_DAY` | `200000` | Pricing |
| `TAX_RATE` | `0.18` | Pricing |
| `VIP_SURCHARGE` | `0.25` | Pricing |
| `PLATFORM_FEE_RATE` | `0.10` | Escrow |
| `MAX_FILE_SIZE` | `5242880` | Uploads |
| `BOOKING_PREFIX` | `BK` | References |
| `INVOICE_PREFIX` | `INV` | References |

---

*This documentation was auto-generated from the DriveForHire v1.0.0 source code.*
