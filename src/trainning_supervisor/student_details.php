<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'training_supervisor') {
    header("Location: ../signin.php");
    exit();
}
include '../database/db.php';
$supervisor_id = $_SESSION['user_id'];

$student_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

// Handle Evaluation (unchanged logic)
if ($student_id && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['evaluate'])) {
    $report_id = $_POST['report_id'];
    $score = $_POST['score'];
    $feedback = $_POST['feedback'];

    $stmt = $pdo->prepare("UPDATE reports SET status = 'evaluated', score = ?, feedback = ?, evaluated_by = ? WHERE id = ?");
    $stmt->execute([$score, $feedback, $supervisor_id, $report_id]);
    header("Location: student_details.php?id=$student_id&msg=evaluated");
    exit();
}

// Fetch Student Profile and Training Info (only accepted into this supervisor's opportunities)
$student = null;
if ($student_id) {
    $stmt = $pdo->prepare("
        SELECT u.full_name, u.email, s.academic_id, s.specialization, o.title as opportunity_title,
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
    $student = $stmt->fetch() ?: null;
}

$weekly_reports = $final_reports = [];
if ($student) {
    $stmt = $pdo->prepare("SELECT * FROM reports WHERE student_id = ? AND opportunity_id = ? ORDER BY submission_date DESC");
    $stmt->execute([$student_id, $student['opp_id']]);
    foreach ($stmt->fetchAll() as $report) {
        if ($report['type'] === 'final') $final_reports[] = $report; else $weekly_reports[] = $report;
    }
}

$tl_title  = 'Trainee Details';
$tl_active = 'student_performance';
include 'includes/header.php';

if (!$student) {
    echo '<div class="tl-empty" data-tl-reveal><h3>Trainee not found</h3><p>This student is not accepted into any of your opportunities, or the link is invalid.</p><a href="student_performance.php" class="tl-btn tl-btn--primary">Back to trainees</a></div>';
    include 'includes/footer.php';
    exit();
}
$isCompleted = !empty($student['end_date']) && strtotime($student['end_date']) < time();
?>

<div class="tl-dash-head" data-tl-reveal>
    <div>
        <div class="tl-dash-head__crumb"><a href="student_performance.php" style="color:inherit;">Trainees</a> / Details</div>
        <h1><?php echo tl_esc($student['full_name']); ?></h1>
        <p><i class="fa fa-id-card" aria-hidden="true"></i> <?php echo tl_esc($student['academic_id']); ?>
           &nbsp;·&nbsp; <i class="fa fa-envelope" aria-hidden="true"></i> <?php echo tl_esc($student['email']); ?></p>
    </div>
    <div class="tl-dash-head__actions"><a href="student_performance.php" class="tl-btn tl-btn--ghost tl-btn--sm"><i class="fa fa-arrow-left" aria-hidden="true"></i> Back</a></div>
</div>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'evaluated'): ?>
    <div class="alert alert-success" role="alert" data-tl-toast data-type="success">Evaluation submitted.</div>
<?php endif; ?>

<div class="tl-panel" data-tl-reveal>
    <div class="tl-panel__head"><h2>Training information</h2><?php echo tl_badge($isCompleted ? 'completed' : 'active', $isCompleted ? 'Completed' : 'Active'); ?></div>
    <div class="tl-panel__body">
        <dl class="tl-dl">
            <div><dt>Training entity</dt><dd><?php echo tl_esc($student['company_name']); ?></dd></div>
            <div><dt>Opportunity</dt><dd><?php echo tl_esc($student['opportunity_title']); ?></dd></div>
            <div><dt>Start date</dt><dd><?php echo tl_date($student['start_date']); ?></dd></div>
            <div><dt>End date</dt><dd><?php echo tl_date($student['end_date']); ?></dd></div>
        </dl>
    </div>
</div>

<div class="tl-panel" data-tl-reveal>
    <div class="tl-panel__head"><h2>Weekly &amp; midterm reports</h2></div>
    <div class="tl-panel__body tl-panel__body--flush">
        <?php if ($weekly_reports): ?>
            <div class="tl-table-wrap" style="border:0;box-shadow:none;">
                <table class="tl-table tl-table--cards">
                    <thead><tr><th>Title</th><th>Submitted</th><th>File</th><th>Grade</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($weekly_reports as $wr): ?>
                        <tr>
                            <td data-label="Title"><?php echo tl_esc($wr['title']); ?></td>
                            <td data-label="Submitted"><?php echo tl_date($wr['submission_date']); ?></td>
                            <td data-label="File"><a class="tl-link" href="../<?php echo tl_esc($wr['file_path']); ?>" target="_blank"><i class="fa fa-file-pdf" aria-hidden="true"></i> View</a></td>
                            <td data-label="Grade"><?php echo $wr['score'] !== null ? tl_esc($wr['score']) . '/100' : '—'; ?></td>
                            <td data-label="Status"><?php echo tl_badge($wr['status'] === 'evaluated' ? 'evaluated' : 'pending', ucfirst($wr['status'])); ?></td>
                            <td data-label="">
                                <?php if ($wr['status'] !== 'evaluated'): ?>
                                    <button class="tl-btn tl-btn--primary tl-btn--sm" onclick="openEvaluationModal('<?php echo (int) $wr['id']; ?>', <?php echo json_encode($wr['title']); ?>)">Evaluate</button>
                                <?php else: ?>
                                    <button class="tl-btn tl-btn--outline tl-btn--sm" disabled>Evaluated</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="tl-empty" style="border:0;padding:2rem;"><h3>No reports yet</h3><p>Weekly and midterm reports from this trainee will appear here for evaluation.</p></div>
        <?php endif; ?>
    </div>
</div>

<div class="tl-panel" data-tl-reveal>
    <div class="tl-panel__head"><h2>Final evaluation</h2></div>
    <div class="tl-panel__body">
        <?php if ($final_reports): ?>
            <?php foreach ($final_reports as $fr): ?>
                <div style="padding:1rem 0;border-bottom:1px solid var(--tl-border);">
                    <div class="tl-flex" style="justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;">
                        <div>
                            <h3 style="font-size:1.05rem;margin:0 0 .4rem;"><?php echo tl_esc($fr['title']); ?></h3>
                            <a href="../<?php echo tl_esc($fr['file_path']); ?>" target="_blank" class="tl-btn tl-btn--outline tl-btn--sm"><i class="fa fa-download" aria-hidden="true"></i> View final report</a>
                            <?php if ($fr['status'] === 'evaluated'): ?><p style="margin:.6rem 0 0;color:#167a50;"><strong>Grade:</strong> <?php echo tl_esc($fr['score']); ?>/100</p><?php endif; ?>
                        </div>
                        <?php if ($fr['status'] !== 'evaluated'): ?>
                            <button class="tl-btn tl-btn--primary tl-btn--sm" onclick="openEvaluationModal('<?php echo (int) $fr['id']; ?>', <?php echo json_encode($fr['title']); ?>)"><i class="fa fa-star" aria-hidden="true"></i> Evaluate final performance</button>
                        <?php else: ?>
                            <button class="tl-btn tl-btn--outline tl-btn--sm" disabled><i class="fa fa-check" aria-hidden="true"></i> Evaluated</button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="alert alert-info" style="margin:0;">The final report has not been submitted yet.</div>
        <?php endif; ?>
    </div>
</div>

<!-- Evaluation Modal -->
<div class="modal fade" id="evaluationModal" tabindex="-1" role="dialog" aria-labelledby="evaluationModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Evaluate: <span id="evalReportTitle"></span></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <form id="evaluationForm" method="POST" action="student_details.php?id=<?php echo (int) $student_id; ?>">
                    <input type="hidden" name="evaluate" value="1">
                    <input type="hidden" name="report_id" id="evalReportId">
                    <div class="form-group">
                        <label>Score (0–100) <span style="color:var(--tl-danger);">*</span></label>
                        <input type="number" name="score" class="form-control" min="0" max="100" required>
                    </div>
                    <div class="form-group">
                        <label>Feedback / comments</label>
                        <textarea name="feedback" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="text-right">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Submit evaluation</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
$tl_foot_extra = <<<'HTML'
<script>
function openEvaluationModal(reportId, reportTitle) {
    document.getElementById('evalReportId').value = reportId;
    document.getElementById('evalReportTitle').textContent = reportTitle;
    $('#evaluationModal').modal('show');
}
</script>
HTML;
include 'includes/footer.php';
