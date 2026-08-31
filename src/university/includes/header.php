<?php
session_start();
include '../database/db.php';

// Check if user is logged in and has university_admin role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'university_admin') {
    header("Location: ../signin.php");
    exit();
}

$page_title = isset($page_title) ? $page_title : "TrainLink - University Admin";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title><?php echo $page_title; ?></title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    
    <!-- Google Web Fonts -->
    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@500;600;700&family=Open+Sans:wght@400;600&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">

    <!-- Customized Bootstrap Stylesheet -->
    <link href="../css/style.css" rel="stylesheet">

    <!-- TrainLink Theme (design tokens, dark mode, components) -->
    <link href="../css/trainlink-theme.css" rel="stylesheet">
    <style>
        body, * {
            font-family: 'Open Sans', sans-serif;
        }
        h1, h2, h3, h4, .navbar-brand {
            font-family: 'Jost', sans-serif;
        }
        [style*="Cairo"] {
            font-family: 'Cairo', sans-serif !important;
        }
    </style>
</head>
<body>
    <!-- Navbar Start -->
    <div class="container-fluid p-0">
        <nav class="navbar navbar-expand-lg bg-white navbar-light py-3 py-lg-0 px-lg-5">
            <a href="students.php" class="navbar-brand ml-lg-3">
                <img src="../img/logo.png" alt="TrainLink Logo" style="height: 50px;">
            </a>
            <button type="button" class="navbar-toggler" data-toggle="collapse" data-target="#navbarCollapse">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse justify-content-between px-lg-3" id="navbarCollapse">
                <div class="navbar-nav mx-auto py-0">
                    <a href="students.php" class="nav-item nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'students.php' ? 'active' : ''; ?>">Students</a>
                    <a href="companies.php" class="nav-item nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'companies.php' ? 'active' : ''; ?>">Companies</a>
                    <a href="student_tracking.php" class="nav-item nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'student_tracking.php' ? 'active' : ''; ?>">Tracking</a>
                    <a href="student_synchronization.php" class="nav-item nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'student_synchronization.php' ? 'active' : ''; ?>">Synchronization</a>
                    <a href="statistics_reports.php" class="nav-item nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'statistics_reports.php' ? 'active' : ''; ?>">Reports</a>
                    <a href="view_ratings.php" class="nav-item nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'view_ratings.php' ? 'active' : ''; ?>">Ratings</a>
                </div>
                <button type="button" class="theme-toggle mr-3" aria-label="Switch to dark mode" aria-pressed="false">
                    <i class="fa fa-moon"></i>
                    <i class="fa fa-sun"></i>
                </button>
                <form action="../logout.php" method="post" onsubmit="return confirm('Are you sure you want to log out?')">
                    <button type="submit" class="btn btn-primary py-2 px-4 d-none d-lg-block" style="font-family: Cairo">Logout</button>
                </form>
            </div>
        </nav>
    </div>
    <!-- Navbar End -->
