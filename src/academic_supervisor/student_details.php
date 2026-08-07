<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'academic_supervisor') {
    header("Location: ../signin.php");
    exit();
}
include '../database/db.php';
$supervisor_id = $_SESSION['user_id'];

$student_id = $_GET['id'] ?? null;
if (!$student_id) {
    die("Student ID required.");
}

// Fetch Student Profile and Training Info
// Only students assigned to this academic supervisor
$stmt = $pdo->prepare("
    SELECT u.full_name, u.email, s.academic_id, o.title as opportunity_title, 
           o.start_date, o.end_date, app.status as app_status,
           ts_u.full_name as ts_name, t.company_name, o.id as opp_id
    FROM students s
    JOIN users u ON s.user_id = u.id
    LEFT JOIN applications app ON app.student_id = s.user_id AND app.status = 'accepted'
    LEFT JOIN opportunities o ON app.opportunity_id = o.id
    LEFT JOIN training_supervisors t ON o.training_supervisor_id = t.user_id
    LEFT JOIN users ts_u ON t.user_id = ts_u.id
    WHERE s.user_id = ? AND s.academic_supervisor_id = ?
");
$stmt->execute([$student_id, $supervisor_id]);
$student = $stmt->fetch();

if (!$student) {
    die("Student not found or not assigned to you.");
}

// Fetch Reports
$stmt = $pdo->prepare("SELECT * FROM reports WHERE student_id = ? ORDER BY submission_date DESC");
$stmt->execute([$student_id]);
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

// Fetch Attendance Stats
$stmt = $pdo->prepare("
    SELECT 
        COUNT(CASE WHEN status = 'present' THEN 1 END) as present_count,
        COUNT(CASE WHEN status = 'absent' THEN 1 END) as absent_count,
        COUNT(CASE WHEN status = 'excused' THEN 1 END) as excused_count,
        COUNT(CASE WHEN status = 'late' THEN 1 END) as late_count
    FROM attendance 
    WHERE student_id = ?
");
$stmt->execute([$student_id]);
$attendance = $stmt->fetch();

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

    <!-- Navbar Start -->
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
                    <a href="visits.php" style="font-family: cairo" class="nav-item nav-link">Schedule Visits</a>
                    <a href="students.php" style="font-family: cairo" class="nav-item nav-link active">Monitor Students</a>
                </div>
                <form action="../logout.php" method="post" onsubmit="return confirmLogout()">
                    <button type="submit" class="btn btn-primary py-2 px-4 d-none d-lg-block" style="font-family: cairo">Logout</button>
                </form>
            </div>
        </nav>
    </div>
    <!-- Navbar End -->

    <!-- Header Start -->
    <div class="jumbotron jumbotron-fluid page-header position-relative overlay-bottom" style="margin-bottom: 90px;" dir="ltr">
        <div class="container text-center py-5">
            <h1 class="text-white display-1">Student Details</h1>
            <div class="d-inline-flex text-white mb-5">
                <p class="m-0 text-uppercase"><a class="text-white" href="../index.php">Home</a></p>
                <i class="fa fa-angle-double-right pt-1 px-3"></i>
                <p class="m-0 text-uppercase"><a class="text-white" href="students.php">Students</a></p>
                <i class="fa fa-angle-double-right pt-1 px-3"></i>
                <p class="m-0 text-uppercase">Details</p>
            </div>
        </div>
    </div>
    <!-- Header End -->

    <!-- Student Details Content Start -->
    <div class="container-fluid py-5">
        <div class="container py-5">
            <!-- Student Profile -->
            <div class="row mb-5">
                <div class="col-md-4 text-center">
                    <h3><?php echo htmlspecialchars($student['full_name']); ?></h3>
                    <p class="text-muted">ID: <?php echo htmlspecialchars($student['academic_id']); ?></p>
                    
                    <div class="mt-4 text-left">
                        <h5>Attendance summary</h5>
                        <ul class="list-group">
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                Present
                                <span class="badge badge-success badge-pill"><?php echo $attendance['present_count']; ?></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                Absent
                                <span class="badge badge-danger badge-pill"><?php echo $attendance['absent_count']; ?></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                Excused
                                <span class="badge badge-info badge-pill"><?php echo $attendance['excused_count']; ?></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                Late
                                <span class="badge badge-warning badge-pill"><?php echo $attendance['late_count']; ?></span>
                            </li>
                        </ul>
                    </div>
                </div>
                <div class="col-md-8">
                    <h4 class="mb-3">Training Information</h4>
                    <?php if ($student['company_name']): ?>
                        <p><strong>Company:</strong> <?php echo htmlspecialchars($student['company_name']); ?></p>
                        <p><strong>Opportunity:</strong> <?php echo htmlspecialchars($student['opportunity_title']); ?></p>
                        <p><strong>Training Supervisor:</strong> <?php echo htmlspecialchars($student['ts_name']); ?></p>
                        <p><strong>Start Date:</strong> <?php echo htmlspecialchars($student['start_date']); ?></p>
                        <p><strong>End Date:</strong> <?php echo htmlspecialchars($student['end_date']); ?></p>
                        <p><strong>Status:</strong> 
                            <?php if (strtotime($student['end_date']) < time()): ?>
                                <span class="badge badge-info">Completed</span>
                            <?php else: ?>
                                <span class="badge badge-success">Active</span>
                            <?php endif; ?>
                        </p>
                    <?php else: ?>
                        <p class="text-muted">This student has not been assigned to a training opportunity yet.</p>
                    <?php endif; ?>
                    
                    <h4 class="mt-5 mb-3">Overall Evaluated Score</h4>
                    <?php 
                        $totalScore = 0;
                        $evaluatedCount = 0;
                        foreach ($reports as $r) {
                            if ($r['status'] === 'evaluated' && $r['score'] !== null) {
                                $totalScore += $r['score'];
                                $evaluatedCount++;
                            }
                        }
                        $avgScore = $evaluatedCount > 0 ? round($totalScore / $evaluatedCount, 2) : 0;
                    ?>
                    <div class="progress mb-4" style="height: 30px;">
                        <div class="progress-bar bg-primary" role="progressbar" style="width: <?php echo $avgScore; ?>%" aria-valuenow="<?php echo $avgScore; ?>" aria-valuemin="0" aria-valuemax="100">
                            <strong><?php echo $avgScore; ?>%</strong>
                        </div>
                    </div>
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
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($weekly_reports) > 0): ?>
                                        <?php foreach ($weekly_reports as $wr): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($wr['title']); ?></td>
                                            <td><?php echo date('Y-m-d', strtotime($wr['submission_date'])); ?></td>
                                            <td><a href="../<?php echo htmlspecialchars($wr['file_path']); ?>" target="_blank"><i class="fa fa-file-pdf"></i> View Report</a></td>
                                            <td>
                                                <?php echo $wr['score'] !== null ? htmlspecialchars($wr['score']) . '/100' : '-'; ?>
                                                <?php if($wr['feedback']): ?>
                                                    <i class="fa fa-comment text-primary ml-2" title="<?php echo htmlspecialchars($wr['feedback']); ?>" data-toggle="tooltip"></i>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($wr['status'] === 'evaluated'): ?>
                                                    <span class="badge badge-success">Evaluated</span>
                                                <?php else: ?>
                                                    <span class="badge badge-warning">Pending Review</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr><td colspan="5" class="text-center">No reports submitted yet.</td></tr>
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
                                        <p class="mt-2 text-success"><strong>Final Grade:</strong> <?php echo htmlspecialchars($fr['score']); ?>/100</p>
                                        <?php if($fr['feedback']): ?>
                                            <p class="mt-2"><strong>Training Supervisor Feedback:</strong> <?php echo nl2br(htmlspecialchars($fr['feedback'])); ?></p>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <p class="mt-2 text-warning">Pending final evaluation by training supervisor.</p>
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
        $(function () {
            $('[data-toggle="tooltip"]').tooltip()
        })
        function confirmLogout() {
            return confirm("Are you sure you want to logout?");
        }
    </script>
</body>

</html>
