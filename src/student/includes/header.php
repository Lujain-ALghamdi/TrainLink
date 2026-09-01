<?php
session_start();
include '../database/db.php';

// Check if user is logged in and is a student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../signin.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get the current page name for active nav link
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>TrainLink</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="Free HTML Templates" name="keywords">
    <meta content="Free HTML Templates" name="description">

    <!-- Favicon -->
    <link href="../img/favicon.ico" rel="icon">

    <!-- Google Web Fonts -->
    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@500;600;700&family=Open+Sans:wght@400;600&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@200&display=swap" rel="stylesheet">

    <!-- Libraries Stylesheet -->
    <link href="../css/owl.carousel.min.css" rel="stylesheet">

    <!-- Customized Bootstrap Stylesheet -->
    <link href="../css/style.css" rel="stylesheet">

    <!-- TrainLink Theme (design tokens, dark mode, components) -->
    <link href="../css/trainlink-theme.css" rel="stylesheet">
    <style>
        .rating {
            display: inline-block;
            position: relative;
            height: 50px;
            line-height: 50px;
            font-size: 50px;
            color: #000
        }

        .rating label {
            position: absolute;
            top: 0;
            left: 0;
            height: 100%;
            cursor: pointer;
        }

        .rating label:last-child {
            position: static;
        }

        .rating label:nth-child(1) { z-index: 5; }
        .rating label:nth-child(2) { z-index: 4; }
        .rating label:nth-child(3) { z-index: 3; }
        .rating label:nth-child(4) { z-index: 2; }
        .rating label:nth-child(5) { z-index: 1; }

        .rating label input {
            position: absolute;
            top: 0;
            left: 0;
            opacity: 0;
        }

        .rating label .icon {
            float: left;
            color: transparent;
        }

        .rating label:last-child .icon {
            color: #000;
        }

        .rating:not(:hover) label input:checked~.icon,
        .rating:hover label:hover input~.icon {
            color: #2563EB;
        }

        .rating label input:focus:not(:checked)~.icon:last-child {
            color: #000;
            text-shadow: 0 0 5px #09f;
        }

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
            <a href="index.php" class="navbar-brand ml-lg-3">
                <img src="../img/logo.png" alt="Logo">
            </a>
            <button type="button" class="navbar-toggler" data-toggle="collapse" data-target="#navbarCollapse">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse justify-content-between px-lg-3" id="navbarCollapse">
                <div class="navbar-nav mx-auto py-0">
                    <a class="nav-item nav-link <?php echo $current_page == 'index.php' ? 'active' : ''; ?>" style="font-family: cairo" href="index.php">Home</a>
                    <a href="profile.php" style="font-family: cairo" class="nav-item nav-link <?php echo $current_page == 'profile.php' ? 'active' : ''; ?>">Profile</a>
                    <a href="requests.php" style="font-family: cairo" class="nav-item nav-link <?php echo $current_page == 'requests.php' ? 'active' : ''; ?>">Requests</a>
                    <a href="companies.php" style="font-family: cairo" class="nav-item nav-link <?php echo $current_page == 'companies.php' ? 'active' : ''; ?>">Companies</a>
                    <a href="opportunities.php" style="font-family: cairo" class="nav-item nav-link <?php echo ($current_page == 'opportunities.php' || $current_page == 'opportunity_detail.php') ? 'active' : ''; ?>">Opportunities</a>
                    <a href="upload_report.php" style="font-family: cairo" class="nav-item nav-link <?php echo $current_page == 'upload_report.php' ? 'active' : ''; ?>">Reports</a>
                    <a href="schedule.php" style="font-family: cairo" class="nav-item nav-link <?php echo $current_page == 'schedule.php' ? 'active' : ''; ?>">Schedule</a>
                    <a href="ratings.php" style="font-family: cairo" class="nav-item nav-link <?php echo $current_page == 'ratings.php' ? 'active' : ''; ?>">Ratings</a>
                </div>

                <?php
                // Fetch unread notifications count
                $stmt_notif = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
                $stmt_notif->execute([$user_id]);
                $unread_count = $stmt_notif->fetchColumn();
                ?>
                <div class="nav-item dropdown" style="margin-left: 100px" dir="rtl">
                    <a href="notifications.php" class="nav-link dropdown-toggle <?php echo $current_page == 'notifications.php' ? 'active' : ''; ?>" style="font-family: cairo">
                        <span class="position-relative">
                            <i style="font-size: 24px" class="fa fa-bell"></i>
                            <?php if ($unread_count > 0): ?>
                                <span class="position-absolute badge rounded-circle bg-danger" 
                                      style="top: -12px; right: -12px; padding: 3px 6px; font-size: 10px; color: white; border: 2px solid white;">
                                    <?php echo $unread_count; ?>
                                </span>
                            <?php endif; ?>
                        </span>
                    </a>
                </div>

                <button type="button" class="theme-toggle mr-3" aria-label="Switch to dark mode" aria-pressed="false">
                    <i class="fa fa-moon"></i>
                    <i class="fa fa-sun"></i>
                </button>

                <form action="../logout.php" method="post" onsubmit="return confirmLogout()">
                    <button type="submit" class="btn btn-primary py-2 px-4 d-none d-lg-block" style="font-family: cairo">
                        Logout
                    </button>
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
