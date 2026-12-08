</main>

<footer class="footer-section bg-dark text-light pt-5 pb-4 mt-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <img src="<?= e(url('assets/images/logo.svg')) ?>" alt="JalSathi" width="32" height="32">
                    <h5 class="mb-0 fw-bold text-white">JalSathi</h5>
                </div>
                <p class="text-light-muted small mb-3">
                    <?= e(__('tagline')) ?> Empowering rural communities with transparent grievance tracking, local water source mapping, and indicative water-quality monitoring.
                </p>
                <span class="badge bg-info-subtle text-info-emphasis">PWA Offline Drafts Enabled</span>
            </div>

            <div class="col-6 col-lg-2">
                <h6 class="fw-semibold text-white mb-3">Platform</h6>
                <ul class="list-unstyled small footer-links">
                    <li><a href="<?= e(url('index.php')) ?>"><?= e(__('nav_home')) ?></a></li>
                    <li><a href="<?= e(url('about.php')) ?>"><?= e(__('nav_about')) ?></a></li>
                    <li><a href="<?= e(url('how_it_works.php')) ?>"><?= e(__('nav_services')) ?></a></li>
                    <li><a href="<?= e(url('water_sources.php')) ?>"><?= e(__('nav_sources')) ?></a></li>
                    <li><a href="<?= e(url('water_quality.php')) ?>"><?= e(__('nav_quality')) ?></a></li>
                </ul>
            </div>

            <div class="col-6 col-lg-3">
                <h6 class="fw-semibold text-white mb-3">Citizen Services</h6>
                <ul class="list-unstyled small footer-links">
                    <li><a href="<?= e(url('villager/submit_complaint.php')) ?>"><?= e(__('btn_report_problem')) ?></a></li>
                    <li><a href="<?= e(url('villager/track_complaint.php')) ?>"><?= e(__('nav_track')) ?></a></li>
                    <li><a href="<?= e(url('auth/register.php')) ?>"><?= e(__('nav_register')) ?></a></li>
                    <li><a href="<?= e(url('auth/login.php')) ?>"><?= e(__('nav_login')) ?></a></li>
                    <li><a href="<?= e(url('contact.php')) ?>"><?= e(__('nav_contact')) ?></a></li>
                </ul>
            </div>

            <div class="col-lg-3">
                <h6 class="fw-semibold text-white mb-3">Support & Environment</h6>
                <p class="small text-light-muted mb-2">
                    <i class="bi bi-envelope me-2"></i><?= e(SUPPORT_EMAIL) ?>
                </p>
                <p class="small text-light-muted mb-2">
                    <i class="bi bi-telephone me-2"></i><?= e(SUPPORT_PHONE) ?>
                </p>
                <?php if (APP_ENV === 'local'): ?>
                <p class="small text-light-muted mb-0">
                    <i class="bi bi-shield-check me-2"></i><a href="<?= e(url('setup.php')) ?>" class="text-info text-decoration-none">System Setup Check</a>
                </p>
                <?php endif; ?>
            </div>
        </div>

        <hr class="border-secondary my-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center small text-light-muted gap-2">
            <div>&copy; <?= date('Y') ?> JalSathi Rural Water Management Platform. Built for Rural Community Impact.</div>
            <?php if (APP_ENV === 'local'): ?>
                <div>Note: Sample villages, sources & accounts are clearly labeled as <strong>DEMO DATA</strong>.</div>
            <?php endif; ?>
        </div>
    </div>
</footer>

<!-- Global Toast Container -->
<div class="toast-container position-fixed bottom-0 end-0 p-3" id="globalToastContainer"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if ($useLeaflet): ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<?php endif; ?>
<?php if ($useChartJs): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<?php endif; ?>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
