<?php
$pageTitle = 'About JalSathi';
require_once __DIR__ . '/includes/header.php';
?>

<section class="py-5 bg-white border-bottom">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <span class="badge bg-primary-subtle text-primary-blue mb-2">Social Impact Technology</span>
                <h1 class="fw-bold mb-3">About JalSathi</h1>
                <p class="lead text-muted mb-0">
                    JalSathi ("Water Companion") is a centralized rural water governance and community support platform designed to empower villagers, Gram Panchayat administrators, and field water testers with transparent digital tools.
                </p>
            </div>
            <div class="col-lg-4 text-lg-end">
                <a href="<?= e(url('villager/submit_complaint.php')) ?>" class="btn btn-primary-blue btn-lg">Report a Water Issue</a>
            </div>
        </div>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-6">
                <div class="card card-modern p-4 h-100">
                    <h4 class="fw-bold text-primary-blue mb-3"><i class="bi bi-exclamation-triangle me-2"></i>The Rural Challenge</h4>
                    <p class="text-muted">
                        In many villages, water infrastructure failures—like broken handpump rods, leaking pipelines, or empty community tanks—go unreported for days or rely on informal verbal follow-ups. Residents lack clarity on who is responsible, while administrators lack centralized data on recurring village hotspots.
                    </p>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card card-modern p-4 h-100">
                    <h4 class="fw-bold text-secondary-green mb-3"><i class="bi bi-lightbulb me-2"></i>The JalSathi Solution</h4>
                    <p class="text-muted">
                        JalSathi provides a mobile-friendly, multilingual (English, Hindi, Marathi) portal with unique complaint IDs, visual repair timelines, OpenStreetMap-based water source mapping, and structured field water-quality screening logs—plus offline draft support for low-connectivity zones.
                    </p>
                </div>
            </div>
        </div>

        <div class="card card-modern p-4 mt-4 border-info">
            <h5 class="fw-bold text-dark mb-2"><i class="bi bi-info-circle-fill text-primary-blue me-2"></i>Transparency & Demonstration Data Notice</h5>
            <p class="text-muted mb-0">
                Sample villages, community water sources, complaints, and user accounts pre-loaded in this prototype are clearly marked as <strong>DEMO DATA</strong>. Field water-quality readings are strictly indicative and do not substitute for official government or accredited laboratory certification.
            </p>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
