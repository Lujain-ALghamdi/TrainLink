<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'training_supervisor') {
    header("Location: ../signin.php");
    exit();
}
include '../database/db.php';
$supervisor_id = $_SESSION['user_id'];

// Handle Accept Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accept_request_id'])) {
    $app_id = $_POST['accept_request_id'];
    
    // Fetch student_id and opportunity_title before update
    $stmt = $pdo->prepare("
        SELECT app.student_id, o.title as opportunity_title 
        FROM applications app 
        JOIN opportunities o ON app.opportunity_id = o.id 
        WHERE app.id = ? AND o.training_supervisor_id = ?
    ");
    $stmt->execute([$app_id, $supervisor_id]);
    $app_info = $stmt->fetch();

    if ($app_info) {
        $stmt = $pdo->prepare("
            UPDATE applications 
            SET status = 'accepted' 
            WHERE id = ?
        ");
        $stmt->execute([$app_id]);

        // Create notification for the student
        $notif_stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, title, message, link) 
            VALUES (?, ?, ?, ?)
        ");
        $title = "Application Accepted";
        $message = "Congratulations! Your application for '" . $app_info['opportunity_title'] . "' has been accepted.";
        $link = "requests.php"; // Assuming student can see their requests here
        $notif_stmt->execute([$app_info['student_id'], $title, $message, $link]);

        header("Location: applications.php?msg=accepted");
        exit();
    }
}

// Handle Reject Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reject_request_id']) && isset($_POST['reason'])) {
    $app_id = $_POST['reject_request_id'];
    $reason = $_POST['reason'];

    // Fetch student_id and opportunity_title before update
    $stmt = $pdo->prepare("
        SELECT app.student_id, o.title as opportunity_title 
        FROM applications app 
        JOIN opportunities o ON app.opportunity_id = o.id 
        WHERE app.id = ? AND o.training_supervisor_id = ?
    ");
    $stmt->execute([$app_id, $supervisor_id]);
    $app_info = $stmt->fetch();

    if ($app_info) {
        $stmt = $pdo->prepare("
            UPDATE applications 
            SET status = 'rejected', notes = ? 
            WHERE id = ?
        ");
        $stmt->execute([$reason, $app_id]);

        // Create notification for the student
        $notif_stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, title, message, link) 
            VALUES (?, ?, ?, ?)
        ");
        $title = "Application Rejected";
        $message = "We regret to inform you that your application for '" . $app_info['opportunity_title'] . "' has been rejected. Reason: " . $reason;
        $link = "requests.php";
        $notif_stmt->execute([$app_info['student_id'], $title, $message, $link]);

        header("Location: applications.php?msg=rejected");
        exit();
    }
}

// Fetch Applications
$stmt = $pdo->prepare("
    SELECT app.id as application_id, app.status, app.notes as rejection_reason, 
           s.user_id as student_id, u.full_name as student_name, u.email as student_email,
           o.title as opportunity_title, s.gpa, s.specialization, s.cv_file_path
    FROM applications app 
    JOIN students s ON app.student_id = s.user_id 
    JOIN users u ON s.user_id = u.id 
    JOIN opportunities o ON app.opportunity_id = o.id 
    WHERE o.training_supervisor_id = ? 
    ORDER BY app.applied_at DESC
");
$stmt->execute([$supervisor_id]);
$all_applications = $stmt->fetchAll();

$new_requests = [];
$accepted_requests = [];
$rejected_requests = [];

foreach ($all_applications as $app) {
    if ($app['status'] === 'pending') {
        $new_requests[] = $app;
    } elseif ($app['status'] === 'accepted') {
        $accepted_requests[] = $app;
    } elseif ($app['status'] === 'rejected') {
        $rejected_requests[] = $app;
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
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@500;600;700&family=Open+Sans:wght@400;600&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@200&display=swap" rel="stylesheet">
    <link href="../css/owl.carousel.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
    <style>
        body, * {
            direction: ltr !important;
            text-align: left !important;
        }
        .nav-tabs .nav-link {
            color: #1D4231;
            font-family: 'Cairo', sans-serif;
            font-weight: 600;
        }
        .nav-tabs .nav-link.active {
            color: #53B687;
            border-color: #dee2e6 #dee2e6 #fff;
        }
    </style>
</head>

<body>

    <div class="container-fluid p-0">
        <nav class="navbar navbar-expand-lg bg-white navbar-light py-3 py-lg-0 px-lg-5">
            <a href="../index.php" class="navbar-brand ml-lg-3">
                <h1 class="m-0 text-uppercase" style="font-family: cairo;color: #1D4231">TrainLink</h1>
            </a>
            <button type="button" class="navbar-toggler" data-toggle="collapse" data-target="#navbarCollapse">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse justify-content-between px-lg-3" id="navbarCollapse">
                <div class="navbar-nav mx-auto py-0">
                    <a href="profile.php" style="font-family: cairo" class="nav-item nav-link">Profile</a>
                    <a href="opportunities.php" style="font-family: cairo" class="nav-item nav-link">Manage Opportunities</a>
                    <a href="applications.php" style="font-family: cairo" class="nav-item nav-link active">Student Requests</a>
                    <a href="student_performance.php" style="font-family: cairo" class="nav-item nav-link">Student Performance</a>
                    <a href="visits.php" style="font-family: cairo" class="nav-item nav-link">Supervisor Visits</a>
                </div>
                <form action="../logout.php" method="post" onsubmit="return confirmLogout()">
                    <button type="submit" class="btn btn-primary py-2 px-4 d-none d-lg-block" style="font-family: cairo">Logout</button>
                </form>
                <script>
                    function confirmLogout() {
                        return confirm("Are you sure you want to logout?");
                    }
                </script>
            </div>
        </nav>
    </div>

    <!-- Header Start -->
    <div class="jumbotron jumbotron-fluid page-header position-relative overlay-bottom" style="margin-bottom: 90px;" dir="ltr">
        <div class="container text-center py-5">
            <h1 class="text-white display-1">Student Requests</h1>
            <div class="d-inline-flex text-white mb-5">
                <p class="m-0 text-uppercase"><a class="text-white" href="../index.php">Home</a></p>
                <i class="fa fa-angle-double-right pt-1 px-3"></i>
                <p class="m-0 text-uppercase">Student Requests</p>
            </div>
        </div>
    </div>
    <!-- Header End -->

    <!-- Applications Tabs Start -->
    <div class="container-fluid py-5" dir="ltr">
        <div class="container pt-5 pb-3">
            <div class="text-center mb-5">
                <h5 class="text-primary text-uppercase mb-3" style="letter-spacing: 5px;">Manage Requests</h5>
                <?php if (isset($_GET['msg']) && $_GET['msg'] === 'accepted'): ?>
                    <div class="alert alert-success mt-3">Request accepted successfully!</div>
                <?php elseif (isset($_GET['msg']) && $_GET['msg'] === 'rejected'): ?>
                    <div class="alert alert-danger mt-3">Request rejected successfully!</div>
                <?php endif; ?>
            </div>

            <ul class="nav nav-tabs mb-4" id="myTab" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active" id="new-tab" data-toggle="tab" href="#new" role="tab" aria-controls="new" aria-selected="true">New Requests (<?php echo count($new_requests); ?>)</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="accepted-tab" data-toggle="tab" href="#accepted" role="tab" aria-controls="accepted" aria-selected="false">Accepted Requests (<?php echo count($accepted_requests); ?>)</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="rejected-tab" data-toggle="tab" href="#rejected" role="tab" aria-controls="rejected" aria-selected="false">Rejected Requests (<?php echo count($rejected_requests); ?>)</a>
                </li>
            </ul>

            <div class="tab-content" id="myTabContent">
                <!-- New Requests Tab -->
                <div class="tab-pane fade show active" id="new" role="tabpanel" aria-labelledby="new-tab">
                    <div class="card">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table user-table no-wrap">
                                    <thead>
                                        <tr>
                                            <th class="border-top-0">#</th>
                                            <th class="border-top-0">Student Name</th>
                                            <th class="border-top-0">Email</th>
                                            <th class="border-top-0">Specialization</th>
                                            <th class="border-top-0">GPA</th>
                                            <th class="border-top-0">CV</th>
                                            <th class="border-top-0">Training Opportunity</th>
                                            <th class="border-top-0">Status</th>
                                            <th class="border-top-0">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if(count($new_requests) > 0): ?>
                                            <?php $i = 1; foreach($new_requests as $req): ?>
                                            <tr>
                                                <td><?php echo $i++; ?></td>
                                                <td><a href="student_details.php?id=<?php echo $req['student_id']; ?>"><?php echo htmlspecialchars($req['student_name']); ?></a></td>
                                                <td><?php echo htmlspecialchars($req['student_email']); ?></td>
                                                <td><?php echo htmlspecialchars($req['specialization']); ?></td>
                                                <td><?php echo htmlspecialchars($req['gpa']); ?> GPA</td>
                                                <td>
                                                    <?php if($req['cv_file_path']): ?>
                                                    <a href="../<?php echo htmlspecialchars($req['cv_file_path']); ?>" target="_blank"><i class="fa fa-download"></i> CV</a>
                                                    <?php else: ?>
                                                    N/A
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($req['opportunity_title']); ?></td>
                                                <td>Pending</td>
                                                <td class="d-flex" style="gap: 5px;">
                                                    <form method="POST" action="applications.php" style="display:inline;" onsubmit="return confirm('Are you sure you want to accept this request?');">
                                                        <input type="hidden" name="accept_request_id" value="<?php echo $req['application_id']; ?>">
                                                        <button type="submit" style="background-color: green; border: 1px solid green; color: #FFF; padding: 10px 20px; font-family: 'Cairo';" class="btn btn-success"><i class="fa fa-check"></i> Accept</button>
                                                    </form>
                                                    <button onclick="openRejectModal(<?php echo $req['application_id']; ?>)" style="background-color: red; border: 1px solid red; color: #FFF; padding: 10px 20px; font-family: 'Cairo';" class="btn btn-danger"><i class="fa fa-trash"></i> Reject</button>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr><td colspan="9" class="text-center">No new requests.</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Accepted Requests Tab -->
                <div class="tab-pane fade" id="accepted" role="tabpanel" aria-labelledby="accepted-tab">
                    <div class="card">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table user-table no-wrap">
                                    <thead>
                                        <tr>
                                            <th class="border-top-0">#</th>
                                            <th class="border-top-0">Student Name</th>
                                            <th class="border-top-0">Email</th>
                                            <th class="border-top-0">Specialization</th>
                                            <th class="border-top-0">GPA</th>
                                            <th class="border-top-0">CV</th>
                                            <th class="border-top-0">Training Opportunity</th>
                                            <th class="border-top-0">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if(count($accepted_requests) > 0): ?>
                                            <?php $i = 1; foreach($accepted_requests as $req): ?>
                                            <tr>
                                                <td><?php echo $i++; ?></td>
                                                <td><a href="student_details.php?id=<?php echo $req['student_id']; ?>"><?php echo htmlspecialchars($req['student_name']); ?></a></td>
                                                <td><?php echo htmlspecialchars($req['student_email']); ?></td>
                                                <td><?php echo htmlspecialchars($req['specialization']); ?></td>
                                                <td><?php echo htmlspecialchars($req['gpa']); ?> GPA</td>
                                                <td>
                                                    <?php if($req['cv_file_path']): ?>
                                                    <a href="../<?php echo htmlspecialchars($req['cv_file_path']); ?>" target="_blank"><i class="fa fa-download"></i> CV</a>
                                                    <?php else: ?>
                                                    N/A
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($req['opportunity_title']); ?></td>
                                                <td><span class="badge badge-success">Accepted</span></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr><td colspan="8" class="text-center">No accepted requests.</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Rejected Requests Tab -->
                <div class="tab-pane fade" id="rejected" role="tabpanel" aria-labelledby="rejected-tab">
                    <div class="card">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table user-table no-wrap">
                                    <thead>
                                        <tr>
                                            <th class="border-top-0">#</th>
                                            <th class="border-top-0">Student Name</th>
                                            <th class="border-top-0">Email</th>
                                            <th class="border-top-0">Specialization</th>
                                            <th class="border-top-0">GPA</th>
                                            <th class="border-top-0">CV</th>
                                            <th class="border-top-0">Training Opportunity</th>
                                            <th class="border-top-0">Status</th>
                                            <th class="border-top-0">Rejection Reason</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if(count($rejected_requests) > 0): ?>
                                            <?php $i = 1; foreach($rejected_requests as $req): ?>
                                            <tr>
                                                <td><?php echo $i++; ?></td>
                                                <td><a href="student_details.php?id=<?php echo $req['student_id']; ?>"><?php echo htmlspecialchars($req['student_name']); ?></a></td>
                                                <td><?php echo htmlspecialchars($req['student_email']); ?></td>
                                                <td><?php echo htmlspecialchars($req['specialization']); ?></td>
                                                <td><?php echo htmlspecialchars($req['gpa']); ?> GPA</td>
                                                <td>
                                                    <?php if($req['cv_file_path']): ?>
                                                    <a href="../<?php echo htmlspecialchars($req['cv_file_path']); ?>" target="_blank"><i class="fa fa-download"></i> CV</a>
                                                    <?php else: ?>
                                                    N/A
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($req['opportunity_title']); ?></td>
                                                <td><span class="badge badge-danger">Rejected</span></td>
                                                <td><?php echo htmlspecialchars($req['rejection_reason']); ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr><td colspan="9" class="text-center">No rejected requests.</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Applications Tabs End -->

    <!-- Rejection Modal -->
    <div class="modal fade" id="rejectModal" tabindex="-1" role="dialog" aria-labelledby="rejectModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="rejectModalLabel">Reject Request</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <form id="rejectForm" method="POST" action="applications.php">
                        <div class="form-group">
                            <label for="rejectionReason">Reason for Rejection</label>
                            <textarea name="reason" class="form-control" id="rejectionReason" rows="3" required></textarea>
                        </div>
                        <input type="hidden" name="reject_request_id" id="rejectRequestId">
                        <button type="submit" class="btn btn-danger" style="padding: 10px 24px; font-family: 'Cairo';">Reject Request</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer Start -->
    <div class="container-fluid text-white-50 border-top py-4" style="border-color: rgba(256, 256, 256, .1) !important;background-color: #1C4A64">
        <div class="container">
            <div class="row">
                <div class="col-md-6 text-center text-md-left mb-3 mb-md-0">
                    <p class="m-0">All rights reserved &copy; <a class="text-white" href="#">TrainLink</a></p>
                </div>
            </div>
        </div>
    </div>
    <!-- Footer End -->

    <!-- Back to Top -->
    <a href="#" class="btn btn-lg btn-primary rounded-0 btn-lg-square back-to-top"><i class="fa fa-angle-double-up"></i></a>

    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/js/bootstrap.bundle.min.js"></script>
    <script src="../js/easing.min.js"></script>
    <script src="../js/waypoints.min.js"></script>
    <script src="../js/counterup.min.js"></script>
    <script src="../js/owl.carousel.min.js"></script>
    <script src="../js/main.js"></script>

    <script>
        function openRejectModal(id) {
            $('#rejectRequestId').val(id);
            $('#rejectionReason').val('');
            $('#rejectModal').modal('show');
        }
    </script>
</body>

</html>
