<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>TrainLink</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="TrainLink Platform" name="keywords">
    <meta content="TrainLink Platform" name="description">

    <!-- Favicon -->
    <link href="img/favicon.ico" rel="icon">

    <!-- Google Web Fonts -->
    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link
        href="https://fonts.googleapis.com/css2?family=Jost:wght@500;600;700&family=Open+Sans:wght@400;600&display=swap"
        rel="stylesheet">

    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@200&display=swap" rel="stylesheet">

    <!-- Libraries Stylesheet -->
    <link href="css/owl.carousel.min.css" rel="stylesheet">

    <!-- Customized Bootstrap Stylesheet -->
    <link href="css/style.css" rel="stylesheet">

    <!-- TrainLink Theme (design tokens, dark mode, components) -->
    <link href="css/trainlink-theme.css" rel="stylesheet">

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
            <a href="index.php" class="navbar-brand">
                <img src="img/logo.png" alt="Logo">
            </a>
            <button type="button" class="navbar-toggler" data-toggle="collapse" data-target="#navbarCollapse">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse justify-content-between px-lg-3" id="navbarCollapse">
                <div class="navbar-nav mx-auto py-0">
                    <a href="index.php" style="font-family: cairo" class="nav-item nav-link active"> Home </a>
                    <a href="about.php" style="font-family: cairo" class="nav-item nav-link"> About </a>
                    <a href="companies.php" style="font-family: cairo" class="nav-item nav-link"> Companies </a>
                    <a href="opportunities.php" style="font-family: cairo" class="nav-item nav-link"> Opportunities
                    </a>
                    <a href="contact.php" class="nav-item nav-link" style="font-family: cairo"> Contact Us </a>
                </div>
                <div class="d-flex align-items-center">
                    <button type="button" class="theme-toggle mr-3" aria-label="Switch to dark mode" aria-pressed="false">
                        <i class="fa fa-moon"></i>
                        <i class="fa fa-sun"></i>
                    </button>
                    <?php if(!isset($_SESSION['user_id'])): ?>
                    <a href="signup.php" class="btn btn-primary py-2 px-4 d-none d-lg-block"
                        style="font-family: cairo">Sign
                        Up</a>
                    <a href="signin.php" class="btn btn-primary py-2 px-4 d-none d-lg-block ml-3"
                        style="font-family: cairo">Sign
                        In</a>
                    <?php else: ?>
                    <a href="logout.php" class="btn btn-danger py-2 px-4 d-none d-lg-block"
                        style="font-family: cairo">Logout</a>
                    <?php endif; ?>
                </div>
            </div>
        </nav>
    </div>
    <!-- Navbar End -->
