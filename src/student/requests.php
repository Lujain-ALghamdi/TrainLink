<?php
include 'includes/header.php';

// Fetch user's requests
$stmt = $pdo->prepare("
    SELECT a.id, a.status, a.applied_at, a.notes, o.title as opportunity_title, t.company_name
    FROM applications a
    JOIN opportunities o ON a.opportunity_id = o.id
    JOIN training_supervisors t ON o.training_supervisor_id = t.user_id
    WHERE a.student_id = ?
    ORDER BY a.applied_at DESC
");
$stmt->execute([$user_id]);
$requests = $stmt->fetchAll();
?>

    <!-- Header Start -->
    <div class="jumbotron jumbotron-fluid page-header position-relative overlay-bottom" style="margin-bottom: 90px;">
        <div class="container text-center py-5">
            <h1 class="text-white display-1">Requests</h1>
            <div class="d-inline-flex text-white mb-5">
                <p class="m-0 text-uppercase"><a class="text-white" href="index.php">Home</a></p>
                <i class="fa fa-angle-double-right pt-1 px-3"></i>
                <p class="m-0 text-uppercase">Requests</p>
            </div>
        </div>
    </div>
    <!-- Header End -->

    <!-- Requests Table Start -->
    <div class="container-fluid py-5">
        <div class="container pt-5 pb-3">
            <div class="text-center mb-5">
                <h5 class="text-primary text-uppercase mb-3" style="letter-spacing: 5px;">Requests</h5>
            </div>
            <div class="">
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table user-table no-wrap">
                                <thead>
                                    <tr>
                                        <th class="border-top-0">#</th>
                                        <th class="border-top-0">Company Name</th>
                                        <th class="border-top-0">Training Opportunity</th>
                                        <th class="border-top-0">Status</th>
                                        <th class="border-top-0">Rejection Reason (if any)</th>
                                        <th class="border-top-0">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(count($requests) > 0): ?>
                                        <?php $count = 1; foreach($requests as $req): ?>
                                            <tr>
                                                <td><?php echo $count++; ?></td>
                                                <td><?php echo htmlspecialchars($req['company_name']); ?></td>
                                                <td><?php echo htmlspecialchars($req['opportunity_title']); ?></td>
                                                <td>
                                                    <?php 
                                                        $status = ucfirst($req['status']); 
                                                        if($status == 'Accepted') echo '<span class="text-success font-weight-bold">'.$status.'</span>';
                                                        elseif($status == 'Pending') echo '<span class="text-warning font-weight-bold">'.$status.'</span>';
                                                        else echo '<span class="text-danger font-weight-bold">'.$status.'</span>';
                                                    ?>
                                                </td>
                                                <td><?php echo $req['status'] == 'rejected' && !empty($req['notes']) ? htmlspecialchars($req['notes']) : '-----'; ?></td>
                                                <td>
                                                    <?php if($req['status'] == 'pending'): ?>
                                                        <span class="text-muted">Wait for update</span>
                                                    <?php else: ?>
                                                        -----
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center">No requests found.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Requests Table End -->

<?php include 'includes/footer.php'; ?>
