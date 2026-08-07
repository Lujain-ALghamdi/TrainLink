<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'training_supervisor') {
    header("Location: ../signin.php");
    exit();
}
include '../database/db.php';
$supervisor_id = $_SESSION['user_id'];

// Handle closing an opportunity
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['close_opportunity_id'])) {
    $close_id = $_POST['close_opportunity_id'];
    $stmt = $pdo->prepare("UPDATE opportunities SET status = 'closed' WHERE id = ? AND training_supervisor_id = ?");
    $stmt->execute([$close_id, $supervisor_id]);
    header("Location: opportunities.php?closed=1");
    exit();
}

// Fetch opportunities
$stmt = $pdo->prepare("SELECT * FROM opportunities WHERE training_supervisor_id = ? ORDER BY created_at DESC");
$stmt->execute([$supervisor_id]);
$opportunities = $stmt->fetchAll();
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
    <link href="../css/owl.carousel.min.css" rel="stylesheet">

    <!-- Customized Bootstrap Stylesheet -->
    <link href="../css/style.css" rel="stylesheet">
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
            <a href="../index.php" class="navbar-brand ml-lg-3">
                <h1 class="m-0 text-uppercase" style="font-family: cairo;color: #1D4231">
                    TrainLink
                </h1>
            </a>
            <button type="button" class="navbar-toggler" data-toggle="collapse" data-target="#navbarCollapse">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse justify-content-between px-lg-3" id="navbarCollapse">
                <div class="navbar-nav mx-auto py-0">
                    <a href="profile.php" style="font-family: cairo" class="nav-item nav-link">Profile</a>
                    <a href="opportunities.php" style="font-family: cairo" class="nav-item nav-link active">Manage
                        Opportunities</a>
                    <a href="applications.php" style="font-family: cairo" class="nav-item nav-link">Student
                        Requests</a>
                    <a href="student_performance.php" style="font-family: cairo" class="nav-item nav-link">Student
                        Performance</a>
                    <a href="visits.php" style="font-family: cairo" class="nav-item nav-link">Supervisor Visits</a>
                </div>

                <form action="../logout.php" method="post" onsubmit="return confirmLogout()">
                    <button type="submit" class="btn btn-primary py-2 px-4 d-none d-lg-block"
                        style="font-family: cairo">Logout</button>
                </form>
                <script>
                    function confirmLogout() {
                        return confirm("Are you sure you want to logout?");
                    }
                </script>
            </div>
        </nav>
    </div>
    <!--Navbar End -->

    <!-- Header Start -->
    <div class="jumbotron jumbotron-fluid page-header position-relative overlay-bottom" style="margin-bottom: 90px;"
        dir="rtl">
        <div class="container text-center py-5">
            <h1 class="text-white display-1">Manage Opportunities</h1>
            <div class="d-inline-flex text-white mb-5">
                <p class="m-0 text-uppercase"><a class="text-white" href="../index.php">Home</a></p>
                <i class="fa fa-angle-double-right pt-1 px-3"></i>
                <p class="m-0 text-uppercase">Manage Opportunities</p>
            </div>
        </div>
    </div>
    <!-- Header End -->


    <!-- Category Start -->
    <div class="container-fluid py-5" dir="rtl">
        <div class="container pt-5 pb-3">
            <div class="row">
                <div class="col-lg-3">
                    <div class="text-center mb-5">
                        <h5 class="text-primary text-uppercase mb-3" style="letter-spacing: 5px;">Manage Opportunities
                        </h5>
                    </div>
                </div>
                <div class="col-lg-7">
                    <?php if (isset($_GET['closed'])): ?>
                        <div class="alert alert-success mt-2" dir="ltr">Opportunity closed successfully.</div>
                    <?php endif; ?>
                    <?php if (isset($_GET['added'])): ?>
                        <div class="alert alert-success mt-2" dir="ltr">Opportunity added successfully.</div>
                    <?php endif; ?>
                </div>
                <div class="col-lg-2">
                    <a style="background-color: #53B687; border: 1px solid #53B687; color: #FFF; padding: 10px 20px; font-family: 'Cairo';"
                        class="btn btn-primary" href="add_opportunity.php"><i class="fa fa-plus"></i> Add New
                        Opportunity</a>
                </div>
            </div>
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table user-table no-wrap" dir="ltr">
                            <thead>
                                <tr>
                                    <th class="border-top-0">#</th>
                                    <th class="border-top-0">Title</th>
                                    <th class="border-top-0">Specialization</th>
                                    <th class="border-top-0">Training Goal</th>
                                    <th class="border-top-0">Learning Outcomes</th>
                                    <th class="border-top-0">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($opportunities) > 0): ?>
                                    <?php $i = 1; foreach ($opportunities as $opp): ?>
                                    <tr id="oppo-<?php echo $opp['id']; ?>">
                                        <td><?php echo $i++; ?></td>
                                        <td><?php echo htmlspecialchars($opp['title']); ?></td>
                                        <td><?php echo htmlspecialchars($opp['description']); ?></td>
                                        <td><?php echo nl2br(htmlspecialchars($opp['goals'])); ?></td>
                                        <td>
                                            <?php echo nl2br(htmlspecialchars($opp['learning_outcomes'])); ?>
                                        </td>
                                        <td>
                                            <?php if ($opp['status'] !== 'closed'): ?>
                                            <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to close this training opportunity?');">
                                                <input type="hidden" name="close_opportunity_id" value="<?php echo $opp['id']; ?>">
                                                <button type="submit"
                                                    style="background-color: red; border: 1px solid red; color: #FFF; padding: 10px 20px; font-family: 'Cairo';"
                                                    class="btn btn-danger"><i class="fa fa-trash"></i> Close</button>
                                            </form>
                                            <?php else: ?>
                                                <span class="badge badge-secondary" style="padding:10px;">Closed</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center">No opportunities found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Category End -->

    <div class="container-fluid text-white-50 border-top py-4"
        style="border-color: rgba(256, 256, 256, .1) !important;background-color: #1C4A64" dir="rtl">
        <div class="container">
            <div class="row">
                <div class="col-md-6 text-center text-md-left mb-3 mb-md-0">
                    <p class="m-0" dir="ltr">All rights reserved &copy; <a class="text-white" href="#">TrainLink</a></p>
                </div>
            </div>
        </div>
    </div>
    <!-- Footer End -->

    <!-- Back to Top -->
    <a href="#" class="btn btn-lg btn-primary rounded-0 btn-lg-square back-to-top"><i
            class="fa fa-angle-double-up"></i></a>

    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/js/bootstrap.bundle.min.js"></script>
    <script src="../js/easing.min.js"></script>
    <script src="../js/waypoints.min.js"></script>
    <script src="../js/counterup.min.js"></script>
    <script src="../js/owl.carousel.min.js"></script>

    <!-- Template Javascript -->
    <script src="../js/main.js"></script>
</body>

</html>
