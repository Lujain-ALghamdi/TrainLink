<?php
include 'includes/header.php';

$msg = '';
$msg_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $new_name = trim($_POST['full_name']);
    $new_phone = trim($_POST['phone']);
    $new_address = trim($_POST['address']);
    
    $new_email = trim($_POST['email']);
    $new_academic_id = trim($_POST['academic_id']);
    $new_gpa = trim($_POST['gpa']);
    $new_specialization = trim($_POST['specialization']);
    
    // Handle CV upload
    $cv_path = $student['cv_file_path'] ?? null;
    if (isset($_FILES['cv']) && $_FILES['cv']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        if (in_array($_FILES['cv']['type'], $allowed)) {
            $target_dir = "../uploads/cvs/";
            if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
            $filename = time() . '_' . basename($_FILES['cv']['name']);
            if (move_uploaded_file($_FILES['cv']['tmp_name'], $target_dir . $filename)) {
                $cv_path = "cvs/" . $filename;
            }
        } else {
            $msg = 'Invalid file format. Only PDF and Word docs allowed.';
            $msg_type = 'danger';
        }
    }

    if (!$msg) {
        try {
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE users SET full_name = ?, phone = ?, email = ? WHERE id = ?")->execute([$new_name, $new_phone, $new_email, $user_id]);
            $pdo->prepare("UPDATE students SET address = ?, cv_file_path = ?, academic_id = ?, gpa = ?, specialization = ? WHERE user_id = ?")->execute([$new_address, $cv_path, $new_academic_id, $new_gpa, $new_specialization, $user_id]);
            $pdo->commit();
            $msg = 'Profile updated successfully!';
            $msg_type = 'success';
        } catch (Exception $e) {
            $pdo->rollBack();
            $msg = 'Failed to update profile.';
            $msg_type = 'danger';
        }
    }
}

// Fetch student info
$stmt = $pdo->prepare("
    SELECT u.full_name, u.email, u.phone, s.academic_id, s.gpa, s.specialization, s.cv_file_path, s.address
    FROM users u
    JOIN students s ON u.id = s.user_id
    WHERE u.id = ?
");
$stmt->execute([$user_id]);
$student = $stmt->fetch();

$full_name = htmlspecialchars($student['full_name'] ?? '');
$email = htmlspecialchars($student['email'] ?? '');
$phone = htmlspecialchars($student['phone'] ?? '');
$academic_id = htmlspecialchars($student['academic_id'] ?? '');
$gpa = htmlspecialchars($student['gpa'] ?? '');
$specialization = htmlspecialchars($student['specialization'] ?? '');
$address = htmlspecialchars($student['address'] ?? '');
$cv_file_path = $student['cv_file_path'] ? '../uploads/' . htmlspecialchars($student['cv_file_path']) : '#';
?>

    <!-- Header Start -->
    <div class="jumbotron jumbotron-fluid page-header position-relative overlay-bottom" style="margin-bottom: 90px;">
        <div class="container text-center py-5">
            <h1 class="text-white display-1">Profile</h1>
            <div class="d-inline-flex text-white mb-5">
                <p class="m-0 text-uppercase"><a class="text-white" href="index.php">Home</a></p>
                <i class="fa fa-angle-double-right pt-1 px-3"></i>
                <p class="m-0 text-uppercase">Profile</p>
            </div>

        </div>
    </div>
    <!-- Header End -->
    <!-- Detail Start -->
    <div class="container-fluid py-5">
        <div class="container py-5">
            <?php if($msg): ?>
                <div class="alert alert-<?php echo $msg_type; ?> alert-dismissible fade show" role="alert">
                    <?php echo $msg; ?>
                    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                </div>
            <?php endif; ?>
            <div class="row">
                <div class="col-lg-12">
                    <div class="mb-5">
                        <div class="section-title position-relative mb-5 d-flex justify-content-between align-items-center">
                            <h1 style="font-family: cairo;color: #1C4A64 !important;"
                                class="position-relative text-secondary text-uppercase pb-2 m-0">Profile Information</h1>
                            <button id="editBtn" class="btn btn-primary px-4 rounded-pill">Edit Profile</button>
                        </div>

                        <!-- View Mode -->
                        <div id="viewMode" class="row">
                            <div class="col-lg-12">
                                <div class="mb-5 py-3" style="background-color: #F6F7F9 !important;padding: 10px; border-radius: 8px;">
                                    <div class="d-flex justify-content-between border-bottom px-4 align-items-center"
                                        style="background-color: #FFF;margin-bottom: 10px;height: 60px; border-radius: 5px;">
                                        <h4 class="m-0" style="font-family: cairo;font-size: 18px;color: #1D4231;">Name:</h4>
                                        <h6 class="m-0" style="font-family: cairo"><?php echo $full_name; ?></h6>
                                    </div>
                                    <div class="d-flex justify-content-between border-bottom px-4 align-items-center"
                                        style="background-color: #FFF;margin-bottom: 10px;height: 60px; border-radius: 5px;">
                                        <h4 class="m-0" style="font-family: cairo;font-size: 18px;color: #1D4231;">Email:</h4>
                                        <h6 class="m-0" style="font-family: cairo"><?php echo $email; ?></h6>
                                    </div>
                                    <div class="d-flex justify-content-between border-bottom px-4 align-items-center"
                                        style="background-color: #FFF;margin-bottom: 10px;height: 60px; border-radius: 5px;">
                                        <h4 class="m-0" style="font-family: cairo;font-size: 18px;color: #1D4231;">Phone:</h4>
                                        <h6 class="m-0" style="font-family: cairo"><?php echo $phone ?: 'Not provided'; ?></h6>
                                    </div>
                                    <div class="d-flex justify-content-between border-bottom px-4 align-items-center"
                                        style="background-color: #FFF;margin-bottom: 10px;height: 60px; border-radius: 5px;">
                                        <h4 class="m-0" style="font-family: cairo;font-size: 18px;color: #1D4231;">Academic Number:</h4>
                                        <h6 class="m-0" style="font-family: cairo"><?php echo $academic_id; ?></h6>
                                    </div>
                                    <div class="d-flex justify-content-between border-bottom px-4 align-items-center"
                                        style="background-color: #FFF;margin-bottom: 10px;height: 60px; border-radius: 5px;">
                                        <h4 class="m-0" style="font-family: cairo;font-size: 18px;color: #1D4231;">GPA:</h4>
                                        <h6 class="m-0" style="font-family: cairo"><?php echo $gpa; ?></h6>
                                    </div>
                                    <div class="d-flex justify-content-between border-bottom px-4 align-items-center"
                                        style="background-color: #FFF;margin-bottom: 10px;height: 60px; border-radius: 5px;">
                                        <h4 class="m-0" style="font-family: cairo;font-size: 18px;color: #1D4231;">Specialization:</h4>
                                        <h6 class="m-0" style="font-family: cairo"><?php echo $specialization; ?></h6>
                                    </div>
                                    <div class="d-flex justify-content-between border-bottom px-4 align-items-center"
                                        style="background-color: #FFF;margin-bottom: 10px;height: 60px; border-radius: 5px;">
                                        <h4 class="m-0" style="font-family: cairo;font-size: 18px;color: #1D4231;">Address:</h4>
                                        <h6 class="m-0" style="font-family: cairo"><?php echo $address ?: 'Not provided'; ?></h6>
                                    </div>
                                    <div class="d-flex justify-content-between border-bottom px-4 align-items-center"
                                        style="background-color: #FFF;margin-bottom: 10px;height: 60px; border-radius: 5px;">
                                        <h4 class="m-0" style="font-family: cairo;font-size: 18px;color: #1D4231;">CV:</h4>
                                        <h6 class="m-0" style="font-family: cairo">
                                            <?php if ($student['cv_file_path']): ?>
                                                <a href="<?php echo $cv_file_path; ?>" target="_blank" class="btn btn-sm btn-outline-primary"><i class="fa fa-download"></i> Download</a>
                                            <?php else: ?>
                                                <span class="text-muted">No CV uploaded</span>
                                            <?php endif; ?>
                                        </h6>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Edit Mode -->
                        <div id="editMode" class="row d-none">
                            <div class="col-lg-12">
                                <form method="post" enctype="multipart/form-data" class="mb-5 py-4 px-4" style="background-color: #F6F7F9 !important; border-radius: 8px;">
                                    <div class="row">
                                        <div class="col-md-6 form-group">
                                            <label class="font-weight-bold text-dark">Full Name</label>
                                            <input type="text" name="full_name" class="form-control" value="<?php echo $full_name; ?>" required>
                                        </div>
                                        <div class="col-md-6 form-group">
                                            <label class="font-weight-bold text-dark">Phone Number</label>
                                            <input type="text" name="phone" class="form-control" value="<?php echo $phone; ?>">
                                        </div>
                                        <div class="col-md-12 form-group">
                                            <label class="font-weight-bold text-dark">Email</label>
                                            <input type="email" name="email" class="form-control" value="<?php echo $email; ?>" required>
                                        </div>
                                        <div class="col-md-6 form-group">
                                            <label class="font-weight-bold text-dark">Academic Number</label>
                                            <input type="text" name="academic_id" class="form-control" value="<?php echo $academic_id; ?>">
                                        </div>
                                        <div class="col-md-6 form-group">
                                            <label class="font-weight-bold text-dark">GPA</label>
                                            <input type="number" step="0.01" min="0" max="5" name="gpa" class="form-control" value="<?php echo $gpa; ?>">
                                        </div>
                                        <div class="col-md-6 form-group">
                                            <label class="font-weight-bold text-dark">Specialization</label>
                                            <input type="text" name="specialization" class="form-control" value="<?php echo $specialization; ?>">
                                        </div>
                                        <div class="col-md-6 form-group">
                                            <label class="font-weight-bold text-dark">Address</label>
                                            <input type="text" name="address" class="form-control" value="<?php echo $address; ?>">
                                        </div>
                                        <div class="col-md-12 form-group">
                                            <label class="font-weight-bold text-dark">Upload New CV (PDF/Word)</label>
                                            <input type="file" name="cv" class="form-control-file">
                                            <?php if ($student['cv_file_path']): ?>
                                                <small class="text-muted mt-2 d-block">Current: <a href="<?php echo $cv_file_path; ?>" target="_blank">View</a></small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="mt-4 pt-3 border-top text-right">
                                        <button type="button" id="cancelBtn" class="btn btn-secondary mr-2">Cancel</button>
                                        <button type="submit" name="update_profile" class="btn btn-primary px-4">Save Changes</button>
                                    </div>
                                </form>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Detail End -->

<?php include 'includes/footer.php'; ?>

<script>
document.getElementById('editBtn').addEventListener('click', function() {
    document.getElementById('viewMode').classList.add('d-none');
    document.getElementById('editMode').classList.remove('d-none');
    this.classList.add('d-none');
});

document.getElementById('cancelBtn').addEventListener('click', function() {
    document.getElementById('editMode').classList.add('d-none');
    document.getElementById('viewMode').classList.remove('d-none');
    document.getElementById('editBtn').classList.remove('d-none');
});
</script>
