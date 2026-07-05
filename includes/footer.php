<!-- ── Footer ───────────────────────────────────────────────────────────────── -->
<footer class="dfh-footer mt-5">
    <div class="footer-main py-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="footer-brand mb-3">
                        <i class="fa-solid fa-car-side fa-2x text-warning me-2"></i>
                        <span class="fw-bold fs-4">Drive<span class="text-warning">ForHire</span></span>
                    </div>
                    <p class="text-muted small">Premier executive transport management system serving government institutions, NGOs, corporates, and VIP clients across Dar es Salaam.</p>
                    <div class="d-flex gap-3 mt-3">
                        <a href="#" class="social-icon"><i class="fa-brands fa-facebook-f"></i></a>
                        <a href="#" class="social-icon"><i class="fa-brands fa-twitter"></i></a>
                        <a href="#" class="social-icon"><i class="fa-brands fa-linkedin-in"></i></a>
                        <a href="#" class="social-icon"><i class="fa-brands fa-instagram"></i></a>
                        <a href="#" class="social-icon"><i class="fa-brands fa-whatsapp"></i></a>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4">
                    <h6 class="text-warning fw-semibold mb-3">Services</h6>
                    <ul class="footer-links">
                        <li><a href="<?= APP_URL ?>/#services">Driver Only</a></li>
                        <li><a href="<?= APP_URL ?>/#services">Vehicle Only</a></li>
                        <li><a href="<?= APP_URL ?>/#services">Driver + Vehicle</a></li>
                        <li><a href="<?= APP_URL ?>/#services">VIP Transport</a></li>
                        <li><a href="<?= APP_URL ?>/#services">Airport Transfer</a></li>
                        <li><a href="<?= APP_URL ?>/#services">Corporate Fleet</a></li>
                    </ul>
                </div>
                <div class="col-lg-2 col-md-4">
                    <h6 class="text-warning fw-semibold mb-3">Quick Links</h6>
                    <ul class="footer-links">
                        <li><a href="<?= APP_URL ?>/auth/register.php">Register</a></li>
                        <li><a href="<?= APP_URL ?>/auth/login.php">Login</a></li>
                        <li><a href="<?= APP_URL ?>/auth/driver-register.php">Become a Driver</a></li>
                        <li><a href="<?= APP_URL ?>/#fleet">Our Fleet</a></li>
                        <li><a href="<?= APP_URL ?>/#how-it-works">How It Works</a></li>
                        <li><a href="<?= APP_URL ?>/#contact">Contact Us</a></li>
                    </ul>
                </div>
                <div class="col-lg-4 col-md-4">
                    <h6 class="text-warning fw-semibold mb-3">Contact Us</h6>
                    <ul class="footer-contact">
                        <li><i class="fa-solid fa-location-dot text-warning me-2"></i>Plot 42, Masaki, Dar es Salaam, Tanzania</li>
                        <li><i class="fa-solid fa-phone text-warning me-2"></i><a href="tel:+255700000000">+255 700 000 000</a></li>
                        <li><i class="fa-solid fa-envelope text-warning me-2"></i><a href="mailto:info@driveforhire.co.tz">info@driveforhire.co.tz</a></li>
                        <li><i class="fa-solid fa-clock text-warning me-2"></i>24/7 Support Available</li>
                    </ul>
                    <div class="mt-3">
                        <small class="text-muted">Newsletter:</small>
                        <form class="d-flex gap-2 mt-1" onsubmit="return false;">
                            <input type="email" class="form-control form-control-sm bg-dark border-secondary text-white" placeholder="your@email.com">
                            <button class="btn btn-warning btn-sm text-dark fw-semibold" type="submit">Sub</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="footer-bottom py-3">
        <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="text-muted small">© <?= date('Y') ?> DriveForHire Executive Transport. All rights reserved.</span>
            <div class="d-flex gap-3">
                <a href="#" class="text-muted small text-decoration-none hover-warning">Privacy Policy</a>
                <a href="#" class="text-muted small text-decoration-none hover-warning">Terms of Service</a>
                <a href="#" class="text-muted small text-decoration-none hover-warning">Sitemap</a>
            </div>
        </div>
    </div>
</footer>

<!-- Bootstrap JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<!-- Main JS -->
<script src="<?= APP_URL ?>/assets/js/main.js"></script>
<script src="<?= APP_URL ?>/assets/js/notifications.js"></script>

<script>
// Mark notifications read
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.notif-item').forEach(el => {
        el.addEventListener('click', function(e) {
            const id = this.dataset.id;
            if(id) fetch(`<?= APP_URL ?>/api/notifications.php?action=mark_read&id=${id}`);
            this.classList.remove('bg-light');
        });
    });
    const markAll = document.getElementById('markAllRead');
    if(markAll) markAll.addEventListener('click', e => {
        e.preventDefault();
        fetch('<?= APP_URL ?>/api/notifications.php?action=mark_all');
        document.querySelectorAll('.notif-item').forEach(el => el.classList.remove('bg-light'));
    });
});
</script>
</body>
</html>
