<?php
$tl_title  = 'My Profile';
$tl_active = 'profile';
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

// Profile completeness (real fields only)
$fields = [$full_name, $email, $phone, $academic_id, $gpa, $specialization, $address, $student['cv_file_path'] ?? ''];
$filled = count(array_filter($fields, fn($v) => trim((string) $v) !== ''));
$completeness = round($filled / count($fields) * 100);
?>

<div class="tl-dash-head" data-tl-reveal>
    <div>
        <div class="tl-dash-head__crumb">Student</div>
        <h1>My Profile</h1>
        <p>Keep your academic and contact details current — training entities see this when reviewing applications.</p>
    </div>
    <div class="tl-dash-head__actions">
        <button id="editBtn" class="tl-btn tl-btn--primary tl-btn--sm"><i class="fa fa-pen" aria-hidden="true"></i> Edit profile</button>
    </div>
</div>

<?php if ($msg): ?>
    <div class="alert alert-<?php echo htmlspecialchars($msg_type); ?>" role="alert"
         data-tl-toast data-type="<?php echo htmlspecialchars($msg_type); ?>"><?php echo htmlspecialchars($msg); ?></div>
<?php endif; ?>

<div class="tl-panel" data-tl-reveal>
    <div class="tl-profile-head">
        <span class="tl-profile-head__avatar"><?php echo tl_esc(tl_initials($student['full_name'] ?? 'S')); ?></span>
        <div>
            <h1><?php echo $full_name ?: 'Student'; ?></h1>
            <div class="tl-profile-head__meta">
                <span><i class="fa fa-envelope" aria-hidden="true"></i><?php echo $email ?: '—'; ?></span>
                <span><i class="fa fa-id-card" aria-hidden="true"></i><?php echo $academic_id ?: 'No academic ID'; ?></span>
                <span><i class="fa fa-graduation-cap" aria-hidden="true"></i><?php echo $specialization ?: 'Specialization not set'; ?></span>
            </div>
        </div>
        <div style="margin-left:auto;text-align:right;min-width:160px;">
            <div style="font-size:.8rem;color:var(--tl-muted);margin-bottom:.3rem;">Profile <?php echo $completeness; ?>% complete</div>
            <div class="progress"><div class="progress-bar" style="width:<?php echo $completeness; ?>%"></div></div>
        </div>
    </div>
</div>

<!-- View mode -->
<div id="viewMode" class="tl-panel" data-tl-reveal>
    <div class="tl-panel__head"><h2>Profile information</h2></div>
    <div class="tl-panel__body">
        <dl class="tl-dl">
            <div><dt>Full name</dt><dd><?php echo $full_name ?: '—'; ?></dd></div>
            <div><dt>Email</dt><dd><?php echo $email ?: '—'; ?></dd></div>
            <div><dt>Phone</dt><dd><?php echo $phone ?: 'Not provided'; ?></dd></div>
            <div><dt>Academic number</dt><dd><?php echo $academic_id ?: '—'; ?></dd></div>
            <div><dt>GPA</dt><dd><?php echo $gpa ?: '—'; ?></dd></div>
            <div><dt>Specialization</dt><dd><?php echo $specialization ?: '—'; ?></dd></div>
            <div><dt>Address</dt><dd><?php echo $address ?: 'Not provided'; ?></dd></div>
            <div><dt>CV</dt><dd>
                <?php if ($student['cv_file_path']): ?>
                    <a class="tl-link" href="<?php echo $cv_file_path; ?>" target="_blank"><i class="fa fa-download" aria-hidden="true"></i> Download CV</a>
                <?php else: ?>
                    <span class="tl-text-muted">No CV uploaded</span>
                <?php endif; ?>
            </dd></div>
        </dl>
    </div>
</div>

<!-- Edit mode -->
<div id="editMode" class="tl-panel" style="display:none;" data-tl-reveal>
    <div class="tl-panel__head"><h2>Edit profile</h2></div>
    <div class="tl-panel__body">
        <form method="post" enctype="multipart/form-data">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
                <div class="tl-field"><label class="tl-label" for="pf-name">Full name <span class="tl-req">*</span></label>
                    <input class="tl-input" id="pf-name" type="text" name="full_name" value="<?php echo $full_name; ?>" required></div>
                <div class="tl-field"><label class="tl-label" for="pf-phone">Phone</label>
                    <input class="tl-input" id="pf-phone" type="text" name="phone" value="<?php echo $phone; ?>"></div>
                <div class="tl-field" style="grid-column:1/-1;"><label class="tl-label" for="pf-email">Email <span class="tl-req">*</span></label>
                    <input class="tl-input" id="pf-email" type="email" name="email" value="<?php echo $email; ?>" required></div>
                <div class="tl-field"><label class="tl-label" for="pf-acid">Academic number</label>
                    <input class="tl-input" id="pf-acid" type="text" name="academic_id" value="<?php echo $academic_id; ?>"></div>
                <div class="tl-field"><label class="tl-label" for="pf-gpa">GPA</label>
                    <input class="tl-input" id="pf-gpa" type="number" step="0.01" min="0" max="5" name="gpa" value="<?php echo $gpa; ?>"></div>
                <div class="tl-field"><label class="tl-label" for="pf-spec">Specialization</label>
                    <input class="tl-input" id="pf-spec" type="text" name="specialization" value="<?php echo $specialization; ?>"></div>
                <div class="tl-field"><label class="tl-label" for="pf-addr">Address</label>
                    <input class="tl-input" id="pf-addr" type="text" name="address" value="<?php echo $address; ?>"></div>
                <div class="tl-field" style="grid-column:1/-1;">
                    <label class="tl-label" for="pf-cv">Upload new CV <span class="tl-opt">(PDF or Word)</span></label>
                    <input class="tl-input" id="pf-cv" type="file" name="cv" accept=".pdf,.doc,.docx">
                    <?php if ($student['cv_file_path']): ?><span class="tl-help">Current: <a href="<?php echo $cv_file_path; ?>" target="_blank">view file</a></span><?php endif; ?>
                </div>
            </div>
            <div class="tl-flex tl-gap-sm" style="justify-content:flex-end;margin-top:1rem;">
                <button type="button" id="cancelBtn" class="tl-btn tl-btn--ghost tl-btn--sm">Cancel</button>
                <button type="submit" name="update_profile" class="tl-btn tl-btn--primary tl-btn--sm">Save changes</button>
            </div>
        </form>
    </div>
</div>

<?php
$tl_foot_extra = <<<'HTML'
<script>
(function () {
    var editBtn = document.getElementById('editBtn');
    var cancelBtn = document.getElementById('cancelBtn');
    var viewMode = document.getElementById('viewMode');
    var editMode = document.getElementById('editMode');
    if (editBtn) editBtn.addEventListener('click', function () {
        viewMode.style.display = 'none'; editMode.style.display = ''; editBtn.style.display = 'none';
        editMode.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
    if (cancelBtn) cancelBtn.addEventListener('click', function () {
        editMode.style.display = 'none'; viewMode.style.display = ''; editBtn.style.display = '';
    });
})();
</script>
HTML;
include 'includes/footer.php';
