<?php
$tl_title  = 'Reports';
$tl_active = 'upload_report';
include 'includes/header.php';

// Handle file upload (unchanged logic)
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
$stats = ['total' => count($reports_db), 'evaluated' => 0, 'pending' => 0, 'total_score' => 0];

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
$reports_json = json_encode($reports_data);
?>

<style>
    .report-card { background: var(--tl-surface-2); border-radius: var(--tl-r-xs); padding: 1.1rem; margin-bottom: .9rem; border-left: 4px solid var(--tl-primary); }
    .report-status { padding: .3rem .7rem; border-radius: 999px; font-size: .72rem; font-weight: 700; display: inline-block; }
    .status-pending { background: var(--tl-warning-bg); color: #9a6a12; }
    .status-evaluated { background: var(--tl-success-bg); color: #167a50; }
    .status-late { background: var(--tl-danger-bg); color: #a3313b; }
    .report-details { margin-top: .8rem; padding-top: .8rem; border-top: 1px solid var(--tl-border); }
    .empty-state { text-align: center; padding: 2.5rem 1rem; color: var(--tl-muted); }
    .empty-state-icon { font-size: 3rem; color: var(--tl-primary-200); margin-bottom: 1rem; }
</style>

<div class="tl-dash-head" data-tl-reveal>
    <div>
        <div class="tl-dash-head__crumb">Student</div>
        <h1>Training Reports</h1>
        <p>Upload weekly and final reports and review supervisor evaluations.</p>
    </div>
</div>

<?php if ($msg): ?>
    <div class="alert alert-<?php echo htmlspecialchars($msg_type); ?>" role="alert"
         data-tl-toast data-type="<?php echo htmlspecialchars($msg_type); ?>"><?php echo htmlspecialchars($msg); ?></div>
<?php endif; ?>

<div class="tl-metric-row">
    <div class="tl-metric" data-tl-reveal><div class="tl-metric__value"><?php echo $stats['total']; ?></div><div class="tl-metric__label">Total reports</div></div>
    <div class="tl-metric" data-tl-reveal data-tl-delay="1"><div class="tl-metric__value"><?php echo $stats['evaluated']; ?></div><div class="tl-metric__label">Evaluated</div></div>
    <div class="tl-metric" data-tl-reveal data-tl-delay="2"><div class="tl-metric__value"><?php echo $stats['pending']; ?></div><div class="tl-metric__label">Pending</div></div>
    <div class="tl-metric" data-tl-reveal data-tl-delay="3"><div class="tl-metric__value"><?php echo $stats['evaluated'] > 0 ? $avg_score . '<span style="font-size:1rem;color:var(--tl-muted)">/100</span>' : '—'; ?></div><div class="tl-metric__label">Average score</div></div>
</div>

<div class="tl-grid-3-1">
    <div>
        <div class="tl-panel" data-tl-reveal>
            <div class="tl-panel__head"><h2><i class="fa fa-upload text-primary" aria-hidden="true"></i>&nbsp; Upload a new report</h2></div>
            <div class="tl-panel__body">
                <form id="reportForm" method="post" enctype="multipart/form-data">
                    <div class="tl-field">
                        <label class="tl-label" for="rf-file">Report file <span class="tl-req">*</span></label>
                        <input class="tl-input" id="rf-file" type="file" name="report" accept=".pdf,.doc,.docx" required>
                        <span class="tl-help">PDF or Word, max 10&nbsp;MB.</span>
                    </div>
                    <div class="tl-field">
                        <label class="tl-label" for="rf-type">Report type <span class="tl-req">*</span></label>
                        <select class="tl-select" id="rf-type" name="report_type" required>
                            <option value="" disabled selected>Choose report type</option>
                            <option value="weekly">Weekly report</option>
                            <option value="midterm">Midterm report</option>
                            <option value="final">Final report</option>
                        </select>
                    </div>
                    <div class="tl-field">
                        <label class="tl-label">Training opportunity</label>
                        <?php if ($opportunity): ?>
                            <input class="tl-input" type="text" readonly value="<?php echo htmlspecialchars($opportunity['title']); ?>">
                            <input type="hidden" name="oppo_id" value="<?php echo (int) $opportunity['id']; ?>">
                        <?php else: ?>
                            <input class="tl-input" type="text" readonly value="No accepted opportunity found">
                            <input type="hidden" name="oppo_id" value="">
                        <?php endif; ?>
                    </div>
                    <div class="tl-field">
                        <label class="tl-label" for="rf-title">Report title <span class="tl-req">*</span></label>
                        <input class="tl-input" id="rf-title" type="text" name="report_title" placeholder="e.g. Week 5 progress report" required>
                    </div>
                    <div class="tl-field">
                        <label class="tl-label" for="rf-desc">Description <span class="tl-opt">(optional)</span></label>
                        <textarea class="tl-textarea" id="rf-desc" name="report_description" rows="3" placeholder="What does this report cover?"></textarea>
                    </div>
                    <button class="tl-btn tl-btn--primary tl-btn--block" type="submit" <?php echo !$opportunity ? 'disabled' : ''; ?>>
                        <i class="fa fa-upload" aria-hidden="true"></i> Upload report
                    </button>
                    <?php if (!$opportunity): ?><p class="tl-help" style="margin-top:.6rem;">You need an accepted training placement before uploading reports.</p><?php endif; ?>
                </form>
            </div>
        </div>

        <div class="tl-panel" data-tl-reveal>
            <div class="tl-panel__head"><h2><i class="fa fa-file-alt text-primary" aria-hidden="true"></i>&nbsp; Submitted reports</h2></div>
            <div class="tl-panel__body"><div id="reportsList"></div></div>
        </div>
    </div>

    <div>
        <div class="tl-panel" data-tl-reveal>
            <div class="tl-panel__head"><h3>Report guidelines</h3></div>
            <div class="tl-panel__body">
                <ul class="pl-3 mb-0" style="line-height:1.9;color:var(--tl-muted);">
                    <li>Weekly reports due every Friday</li>
                    <li>Final report due at training completion</li>
                    <li>PDF or Word only, up to 10&nbsp;MB</li>
                    <li>Include specific achievements</li>
                    <li>Mention challenges faced</li>
                </ul>
            </div>
        </div>
        <div class="tl-panel" data-tl-reveal>
            <div class="tl-panel__head"><h3>Progress</h3></div>
            <div class="tl-panel__body">
                <p class="mb-1" style="font-size:.88rem;color:var(--tl-muted);">Reports submitted: <?php echo $stats['total']; ?></p>
                <p class="mb-1" style="font-size:.88rem;color:var(--tl-muted);">Evaluated: <?php echo $stats['evaluated']; ?></p>
                <?php if ($stats['evaluated'] > 0): ?>
                    <p class="mb-1" style="font-size:.88rem;color:var(--tl-muted);">Average score: <?php echo $avg_score; ?>/100</p>
                    <div class="progress" style="margin-top:.5rem;"><div class="progress-bar bg-info" style="width:<?php echo $avg_score; ?>%"></div></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
ob_start(); ?>
<script>
    const reports = <?php echo $reports_json; ?>;
    document.addEventListener('DOMContentLoaded', loadReports);
    function loadReports() {
        const list = document.getElementById('reportsList');
        if (!reports.length) {
            list.innerHTML = '<div class="empty-state"><div class="empty-state-icon"><i class="fa fa-file-upload"></i></div><h5>No reports yet</h5><p class="mb-0">Upload your first training report to get started.</p></div>';
            return;
        }
        const sorted = [...reports].sort((a, b) => new Date(b.date) - new Date(a.date));
        let html = '';
        sorted.forEach(r => {
            const d = new Date(r.date).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
            let badge = '';
            if (r.status === 'evaluated') badge = '<span class="report-status status-evaluated"><i class="fa fa-check mr-1"></i>Evaluated</span>';
            else if (r.status === 'pending') badge = '<span class="report-status status-pending"><i class="fa fa-clock mr-1"></i>Pending</span>';
            else if (r.status === 'late') badge = '<span class="report-status status-late"><i class="fa fa-exclamation-triangle mr-1"></i>Late</span>';
            html += `
            <div class="report-card">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="mb-0">${r.title}</h6>${badge}
                </div>
                <div class="d-flex justify-content-between mb-2" style="font-size:.82rem;color:var(--tl-muted);">
                    <span><i class="fa fa-briefcase mr-1"></i>${r.training}</span>
                    <span><i class="fa fa-calendar mr-1"></i>${d}</span>
                </div>
                <div class="d-flex justify-content-between align-items-center">
                    <span style="font-size:.82rem;color:var(--tl-muted);"><i class="fa fa-file mr-1"></i>${r.fileName} (${r.fileSize})</span>
                    <a href="${r.fileUrl}" download class="btn btn-outline-primary btn-sm"><i class="fa fa-download mr-1"></i>Download</a>
                </div>
                ${r.status === 'evaluated' ? `
                <div class="report-details">
                    <strong>Score: ${r.score}/100</strong>
                    ${r.evaluation ? `<p class="mb-1 mt-2"><strong>Feedback:</strong> ${r.evaluation}</p>` : ''}
                    <p class="mb-0"><strong>Evaluator:</strong> ${r.evaluator}</p>
                </div>` : ''}
            </div>`;
        });
        list.innerHTML = html;
    }
</script>
<?php
$tl_foot_extra = ob_get_clean();
include 'includes/footer.php';
