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

<div class="tl-auth">
    <aside class="tl-auth__aside">
        <span class="tl-blob tl-blob--accent tl-blob--anim" style="width:340px;height:340px;top:-100px;right:-70px;opacity:.35;"></span>
        <span class="tl-eyebrow" style="color:var(--tl-accent-light);">Account recovery</span>
        <h2 class="tl-mt-2">Let’s get you back in</h2>
        <p class="tl-mt-2">Enter the email linked to your TrainLink account and we’ll take you through resetting
            your password.</p>
    </aside>

    <div class="tl-auth__panel">
        <div class="tl-auth__card">
            <span class="tl-eyebrow">TrainLink</span>
            <h1 class="tl-mt-2">Forgot Password</h1>
            <p class="tl-text-muted tl-mb-3">We’ll look up your account by email.</p>

            <?php if ($message): ?>
                <div class="alert alert-<?php echo htmlspecialchars($messageType); ?>" role="alert"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <form id="forgotPasswordForm" method="POST" action="forgot-password.php">
                <div class="tl-field">
                    <label class="tl-label" for="email">Email</label>
                    <input class="tl-input" id="email" name="email" type="email" required autocomplete="email"
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                           placeholder="you@example.com">
                </div>
                <button type="submit" name="submit_email" class="tl-btn tl-btn--primary tl-btn--block tl-btn--lg">Continue</button>
            </form>

            <p class="tl-mt-3 tl-text-muted">Remembered it? <a class="tl-link" href="signin.php">Sign in</a></p>
            <p class="tl-mt-1 tl-text-muted">New here? <a class="tl-link" href="signup.php">Register an entity</a></p>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
