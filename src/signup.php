<?php
session_start();
include 'database/db.php';

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['signup'])) {
    $full_name = $_POST['name'];
    $email = $_POST['email'];
    $location = $_POST['location'];
    $password = $_POST['password'];
    $phone = $_POST['phone'];
    $role = 'training_supervisor'; // Default role for this form

    // Server-side validation
    if (empty($full_name) || empty($email) || empty($password) || empty($phone)) {
        $message = "Please fill in all required fields.";
        $messageType = "danger";
    } elseif (!preg_match('/@outlook\.com$/i', $email)) {
        $message = "Email must end with @outlook.com";
        $messageType = "danger";
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\W).{8,}$/', $password)) {
        $message = "Password must be at least 8 characters long and contain at least one uppercase letter, one lowercase letter, and one special character.";
        $messageType = "danger";
    } elseif (!preg_match('/^05\d{8}$/', $phone)) {
        $message = "Phone number must be 10 digits and start with 05.";
        $messageType = "danger";
    } else {
        try {
            // Check if email exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $message = "This email is already registered.";
                $messageType = "danger";
            } else {
                $pdo->beginTransaction();

                // Insert into users
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (email, password_hash, full_name, phone, role, status) VALUES (?, ?, ?, ?, ?, 0)");
                $stmt->execute([$email, $password_hash, $full_name, $phone, $role]);
                $user_id = $pdo->lastInsertId();

                // Handle logo upload
                $logo_path = null;
                if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                    $upload_dir = 'uploads/logos/';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }
                    
                    $file_ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
                    $new_filename = 'logo_' . $user_id . '_' . time() . '.' . $file_ext;
                    $target_path = $upload_dir . $new_filename;
                    
                    if (move_uploaded_file($_FILES['image']['tmp_name'], $target_path)) {
                        $logo_path = $new_filename;
                    }
                }

                // Insert into training_supervisors
                // Note: company_name is set to full_name as a placeholder if not provided separately
                $stmt = $pdo->prepare("INSERT INTO training_supervisors (user_id, company_name, location, logo_path) VALUES (?, ?, ?, ?)");
                $stmt->execute([$user_id, $full_name, $location, $logo_path]);

                $pdo->commit();
                $message = "Account created successfully! Your account is pending review.";
                $messageType = "success";
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $message = "An error occurred: " . $e->getMessage();
            $messageType = "danger";
        }
    }
}

include 'includes/header.php';
?>


    <!-- Header Start -->
    <div class="jumbotron jumbotron-fluid hero-bg position-relative overlay-bottom" style="margin-bottom: 90px;">
        <div class="container text-center py-5" style="position: relative; z-index: 1;">
            <h1 class="text-white display-1">Sign Up</h1>
            <div class="d-inline-flex text-white mb-5">
                <p class="m-0 text-uppercase"><a class="text-white" href="index.php">Home</a></p>
                <i class="fa fa-angle-double-right pt-1 px-3"></i>
                <p class="m-0 text-uppercase">Sign Up</p>
            </div>
        </div>
    </div>
    <!-- Header End -->

    <!-- Signup Start -->
    <div class="container-fluid px-0 py-5">
        <div class="row justify-content-center bg-image mx-0 mb-5">
            <div class="col-lg-6 py-5">
                <div class="card p-5 my-5">
                    <h1 class="text-center mb-2">Register Your Training Entity</h1>
                    <p class="text-center text-muted mb-4">Create a company account to post training opportunities on TrainLink. Student accounts are created by your university.</p>

                    <!-- Messages Container -->
                    <div id="messageContainer">
                        <?php if ($message): ?>
                            <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
                                <?php echo $message; ?>
                                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>

                    <form id="signupForm" method="POST" action="signup.php" enctype="multipart/form-data">
                        <div class="form-row">
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <input id="name" name="name" required type="text"
                                        class="form-control bg-light border-0" placeholder="Full Name"
                                        style="padding: 30px 20px;">
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <input id="email" name="email" required type="email"
                                         class="form-control bg-light border-0" placeholder="Email Address (@outlook.com)"
                                         style="padding: 30px 20px;">
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <input id="location" name="location" required type="text"
                                        class="form-control bg-light border-0"
                                        placeholder="Company/Organization Location" style="padding: 30px 20px;">
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <input id="password" name="password" required type="password"
                                         class="form-control bg-light border-0"
                                         placeholder="Password (8+ chars, Upper, Lower, Special)" style="padding: 30px 20px;">
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <input id="phone" name="phone" required type="tel"
                                         class="form-control bg-light border-0" placeholder="Phone Number (10 digits, 05...)"
                                         style="padding: 30px 20px;">
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <input id="image" name="image" type="file" accept="image/*"
                                        class="form-control bg-light border-0" style="padding: 30px 20px;">
                                    <small class="form-text text-muted">Upload company/organization logo
                                        (optional)</small>
                                </div>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="col-sm-12">
                                <button type="submit" name="signup" class="btn btn-primary btn-block"
                                    style="height: 60px">Create Account</button>
                            </div>
                        </div>
                        <p style="text-align: right">Already have an account? <a href="signin.php">Sign In</a></p>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <!-- Signup End -->

<?php include 'includes/footer.php'; ?>