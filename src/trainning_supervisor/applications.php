<?php
include 'includes/header.php';

// Handle Accept Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accept_request_id'])) {
    $app_id = $_POST['accept_request_id'];

    // Fetch student_id and opportunity_title before update
    $stmt = $pdo->prepare("
        SELECT app.student_id, o.title as opportunity_title
        FROM applications app
        JOIN opportunities o ON app.opportunity_id = o.id
        WHERE app.id = ? AND o.training_supervisor_id = ?
    ");
    $stmt->execute([$app_id, $supervisor_id]);
    $app_info = $stmt->fetch();

    if ($app_info) {
        $stmt = $pdo->prepare("
            UPDATE applications
            SET status = 'accepted'
            WHERE id = ?
        ");
        $stmt->execute([$app_id]);

        // Create notification for the student
        $notif_stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, title, message, link)
            VALUES (?, ?, ?, ?)
        ");
        $title = "Application Accepted";
        $message = "Congratulations! Your application for '" . $app_info['opportunity_title'] . "' has been accepted.";
        $link = "requests.php"; // Assuming student can see their requests here
        $notif_stmt->execute([$app_info['student_id'], $title, $message, $link]);

        header("Location: applications.php?msg=accepted");
        exit();
    }
}

// Handle Reject Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reject_request_id']) && isset($_POST['reason'])) {
    $app_id = $_POST['reject_request_id'];
    $reason = $_POST['reason'];

    // Fetch student_id and opportunity_title before update
    $stmt = $pdo->prepare("
        SELECT app.student_id, o.title as opportunity_title
        FROM applications app
        JOIN opportunities o ON app.opportunity_id = o.id
        WHERE app.id = ? AND o.training_supervisor_id = ?
    ");
    $stmt->execute([$app_id, $supervisor_id]);
    $app_info = $stmt->fetch();

    if ($app_info) {
        $stmt = $pdo->prepare("
            UPDATE applications
            SET status = 'rejected', notes = ?
            WHERE id = ?
        ");
        $stmt->execute([$reason, $app_id]);

        // Create notification for the student
        $notif_stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, title, message, link)
            VALUES (?, ?, ?, ?)
        ");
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
    SELECT app.id as application_id, app.status, app.notes as rejection_reason,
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

$new_requests = [];
$accepted_requests = [];
$rejected_requests = [];

foreach ($all_applications as $app) {
    if ($app['status'] === 'pending') {
        $new_requests[] = $app;
    } elseif ($app['status'] === 'accepted') {
        $accepted_requests[] = $app;
    } elseif ($app['status'] === 'rejected') {
        $rejected_requests[] = $app;
    }
}
?>

    <style>
        .nav-tabs .nav-link {
            color: #2563EB;
            font-family: 'Cairo', sans-serif;
            font-weight: 600;
        }
        .nav-tabs .nav-link.active {
            color: var(--accent, #F59E0B);
            border-color: #dee2e6 #dee2e6 #fff;
        }
    </style>

    <!-- Header Start -->
    <div class="jumbotron jumbotron-fluid page-header position-relative overlay-bottom" style="margin-bottom: 90px;">
        <div class="container text-center py-5">
            <h1 class="text-white display-1">Student Requests</h1>
            <div class="d-inline-flex text-white mb-5">
                <p class="m-0 text-uppercase"><a class="text-white" href="../index.php">Home</a></p>
                <i class="fa fa-angle-double-right pt-1 px-3"></i>
                <p class="m-0 text-uppercase">Student Requests</p>
            </div>
        </div>
    </div>
    <!-- Header End -->

    <!-- Applications Tabs Start -->
    <div class="container-fluid py-5">
        <div class="container pt-5 pb-3">
            <div class="text-center mb-5">
                <h5 class="text-primary text-uppercase mb-3" style="letter-spacing: 5px;">Manage Requests</h5>
                <?php if (isset($_GET['msg']) && $_GET['msg'] === 'accepted'): ?>
                    <div class="alert alert-success mt-3">Request accepted successfully!</div>
                <?php elseif (isset($_GET['msg']) && $_GET['msg'] === 'rejected'): ?>
                    <div class="alert alert-danger mt-3">Request rejected successfully!</div>
                <?php endif; ?>
            </div>

            <ul class="nav nav-tabs mb-4" id="myTab" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active" id="new-tab" data-toggle="tab" href="#new" role="tab" aria-controls="new" aria-selected="true">New Requests (<?php echo count($new_requests); ?>)</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="accepted-tab" data-toggle="tab" href="#accepted" role="tab" aria-controls="accepted" aria-selected="false">Accepted Requests (<?php echo count($accepted_requests); ?>)</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="rejected-tab" data-toggle="tab" href="#rejected" role="tab" aria-controls="rejected" aria-selected="false">Rejected Requests (<?php echo count($rejected_requests); ?>)</a>
                </li>
            </ul>

            <div class="tab-content" id="myTabContent">
                <!-- New Requests Tab -->
                <div class="tab-pane fade show active" id="new" role="tabpanel" aria-labelledby="new-tab">
                    <?php if (count($new_requests) === 0): ?>
                        <div class="empty-state">
                            <div class="empty-icon"><i class="fa fa-inbox"></i></div>
                            <h5>No new requests</h5>
                            <p>Student applications for your opportunities will show up here.</p>
                        </div>
                    <?php else: ?>
                    <div class="card">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table user-table no-wrap">
                                    <thead>
                                        <tr>
                                            <th class="border-top-0">#</th>
                                            <th class="border-top-0">Student Name</th>
                                            <th class="border-top-0">Email</th>
                                            <th class="border-top-0">Specialization</th>
                                            <th class="border-top-0">GPA</th>
                                            <th class="border-top-0">CV</th>
                                            <th class="border-top-0">Training Opportunity</th>
                                            <th class="border-top-0">Status</th>
                                            <th class="border-top-0">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $i = 1; foreach($new_requests as $req): ?>
                                        <tr>
                                            <td><?php echo $i++; ?></td>
                                            <td><a href="student_details.php?id=<?php echo $req['student_id']; ?>"><?php echo htmlspecialchars($req['student_name']); ?></a></td>
                                            <td><?php echo htmlspecialchars($req['student_email']); ?></td>
                                            <td><?php echo htmlspecialchars($req['specialization']); ?></td>
                                            <td><?php echo htmlspecialchars($req['gpa']); ?> GPA</td>
                                            <td>
                                                <?php if($req['cv_file_path']): ?>
                                                <a href="../<?php echo htmlspecialchars($req['cv_file_path']); ?>" target="_blank"><i class="fa fa-download"></i> CV</a>
                                                <?php else: ?>
                                                N/A
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($req['opportunity_title']); ?></td>
                                            <td><span class="badge badge-secondary">Pending</span></td>
                                            <td class="d-flex" style="gap: 5px;">
                                                <form method="POST" action="applications.php" style="display:inline;" onsubmit="return confirm('Are you sure you want to accept this request?');">
                                                    <input type="hidden" name="accept_request_id" value="<?php echo $req['application_id']; ?>">
                                                    <button type="submit" class="btn btn-success btn-sm" style="font-family: 'Cairo';"><i class="fa fa-check"></i> Accept</button>
                                                </form>
                                                <button onclick="openRejectModal(<?php echo $req['application_id']; ?>)" class="btn btn-danger btn-sm" style="font-family: 'Cairo';"><i class="fa fa-times"></i> Reject</button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Accepted Requests Tab -->
                <div class="tab-pane fade" id="accepted" role="tabpanel" aria-labelledby="accepted-tab">
                    <?php if (count($accepted_requests) === 0): ?>
                        <div class="empty-state">
                            <div class="empty-icon"><i class="fa fa-user-check"></i></div>
                            <h5>No accepted requests yet</h5>
                            <p>Students you accept will be listed here.</p>
                        </div>
                    <?php else: ?>
                    <div class="card">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table user-table no-wrap">
                                    <thead>
                                        <tr>
                                            <th class="border-top-0">#</th>
                                            <th class="border-top-0">Student Name</th>
                                            <th class="border-top-0">Email</th>
                                            <th class="border-top-0">Specialization</th>
                                            <th class="border-top-0">GPA</th>
                                            <th class="border-top-0">CV</th>
                                            <th class="border-top-0">Training Opportunity</th>
                                            <th class="border-top-0">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $i = 1; foreach($accepted_requests as $req): ?>
                                        <tr>
                                            <td><?php echo $i++; ?></td>
                                            <td><a href="student_details.php?id=<?php echo $req['student_id']; ?>"><?php echo htmlspecialchars($req['student_name']); ?></a></td>
                                            <td><?php echo htmlspecialchars($req['student_email']); ?></td>
                                            <td><?php echo htmlspecialchars($req['specialization']); ?></td>
                                            <td><?php echo htmlspecialchars($req['gpa']); ?> GPA</td>
                                            <td>
                                                <?php if($req['cv_file_path']): ?>
                                                <a href="../<?php echo htmlspecialchars($req['cv_file_path']); ?>" target="_blank"><i class="fa fa-download"></i> CV</a>
                                                <?php else: ?>
                                                N/A
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($req['opportunity_title']); ?></td>
                                            <td><span class="badge badge-success">Accepted</span></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Rejected Requests Tab -->
                <div class="tab-pane fade" id="rejected" role="tabpanel" aria-labelledby="rejected-tab">
                    <?php if (count($rejected_requests) === 0): ?>
                        <div class="empty-state">
                            <div class="empty-icon"><i class="fa fa-user-times"></i></div>
                            <h5>No rejected requests</h5>
                            <p>Requests you decline will be listed here along with your reason.</p>
                        </div>
                    <?php else: ?>
                    <div class="card">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table user-table no-wrap">
                                    <thead>
                                        <tr>
                                            <th class="border-top-0">#</th>
                                            <th class="border-top-0">Student Name</th>
                                            <th class="border-top-0">Email</th>
                                            <th class="border-top-0">Specialization</th>
                                            <th class="border-top-0">GPA</th>
                                            <th class="border-top-0">CV</th>
                                            <th class="border-top-0">Training Opportunity</th>
                                            <th class="border-top-0">Status</th>
                                            <th class="border-top-0">Rejection Reason</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $i = 1; foreach($rejected_requests as $req): ?>
                                        <tr>
                                            <td><?php echo $i++; ?></td>
                                            <td><a href="student_details.php?id=<?php echo $req['student_id']; ?>"><?php echo htmlspecialchars($req['student_name']); ?></a></td>
                                            <td><?php echo htmlspecialchars($req['student_email']); ?></td>
                                            <td><?php echo htmlspecialchars($req['specialization']); ?></td>
                                            <td><?php echo htmlspecialchars($req['gpa']); ?> GPA</td>
                                            <td>
                                                <?php if($req['cv_file_path']): ?>
                                                <a href="../<?php echo htmlspecialchars($req['cv_file_path']); ?>" target="_blank"><i class="fa fa-download"></i> CV</a>
                                                <?php else: ?>
                                                N/A
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($req['opportunity_title']); ?></td>
                                            <td><span class="badge badge-danger">Rejected</span></td>
                                            <td><?php echo htmlspecialchars($req['rejection_reason']); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <!-- Applications Tabs End -->

    <!-- Rejection Modal -->
    <div class="modal fade" id="rejectModal" tabindex="-1" role="dialog" aria-labelledby="rejectModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="rejectModalLabel">Reject Request</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <form id="rejectForm" method="POST" action="applications.php">
                        <div class="form-group">
                            <label for="rejectionReason">Reason for Rejection</label>
                            <textarea name="reason" class="form-control" id="rejectionReason" rows="3" required></textarea>
                        </div>
                        <input type="hidden" name="reject_request_id" id="rejectRequestId">
                        <button type="submit" class="btn btn-danger" style="padding: 10px 24px; font-family: 'Cairo';">Reject Request</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        function openRejectModal(id) {
            $('#rejectRequestId').val(id);
            $('#rejectionReason').val('');
            $('#rejectModal').modal('show');
        }
    </script>

<?php include 'includes/footer.php'; ?>
