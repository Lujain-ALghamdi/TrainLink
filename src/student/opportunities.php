<?php
include 'includes/header.php';

$search_query = trim($_POST['query'] ?? ($_GET['query'] ?? ''));

$sql = "
    SELECT o.id, o.title, o.start_date, o.end_date, t.company_name, t.location
    FROM opportunities o
    JOIN training_supervisors t ON o.training_supervisor_id = t.user_id
    JOIN users u ON t.user_id = u.id
    WHERE o.status = 'open' AND t.company_status = 'approved' AND u.status = 1
";
$params = [];

if ($search_query) {
    $sql .= " AND (o.title LIKE ? OR t.company_name LIKE ?)";
    $params[] = "%$search_query%";
    $params[] = "%$search_query%";
}

$sql .= " ORDER BY o.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$opportunities = $stmt->fetchAll();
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
    <div class="jumbotron jumbotron-fluid page-header position-relative overlay-bottom" style="margin-bottom: 90px;">
        <div class="container text-center py-5">
            <h6 class="text-white display-1">Training Opportunities</h6>
            <div class="d-inline-flex text-white mb-5">
                <p class="m-0 text-uppercase"><a class="text-white" href="index.php">Home</a></p>
                <i class="fa fa-angle-double-right pt-1 px-3"></i>
                <p class="m-0 text-uppercase">Training Opportunities</p>
            </div>
            <div class="mx-auto mb-5" style="width: 100%; max-width: 600px;">
                <form method="post" action="opportunities.php">
                    <div class="input-group">
                        <input type="text" name="query" required class="form-control border-light"
                            style="padding: 30px 25px;" value="<?php echo htmlspecialchars($search_query); ?>" placeholder="Search for any training opportunity">
                        <div class="input-group-append">
                            <button name="search" type="submit" class="btn btn-secondary px-4 px-lg-5">Search</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- Header End -->

    <!-- Courses Start -->
    <div class="container-fluid py-5">
        <div class="container py-5">
            <div class="row mx-0 justify-content-center">
                <div class="col-lg-8">
                    <div class="section-title text-center position-relative mb-4">
                        <h1 class="d-inline-block position-relative text-secondary text-uppercase pb-2">Training Opportunities</h1>
                    </div>
                </div>
            </div>
            <div class="row">
                <?php if (count($opportunities) > 0): ?>
                    <?php foreach ($opportunities as $opp): 
                        $start = new DateTime($opp['start_date']);
                        $end = new DateTime($opp['end_date']);
                        $diff = $start->diff($end);
                        $months = $diff->m + ($diff->y * 12);
                        if ($months == 0 && $diff->d > 0) $months = 1; 
                    ?>
                    <div class="col-lg-4 col-md-6 pb-4">
                        <a class="courses-list-item position-relative d-block overflow-hidden mb-2"
                            href="opportunity_detail.php?id=<?php echo $opp['id']; ?>">
                            <div class="courses-text">
                                <h4 class="text-center text-white px-3"><?php echo htmlspecialchars($opp['title']); ?></h4>
                                <div class="border-top w-100 mt-3">
                                    <div class="p-4">
                                        <div class="d-flex justify-content-between mb-2">
                                            <span class="text-white"><i class="fa fa-user mr-2"></i><?php echo htmlspecialchars($opp['company_name']); ?></span>
                                            <span class="text-white"><i class="fa fa-map-marker-alt mr-2"></i><?php echo htmlspecialchars($opp['location']); ?></span>
                                        </div>
                                        <div class="d-flex justify-content-between">
                                            <span class="text-white"><i class="fa fa-clock mr-2"></i><?php echo $months; ?> Months</span>
                                            <span class="text-white"><i class="fa fa-calendar-alt mr-2"></i><?php echo $start->format('M j, Y'); ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </a>
                        <div>
                            <a class="btn btn-primary" style="width: 350px" href="opportunity_detail.php?id=<?php echo $opp['id']; ?>"><?php echo htmlspecialchars($opp['title']); ?></a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12 text-center">
                        <p>No training opportunities found.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <!-- Courses End -->

<?php include 'includes/footer.php'; ?>
