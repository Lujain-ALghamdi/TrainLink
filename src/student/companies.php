<?php
include 'includes/header.php';

$search_query = trim($_POST['query'] ?? ($_GET['query'] ?? ''));

$sql = "SELECT ts.* FROM training_supervisors ts 
        JOIN users u ON ts.user_id = u.id 
        WHERE ts.company_status = 'approved' AND u.status = 1";
$params = [];

if ($search_query) {
    $sql .= " AND (ts.company_name LIKE ? OR ts.location LIKE ?)";
    $params[] = "%$search_query%";
    $params[] = "%$search_query%";
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$companies = $stmt->fetchAll();

// Fetch companies (already handled above)
?>

    <!-- Header Start -->
    <div class="jumbotron jumbotron-fluid page-header position-relative overlay-bottom" style="margin-bottom: 90px;">
        <div class="container text-center py-5">
            <h1 class="text-white display-1">Companies</h1>
            <div class="d-inline-flex text-white mb-5">
                <p class="m-0 text-uppercase"><a class="text-white" href="index.php">Home</a></p>
                <i class="fa fa-angle-double-right pt-1 px-3"></i>
                <p class="m-0 text-uppercase">Private Companies</p>
            </div>
            <div class="mx-auto mb-5" style="width: 100%; max-width: 600px;">
                <form method="post" action="companies.php">
                    <div class="input-group">
                        <input type="text" name="query" required class="form-control border-light"
                            style="padding: 30px 25px;" value="<?php echo htmlspecialchars($search_query); ?>" placeholder="Search for any training opportunities">
                        <div class="input-group-append">
                            <button name="search" type="submit" class="btn btn-secondary px-4 px-lg-5">Search</button>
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
            <div class="row">

                <?php if (count($companies) > 0): ?>
                    <?php foreach ($companies as $comp): ?>
                        <div class="col-lg-3 col-md-4 col-sm-6 pb-4">
                            <div class="team-item">
                                <a href="opportunities.php?query=<?php echo urlencode($comp['company_name']); ?>">
                                     <?php if ($comp['logo_path']): ?>
                                        <img class="img-fluid w-100" src="../uploads/logos/<?php echo htmlspecialchars($comp['logo_path']); ?>" alt="<?php echo htmlspecialchars($comp['company_name']); ?>" style="height: 200px; object-fit: cover;">
                                    <?php
        else: ?>
                                        <img class="img-fluid w-100" src="../img/entity1.jpg" alt="Default Logo" style="height: 200px; object-fit: cover;">
                                    <?php
        endif; ?>
                                    
                                    <div class="bg-light text-center p-4">
                                        <h5 class="mb-3"><?php echo htmlspecialchars($comp['company_name']); ?></h5>
                                        <p class="mb-2"><?php echo htmlspecialchars($comp['location']); ?></p>
                                        <?php if ($comp['website']): ?>
                                            <p class="mb-0"><small><a href="<?php echo htmlspecialchars($comp['website']); ?>" target="_blank">Visit Website</a></small></p>
                                        <?php
        endif; ?>
                                    </div>
                                </a>
                            </div>
                        </div>
                    <?php
    endforeach; ?>
                <?php
else: ?>
                    <div class="col-12 text-center">
                        <p>No companies found at the moment.</p>
                    </div>
                <?php
endif; ?>

            </div>
        </div>
    </div>
    <!-- Team End -->

<?php include 'includes/footer.php'; ?>
