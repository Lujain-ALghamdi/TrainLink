<?php
include 'includes/header.php';

// Handle file upload
$msg = '';
$msg_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['report'])) {
    $report_type = $_POST['report_type'];
    $oppo_id = $_POST['oppo_id'];
    $title = $_POST['report_title'];
    $desc = $_POST['report_description'];
    
    $target_dir = "../uploads/reports/";
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    $file_name = time() . '_' . preg_replace('/[^a-zA-Z0-9.\-_]/', '', basename($_FILES["report"]["name"]));
    $target_file = $target_dir . $file_name;
    
    // Check file size (10MB)
    if ($_FILES["report"]["size"] > 10 * 1024 * 1024) {
        $msg = "File size must be less than 10MB.";
        $msg_type = "danger";
    } else {
        $allowedTypes = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        if (!in_array($_FILES["report"]["type"], $allowedTypes)) {
            $msg = "Please upload PDF or Word documents only.";
            $msg_type = "danger";
        } else {
            if (move_uploaded_file($_FILES["report"]["tmp_name"], $target_file)) {
                $stmt = $pdo->prepare("INSERT INTO reports (student_id, opportunity_id, type, title, file_path) VALUES (?, ?, ?, ?, ?)");
                if ($stmt->execute([$user_id, $oppo_id, $report_type, $title, "reports/" . $file_name])) {
                    $msg = "Report uploaded successfully!";
                    $msg_type = "success";
                } else {
                    $msg = "Database error while saving report.";
                    $msg_type = "danger";
                }
            } else {
                $msg = "Failed to upload file.";
                $msg_type = "danger";
            }
        }
    }
}

// Fetch student's accepted opportunity
$stmt = $pdo->prepare("
    SELECT o.id, o.title 
    FROM applications a
    JOIN opportunities o ON a.opportunity_id = o.id
    WHERE a.student_id = ? AND a.status = 'accepted'
    LIMIT 1
");
$stmt->execute([$user_id]);
$opportunity = $stmt->fetch();

// Fetch reports for the list
$stmt = $pdo->prepare("
    SELECT r.*, o.title as training, ts.company_name as provider, u.full_name as evaluator_name, u2.full_name as supervisor_name
    FROM reports r 
    JOIN opportunities o ON r.opportunity_id = o.id
    JOIN training_supervisors ts ON o.training_supervisor_id = ts.user_id
    JOIN users t ON ts.user_id = t.id
    LEFT JOIN users u ON r.evaluated_by = u.id
    LEFT JOIN students s ON r.student_id = s.user_id
    LEFT JOIN users u2 ON s.academic_supervisor_id = u2.id
    WHERE r.student_id = ?
    ORDER BY r.submission_date DESC
");
$stmt->execute([$user_id]);
$reports_db = $stmt->fetchAll();

$reports_data = [];
$stats = [
    'total' => count($reports_db),
    'evaluated' => 0,
    'pending' => 0,
    'total_score' => 0
];

foreach ($reports_db as $r) {
    if ($r['status'] == 'evaluated') {
        $stats['evaluated']++;
        $stats['total_score'] += $r['score'] ?? 0;
    } elseif ($r['status'] == 'pending') {
        $stats['pending']++;
    }
    
    $reports_data[] = [
        'id' => $r['id'],
        'title' => $r['title'],
        'type' => $r['type'],
        'training' => $r['training'],
        'provider' => $r['provider'],
        'date' => (new DateTime($r['submission_date']))->format('Y-m-d'),
        'fileName' => basename($r['file_path']),
        'fileSize' => file_exists('../uploads/' . $r['file_path']) ? round(filesize('../uploads/' . $r['file_path']) / 1024 / 1024, 2) . ' MB' : 'Unknown',
        'status' => $r['status'],
        'score' => $r['score'],
        'evaluation' => $r['feedback'],
        'supervisor' => $r['supervisor_name'],
        'evaluator' => $r['evaluator_name'] ?? 'Training Supervisor',
        'feedback' => $r['feedback'],
        'fileUrl' => '../uploads/' . $r['file_path']
    ];
}
$avg_score = $stats['evaluated'] > 0 ? round($stats['total_score'] / $stats['evaluated']) : 0;
$score_percentage = $avg_score;
$reports_percentage = $stats['total'] > 0 ? min(100, round(($stats['total'] / 8) * 100)) : 0; // Assume 8 is expected

$reports_json = json_encode($reports_data);
?>

<style>
/* From html css */
::placeholder { text-align: right; }
.reports-container { background: white; border-radius: 10px; padding: 20px; margin-bottom: 30px; box-shadow: 0 2px 15px rgba(0, 0, 0, 0.1); }
.report-card { background: #f8f9fa; border-radius: 8px; padding: 15px; margin-bottom: 15px; border-left: 4px solid #1C4A64; }
.report-status { padding: 5px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; display: inline-block; }
.status-pending { background: #fff3cd; color: #856404; }
.status-evaluated { background: #d4edda; color: #155724; }
.status-late { background: #f8d7da; color: #721c24; }
.report-details { margin-top: 10px; padding-top: 10px; border-top: 1px solid #e9ecef; }
.upload-form-container { background: #f8f9fa; border-radius: 10px; padding: 25px; margin-bottom: 30px; }
.stats-card { background: white; border-radius: 8px; padding: 15px; text-align: center; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1); margin-bottom: 15px; }
.stats-number { font-size: 2rem; font-weight: bold; color: #1C4A64; margin-bottom: 5px; }
.empty-state { text-align: center; padding: 40px 20px; color: #6c757d; }
.empty-state-icon { font-size: 4rem; color: #dee2e6; margin-bottom: 20px; }
.evaluation-card { background: #e8f5e8; border-radius: 8px; padding: 15px; margin-top: 10px; border-left: 4px solid #28a745; }
</style>

    <div class="jumbotron jumbotron-fluid page-header position-relative overlay-bottom" style="margin-bottom: 90px;">
        <div class="container text-center py-5">
            <h1 class="text-white display-1">Reports & Assessments</h1>
            <div class="d-inline-flex text-white mb-5">
                <p class="m-0 text-uppercase"><a class="text-white" href="index.php">Home</a></p>
                <i class="fa fa-angle-double-right pt-1 px-3"></i>
                <p class="m-0 text-uppercase">Reports</p>
            </div>
        </div>
    </div>

    <div class="container-fluid py-5">
        <div class="container py-5">

            <?php if($msg): ?>
                <div class="alert alert-<?php echo $msg_type; ?> alert-dismissible fade show text-center" role="alert">
                    <?php echo $msg; ?>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            <?php endif; ?>

            <!-- Page Header -->
            <div class="row mb-4">
                <div class="col-lg-12">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h2 class="mb-1">Training Reports</h2>
                            <p class="text-muted">Upload reports and view evaluations</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="stats-card">
                        <div class="stats-number"><?php echo $stats['total']; ?></div>
                        <div class="stats-label">Total Reports</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-card">
                        <div class="stats-number"><?php echo $stats['evaluated']; ?></div>
                        <div class="stats-label">Evaluated</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-card">
                        <div class="stats-number"><?php echo $stats['pending']; ?></div>
                        <div class="stats-label">Pending</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-card">
                        <div class="stats-number"><?php echo $avg_score; ?>/100</div>
                        <div class="stats-label">Average Score</div>
                    </div>
                </div>
            </div>


            <div class="row">
                <!-- Left Column - Reports List & Upload Form -->
                <div class="col-lg-8">
                    <!-- Upload New Report Form -->
                    <div class="upload-form-container">
                        <h4 class="mb-3">
                            <i class="fa fa-upload mr-2 text-primary"></i>Upload New Report
                        </h4>
                        <form id="reportForm" method="post" enctype="multipart/form-data">
                            <div class="form-row">
                                <div class="col-sm-12">
                                    <div class="form-group">
                                        <label style="text-align: right;" dir="rtl">Report File</label>
                                        <input type="file" name="report" class="form-control bg-light border-0" required
                                            style="padding: 20px;">
                                    </div>
                                </div>

                                <div class="col-sm-12">
                                    <div class="form-group">
                                        <label style="text-align: right;" dir="rtl">Report Type</label>
                                        <select name="report_type" class="form-control bg-light border-0" required
                                            style="padding: 10px;">
                                            <option value="" disabled selected>Choose Report Type</option>
                                            <option value="weekly">Weekly Report</option>
                                            <option value="final">Final Report</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="col-sm-12">
                                    <div class="form-group">
                                        <label style="text-align: right;" dir="rtl">Training Opportunity</label>
                                        <?php if($opportunity): ?>
                                            <input type="text" class="form-control bg-light border-0" readonly style="padding: 20px;" value="<?php echo htmlspecialchars($opportunity['title']); ?>">
                                            <input type="hidden" name="oppo_id" value="<?php echo $opportunity['id']; ?>">
                                        <?php else: ?>
                                            <input type="text" class="form-control bg-light border-0" readonly style="padding: 20px;" value="No accepted opportunity found">
                                            <input type="hidden" name="oppo_id" value="" required>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="col-sm-12">
                                    <div class="form-group">
                                        <label style="text-align: right;" dir="rtl">Report Title</label>
                                        <input type="text" name="report_title" class="form-control bg-light border-0"
                                            placeholder="e.g., Week 5 Progress Report" required style="padding: 20px;">
                                    </div>
                                </div>

                                <div class="col-sm-12">
                                    <div class="form-group">
                                        <label style="text-align: right;" dir="rtl">Description (Optional)</label>
                                        <textarea name="report_description" class="form-control bg-light border-0"
                                            rows="3" placeholder="Brief description of what this report covers..."
                                            style="padding: 10px;"></textarea>
                                    </div>
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="col-sm-12">
                                    <button class="btn btn-primary btn-block" type="submit" style="height: 50px" <?php echo !$opportunity ? 'disabled' : ''; ?>>
                                        <i class="fa fa-upload mr-2"></i>Upload Report
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- Recent Reports -->
                    <div class="reports-container">
                        <h4 class="mb-3">
                            <i class="fa fa-file-alt mr-2 text-primary"></i>Recent Reports
                        </h4>
                        <div id="reportsList">
                            <!-- Reports will be loaded here -->
                        </div>
                    </div>
                </div>

                <!-- Right Column - Deadlines & Guidelines -->
                <div class="col-lg-4">

                    <!-- Report Guidelines -->
                    <div class="reports-container">
                        <h4 class="mb-3">
                            <i class="fa fa-info-circle mr-2 text-primary"></i>Report Guidelines
                        </h4>
                        <ul class="pl-3 mb-0">
                            <li class="mb-2">Weekly reports due every Friday</li>
                            <li class="mb-2">Final report due at training completion</li>
                            <li class="mb-2">PDF or Word format only</li>
                            <li class="mb-2">Maximum file size: 10MB</li>
                            <li class="mb-2">Include specific achievements</li>
                            <li>Mention challenges faced</li>
                        </ul>
                    </div>

                    <!-- Training Progress -->
                    <div class="reports-container">
                        <h4 class="mb-3">
                            <i class="fa fa-chart-line mr-2 text-primary"></i>Training Progress
                        </h4>
                        <p class="mb-2">Reports Submitted: <?php echo $stats['total']; ?>/8</p>
                        <div class="progress mb-3" style="height: 10px;">
                            <div class="progress-bar bg-success" style="width: <?php echo $reports_percentage; ?>%"></div>
                        </div>
                        <p class="mb-2">Average Evaluation Score: <?php echo $avg_score; ?>/100</p>
                        <div class="progress" style="height: 10px;">
                            <div class="progress-bar bg-info" style="width: <?php echo $score_percentage; ?>%"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php include 'includes/footer.php'; ?>

<script>
    const reports = <?php echo $reports_json; ?>;

    document.addEventListener('DOMContentLoaded', function () {
        loadReports();
    });

    function loadReports() {
        const reportsList = document.getElementById('reportsList');

        if (reports.length === 0) {
            reportsList.innerHTML = `
            <div class="empty-state">
                <div class="empty-state-icon">
                    <i class="fa fa-file-upload"></i>
                </div>
                <h5>No Reports Yet</h5>
                <p class="mb-0">Upload your first training report to get started</p>
            </div>
        `;
            return;
        }

        let html = '';

        // Sort by date (newest first)
        const sortedReports = [...reports].sort((a, b) => new Date(b.date) - new Date(a.date));

        sortedReports.forEach(report => {
            const date = new Date(report.date);
            const formattedDate = date.toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'short',
                day: 'numeric'
            });

            let statusBadge = '';
            switch (report.status) {
                case 'evaluated':
                    statusBadge = `<span class="report-status status-evaluated">
                    <i class="fa fa-check mr-1"></i>Evaluated
                </span>`;
                    break;
                case 'pending':
                    statusBadge = `<span class="report-status status-pending">
                    <i class="fa fa-clock mr-1"></i>Pending
                </span>`;
                    break;
                case 'late':
                    statusBadge = `<span class="report-status status-late">
                    <i class="fa fa-exclamation-triangle mr-1"></i>Late
                </span>`;
                    break;
            }

            html += `
            <div class="report-card" data-report-id="${report.id}" data-status="${report.status}" data-type="${report.type}">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="mb-0">${report.title}</h6>
                    ${statusBadge}
                </div>
                
                <div class="d-flex justify-content-between mb-2">
                    <div>
                        <small class="text-muted">
                            <i class="fa fa-briefcase mr-1"></i>${report.training}
                        </small>
                    </div>
                    <div>
                        <small class="text-muted">
                            <i class="fa fa-calendar mr-1"></i>${formattedDate}
                        </small>
                    </div>
                </div>
                
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div>
                        <small class="text-muted">
                            <i class="fa fa-file mr-1"></i>${report.fileName} (${report.fileSize})
                        </small>
                    </div>
                    <div>
                        <a href="${report.fileUrl}" download class="btn btn-outline-primary btn-sm">
                            <i class="fa fa-download mr-1"></i>Download
                        </a>
                    </div>
                </div>
                
                ${report.status === 'evaluated' ? `
                    <div class="report-details">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div>
                                <strong>Score: ${report.score}/100</strong>
                            </div>
                        </div>
                        <p class="mb-1"><strong>Evaluation:</strong> ${report.evaluation}</p>
                        <p class="mb-1"><strong>Evaluator:</strong> ${report.evaluator}</p>
                    </div>
                ` : ''}
            </div>
        `;
        });

        reportsList.innerHTML = html;
    }
</script>
