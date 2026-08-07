<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'training_supervisor') {
    header("Location: ../signin.php");
    exit();
}
include '../database/db.php';
$supervisor_id = $_SESSION['user_id'];

$student_id = $_GET['id'] ?? null;
if (!$student_id) {
    die("Student ID required.");
}

// Handle Evaluation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['evaluate'])) {
    $report_id = $_POST['report_id'];
    $score = $_POST['score'];
    $feedback = $_POST['feedback'];
    
    $stmt = $pdo->prepare("UPDATE reports SET status = 'evaluated', score = ?, feedback = ?, evaluated_by = ? WHERE id = ?");
    $stmt->execute([$score, $feedback, $supervisor_id, $report_id]);
    header("Location: student_details.php?id=$student_id&msg=evaluated");
    exit();
}

// Fetch Student Profile and Training Info
// Only students accepted in opportunities owned by this supervisor
$stmt = $pdo->prepare("
    SELECT u.full_name, u.email, s.academic_id, o.title as opportunity_title, 
           o.start_date, o.end_date, app.status as app_status,
           ts_u.full_name as supervisor_name, t.company_name, o.id as opp_id
    FROM students s
    JOIN users u ON s.user_id = u.id
    JOIN applications app ON app.student_id = s.user_id AND app.status = 'accepted'
    JOIN opportunities o ON app.opportunity_id = o.id
    JOIN training_supervisors t ON o.training_supervisor_id = t.user_id
    JOIN users ts_u ON t.user_id = ts_u.id
    WHERE s.user_id = ? AND o.training_supervisor_id = ?
");
$stmt->execute([$student_id, $supervisor_id]);
$student = $stmt->fetch();

if (!$student) {
    die("Student not found or not accepted into your opportunities.");
}

// Fetch Reports
$stmt = $pdo->prepare("SELECT * FROM reports WHERE student_id = ? AND opportunity_id = ? ORDER BY submission_date DESC");
$stmt->execute([$student_id, $student['opp_id']]);
$reports = $stmt->fetchAll();

$weekly_reports = [];
$final_reports = [];
foreach ($reports as $report) {
    if ($report['type'] === 'final') {
        $final_reports[] = $report;
    } else {
        $weekly_reports[] = $report;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>TrainLink - Student Details</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="Free HTML Templates" name="keywords">
    <meta content="Free HTML Templates" name="description">

    <link href="../img/favicon.ico" rel="icon">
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
                    <a href="applications.php" style="font-family: cairo" class="nav-item nav-link">Student Requests</a>
                    <a href="student_performance.php" style="font-family: cairo" class="nav-item nav-link active">Student Performance</a>
                    <a href="visits.php" style="font-family: cairo" class="nav-item nav-link">Supervisor Visits</a>
                </div>
                <form action="../logout.php" method="post" onsubmit="return confirmLogout()">
                    <button type="submit" class="btn btn-primary py-2 px-4 d-none d-lg-block" style="font-family: cairo">Logout</button>
                </form>
            </div>
        </nav>
    </div>

    <!-- Header Start -->
    <div class="jumbotron jumbotron-fluid page-header position-relative overlay-bottom" style="margin-bottom: 90px;">
        <div class="container text-center py-5">
            <h1 class="text-white display-1">Student Details</h1>
            <div class="d-inline-flex text-white mb-5">
                <p class="m-0 text-uppercase"><a class="text-white" href="../index.php">Home</a></p>
                <i class="fa fa-angle-double-right pt-1 px-3"></i>
                <p class="m-0 text-uppercase"><a class="text-white" href="student_performance.php">Student Performance</a></p>
                <i class="fa fa-angle-double-right pt-1 px-3"></i>
                <p class="m-0 text-uppercase">Details</p>
            </div>
        </div>
    </div>
    <!-- Header End -->

    <!-- Student Details Content Start -->
    <div class="container-fluid py-5">
        <div class="container py-5">
            <?php if (isset($_GET['msg']) && $_GET['msg'] === 'evaluated'): ?>
                <div class="alert alert-success mt-3 mb-4">Evaluation submitted successfully!</div>
            <?php endif; ?>

            <!-- Student Profile -->
            <div class="row mb-5">
                <div class="col-md-4 text-center">
                    <h3><?php echo htmlspecialchars($student['full_name']); ?></h3>
                    <p class="text-muted">ID: <?php echo htmlspecialchars($student['academic_id']); ?></p>
                </div>
                <div class="col-md-8">
                    <h4 class="mb-3">Training Information</h4>
                    <p><strong>Company:</strong> <?php echo htmlspecialchars($student['company_name']); ?></p>
                    <p><strong>Opportunity:</strong> <?php echo htmlspecialchars($student['opportunity_title']); ?></p>
                    <p><strong>Supervisor:</strong> <?php echo htmlspecialchars($student['supervisor_name']); ?></p>
                    <p><strong>Start Date:</strong> <?php echo htmlspecialchars($student['start_date']); ?></p>
                    <p><strong>End Date:</strong> <?php echo htmlspecialchars($student['end_date']); ?></p>
                    <p><strong>Status:</strong> <span class="badge badge-success">Active</span></p>
                </div>
            </div>

            <!-- Weekly Reports -->
            <div class="mb-5">
                <h4 class="mb-4">Weekly & Midterm Reports</h4>
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Title</th>
                                        <th>Date Submitted</th>
                                        <th>Report File</th>
                                        <th>Grade</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($weekly_reports) > 0): ?>
                                        <?php foreach ($weekly_reports as $wr): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($wr['title']); ?></td>
                                            <td><?php echo date('Y-m-d', strtotime($wr['submission_date'])); ?></td>
                                            <td><a href="../<?php echo htmlspecialchars($wr['file_path']); ?>" target="_blank"><i class="fa fa-file-pdf"></i> View Report</a></td>
                                            <td><?php echo $wr['score'] !== null ? htmlspecialchars($wr['score']) . '/100' : '-'; ?></td>
                                            <td>
                                                <?php if ($wr['status'] === 'evaluated'): ?>
                                                    <span class="badge badge-success">Evaluated</span>
                                                <?php else: ?>
                                                    <span class="badge badge-warning">Pending</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($wr['status'] !== 'evaluated'): ?>
                                                    <button class="btn btn-sm btn-primary" onclick="openEvaluationModal('<?php echo $wr['id']; ?>', '<?php echo addslashes($wr['title']); ?>', 100)">Evaluate</button>
                                                <?php else: ?>
                                                    <button class="btn btn-sm btn-secondary" disabled>Evaluated</button>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr><td colspan="6" class="text-center">No reports submitted yet.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Final Evaluation -->
            <div>
                <h4 class="mb-4">Final Evaluation</h4>
                <?php if (count($final_reports) > 0): ?>
                    <?php foreach ($final_reports as $fr): ?>
                    <div class="card border-primary mb-3">
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($fr['title']); ?></h5>
                            <p class="card-text">Final report submitted by the student summarizing their entire training experience.</p>
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <a href="../<?php echo htmlspecialchars($fr['file_path']); ?>" target="_blank" class="btn btn-outline-primary"><i class="fa fa-download"></i> View Final Report</a>
                                    <?php if ($fr['status'] === 'evaluated'): ?>
                                        <p class="mt-2 text-success"><strong>Grade:</strong> <?php echo htmlspecialchars($fr['score']); ?>/100</p>
                                    <?php endif; ?>
                                </div>
                                <div class="col-md-4 text-right">
                                    <?php if ($fr['status'] !== 'evaluated'): ?>
                                    <button class="btn btn-primary btn-lg" onclick="openEvaluationModal('<?php echo $fr['id']; ?>', '<?php echo addslashes($fr['title']); ?>', 100)">
                                        <i class="fa fa-star"></i> Evaluate Final Performance
                                    </button>
                                    <?php else: ?>
                                    <button class="btn btn-secondary btn-lg" disabled>
                                        <i class="fa fa-check"></i> Evaluated
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="alert alert-info">Final report has not been submitted yet.</div>
                <?php endif; ?>
            </div>

        </div>
    </div>
    <!-- Student Details Content End -->

    <!-- Evaluation Modal -->
    <div class="modal fade" id="evaluationModal" tabindex="-1" role="dialog" aria-labelledby="evaluationModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="evaluationModalLabel">Evaluate Report: <span id="evalReportTitle"></span></h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <form id="evaluationForm" method="POST" action="student_details.php?id=<?php echo $student_id; ?>">
                        <input type="hidden" name="evaluate" value="1">
                        <input type="hidden" name="report_id" id="evalReportId">
                        <div class="form-group">
                            <label>Rating (0 - 100)</label>
                            <input type="number" name="score" class="form-control" min="0" max="100" required>
                        </div>
                        <div class="form-group">
                            <label>Notes / Comments</label>
                            <textarea name="feedback" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="text-right">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Submit Evaluation</button>
                        </div>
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
        function confirmLogout() {
            return confirm("Are you sure you want to logout?");
        }

        function openEvaluationModal(reportId, reportTitle, maxScore) {
            $('#evalReportId').val(reportId);
            $('#evalReportTitle').text(reportTitle);
            $('#evaluationModal').modal('show');
        }
    </script>
</body>

</html>
