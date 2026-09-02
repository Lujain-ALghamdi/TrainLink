<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'training_supervisor') {
    header("Location: ../signin.php");
    exit();
}
include '../database/db.php';
$supervisor_id = $_SESSION['user_id'];

// Fetch students assigned to this supervisor's opportunities
$stmt = $pdo->prepare("
    SELECT u.full_name, s.user_id as student_id, s.academic_id, s.specialization, o.title as opportunity_title, o.end_date,
           (SELECT COUNT(*) FROM reports r WHERE r.student_id = s.user_id AND r.opportunity_id = o.id AND r.type != 'final') as reports_submitted,
           (SELECT ROUND(AVG(r2.score)) FROM reports r2 WHERE r2.student_id = s.user_id AND r2.opportunity_id = o.id AND r2.status = 'evaluated') as avg_score
    FROM students s
    JOIN users u ON s.user_id = u.id
    JOIN applications app ON app.student_id = s.user_id AND app.status = 'accepted'
    JOIN opportunities o ON app.opportunity_id = o.id
    WHERE o.training_supervisor_id = ?
    ORDER BY u.full_name ASC
");
$stmt->execute([$supervisor_id]);
$students = $stmt->fetchAll();

$activeN = 0; $completedN = 0;
foreach ($students as $s) {
    if ($s['end_date'] && strtotime($s['end_date']) < time()) $completedN++; else $activeN++;
}

$tl_title  = 'Trainees';
$tl_active = 'student_performance';
include 'includes/header.php';
?>

<div class="tl-dash-head" data-tl-reveal>
    <div>
        <div class="tl-dash-head__crumb">Training Entity</div>
        <h1>Trainees</h1>
        <p>Students currently training with your organisation and their progress.</p>
    </div>
</div>

<div class="tl-metric-row">
    <div class="tl-metric" data-tl-reveal><div class="tl-metric__value"><?php echo count($students); ?></div><div class="tl-metric__label">Total trainees</div></div>
    <div class="tl-metric" data-tl-reveal data-tl-delay="1"><div class="tl-metric__value"><?php echo $activeN; ?></div><div class="tl-metric__label">Currently training</div></div>
    <div class="tl-metric" data-tl-reveal data-tl-delay="2"><div class="tl-metric__value"><?php echo $completedN; ?></div><div class="tl-metric__label">Completed</div></div>
</div>

<div class="tl-panel" data-tl-reveal>
    <div class="tl-panel__head"><h2>Trainee performance</h2></div>
    <div class="tl-panel__body tl-panel__body--flush">
        <?php if ($students): ?>
            <div class="tl-table-wrap" style="border:0;box-shadow:none;">
                <table class="tl-table tl-table--cards">
                    <thead><tr><th>Student</th><th>Academic ID</th><th>Opportunity</th><th>Reports</th><th>Avg score</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($students as $s):
                            $isComp = $s['end_date'] && strtotime($s['end_date']) < time();
                        ?>
                        <tr>
                            <td data-label="Student"><strong><?php echo tl_esc($s['full_name']); ?></strong></td>
                            <td data-label="Academic ID"><?php echo tl_esc($s['academic_id']); ?></td>
                            <td data-label="Opportunity"><?php echo tl_esc($s['opportunity_title']); ?></td>
                            <td data-label="Reports"><?php echo (int) $s['reports_submitted']; ?></td>
                            <td data-label="Avg score"><?php echo $s['avg_score'] !== null ? tl_esc($s['avg_score']) . '/100' : '<span class="tl-text-muted">—</span>'; ?></td>
                            <td data-label="Status"><?php echo tl_badge($isComp ? 'completed' : 'active', $isComp ? 'Completed' : 'Active'); ?></td>
                            <td data-label=""><a href="student_details.php?id=<?php echo (int) $s['student_id']; ?>" class="tl-btn tl-btn--outline tl-btn--sm">View &amp; evaluate</a></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="tl-empty" style="border:0;">
                <svg class="tl-empty__art" viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"><circle cx="60" cy="44" r="18"/><path d="M28 96c4-18 18-28 32-28s28 10 32 28"/></svg>
                <h3>No trainees yet</h3>
                <p>Students you accept for your opportunities will appear here for progress tracking and evaluation.</p>
                <a href="applications.php" class="tl-btn tl-btn--primary">Review applicants</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
