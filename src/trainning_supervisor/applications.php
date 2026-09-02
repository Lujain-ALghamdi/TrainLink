<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'training_supervisor') {
    header("Location: ../signin.php");
    exit();
}
include '../database/db.php';
$supervisor_id = $_SESSION['user_id'];

// Handle Accept Request (unchanged logic)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accept_request_id'])) {
    $app_id = $_POST['accept_request_id'];

    $stmt = $pdo->prepare("
        SELECT app.student_id, o.title as opportunity_title
        FROM applications app
        JOIN opportunities o ON app.opportunity_id = o.id
        WHERE app.id = ? AND o.training_supervisor_id = ?
    ");
    $stmt->execute([$app_id, $supervisor_id]);
    $app_info = $stmt->fetch();

    if ($app_info) {
        $stmt = $pdo->prepare("UPDATE applications SET status = 'accepted' WHERE id = ?");
        $stmt->execute([$app_id]);

        $notif_stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, link) VALUES (?, ?, ?, ?)");
        $title = "Application Accepted";
        $message = "Congratulations! Your application for '" . $app_info['opportunity_title'] . "' has been accepted.";
        $link = "requests.php";
        $notif_stmt->execute([$app_info['student_id'], $title, $message, $link]);

        header("Location: applications.php?msg=accepted");
        exit();
    }
}

// Handle Reject Request (unchanged logic)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reject_request_id']) && isset($_POST['reason'])) {
    $app_id = $_POST['reject_request_id'];
    $reason = $_POST['reason'];

    $stmt = $pdo->prepare("
        SELECT app.student_id, o.title as opportunity_title
        FROM applications app
        JOIN opportunities o ON app.opportunity_id = o.id
        WHERE app.id = ? AND o.training_supervisor_id = ?
    ");
    $stmt->execute([$app_id, $supervisor_id]);
    $app_info = $stmt->fetch();

    if ($app_info) {
        $stmt = $pdo->prepare("UPDATE applications SET status = 'rejected', notes = ? WHERE id = ?");
        $stmt->execute([$reason, $app_id]);

        $notif_stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, link) VALUES (?, ?, ?, ?)");
        $title = "Application Rejected";
        $message = "We regret to inform you that your application for '" . $app_info['opportunity_title'] . "' has been rejected. Reason: " . $reason;
        $link = "requests.php";
        $notif_stmt->execute([$app_info['student_id'], $title, $message, $link]);

        header("Location: applications.php?msg=rejected");
        exit();
    }
}

// Fetch Applications
$stmt = $pdo->prepare("
    SELECT app.id as application_id, app.status, app.applied_at, app.notes as rejection_reason,
           s.user_id as student_id, u.full_name as student_name, u.email as student_email,
           o.title as opportunity_title, s.gpa, s.specialization, s.cv_file_path
    FROM applications app
    JOIN students s ON app.student_id = s.user_id
    JOIN users u ON s.user_id = u.id
    JOIN opportunities o ON app.opportunity_id = o.id
    WHERE o.training_supervisor_id = ?
    ORDER BY app.applied_at DESC
");
$stmt->execute([$supervisor_id]);
$all_applications = $stmt->fetchAll();

$new_requests = $accepted_requests = $rejected_requests = $other_requests = [];
foreach ($all_applications as $app) {
    if ($app['status'] === 'pending') $new_requests[] = $app;
    elseif ($app['status'] === 'accepted') $accepted_requests[] = $app;
    elseif ($app['status'] === 'rejected') $rejected_requests[] = $app;
    else $other_requests[] = $app;
}

$tl_title  = 'Applicants';
$tl_active = 'applications';
include 'includes/header.php';

function tl_app_row($req, $withReason = false, $withActions = false) {
    $cv = $req['cv_file_path']
        ? '<a class="tl-link" href="../' . tl_esc($req['cv_file_path']) . '" target="_blank"><i class="fa fa-download" aria-hidden="true"></i> CV</a>'
        : '<span class="tl-text-muted">No CV</span>';
    echo '<tr>';
    echo '<td data-label="Student"><a class="tl-link" href="student_details.php?id=' . (int) $req['student_id'] . '">' . tl_esc($req['student_name']) . '</a></td>';
    echo '<td data-label="Email">' . tl_esc($req['student_email']) . '</td>';
    echo '<td data-label="Specialization">' . tl_esc($req['specialization']) . '</td>';
    echo '<td data-label="GPA">' . tl_esc($req['gpa']) . '</td>';
    echo '<td data-label="CV">' . $cv . '</td>';
    echo '<td data-label="Opportunity">' . tl_esc($req['opportunity_title']) . '</td>';
    echo '<td data-label="Status">' . tl_badge($req['status']) . '</td>';
    if ($withReason) echo '<td data-label="Reason">' . tl_esc($req['rejection_reason'] ?: '—') . '</td>';
    if ($withActions) {
        echo '<td data-label=""><div class="tl-table__actions">';
        echo '<form method="POST" action="applications.php" data-tl-confirm="Accept this applicant?">';
        echo '<input type="hidden" name="accept_request_id" value="' . (int) $req['application_id'] . '">';
        echo '<button type="submit" class="tl-btn tl-btn--success tl-btn--sm"><i class="fa fa-check" aria-hidden="true"></i> Accept</button></form>';
        echo '<button onclick="openRejectModal(' . (int) $req['application_id'] . ')" class="tl-btn tl-btn--danger tl-btn--sm"><i class="fa fa-times" aria-hidden="true"></i> Reject</button>';
        echo '</div></td>';
    }
    echo '</tr>';
}
?>

<div class="tl-dash-head" data-tl-reveal>
    <div>
        <div class="tl-dash-head__crumb">Training Entity</div>
        <h1>Applicants</h1>
        <p>Review and respond to student applications for your opportunities.</p>
    </div>
</div>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'accepted'): ?>
    <div class="alert alert-success" role="alert" data-tl-toast data-type="success">Application accepted — the student has been notified.</div>
<?php elseif (isset($_GET['msg']) && $_GET['msg'] === 'rejected'): ?>
    <div class="alert alert-warning" role="alert" data-tl-toast data-type="warning">Application rejected — the student has been notified.</div>
<?php endif; ?>

<div class="tl-metric-row">
    <div class="tl-metric" data-tl-reveal><div class="tl-metric__value"><?php echo count($new_requests); ?></div><div class="tl-metric__label">New requests</div></div>
    <div class="tl-metric" data-tl-reveal data-tl-delay="1"><div class="tl-metric__value"><?php echo count($accepted_requests); ?></div><div class="tl-metric__label">Accepted</div></div>
    <div class="tl-metric" data-tl-reveal data-tl-delay="2"><div class="tl-metric__value"><?php echo count($rejected_requests); ?></div><div class="tl-metric__label">Rejected</div></div>
    <div class="tl-metric" data-tl-reveal data-tl-delay="3"><div class="tl-metric__value"><?php echo count($all_applications); ?></div><div class="tl-metric__label">Total applications</div></div>
</div>

<div class="tl-panel" data-tl-reveal>
    <div class="tl-panel__body">
        <ul class="nav nav-tabs mb-3" id="appTab" role="tablist">
            <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#new" role="tab">New (<?php echo count($new_requests); ?>)</a></li>
            <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#accepted" role="tab">Accepted (<?php echo count($accepted_requests); ?>)</a></li>
            <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#rejected" role="tab">Rejected (<?php echo count($rejected_requests); ?>)</a></li>
        </ul>
        <div class="tab-content">
            <div class="tab-pane fade show active" id="new" role="tabpanel">
                <?php if ($new_requests): ?>
                    <div class="tl-table-wrap" style="border:0;box-shadow:none;">
                        <table class="tl-table tl-table--cards">
                            <thead><tr><th>Student</th><th>Email</th><th>Specialization</th><th>GPA</th><th>CV</th><th>Opportunity</th><th>Status</th><th></th></tr></thead>
                            <tbody><?php foreach ($new_requests as $r) tl_app_row($r, false, true); ?></tbody>
                        </table>
                    </div>
                <?php else: ?><p class="tl-text-muted" style="margin:1rem 0 0;">No new requests.</p><?php endif; ?>
            </div>
            <div class="tab-pane fade" id="accepted" role="tabpanel">
                <?php if ($accepted_requests): ?>
                    <div class="tl-table-wrap" style="border:0;box-shadow:none;">
                        <table class="tl-table tl-table--cards">
                            <thead><tr><th>Student</th><th>Email</th><th>Specialization</th><th>GPA</th><th>CV</th><th>Opportunity</th><th>Status</th></tr></thead>
                            <tbody><?php foreach ($accepted_requests as $r) tl_app_row($r); ?></tbody>
                        </table>
                    </div>
                <?php else: ?><p class="tl-text-muted" style="margin:1rem 0 0;">No accepted applicants yet.</p><?php endif; ?>
            </div>
            <div class="tab-pane fade" id="rejected" role="tabpanel">
                <?php if ($rejected_requests): ?>
                    <div class="tl-table-wrap" style="border:0;box-shadow:none;">
                        <table class="tl-table tl-table--cards">
                            <thead><tr><th>Student</th><th>Email</th><th>Specialization</th><th>GPA</th><th>CV</th><th>Opportunity</th><th>Status</th><th>Reason</th></tr></thead>
                            <tbody><?php foreach ($rejected_requests as $r) tl_app_row($r, true); ?></tbody>
                        </table>
                    </div>
                <?php else: ?><p class="tl-text-muted" style="margin:1rem 0 0;">No rejected applications.</p><?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Rejection Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1" role="dialog" aria-labelledby="rejectModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="rejectModalLabel">Reject application</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <form id="rejectForm" method="POST" action="applications.php">
                    <div class="form-group">
                        <label for="rejectionReason">Reason for rejection <span style="color:var(--tl-danger);">*</span></label>
                        <textarea name="reason" class="form-control" id="rejectionReason" rows="3" required
                                  placeholder="This is shared with the student in their notification."></textarea>
                    </div>
                    <input type="hidden" name="reject_request_id" id="rejectRequestId">
                    <button type="submit" class="btn btn-danger">Reject application</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
$tl_foot_extra = <<<'HTML'
<script>
function openRejectModal(id) {
    document.getElementById('rejectRequestId').value = id;
    document.getElementById('rejectionReason').value = '';
    $('#rejectModal').modal('show');
}
</script>
HTML;
include 'includes/footer.php';
