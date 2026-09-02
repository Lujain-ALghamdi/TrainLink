<?php
$page_title = "Training Entities - University Admin";
$tl_active  = 'companies';
include 'includes/header.php';

$message = '';
$messageType = '';

// Handle Accept/Reject Actions (unchanged logic)
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $supervisor_user_id = $_GET['id'];

    $userStatus = ($action == 'accept') ? 1 : 2;
    $companyStatus = ($action == 'accept') ? 'approved' : 'rejected';

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("UPDATE users SET status = ? WHERE id = ? AND role = 'training_supervisor'");
        $stmt->execute([$userStatus, $supervisor_user_id]);
        $stmt = $pdo->prepare("UPDATE training_supervisors SET company_status = ? WHERE user_id = ?");
        $stmt->execute([$companyStatus, $supervisor_user_id]);
        $pdo->commit();
        $message = "Training entity " . ($action == 'accept' ? "approved" : "rejected") . ".";
        $messageType = "success";
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $message = "The entity status could not be updated. Please try again.";
        $messageType = "danger";
    }
}

// Fetch all training supervisors + open opportunity counts
try {
    $stmt = $pdo->prepare("SELECT ts.*, u.email, u.status,
                                  (SELECT COUNT(*) FROM opportunities o WHERE o.training_supervisor_id = ts.user_id AND o.status = 'open') AS open_count
                            FROM training_supervisors ts
                            JOIN users u ON ts.user_id = u.id
                            ORDER BY ts.company_name ASC");
    $stmt->execute();
    $companies = $stmt->fetchAll();
} catch (Exception $e) {
    $companies = [];
    $error = "Training entities could not be loaded right now.";
}

// Real platform figures (no hardcoded values)
try {
    $opps_count = $pdo->query("SELECT COUNT(*) FROM opportunities o JOIN training_supervisors ts ON o.training_supervisor_id = ts.user_id JOIN users u ON ts.user_id = u.id WHERE o.status = 'open' AND ts.company_status = 'approved' AND u.status = 1")->fetchColumn();
    $approved_count = $pdo->query("SELECT COUNT(*) FROM training_supervisors ts JOIN users u ON ts.user_id = u.id WHERE ts.company_status = 'approved' AND u.status = 1")->fetchColumn();
    $students_count = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
    $pending_count = 0;
    foreach ($companies as $c) { if ((int) $c['status'] === 0) $pending_count++; }
} catch (Exception $e) {
    $opps_count = $approved_count = $students_count = $pending_count = 0;
}
?>

<div class="tl-dash-head" data-tl-reveal>
    <div>
        <div class="tl-dash-head__crumb">University Training Unit</div>
        <h1>Training Entities</h1>
        <p>Review, approve and manage the organisations hosting your students.</p>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo htmlspecialchars($messageType); ?>" role="alert" data-tl-toast data-type="<?php echo htmlspecialchars($messageType); ?>"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

<div class="tl-metric-row">
    <div class="tl-metric" data-tl-reveal><div class="tl-metric__value"><?php echo (int) $approved_count; ?></div><div class="tl-metric__label">Approved entities</div></div>
    <div class="tl-metric" data-tl-reveal data-tl-delay="1"><div class="tl-metric__value"><?php echo (int) $pending_count; ?></div><div class="tl-metric__label">Awaiting approval</div></div>
    <div class="tl-metric" data-tl-reveal data-tl-delay="2"><div class="tl-metric__value"><?php echo (int) $opps_count; ?></div><div class="tl-metric__label">Open opportunities</div></div>
    <div class="tl-metric" data-tl-reveal data-tl-delay="3"><div class="tl-metric__value"><?php echo (int) $students_count; ?></div><div class="tl-metric__label">Registered students</div></div>
</div>

<div class="tl-panel" data-tl-reveal>
    <div class="tl-panel__head"><h2>All training entities</h2></div>
    <div class="tl-panel__body tl-panel__body--flush">
        <?php if ($companies): ?>
            <div class="tl-table-wrap" style="border:0;box-shadow:none;">
                <table class="tl-table tl-table--cards">
                    <thead><tr><th>Entity</th><th>Industry</th><th>Location</th><th>Open</th><th>Email</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($companies as $comp):
                            $statusBadge = (int) $comp['status'] === 1 ? tl_badge('approved', 'Active')
                                : ((int) $comp['status'] === 0 ? tl_badge('pending', 'Pending') : tl_badge('rejected', 'Rejected'));
                        ?>
                        <tr>
                            <td data-label="Entity">
                                <div class="tl-flex tl-items-center tl-gap-sm">
                                    <img src="<?php echo tl_logo_src($comp['logo_path']); ?>" alt=""
                                         style="width:40px;height:40px;border-radius:10px;object-fit:contain;background:var(--tl-surface-2);border:1px solid var(--tl-border);padding:5px;"
                                         onerror="this.src='../img/logo-placeholder.svg'">
                                    <strong><?php echo tl_esc($comp['company_name']); ?></strong>
                                </div>
                            </td>
                            <td data-label="Industry"><?php echo tl_esc($comp['department'] ?: '—'); ?></td>
                            <td data-label="Location"><?php echo tl_esc($comp['location'] ?: '—'); ?></td>
                            <td data-label="Open"><?php echo (int) $comp['open_count']; ?></td>
                            <td data-label="Email"><?php echo tl_esc($comp['email']); ?></td>
                            <td data-label="Status"><?php echo $statusBadge; ?></td>
                            <td data-label="">
                                <div class="tl-table__actions">
                                    <?php if ((int) $comp['status'] !== 1): ?>
                                        <a class="tl-btn tl-btn--success tl-btn--sm" href="?action=accept&id=<?php echo (int) $comp['user_id']; ?>"
                                           data-tl-href-confirm="Approve this training entity?"><i class="fa fa-check" aria-hidden="true"></i> Approve</a>
                                    <?php endif; ?>
                                    <?php if ((int) $comp['status'] !== 2): ?>
                                        <a class="tl-btn tl-btn--danger tl-btn--sm" href="?action=reject&id=<?php echo (int) $comp['user_id']; ?>"
                                           data-tl-href-confirm="Reject this training entity?"><i class="fa fa-times" aria-hidden="true"></i> Reject</a>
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
                <svg class="tl-empty__art" viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"><path d="M30 92V40l30-16 30 16v52"/><path d="M20 92h80"/><path d="M48 92V70h24v22"/></svg>
                <h3>No training entities registered</h3>
                <p>Entities that register on the public site will appear here for your approval.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
$tl_foot_extra = <<<'HTML'
<script>
document.querySelectorAll('[data-tl-href-confirm]').forEach(function (a) {
    a.addEventListener('click', function (e) {
        if (!window.confirm(a.getAttribute('data-tl-href-confirm'))) e.preventDefault();
    });
});
</script>
HTML;
include 'includes/footer.php';
