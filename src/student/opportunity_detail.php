<?php
$tl_title  = 'Opportunity';
$tl_active = 'opportunities';
include 'includes/header.php';

$opp_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

// Handle apply post request (unchanged business logic)
$error_msg = null;
$success_msg = null;
if ($opp_id && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply'])) {
    $any_check = $pdo->prepare("SELECT id FROM applications WHERE student_id = ? AND status IN ('pending', 'accepted', 'interview')");
    $any_check->execute([$user_id]);

    if ($any_check->fetch()) {
        $error_msg = "You have already applied to a training opportunity. You can only register for one at a time.";
    } else {
        $check_stmt = $pdo->prepare("SELECT id FROM applications WHERE student_id = ? AND opportunity_id = ?");
        $check_stmt->execute([$user_id, $opp_id]);
        if (!$check_stmt->fetch()) {
            $insert_stmt = $pdo->prepare("INSERT INTO applications (student_id, opportunity_id, status) VALUES (?, ?, 'pending')");
            $insert_stmt->execute([$user_id, $opp_id]);
            $success_msg = "Your application has been submitted successfully!";
        }
    }
}

$opp = null;
if ($opp_id) {
    $stmt = $pdo->prepare("
        SELECT o.*, t.company_name, t.location, t.logo_path,
        (SELECT COUNT(*) FROM applications WHERE opportunity_id = o.id AND student_id = ?) as has_applied,
        (SELECT COUNT(*) FROM applications WHERE student_id = ? AND status IN ('pending', 'accepted', 'interview')) as has_any_application
        FROM opportunities o
        JOIN training_supervisors t ON o.training_supervisor_id = t.user_id
        JOIN users u ON t.user_id = u.id
        WHERE o.id = ? AND t.company_status = 'approved' AND u.status = 1
    ");
    $stmt->execute([$user_id, $user_id, $opp_id]);
    $opp = $stmt->fetch() ?: null;
}

if (!$opp) {
    echo '<div class="tl-empty" data-tl-reveal><svg class="tl-empty__art" viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"><circle cx="54" cy="54" r="30"/><path d="M76 76l22 22"/></svg>'
       . '<h3>Opportunity not found</h3><p>It may have been closed or removed.</p>'
       . '<a href="opportunities.php" class="tl-btn tl-btn--primary">Back to opportunities</a></div>';
    include 'includes/footer.php';
    exit();
}

$months = 0;
if (!empty($opp['start_date']) && !empty($opp['end_date'])) {
    $d = (new DateTime($opp['start_date']))->diff(new DateTime($opp['end_date']));
    $months = $d->m + $d->y * 12;
    if ($months === 0 && $d->d > 0) $months = 1;
}
$has_applied = $opp['has_applied'] > 0;

function tl_od_list($text) {
    $out = '';
    foreach (explode("\n", (string) $text) as $line) {
        $line = trim($line);
        if ($line !== '') $out .= '<li>' . tl_esc($line) . '</li>';
    }
    return $out;
}
?>

<div class="tl-dash-head" data-tl-reveal>
    <div>
        <div class="tl-dash-head__crumb"><a href="opportunities.php" style="color:inherit;">Opportunities</a> / Detail</div>
        <h1><?php echo tl_esc($opp['title']); ?></h1>
        <p><i class="fa fa-building" aria-hidden="true"></i> <?php echo tl_esc($opp['company_name']); ?>
           &nbsp;·&nbsp; <i class="fa fa-map-marker-alt" aria-hidden="true"></i> <?php echo tl_esc($opp['location']); ?></p>
    </div>
    <div class="tl-dash-head__actions">
        <a href="opportunities.php" class="tl-btn tl-btn--ghost tl-btn--sm"><i class="fa fa-arrow-left" aria-hidden="true"></i> Back</a>
    </div>
</div>

<?php if ($success_msg): ?>
    <div class="alert alert-success" role="alert" data-tl-toast data-type="success"><?php echo tl_esc($success_msg); ?></div>
<?php endif; ?>
<?php if ($error_msg): ?>
    <div class="alert alert-warning" role="alert" data-tl-toast data-type="warning"><?php echo tl_esc($error_msg); ?></div>
<?php endif; ?>

<div class="tl-grid-3-1">
    <div>
        <div class="tl-panel" data-tl-reveal>
            <div class="tl-panel__head"><h2>Training objective</h2><?php echo tl_badge($opp['status'], ucfirst($opp['status'])); ?></div>
            <div class="tl-panel__body">
                <div style="line-height:1.8;color:var(--tl-text);"><?php echo nl2br(tl_esc($opp['description'])); ?></div>
                <?php if (!empty($opp['learning_outcomes'])): ?>
                    <h3 style="font-size:1.1rem;margin:1.5rem 0 .6rem;">Learning outcomes</h3>
                    <ul style="color:var(--tl-text);line-height:1.9;padding-left:1.1rem;"><?php echo tl_od_list($opp['learning_outcomes']); ?></ul>
                <?php endif; ?>
                <?php if (!empty($opp['requirements'])): ?>
                    <h3 style="font-size:1.1rem;margin:1.5rem 0 .6rem;">Requirements</h3>
                    <ul style="color:var(--tl-text);line-height:1.9;padding-left:1.1rem;"><?php echo tl_od_list($opp['requirements']); ?></ul>
                <?php endif; ?>
                <?php if (!empty($opp['goals'])): ?>
                    <h3 style="font-size:1.1rem;margin:1.5rem 0 .6rem;">Goals</h3>
                    <div style="color:var(--tl-text);line-height:1.8;"><?php echo nl2br(tl_esc($opp['goals'])); ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div>
        <div class="tl-panel" data-tl-reveal>
            <div class="tl-panel__head"><h3>Summary</h3></div>
            <div class="tl-panel__body">
                <ul class="tl-inline-list">
                    <li><span>Entity</span><span><?php echo tl_esc($opp['company_name']); ?></span></li>
                    <li><span>Location</span><span><?php echo tl_esc($opp['location']); ?></span></li>
                    <li><span>Start</span><span><?php echo tl_date($opp['start_date']); ?></span></li>
                    <li><span>End</span><span><?php echo tl_date($opp['end_date']); ?></span></li>
                    <li><span>Duration</span><span><?php echo $months > 0 ? $months . ' months' : 'Flexible'; ?></span></li>
                    <li><span>Deadline</span><span><?php echo !empty($opp['deadline']) ? tl_date($opp['deadline']) : 'Rolling'; ?></span></li>
                </ul>
                <div class="tl-mt-3">
                    <?php if ($has_applied): ?>
                        <button disabled class="tl-btn tl-btn--success tl-btn--block"><i class="fa fa-check-circle" aria-hidden="true"></i> Applied</button>
                        <p class="tl-help" style="text-align:center;margin-top:.5rem;">Submitted for review — track it in Applications.</p>
                    <?php elseif ($opp['has_any_application'] > 0): ?>
                        <button disabled class="tl-btn tl-btn--outline tl-btn--block"><i class="fa fa-ban" aria-hidden="true"></i> Already registered elsewhere</button>
                        <p class="tl-help" style="text-align:center;margin-top:.5rem;">You can only register for one training opportunity at a time.</p>
                    <?php elseif ($opp['status'] === 'open'): ?>
                        <form method="post">
                            <button type="submit" name="apply" class="tl-btn tl-btn--primary tl-btn--block tl-btn--lg">
                                Apply now <i class="fa fa-arrow-right tl-btn-arrow" aria-hidden="true"></i>
                            </button>
                        </form>
                    <?php else: ?>
                        <button disabled class="tl-btn tl-btn--outline tl-btn--block">Not accepting applications</button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
