<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'academic_supervisor') {
    header("Location: ../signin.php");
    exit();
}
include '../database/db.php';
$supervisor_id = $_SESSION['user_id'];

$student_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

// Fetch Student Profile and Training Info (only students assigned to this supervisor)
$student = null;
if ($student_id) {
    $stmt = $pdo->prepare("
        SELECT u.full_name, u.email, s.academic_id, s.specialization, o.title as opportunity_title,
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
    $student = $stmt->fetch() ?: null;
}

$reports = $weekly_reports = $final_reports = [];
$attendance = ['present_count' => 0, 'absent_count' => 0, 'excused_count' => 0, 'late_count' => 0];
if ($student) {
    $stmt = $pdo->prepare("SELECT * FROM reports WHERE student_id = ? ORDER BY submission_date DESC");
    $stmt->execute([$student_id]);
    $reports = $stmt->fetchAll();
    foreach ($reports as $report) {
        if ($report['type'] === 'final') $final_reports[] = $report; else $weekly_reports[] = $report;
    }
    $stmt = $pdo->prepare("
        SELECT
            COUNT(CASE WHEN status = 'present' THEN 1 END) as present_count,
            COUNT(CASE WHEN status = 'absent' THEN 1 END) as absent_count,
            COUNT(CASE WHEN status = 'excused' THEN 1 END) as excused_count,
            COUNT(CASE WHEN status = 'late' THEN 1 END) as late_count
        FROM attendance WHERE student_id = ?");
    $stmt->execute([$student_id]);
    $attendance = $stmt->fetch();
}

$tl_title  = 'Student Details';
$tl_active = 'students';
include 'includes/header.php';

if (!$student) {
    echo '<div class="tl-empty" data-tl-reveal><svg class="tl-empty__art" viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"><circle cx="60" cy="44" r="18"/><path d="M28 96c4-18 18-28 32-28s28 10 32 28"/></svg>'
       . '<h3>Student not found</h3><p>This student is not assigned to your supervision, or the link is invalid.</p>'
       . '<a href="students.php" class="tl-btn tl-btn--primary">Back to my students</a></div>';
    include 'includes/footer.php';
    exit();
}

$totalScore = 0; $evaluatedCount = 0;
foreach ($reports as $r) {
    if ($r['status'] === 'evaluated' && $r['score'] !== null) { $totalScore += $r['score']; $evaluatedCount++; }
}
$avgScore = $evaluatedCount > 0 ? round($totalScore / $evaluatedCount, 1) : 0;
$isCompleted = !empty($student['end_date']) && strtotime($student['end_date']) < time();
?>

<div class="tl-dash-head" data-tl-reveal>
    <div>
        <div class="tl-dash-head__crumb"><a href="students.php" style="color:inherit;">My Students</a> / Details</div>
        <h1><?php echo tl_esc($student['full_name']); ?></h1>
        <p><i class="fa fa-id-card" aria-hidden="true"></i> <?php echo tl_esc($student['academic_id']); ?>
           &nbsp;·&nbsp; <i class="fa fa-envelope" aria-hidden="true"></i> <?php echo tl_esc($student['email']); ?>
           <?php if (!empty($student['specialization'])): ?>&nbsp;·&nbsp; <i class="fa fa-graduation-cap" aria-hidden="true"></i> <?php echo tl_esc($student['specialization']); ?><?php endif; ?>
        </p>
    </div>
    <div class="tl-dash-head__actions"><a href="students.php" class="tl-btn tl-btn--ghost tl-btn--sm"><i class="fa fa-arrow-left" aria-hidden="true"></i> Back</a></div>
</div>

<div class="tl-grid-3-1">
    <div>
        <div class="tl-panel" data-tl-reveal>
            <div class="tl-panel__head"><h2>Training information</h2>
                <?php echo $student['company_name'] ? tl_badge($isCompleted ? 'completed' : 'active', $isCompleted ? 'Completed' : 'Active') : ''; ?>
            </div>
            <div class="tl-panel__body">
                <?php if ($student['company_name']): ?>
                    <dl class="tl-dl">
                        <div><dt>Training entity</dt><dd><?php echo tl_esc($student['company_name']); ?></dd></div>
                        <div><dt>Opportunity</dt><dd><?php echo tl_esc($student['opportunity_title']); ?></dd></div>
                        <div><dt>Training supervisor</dt><dd><?php echo tl_esc($student['ts_name'] ?: '—'); ?></dd></div>
                        <div><dt>Start date</dt><dd><?php echo tl_date($student['start_date']); ?></dd></div>
                        <div><dt>End date</dt><dd><?php echo tl_date($student['end_date']); ?></dd></div>
                    </dl>
                <?php else: ?>
                    <p class="tl-text-muted" style="margin:0;">This student has not been assigned to a training opportunity yet.</p>
                <?php endif; ?>

                <h3 style="font-size:1.05rem;margin:1.5rem 0 .5rem;">Overall evaluated score</h3>
                <div class="progress" style="height:24px;"><div class="progress-bar" style="width:<?php echo $avgScore; ?>%"><strong style="font-size:.8rem;"><?php echo $avgScore; ?>%</strong></div></div>
                <p class="tl-help" style="margin-top:.4rem;"><?php echo $evaluatedCount; ?> evaluated report(s)</p>
            </div>
        </div>

        <div class="tl-panel" data-tl-reveal>
            <div class="tl-panel__head"><h2>Weekly &amp; midterm reports</h2></div>
            <div class="tl-panel__body tl-panel__body--flush">
                <?php if ($weekly_reports): ?>
                    <div class="tl-table-wrap" style="border:0;box-shadow:none;">
                        <table class="tl-table tl-table--cards">
                            <thead><tr><th>Title</th><th>Submitted</th><th>File</th><th>Grade</th><th>Status</th></tr></thead>
                            <tbody>
                                <?php foreach ($weekly_reports as $wr): ?>
                                <tr>
                                    <td data-label="Title"><?php echo tl_esc($wr['title']); ?></td>
                                    <td data-label="Submitted"><?php echo tl_date($wr['submission_date']); ?></td>
                                    <td data-label="File"><a class="tl-link" href="../<?php echo tl_esc($wr['file_path']); ?>" target="_blank"><i class="fa fa-file-pdf" aria-hidden="true"></i> View</a></td>
                                    <td data-label="Grade">
                                        <?php echo $wr['score'] !== null ? tl_esc($wr['score']) . '/100' : '—'; ?>
                                        <?php if ($wr['feedback']): ?><i class="fa fa-comment text-primary ml-1" data-toggle="tooltip" title="<?php echo tl_esc($wr['feedback']); ?>"></i><?php endif; ?>
                                    </td>
                                    <td data-label="Status"><?php echo tl_badge($wr['status'] === 'evaluated' ? 'evaluated' : 'pending', $wr['status'] === 'evaluated' ? 'Evaluated' : 'Pending review'); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="tl-empty" style="border:0;padding:2rem;"><h3>No reports yet</h3><p>Weekly and midterm reports submitted by this student will appear here.</p></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="tl-panel" data-tl-reveal>
            <div class="tl-panel__head"><h2>Final evaluation</h2></div>
            <div class="tl-panel__body">
                <?php if ($final_reports): ?>
                    <?php foreach ($final_reports as $fr): ?>
                        <div style="padding:1rem 0;border-bottom:1px solid var(--tl-border);">
                            <h3 style="font-size:1.05rem;margin:0 0 .4rem;"><?php echo tl_esc($fr['title']); ?></h3>
                            <a href="../<?php echo tl_esc($fr['file_path']); ?>" target="_blank" class="tl-btn tl-btn--outline tl-btn--sm"><i class="fa fa-download" aria-hidden="true"></i> View final report</a>
                            <?php if ($fr['status'] === 'evaluated'): ?>
                                <p style="margin:.7rem 0 0;color:#167a50;"><strong>Final grade:</strong> <?php echo tl_esc($fr['score']); ?>/100</p>
                                <?php if ($fr['feedback']): ?><p style="margin:.4rem 0 0;"><strong>Supervisor feedback:</strong> <?php echo nl2br(tl_esc($fr['feedback'])); ?></p><?php endif; ?>
                            <?php else: ?>
                                <p style="margin:.7rem 0 0;color:#9a6a12;">Pending final evaluation by the training supervisor.</p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="alert alert-info" style="margin:0;">The final report has not been submitted yet.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div>
        <div class="tl-panel" data-tl-reveal>
            <div class="tl-panel__head"><h3>Attendance summary</h3></div>
            <div class="tl-panel__body">
                <ul class="tl-inline-list">
                    <li><span>Present</span><span><?php echo (int) $attendance['present_count']; ?></span></li>
                    <li><span>Late</span><span><?php echo (int) $attendance['late_count']; ?></span></li>
                    <li><span>Excused</span><span><?php echo (int) $attendance['excused_count']; ?></span></li>
                    <li><span>Absent</span><span><?php echo (int) $attendance['absent_count']; ?></span></li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php
$tl_foot_extra = '<script>$(function(){ $(\'[data-toggle="tooltip"]\').tooltip(); });</script>';
include 'includes/footer.php';
