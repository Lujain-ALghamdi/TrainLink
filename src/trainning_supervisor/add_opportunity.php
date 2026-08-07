<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'training_supervisor') {
    header("Location: ../signin.php");
    exit();
}
include '../database/db.php';
$supervisor_id = $_SESSION['user_id'];

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    $title = $_POST['title'];
    $desc = $_POST['desc']; 
    $target = $_POST['target']; 
    $outcomes = $_POST['outcomes'];
    $from_date = $_POST['from_date'];
    $to_date = $_POST['to_date'];
    // $duration = $_POST['duration']; 
    $req = $_POST['req'];

    if (empty($title) || empty($desc) || empty($target) || empty($outcomes) || empty($from_date) || empty($to_date) || empty($req)) {
        $message = "Please fill all required fields.";
        $messageType = "danger";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO opportunities (training_supervisor_id, title, description, requirements, goals, learning_outcomes, start_date, end_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$supervisor_id, $title, $desc, $req, $target, $outcomes, $from_date, $to_date]);
            
            header("Location: opportunities.php?added=1");
            exit();
        } catch (PDOException $e) {
            $message = "Error: " . $e->getMessage();
            $messageType = "danger";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>TrainLink</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="Free HTML Templates" name="keywords">
    <meta content="Free HTML Templates" name="description">

    <link href="img/favicon.ico" rel="icon">

    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link
        href="https://fonts.googleapis.com/css2?family=Jost:wght@500;600;700&family=Open+Sans:wght@400;600&display=swap"
        rel="stylesheet">

    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@200&display=swap" rel="stylesheet">

    <link href="../css/owl.carousel.min.css" rel="stylesheet">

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
                    <a href="opportunities.php" style="font-family: cairo" class="nav-item nav-link">Manage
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
                        return confirm("Are you sure you want to log out?");
                    }
                </script>
            </div>
        </nav>
    </div>
    <div class="jumbotron jumbotron-fluid page-header position-relative overlay-bottom" style="margin-bottom: 90px;"
        dir="ltr">
        <div class="container text-center py-5">
            <h1 class="text-white display-1">Manage Opportunities</h1>
            <div class="d-inline-flex text-white mb-5">
                <p class="m-0 text-uppercase"><a class="text-white" href="../index.php">Home</a></p>
                <i class="fa fa-angle-double-right pt-1 px-3"></i>
                <p class="m-0 text-uppercase">Add New Opportunity</p>
            </div>
        </div>
    </div>
    <div class="container-fluid px-0 py-5">
        <div class="row justify-content-center bg-image mx-0 mb-5">
            <div class="col-lg-6 py-5">
                <div class="bg-white p-5 my-5">
                    <h1 class="text-center mb-4">Add New Opportunity</h1>

                    <?php if ($message): ?>
                        <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
                            <?php echo $message; ?>
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="add_opportunity.php">
                        <div class="form-row">
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <p style="text-align: left;" dir="ltr">Opportunity Title</p>
                                    <input name="title" type="text" class="form-control bg-light border-0"
                                        placeholder="Opportunity Title" required style="padding: 30px 20px;">
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <p style="text-align: left;" dir="ltr">Specialization</p>
                                    <input name="desc" type="text" class="form-control bg-light border-0"
                                        placeholder="Specialization" required style="padding: 30px 20px;">
                                </div>
                            </div>

                            <div class="col-sm-12">
                                <div class="form-group">
                                    <p style="text-align: left;" dir="ltr">Opportunity Goal</p>
                                    <textarea name="target" class="form-control bg-light border-0" required
                                        placeholder="Opportunity Goal"
                                        style="padding: 30px 20px;height: 150px"></textarea>
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <p style="text-align: left;" dir="ltr">Learning Outcomes</p>
                                    <textarea name="outcomes" class="form-control bg-light border-0" required
                                        placeholder="Learning Outcomes"
                                        style="padding: 30px 20px;height: 150px"></textarea>
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <p style="text-align: left;" dir="ltr">From</p>
                                    <input name="from_date" type="date" class="form-control bg-light border-0" required
                                        placeholder="From" style="padding: 30px 20px;">
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <p style="text-align: left;" dir="ltr">To</p>
                                    <input name="to_date" type="date" class="form-control bg-light border-0" required
                                        placeholder="To" style="padding: 30px 20px;">
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <p style="text-align: left;" dir="ltr">Duration (e.g. 3 months)</p>
                                    <input name="duration" type="text" class="form-control bg-light border-0" required
                                        placeholder="Duration" style="padding: 30px 20px;">
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <p style="text-align: left;" dir="ltr">Requirements</p>
                                    <textarea name="req" class="form-control bg-light border-0" required
                                        placeholder="Requirements" style="padding: 30px 20px;height: 150px"></textarea>
                                </div>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="col-sm-12">
                                <button name="add" class="btn btn-primary btn-block" type="submit"
                                    style="padding: 12px 24px; font-family: 'Cairo';">Add Opportunity</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <div class="container-fluid text-white-50 border-top py-4"
        style="border-color: rgba(256, 256, 256, .1) !important;background-color: #1C4A64" dir="ltr">
        <div class="container">
            <div class="row">
                <div class="col-md-6 text-center text-md-left mb-3 mb-md-0">
                    <p class="m-0">All rights reserved &copy; <a class="text-white" href="#">TrainLink</a></p>
                </div>
            </div>
        </div>
    </div>
    <a href="#" class="btn btn-lg btn-primary rounded-0 btn-lg-square back-to-top"><i
            class="fa fa-angle-double-up"></i></a>

    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/js/bootstrap.bundle.min.js"></script>
    <script src="../js/easing.min.js"></script>
    <script src="../js/waypoints.min.js"></script>
    <script src="../js/counterup.min.js"></script>
    <script src="../js/owl.carousel.min.js"></script>

    <script src="../js/main.js"></script>
</body>

</html>
