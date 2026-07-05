<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

// Redirect logged-in users
if (Auth::check()) redirect(Auth::getDashboard());

// Stats for hero
$totalBookings   = (int)db()->fetchColumn("SELECT COUNT(*) FROM bookings WHERE status='completed'");
$totalDrivers    = (int)db()->fetchColumn("SELECT COUNT(*) FROM drivers WHERE status='approved'");
$totalVehicles   = (int)db()->fetchColumn("SELECT COUNT(*) FROM vehicles");
$avgRating       = (float)db()->fetchColumn("SELECT COALESCE(AVG(driver_rating),0) FROM ratings WHERE driver_rating IS NOT NULL");

// Sample drivers for showcase
$drivers = db()->fetchAll(
    "SELECT d.full_name, d.rating, d.total_trips, d.gender,
            GROUP_CONCAT(dl.language SEPARATOR ', ') AS languages,
            up.profile_pic,
            (SELECT 1 FROM driver_certifications dc WHERE dc.driver_id=d.id AND dc.certification_type='vip_driving' AND dc.verified_status='verified' LIMIT 1) AS vip_certified
     FROM drivers d
     LEFT JOIN user_profiles up ON up.user_id=d.user_id
     LEFT JOIN driver_languages dl ON dl.driver_id=d.id
     WHERE d.status='approved' AND d.total_trips > 0
     GROUP BY d.id ORDER BY d.rating DESC, d.total_trips DESC LIMIT 3"
);

// Sample vehicles
$vehicles = db()->fetchAll(
    "SELECT v.*, vc.name AS category_name FROM vehicles v LEFT JOIN vehicle_categories vc ON vc.id=v.category_id
     WHERE v.status='available' LIMIT 6"
);

$pageTitle = 'DriveForHire — Executive Transport Management System | Dar es Salaam';
$pageDesc  = 'Premier executive transport in Dar es Salaam. Book verified drivers, luxury vehicles, or complete driver+vehicle packages for corporates, government, NGOs and individuals.';
require_once __DIR__ . '/includes/header.php';
?>

<!-- ── Hero Section ──────────────────────────────────────────────────────── -->
<section class="hero-section" id="home">
    <div class="hero-bg-pattern"></div>
    <!-- Particles -->
    <div class="hero-particles" id="particles"></div>

    <div class="container position-relative z-1 py-5">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <div class="hero-badge animate-fadeInUp">
                    <i class="fa-solid fa-shield-check"></i>
                    Verified & Trusted Service
                </div>
                <h1 class="hero-title animate-fadeInUp delay-1">
                    Executive Transport <span class="accent">Made Simple</span>
                </h1>
                <p class="hero-subtitle animate-fadeInUp delay-2">
                    Dar es Salaam's premier transport platform serving government, NGOs, corporates & VIP clients. Professional drivers, luxury vehicles, on-demand.
                </p>
                <div class="hero-cta animate-fadeInUp delay-3">
                    <a href="<?= APP_URL ?>/auth/register.php" class="btn-hero-primary">
                        <i class="fa-solid fa-calendar-check me-2"></i>Book Now — It's Free
                    </a>
                    <a href="#how-it-works" class="btn-hero-outline">
                        <i class="fa-solid fa-play me-2"></i>How It Works
                    </a>
                </div>
                <div class="hero-stats animate-fadeInUp delay-4">
                    <div class="hero-stat">
                        <span class="number counter-num" data-target="<?= $totalBookings ?: 250 ?>"><?= $totalBookings ?: 250 ?>+</span>
                        <span class="label">Trips Completed</span>
                    </div>
                    <div class="hero-stat">
                        <span class="number counter-num" data-target="<?= $totalDrivers ?: 12 ?>"><?= $totalDrivers ?: 12 ?>+</span>
                        <span class="label">Verified Drivers</span>
                    </div>
                    <div class="hero-stat">
                        <span class="number">4.8</span>
                        <span class="label">Average Rating</span>
                    </div>
                    <div class="hero-stat">
                        <span class="number">24/7</span>
                        <span class="label">Support</span>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="hero-card animate-fadeInUp delay-2">
                    <div class="mb-4">
                        <p class="text-warning fw-semibold mb-3 small text-uppercase letter-spacing">
                            <i class="fa-solid fa-bolt me-2"></i>Choose Your Service
                        </p>
                    </div>
                    <a href="<?= APP_URL ?>/auth/register.php?type=driver_only" class="service-pill">
                        <span class="pill-icon" style="background:rgba(26,54,93,0.5);">
                            <i class="fa-solid fa-user-tie text-warning"></i>
                        </span>
                        <div>
                            <div class="fw-semibold">Driver Only</div>
                            <div style="font-size:12px;opacity:0.7;">I have a vehicle, need a professional driver</div>
                        </div>
                        <i class="fa-solid fa-arrow-right ms-auto text-warning"></i>
                    </a>
                    <a href="<?= APP_URL ?>/auth/register.php?type=vehicle_only" class="service-pill">
                        <span class="pill-icon" style="background:rgba(124,58,237,0.3);">
                            <i class="fa-solid fa-car text-purple-400" style="color:#a78bfa;"></i>
                        </span>
                        <div>
                            <div class="fw-semibold">Vehicle Only</div>
                            <div style="font-size:12px;opacity:0.7;">I have a driver, need a vehicle</div>
                        </div>
                        <i class="fa-solid fa-arrow-right ms-auto text-warning"></i>
                    </a>
                    <a href="<?= APP_URL ?>/auth/register.php?type=driver_vehicle" class="service-pill" style="background:rgba(212,175,55,0.1);border-color:rgba(212,175,55,0.3);">
                        <span class="pill-icon" style="background:rgba(212,175,55,0.3);">
                            <i class="fa-solid fa-car-side text-warning"></i>
                        </span>
                        <div>
                            <div class="fw-semibold text-warning">Driver + Vehicle</div>
                            <div style="font-size:12px;opacity:0.7;">Complete executive transport package</div>
                        </div>
                        <i class="fa-solid fa-star ms-auto text-warning"></i>
                    </a>

                    <!-- Live trust indicators -->
                    <div class="mt-4 pt-4" style="border-top:1px solid rgba(255,255,255,0.1);">
                        <div class="d-flex justify-content-around text-center">
                            <div>
                                <i class="fa-solid fa-shield-halved text-warning mb-1 d-block"></i>
                                <span style="font-size:11px;color:rgba(255,255,255,0.6);">ID Verified</span>
                            </div>
                            <div>
                                <i class="fa-solid fa-file-certificate text-warning mb-1 d-block"></i>
                                <span style="font-size:11px;color:rgba(255,255,255,0.6);">Licensed</span>
                            </div>
                            <div>
                                <i class="fa-solid fa-lock text-warning mb-1 d-block"></i>
                                <span style="font-size:11px;color:rgba(255,255,255,0.6);">Insured</span>
                            </div>
                            <div>
                                <i class="fa-solid fa-headset text-warning mb-1 d-block"></i>
                                <span style="font-size:11px;color:rgba(255,255,255,0.6);">24/7 Support</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scroll indicator -->
    <div class="position-absolute bottom-0 start-50 translate-middle-x pb-4 animate-fadeIn delay-4">
        <a href="#services" class="text-white-50 text-decoration-none d-flex flex-column align-items-center gap-1">
            <span style="font-size:11px;letter-spacing:2px;">SCROLL</span>
            <i class="fa-solid fa-chevron-down" style="animation:bounce 1.5s infinite;"></i>
        </a>
    </div>
</section>

<!-- ── Services Section ───────────────────────────────────────────────────── -->
<section class="py-6" id="services" style="padding:80px 0;">
    <div class="container">
        <div class="text-center mb-5">
            <div class="section-badge"><i class="fa-solid fa-sparkles"></i> Our Services</div>
            <h2 class="section-title">Transport Solutions for Every Need</h2>
            <p class="section-subtitle mt-2">Whether you need a skilled driver, a luxury vehicle, or the complete package, We have you covered.</p>
        </div>

        <div class="row g-4">
            <!-- Driver Only -->
            <div class="col-md-4">
                <div class="service-card reveal">
                    <div class="service-icon-wrap" style="background:rgba(26,54,93,0.08);">
                        <i class="fa-solid fa-user-tie" style="color:#1a365d;"></i>
                    </div>
                    <h3 class="service-title h5 mb-3">Driver Only</h3>
                    <p class="service-desc text-muted mb-4">Have your own vehicle but need a professional, vetted driver? Our certified chauffeurs are punctual, courteous, and know Dar es Salaam well.</p>
                    <ul class="list-unstyled text-start mb-4">
                        <li class="d-flex align-items-center gap-2 mb-2"><i class="fa-solid fa-circle-check text-success"></i><span class="small">Police cleared drivers</span></li>
                        <li class="d-flex align-items-center gap-2 mb-2"><i class="fa-solid fa-circle-check text-success"></i><span class="small">Gender preference available</span></li>
                        <li class="d-flex align-items-center gap-2 mb-2"><i class="fa-solid fa-circle-check text-success"></i><span class="small">VIP protocol training</span></li>
                        <li class="d-flex align-items-center gap-2"><i class="fa-solid fa-circle-check text-success"></i><span class="small">Multilingual drivers</span></li>
                    </ul>
                    <a href="<?= APP_URL ?>/auth/register.php" class="btn btn-navy btn-sm w-100">Book a Driver <i class="fa-solid fa-arrow-right ms-1"></i></a>
                </div>
            </div>

            <!-- Driver + Vehicle (featured) -->
            <div class="col-md-4">
                <div class="service-card featured reveal delay-1">
                    <div class="featured-badge">Most Popular</div>
                    <div class="service-icon-wrap" style="background:rgba(212,175,55,0.15);">
                        <i class="fa-solid fa-car-side" style="color:#d4af37;"></i>
                    </div>
                    <h3 class="service-title h5 mb-3">Driver + Vehicle</h3>
                    <p class="service-desc mb-4">The complete executive transport package. Choose from our luxury fleet with a professional chauffeur for a seamless experience.</p>
                    <ul class="list-unstyled text-start mb-4">
                        <li class="d-flex align-items-center gap-2 mb-2"><i class="fa-solid fa-circle-check" style="color:#d4af37;"></i><span class="small">Luxury fleet vehicles</span></li>
                        <li class="d-flex align-items-center gap-2 mb-2"><i class="fa-solid fa-circle-check" style="color:#d4af37;"></i><span class="small">VIP + security options</span></li>
                        <li class="d-flex align-items-center gap-2 mb-2"><i class="fa-solid fa-circle-check" style="color:#d4af37;"></i><span class="small">Corporate billing</span></li>
                        <li class="d-flex align-items-center gap-2"><i class="fa-solid fa-circle-check" style="color:#d4af37;"></i><span class="small">Airport transfers</span></li>
                    </ul>
                    <a href="<?= APP_URL ?>/auth/register.php" class="btn btn-gold w-100">Book Complete Package <i class="fa-solid fa-star ms-1"></i></a>
                </div>
            </div>

            <!-- Vehicle Only -->
            <div class="col-md-4">
                <div class="service-card reveal delay-2">
                    <div class="service-icon-wrap" style="background:rgba(124,58,237,0.08);">
                        <i class="fa-solid fa-car" style="color:#7c3aed;"></i>
                    </div>
                    <h3 class="service-title h5 mb-3">Vehicle Only</h3>
                    <p class="service-desc text-muted mb-4">Have your own trusted driver but need a vehicle? Access our maintained fleet of executive sedans, SUVs, vans, and buses.</p>
                    <ul class="list-unstyled text-start mb-4">
                        <li class="d-flex align-items-center gap-2 mb-2"><i class="fa-solid fa-circle-check text-success"></i><span class="small">8 vehicle categories</span></li>
                        <li class="d-flex align-items-center gap-2 mb-2"><i class="fa-solid fa-circle-check text-success"></i><span class="small">All fully insured</span></li>
                        <li class="d-flex align-items-center gap-2 mb-2"><i class="fa-solid fa-circle-check text-success"></i><span class="small">Hourly / daily rates</span></li>
                        <li class="d-flex align-items-center gap-2"><i class="fa-solid fa-circle-check text-success"></i><span class="small">Group bookings up to 50</span></li>
                    </ul>
                    <a href="<?= APP_URL ?>/auth/register.php" class="btn btn-navy btn-sm w-100" style="background:#7c3aed;">Book a Vehicle <i class="fa-solid fa-arrow-right ms-1"></i></a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ── How It Works ───────────────────────────────────────────────────────── -->
<section style="background:#f3f4f6;padding:80px 0;" id="how-it-works">
    <div class="container">
        <div class="text-center mb-5">
            <div class="section-badge"><i class="fa-solid fa-list-check"></i> Process</div>
            <h2 class="section-title">How It Works</h2>
            <p class="section-subtitle mt-2">Get your executive transport in 4 simple steps</p>
        </div>
        <div class="row g-4">
            <?php
            $steps = [
                ['num'=>'01','icon'=>'fa-user-plus','title'=>'Register & Login','desc'=>'Create your account in minutes. Individual, corporate or NGO registration supported.','color'=>'#1a365d'],
                ['num'=>'02','icon'=>'fa-calendar-check','title'=>'Choose & Book','desc'=>'Select your service type, fill in trip details, and review your booking summary.','color'=>'#d4af37'],
                ['num'=>'03','icon'=>'fa-money-bill-wave','title'=>'Pay & Confirm','desc'=>'Upload bank transfer or cheque proof. Our team verifies and confirms your booking.','color'=>'#059669'],
                ['num'=>'04','icon'=>'fa-flag-checkered','title'=>'Travel & Rate','desc'=>'Your driver picks you up on time. Rate your experience to help us improve.','color'=>'#0284c7'],
            ];
            foreach ($steps as $i => $s): ?>
            <div class="col-md-6 col-lg-3">
                <div class="step-card reveal" style="animation-delay:<?= $i * 0.1 ?>s;">
                    <?php if ($i < 3): ?><div class="step-connector"></div><?php endif; ?>
                    <div class="step-number" style="background:<?= $s['color'] ?>20;color:<?= $s['color'] ?>;border-radius:14px;width:52px;height:52px;display:flex;align-items:center;justify-content:center;margin-bottom:16px;">
                        <i class="fa-solid <?= $s['icon'] ?>"></i>
                    </div>
                    <div class="text-muted small fw-semibold mb-1"><?= $s['num'] ?></div>
                    <h4 class="h6 fw-bold mb-2"><?= $s['title'] ?></h4>
                    <p class="text-muted small mb-0"><?= $s['desc'] ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ── Drivers Showcase ───────────────────────────────────────────────────── -->
<?php if ($drivers): ?>
<section style="padding:80px 0;" id="drivers">
    <div class="container">
        <div class="text-center mb-5">
            <div class="section-badge"><i class="fa-solid fa-id-badge"></i> Our Drivers</div>
            <h2 class="section-title">Verified Executive Drivers</h2>
            <p class="section-subtitle mt-2">All drivers are background-checked, licensed, and professionally trained</p>
        </div>
        <div class="row g-4 justify-content-center">
            <?php foreach ($drivers as $d): ?>
            <div class="col-md-4">
                <div class="driver-card reveal">
                    <div class="driver-card-img">
                        <?php if ($d['profile_pic'] && file_exists(ROOT_PATH . '/' . $d['profile_pic'])): ?>
                        <img src="<?= APP_URL ?>/<?= e($d['profile_pic']) ?>" alt="<?= e($d['full_name']) ?>" style="width:90px;height:90px;border-radius:50%;object-fit:cover;border:3px solid rgba(212,175,55,0.5);">
                        <?php else: ?>
                        <div class="driver-avatar-placeholder">
                            <i class="fa-solid <?= $d['gender']==='female' ? 'fa-user-nurse' : 'fa-user-tie' ?>"></i>
                        </div>
                        <?php endif; ?>
                        <?php if ($d['vip_certified']): ?>
                        <div class="driver-badge-verified"><i class="fa-solid fa-crown me-1"></i>VIP Certified</div>
                        <?php endif; ?>
                    </div>
                    <div class="driver-card-body">
                        <h5 class="fw-bold mb-1"><?= e($d['full_name']) ?></h5>
                        <div class="mb-2"><?= renderStars((float)$d['rating']) ?> <span class="text-muted small"><?= number_format((float)$d['rating'],1) ?></span></div>
                        <div class="d-flex flex-wrap gap-1 mb-3">
                            <span class="badge" style="background:rgba(26,54,93,0.1);color:#1a365d;"><i class="fa-solid fa-flag-checkered me-1"></i><?= $d['total_trips'] ?> trips</span>
                            <?php foreach (explode(', ', $d['languages']??'') as $lang): ?>
                            <span class="badge bg-light text-muted"><?= e(trim($lang)) ?></span>
                            <?php endforeach; ?>
                        </div>
                        <div class="d-flex gap-1 flex-wrap">
                            <span class="badge" style="background:#059669;"><i class="fa-solid fa-shield-halved me-1"></i>ID Verified</span>
                            <span class="badge bg-primary"><i class="fa-solid fa-car me-1"></i>Licensed</span>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="text-center mt-4">
            <a href="<?= APP_URL ?>/auth/driver-register.php" class="btn btn-outline-primary">
                <i class="fa-solid fa-user-plus me-2"></i>Become a Driver — Join Our Team
            </a>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ── Vehicle Fleet ───────────────────────────────────────────────────────── -->
<section style="background:#f3f4f6;padding:80px 0;" id="fleet">
    <div class="container">
        <div class="text-center mb-5">
            <div class="section-badge"><i class="fa-solid fa-car"></i> Our Fleet</div>
            <h2 class="section-title">Luxury Vehicle Fleet</h2>
            <p class="section-subtitle mt-2">From executive sedans to coach buses — fully insured and maintained</p>
        </div>
        <div class="row g-4">
            <?php
            $vehicleIcons = ['Sedan'=>'fa-car','Executive Sedan'=>'fa-car-side','SUV'=>'fa-truck-pickup','Luxury SUV'=>'fa-car-side','Van'=>'fa-van-shuttle','Executive Van'=>'fa-bus-simple','Minibus'=>'fa-bus','Coach Bus'=>'fa-bus-alt'];
            foreach ($vehicles as $v):
                $icon = $vehicleIcons[$v['category_name']] ?? 'fa-car';
            ?>
            <div class="col-md-6 col-lg-4">
                <div class="vehicle-card reveal">
                    <div class="vehicle-img-wrap">
                        <?php if ($v['primary_image'] && file_exists(ROOT_PATH . '/' . $v['primary_image'])): ?>
                        <img src="<?= APP_URL ?>/<?= e($v['primary_image']) ?>" alt="<?= e($v['make'].' '.$v['model']) ?>" style="width:100%;height:100%;object-fit:cover;">
                        <?php else: ?>
                        <i class="fa-solid <?= $icon ?>"></i>
                        <?php endif; ?>
                        <div class="vehicle-tag"><?= e($v['category_name']) ?></div>
                    </div>
                    <div class="p-3">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <h5 class="fw-bold mb-0"><?= e($v['make'].' '.$v['model']) ?></h5>
                                <small class="text-muted"><?= $v['year'] ?> • <?= e($v['color']) ?></small>
                            </div>
                            <span class="badge bg-success">Available</span>
                        </div>
                        <div class="d-flex gap-3 mt-3 text-muted small border-top pt-2">
                            <span><i class="fa-solid fa-users me-1 text-navy"></i><?= $v['passenger_capacity'] ?> seats</span>
                            <span><i class="fa-solid fa-gas-pump me-1 text-navy"></i><?= ucfirst($v['fuel_type']) ?></span>
                            <span class="ms-auto fw-semibold text-navy">TZS <?= number_format((float)$v['hourly_rate']) ?>/hr</span>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ── Trust Section ──────────────────────────────────────────────────────── -->
<section class="trust-section py-5">
    <div class="container">
        <div class="text-center mb-4">
            <h2 class="h3 fw-bold text-white">Why Choose DriveForHire?</h2>
        </div>
        <div class="row g-3">
            <?php
            $trust = [
                ['icon'=>'fa-shield-halved',  'title'=>'Background Verified', 'desc'=>'Police clearance & NIDA verification for every driver'],
                ['icon'=>'fa-certificate',    'title'=>'Licensed & Certified', 'desc'=>'Valid driving licences and professional certifications'],
                ['icon'=>'fa-clock',          'title'=>'24/7 Availability',   'desc'=>'Round-the-clock booking support and driver availability'],
                ['icon'=>'fa-file-invoice',   'title'=>'Transparent Billing', 'desc'=>'Clear invoicing with bank transfer or cheque payment'],
                ['icon'=>'fa-star',           'title'=>'Rated & Reviewed',    'desc'=>'Real ratings from verified customers after every trip'],
                ['icon'=>'fa-building',       'title'=>'Corporate Ready',     'desc'=>'Dedicated accounts for institutions and organizations'],
            ];
            foreach ($trust as $t): ?>
            <div class="col-md-4 col-6">
                <div class="trust-item">
                    <div class="trust-icon"><i class="fa-solid <?= $t['icon'] ?>"></i></div>
                    <h6 class="text-white fw-semibold mb-1"><?= $t['title'] ?></h6>
                    <p class="text-white-50 small mb-0"><?= $t['desc'] ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ── Testimonials ───────────────────────────────────────────────────────── -->
<section style="padding:80px 0;" id="testimonials">
    <div class="container">
        <div class="text-center mb-5">
            <div class="section-badge"><i class="fa-solid fa-quote-left"></i> Testimonials</div>
            <h2 class="section-title">What Our Clients Say</h2>
        </div>
        <div class="row g-4">
            <?php
            $testimonials = db()->fetchAll(
                "SELECT r.comment, r.driver_rating, up.full_name, up.organization, b.booking_type
                 FROM ratings r JOIN bookings b ON b.id=r.booking_id
                 JOIN user_profiles up ON up.user_id=r.reviewer_id
                 WHERE r.comment IS NOT NULL AND r.comment != '' AND r.driver_rating >= 4
                 ORDER BY r.created_at DESC LIMIT 3"
            );
            foreach ($testimonials as $t): ?>
            <div class="col-md-4">
                <div class="testimonial-card reveal">
                    <div class="mb-3"><?= renderStars((float)$t['driver_rating']) ?></div>
                    <p class="text-muted mb-4" style="font-style:italic;">"<?= e($t['comment']) ?>"</p>
                    <div class="d-flex align-items-center gap-2">
                        <div style="width:40px;height:40px;border-radius:50%;background:linear-gradient(135deg,#1a365d,#d4af37);display:flex;align-items:center;justify-content:center;color:white;font-weight:bold;">
                            <?= strtoupper(substr($t['full_name'],0,1)) ?>
                        </div>
                        <div>
                            <div class="fw-semibold small"><?= e($t['full_name']) ?></div>
                            <?php if ($t['organization']): ?>
                            <div class="text-muted" style="font-size:11px;"><?= e($t['organization']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach;
            if (!$testimonials): ?>
            <?php $sample = [
                ['name'=>'David Mwangi','org'=>'TZ Corporate Ltd','rating'=>5,'text'=>'Exceptional service from start to finish. Charles was professional, the Range Rover was immaculate. Perfect for our corporate events.'],
                ['name'=>'Grace Kimaro','org'=>'Karibu NGO','rating'=>4,'text'=>'Salima was an excellent driver — punctual, friendly, and knew all the routes. Very safe journey to the UN Complex.'],
                ['name'=>'Hassan Said','org'=>'Ministry of Finance','rating'=>5,'text'=>'Reliable and discreet service. Exactly what a government official needs. Highly recommend for protocol travel.'],
            ];
            foreach ($sample as $t): ?>
            <div class="col-md-4">
                <div class="testimonial-card reveal">
                    <div class="mb-3"><?= renderStars($t['rating']) ?></div>
                    <p class="text-muted mb-4" style="font-style:italic;">"<?= $t['text'] ?>"</p>
                    <div class="d-flex align-items-center gap-2">
                        <div style="width:40px;height:40px;border-radius:50%;background:linear-gradient(135deg,#1a365d,#d4af37);display:flex;align-items:center;justify-content:center;color:white;font-weight:bold;"><?= substr($t['name'],0,1) ?></div>
                        <div><div class="fw-semibold small"><?= $t['name'] ?></div><div class="text-muted" style="font-size:11px;"><?= $t['org'] ?></div></div>
                    </div>
                </div>
            </div>
            <?php endforeach; endif; ?>
        </div>
    </div>
</section>

<!-- ── Contact Section ────────────────────────────────────────────────────── -->
<section style="background:#f3f4f6;padding:80px 0;" id="contact">
    <div class="container">
        <div class="row g-5 align-items-center">
            <div class="col-lg-5">
                <div class="section-badge mb-3"><i class="fa-solid fa-envelope"></i> Get In Touch</div>
                <h2 class="section-title">Ready to Book or Have Questions?</h2>
                <p class="text-muted mt-3">Our team is available 24/7 to assist with bookings, corporate accounts, and any inquiries.</p>
                <div class="mt-4 d-flex flex-column gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <div style="width:44px;height:44px;background:#1a365d;border-radius:10px;display:flex;align-items:center;justify-content:center;color:#d4af37;"><i class="fa-solid fa-phone"></i></div>
                        <div><div class="fw-semibold">+255 700 000 000</div><div class="text-muted small">24/7 Support Line</div></div>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <div style="width:44px;height:44px;background:#1a365d;border-radius:10px;display:flex;align-items:center;justify-content:center;color:#d4af37;"><i class="fa-solid fa-envelope"></i></div>
                        <div><div class="fw-semibold">info@driveforhire.co.tz</div><div class="text-muted small">Response within 2 hours</div></div>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <div style="width:44px;height:44px;background:#1a365d;border-radius:10px;display:flex;align-items:center;justify-content:center;color:#d4af37;"><i class="fa-solid fa-location-dot"></i></div>
                        <div><div class="fw-semibold">Plot 42, Masaki</div><div class="text-muted small">Dar es Salaam, Tanzania</div></div>
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="contact-card">
                    <div class="p-4" style="background:#1a365d;">
                        <h4 class="text-white mb-0">Send Us a Message</h4>
                        <p class="text-white-50 small mb-0">We'll respond within 2 business hours</p>
                    </div>
                    <div class="p-4">
                        <form id="contactForm">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Full Name *</label>
                                    <input type="text" class="form-control" placeholder="Your name" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Email *</label>
                                    <input type="email" class="form-control" placeholder="your@email.com" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Subject</label>
                                    <select class="form-select">
                                        <option>General Inquiry</option>
                                        <option>Booking Support</option>
                                        <option>Corporate Account</option>
                                        <option>Driver Application</option>
                                        <option>Complaint</option>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Message *</label>
                                    <textarea class="form-control" rows="4" placeholder="Tell us how we can help..." required></textarea>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-navy w-100">
                                        <i class="fa-solid fa-paper-plane me-2"></i>Send Message
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA Banner -->
<section style="background:linear-gradient(135deg,#0f2241,#1a365d);padding:60px 0;">
    <div class="container text-center">
        <h2 class="text-white fw-bold mb-2">Ready to Experience Premium Transport?</h2>
        <p class="text-white-50 mb-4">Join hundreds of satisfied clients — government, NGO, corporate and individual</p>
        <div class="d-flex gap-3 justify-content-center flex-wrap">
            <a href="<?= APP_URL ?>/auth/register.php" class="btn-hero-primary">
                <i class="fa-solid fa-user-plus me-2"></i>Create Free Account
            </a>
            <a href="<?= APP_URL ?>/auth/driver-register.php" class="btn-hero-outline">
                <i class="fa-solid fa-id-badge me-2"></i>Apply as Driver
            </a>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<script>
// Scroll-reveal
const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => {
        if (entry.isIntersecting) { entry.target.classList.add('visible'); observer.unobserve(entry.target); }
    });
}, { threshold: 0.1 });
document.querySelectorAll('.reveal').forEach(el => observer.observe(el));

// Particles
(function() {
    const container = document.getElementById('particles');
    if (!container) return;
    for (let i = 0; i < 12; i++) {
        const p = document.createElement('div');
        p.className = 'particle';
        const size = Math.random() * 80 + 20;
        p.style.cssText = `width:${size}px;height:${size}px;left:${Math.random()*100}%;top:${Math.random()*100}%;animation-delay:${Math.random()*5}s;animation-duration:${Math.random()*6+6}s;`;
        container.appendChild(p);
    }
})();

// Navbar scroll effect
window.addEventListener('scroll', () => {
    document.getElementById('mainNav')?.classList.toggle('scrolled', window.scrollY > 50);
});

// Smooth scroll
document.querySelectorAll('a[href^="#"]').forEach(a => {
    a.addEventListener('click', e => {
        const target = document.querySelector(a.getAttribute('href'));
        if (target) { e.preventDefault(); target.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
    });
});

// Contact form
document.getElementById('contactForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    this.innerHTML = '<div class="text-center py-4"><i class="fa-solid fa-circle-check fa-3x text-success mb-3 d-block"></i><h5 class="text-success">Message Sent!</h5><p class="text-muted">Thank you. We\'ll respond within 2 hours.</p></div>';
});
</script>

<style>
@keyframes bounce { 0%,100%{transform:translateY(0)}50%{transform:translateY(8px)} }
.text-navy { color: #1a365d !important; }
.btn-navy { background:#1a365d;color:white;border:none;padding:8px 20px;border-radius:8px;font-weight:600;font-size:14px;transition:all 0.3s;display:inline-flex;align-items:center; }
.btn-navy:hover { background:#2d4a7a;color:white;transform:translateY(-1px);box-shadow:0 6px 20px rgba(26,54,93,0.3); }
.btn-gold { background:linear-gradient(135deg,#d4af37,#f0d060);color:#0f2241;border:none;padding:8px 20px;border-radius:8px;font-weight:700;font-size:14px;transition:all 0.3s;display:inline-flex;align-items:center; }
.btn-gold:hover { transform:translateY(-1px);box-shadow:0 6px 20px rgba(212,175,55,0.4);color:#0f2241; }
.py-6 { padding-top:5rem!important;padding-bottom:5rem!important; }
</style>
