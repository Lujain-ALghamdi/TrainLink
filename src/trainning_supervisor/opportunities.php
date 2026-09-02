<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'training_supervisor') {
    header("Location: ../signin.php");
    exit();
}
include '../database/db.php';
$supervisor_id = $_SESSION['user_id'];

// Handle closing an opportunity
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['close_opportunity_id'])) {
    $close_id = $_POST['close_opportunity_id'];
    $stmt = $pdo->prepare("UPDATE opportunities SET status = 'closed' WHERE id = ? AND training_supervisor_id = ?");
    $stmt->execute([$close_id, $supervisor_id]);
    header("Location: opportunities.php?closed=1");
    exit();
}

// Fetch opportunities + applicant counts
$stmt = $pdo->prepare("
    SELECT o.*,
           (SELECT COUNT(*) FROM applications a WHERE a.opportunity_id = o.id) AS applicants,
           (SELECT COUNT(*) FROM applications a WHERE a.opportunity_id = o.id AND a.status = 'accepted') AS accepted
    FROM opportunities o
    WHERE o.training_supervisor_id = ?
    ORDER BY o.created_at DESC");
$stmt->execute([$supervisor_id]);
$opportunities = $stmt->fetchAll();

$open = 0; $closed = 0; $totalApplicants = 0;
foreach ($opportunities as $o) {
    if ($o['status'] === 'open') $open++; else $closed++;
    $totalApplicants += (int) $o['applicants'];
}

$tl_title  = 'Opportunities';
$tl_active = 'opportunities';
$tl_actions = '<a href="add_opportunity.php" class="tl-btn tl-btn--primary tl-btn--sm"><i class="fa fa-plus" aria-hidden="true"></i> New opportunity</a>';
include 'includes/header.php';
?>

<div class="tl-dash-head" data-tl-reveal>
    <div>
        <div class="tl-dash-head__crumb">Training Entity</div>
        <h1>Opportunities</h1>
        <p>Training placements your organisation has published.</p>
    </div>
    <div class="tl-dash-head__actions"><?php echo $tl_actions; ?></div>
</div>

<?php if (isset($_GET['closed'])): ?>
    <div class="alert alert-success" role="alert" data-tl-toast data-type="success">Opportunity closed.</div>
<?php elseif (isset($_GET['added'])): ?>
    <div class="alert alert-success" role="alert" data-tl-toast data-type="success">Opportunity published.</div>
<?php endif; ?>

<div class="tl-metric-row">
    <div class="tl-metric" data-tl-reveal><div class="tl-metric__value"><?php echo count($opportunities); ?></div><div class="tl-metric__label">Total opportunities</div></div>
    <div class="tl-metric" data-tl-reveal data-tl-delay="1"><div class="tl-metric__value"><?php echo $open; ?></div><div class="tl-metric__label">Open</div></div>
    <div class="tl-metric" data-tl-reveal data-tl-delay="2"><div class="tl-metric__value"><?php echo $closed; ?></div><div class="tl-metric__label">Closed</div></div>
    <div class="tl-metric" data-tl-reveal data-tl-delay="3"><div class="tl-metric__value"><?php echo $totalApplicants; ?></div><div class="tl-metric__label">Applications received</div></div>
</div>

<div class="tl-panel" data-tl-reveal>
    <div class="tl-panel__head"><h2>All opportunities</h2></div>
    <div class="tl-panel__body tl-panel__body--flush">
        <?php if ($opportunities): ?>
            <div class="tl-table-wrap" style="border:0;box-shadow:none;">
                <table class="tl-table tl-table--cards">
                    <thead><tr><th>Title</th><th>Specialization</th><th>Dates</th><th>Applicants</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($opportunities as $opp): ?>
                        <tr>
                            <td data-label="Title"><strong><?php echo tl_esc($opp['title']); ?></strong></td>
                            <td data-label="Specialization"><?php echo tl_esc($opp['description']); ?></td>
                            <td data-label="Dates"><?php echo tl_date($opp['start_date']); ?> &ndash; <?php echo tl_date($opp['end_date']); ?></td>
                            <td data-label="Applicants"><?php echo (int) $opp['applicants']; ?> <span class="tl-text-muted">(<?php echo (int) $opp['accepted']; ?> accepted)</span></td>
                            <td data-label="Status"><?php echo tl_badge($opp['status']); ?></td>
                            <td data-label="">
                                <div class="tl-table__actions">
                                    <a href="applications.php" class="tl-btn tl-btn--outline tl-btn--sm">Applicants</a>
                                    <?php if ($opp['status'] !== 'closed'): ?>
                                        <form method="POST" data-tl-confirm="Close this opportunity? Students will no longer be able to apply.">
                                            <input type="hidden" name="close_opportunity_id" value="<?php echo (int) $opp['id']; ?>">
                                            <button type="submit" class="tl-btn tl-btn--danger tl-btn--sm"><i class="fa fa-lock" aria-hidden="true"></i> Close</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="tl-empty" style="border:0;">
                <svg class="tl-empty__art" viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"><rect x="26" y="34" width="68" height="60" rx="6"/><path d="M46 34v-8h28v8M40 58h40M40 74h24"/></svg>
                <h3>No opportunities yet</h3>
                <p>Publish your first training opportunity so students can discover and apply to it.</p>
                <a href="add_opportunity.php" class="tl-btn tl-btn--primary">Create an opportunity</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
