<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'training_supervisor') {
    header("Location: ../signin.php");
    exit();
}
include '../database/db.php';
$supervisor_id = $_SESSION['user_id'];

$message = '';

// Handle Profile Update (unchanged logic)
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
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'svg', 'webp'];
        if (in_array($file_ext, $allowed)) {
            $new_filename = 'logo_' . $supervisor_id . '_' . time() . '.' . $file_ext;
            if (move_uploaded_file($_FILES['logo']['tmp_name'], $upload_dir . $new_filename)) {
                $logo_query = ", logo_path = ?";
                $params[] = $new_filename;
            }
        }
    }

    $params[] = $supervisor_id;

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

$tl_title  = 'Company Profile';
$tl_active = 'profile';
include 'includes/header.php';

if (!$profile) {
    echo '<div class="tl-empty" data-tl-reveal><h3>Profile unavailable</h3><p>We couldn’t load your company profile. Please try again shortly.</p></div>';
    include 'includes/footer.php';
    exit();
}

$logo = tl_logo_src($profile['logo_path']);
?>

<div class="tl-dash-head" data-tl-reveal>
    <div>
        <div class="tl-dash-head__crumb">Training Entity</div>
        <h1>Company Profile</h1>
        <p>This is what students and academic supervisors see about your organisation.</p>
    </div>
    <div class="tl-dash-head__actions">
        <button class="tl-btn tl-btn--primary tl-btn--sm" data-toggle="modal" data-target="#editProfileModal">
            <i class="fa fa-pen" aria-hidden="true"></i> Edit profile
        </button>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-success" role="alert" data-tl-toast data-type="success"><?php echo tl_esc($message); ?></div>
<?php endif; ?>

<div class="tl-panel" data-tl-reveal>
    <div class="tl-profile-head">
        <img class="tl-profile-head__avatar tl-profile-head__avatar--logo" src="<?php echo $logo; ?>"
             alt="<?php echo tl_esc($profile['company_name']); ?> logo" onerror="this.src='../img/logo-placeholder.svg'">
        <div>
            <h1><?php echo tl_esc($profile['company_name']); ?></h1>
            <div class="tl-profile-head__meta">
                <span><i class="fa fa-briefcase" aria-hidden="true"></i><?php echo tl_esc($profile['department'] ?: 'Industry not set'); ?></span>
                <span><i class="fa fa-map-marker-alt" aria-hidden="true"></i><?php echo tl_esc($profile['location'] ?: '—'); ?></span>
                <span><i class="fa fa-envelope" aria-hidden="true"></i><?php echo tl_esc($profile['email']); ?></span>
            </div>
        </div>
    </div>
</div>

<div class="tl-panel" data-tl-reveal>
    <div class="tl-panel__head"><h2>Company details</h2></div>
    <div class="tl-panel__body">
        <dl class="tl-dl">
            <div><dt>Company name</dt><dd><?php echo tl_esc($profile['company_name']); ?></dd></div>
            <div><dt>Industry sector</dt><dd><?php echo tl_esc($profile['department'] ?: '—'); ?></dd></div>
            <div><dt>Primary email</dt><dd><?php echo tl_esc($profile['email']); ?></dd></div>
            <div><dt>Location</dt><dd><?php echo tl_esc($profile['location'] ?: '—'); ?></dd></div>
            <div><dt>Website</dt><dd>
                <?php if (!empty($profile['website'])): ?>
                    <a class="tl-link" href="<?php echo tl_esc($profile['website']); ?>" target="_blank" rel="noopener"><?php echo tl_esc($profile['website']); ?></a>
                <?php else: ?>—<?php endif; ?>
            </dd></div>
        </dl>
    </div>
</div>

<!-- Edit Profile Modal -->
<div class="modal fade" id="editProfileModal" tabindex="-1" role="dialog" aria-labelledby="editProfileModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editProfileModalLabel">Edit company profile</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <form id="editProfileForm" method="POST" action="profile.php" enctype="multipart/form-data">
                    <input type="hidden" name="update_profile" value="1">
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>Company name</label>
                            <input type="text" name="company_name" class="form-control" value="<?php echo tl_esc($profile['company_name']); ?>" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Industry sector</label>
                            <input type="text" name="department" class="form-control" value="<?php echo tl_esc($profile['department']); ?>" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Location</label>
                            <input type="text" name="location" class="form-control" value="<?php echo tl_esc($profile['location']); ?>" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Website</label>
                            <input type="text" name="website" class="form-control" value="<?php echo tl_esc($profile['website']); ?>" required>
                        </div>
                        <div class="col-md-12 form-group">
                            <label>Company logo <span style="font-weight:400;color:var(--tl-muted);">(PNG, JPG or SVG)</span></label>
                            <input type="file" name="logo" class="form-control-file" accept="image/*">
                        </div>
                    </div>
                    <div class="text-right">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
