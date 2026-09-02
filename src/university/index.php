<?php
$page_title = "Dashboard - University Admin";
$tl_active  = 'index';
include 'includes/header.php';

$uid = $_SESSION['university_id'] ?? 0;
$m = ['students' => 0, 'active' => 0, 'completed' => 0, 'entities' => 0, 'pending_entities' => 0, 'opps' => 0, 'supervisors' => 0];
$recent = [];

try {
    $q = $pdo->prepare("SELECT COUNT(*) FROM students WHERE university_id = ?"); $q->execute([$uid]); $m['students'] = (int) $q->fetchColumn();

    $q = $pdo->prepare("SELECT COUNT(DISTINCT a.student_id) FROM applications a JOIN students s ON a.student_id = s.user_id
                        WHERE s.university_id = ? AND a.status = 'accepted'");
    $q->execute([$uid]); $m['active'] = (int) $q->fetchColumn();

    $q = $pdo->prepare("SELECT COUNT(DISTINCT r.student_id) FROM reports r JOIN students s ON r.student_id = s.user_id
                        WHERE s.university_id = ? AND r.type = 'final' AND r.status = 'evaluated'");
    $q->execute([$uid]); $m['completed'] = (int) $q->fetchColumn();

    $m['entities'] = (int) $pdo->query("SELECT COUNT(*) FROM training_supervisors ts JOIN users u ON ts.user_id = u.id WHERE ts.company_status = 'approved' AND u.status = 1")->fetchColumn();
    $m['pending_entities'] = (int) $pdo->query("SELECT COUNT(*) FROM training_supervisors WHERE company_status = 'pending'")->fetchColumn();
    $m['opps'] = (int) $pdo->query("SELECT COUNT(*) FROM opportunities o JOIN training_supervisors ts ON o.training_supervisor_id = ts.user_id JOIN users u ON ts.user_id = u.id WHERE o.status = 'open' AND ts.company_status = 'approved' AND u.status = 1")->fetchColumn();
    $m['supervisors'] = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'academic_supervisor' AND status = 1")->fetchColumn();

    $q = $pdo->prepare("
        SELECT u.full_name AS student_name, o.title AS opportunity_title, ts.company_name, a.status, a.applied_at
        FROM applications a
        JOIN students s ON a.student_id = s.user_id
        JOIN users u ON s.user_id = u.id
        JOIN opportunities o ON a.opportunity_id = o.id
        JOIN training_supervisors ts ON o.training_supervisor_id = ts.user_id
        WHERE s.university_id = ?
        ORDER BY a.applied_at DESC LIMIT 7");
    $q->execute([$uid]);
    $recent = $q->fetchAll();
} catch (Exception $e) { /* defaults */ }
?>

<div class="tl-dash-head" data-tl-reveal>
    <div>
        <div class="tl-dash-head__crumb">University Training Unit</div>
        <h1>Training Unit Dashboard</h1>
        <p>Programme-wide overview of students, entities and training activity.</p>
    </div>
    <div class="tl-dash-head__actions">
        <a href="statistics_reports.php" class="tl-btn tl-btn--outline tl-btn--sm">Full analytics</a>
        <a href="add_student.php" class="tl-btn tl-btn--primary tl-btn--sm">Add student</a>
    </div>
</div>

<?php if ($m['pending_entities'] > 0): ?>
    <div class="alert alert-warning" role="alert">
        <strong><?php echo $m['pending_entities']; ?></strong> training entit<?php echo $m['pending_entities'] === 1 ? 'y is' : 'ies are'; ?>
        awaiting your approval. <a class="tl-link" href="companies.php">Review now</a>
    </div>
<?php endif; ?>

<div class="tl-metric-row">
    <div class="tl-metric" data-tl-reveal>
        <div class="tl-metric__top"><span class="tl-metric__value"><?php echo $m['students']; ?></span>
            <span class="tl-metric__ic"><i class="fa fa-user-graduate" aria-hidden="true"></i></span></div>
        <div class="tl-metric__label">Enrolled students</div>
        <div class="tl-metric__hint"><?php echo $m['active']; ?> in training &middot; <?php echo $m['completed']; ?> completed</div>
    </div>
    <div class="tl-metric" data-tl-reveal data-tl-delay="1">
        <div class="tl-metric__top"><span class="tl-metric__value"><?php echo $m['entities']; ?></span>
            <span class="tl-metric__ic tl-metric__ic--accent"><i class="fa fa-building" aria-hidden="true"></i></span></div>
        <div class="tl-metric__label">Approved entities</div>
        <div class="tl-metric__hint"><?php echo $m['pending_entities']; ?> pending approval</div>
    </div>
    <div class="tl-metric" data-tl-reveal data-tl-delay="2">
        <div class="tl-metric__top"><span class="tl-metric__value"><?php echo $m['opps']; ?></span>
            <span class="tl-metric__ic"><i class="fa fa-briefcase" aria-hidden="true"></i></span></div>
        <div class="tl-metric__label">Open opportunities</div>
    </div>
    <div class="tl-metric" data-tl-reveal data-tl-delay="3">
        <div class="tl-metric__top"><span class="tl-metric__value"><?php echo $m['supervisors']; ?></span>
            <span class="tl-metric__ic tl-metric__ic--ok"><i class="fa fa-chalkboard-teacher" aria-hidden="true"></i></span></div>
        <div class="tl-metric__label">Academic supervisors</div>
    </div>
</div>

<div class="tl-grid-3-1">
    <div>
        <div class="tl-panel" data-tl-reveal>
            <div class="tl-panel__head"><h2>Recent application activity</h2><a class="tl-link" href="student_tracking.php">Tracking <i class="fa fa-arrow-right" aria-hidden="true"></i></a></div>
            <div class="tl-panel__body tl-panel__body--flush">
                <?php if ($recent): ?>
                    <div class="tl-table-wrap" style="border:0;box-shadow:none;">
                        <table class="tl-table tl-table--cards">
                            <thead><tr><th>Student</th><th>Opportunity</th><th>Entity</th><th>Applied</th><th>Status</th></tr></thead>
                            <tbody>
                                <?php foreach ($recent as $r): ?>
                                <tr>
                                    <td data-label="Student"><strong><?php echo tl_esc($r['student_name']); ?></strong></td>
                                    <td data-label="Opportunity"><?php echo tl_esc($r['opportunity_title']); ?></td>
                                    <td data-label="Entity"><?php echo tl_esc($r['company_name']); ?></td>
                                    <td data-label="Applied"><?php echo tl_date($r['applied_at']); ?></td>
                                    <td data-label="Status"><?php echo tl_badge($r['status']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="tl-empty" style="border:0;padding:2rem;"><h3>No activity yet</h3><p>Student applications across your programme will appear here.</p></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div>
        <div class="tl-panel" data-tl-reveal>
            <div class="tl-panel__head"><h3>Manage</h3></div>
            <div class="tl-panel__body" style="display:grid;gap:.5rem;">
                <a href="students.php" class="tl-btn tl-btn--outline tl-btn--sm tl-btn--block">Students</a>
                <a href="companies.php" class="tl-btn tl-btn--outline tl-btn--sm tl-btn--block">Training entities</a>
                <a href="student_tracking.php" class="tl-btn tl-btn--outline tl-btn--sm tl-btn--block">Training tracking</a>
                <a href="student_synchronization.php" class="tl-btn tl-btn--outline tl-btn--sm tl-btn--block">Graduate synchronization</a>
                <a href="view_ratings.php" class="tl-btn tl-btn--outline tl-btn--sm tl-btn--block">Entity ratings</a>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
