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

<div class="tl-auth">
    <aside class="tl-auth__aside">
        <span class="tl-blob tl-blob--accent tl-blob--anim" style="width:360px;height:360px;bottom:-120px;left:-80px;opacity:.35;"></span>
        <span class="tl-eyebrow" style="color:var(--tl-accent-light);">For training entities</span>
        <h2 class="tl-mt-2">Publish opportunities and host university trainees</h2>
        <p class="tl-mt-2">Register your organisation to post training opportunities, review student applications
            and submit evaluations the university receives directly.</p>
        <ul class="tl-mt-4" style="list-style:none;padding:0;display:grid;gap:.9rem;color:var(--tl-on-primary);">
            <li><i class="fa fa-check-circle" aria-hidden="true"></i>&nbsp; Reach pre-screened students</li>
            <li><i class="fa fa-check-circle" aria-hidden="true"></i>&nbsp; Structured applications &amp; evaluations</li>
            <li><i class="fa fa-check-circle" aria-hidden="true"></i>&nbsp; Direct line to academic supervisors</li>
        </ul>
    </aside>

    <div class="tl-auth__panel">
        <div class="tl-auth__card">
            <span class="tl-eyebrow">TrainLink</span>
            <h1 class="tl-mt-2">Create an Entity Account</h1>
            <p class="tl-text-muted tl-mb-3">New accounts are activated after review by the training unit.</p>

            <?php if ($message): ?>
                <div class="alert alert-<?php echo htmlspecialchars($messageType); ?>" role="alert"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <form id="signupForm" method="POST" action="signup.php" enctype="multipart/form-data">
                <div class="tl-field">
                    <label class="tl-label" for="name">Full name / contact <span class="tl-req">*</span></label>
                    <input class="tl-input" id="name" name="name" type="text" required>
                </div>
                <div class="tl-field">
                    <label class="tl-label" for="email">Email <span class="tl-req">*</span></label>
                    <input class="tl-input" id="email" name="email" type="email" required placeholder="name@outlook.com">
                    <span class="tl-help">Must end with <strong>@outlook.com</strong>.</span>
                </div>
                <div class="tl-field">
                    <label class="tl-label" for="location">Organisation location <span class="tl-opt">(optional)</span></label>
                    <input class="tl-input" id="location" name="location" type="text" placeholder="City">
                </div>
                <div class="tl-field">
                    <label class="tl-label" for="password">Password <span class="tl-req">*</span></label>
                    <input class="tl-input" id="password" name="password" type="password" required autocomplete="new-password">
                    <span class="tl-help">8+ characters, with an uppercase, a lowercase and a special character.</span>
                </div>
                <div class="tl-field">
                    <label class="tl-label" for="phone">Phone <span class="tl-req">*</span></label>
                    <input class="tl-input" id="phone" name="phone" type="tel" required placeholder="05XXXXXXXX">
                    <span class="tl-help">10 digits, starting with 05.</span>
                </div>
                <div class="tl-field">
                    <label class="tl-label" for="image">Organisation logo <span class="tl-opt">(optional)</span></label>
                    <label class="tl-file" for="image">
                        <i class="fa fa-cloud-upload-alt" aria-hidden="true" style="color:var(--tl-accent-dark);font-size:1.3rem;"></i>
                        <span class="tl-text-muted">Click to choose an image file</span>
                        <input id="image" name="image" type="file" accept="image/*"
                               onchange="this.parentNode.querySelector('span').textContent = this.files[0] ? this.files[0].name : 'Click to choose an image file';">
                    </label>
                </div>
                <button type="submit" name="signup" class="tl-btn tl-btn--primary tl-btn--block tl-btn--lg tl-mt-1">Create Account</button>
            </form>

            <p class="tl-mt-3 tl-text-muted">Already registered? <a class="tl-link" href="signin.php">Sign in</a></p>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
