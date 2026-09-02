<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'academic_supervisor') {
    header("Location: ../signin.php");
    exit();
}
include '../database/db.php';
$supervisor_id = $_SESSION['user_id'];

// Fetch assigned students
$stmt = $pdo->prepare("
    SELECT u.full_name, s.user_id as student_id, s.academic_id, s.specialization, t.company_name, o.end_date,
           (SELECT COUNT(*) FROM reports r WHERE r.student_id = s.user_id AND r.type != 'final') as reports_submitted
    FROM students s
    JOIN users u ON s.user_id = u.id
    LEFT JOIN applications app ON app.student_id = s.user_id AND app.status = 'accepted'
    LEFT JOIN opportunities o ON app.opportunity_id = o.id
    LEFT JOIN training_supervisors t ON o.training_supervisor_id = t.user_id
    WHERE s.academic_supervisor_id = ?
    ORDER BY u.full_name ASC
");
$stmt->execute([$supervisor_id]);
$students = $stmt->fetchAll();

$active = 0; $completed = 0; $pending = 0;
foreach ($students as $s) {
    if (!$s['company_name']) { $pending++; }
    elseif ($s['end_date'] && strtotime($s['end_date']) < time()) { $completed++; }
    else { $active++; }
}

$tl_title  = 'My Students';
$tl_active = 'students';
include 'includes/header.php';
?>

<div class="tl-dash-head" data-tl-reveal>
    <div>
        <div class="tl-dash-head__crumb">Academic Supervisor</div>
        <h1>My Students</h1>
        <p>Students assigned to your academic supervision and their training status.</p>
    </div>
</div>

<div class="tl-metric-row">
    <div class="tl-metric" data-tl-reveal>
        <div class="tl-metric__top"><span class="tl-metric__value"><?php echo count($students); ?></span>
            <span class="tl-metric__ic"><i class="fa fa-user-graduate" aria-hidden="true"></i></span></div>
        <div class="tl-metric__label">Assigned students</div>
    </div>
    <div class="tl-metric" data-tl-reveal data-tl-delay="1">
        <div class="tl-metric__top"><span class="tl-metric__value"><?php echo $active; ?></span>
            <span class="tl-metric__ic tl-metric__ic--ok"><i class="fa fa-play-circle" aria-hidden="true"></i></span></div>
        <div class="tl-metric__label">Currently training</div>
    </div>
    <div class="tl-metric" data-tl-reveal data-tl-delay="2">
        <div class="tl-metric__top"><span class="tl-metric__value"><?php echo $completed; ?></span>
            <span class="tl-metric__ic"><i class="fa fa-flag-checkered" aria-hidden="true"></i></span></div>
        <div class="tl-metric__label">Completed</div>
    </div>
    <div class="tl-metric" data-tl-reveal data-tl-delay="3">
        <div class="tl-metric__top"><span class="tl-metric__value"><?php echo $pending; ?></span>
            <span class="tl-metric__ic tl-metric__ic--warn"><i class="fa fa-hourglass-half" aria-hidden="true"></i></span></div>
        <div class="tl-metric__label">Awaiting placement</div>
    </div>
</div>

<div class="tl-panel" data-tl-reveal>
    <div class="tl-panel__head"><h2>Assigned students</h2></div>
    <div class="tl-panel__body tl-panel__body--flush">
        <?php if ($students): ?>
            <div class="tl-table-wrap" style="border:0;box-shadow:none;">
                <table class="tl-table tl-table--cards">
                    <thead><tr><th>Student</th><th>Academic ID</th><th>Specialization</th><th>Training entity</th><th>Reports</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($students as $s):
                            $isCompleted = $s['end_date'] && strtotime($s['end_date']) < time();
                            $company = $s['company_name'] ?: null;
                            if (!$company)          { $badge = tl_badge('pending', 'Awaiting placement'); }
                            elseif ($isCompleted)   { $badge = tl_badge('completed', 'Completed'); }
                            else                    { $badge = tl_badge('active', 'Active'); }
                        ?>
                        <tr>
                            <td data-label="Student"><strong><?php echo tl_esc($s['full_name']); ?></strong></td>
                            <td data-label="Academic ID"><?php echo tl_esc($s['academic_id']); ?></td>
                            <td data-label="Specialization"><?php echo tl_esc($s['specialization'] ?: '—'); ?></td>
                            <td data-label="Training entity"><?php echo $company ? tl_esc($company) : '<span class="tl-text-muted">Unassigned</span>'; ?></td>
                            <td data-label="Reports"><?php echo (int) $s['reports_submitted']; ?></td>
                            <td data-label="Status"><?php echo $badge; ?></td>
                            <td data-label="">
                                <a href="student_details.php?id=<?php echo (int) $s['student_id']; ?>" class="tl-btn tl-btn--outline tl-btn--sm">
                                    <i class="fa fa-eye" aria-hidden="true"></i> View
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="tl-empty" style="border:0;">
                <svg class="tl-empty__art" viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"><circle cx="60" cy="44" r="18"/><path d="M28 96c4-18 18-28 32-28s28 10 32 28"/></svg>
                <h3>No students assigned yet</h3>
                <p>When the training unit assigns students to your supervision, they’ll appear here.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
