<?php
include 'includes/header.php';

$opp_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$opp_id) {
    header("Location: opportunities.php");
    exit();
}

// Handle apply post request
$error_msg = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply'])) {
    // Check if already applied to ANY opportunity
    $any_check = $pdo->prepare("SELECT id FROM applications WHERE student_id = ? AND status IN ('pending', 'accepted', 'interview')");
    $any_check->execute([$user_id]);
    
    if ($any_check->fetch()) {
        $error_msg = "You have already applied to a training opportunity. You can only register for one at a time.";
    } else {
        // Check if not already applied
        $check_stmt = $pdo->prepare("SELECT id FROM applications WHERE student_id = ? AND opportunity_id = ?");
        $check_stmt->execute([$user_id, $opp_id]);
        if (!$check_stmt->fetch()) {
            $insert_stmt = $pdo->prepare("INSERT INTO applications (student_id, opportunity_id, status) VALUES (?, ?, 'pending')");
            $insert_stmt->execute([$user_id, $opp_id]);
            
            $success_msg = "Your application has been submitted successfully!";
        }
    }
}

// Fetch opportunity details
$stmt = $pdo->prepare("
    SELECT o.*, t.company_name, t.location, 
    (SELECT COUNT(*) FROM applications WHERE opportunity_id = o.id AND student_id = ?) as has_applied,
    (SELECT COUNT(*) FROM applications WHERE student_id = ? AND status IN ('pending', 'accepted', 'interview')) as has_any_application
    FROM opportunities o
    JOIN training_supervisors t ON o.training_supervisor_id = t.user_id
    JOIN users u ON t.user_id = u.id
    WHERE o.id = ? AND t.company_status = 'approved' AND u.status = 1
");
$stmt->execute([$user_id, $user_id, $opp_id]);
$opp = $stmt->fetch();

if (!$opp) {
    header("Location: opportunities.php");
    exit();
}

$start = new DateTime($opp['start_date']);
$end = new DateTime($opp['end_date']);
$diff = $start->diff($end);
$months = $diff->m + ($diff->y * 12);
if ($months == 0 && $diff->d > 0) $months = 1;

$deadline = $opp['deadline'] ? (new DateTime($opp['deadline']))->format('M j, Y') : 'N/A';
$has_applied = $opp['has_applied'] > 0;
?>

<style>
/* CSS from detail head */
.detail-sidebar .list-group-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid #eee !important;
    padding: 15px;
}
.detail-sidebar .list-group-item h6 {
    font-weight: bold;
    color: #333;
    margin-bottom: 0;
}
.detail-sidebar .list-group-item span {
    color: #555;
    text-align: right;
    font-size: 0.95rem;
}
.main-content h2 {
    text-align: left;
    font-weight: bold;
    margin-top: 25px;
    margin-bottom: 20px;
    color: #2563EB;
}
.main-content ul,
.main-content ol {
    text-align: left;
    font-weight: bold;
    direction: ltr;
    padding-left: 20px;
}
.main-content li {
    margin-bottom: 10px;
    font-size: 1.05rem;
}
.message-container {
    margin-bottom: 30px;
}
</style>

    <div class="jumbotron jumbotron-fluid page-header position-relative overlay-bottom" style="margin-bottom: 90px;">
        <div class="container text-center py-5">
            <h1 class="text-white display-1">Training Opportunity Details</h1>
            <div class="d-inline-flex text-white mb-5">
                <p class="m-0 text-uppercase"><a class="text-white" href="index.php">Home</a></p>
                <i class="fa fa-angle-double-right pt-1 px-3"></i>
                <p class="m-0 text-uppercase">Opportunity Details</p>
            </div>
            <div class="mx-auto mb-5" style="width: 100%; max-width: 600px;">
                <form method="post" action="opportunities.php">
                    <div class="input-group">
                        <input type="text" name="query" required class="form-control border-light"
                            style="padding: 30px 25px;" placeholder="Search for any training opportunity">
                        <div class="input-group-append">
                            <button name="search" type="submit" class="btn btn-secondary px-4 px-lg-5">Search</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="container-fluid py-5">
        <div class="container py-5">

            <!-- Message Container -->
            <div id="messageContainer" class="message-container">
                <?php if (isset($success_msg)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $success_msg; ?>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                <?php endif; ?>
                <?php if (isset($error_msg)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $error_msg; ?>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Opportunity Details Section -->
            <div id="opportunityContent">
                <div class="row">
                    <div class="col-lg-8 main-content">
                        <div class="mb-5">
                            <div class="section-title position-relative mb-4">
                                <h6 style="text-align: left;"
                                    class="position-relative text-secondary text-uppercase pb-2">
                                    Training Details</h6>
                                <h1 style="text-align: left; font-weight: bold;" class="display-4"><?php echo htmlspecialchars($opp['title']); ?></h1>
                            </div>

                            <h2 class="mb-3">Training Objective</h2>
                            <p style="text-align: left; font-weight: bold; line-height: 1.8;">
                                <?php echo nl2br(htmlspecialchars($opp['description'])); ?>
                            </p>

                            <?php if (!empty($opp['learning_outcomes'])): ?>
                            <hr class="my-4">
                            <h2 class="mb-3">Learning Outcomes</h2>
                            <ul>
                                <?php 
                                $outcomes = explode("\n", $opp['learning_outcomes']);
                                foreach($outcomes as $outcome) {
                                    if(trim($outcome)) echo '<li>' . htmlspecialchars($outcome) . '</li>';
                                }
                                ?>
                            </ul>
                            <?php endif; ?>

                            <?php if (!empty($opp['requirements'])): ?>
                            <hr class="my-4">
                            <h2 class="mb-3">Requirements</h2>
                            <ul>
                                <?php 
                                $reqs = explode("\n", $opp['requirements']);
                                foreach($reqs as $req) {
                                    if(trim($req)) echo '<li>' . htmlspecialchars($req) . '</li>';
                                }
                                ?>
                            </ul>
                            <?php endif; ?>
                        </div>

                        <hr class="my-5">

                    </div>

                    <div class="col-lg-4 mt-5 mt-lg-0">
                        <div class="mb-5 py-3 px-3 detail-sidebar"
                            style="background-color: #F6F7F9 !important; border-radius: 8px;">
                            <h3 class="py-3 px-2 m-0" style="text-align: left; font-weight: bold;">Opportunity Summary
                            </h3>

                            <ul class="list-group" style="border-radius: 8px; overflow: hidden;">
                                <li class="list-group-item">
                                    <h6>Company Name</h6>
                                    <span><?php echo htmlspecialchars($opp['company_name']); ?></span>
                                </li>
                                <li class="list-group-item">
                                    <h6>Opportunity</h6>
                                    <span><?php echo htmlspecialchars($opp['title']); ?></span>
                                </li>
                                <li class="list-group-item">
                                    <h6>Location</h6>
                                    <span><?php echo htmlspecialchars($opp['location']); ?></span>
                                </li>
                                <li class="list-group-item">
                                    <h6>Start Date</h6>
                                    <span><?php echo $start->format('M j, Y'); ?></span>
                                </li>
                                <li class="list-group-item">
                                    <h6>End Date</h6>
                                    <span><?php echo $end->format('M j, Y'); ?></span>
                                </li>
                                <li class="list-group-item">
                                    <h6>Duration</h6>
                                    <span><?php echo $months; ?> Months</span>
                                </li>
                                <li class="list-group-item">
                                    <h6>Application Deadline</h6>
                                    <span><?php echo $deadline; ?></span>
                                </li>
                            </ul>

                            <div class="mt-4">
                                <!-- Application Status Area -->
                                <div id="applicationStatus" class="py-2 px-2">
                                    <?php if ($has_applied): ?>
                                        <button disabled class="btn btn-block btn-success py-3 px-5">
                                            <i class="fa fa-check-circle mr-2"></i>Applied Successfully
                                        </button>
                                        <p class="text-center mt-2 mb-0 text-muted">
                                            Your application has been submitted for review.
                                        </p>
                                    <?php elseif ($opp['has_any_application'] > 0): ?>
                                        <button disabled class="btn btn-block btn-secondary py-3 px-5">
                                            <i class="fa fa-ban mr-2"></i>Already Registered
                                        </button>
                                        <p class="text-center mt-2 mb-0 text-muted">
                                            You can only register for one training opportunity.
                                        </p>
                                    <?php else: ?>
                                        <form method="post">
                                            <button type="submit" name="apply" class="btn btn-block btn-secondary py-3 px-5 mt-2">
                                                <i class="fa fa-paper-plane mr-2"></i>Apply
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>

                                <div class="py-2 px-2 mt-2">
                                    <a class="btn btn-block btn-outline-secondary py-3 px-5" href="opportunities.php">
                                        <i class="fa fa-arrow-left mr-2"></i>Back to Opportunities
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php include 'includes/footer.php'; ?>
