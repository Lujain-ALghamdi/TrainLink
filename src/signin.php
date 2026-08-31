<?php
session_start();
include 'database/db.php';

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['signin'])) {
    $email = $_POST['email'];
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $message = "Please fill in all fields.";
        $messageType = "danger";
    }
    else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                if ($user['status'] == 0) {
                    $message = "Your account is pending review by the administrator.";
                    $messageType = "warning";
                }
                elseif ($user['status'] == 2) {
                    $message = "Your account has been rejected.";
                    $messageType = "danger";
                }
                elseif ($user['status'] == 3) {
                    $message = "Your account has been suspended.";
                    $messageType = "danger";
                }
                else {
                    // Success
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['full_name'] = $user['full_name'];
                    $_SESSION['role'] = $user['role'];

                    // Redirect based on role
                    switch ($user['role']) {
                        case 'student':
                            header("Location: student/profile.php");
                            break;
                        case 'training_supervisor':
                            header("Location: trainning_supervisor/opportunities.php");
                            break;
                        case 'academic_supervisor':
                            header("Location: academic_supervisor/students.php");
                            break;
                        case 'university_admin':
                            $stmt_univ = $pdo->prepare("SELECT id FROM universities WHERE user_id = ?");
                            $stmt_univ->execute([$user['id']]);
                            $univ = $stmt_univ->fetch();
                            if ($univ) {
                                $_SESSION['university_id'] = $univ['id'];
                            }
                            header("Location: university/students.php");
                            break;
                        default:
                            header("Location: index.php");
                    }
                    exit();
                }
            }
            else {
                $message = "Invalid email or password.";
                $messageType = "danger";
            }
        }
        catch (Exception $e) {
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
            <h1 class="text-white display-1">Sign In</h1>
            <div class="d-inline-flex text-white mb-5">
                <p class="m-0 text-uppercase"><a class="text-white" href="index.php">Home</a></p>
                <i class="fa fa-angle-double-right pt-1 px-3"></i>
                <p class="m-0 text-uppercase">Sign In</p>
            </div>
        </div>
    </div>
    <!-- Header End -->

    <!-- Login Start -->
    <div class="container-fluid px-0 py-5">
        <div class="row justify-content-center bg-image mx-0 mb-5">
            <div class="col-lg-6 py-5">
                <div class="card p-5 my-5">
                    <h1 class="text-center mb-4">Sign In</h1>

                    <!-- Error Messages Placeholder -->
                    <div id="errorMessages">
                        <?php if ($message): ?>
                            <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
                                <?php echo $message; ?>
                                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                        <?php endif; ?>
                        <?php if (isset($_SESSION['success_message'])): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <?php 
                                    echo $_SESSION['success_message']; 
                                    unset($_SESSION['success_message']);
                                ?>
                                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>

                    <form id="signinForm" method="POST" action="signin.php">
                        <div class="form-row">
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <input id="email" name="email" required type="email"
                                        class="form-control bg-light border-0" placeholder="Email"
                                        style="padding: 30px 20px;">
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <input id="password" name="password" required type="password"
                                        class="form-control bg-light border-0" placeholder="Password"
                                        style="padding: 30px 20px;">
                                </div>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="col-sm-12">
                                <button type="submit" name="signin" class="btn btn-primary btn-block"
                                    style="height: 60px">Sign In</button>
                            </div>
                        </div>
                        <p style="text-align: right">New here? <a href="signup.php">Sign Up</a></p><br />
                        <p style="text-align: right">Forgot Password? <a href="forgot-password.php">Reset Password</a>
                        </p>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <!-- Login End -->

<?php include 'includes/footer.php'; ?>