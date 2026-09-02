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
                            header("Location: student/index.php");
                            break;
                        case 'training_supervisor':
                            header("Location: trainning_supervisor/index.php");
                            break;
                        case 'academic_supervisor':
                            header("Location: academic_supervisor/index.php");
                            break;
                        case 'university_admin':
                            $stmt_univ = $pdo->prepare("SELECT id FROM universities WHERE user_id = ?");
                            $stmt_univ->execute([$user['id']]);
                            $univ = $stmt_univ->fetch();
                            if ($univ) {
                                $_SESSION['university_id'] = $univ['id'];
                            }
                            header("Location: university/index.php");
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

<div class="tl-auth">
    <aside class="tl-auth__aside">
        <span class="tl-blob tl-blob--accent tl-blob--anim" style="width:360px;height:360px;top:-120px;right:-80px;opacity:.35;"></span>
        <span class="tl-eyebrow" style="color:var(--tl-accent-light);">Welcome back</span>
        <h2 class="tl-mt-2">Sign in to keep your training on track</h2>
        <p class="tl-mt-2">Applications, attendance, supervision visits, reports and evaluations —
            all in one place for students, supervisors, entities and the university.</p>
        <div class="tl-mt-4" style="opacity:.9;">
            <?php include 'includes/network_svg.php'; ?>
        </div>
    </aside>

    <div class="tl-auth__panel">
        <div class="tl-auth__card">
            <span class="tl-eyebrow">TrainLink</span>
            <h1 class="tl-mt-2">Sign In</h1>
            <p class="tl-text-muted tl-mb-3">Enter your credentials to continue.</p>

            <?php if ($message): ?>
                <div class="alert alert-<?php echo htmlspecialchars($messageType); ?>" role="alert"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success" role="alert">
                    <?php echo htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?>
                </div>
            <?php endif; ?>

            <form id="signinForm" method="POST" action="signin.php">
                <div class="tl-field">
                    <label class="tl-label" for="email">Email</label>
                    <input class="tl-input" id="email" name="email" type="email" required autocomplete="email" placeholder="you@example.com">
                </div>
                <div class="tl-field">
                    <label class="tl-label" for="password">Password</label>
                    <input class="tl-input" id="password" name="password" type="password" required autocomplete="current-password" placeholder="Your password">
                </div>
                <button type="submit" name="signin" class="tl-btn tl-btn--primary tl-btn--block tl-btn--lg tl-mt-1">Sign In</button>
            </form>

            <p class="tl-mt-3 tl-text-muted">New here? <a class="tl-link" href="signup.php">Register an entity</a></p>
            <p class="tl-mt-1 tl-text-muted">Forgot your password? <a class="tl-link" href="forgot-password.php">Reset it</a></p>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
