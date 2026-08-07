<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'training_supervisor') {
    header("Location: ../signin.php");
    exit();
}
include '../database/db.php';
$supervisor_id = $_SESSION['user_id'];

$message = '';

// Handle Profile Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $company_name = $_POST['company_name'];
    $department = $_POST['department']; // Industry
    $location = $_POST['location'];
    $website = $_POST['website'];
    
    $logo_query = "";
    $params = [$company_name, $department, $location, $website];
    
    // Handle Logo Upload
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../uploads/logos/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $file_ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        if (in_array($file_ext, $allowed)) {
            $new_filename = 'logo_' . $supervisor_id . '_' . time() . '.' . $file_ext;
            if (move_uploaded_file($_FILES['logo']['tmp_name'], $upload_dir . $new_filename)) {
                $logo_query = ", logo_path = ?";
                $params[] = $new_filename;
            }
        }
    }
    
    $params[] = $supervisor_id;

    // Update training_supervisors table
    $stmt = $pdo->prepare("UPDATE training_supervisors SET company_name = ?, department = ?, location = ?, website = ? $logo_query WHERE user_id = ?");
    if ($stmt->execute($params)) {
        $message = "Profile updated successfully!";
    } else {
        $message = "Error updating profile.";
    }
}

// Fetch Profile Data
$stmt = $pdo->prepare("
    SELECT u.email, t.* 
    FROM users u 
    JOIN training_supervisors t ON u.id = t.user_id 
    WHERE u.id = ?
");
$stmt->execute([$supervisor_id]);
$profile = $stmt->fetch();

if (!$profile) {
    die("Profile not found.");
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>TrainLink - Company Profile</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="Free HTML Templates" name="keywords">
    <meta content="Free HTML Templates" name="description">

    <link href="../img/favicon.ico" rel="icon">
    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link
        href="https://fonts.googleapis.com/css2?family=Jost:wght@500;600;700&family=Open+Sans:wght@400;600&display=swap"
        rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@200&display=swap" rel="stylesheet">
    <link href="../css/owl.carousel.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">

    <style>
        body, * {
            direction: ltr !important;
            text-align: left !important;
        }

        .profile-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.1);
            padding: 30px;
            margin-bottom: 30px;
        }

        .profile-label {
            font-family: 'Cairo', sans-serif;
            font-weight: 600;
            color: #1D4231;
            font-size: 16px;
            margin-bottom: 5px;
        }

        .profile-value {
            font-family: 'Cairo', sans-serif;
            font-size: 18px;
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }

        .edit-btn {
            background-color: #1D4231;
            color: white;
            border: none;
            padding: 10px 25px;
            border-radius: 5px;
            font-family: 'Cairo', sans-serif;
            cursor: pointer;
            transition: 0.3s;
        }

        .edit-btn:hover {
            background-color: #153524;
            color: white;
        }
    </style>
</head>

<body>

    <div class="container-fluid p-0">
        <nav class="navbar navbar-expand-lg bg-white navbar-light py-3 py-lg-0 px-lg-5">
            <a href="../index.php" class="navbar-brand ml-lg-3">
                <h1 class="m-0 text-uppercase" style="font-family: cairo;color: #1D4231">
                    TrainLink
                </h1>
            </a>
            <button type="button" class="navbar-toggler" data-toggle="collapse" data-target="#navbarCollapse">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse justify-content-between px-lg-3" id="navbarCollapse">
                <div class="navbar-nav mx-auto py-0">
                    <a href="profile.php" style="font-family: cairo" class="nav-item nav-link active">Profile</a>
                    <a href="opportunities.php" style="font-family: cairo" class="nav-item nav-link">Manage Opportunities</a>
                    <a href="applications.php" style="font-family: cairo" class="nav-item nav-link">Student Requests</a>
                    <a href="student_performance.php" style="font-family: cairo" class="nav-item nav-link">Student Performance</a>
                    <a href="visits.php" style="font-family: cairo" class="nav-item nav-link">Supervisor Visits</a>
                </div>
                <form action="../logout.php" method="post" onsubmit="return confirmLogout()">
                    <button type="submit" class="btn btn-primary py-2 px-4 d-none d-lg-block"
                        style="font-family: 'Cairo'; padding: 10px 24px;">Logout</button>
                </form>
            </div>
        </nav>
    </div>

    <!-- Header Start -->
    <div class="jumbotron jumbotron-fluid page-header position-relative overlay-bottom" style="margin-bottom: 90px;">
        <div class="container text-center py-5">
            <h1 class="text-white display-1">Company Profile</h1>
            <div class="d-inline-flex text-white mb-5">
                <p class="m-0 text-uppercase"><a class="text-white" href="../index.php">Home</a></p>
                <i class="fa fa-angle-double-right pt-1 px-3"></i>
                <p class="m-0 text-uppercase">Profile</p>
            </div>
        </div>
    </div>
    <!-- Header End -->

    <!-- Profile Content Start -->
    <div class="container-fluid py-5">
        <div class="container py-5">
            <?php if ($message): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo $message; ?>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            <?php endif; ?>
            <div class="row">
                <div class="col-lg-4 text-center">
                    <div class="profile-card">
                        <?php 
                        $image_src = !empty($profile['logo_path']) ? '../uploads/logos/' . htmlspecialchars($profile['logo_path']) : '../img/entity1.jpg';
                        ?>
                        <img src="<?php echo $image_src; ?>" class="img-fluid rounded mb-3"
                            style="width: 150px; height: 150px; object-fit: cover;" alt="Company Logo">
                        <h3 id="display-name" style="font-family: 'Cairo';"><?php echo htmlspecialchars($profile['company_name']); ?></h3>
                        <p id="display-industry" class="text-muted"><?php echo htmlspecialchars($profile['department']); ?></p>
                        <button class="edit-btn mt-3" data-toggle="modal" data-target="#editProfileModal">
                            <i class="fa fa-edit mr-2"></i> Edit Company Profile
                        </button>
                    </div>
                </div>
                <div class="col-lg-8">
                    <div class="profile-card">
                        <h4 class="mb-4" style="font-family: 'Cairo'; color: #1D4231;">Company Details</h4>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="profile-label">Company Name</div>
                                <div id="prof-name" class="profile-value"><?php echo htmlspecialchars($profile['company_name']); ?></div>
                            </div>
                            <div class="col-md-6">
                                <div class="profile-label">Industry Sector</div>
                                <div id="prof-industry" class="profile-value"><?php echo htmlspecialchars($profile['department']); ?></div>
                            </div>
                            <div class="col-md-6">
                                <div class="profile-label">Primary Email</div>
                                <div id="prof-email" class="profile-value"><?php echo htmlspecialchars($profile['email']); ?></div>
                            </div>
                            <div class="col-md-6">
                                <div class="profile-label">Location</div>
                                <div id="prof-location" class="profile-value"><?php echo htmlspecialchars($profile['location']); ?></div>
                            </div>
                            <div class="col-md-6">
                                <div class="profile-label">Website</div>
                                <div id="prof-website" class="profile-value"><?php echo htmlspecialchars($profile['website']); ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Profile Content End -->

    <!-- Edit Profile Modal -->
    <div class="modal fade" id="editProfileModal" tabindex="-1" role="dialog" aria-labelledby="editProfileModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editProfileModalLabel">Edit Company Profile</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <form id="editProfileForm" method="POST" action="profile.php" enctype="multipart/form-data">
                        <input type="hidden" name="update_profile" value="1">
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>Company Name</label>
                                <input type="text" name="company_name" class="form-control" value="<?php echo htmlspecialchars($profile['company_name']); ?>" required>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Industry Sector</label>
                                <input type="text" name="department" class="form-control" value="<?php echo htmlspecialchars($profile['department']); ?>" required>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Location</label>
                                <input type="text" name="location" class="form-control" value="<?php echo htmlspecialchars($profile['location']); ?>" required>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Website</label>
                                <input type="text" name="website" class="form-control" value="<?php echo htmlspecialchars($profile['website']); ?>" required>
                            </div>
                            <div class="col-md-12 form-group">
                                <label>Company Logo</label>
                                <input type="file" name="logo" class="form-control" accept="image/*" style="padding-bottom: 35px;">
                            </div>
                        </div>
                        <div class="text-right">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary"
                                style="background-color: #1D4231; border: none;">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer Start -->
    <div class="container-fluid text-white-50 border-top py-4"
        style="border-color: rgba(256, 256, 256, .1) !important;background-color: #1C4A64">
        <div class="container">
            <div class="row">
                <div class="col-md-6 text-center text-md-left mb-3 mb-md-0">
                    <p class="m-0">All rights reserved &copy; <a class="text-white" href="#">TrainLink</a></p>
                </div>
            </div>
        </div>
    </div>
    <!-- Footer End -->

    <!-- Back to Top -->
    <a href="#" class="btn btn-lg btn-primary rounded-0 btn-lg-square back-to-top"><i
            class="fa fa-angle-double-up"></i></a>

    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/js/bootstrap.bundle.min.js"></script>
    <script src="../js/main.js"></script>

    <script>
        function confirmLogout() {
            return confirm("Are you sure you want to logout?");
        }
    </script>
</body>

</html>
