<?php
session_start();
include 'database/db.php';

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_email'])) {
    $email = $_POST['email'];

    if (empty($email)) {
        $message = "Please enter your email address.";
        $messageType = "danger";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user) {
                $_SESSION['reset_email'] = $email;
                header("Location: reset-conn.php");
                exit();
            } else {
                $message = "Email address not found in our records.";
                $messageType = "danger";
            }
        } catch (Exception $e) {
            $message = "An error occurred: " . $e->getMessage();
            $messageType = "danger";
        }
    }
}

include 'includes/header.php';
?>

    <!-- Header Start -->
    <div class="jumbotron jumbotron-fluid page-header position-relative overlay-bottom" style="margin-bottom: 90px;"
        dir="rtl">
        <div class="container text-center py-5">
            <h1 class="text-white display-1">Forgot Password</h1>
            <div class="d-inline-flex text-white mb-5">
                <p class="m-0 text-uppercase"><a class="text-white" href="index.php">Home</a></p>
                <i class="fa fa-angle-double-right pt-1 px-3"></i>
                <p class="m-0 text-uppercase">Forgot Password</p>
            </div>
        </div>
    </div>
    <!-- Header End -->

    <div class="container-fluid px-0 py-5">
        <div class="row mx-0 justify-content-center pt-5">
            <div class="col-lg-6">
                <div class="section-title text-center position-relative mb-4">
                    <h6 class="d-inline-block position-relative text-secondary text-uppercase pb-2">Forgot Password</h6>
                    <h1 class="display-4">Enter Your Email</h1>
                </div>
            </div>
        </div>
        <div class="row justify-content-center bg-image mx-0 mb-5">
            <div class="col-lg-6 py-5">
                <div class="bg-white p-5 my-5">

                    <!-- Message Container -->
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

                    <form id="forgotPasswordForm" method="POST" action="forgot-password.php">
                        <div class="form-row">
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <input id="email" name="email" required type="email"
                                        class="form-control bg-light border-0" placeholder="Your Email"
                                        style="padding: 30px 20px;" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                                </div>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="col-sm-12">
                                <button type="submit" name="submit_email" class="btn btn-primary btn-block"
                                    style="height: 60px;">Submit</button>
                            </div>
                        </div>
                    </form>
                    <p style="text-align:left; margin-top: 15px;">New here? <a href="signup.php">Sign Up</a></p>
                    <p style="text-align:left; margin-top: 5px;">Remember your password? <a href="signin.php">Sign
                            In</a></p>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Add real-time email validation
        document.addEventListener('DOMContentLoaded', function () {
            const emailInput = document.getElementById('email');

            emailInput.addEventListener('blur', function () {
                if (this.value && !validateEmail(this.value)) {
                    this.style.borderColor = '#dc3545';
                } else {
                    this.style.borderColor = '';
                }
            });

            emailInput.addEventListener('input', function () {
                // Reset border color when user starts typing
                this.style.borderColor = '';
            });
        });
    </script>

<?php include 'includes/footer.php'; ?>