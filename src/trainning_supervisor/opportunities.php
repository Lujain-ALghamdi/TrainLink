<?php
include 'includes/header.php';

// Handle closing an opportunity
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['close_opportunity_id'])) {
    $close_id = $_POST['close_opportunity_id'];
    $stmt = $pdo->prepare("UPDATE opportunities SET status = 'closed' WHERE id = ? AND training_supervisor_id = ?");
    $stmt->execute([$close_id, $supervisor_id]);
    header("Location: opportunities.php?closed=1");
    exit();
}

// Fetch opportunities
$stmt = $pdo->prepare("SELECT * FROM opportunities WHERE training_supervisor_id = ? ORDER BY created_at DESC");
$stmt->execute([$supervisor_id]);
$opportunities = $stmt->fetchAll();
?>

    <!-- Header Start -->
    <div class="jumbotron jumbotron-fluid page-header position-relative overlay-bottom" style="margin-bottom: 90px;">
        <div class="container text-center py-5">
            <h1 class="text-white display-1">Manage Opportunities</h1>
            <div class="d-inline-flex text-white mb-5">
                <p class="m-0 text-uppercase"><a class="text-white" href="../index.php">Home</a></p>
                <i class="fa fa-angle-double-right pt-1 px-3"></i>
                <p class="m-0 text-uppercase">Manage Opportunities</p>
            </div>
        </div>
    </div>
    <!-- Header End -->

    <!-- Category Start -->
    <div class="container-fluid py-5">
        <div class="container pt-5 pb-3">
            <div class="row">
                <div class="col-lg-3">
                    <div class="text-center mb-5">
                        <h5 class="text-primary text-uppercase mb-3" style="letter-spacing: 5px;">Manage Opportunities
                        </h5>
                    </div>
                </div>
                <div class="col-lg-7">
                    <?php if (isset($_GET['closed'])): ?>
                        <div class="alert alert-success mt-2">Opportunity closed successfully.</div>
                    <?php endif; ?>
                    <?php if (isset($_GET['added'])): ?>
                        <div class="alert alert-success mt-2">Opportunity added successfully.</div>
                    <?php endif; ?>
                </div>
                <div class="col-lg-2">
                    <a class="btn btn-primary" style="font-family: 'Cairo'; padding: 10px 20px;" href="add_opportunity.php"><i class="fa fa-plus"></i> Add New
                        Opportunity</a>
                </div>
            </div>
            <?php if (count($opportunities) === 0): ?>
                <div class="empty-state">
                    <div class="empty-icon"><i class="fa fa-briefcase"></i></div>
                    <h5>No opportunities yet</h5>
                    <p>Training opportunities you post will appear here once you add one.</p>
                </div>
            <?php else: ?>
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table user-table no-wrap">
                            <thead>
                                <tr>
                                    <th class="border-top-0">#</th>
                                    <th class="border-top-0">Title</th>
                                    <th class="border-top-0">Specialization</th>
                                    <th class="border-top-0">Training Goal</th>
                                    <th class="border-top-0">Learning Outcomes</th>
                                    <th class="border-top-0">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $i = 1; foreach ($opportunities as $opp): ?>
                                <tr id="oppo-<?php echo $opp['id']; ?>">
                                    <td><?php echo $i++; ?></td>
                                    <td><?php echo htmlspecialchars($opp['title']); ?></td>
                                    <td><?php echo htmlspecialchars($opp['description']); ?></td>
                                    <td><?php echo nl2br(htmlspecialchars($opp['goals'])); ?></td>
                                    <td>
                                        <?php echo nl2br(htmlspecialchars($opp['learning_outcomes'])); ?>
                                    </td>
                                    <td>
                                        <?php if ($opp['status'] !== 'closed'): ?>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to close this training opportunity?');">
                                            <input type="hidden" name="close_opportunity_id" value="<?php echo $opp['id']; ?>">
                                            <button type="submit" class="btn btn-danger btn-sm" style="font-family: 'Cairo';"><i class="fa fa-times-circle"></i> Close</button>
                                        </form>
                                        <?php else: ?>
                                            <span class="badge badge-secondary">Closed</span>
                                        <?php endif; ?>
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
    </div>
    <!-- Category End -->

<?php include 'includes/footer.php'; ?>
