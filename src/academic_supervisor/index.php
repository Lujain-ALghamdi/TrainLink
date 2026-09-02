<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'academic_supervisor') {
    header("Location: ../signin.php");
    exit();
}
include '../database/db.php';
$sid = $_SESSION['user_id'];

$m = ['students' => 0, 'active' => 0, 'completed' => 0, 'pending_reports' => 0, 'upcoming_visits' => 0];
$upcoming = [];
$recent_reports = [];
$roster = [];

try {
    $st = $pdo->prepare("
        SELECT u.full_name, s.user_id, s.academic_id, o.end_date, t.company_name
        FROM students s
        JOIN users u ON s.user_id = u.id
        LEFT JOIN applications app ON app.student_id = s.user_id AND app.status = 'accepted'
        LEFT JOIN opportunities o ON app.opportunity_id = o.id
        LEFT JOIN training_supervisors t ON o.training_supervisor_id = t.user_id
        WHERE s.academic_supervisor_id = ?
        ORDER BY u.full_name ASC");
    $st->execute([$sid]);
    $roster = $st->fetchAll();
    $m['students'] = count($roster);
    foreach ($roster as $r) {
        if (!$r['company_name']) continue;
        if ($r['end_date'] && strtotime($r['end_date']) < time()) $m['completed']++;
        else $m['active']++;
    }

    $st = $pdo->prepare("SELECT COUNT(*) FROM reports r JOIN students s ON r.student_id = s.user_id
                         WHERE s.academic_supervisor_id = ? AND r.status = 'pending'");
    $st->execute([$sid]);
    $m['pending_reports'] = (int) $st->fetchColumn();

    $st = $pdo->prepare("
        SELECT v.scheduled_date, v.notes, ts.company_name, u.full_name AS ts_name
        FROM visits v
        JOIN training_supervisors ts ON v.training_supervisor_id = ts.user_id
        JOIN users u ON ts.user_id = u.id
        WHERE v.academic_supervisor_id = ? AND v.status = 'upcoming'
        ORDER BY v.scheduled_date ASC LIMIT 5");
    $st->execute([$sid]);
    $upcoming = $st->fetchAll();
    $m['upcoming_visits'] = count($upcoming);

    $st = $pdo->prepare("
        SELECT r.title, r.type, r.status, r.submission_date, u.full_name AS student_name
        FROM reports r
        JOIN students s ON r.student_id = s.user_id
        JOIN users u ON s.user_id = u.id
        WHERE s.academic_supervisor_id = ?
        ORDER BY r.submission_date DESC LIMIT 6");
    $st->execute([$sid]);
    $recent_reports = $st->fetchAll();
} catch (Exception $e) { /* defaults */ }

$tl_title  = 'Dashboard';
$tl_active = 'index';
include 'includes/header.php';
?>

<div class="tl-dash-head" data-tl-reveal>
    <div>
        <div class="tl-dash-head__crumb">Academic Supervisor</div>
        <h1>Welcome back, <?php echo tl_esc(explode(' ', $_SESSION['full_name'] ?? 'there')[0]); ?></h1>
        <p>Your supervision workload at a glance.</p>
    </div>
    <div class="tl-dash-head__actions">
        <a href="visits.php" class="tl-btn tl-btn--primary tl-btn--sm">Schedule a visit</a>
    </div>
</div>

<div class="tl-metric-row">
    <div class="tl-metric" data-tl-reveal>
        <div class="tl-metric__top"><span class="tl-metric__value"><?php echo $m['students']; ?></span>
            <span class="tl-metric__ic"><i class="fa fa-user-graduate" aria-hidden="true"></i></span></div>
        <div class="tl-metric__label">Assigned students</div>
        <div class="tl-metric__hint"><?php echo $m['active']; ?> training &middot; <?php echo $m['completed']; ?> completed</div>
    </div>
    <div class="tl-metric" data-tl-reveal data-tl-delay="1">
        <div class="tl-metric__top"><span class="tl-metric__value"><?php echo $m['upcoming_visits']; ?></span>
            <span class="tl-metric__ic tl-metric__ic--accent"><i class="fa fa-calendar-check" aria-hidden="true"></i></span></div>
        <div class="tl-metric__label">Upcoming visits</div>
    </div>
    <div class="tl-metric" data-tl-reveal data-tl-delay="2">
        <div class="tl-metric__top"><span class="tl-metric__value"><?php echo $m['pending_reports']; ?></span>
            <span class="tl-metric__ic tl-metric__ic--warn"><i class="fa fa-file-signature" aria-hidden="true"></i></span></div>
        <div class="tl-metric__label">Reports pending review</div>
    </div>
    <div class="tl-metric" data-tl-reveal data-tl-delay="3">
        <div class="tl-metric__top"><span class="tl-metric__value"><?php echo $m['active']; ?></span>
            <span class="tl-metric__ic tl-metric__ic--ok"><i class="fa fa-play-circle" aria-hidden="true"></i></span></div>
        <div class="tl-metric__label">Active placements</div>
    </div>
</div>

<div class="tl-grid-3-1">
    <div>
        <div class="tl-panel" data-tl-reveal>
            <div class="tl-panel__head"><h2>My students</h2><a class="tl-link" href="students.php">Open list <i class="fa fa-arrow-right" aria-hidden="true"></i></a></div>
            <div class="tl-panel__body tl-panel__body--flush">
                <?php if ($roster): ?>
                    <div class="tl-table-wrap" style="border:0;box-shadow:none;">
                        <table class="tl-table tl-table--cards">
                            <thead><tr><th>Student</th><th>Academic ID</th><th>Training entity</th><th>Status</th><th></th></tr></thead>
                            <tbody>
                                <?php foreach (array_slice($roster, 0, 8) as $r):
                                    $company = $r['company_name'] ?: null;
                                    $isComp = $company && $r['end_date'] && strtotime($r['end_date']) < time();
                                    $b = !$company ? tl_badge('pending', 'Awaiting placement') : ($isComp ? tl_badge('completed', 'Completed') : tl_badge('active', 'Active'));
                                ?>
                                <tr>
                                    <td data-label="Student"><strong><?php echo tl_esc($r['full_name']); ?></strong></td>
                                    <td data-label="Academic ID"><?php echo tl_esc($r['academic_id']); ?></td>
                                    <td data-label="Training entity"><?php echo $company ? tl_esc($company) : '<span class="tl-text-muted">—</span>'; ?></td>
                                    <td data-label="Status"><?php echo $b; ?></td>
                                    <td data-label=""><a href="student_details.php?id=<?php echo (int) $r['user_id']; ?>" class="tl-btn tl-btn--outline tl-btn--sm">View</a></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="tl-empty" style="border:0;padding:2rem;"><h3>No students assigned</h3><p>The training unit hasn’t assigned any students to you yet.</p></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="tl-panel" data-tl-reveal>
            <div class="tl-panel__head"><h2>Recent report activity</h2></div>
            <div class="tl-panel__body">
                <?php if ($recent_reports): ?>
                    <div class="tl-activity">
                        <?php foreach ($recent_reports as $r): ?>
                            <div class="tl-activity__item">
                                <span class="tl-activity__dot"></span>
                                <div>
                                    <p><strong><?php echo tl_esc($r['student_name']); ?></strong> submitted
                                       <?php echo tl_esc(ucfirst($r['type'])); ?> report &ldquo;<?php echo tl_esc($r['title']); ?>&rdquo;
                                       — <?php echo tl_badge($r['status'] === 'evaluated' ? 'evaluated' : 'pending', ucfirst($r['status'])); ?></p>
                                    <time><?php echo tl_date($r['submission_date'], true); ?></time>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="tl-text-muted" style="margin:0;">No reports submitted by your students yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div>
        <div class="tl-panel" data-tl-reveal>
            <div class="tl-panel__head"><h3>Upcoming visits</h3><a class="tl-link" href="visits.php">All</a></div>
            <div class="tl-panel__body">
                <?php if ($upcoming): ?>
                    <ul class="tl-inline-list">
                        <?php foreach ($upcoming as $v): ?>
                            <li>
                                <span><?php echo tl_esc($v['company_name']); ?><br><small style="color:var(--tl-muted);"><?php echo tl_esc($v['ts_name']); ?></small></span>
                                <span><?php echo tl_date($v['scheduled_date'], true); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="tl-text-muted" style="margin:0;font-size:.9rem;">No upcoming visits scheduled.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
