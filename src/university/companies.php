<?php
$page_title = "Manage Companies - University Admin";
include 'includes/header.php';

$message = '';
$messageType = '';

// Handle Accept/Reject Actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $supervisor_user_id = $_GET['id'];
    
    // Status for users table (0: Pending, 1: Active, 2: Rejected)
    $userStatus = ($action == 'accept') ? 1 : 2;
    // Status for training_supervisors table ('pending', 'approved', 'rejected')
    $companyStatus = ($action == 'accept') ? 'approved' : 'rejected';
    
    try {
        $pdo->beginTransaction();
        
        // Update users table status
        $stmt = $pdo->prepare("UPDATE users SET status = ? WHERE id = ? AND role = 'training_supervisor'");
        $stmt->execute([$userStatus, $supervisor_user_id]);
        
        // Update training_supervisors table status
        $stmt = $pdo->prepare("UPDATE training_supervisors SET company_status = ? WHERE user_id = ?");
        $stmt->execute([$companyStatus, $supervisor_user_id]);
        
        $pdo->commit();
        $message = "Company " . ($action == 'accept' ? "accepted" : "rejected") . " successfully.";
        $messageType = "success";
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $message = "Error updating status: " . $e->getMessage();
        $messageType = "danger";
    }
}

// Fetch all training supervisors (Filtered to those related to this university's students)
try {
    $university_id = $_SESSION['university_id'];
    $stmt = $pdo->prepare("SELECT ts.*, u.email, u.status 
                            FROM training_supervisors ts 
                            JOIN users u ON ts.user_id = u.id 
                            ORDER BY ts.company_name ASC");
    $stmt->execute();
    $companies = $stmt->fetchAll();
} catch (Exception $e) {
    $companies = [];
    $error = "Error fetching companies: " . $e->getMessage();
}

// Prepare stats
// 1. Training Plans (hardcoded)
$plans_count = 50; 

// 2. Training Opportunities
$stmt = $pdo->query("SELECT COUNT(*) FROM opportunities o 
                    JOIN training_supervisors ts ON o.training_supervisor_id = ts.user_id 
                    JOIN users u ON ts.user_id = u.id 
                    WHERE o.status = 'open' AND ts.company_status = 'approved' AND u.status = 1");
$opps_count = $stmt->fetchColumn();

// 3. Partner Companies
$stmt = $pdo->query("SELECT COUNT(*) FROM training_supervisors ts 
                    JOIN users u ON ts.user_id = u.id 
                    WHERE ts.company_status = 'approved' AND u.status = 1");
$companies_count = $stmt->fetchColumn();

// 4. Enrolled Students
$stmt = $pdo->query("SELECT COUNT(*) FROM students");
$students_count = $stmt->fetchColumn();

 
?>

    <!-- Header Start -->
    <div class="jumbotron jumbotron-fluid page-header position-relative overlay-bottom" style="margin-bottom: 90px;">
        <div class="container text-center py-5">
            <h1 class="text-white display-1">Manage Companies</h1>
            <div class="d-inline-flex text-white mb-5">
                <p class="m-0 text-uppercase"><a class="text-white">Home</a></p>
                <i class="fa fa-angle-double-right pt-1 px-3"></i>
                <p class="m-0 text-uppercase">Manage Companies</p>
            </div>
            
            <div class="row pt-3 mx-0 justify-content-center">
                <div class="col-lg-2 col-md-3 col-6 px-1 mb-2">
                    <div class="bg-success text-center p-3" style="border-radius: 8px;">
                        <h3 class="text-white mb-0"><?php echo $plans_count; ?></h3>
                        <small class="text-uppercase text-white">Plans</small>
                    </div>
                </div>
                <div class="col-lg-2 col-md-3 col-6 px-1 mb-2">
                    <div class="bg-info text-center p-3" style="border-radius: 8px;">
                        <h3 class="text-white mb-0"><?php echo $opps_count; ?></h3>
                        <small class="text-uppercase text-white">Opportunities</small>
                    </div>
                </div>
                <div class="col-lg-2 col-md-3 col-6 px-1 mb-2">
                    <div class="bg-secondary text-center p-3" style="border-radius: 8px;">
                        <h3 class="text-white mb-0"><?php echo $companies_count; ?></h3>
                        <small class="text-uppercase text-white">Companies</small>
                    </div>
                </div>
                <div class="col-lg-2 col-md-3 col-6 px-1 mb-2">
                    <div class="bg-warning text-center p-3" style="border-radius: 8px;">
                        <h3 class="text-white mb-0"><?php echo $students_count; ?></h3>
                        <small class="text-uppercase text-white">Students</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Header End -->

    <!-- Category Start -->
    <div class="container-fluid py-5">
        <div class="container pt-5 pb-3">
            <div class="text-center mb-5">
                <h5 class="text-primary text-uppercase mb-3" style="letter-spacing: 5px;">Manage Companies</h5>
            </div>
            
            <?php if ($message): ?>
                <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
                    <?php echo $message; ?>
                    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                </div>
            <?php endif; ?>

            <div class="">
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table user-table no-wrap">
                                <thead>
                                    <tr>
                                        <th class="border-top-0">#</th>
                                        <th class="border-top-0">Logo</th>
                                        <th class="border-top-0">Company Name</th>
                                        <th class="border-top-0">Industry</th>
                                        <th class="border-top-0">Email</th>
                                        <th class="border-top-0">Status</th>
                                        <th class="border-top-0">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($companies)): ?>
                                        <tr><td colspan="7" class="text-center">No companies found.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($companies as $index => $comp): ?>
                                            <tr>
                                                <td><?php echo $index + 1; ?></td>
                                                <td>
                                                    <?php if ($comp['logo_path']): ?>
                                                        <img src="../uploads/logos/<?php echo htmlspecialchars($comp['logo_path']); ?>" 
                                                             style="width: 50px; height: 50px; object-fit: contain;" alt="Logo">
                                                    <?php else: ?>
                                                        <div class="bg-light d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                                            <i class="fa fa-building text-muted"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($comp['company_name']); ?></td>
                                                <td><?php echo htmlspecialchars($comp['department'] ?: 'N/A'); ?></td>
                                                <td><?php echo htmlspecialchars($comp['email']); ?></td>
                                                <td>
                                                    <?php if ($comp['status'] == 1): ?>
                                                        <span class="badge badge-success">Active</span>
                                                    <?php elseif ($comp['status'] == 0): ?>
                                                        <span class="badge badge-warning">Pending</span>
                                                    <?php else: ?>
                                                        <span class="badge badge-danger">Rejected</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($comp['status'] != 1): ?>
                                                        <a onclick="return confirm('Accept this company?');" 
                                                           class="btn btn-sm btn-success" 
                                                           href="?action=accept&id=<?php echo $comp['user_id']; ?>">
                                                            <i class="fa fa-check"></i> Accept
                                                        </a>
                                                    <?php endif; ?>
                                                    
                                                    <?php if ($comp['status'] != 2): ?>
                                                        <a onclick="return confirm('Reject this company?');" 
                                                           class="btn btn-sm btn-danger" 
                                                           href="?action=reject&id=<?php echo $comp['user_id']; ?>">
                                                            <i class="fa fa-times"></i> Reject
                                                        </a>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Category End -->

<?php include 'includes/footer.php'; ?>
