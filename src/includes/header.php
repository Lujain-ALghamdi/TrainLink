<?php
// Shared public header. Presentational only — no session/auth logic changed.
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$tl_current = basename($_SERVER['PHP_SELF'] ?? '');
if (!function_exists('tl_nav_active')) {
    function tl_nav_active($pages, $current) {
        return in_array($current, (array) $pages, true) ? 'active' : '';
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>TrainLink — University Cooperative Training Platform</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta name="description" content="TrainLink connects students, universities, academic supervisors, training companies and training supervisors on one cooperative-training platform.">
    <meta name="theme-color" content="#1C4A64">

    <link href="img/favicon.ico" rel="icon">

    <!-- Fonts: Inter (Latin UI) + Cairo (Arabic support retained) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome (existing icon system, kept for consistency) -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">

    <!-- Template base (Bootstrap 4.5.3 + template) -->
    <link href="css/owl.carousel.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">

    <!-- TrainLink design system (overrides — must load last) -->
    <link href="css/trainlink-ui.css" rel="stylesheet">
</head>

<body class="tl-page">

    <script>
        /* Progressive-enhancement flag + failsafe so scroll-reveal content
           can never stay hidden if the interactions script fails to load. */
        document.documentElement.className += ' tl-js';
        window.addEventListener('load', function () {
            setTimeout(function () {
                if (window.__tlUILoaded) return; /* interactions script handled it */
                document.querySelectorAll('[data-tl-reveal]').forEach(function (el) {
                    el.classList.add('is-visible');
                });
            }, 2000);
        });
    </script>

    <a href="#tl-main" class="sr-only sr-only-focusable" style="position:absolute;left:12px;top:12px;z-index:3000;background:#fff;padding:.6rem 1rem;border-radius:8px;">Skip to content</a>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-light tl-nav">
        <a href="index.php" class="navbar-brand" aria-label="TrainLink home">
            <img src="img/logo.png" alt="TrainLink">
        </a>
        <button type="button" class="navbar-toggler" data-toggle="collapse" data-target="#tlNavbar"
            aria-controls="tlNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse justify-content-between" id="tlNavbar">
            <div class="navbar-nav mx-lg-auto">
                <a href="index.php" class="nav-item nav-link <?php echo tl_nav_active('index.php', $tl_current); ?>">Home</a>
                <a href="about.php" class="nav-item nav-link <?php echo tl_nav_active('about.php', $tl_current); ?>">About</a>
                <a href="companies.php" class="nav-item nav-link <?php echo tl_nav_active('companies.php', $tl_current); ?>">Training Entities</a>
                <a href="opportunities.php" class="nav-item nav-link <?php echo tl_nav_active(['opportunities.php','opportunity_detail.php'], $tl_current); ?>">Opportunities</a>
                <a href="contact.php" class="nav-item nav-link <?php echo tl_nav_active('contact.php', $tl_current); ?>">Contact</a>
            </div>
            <div class="tl-nav-actions">
                <?php if (!isset($_SESSION['user_id'])): ?>
                    <a href="signin.php" class="tl-btn tl-btn--ghost tl-btn--sm">Sign In</a>
                    <a href="signup.php" class="tl-btn tl-btn--primary tl-btn--sm">
                        Register Entity <i class="fa fa-arrow-right tl-btn-arrow" aria-hidden="true"></i>
                    </a>
                <?php else: ?>
                    <?php
                    $tl_dash = 'index.php';
                    switch ($_SESSION['role'] ?? '') {
                        case 'student': $tl_dash = 'student/index.php'; break;
                        case 'training_supervisor': $tl_dash = 'trainning_supervisor/index.php'; break;
                        case 'academic_supervisor': $tl_dash = 'academic_supervisor/index.php'; break;
                        case 'university_admin': $tl_dash = 'university/index.php'; break;
                    }
                    ?>
                    <a href="<?php echo $tl_dash; ?>" class="tl-btn tl-btn--outline tl-btn--sm">
                        <i class="fa fa-th-large" aria-hidden="true"></i> Dashboard
                    </a>
                    <a href="logout.php" class="tl-btn tl-btn--ghost tl-btn--sm">Logout</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <main id="tl-main">
