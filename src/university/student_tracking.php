<?php
$page_title = "Student Tracking - University Admin";
include 'includes/header.php';

// Fetch students with their training details
try {
    $university_id = $_SESSION['university_id'];
    $stmt = $pdo->prepare("SELECT 
                                u.full_name, 
                                s.user_id as student_user_id,
                                s.specialization, 
                                ts.company_name, 
                                a.status as app_status,
                                (SELECT COUNT(*) FROM reports r WHERE r.student_id = s.user_id AND r.type = 'weekly') as report_count,
                                (SELECT score FROM reports r WHERE r.student_id = s.user_id AND r.type = 'final' LIMIT 1) as final_score,
                                (SELECT file_path FROM reports r WHERE r.student_id = s.user_id AND r.type = 'final' LIMIT 1) as final_report_path
                            FROM students s
                            JOIN users u ON s.user_id = u.id
                            LEFT JOIN applications a ON s.user_id = a.student_id AND a.status = 'accepted'
                            LEFT JOIN opportunities o ON a.opportunity_id = o.id
                            LEFT JOIN training_supervisors ts ON o.training_supervisor_id = ts.user_id
                            WHERE s.university_id = ?
                            ORDER BY u.full_name ASC");
    $stmt->execute([$university_id]);
    $tracking_data = $stmt->fetchAll();
} catch (Exception $e) {
    $tracking_data = [];
    $error = "Error fetching tracking data: " . $e->getMessage();
}

function getStatusBadge($status) {
    switch ($status) {
        case 'accepted': return '<span class="badge badge-success px-3 py-2">In Progress</span>';
        case 'completed': return '<span class="badge badge-primary px-3 py-2">Completed</span>';
        default: return '<span class="badge badge-secondary px-3 py-2">Not Started</span>';
    }
}
?>

    <style>
        .progress { height: 15px; border-radius: 10px; background-color: #e9ecef; }
        .progress-bar { border-radius: 10px; font-size: 10px; line-height: 15px; }
        .status, .badge { width: 120px; text-align: center; display: flex; justify-content: center; align-items: center; }
        .font-12 { font-size: 12px; }
    </style>

    <!-- Header Start -->
    <div class="jumbotron jumbotron-fluid page-header position-relative overlay-bottom" style="margin-bottom: 90px;">
        <div class="container text-center py-5">
            <h1 class="text-white display-1">Student Performance</h1>
            <div class="d-inline-flex text-white mb-5">
                <p class="m-0 text-uppercase"><a class="text-white" >Home</a></p>
                <i class="fa fa-angle-double-right pt-1 px-3"></i>
                <p class="m-0 text-uppercase">Student Tracking</p>
            </div>
        </div>
    </div>
    <!-- Header End -->

    <!-- Content Start -->
    <div class="container-fluid py-5">
        <div class="container pt-5 pb-3">
            <div class="text-center mb-5">
                <h5 class="text-primary text-uppercase mb-3" style="letter-spacing: 5px;">Performance & Reports</h5>
                <h1>Monitor Student Progress</h1>
            </div>

            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover no-wrap">
                            <thead class="bg-light text-dark">
                                <tr>
                                    <th class="border-top-0">Student Name</th>
                                    <th class="border-top-0">Company / Entity</th>
                                    <th class="border-top-0">Training Status</th>
                                    <th class="border-top-0" style="width: 20%;">Progress (Reports)</th>
                                    <th class="border-top-0">Final Report</th>
                                    <th class="border-top-0">Eval Score</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($tracking_data)): ?>
                                    <tr><td colspan="6" class="text-center">No tracking data available.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($tracking_data as $row): 
                                        $progress = min(100, round(($row['report_count'] / 12) * 100)); // Assuming 12 reports target
                                        $status = $row['app_status'];
                                        if ($row['final_score'] !== null) $status = 'completed';
                                    ?>
                                        <tr>
                                            <td class="align-middle">
                                                <div class="d-flex align-items-center">
                                                    <div>
                                                        <h6 class="mb-0 font-weight-bold"><?php echo htmlspecialchars($row['full_name']); ?></h6>
                                                        <span class="text-muted font-12"><?php echo htmlspecialchars($row['specialization']); ?></span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="align-middle"><?php echo htmlspecialchars($row['company_name'] ?: 'N/A'); ?></td>
                                            <td class="align-middle"><?php echo getStatusBadge($status); ?></td>
                                            <td class="align-middle">
                                                <div class="progress">
                                                    <div class="progress-bar <?php echo $progress >= 100 ? 'bg-primary' : 'bg-success'; ?>" 
                                                         role="progressbar" style="width: <?php echo $progress; ?>%"
                                                         aria-valuenow="<?php echo $progress; ?>" aria-valuemin="0" aria-valuemax="100">
                                                        <?php echo $progress; ?>%
                                                    </div>
                                                </div>
                                                <small class="text-muted font-12"><?php echo $row['report_count']; ?>/12 Reports</small>
                                            </td>
                                            <td class="align-middle">
                                                <?php if ($row['final_report_path']): ?>
                                                    <a href="../uploads/<?php echo htmlspecialchars($row['final_report_path']); ?>" 
                                                       class="btn btn-sm btn-outline-success status" target="_blank">
                                                        <i class="fa fa-file-pdf"></i> View Report
                                                    </a>
                                                <?php else: ?>
                                                    <button class="status btn btn-sm btn-outline-secondary" disabled>Pending</button>
                                                <?php endif; ?>
                                            </td>
                                            <td class="align-middle text-center">
                                                <?php if ($row['final_score'] !== null): ?>
                                                    <span class="font-weight-bold text-success"><?php echo $row['final_score']; ?>/100</span>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Content End -->

<?php include 'includes/footer.php'; ?>
