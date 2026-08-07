<?php
session_start();
include 'database/db.php';

// Check if email is in session
if (!isset($_SESSION['reset_email'])) {
    header("Location: forgot-password.php");
    exit();
}

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reset_password'])) {
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $email = $_SESSION['reset_email'];

    if (empty($password) || empty($confirm_password)) {
        $message = "Please fill in all fields.";
        $messageType = "danger";
    } elseif ($password !== $confirm_password) {
        $message = "Passwords do not match.";
        $messageType = "danger";
    } else {
        try {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE email = ?");
            if ($stmt->execute([$hashed_password, $email])) {
                // Success - Clear session and set success message for signin page
                $_SESSION['success_message'] = "Password updated successfully. You can now sign in.";
                unset($_SESSION['reset_email']);
                header("Location: signin.php");
                exit();
            } else {
                $message = "Failed to update password. Please try again.";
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

    <style>
        .password-strength {
            height: 5px;
            border-radius: 3px;
            margin-top: 5px;
            transition: all 0.3s ease;
        }

        .strength-weak {
            background-color: #dc3545;
            width: 25%;
        }

        .strength-fair {
            background-color: #ffc107;
            width: 50%;
        }

        .strength-good {
            background-color: #28a745;
            width: 75%;
        }

        .strength-strong {
            background-color: #20c997;
            width: 100%;
        }

        .password-requirements {
            font-size: 0.85rem;
            margin-top: 10px;
        }

        .requirement-met {
            color: #28a745;
        }

        .requirement-unmet {
            color: #6c757d;
        }
    </style>

    <!-- Header Start -->
    <div class="jumbotron jumbotron-fluid page-header position-relative overlay-bottom" style="margin-bottom: 90px;"
        dir="rtl">
        <div class="container text-center py-5">
            <h1 class="text-white display-1">Reset Password</h1>
            <div class="d-inline-flex text-white mb-5">
                <p class="m-0 text-uppercase"><a class="text-white" href="index.php">Home</a></p>
                <i class="fa fa-angle-double-right pt-1 px-3"></i>
                <p class="m-0 text-uppercase">Reset Password</p>
            </div>
        </div>
    </div>
    <!-- Header End -->

    <div class="container-fluid px-0 py-5">
        <div class="row mx-0 justify-content-center pt-5">
            <div class="col-lg-6">
                <div class="section-title text-center position-relative mb-4">
                    <h6 class="d-inline-block position-relative text-secondary text-uppercase pb-2">Reset Password</h6>
                    <h1 class="display-4">Enter Your New Password</h1>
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

                    <!-- Password Reset Form -->
                    <form id="passwordResetForm" method="POST" action="reset-conn.php">
                        <div class="form-row">
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <input id="password" name="password" required type="password"
                                        class="form-control bg-light border-0" placeholder="New Password"
                                        style="padding: 30px 20px;" oninput="checkPasswordStrength()">
                                    <!-- Password Strength Indicator -->
                                    <div id="passwordStrength" class="password-strength"></div>
                                    <!-- Password Requirements -->
                                    <div id="passwordRequirements" class="password-requirements">
                                        <div id="reqLength" class="requirement-unmet">
                                            <i class="far fa-circle mr-1"></i> At least 8 characters
                                        </div>
                                        <div id="reqUppercase" class="requirement-unmet">
                                            <i class="far fa-circle mr-1"></i> At least one uppercase letter
                                        </div>
                                        <div id="reqLowercase" class="requirement-unmet">
                                            <i class="far fa-circle mr-1"></i> At least one lowercase letter
                                        </div>
                                        <div id="reqNumber" class="requirement-unmet">
                                            <i class="far fa-circle mr-1"></i> At least one number
                                        </div>
                                        <div id="reqSpecial" class="requirement-unmet">
                                            <i class="far fa-circle mr-1"></i> At least one special character
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <input id="confirmPassword" name="confirm_password" required type="password"
                                        class="form-control bg-light border-0" placeholder="Confirm New Password"
                                        style="padding: 30px 20px;" oninput="checkPasswordMatch()">
                                    <!-- Password Match Indicator -->
                                    <div id="passwordMatch" class="password-requirements mt-2"></div>
                                </div>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="col-sm-12">
                                <button type="submit" name="reset_password" class="btn btn-primary btn-block"
                                    style="height: 60px;">
                                    <i class="fas fa-key mr-2"></i>Update Password
                                </button>
                            </div>
                        </div>
                    </form>

                    <!-- Additional Links -->
                    <div class="mt-4 text-center">
                        <p class="mb-2">
                            <a href="signin.php" class="text-primary">
                                <i class="fas fa-sign-in-alt mr-1"></i>Back to Sign In
                            </a>
                        </p>
                        <p class="mb-0">
                            <a href="forgot-password.php" class="text-secondary">
                                <i class="fas fa-redo mr-1"></i>Resend Reset Link
                            </a>
                        </p>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <script>
        // Password strength checker
        function checkPasswordStrength() {
            const password = document.getElementById('password').value;
            const strengthBar = document.getElementById('passwordStrength');
            const requirements = {
                length: document.getElementById('reqLength'),
                uppercase: document.getElementById('reqUppercase'),
                lowercase: document.getElementById('reqLowercase'),
                number: document.getElementById('reqNumber'),
                special: document.getElementById('reqSpecial')
            };

            let score = 0;
            let strength = 'weak';

            // Check requirements
            if (password.length >= 8) {
                score++;
                requirements.length.classList.remove('requirement-unmet');
                requirements.length.classList.add('requirement-met');
                requirements.length.innerHTML = '<i class="fas fa-check-circle mr-1"></i> At least 8 characters';
            } else {
                requirements.length.classList.remove('requirement-met');
                requirements.length.classList.add('requirement-unmet');
                requirements.length.innerHTML = '<i class="far fa-circle mr-1"></i> At least 8 characters';
            }

            if (/[A-Z]/.test(password)) {
                score++;
                requirements.uppercase.classList.remove('requirement-unmet');
                requirements.uppercase.classList.add('requirement-met');
                requirements.uppercase.innerHTML = '<i class="fas fa-check-circle mr-1"></i> At least one uppercase letter';
            } else {
                requirements.uppercase.classList.remove('requirement-met');
                requirements.uppercase.classList.add('requirement-unmet');
                requirements.uppercase.innerHTML = '<i class="far fa-circle mr-1"></i> At least one uppercase letter';
            }

            if (/[a-z]/.test(password)) {
                score++;
                requirements.lowercase.classList.remove('requirement-unmet');
                requirements.lowercase.classList.add('requirement-met');
                requirements.lowercase.innerHTML = '<i class="fas fa-check-circle mr-1"></i> At least one lowercase letter';
            } else {
                requirements.lowercase.classList.remove('requirement-met');
                requirements.lowercase.classList.add('requirement-unmet');
                requirements.lowercase.innerHTML = '<i class="far fa-circle mr-1"></i> At least one lowercase letter';
            }

            if (/\d/.test(password)) {
                score++;
                requirements.number.classList.remove('requirement-unmet');
                requirements.number.classList.add('requirement-met');
                requirements.number.innerHTML = '<i class="fas fa-check-circle mr-1"></i> At least one number';
            } else {
                requirements.number.classList.remove('requirement-met');
                requirements.number.classList.add('requirement-unmet');
                requirements.number.innerHTML = '<i class="far fa-circle mr-1"></i> At least one number';
            }

            if (/[^A-Za-z0-9]/.test(password)) {
                score++;
                requirements.special.classList.remove('requirement-unmet');
                requirements.special.classList.add('requirement-met');
                requirements.special.innerHTML = '<i class="fas fa-check-circle mr-1"></i> At least one special character';
            } else {
                requirements.special.classList.remove('requirement-met');
                requirements.special.classList.add('requirement-unmet');
                requirements.special.innerHTML = '<i class="far fa-circle mr-1"></i> At least one special character';
            }

            // Determine strength
            if (score === 5) {
                strength = 'strong';
                strengthBar.className = 'password-strength strength-strong';
            } else if (score >= 3) {
                strength = 'good';
                strengthBar.className = 'password-strength strength-good';
            } else if (score >= 2) {
                strength = 'fair';
                strengthBar.className = 'password-strength strength-fair';
            } else {
                strength = 'weak';
                strengthBar.className = 'password-strength strength-weak';
            }

            return strength;
        }

        // Check password match
        function checkPasswordMatch() {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            const matchIndicator = document.getElementById('passwordMatch');

            if (confirmPassword === '') {
                matchIndicator.innerHTML = '';
                return;
            }

            if (password === confirmPassword) {
                matchIndicator.innerHTML = '<span class="requirement-met"><i class="fas fa-check-circle mr-1"></i> Passwords match</span>';
                return true;
            } else {
                matchIndicator.innerHTML = '<span class="text-danger"><i class="fas fa-times-circle mr-1"></i> Passwords do not match</span>';
                return false;
            }
        }

        // Show message
        function showMessage(type, text) {
            const messageContainer = document.getElementById('messageContainer');
            const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';

            const messageDiv = document.createElement('div');
            messageDiv.className = `alert ${alertClass} alert-dismissible fade show`;
            messageDiv.role = 'alert';
            messageDiv.innerHTML = `
            ${text}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        `;

            messageContainer.innerHTML = '';
            messageContainer.appendChild(messageDiv);

            // Auto dismiss after 5 seconds
            if (type !== 'success') {
                setTimeout(() => {
                    if (messageDiv.parentElement) {
                        messageDiv.remove();
                    }
                }, 5000);
            }
        }

        // Remove resetPassword function as it's replaced by POST submission

        // Add enter key support
        document.addEventListener('DOMContentLoaded', function () {
            const inputs = document.querySelectorAll('input[type="password"]');
            inputs.forEach(input => {
                input.addEventListener('keypress', function (e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        resetPassword();
                    }
                });
            });

            // Add password visibility toggle
            const passwordInputs = document.querySelectorAll('input[type="password"]');
            passwordInputs.forEach(input => {
                const wrapper = document.createElement('div');
                wrapper.className = 'position-relative';

                const toggleBtn = document.createElement('button');
                toggleBtn.type = 'button';
                toggleBtn.className = 'btn btn-link position-absolute';
                toggleBtn.style.right = '10px';
                toggleBtn.style.top = '50%';
                toggleBtn.style.transform = 'translateY(-50%)';
                toggleBtn.style.zIndex = '10';
                toggleBtn.innerHTML = '<i class="far fa-eye"></i>';

                toggleBtn.addEventListener('click', function () {
                    if (input.type === 'password') {
                        input.type = 'text';
                        this.innerHTML = '<i class="far fa-eye-slash"></i>';
                    } else {
                        input.type = 'password';
                        this.innerHTML = '<i class="far fa-eye"></i>';
                    }
                });

                input.parentNode.insertBefore(wrapper, input);
                wrapper.appendChild(input);
                wrapper.appendChild(toggleBtn);
            });
        });
    </script>

<?php include 'includes/footer.php'; ?>