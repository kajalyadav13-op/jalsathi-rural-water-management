<?php
/**
 * Shared Responsive Header & Navigation - JalSathi
 * Optional variables before including:
 *   $pageTitle (string)
 *   $useLeaflet (bool)
 *   $useChartJs (bool)
 */
require_once __DIR__ . '/init.php';

$pageTitle  = $pageTitle ?? __('app_name');
$useLeaflet = $useLeaflet ?? false;
$useChartJs = $useChartJs ?? false;

$user = current_user();
$pdoHdr = Database::getConnection();
$unreadCount = ($user && $pdoHdr) ? get_unread_notification_count($pdoHdr, (int) $user['id']) : 0;
$recentNotifs = ($user && $pdoHdr) ? get_unread_notifications($pdoHdr, (int) $user['id'], 5) : [];

$currentScript = basename($_SERVER['PHP_SELF'] ?? '');
$currentUri = $_SERVER['REQUEST_URI'] ?? '';

function lang_switch_url(string $code): string
{
    $params = $_GET;
    $params['lang'] = $code;
    $path = strtok($_SERVER['REQUEST_URI'] ?? '', '?') ?: url('index.php');
    return $path . '?' . http_build_query($params);
}
?>
<!DOCTYPE html>
<html lang="<?= e($_SESSION['lang'] ?? 'en') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#1565C0">
    <meta name="description" content="JalSathi - Rural Water Management & Community Support Platform">
    <title><?= e($pageTitle) ?> | <?= e(__('app_name')) ?></title>

    <link rel="manifest" href="<?= e(url('manifest.json')) ?>">
    <link rel="icon" type="image/svg+xml" href="<?= e(url('assets/images/logo.svg')) ?>">

    <!-- Google Fonts: Inter & Poppins -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 & Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <?php if ($useLeaflet): ?>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <?php endif; ?>

    <link rel="stylesheet" href="<?= e(url('assets/css/style.css?v=3')) ?>">

    <script>
        (function () {
            try {
                var savedTheme = localStorage.getItem('jalsathi_theme') || 'light';
                document.documentElement.setAttribute('data-bs-theme', savedTheme === 'dark' ? 'dark' : 'light');
            } catch (e) {}
        })();
        window.JALSATHI_CONFIG = {
            baseUrl: <?= json_encode(BASE_URL) ?>,
            csrfToken: <?= json_encode(csrf_token()) ?>,
            isLoggedIn: <?= json_encode(is_logged_in()) ?>,
            userRole: <?= json_encode(current_role()) ?>,
            lang: <?= json_encode($_SESSION['lang'] ?? 'en') ?>,
            i18n: {
                online: <?= json_encode(__('status_online')) ?>,
                offline: <?= json_encode(__('status_offline')) ?>,
                savedOffline: <?= json_encode(__('msg_saved_offline')) ?>,
                themeDark: <?= json_encode(__('theme_dark')) ?>,
                themeLight: <?= json_encode(__('theme_light')) ?>
            }
        };
    </script>
</head>
<body class="bg-light-canvas d-flex flex-column min-vh-100">

<!-- Top Connectivity & Accessibility Bar -->
<div class="top-utility-bar py-1 px-3 text-white small d-flex flex-wrap justify-content-between align-items-center gap-2" style="position: relative; z-index: 1050;">
    <div class="d-flex align-items-center gap-3">
        <span><i class="bi bi-droplet-fill me-1"></i> <?= e(__('tagline')) ?></span>
    </div>
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <span id="networkStatusBadge" class="badge rounded-pill bg-success-subtle text-success-emphasis border border-success-subtle">
            <i class="bi bi-wifi me-1"></i> <span id="networkStatusText"><?= e(__('status_online')) ?></span>
        </span>
        <button type="button" id="themeToggleBtn" class="btn btn-sm btn-outline-light py-0 px-2" aria-label="Toggle Dark or Light Mode">
            <i class="bi bi-moon-stars me-1" id="themeToggleIcon"></i>
            <span id="themeToggleText"><?= e(__('theme_dark')) ?></span>
        </button>
        <div class="dropdown">
            <button class="btn btn-sm btn-outline-light py-0 px-2 dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Select Language">
                <i class="bi bi-translate me-1"></i>
                <?php
                    echo match ($_SESSION['lang'] ?? 'en') {
                        'hi' => 'हिन्दी',
                        'mr' => 'मराठी',
                        default => 'English',
                    };
                ?>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="z-index: 1060;">
                <li><a class="dropdown-item <?= ($_SESSION['lang'] ?? 'en') === 'en' ? 'active' : '' ?>" href="<?= e(lang_switch_url('en')) ?>">English</a></li>
                <li><a class="dropdown-item <?= ($_SESSION['lang'] ?? 'en') === 'hi' ? 'active' : '' ?>" href="<?= e(lang_switch_url('hi')) ?>">हिन्दी (Hindi)</a></li>
                <li><a class="dropdown-item <?= ($_SESSION['lang'] ?? 'en') === 'mr' ? 'active' : '' ?>" href="<?= e(lang_switch_url('mr')) ?>">मराठी (Marathi)</a></li>
            </ul>
        </div>
    </div>
</div>

<!-- Main Navbar -->
<nav class="navbar navbar-expand-lg bg-body border-bottom sticky-top shadow-xs">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2 fw-bold text-primary-blue" href="<?= e(url('index.php')) ?>">
            <img src="<?= e(url('assets/images/logo.svg')) ?>" alt="JalSathi Logo" width="36" height="36">
            <span class="brand-wordmark">Jal<span class="text-secondary-green">Sathi</span></span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3 gap-lg-1">
                <li class="nav-item">
                    <a class="nav-link <?= $currentScript === 'index.php' ? 'active fw-semibold' : '' ?>" href="<?= e(url('index.php')) ?>"><?= e(__('nav_home')) ?></a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentScript === 'about.php' ? 'active fw-semibold' : '' ?>" href="<?= e(url('about.php')) ?>"><?= e(__('nav_about')) ?></a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentScript === 'how_it_works.php' ? 'active fw-semibold' : '' ?>" href="<?= e(url('how_it_works.php')) ?>"><?= e(__('nav_services')) ?></a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentScript === 'water_sources.php' ? 'active fw-semibold' : '' ?>" href="<?= e(url('water_sources.php')) ?>"><?= e(__('nav_sources')) ?></a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentScript === 'water_quality.php' ? 'active fw-semibold' : '' ?>" href="<?= e(url('water_quality.php')) ?>"><?= e(__('nav_quality')) ?></a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentScript === 'track_complaint.php' ? 'active fw-semibold' : '' ?>" href="<?= e(url('villager/track_complaint.php')) ?>"><?= e(__('nav_track')) ?></a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentScript === 'contact.php' ? 'active fw-semibold' : '' ?>" href="<?= e(url('contact.php')) ?>"><?= e(__('nav_contact')) ?></a>
                </li>
            </ul>

            <div class="d-flex align-items-center gap-2 flex-wrap">
                <?php if ($user): ?>
                    <!-- Notifications Dropdown -->
                    <div class="dropdown">
                        <button class="btn btn-light border position-relative" type="button" data-bs-toggle="dropdown" aria-label="Notifications">
                            <i class="bi bi-bell"></i>
                            <?php if ($unreadCount > 0): ?>
                                <span id="notifBadgeCount" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                    <?= $unreadCount ?>
                                </span>
                            <?php endif; ?>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end shadow p-0 notification-dropdown">
                            <div class="px-3 py-2 border-bottom d-flex justify-content-between align-items-center bg-light">
                                <strong class="small">Notifications</strong>
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" id="markAllNotifsRead">Mark all read</button>
                            </div>
                            <div class="list-group list-group-flush">
                                <?php if (empty($recentNotifs)): ?>
                                    <div class="p-3 text-center text-muted small">No notifications yet.</div>
                                <?php else: ?>
                                    <?php foreach ($recentNotifs as $nf): ?>
                                        <div class="list-group-item <?= (int)$nf['is_read'] === 0 ? 'bg-primary-subtle bg-opacity-25' : '' ?>">
                                            <div class="fw-semibold small"><?= e($nf['title']) ?></div>
                                            <div class="text-muted xsmall"><?= e($nf['message']) ?></div>
                                            <div class="text-muted xsmall mt-1"><?= e(date('d M Y, H:i', strtotime($nf['created_at']))) ?></div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- User Menu -->
                    <div class="dropdown">
                        <button class="btn btn-primary-blue dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle"></i>
                            <span class="d-none d-md-inline"><?= e(explode(' ', $user['full_name'])[0]) ?></span>
                            <span class="badge bg-light text-primary-blue text-uppercase"><?= e($user['role']) ?></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="z-index: 1060;">
                            <li>
                                <a class="dropdown-item" href="<?= e(url(dashboard_path_for_role($user['role']))) ?>">
                                    <i class="bi bi-speedometer2 me-2"></i><?= e(__('nav_dashboard')) ?>
                                </a>
                            </li>
                            <?php if ($user['role'] === 'villager'): ?>
                                <li><a class="dropdown-item" href="<?= e(url('villager/submit_complaint.php')) ?>"><i class="bi bi-plus-circle me-2"></i><?= e(__('btn_submit_complaint')) ?></a></li>
                                <li><a class="dropdown-item" href="<?= e(url('villager/my_complaints.php')) ?>"><i class="bi bi-list-check me-2"></i><?= e(__('nav_my_complaints')) ?></a></li>
                            <?php elseif ($user['role'] === 'admin'): ?>
                                <li><a class="dropdown-item" href="<?= e(url('admin/manage_complaints.php')) ?>"><i class="bi bi-clipboard-check me-2"></i><?= e(__('nav_manage_complaints')) ?></a></li>
                                <li><a class="dropdown-item" href="<?= e(url('admin/manage_sources.php')) ?>"><i class="bi bi-geo-alt me-2"></i><?= e(__('nav_manage_sources')) ?></a></li>
                                <li><a class="dropdown-item" href="<?= e(url('admin/reports.php')) ?>"><i class="bi bi-bar-chart-line me-2"></i><?= e(__('nav_reports')) ?></a></li>
                            <?php elseif ($user['role'] === 'tester'): ?>
                                <li><a class="dropdown-item" href="<?= e(url('tester/add_test.php')) ?>"><i class="bi bi-eyedropper me-2"></i><?= e(__('nav_record_test')) ?></a></li>
                            <?php endif; ?>
                            <li><a class="dropdown-item" href="<?= e(url('profile.php')) ?>"><i class="bi bi-person-gear me-2"></i><?= e(__('nav_profile')) ?></a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form action="<?= e(url('auth/logout.php')) ?>" method="POST" class="m-0">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="dropdown-item text-danger">
                                        <i class="bi bi-box-arrow-right me-2"></i><?= e(__('nav_logout')) ?>
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a href="<?= e(url('auth/login.php')) ?>" class="btn btn-outline-primary-blue"><?= e(__('nav_login')) ?></a>
                    <a href="<?= e(url('auth/register.php')) ?>" class="btn btn-secondary-green"><?= e(__('nav_register')) ?></a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<!-- Offline Pending Queue Banner (Managed via JS) -->
<div id="offlineSyncBanner" class="alert alert-warning rounded-0 mb-0 py-2 d-none">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <i class="bi bi-cloud-arrow-up me-1"></i>
            <span id="offlineSyncMessage">You have pending offline complaint drafts stored locally on this device.</span>
        </div>
        <button type="button" id="syncOfflineQueueBtn" class="btn btn-sm btn-dark">
            <i class="bi bi-arrow-repeat me-1"></i> <?= e(__('btn_sync_now')) ?>
        </button>
    </div>
</div>

<!-- Flash Messages -->
<?php $flashes = get_flashes(); ?>
<?php if (!empty($flashes)): ?>
<div class="container mt-3">
    <?php foreach ($flashes as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show shadow-xs" role="alert">
            <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<main class="flex-grow-1">
