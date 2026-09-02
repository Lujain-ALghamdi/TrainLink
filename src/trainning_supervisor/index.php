<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'training_supervisor') {
    header("Location: ../signin.php");
    exit();
}
include '../database/db.php';
$sid = $_SESSION['user_id'];

$m = ['opps' => 0, 'open' => 0, 'applicants' => 0, 'pending' => 0, 'accepted' => 0, 'visits' => 0];
$recent = [];
$profile = null;

try {
    $st = $pdo->prepare("SELECT status, COUNT(*) c FROM opportunities WHERE training_supervisor_id = ? GROUP BY status");
    $st->execute([$sid]);
    foreach ($st->fetchAll() as $r) { $m['opps'] += (int) $r['c']; if ($r['status'] === 'open') $m['open'] = (int) $r['c']; }

    $st = $pdo->prepare("
        SELECT app.status, COUNT(*) c
        FROM applications app JOIN opportunities o ON app.opportunity_id = o.id
        WHERE o.training_supervisor_id = ? GROUP BY app.status");
    $st->execute([$sid]);
    foreach ($st->fetchAll() as $r) {
        $m['applicants'] += (int) $r['c'];
        if ($r['status'] === 'pending')  $m['pending']  = (int) $r['c'];
        if ($r['status'] === 'accepted') $m['accepted'] = (int) $r['c'];
    }

    $st = $pdo->prepare("SELECT COUNT(*) FROM visits WHERE training_supervisor_id = ? AND status = 'upcoming'");
    $st->execute([$sid]);
    $m['visits'] = (int) $st->fetchColumn();

    $st = $pdo->prepare("
        SELECT app.status, app.applied_at, u.full_name AS student_name, o.title AS opportunity_title, app.student_id
        FROM applications app
        JOIN opportunities o ON app.opportunity_id = o.id
        JOIN users u ON app.student_id = u.id
        WHERE o.training_supervisor_id = ?
        ORDER BY app.applied_at DESC LIMIT 6");
    $st->execute([$sid]);
    $recent = $st->fetchAll();

    $st = $pdo->prepare("SELECT t.*, u.email FROM training_supervisors t JOIN users u ON t.user_id = u.id WHERE t.user_id = ?");
    $st->execute([$sid]);
    $profile = $st->fetch() ?: null;
} catch (Exception $e) { /* defaults */ }

$profFields = $profile ? [$profile['company_name'], $profile['department'], $profile['location'], $profile['website'], $profile['logo_path']] : [];
$profFilled = count(array_filter($profFields, fn($v) => trim((string) $v) !== ''));
$profPct = $profFields ? round($profFilled / count($profFields) * 100) : 0;

$tl_title  = 'Dashboard';
$tl_active = 'index';
include 'includes/header.php';
?>

<div class="tl-dash-head" data-tl-reveal>
    <div>
        <div class="tl-dash-head__crumb">Training Entity</div>
        <h1><?php echo tl_esc($profile['company_name'] ?? 'Welcome'); ?></h1>
        <p>Your recruitment and training activity at a glance.</p>
    </div>
    <div class="tl-dash-head__actions">
        <a href="add_opportunity.php" class="tl-btn tl-btn--primary tl-btn--sm"><i class="fa fa-plus" aria-hidden="true"></i> New opportunity</a>
    </div>
</div>

<div class="tl-metric-row">
    <div class="tl-metric" data-tl-reveal>
        <div class="tl-metric__top"><span class="tl-metric__value"><?php echo $m['open']; ?></span>
            <span class="tl-metric__ic"><i class="fa fa-briefcase" aria-hidden="true"></i></span></div>
        <div class="tl-metric__label">Open opportunities</div>
        <div class="tl-metric__hint"><?php echo $m['opps']; ?> total published</div>
    </div>
    <div class="tl-metric" data-tl-reveal data-tl-delay="1">
        <div class="tl-metric__top"><span class="tl-metric__value"><?php echo $m['pending']; ?></span>
            <span class="tl-metric__ic tl-metric__ic--warn"><i class="fa fa-inbox" aria-hidden="true"></i></span></div>
        <div class="tl-metric__label">Applications to review</div>
        <div class="tl-metric__hint"><?php echo $m['applicants']; ?> received in total</div>
    </div>
    <div class="tl-metric" data-tl-reveal data-tl-delay="2">
        <div class="tl-metric__top"><span class="tl-metric__value"><?php echo $m['accepted']; ?></span>
            <span class="tl-metric__ic tl-metric__ic--ok"><i class="fa fa-user-check" aria-hidden="true"></i></span></div>
        <div class="tl-metric__label">Accepted trainees</div>
    </div>
    <div class="tl-metric" data-tl-reveal data-tl-delay="3">
        <div class="tl-metric__top"><span class="tl-metric__value"><?php echo $m['visits']; ?></span>
            <span class="tl-metric__ic tl-metric__ic--accent"><i class="fa fa-calendar-check" aria-hidden="true"></i></span></div>
        <div class="tl-metric__label">Upcoming supervisor visits</div>
    </div>
</div>

<div class="tl-grid-3-1">
    <div>
        <div class="tl-panel" data-tl-reveal>
            <div class="tl-panel__head"><h2>Recent applications</h2><a class="tl-link" href="applications.php">Review all <i class="fa fa-arrow-right" aria-hidden="true"></i></a></div>
            <div class="tl-panel__body tl-panel__body--flush">
                <?php if ($recent): ?>
                    <div class="tl-table-wrap" style="border:0;box-shadow:none;">
                        <table class="tl-table tl-table--cards">
                            <thead><tr><th>Student</th><th>Opportunity</th><th>Applied</th><th>Status</th></tr></thead>
                            <tbody>
                                <?php foreach ($recent as $r): ?>
                                <tr>
                                    <td data-label="Student"><a class="tl-link" href="student_details.php?id=<?php echo (int) $r['student_id']; ?>"><?php echo tl_esc($r['student_name']); ?></a></td>
                                    <td data-label="Opportunity"><?php echo tl_esc($r['opportunity_title']); ?></td>
                                    <td data-label="Applied"><?php echo tl_date($r['applied_at']); ?></td>
                                    <td data-label="Status"><?php echo tl_badge($r['status']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="tl-empty" style="border:0;padding:2rem;"><h3>No applications yet</h3><p>When students apply to your opportunities they’ll show up here.</p></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div>
        <div class="tl-panel" data-tl-reveal>
            <div class="tl-panel__head"><h3>Company profile</h3></div>
            <div class="tl-panel__body">
                <div style="font-size:.82rem;color:var(--tl-muted);margin-bottom:.3rem;"><?php echo $profPct; ?>% complete</div>
                <div class="progress"><div class="progress-bar" style="width:<?php echo $profPct; ?>%"></div></div>
                <a href="profile.php" class="tl-btn tl-btn--outline tl-btn--sm tl-btn--block tl-mt-3">Edit company profile</a>
            </div>
        </div>
        <div class="tl-panel" data-tl-reveal>
            <div class="tl-panel__head"><h3>Quick actions</h3></div>
            <div class="tl-panel__body" style="display:grid;gap:.5rem;">
                <a href="opportunities.php" class="tl-btn tl-btn--outline tl-btn--sm tl-btn--block">Manage opportunities</a>
                <a href="student_performance.php" class="tl-btn tl-btn--outline tl-btn--sm tl-btn--block">Trainee performance</a>
                <a href="visits.php" class="tl-btn tl-btn--outline tl-btn--sm tl-btn--block">Supervisor visits</a>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
