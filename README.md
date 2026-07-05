DriveForHire — Executive Transport Management System
Formal System Documentation
Version: 1.0.0
Last Updated: July 2026
Technology Stack: PHP 8.x · MySQL 8.0+ · Bootstrap 5.3 · Font Awesome 6 · Poppins (Google Fonts)
Runtime Environment: XAMPP (Apache + MySQL) — Localhost
Timezone: Africa/Dar_es_Salaam
Currency: TZS (Tanzanian Shilling)

Executive Summary
DriveForHire is a comprehensive web-based platform designed to facilitate executive transport services within the Dar es Salaam, Tanzania market. The system operates as a multi-sided marketplace connecting customers (individuals, corporations, government entities, and NGOs) with professional drivers and premium vehicles through three distinct service models:
Service Type	Identifier	Description
Driver Only	driver_only	Provision of a professional driver for customer-owned vehicles
Vehicle Only	vehicle_only	Rental of a vehicle without driver accompaniment
Driver + Vehicle	driver_vehicle	Complete service package including both professional driver and company vehicle
The platform implements a robust transaction management system incorporating payment verification, escrow protection, dispute resolution, and comprehensive reporting capabilities.

System Architecture
Architectural Overview
The application employs a Model-View-Controller (MVC) inspired architecture implemented without the use of a third-party framework. The system is structured into distinct layers:
1.	Presentation Layer: Public-facing and role-specific web interfaces (/admin/, /customer/, /driver/, /owner/ directories)
2.	Business Logic Layer: Controller classes handling domain-specific operations (/controllers/ directory)
3.	Service Layer: Core system services including authentication, security, notifications, email, and PDF generation (/core/ directory)
4.	Data Access Layer: Database abstraction via PDO singleton pattern (/config/database.php)
5.	Integration Layer: API endpoints for AJAX operations (/api/ directory)

Directory Structure
driveforhire/
├── config/                  System configuration and database connection
├── core/                    Core service classes (Auth, Security, Mailer, Notification, PDF)
├── controllers/             Business logic controllers
├── api/                     AJAX/API endpoints
├── helpers/                 Global utility functions
├── includes/                Shared UI components and sidebars
├── admin/                   Administrative panel pages
├── auth/                    Authentication pages (login, registration, password reset)
├── customer/                Customer portal pages
├── driver/                  Driver portal pages
├── owner/                   Vehicle owner portal pages
├── assets/                  CSS, JavaScript, and frontend resources
├── database/                SQL schema and migration files
├── uploads/                 User-uploaded files (profile pictures, documents, payment proofs)
├── logs/                    Application logs (errors, emails)
└── index.php                Public landing page

Request Processing Flow
Browser Request
    ↓
View Layer (index.php / auth/*.php / {role}/*.php)
    ↓
Controller Layer (controllers/*Controller.php)
    ↓
Service Layer (core/*.php)
    ↓
Data Access Layer (config/database.php → PDO → MySQL)
API requests follow an analogous path through api/*.php endpoints, maintaining consistent separation of concerns.


Configuration
System Configuration (config/config.php)
The application bootstrap file establishes the following configuration parameters:
Environment Constants:
•	APP_ENV: Determines error reporting behavior (development or production)
•	APP_NAME: System display name (DriveForHire)
•	APP_URL: Base URL for link generation (http://localhost/driveforhire)
•	APP_TIMEZONE: System timezone (Africa/Dar_es_Salaam)
Database Credentials:
•	Connection parameters: DB_HOST, DB_NAME, DB_USER, DB_PASS, DB_CHARSET
Path Definitions:
•	Absolute paths to all system directories for reliable file operations
Upload Constraints:
•	Maximum file size: 5 MB
•	Allowed image types: JPEG, PNG
•	Allowed document types: JPEG, PNG, PDF
Session Security Settings:
•	Session lifetime: 3,600 seconds (1 hour)
•	Maximum login attempts: 5
•	Lockout duration: 900 seconds (15 minutes)
•	Secure cookie parameters with httponly and SameSite=Lax attributes

Financial Constants (in TZS):
•	Base fare: 5,000
•	Per-kilometer rate: 1,000
•	Per-hour rate: 15,00
•	Per-day rate: 200,000
Method	Purpose
getInstance()	Returns the singleton Database instance
getConnection()	Returns the raw PDO object
query($sql, $params)	Executes prepared statement, returns PDOStatement
fetchOne($sql, $params)	Retrieves a single row as associative array
fetchAll($sql, $params)	Retrieves all rows from query result
fetchColumn($sql, $params)	Retrieves a single scalar value
insert($sql, $params)	Executes INSERT, returns lastInsertId
execute($sql, $params)	Executes UPDATE/DELETE, returns affected row count
beginTransaction()	Initiates database transaction
commit()	Commits current transaction
rollback()	Rolls back current transaction
paginate($sql, $params, $page, $perPage)	Returns paginated results with metadata
•	VAT rate: 18%
•	VIP surcharge: 25%
•	Platform commission: 10%
Reference Formats:
•	Booking prefix: BK
•	Invoice prefix: INV
Database Abstraction (config/database.php)
Implements a Singleton PDO Database class providing:
Global helper: db() — shorthand access to the Database singleton instance.

Database Schema
The system utilizes a MySQL 8.0+ database named driveforhire_db with utf8mb4_unicode_ci character set, comprising 30 tables organized into functional domains.
User and Authentication Tables
users — Core user accounts containing:
•	Unique identifier, username, email, and password hash
•	Role designation (admin, driver, customer, owner)
•	Account status (active, inactive, suspended, deleted)
•	Creation and last login timestamps
user_profiles — Extended profile information:
•	Full name, phone number, organization affiliation
•	Physical address and profile picture reference
password_resets — Time-limited password reset tokens:
•	SHA-256 hashed tokens with 1-hour expiry
•	Single-use enforcement
Driver Management Tables
drivers — Driver core records:
•	Personal identification details (NIDA, TIN)
•	Professional status (pending, approved, rejected, suspended)
•	Performance metrics (average rating, total trips completed)
driver_documents — Identity and license documentation:
•	NIDA (National ID), driving license, police clearance
•	Passport photo, recommendation letter
•	Upload paths and verification status
driver_certifications — Professional credentials:
•	VIP driving, defensive driving, first aid, customer service certifications
•	Issue and expiry dates
driver_experience — Employment history:
•	Years of experience, previous employer, role, reference contact
driver_languages — Language proficiency:
•	Spoken languages with proficiency levels (basic, fluent, native)
driver_availability — Real-time status management:
•	Current availability (available, busy, offline, vacation)
•	Geolocation tracking (latitude, longitude)
driver_emergency_contact — Emergency information:
•	Contact name, relationship, phone number
Vehicle Management Tables
vehicle_categories — Vehicle type classifications:
•	Sedan, Executive Sedan, SUV, Luxury SUV
•	Van, Executive Van, Minibus, Coach Bus
vehicles — Individual fleet records:
•	Make, model, year, registration number
•	Seating capacity, fuel type, rates
•	Photographs, status (available, in_use, maintenance, inactive)
vehicle_documents — Regulatory documentation:
•	Insurance, inspection, registration certificates
vehicle_images — Gallery management with primary image designation
vehicle_assignments — Driver-vehicle assignment history
Booking System Tables
bookings — Core transaction records:
•	Unique reference number, service type
•	Customer identification, dates, times
•	Calculated amounts and status lifecycle
booking_services — Resource allocation:
•	Assigned driver and vehicle references
•	VIP flag, security escort requirements
•	Timestamp tracking
booking_driver_only_details — Extended fields for driver-only bookings:
•	Vehicle type owned, driver gender preference, preferred language
booking_vehicle_only_details — Extended fields for vehicle-only bookings:
•	Drop-off location, special requirements
booking_driver_vehicle_details — Extended fields for full-service bookings:
•	Vehicle category, security escort, special occasion, additional notes
Financial Tables
payments — Payment records:
•	Method (bank_transfer, cheque)
•	Amount, status (pending, uploaded, verified, rejected)
•	Bank details, verification timestamps
payment_proofs — Supporting evidence files:
•	File paths for uploaded payment confirmations
invoices — Billing documents:
•	Invoice number, issue date, due date
•	Subtotal, tax, total amounts, status
escrow_payments — Financial protection mechanism:
•	Total amount, platform fee (10%), seller payout (90%)
•	Status (held, released, refunded)
Dispute Management Tables
disputes — Formal complaint records:
•	Reason, description, status (open, seller_replied, investigating, resolved, closed)
•	Resolution outcome (pending, refund, replacement, penalty, dismissed)
dispute_messages — Threaded communications:
•	Message history between involved parties and administrators
•	Optional evidence file attachments
Rating and Notification Tables
ratings — Service evaluations:
•	Per-booking ratings for driver performance and vehicle condition
•	Five-point scale across multiple criteria (cleanliness, comfort, condition)
•	Time-limited editing (7-day window)
notifications — In-app messaging:
•	User targeting, title, message body
•	Notification type (info, success, warning, danger)
•	Read status, related entity reference
System Administration Tables
activity_logs — Comprehensive audit trail:
•	User identification, action description
•	IP address, timestamp
settings — Key-value configuration storage
corporate_accounts — Business client records:
•	Credit limits, billing preferences
corporate_users — Employee association:
•	Position, department, permissions within corporate account

Core Service Classes
Authentication Service (core/Auth.php)
Manages all authentication operations and session state:
Method	Signature	Description
login	(string $identifier, string $password, string $ip): array	Authenticates via email or username; enforces lockout after failed attempts; regenerates session; logs activity
logout	(): void	Destroys session, clears cookies, logs logout activity
check	(): bool	Validates active session with lifetime enforcement; refreshes on each validation
requireLogin	(string $redirect): void	Redirects unauthenticated users to login; stores intended URL for post-login return
requireRole	(string|array $roles, string $redirect): void	Enforces role-based access control; owners with driver profiles are permitted driver access
getDashboard	(string $role): string	Returns the appropriate dashboard URL for a given user role
user	(): ?array	Retrieves current user record with associated profile information
id	(): int	Returns current user ID
role	(): string	Returns current user role
isAdmin	(): bool	Administrative role verification
isDriver	(): bool	Driver role verification (includes owners with driver profiles)
isCustomer	(): bool	Customer role verification
csrfToken	(): string	Generates or retrieves session CSRF token
verifyCsrf	(string $token): bool	Constant-time CSRF token comparison
csrfField	(): string	Returns HTML hidden input with CSRF token for forms
generateResetToken	(string $email): ?string	Creates password reset token with 1-hour expiry
validateResetToken	(string $token): ?array	Validates unexpired, unused reset token and returns user data
resetPassword	(string $token, string $password): bool	Resets user password and marks token as used
Rate Limiting: Login attempts are tracked per IP address within the session. Upon reaching MAX_LOGIN_ATTEMPTS (5), the IP is locked out for LOCKOUT_DURATION (15 minutes).
Security Service (core/Security.php)
Provides comprehensive input sanitization and security validation:
Method	Signature	Description
escape	(mixed $value): string	HTML entity escaping for XSS prevention
clean	(string $input): string	Strip tags and trim whitespace
sanitizeString	(string $input): string	Combined cleaning and escaping operation
sanitizeEmail	(string $input): string|false	Email sanitization with format validation
sanitizeInt	(mixed $input): int	Integer sanitation and casting
sanitizeFloat	(mixed $input): float	Float sanitation and casting
validateEmail	(string $email): bool	Email format validation
validatePhone	(string $phone): bool	Phone number validation (7-20 characters)
validatePassword	(string $password): array	Password strength validation (≥8 chars, uppercase, number, special character)
validateDate	(string $date, string $format): bool	Date format validation
validateAge	(string $dob, int $minAge): bool	Minimum age verification (default: 21 for drivers)
validateUpload	(array $file, array $allowedTypes, int $maxSize): array	Comprehensive file upload validation
moveUpload	(array $file, string $dir, string $prefix): string|false	Secure file storage with unique naming
hashPassword	(string $password): string	Bcrypt hashing with cost factor 12
verifyPassword	(string $password, string $hash): bool	Password verification
generateToken	(int $length): string	Cryptographically secure random token generation
jsonResponse	(array $data, int $code): void	Standardized JSON response output
flashAndRedirect	(string $message, string $type, string $url): void	Sets flash message and performs redirect
Global shorthands:
•	e($v) — Alias for Security::escape()
•	clean($v) — Alias for Security::clean()
Notification Service (core/Notification.php)
Manages in-app notification delivery:
Method	Signature	Description
send	(int $userId, string $title, string $message, string $type, ?int $relatedId): bool	Creates a new notification record
sendBulk	(array $userIds, string $title, string $message, string $type): void	Broadcasts notifications to multiple recipients
getUnread	(int $userId, int $limit): array	Retrieves unread notifications for a user
getAll	(int $userId, int $page, int $perPage): array	Paginated retrieval of all user notifications
getUnreadCount	(int $userId): int	Count of unread notifications
markRead	(int $notifId, int $userId): bool	Marks a single notification as read
markAllRead	(int $userId): void	Marks all user notifications as read
Booking-specific convenience methods:
•	bookingConfirmed, paymentVerified, paymentRejected, driverAssigned, tripStarted, tripCompleted, bookingAssignedToDriver
•	These methods construct pre-formatted notification messages for common booking events.

Email Service (core/Mailer.php)
Handles email communication with file-based logging in development mode:
Method	Signature	Description
send	(string $to, string $subject, string $body, string $fromName): bool	Sends email via PHP's mail() function with file logging
registrationConfirmation	(string $to, string $name): void	Welcome email for new customer registrations
driverRegistered	(string $to, string $name): void	Driver application confirmation
driverApproved	(string $to, string $name): void	Driver approval notification
bookingConfirmation	(string $to, string $name, string $bookingRef, array $details): void	Booking confirmation with detailed itinerary
paymentStatus	(string $to, string $name, string $bookingRef, string $status, string $reason): void	Payment verification/rejection notification
passwordReset	(string $to, string $name, string $token): void	Password reset link email with 1-hour expiry
All emails utilize a branded HTML template featuring DriveForHire's navy and gold color scheme.
Note: For production deployment, the email system should be upgraded to use SMTP or a dedicated email delivery service.
PDF Generation Service (core/PDF.php)
Produces professional invoices with dual output support:
Method	Signature	Description
generateInvoice	(array $invoice, array $booking, array $customer, array $payment): string	Generates invoice file; returns relative file path
output	(string $filePath): void	Streams generated invoice for download or display
Behavior:
•	FPDF Available: Produces properly formatted PDF with navy/gold branding, billing information, line items, tax breakdown, and payment terms
•	FPDF Unavailable: Falls back to styled HTML invoice saved as .html
Storage: Generated invoices are saved to uploads/invoices/ with unique filenames.

Controller Layer
Authentication Controller (controllers/AuthController.php)
Method	Description
register()	Processes customer registration with input validation, uniqueness checks, and transaction-based account creation; sends welcome email
registerDriver()	Handles driver registration with comprehensive multi-step validation (personal information, documentation, driving history, experience, languages, emergency contact); creates driver record and all associated data
registerOwner()	Processes vehicle owner registration with optional dual driver profile creation (owners may serve as drivers)
forgotPassword(string $email)	Generates reset token and dispatches password reset email
resetPassword(string $token, string $password, string $confirm)	Validates reset token and updates password
Registration Transaction Sequence:
text
Form Submission → Validation → Database Transaction {
    1. Create users record
    2. Create user_profiles record
    3. (Driver) Create drivers record
    4. (Driver) Process and store document files
    5. (Driver) Create experience, languages, emergency, availability records
} → Welcome Email → Result



Booking Controller (controllers/BookingController.php)
Method	Description
create(int $customerId)	Creates new booking with type-specific details, service allocation, and calculated pricing
getById(int $id)	Retrieves complete booking data including all related records (driver, vehicle, payment, invoice)
updateStatus(int $bookingId, string $newStatus, string $reason)	Manages booking status transitions with optional cancellation reasoning
proceedToPayment(int $bookingId, int $customerId)	Transitions booking from pending to awaiting_payment
cancel(int $bookingId, int $customerId, string $reason)	Cancels booking (valid from pending, awaiting_payment, payment_verification states)
getCustomerBookings(int $customerId, int $page, string $status)	Paginated customer booking list with payment and invoice data
generateInvoice(int $bookingId)	Creates invoice record with idempotency (returns existing invoice if already generated)
assignResources(int $bookingId, ?int $driverId, ?int $vehicleId, int $adminId)	Administrative assignment of driver and vehicle with conflict detection; sends notifications

Payment Controller (controllers/PaymentController.php)
Method	Description
submit(int $bookingId, int $customerId)	Processes payment submission with proof file upload; creates payment and proof records; generates invoice; transitions booking to payment_verification
reUploadProof(int $paymentId, int $customerId)	Handles re-upload of proof after rejection; resets payment to uploaded status
verify(int $paymentId, int $adminId, string $notes)	Administrative payment verification; confirms booking; creates escrow record (10% platform fee); sends notifications
reject(int $paymentId, int $adminId, string $reason)	Administrative payment rejection; reverts booking to awaiting_payment; notifies customer with reason
getPending(int $page, array $filters)	Administrative view of pending payment queue with filtering capabilities
Vehicle-Only Split Payment Logic: For vehicle_only bookings, the total is divided into two 50% payments. The booking is considered fully paid only after both payments are verified.
Escrow Creation:
text
Payment Verified → Escrow Record Created (status: 'held')
    → total_amount = payment amount
    → platform_fee = 10% of amount
    → seller_amount = 90% of amount

Administrative Controller (controllers/AdminController.php)
Method	Description
getDashboardStats()	Retrieves 12+ key performance indicators (bookings, payments, drivers, vehicles, revenue metrics)
getMonthlyRevenue()	Generates 12-month revenue trend data for charting
getPendingDrivers(int $page, string $search, string $status)	Paginated driver list with search and status filtering
getDriverDocuments(int $driverId)	Retrieves all documents associated with a driver
approveDriver(int $driverId, int $adminId, string $notes)	Approves driver application; sets availability to "available"; sends notifications
rejectDriver(int $driverId, int $adminId, string $reason)	Rejects driver application with reason; sends notification
getAllVehicles(int $page, string $search, string $status)	Paginated vehicle list with category information
addVehicle(array $data, ?array $imageFile)	Adds new vehicle with optional image upload
getAllCustomers(int $page, string $search)	Customer list with booking counts and total expenditure
toggleCustomerStatus(int $userId, int $adminId)	Toggles customer between active and suspended status
getAllBookings(int $page, array $filters)	Comprehensive booking list with multiple filtering options and joined data
getRevenueReport(string $from, string $to)	Daily revenue breakdown for specified date range
getDriverPerformance()	Driver performance metrics (ratings, trips, monthly bookings)
globalSearch(string $query)	Cross-entity search across bookings, drivers, and customers

Driver Controller (controllers/DriverController.php)
Method	Description
getDriverByUserId(int $userId)	Retrieves driver record with availability information
getAssignedBookings(int $driverId, int $page, string $status)	Paginated list of assigned bookings with vehicle and customer details
updateAvailability(int $driverId, string $status, string $location)	Updates availability status and geolocation
acceptBooking(int $bookingId, int $driverId)	Driver acceptance of assigned booking
startTrip(int $bookingId, int $driverId)	Initiates trip; updates driver status to "busy"; transitions booking to "in_progress"; notifies customer
completeTrip(int $bookingId, int $driverId)	Completes trip; sets driver status to "available"; increments trip count; notifies customer
getEarnings(int $driverId)	Calculates monthly earnings (6-month window, 20% of booking amount)
getRatings(int $driverId, int $page)	Paginated driver ratings with reviewer information
updateProfile(int $driverId, int $userId, array $data)	Updates driver and user profiles with optional profile picture

Customer Controller (controllers/CustomerController.php)
Method	Description
getDashboardStats(int $userId)	Customer key performance indicators (total bookings, active, completed, pending payments)
getUpcomingBookings(int $userId, int $limit)	Retrieves upcoming bookings for dashboard display
getRecentActivity(int $userId, int $limit)	Retrieves recent notifications as activity feed
updateProfile(int $userId, array $data)	Profile updates with optional picture upload
changePassword(int $userId, string $current, string $newPw, string $confirm)	Password change with current password verification
submitRating(int $bookingId, int $userId)	Submits or edits rating (editable within 7-day window); updates driver average rating

API Endpoints
All API endpoints are located in the api/ directory and utilize a switch statement based on the action parameter.
Booking API (api/bookings.php)
Action	Method	Role	Description
create (default)	POST	customer	Creates new booking; auto-proceeds to payment
cancel	POST	customer	Cancels booking with reason
assign	POST	admin	Assigns driver/vehicle to booking
status	POST	admin	Updates booking status
driver_accept	POST	driver	Driver accepts assigned booking
start_trip	POST	driver	Driver initiates trip
complete_trip	POST	driver	Driver completes trip
available_drivers	GET	admin	Lists available drivers with date conflict information
available_vehicles	GET	admin	Lists available vehicles with date conflict information

Payment API (api/payments.php)
Action	Method	Role	Description
pay (default)	POST	customer	Submits payment with proof file
reupload	POST	customer	Re-uploads rejected payment proof
verify	POST	admin	Verifies payment
reject	POST	admin	Rejects payment with reason





Driver API (api/driver.php)
Action	Method	Role	Description
update_availability	POST	driver	Updates availability status and location
update_profile	POST	driver	Updates driver profile information
ratings	GET	driver	Fetches paginated driver ratings

Notification API (api/notifications.php)
Action	Method	Role	Description
mark_read	GET	any	Marks specific notification as read
mark_all	GET	any	Marks all notifications as read
count	GET	any	Returns unread notification count
list (default)	GET	any	Retrieves paginated notification list






Search API (api/search.php)
Action	Method	Role	Description
(default)	GET	admin	Performs global search across bookings, drivers, and customers
Security Note: All API endpoints require authentication. CSRF verification is enforced on all POST operations.

Helper Functions
Navigation and Flash Messages (helpers/functions.php)
Function	Signature	Description
redirect	(string $url): void	HTTP redirect with immediate script termination
flash	(string $message, string $type): void	Stores session flash message
getFlash	(): ?array	Retrieves and clears flash message
renderFlash	(): string	Renders Bootstrap alert from flash data
flashMessage	(): string	Backward-compatible alias for renderFlash




Reference Generation
Function	Signature	Description
generateBookingRef	(): string	Generates booking reference (format: BK/YYYY/00042)
generateInvoiceNo	(): string	Generates invoice number (format: INV/YYYY/00042)

Formatting Utilities
Function	Signature	Description
formatCurrency	(float $amount, string $currency): string	Formats as TZS 1,500,000
timeAgo	(string $datetime): string	Relative time display (e.g., "3 hours ago")
formatDate	(string $date, string $format): string	Date formatting with fallback
formatDateTime	(string $datetime, string $format): string	DateTime formatting
formatNumber	(int|float $n): string	Number with thousands separator
truncate	(?string $str, int $len): string	Truncates string with ellipsis




UI Components
Function	Signature	Description
bookingStatusBadge	(string $status): string	Bootstrap badge with icon for booking status
paymentStatusBadge	(string $status): string	Badge for payment status
paymentMethodBadge	(string $method): string	Badge for payment method (bank/cheque)
driverStatusBadge	(string $status): string	Badge for driver approval status
availabilityBadge	(string $status): string	Badge for driver availability
bookingTypeLabel	(string $type): string	Styled badge for booking type
renderStars	(float $rating, int $fontSize, int $max): string	Star rating component (full, half, empty)
profilePic	(?string $path, string $name, int $size, string $extraStyle): string	Profile picture or initial avatar
renderPagination	(int $currentPage, int $totalPages, string $baseUrl): string	Bootstrap pagination component



Pricing Calculation
Function	Signature	Description
calculateBookingAmount	(array $data): array	Calculates booking amount returns: base_fare, vip_fee, subtotal, tax, total

Request Helpers
Function	Signature	Description
post	(string $key, mixed $default): mixed	$_POST accessor with default value
get	(string $key, mixed $default): mixed	$_GET accessor with default value
isPost	(): bool	Checks if request method is POST
isAjax	(): bool	Checks if request is AJAX (XMLHttpRequest header)

User Roles and Dashboards
Administrator (/admin/)
Full platform management capabilities with the following pages:
Page	File	Description
Dashboard	dashboard.php	KPI cards, revenue charts, recent activity, booking pipeline
Bookings	bookings.php	Comprehensive booking management with status/type/date filters
Drivers	drivers.php	Driver verification queue, document review, approval/rejection
Vehicles	vehicles.php	Fleet management, add/edit vehicles, status tracking
Customers	customers.php	Customer list with booking counts and spend metrics
Payments	payments.php	Payment verification queue with notes capabilities
Escrow	escrow.php	Escrow payments overview and release management
Disputes	disputes.php	Dispute management list
Dispute Detail	dispute-detail.php	Individual dispute investigation and resolution
Notifications	notifications.php	Administrator notification center
Reports	reports.php	Revenue reports, driver performance analytics
Corporate	corporate.php	Corporate account management




Customer (/customer/)
Personal booking and trip management portal:
Page	File	Description
Dashboard	dashboard.php	Personal statistics, upcoming bookings, recent activity
Book	book.php	Multi-step booking wizard with type-specific forms
Bookings	bookings.php	Personal booking list with status tracking
Booking Detail	booking-detail.php	Full booking details, payment, invoice, driver information
Payment	payment.php	Payment submission with bank transfer or cheque options
Invoice	invoice.php	Invoice viewer with print capability
Disputes	disputes.php	Personal dispute list and filing
Dispute Detail	dispute-detail.php	Dispute conversation thread
Ratings	ratings.php	Rate completed trips (driver and vehicle)
Profile	profile.php	Profile management and password change
Notifications	notifications.php	Customer notification center


Driver (/driver/)
Trip and earnings management portal:
Page	File	Description
Dashboard	dashboard.php	Performance statistics, availability toggle, assigned bookings
Bookings	bookings.php	Assigned bookings with accept/start/complete actions
Earnings	earnings.php	Monthly earnings breakdown with charts
Ratings	ratings.php	Personal ratings and reviews
Documents	documents.php	Document upload and verification status
Profile	profile.php	Profile management
Notifications	notifications.php	Driver notification center

Vehicle Owner (/owner/)
Vehicle and earnings management portal:
Page	File	Description
Dashboard	dashboard.php	Owner statistics overview
Vehicles	vehicles.php	Vehicle fleet management
Add Vehicle	vehicle-add.php	Vehicle addition form with details
Earnings	earnings.php	Vehicle earnings breakdown
Disputes	disputes.php	Owner dispute list
Dispute Detail	dispute-detail.php	Dispute detail and reply
Profile	profile.php	Profile management
Notifications	notifications.php	Owner notification center

Booking System
Service Types and Requirements
Type	Description	Required Information
driver_only	Professional driver for customer's vehicle	Vehicle type owned, driver gender preference, VIP option, preferred language
vehicle_only	Vehicle rental without driver	Vehicle category, drop-off location, special requirements
driver_vehicle	Complete driver + vehicle package	Vehicle category, security escort, special occasion, additional notes

Booking Creation Workflow
1.	Customer completes the multi-step booking form (customer/book.php)
2.	Form submission to api/bookings.php (action: create)
3.	BookingController::create() validates input and calculates pricing
4.	Transaction creates all booking records
5.	System automatically proceeds to awaiting_payment status
6.	Invoice is auto-generated
7.	Customer receives confirmation notification
Booking Reference Format
BK/YYYY/XXXXX
Example: BK/2025/00042

Payment System
Supported Payment Methods
Method	Required Information
Bank Transfer	Bank name, account name, account number, reference number, payment date, proof file
Cheque	Cheque number, bank name, account name, payment date, proof file




Vehicle-Only Split Payment Processing
For vehicle_only bookings, the total amount is divided into two 50% payments. The invoice is marked as paid only upon verification of both payments.

Escrow and Dispute Management
Escrow System
Upon payment verification, an escrow record is automatically created:
Field	Value
total_amount	Full payment amount
platform_fee	10% (configurable via PLATFORM_FEE_RATE)
seller_amount	90% (payout to driver/owner)
status	held → released (after trip completion) or refunded (if dispute)

Dispute Resolution Process
Disputes may be filed by customers or vehicle owners with supporting evidence.
Dispute Status Lifecycle:
open → seller_replied → investigating → resolved → closed
Resolution Outcomes:
•	refund — Full or partial refund from escrow
•	replacement — Service replacement offered
•	penalty — Penalty applied to the at-fault party
•	dismissed — Dispute dismissed by administrator
Communication: Dispute messages are threaded via the dispute_messages table, enabling structured conversation between all parties with optional evidence attachments.
Policy Framework: Comprehensive dispute policies are documented in includes/dispute-policy.php, covering:
1.	Charges and Payment Schedules
2.	Escrow Hold and Payout Release
3.	Vehicle Maintenance, Fueling, and Repairs
4.	Damage Liability
5.	Cancellation Policies
6.	Dispute Filing and Resolution Process

Notification System
In-App Notifications
The notification system stores all messages in the notifications table with the following attributes:
•	Types: info, success, warning, danger
•	Content: Title, message body
•	State: Read status tracking
•	Association: Optional link to related booking via related_id
Real-time Updates: The notification badge is automatically updated via polling implemented in notifications.js.

Notification Triggers
Event	Recipient	Type
Booking created	Customer	info
Payment submitted	Customer	info
Payment verified	Customer	success
Payment rejected	Customer	danger
Booking confirmed	Customer	success
Driver assigned	Customer	info
Trip started	Customer	info
Trip completed	Customer	success
Booking assigned to driver	Driver	info
Driver approved	Driver	success
Driver rejected	Driver	danger



Email System
Development Mode Operation
In development environment, all emails are:
1.	Logged to logs/email.log with full details
2.	Attempted via PHP's mail() function as a fallback
Email Templates
All email communications utilize a branded HTML wrapper featuring:
•	Navy gradient header with gold "DriveForHire" branding
•	Styled content section with responsive layout
•	Call-to-action buttons linking to relevant platform pages
•	Footer with company information and copyright notice
Production Upgrade Recommendation
For production deployment, the Mailer::send() implementation should be upgraded to use PHPMailer or a dedicated SMTP service to ensure reliable email delivery.

Security Implementation
Authentication Security
Feature	Implementation
Password Hashing	bcrypt with cost factor 12
Session Management	Regenerated on login; httponly cookies; SameSite=Lax attribute
CSRF Protection	64-character random token per session; constant-time comparison
Login Rate Limiting	5 attempts per IP; 15-minute lockout
Session Lifetime	1 hour with automatic refresh on activity
Password Reset	SHA-256 hashed tokens; 1-hour expiry; single-use enforcement

Input Security
Feature	Implementation
XSS Prevention	HTML entity escaping via e() / Security::escape()
SQL Injection	Prepared statements via PDO throughout
File Upload Validation	MIME type checking (finfo); extension whitelist; 5MB limit
File Upload Security	Unique filenames with random suffix; stored outside webroot
Input Sanitization	strip_tags, trim, type-specific filters




Password Requirements
•	Minimum 8 characters
•	At least one uppercase letter
•	At least one number
•	At least one special character
Error Handling
•	Development Environment: All errors displayed
•	Production Environment: Errors suppressed; logged to logs/error.log

Frontend Assets
Cascading Style Sheets
File	Size	Purpose
style.css	21 KB	Main public-facing styles (hero, services, landing page, navigation)
admin.css	13 KB	Admin/dashboard panel styles (sidebar, cards, tables, charts)
auth.css	8 KB	Authentication page styles (login, registration)
booking.css	9 KB	Booking wizard multi-step form styles





JavaScript Files
File	Size	Purpose
main.js	14 KB	Core JavaScript (form handling, animations, UI interactions)
notifications.js	2 KB	Notification badge polling and update logic

External Dependencies (CDN)
Library	Version	Usage
Bootstrap	5.3.2	UI framework (grid, components, utilities)
Font Awesome	6.5.0	Icon library
Google Fonts: Poppins	300–800	Primary typeface

Installation and Setup
Prerequisites
•	PHP 8.0+
•	MySQL 8.0+
•	Apache (XAMPP recommended)
•	Optional: FPDF library for PDF invoice generation

Installation Procedure
1.	Deploy Project:
Copy project to web server document root
/xampp/htdocs/driveforhire/

2.	Import Database:
sql
-- Execute in MySQL/phpMyAdmin:
SOURCE /path/to/driveforhire/database/driveforhire_db.sql;
SOURCE /path/to/driveforhire/database/ecommerce_migrations_done.sql;

3.	Configure Application:
php
// Edit config/config.php with your environment:
define('DB_HOST', 'localhost');
define('DB_NAME', 'driveforhire_db');
define('DB_USER', 'root');
define('DB_PASS', '');          // Set your MySQL password
define('APP_URL', 'http://localhost/driveforhire');

4.	Install FPDF (Optional):
o	Download from http://www.fpdf.org/
o	Place at: vendor/fpdf/fpdf.php
5.	Set Directory Permissions:
bash
chmod 755 uploads/
chmod 755 logs/
Note: The application auto-creates subdirectories on first run.
6.	Access Application:
http://localhost/driveforhire/

Sample Data
The SQL seed data includes:
Default Accounts
Role	Username	Email	Password
Admin	admin	admin@driveforhire.co.tz	Admin@123
Admin	superadmin	superadmin@driveforhire.co.tz	Admin@123
Admin	manager	manager@driveforhire.co.tz	Admin@123
Customer	john_doe	john.doe@gmail.com	Customer@123
Customer	amina_omar	amina.omar@yahoo.com	Customer@123
Customer	(8 additional)	(various)	Customer@123
Driver	driver_mwamba	mwamba.peter@driver.co.tz	Driver@123
Driver	driver_salima	salima.hassan@driver.co.tz	Driver@123
Driver	driver_charles	charles.mlay@driver.co.tz	Driver@123
Driver	(2 pending)	(various)	Driver@123

Seed Data Summary
Entity	Count
Users	18
Drivers	5 (3 approved, 2 pending)
Vehicles	8
Vehicle Categories	8
Bookings	15 (various statuses)
Payments	11
Invoices	11
Ratings	5
Corporate Accounts	3
Notifications	9
Settings	12

Pricing Logic
Fare Calculation Formula
IF duration_type == 'days':
    base = BASE_FARE + (PRICE_PER_DAY × duration)
ELSE:
    base = BASE_FARE + (PRICE_PER_HOUR × duration)

vip_fee   = base × VIP_SURCHARGE  (if VIP)   [25%]
subtotal  = base + vip_fee
tax       = subtotal × TAX_RATE              [18% VAT]
total     = subtotal + tax



Fare Examples
3-Hour Standard Booking:
base     = 5,000 + (15,000 × 3) = 50,000 TZS
vip_fee  = 0
subtotal = 50,000 TZS
tax      = 50,000 × 0.18 = 9,000 TZS
total    = 59,000 TZS

3-Hour VIP Booking:
text
base     = 5,000 + (15,000 × 3) = 50,000 TZS
vip_fee  = 50,000 × 0.25 = 12,500 TZS
subtotal = 62,500 TZS
tax      = 62,500 × 0.18 = 11,250 TZS
total    = 73,750 TZS

2-Day Booking:
text
base     = 5,000 + (200,000 × 2) = 405,000 TZS
vip_fee  = 0
subtotal = 405,000 TZS
tax      = 405,000 × 0.18 = 72,900 TZS
total    = 477,900 TZS
Platform Commission Structure
•	Platform Fee: 10% of verified payment amount
•	Seller Payout: 90% of verified payment amount
•	Driver Earnings: 20% of booking amount (as per DriverController::getEarnings())

Key Constants Reference
Constant	Value	Used In
APP_ENV	development	Error handling
APP_NAME	DriveForHire	Emails, UI
APP_URL	http://localhost/driveforhire	Links, redirects
SESSION_LIFETIME	3600	Session expiry
MAX_LOGIN_ATTEMPTS	5	Rate limiting
LOCKOUT_DURATION	900	Rate limiting
BASE_FARE	5000	Pricing
PRICE_PER_KM	1000	Pricing
PRICE_PER_HOUR	15000	Pricing
PRICE_PER_DAY	200000	Pricing
TAX_RATE	0.18	Pricing
VIP_SURCHARGE	0.25	Pricing
PLATFORM_FEE_RATE	0.10	Escrow
MAX_FILE_SIZE	5242880	Uploads
BOOKING_PREFIX	BK	References
INVOICE_PREFIX	INV	References

Conclusion
DriveForHire version 1.0.0 provides a comprehensive executive transport management platform tailored for the Dar es Salaam market. The system implements a complete service lifecycle from booking through payment verification, service delivery, and dispute resolution, with robust security measures, notification systems, and administrative oversight capabilities.
The modular architecture supports future enhancements while maintaining clear separation of concerns across the MVC-inspired design. The platform's flexible pricing engine, multi-role user management, and comprehensive financial tracking make it suitable for deployment in similar executive transport markets.
This documentation was prepared from the DriveForHire v1.0.0 source code and supporting documentation.

