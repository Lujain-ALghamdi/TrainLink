<?php
session_start();
include 'database/db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header("Location: opportunities.php");
    exit();
}

try {
    $stmt = $pdo->prepare("
        SELECT o.*, ts.company_name, ts.location as company_location, ts.website, ts.logo_path 
        FROM opportunities o 
        JOIN training_supervisors ts ON o.training_supervisor_id = ts.user_id 
        JOIN users u ON ts.user_id = u.id
        WHERE o.id = ? AND ts.company_status = 'approved' AND u.status = 1
    ");
    $stmt->execute([$id]);
    $opportunity = $stmt->fetch();

    if (!$opportunity) {
        header("Location: opportunities.php");
        exit();
    }

    // Check if student has already applied
    $hasApplied = false;
    if (isset($_SESSION['user_id']) && $_SESSION['role'] == 'student') {
        $stmt = $pdo->prepare("SELECT id FROM applications WHERE student_id = ? AND opportunity_id = ?");
        $stmt->execute([$_SESSION['user_id'], $id]);
        if ($stmt->fetch()) {
            $hasApplied = true;
        }
    }
} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}

// Handle Application
$message = '';
$messageType = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['apply'])) {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student') {
        $message = "Only students can apply for opportunities.";
        $messageType = "danger";
    } elseif ($hasApplied) {
        $message = "You have already applied for this opportunity.";
        $messageType = "warning";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO applications (student_id, opportunity_id, status) VALUES (?, ?, 'pending')");
            $stmt->execute([$_SESSION['user_id'], $id]);
            $hasApplied = true;
            $message = "Your application has been submitted successfully!";
            $messageType = "success";
        } catch (Exception $e) {
            $message = "Error: " . $e->getMessage();
            $messageType = "danger";
        }
    }
}

include 'includes/header.php';
?>

    <style>
        /* Base font adjustment */
        body, h1, h2, h3, h4, h5, h6, p, span, li, a {
            font-family: 'Open Sans', 'Cairo', sans-serif;
        }

        /* Sidebar Styling */
        .detail-sidebar .list-group-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #eee !important;
            padding: 15px;
        }

        .detail-sidebar .list-group-item h6 {
            font-weight: bold;
            color: var(--text-primary, #333);
            margin-bottom: 0;
        }

        .detail-sidebar .list-group-item span {
            color: var(--text-secondary, #555);
            text-align: right;
            font-size: 0.95rem;
        }

        /* Main Content Headings */
        .main-content h2 {
            text-align: left;
            font-weight: bold;
            margin-top: 25px;
            margin-bottom: 20px;
            color: #1C4A64;
        }

        /* Lists (Requirements & Outcomes) */
        .main-content ul, .main-content ol {
            text-align: left;
            font-weight: bold;
            direction: ltr;
            padding-left: 20px;
        }

        .main-content li {
            margin-bottom: 10px;
            font-size: 1.05rem;
        }

        /* Image Fix */
        .opportunity-image {
            width: 100%;
            height: 300px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #eee;
        }

        /* Global Direction Reset */
        body, * {
            direction: ltr !important;
            text-align: left;
        }
    </style>

    <div class="jumbotron jumbotron-fluid hero-bg position-relative overlay-bottom" style="margin-bottom: 90px;">
        <div class="container text-center py-5" style="position: relative; z-index: 1;">
            <h1 class="text-white display-1">Opportunity Details</h1>
            <div class="d-inline-flex text-white mb-5">
                <p class="m-0 text-uppercase"><a class="text-white" href="index.php">Home</a></p>
                <i class="fa fa-angle-double-right pt-1 px-3"></i>
                <p class="m-0 text-uppercase">Opportunity Details</p>
            </div>
        </div>
    </div>

    <div class="container-fluid py-5">
        <div class="container py-5">

            <!-- Message Container -->
            <div id="messageContainer" class="message-container">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
                        <?php echo $message; ?>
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
                                <h6 style="text-align: left;" class="position-relative text-secondary text-uppercase pb-2">Training Details</h6>
                                <h1 style="text-align: left; font-weight: bold;" class="display-4"><?php echo htmlspecialchars($opportunity['title']); ?></h1>
                            </div>

                            <h2 class="mb-3">Training Objective / Description</h2>
                            <p style="text-align: left; font-weight: bold; line-height: 1.8;">
                                <?php echo nl2br(htmlspecialchars($opportunity['description'])); ?>
                            </p>

                            <?php if ($opportunity['requirements']): ?>
                            <hr class="my-4">
                            <h2 class="mb-3">Requirements</h2>
                            <p style="text-align: left; font-weight: bold; line-height: 1.8;">
                                <?php echo nl2br(htmlspecialchars($opportunity['requirements'])); ?>
                            </p>
                            <?php endif; ?>

                            <?php if ($opportunity['goals']): ?>
                            <hr class="my-4">
                            <h2 class="mb-3">Goals</h2>
                            <p style="text-align: left; font-weight: bold; line-height: 1.8;">
                                <?php echo nl2br(htmlspecialchars($opportunity['goals'])); ?>
                            </p>
                            <?php endif; ?>

                            <?php if ($opportunity['learning_outcomes']): ?>
                            <hr class="my-4">
                            <h2 class="mb-3">Learning Outcomes</h2>
                            <p style="text-align: left; font-weight: bold; line-height: 1.8;">
                                <?php echo nl2br(htmlspecialchars($opportunity['learning_outcomes'])); ?>
                            </p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="col-lg-4 mt-5 mt-lg-0">
                        <div class="mb-5 py-3 px-3 detail-sidebar card" style="border-radius: 8px;">
                            <h3 class="py-3 px-2 m-0" style="text-align: left; font-weight: bold;">Summary</h3>

                            <ul class="list-group" style="border-radius: 8px; overflow: hidden;">
                                <li class="list-group-item">
                                    <h6>Company/Entity</h6>
                                    <span><?php echo htmlspecialchars($opportunity['company_name']); ?></span>
                                </li>
                                <li class="list-group-item">
                                    <h6>Location</h6>
                                    <span><?php echo htmlspecialchars($opportunity['company_location']); ?></span>
                                </li>
                                <li class="list-group-item">
                                    <h6>Start Date</h6>
                                    <span><?php echo date('M d, Y', strtotime($opportunity['start_date'])); ?></span>
                                </li>
                                <li class="list-group-item">
                                    <h6>End Date</h6>
                                    <span><?php echo date('M d, Y', strtotime($opportunity['end_date'])); ?></span>
                                </li>
                                <li class="list-group-item">
                                    <h6>Deadline</h6>
                                    <span><?php echo date('M d, Y', strtotime($opportunity['deadline'])); ?></span>
                                </li>
                            </ul>

                            <div class="mt-4">
                                <div id="applicationStatus" class="py-2 px-2">
                                    <?php if ($hasApplied): ?>
                                        <button disabled class="btn btn-block btn-success py-3 px-5">
                                            <i class="fa fa-check-circle mr-2"></i>Applied Successfully
                                        </button>
                                    <?php elseif (isset($_SESSION['user_id'])): ?>
                                        <?php if ($_SESSION['role'] == 'student'): ?>
                                            <form method="POST">
                                                <button type="submit" name="apply" class="btn btn-block btn-primary py-3 px-5">
                                                    Apply Now
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <button disabled class="btn btn-block btn-secondary py-3 px-5">
                                                Only students can apply
                                            </button>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <div class="text-center mb-3">
                                            <p class="mb-2">Sign in to apply for this opportunity</p>
                                        </div>
                                        <div class="row">
                                            <div class="col-6">
                                                <a class="btn btn-block btn-primary py-3" href="signin.php">Sign In</a>
                                            </div>
                                            <div class="col-6">
                                                <a class="btn btn-block btn-outline-secondary py-3" href="signup.php">Sign Up</a>
                                            </div>
                                        </div>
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