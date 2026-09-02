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
    .tl-strength { height: 6px; border-radius: 4px; margin-top: .6rem; background: var(--tl-surface-2); overflow: hidden; }
    .tl-strength > i { display: block; height: 100%; width: 0; border-radius: 4px; transition: width .3s var(--tl-ease), background .3s var(--tl-ease); }
    .tl-strength.weak   > i { width: 25%;  background: var(--tl-danger); }
    .tl-strength.fair   > i { width: 50%;  background: var(--tl-warning); }
    .tl-strength.good    > i { width: 75%;  background: #2f9e6b; }
    .tl-strength.strong  > i { width: 100%; background: var(--tl-success); }
    .tl-reqs { font-size: .86rem; margin-top: .8rem; display: grid; gap: .35rem; }
    .requirement-unmet { color: var(--tl-muted); }
    .requirement-met   { color: var(--tl-success); }
</style>

<div class="tl-auth">
    <aside class="tl-auth__aside">
        <span class="tl-blob tl-blob--accent tl-blob--anim" style="width:340px;height:340px;bottom:-100px;right:-70px;opacity:.35;"></span>
        <span class="tl-eyebrow" style="color:var(--tl-accent-light);">Almost done</span>
        <h2 class="tl-mt-2">Choose a strong new password</h2>
        <p class="tl-mt-2">Use at least eight characters with a mix of upper and lower case, a number and a symbol.</p>
    </aside>

    <div class="tl-auth__panel">
        <div class="tl-auth__card">
            <span class="tl-eyebrow">TrainLink</span>
            <h1 class="tl-mt-2">Reset Password</h1>
            <p class="tl-text-muted tl-mb-3">Enter and confirm your new password.</p>

            <div id="messageContainer">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo htmlspecialchars($messageType); ?>" role="alert"><?php echo htmlspecialchars($message); ?></div>
                <?php endif; ?>
            </div>

            <form id="passwordResetForm" method="POST" action="reset-conn.php">
                <div class="tl-field">
                    <label class="tl-label" for="password">New password</label>
                    <input class="tl-input" id="password" name="password" type="password" required
                           autocomplete="new-password" oninput="checkPasswordStrength()">
                    <div id="passwordStrength" class="tl-strength"><i></i></div>
                    <div id="passwordRequirements" class="tl-reqs">
                        <div id="reqLength" class="requirement-unmet"><i class="far fa-circle" aria-hidden="true"></i> At least 8 characters</div>
                        <div id="reqUppercase" class="requirement-unmet"><i class="far fa-circle" aria-hidden="true"></i> At least one uppercase letter</div>
                        <div id="reqLowercase" class="requirement-unmet"><i class="far fa-circle" aria-hidden="true"></i> At least one lowercase letter</div>
                        <div id="reqNumber" class="requirement-unmet"><i class="far fa-circle" aria-hidden="true"></i> At least one number</div>
                        <div id="reqSpecial" class="requirement-unmet"><i class="far fa-circle" aria-hidden="true"></i> At least one special character</div>
                    </div>
                </div>
                <div class="tl-field">
                    <label class="tl-label" for="confirmPassword">Confirm new password</label>
                    <input class="tl-input" id="confirmPassword" name="confirm_password" type="password" required
                           autocomplete="new-password" oninput="checkPasswordMatch()">
                    <div id="passwordMatch" class="tl-reqs"></div>
                </div>
                <button type="submit" name="reset_password" class="tl-btn tl-btn--primary tl-btn--block tl-btn--lg">
                    <i class="fas fa-key" aria-hidden="true"></i> Update password
                </button>
            </form>

            <p class="tl-mt-3 tl-text-muted"><a class="tl-link" href="signin.php">Back to sign in</a></p>
            <p class="tl-mt-1 tl-text-muted"><a class="tl-link" href="forgot-password.php">Start over</a></p>
        </div>
    </div>
</div>

<script>
    function checkPasswordStrength() {
        var password = document.getElementById('password').value;
        var strengthBar = document.getElementById('passwordStrength');
        var requirements = {
            length: document.getElementById('reqLength'),
            uppercase: document.getElementById('reqUppercase'),
            lowercase: document.getElementById('reqLowercase'),
            number: document.getElementById('reqNumber'),
            special: document.getElementById('reqSpecial')
        };
        function mark(el, met, label) {
            el.className = met ? 'requirement-met' : 'requirement-unmet';
            el.innerHTML = '<i class="' + (met ? 'fas fa-check-circle' : 'far fa-circle') + '" aria-hidden="true"></i> ' + label;
        }
        var score = 0;
        var ok;
        ok = password.length >= 8;            if (ok) score++; mark(requirements.length, ok, 'At least 8 characters');
        ok = /[A-Z]/.test(password);          if (ok) score++; mark(requirements.uppercase, ok, 'At least one uppercase letter');
        ok = /[a-z]/.test(password);          if (ok) score++; mark(requirements.lowercase, ok, 'At least one lowercase letter');
        ok = /\d/.test(password);             if (ok) score++; mark(requirements.number, ok, 'At least one number');
        ok = /[^A-Za-z0-9]/.test(password);   if (ok) score++; mark(requirements.special, ok, 'At least one special character');

        if (score === 5)      strengthBar.className = 'tl-strength strong';
        else if (score >= 3)  strengthBar.className = 'tl-strength good';
        else if (score >= 2)  strengthBar.className = 'tl-strength fair';
        else                  strengthBar.className = 'tl-strength weak';
    }

    function checkPasswordMatch() {
        var password = document.getElementById('password').value;
        var confirmPassword = document.getElementById('confirmPassword').value;
        var matchIndicator = document.getElementById('passwordMatch');
        if (confirmPassword === '') { matchIndicator.innerHTML = ''; return; }
        if (password === confirmPassword) {
            matchIndicator.innerHTML = '<span class="requirement-met"><i class="fas fa-check-circle" aria-hidden="true"></i> Passwords match</span>';
        } else {
            matchIndicator.innerHTML = '<span style="color:var(--tl-danger)"><i class="fas fa-times-circle" aria-hidden="true"></i> Passwords do not match</span>';
        }
    }
</script>

<?php include 'includes/footer.php'; ?>
