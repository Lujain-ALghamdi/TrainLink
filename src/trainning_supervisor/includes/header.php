<?php
session_start();

// Check if user is logged in and is a training supervisor (company)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'training_supervisor') {
    header("Location: ../signin.php");
    exit();
}

include '../database/db.php';
$supervisor_id = $_SESSION['user_id'];

// Get the current page name for active nav link
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>TrainLink - Training Entity</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="TrainLink Platform" name="keywords">
    <meta content="TrainLink Platform" name="description">

    <link href="../img/favicon.ico" rel="icon">
    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link
        href="https://fonts.googleapis.com/css2?family=Jost:wght@500;600;700&family=Open+Sans:wght@400;600&display=swap"
        rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@200&display=swap" rel="stylesheet">
    <link href="../css/owl.carousel.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">

    <!-- TrainLink Theme (design tokens, dark mode, components) -->
    <link href="../css/trainlink-theme.css" rel="stylesheet">

    <style>
        body,
        * {
            direction: ltr !important;
            text-align: left !important;
        }
    </style>
</head>

<body>

    <!-- Navbar Start -->
    <div class="container-fluid p-0">
        <nav class="navbar navbar-expand-lg bg-white navbar-light py-3 py-lg-0 px-lg-5">
            <a href="profile.php" class="navbar-brand ml-lg-3">
                <img src="../img/logo.png" alt="TrainLink Logo">
            </a>
            <button type="button" class="navbar-toggler" data-toggle="collapse" data-target="#navbarCollapse">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse justify-content-between px-lg-3" id="navbarCollapse">
                <div class="navbar-nav mx-auto py-0">
                    <a href="profile.php" style="font-family: cairo" class="nav-item nav-link <?php echo $current_page == 'profile.php' ? 'active' : ''; ?>">Profile</a>
                    <a href="opportunities.php" style="font-family: cairo" class="nav-item nav-link <?php echo $current_page == 'opportunities.php' ? 'active' : ''; ?>">Manage Opportunities</a>
                    <a href="applications.php" style="font-family: cairo" class="nav-item nav-link <?php echo $current_page == 'applications.php' ? 'active' : ''; ?>">Student Requests</a>
                    <a href="student_performance.php" style="font-family: cairo" class="nav-item nav-link <?php echo ($current_page == 'student_performance.php' || $current_page == 'student_details.php') ? 'active' : ''; ?>">Student Performance</a>
                    <a href="visits.php" style="font-family: cairo" class="nav-item nav-link <?php echo $current_page == 'visits.php' ? 'active' : ''; ?>">Supervisor Visits</a>
                </div>

                <button type="button" class="theme-toggle mr-3" aria-label="Switch to dark mode" aria-pressed="false">
                    <i class="fa fa-moon"></i>
                    <i class="fa fa-sun"></i>
                </button>

                <form action="../logout.php" method="post" onsubmit="return confirmLogout()">
                    <button type="submit" class="btn btn-primary py-2 px-4 d-none d-lg-block"
                        style="font-family: 'Cairo'; padding: 10px 24px;">Logout</button>
                </form>
                <script>
                    function confirmLogout() {
                        return confirm("Are you sure you want to logout?");
                    }
                </script>
            </div>
        </nav>
    </div>
    <!-- Navbar End -->
