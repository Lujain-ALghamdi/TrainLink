<?php
session_start();
include 'database/db.php';

$query = isset($_GET['query']) ? $_GET['query'] : '';
$where = "WHERE o.status = 'open'";
$params = [];

if ($query) {
    $where .= " AND (o.title LIKE ? OR o.description LIKE ? OR ts.company_name LIKE ?)";
    $params = ["%$query%", "%$query%", "%$query%"];
}

try {
    $stmt = $pdo->prepare("
        SELECT o.*, ts.company_name, ts.location as company_location 
        FROM opportunities o 
        JOIN training_supervisors ts ON o.training_supervisor_id = ts.user_id 
        JOIN users u ON ts.user_id = u.id
        $where AND ts.company_status = 'approved' AND u.status = 1
        ORDER BY o.created_at DESC
    ");
    $stmt->execute($params);
    $opportunities = $stmt->fetchAll();
} catch (Exception $e) {
    $opportunities = [];
    $error = $e->getMessage();
}

include 'includes/header.php';
?>

    <style>
        .courses-list-item {
            height: auto !important;
            min-height: 250px;
            background: #1C4A64 !important;
            transition: all 0.3s ease;
            border-radius: 8px;
        }

        .courses-list-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
            text-decoration: none;
        }

        .courses-list-item .courses-text {
            position: relative !important;
            height: 100% !important;
            background: transparent !important;
            justify-content: center !important;
            padding: 20px 0;
        }
    </style>

    <!-- Header Start -->
    <div class="jumbotron jumbotron-fluid page-header position-relative overlay-bottom" style="margin-bottom: 90px;"
        dir="rtl">
        <div class="container text-center py-5">
            <h6 class="text-white display-1">Training Opportunities</h6>
            <div class="d-inline-flex text-white mb-5">
                <p class="m-0 text-uppercase"><a class="text-white" href="index.php">Home</a></p>
                <i class="fa fa-angle-double-right pt-1 px-3"></i>
                <p class="m-0 text-uppercase">Training Opportunities</p>
            </div>
            <div class="mx-auto mb-5" style="width: 100%; max-width: 600px;">
                <form method="GET" action="opportunities.php">
                    <div class="input-group">
                        <input type="text" name="query" required class="form-control border-light"
                            style="padding: 30px 25px;" placeholder="Search for any training opportunity" value="<?php echo htmlspecialchars($query); ?>">
                        <div class="input-group-append">
                            <button type="submit" class="btn btn-secondary px-4 px-lg-5">Search</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- Header End -->

    <!-- Courses Start -->
    <div class="container-fluid py-5" dir="rtl">
        <div class="container py-5">
            <div class="row mx-0 justify-content-center">
                <div class="col-lg-8">
                    <div class="section-title text-center position-relative mb-4">
                        <h1 class="d-inline-block position-relative text-secondary text-uppercase pb-2">Training
                            Opportunities</h1>
                        <?php if ($query): ?>
                            <p>Search results for: "<?php echo htmlspecialchars($query); ?>"</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="row">

                <?php if (empty($opportunities)): ?>
                    <div class="col-12 text-center">
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php else: ?>
                            <p>No training opportunities found matching your criteria.</p>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <?php foreach ($opportunities as $opportunity): ?>
                        <div class="col-lg-4 col-md-6 pb-4">
                            <a class="courses-list-item position-relative d-block overflow-hidden mb-2"
                                href="opportunity_detail.php?id=<?php echo $opportunity['id']; ?>">
                                <div class="courses-text">
                                    <h4 class="text-center text-white px-3"><?php echo htmlspecialchars($opportunity['title']); ?></h4>
                                    <div class="border-top w-100 mt-3">
                                        <div class="p-4">
                                            <div class="d-flex justify-content-between mb-2">
                                                <span class="text-white"><i class="fa fa-user mr-2"></i><?php echo htmlspecialchars($opportunity['company_name']); ?></span>
                                                <span class="text-white"><i class="fa fa-map-marker-alt mr-2"></i><?php echo htmlspecialchars($opportunity['company_location']); ?></span>
                                            </div>
                                            <div class="d-flex justify-content-between">
                                                <span class="text-white"><i class="fa fa-clock mr-2"></i>
                                                    <?php 
                                                        $start = new DateTime($opportunity['start_date']);
                                                        $end = new DateTime($opportunity['end_date']);
                                                        $interval = $start->diff($end);
                                                        echo $interval->m + ($interval->y * 12) . " Months";
                                                    ?>
                                                </span>
                                                <span class="text-white"><i class="fa fa-calendar-alt mr-2"></i><?php echo date('M d, Y', strtotime($opportunity['start_date'])); ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </a>
                            <div>
                                <a class="btn btn-primary" style="width: 100%" href="opportunity_detail.php?id=<?php echo $opportunity['id']; ?>">
                                    <?php echo htmlspecialchars($opportunity['title']); ?>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>

            </div>
        </div>
    </div>
    <!-- Courses End -->

<?php include 'includes/footer.php'; ?>