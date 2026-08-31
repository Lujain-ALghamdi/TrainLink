<?php
session_start();
include 'database/db.php';

try {
    $stmt = $pdo->query("SELECT ts.* FROM training_supervisors ts 
                        JOIN users u ON ts.user_id = u.id 
                        WHERE ts.company_status = 'approved' AND u.status = 1");
    $companies = $stmt->fetchAll();
}
catch (Exception $e) {
    $companies = [];
    $error = $e->getMessage();
}

include 'includes/header.php';
?>

    <!-- Header Start -->
    <div class="jumbotron jumbotron-fluid hero-bg position-relative overlay-bottom" style="margin-bottom: 90px;">
        <div class="container text-center py-5" style="position: relative; z-index: 1;">
            <h1 class="text-white display-1">Companies</h1>
            <div class="d-inline-flex text-white mb-5">
                <p class="m-0 text-uppercase"><a class="text-white" href="index.php">Home</a></p>
                <i class="fa fa-angle-double-right pt-1 px-3"></i>
                <p class="m-0 text-uppercase">Government & Private Companies</p>
            </div>
            <div class="mx-auto mb-5" style="width: 100%; max-width: 600px;">
                <form method="GET" action="opportunities.php">
                    <div class="input-group">
                        <input type="text" name="query" required class="form-control border-light"
                            style="padding: 30px 25px;" placeholder="Search for any training opportunities">
                        <div class="input-group-append">
                            <button type="submit" class="btn btn-secondary px-4 px-lg-5">Search</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- Header End -->

    <!-- Team Start -->
    <div class="container-fluid py-5">
        <div class="container py-5">
            <div class="section-title text-center position-relative mb-5">
                <h1 class="d-inline-block position-relative text-secondary text-uppercase pb-2">Companies</h1>
            </div>

            <?php if (empty($companies)): ?>
                <div class="empty-state">
                    <div class="empty-icon"><i class="fa fa-building"></i></div>
                    <h5>No companies found</h5>
                    <p>Approved training companies will be listed here once they join TrainLink.</p>
                </div>
            <?php else: ?>
            <div class="row">
                <?php foreach ($companies as $company): ?>
                    <div class="col-lg-3 col-md-4 col-sm-6 pb-4 reveal">
                        <div class="team-item">
                            <a href="opportunities.php?query=<?php echo urlencode($company['company_name']); ?>">
                                <div style="height: 180px; display: flex; align-items: center; justify-content: center; background: var(--surface-alt, #f1f6fa); padding: 16px;">
                                    <?php if ($company['logo_path']): ?>
                                        <img class="img-fluid" src="uploads/logos/<?php echo htmlspecialchars($company['logo_path']); ?>" alt="<?php echo htmlspecialchars($company['company_name']); ?>" style="max-height: 100%; max-width: 100%; object-fit: contain;">
                                    <?php else: ?>
                                        <img class="img-fluid" src="img/entity1.jpg" alt="Default Logo" style="max-height: 100%; max-width: 100%; object-fit: contain;">
                                    <?php endif; ?>
                                </div>

                                <div class="text-center p-4">
                                    <h5 class="mb-3"><?php echo htmlspecialchars($company['company_name']); ?></h5>
                                    <p class="mb-2"><?php echo htmlspecialchars($company['location']); ?></p>
                                    <?php if ($company['website']): ?>
                                        <p class="mb-0"><small><a href="<?php echo htmlspecialchars($company['website']); ?>" target="_blank">Visit Website</a></small></p>
                                    <?php endif; ?>
                                </div>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <!-- Team End -->

<?php include 'includes/footer.php'; ?>