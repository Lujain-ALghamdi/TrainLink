<?php
$page_title = "Students - University Admin";
$tl_active  = 'students';
include 'includes/header.php';

// Fetch students with their university and user details
try {
    $university_id = $_SESSION['university_id'];
    $stmt = $pdo->prepare("SELECT s.*, u.full_name, u.email, uni.name as university_name,
                                  (SELECT COUNT(*) FROM applications a WHERE a.student_id = s.user_id AND a.status = 'accepted') AS in_training
                            FROM students s
                            JOIN users u ON s.user_id = u.id
                            LEFT JOIN universities uni ON s.university_id = uni.id
                            WHERE s.university_id = ?
                            ORDER BY u.full_name ASC");
    $stmt->execute([$university_id]);
    $students = $stmt->fetchAll();
} catch (Exception $e) {
    $students = [];
    $error = "The student list could not be loaded. Please try again shortly.";
}

$inTraining = 0; $synced = 0;
foreach ($students as $s) {
    if ($s['in_training'] > 0) $inTraining++;
    if (!empty($s['is_synced'])) $synced++;
}
?>

<div class="tl-dash-head" data-tl-reveal>
    <div>
        <div class="tl-dash-head__crumb">University Training Unit</div>
        <h1>Students</h1>
        <p>Every student enrolled with your university on the platform.</p>
    </div>
    <div class="tl-dash-head__actions">
        <a href="add_student.php" class="tl-btn tl-btn--primary tl-btn--sm"><i class="fa fa-plus" aria-hidden="true"></i> Add student</a>
    </div>
</div>

<?php if (!empty($_GET['msg'])): ?>
    <div class="alert alert-info" role="alert" data-tl-toast data-type="info"><?php echo htmlspecialchars($_GET['msg']); ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<div class="tl-metric-row">
    <div class="tl-metric" data-tl-reveal><div class="tl-metric__value"><?php echo count($students); ?></div><div class="tl-metric__label">Enrolled students</div></div>
    <div class="tl-metric" data-tl-reveal data-tl-delay="1"><div class="tl-metric__value"><?php echo $inTraining; ?></div><div class="tl-metric__label">In active training</div></div>
    <div class="tl-metric" data-tl-reveal data-tl-delay="2"><div class="tl-metric__value"><?php echo $synced; ?></div><div class="tl-metric__label">Synced to SIS</div></div>
</div>

<div class="tl-panel" data-tl-reveal>
    <div class="tl-panel__head">
        <h2>Student directory</h2>
        <input type="text" id="tlStudentFilter" class="tl-input" placeholder="Filter by name, ID or email…" style="max-width:280px;padding:.55rem .8rem;">
    </div>
    <div class="tl-panel__body tl-panel__body--flush">
        <?php if ($students): ?>
            <div class="tl-table-wrap" style="border:0;box-shadow:none;">
                <table class="tl-table tl-table--cards" id="tlStudentTable">
                    <thead><tr><th>Name</th><th>Academic ID</th><th>Email</th><th>Specialization</th><th>GPA</th><th>Training</th><th>CV</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($students as $stu): ?>
                            <tr>
                                <td data-label="Name"><strong><?php echo tl_esc($stu['full_name']); ?></strong></td>
                                <td data-label="Academic ID"><?php echo tl_esc($stu['academic_id']); ?></td>
                                <td data-label="Email"><?php echo tl_esc($stu['email']); ?></td>
                                <td data-label="Specialization"><?php echo tl_esc($stu['specialization'] ?: '—'); ?></td>
                                <td data-label="GPA"><?php echo tl_esc($stu['gpa'] ?: '—'); ?></td>
                                <td data-label="Training"><?php echo $stu['in_training'] > 0 ? tl_badge('active', 'In training') : tl_badge('pending', 'Not started'); ?></td>
                                <td data-label="CV">
                                    <?php if ($stu['cv_file_path']): ?>
                                        <a class="tl-link" href="../uploads/cv/<?php echo tl_esc($stu['cv_file_path']); ?>" target="_blank"><i class="fa fa-file-pdf" aria-hidden="true"></i> View</a>
                                    <?php else: ?><span class="tl-text-muted">—</span><?php endif; ?>
                                </td>
                                <td data-label="">
                                    <div class="tl-table__actions">
                                        <a href="edit_student.php?id=<?php echo (int) $stu['user_id']; ?>" class="tl-btn tl-btn--outline tl-btn--sm"><i class="fa fa-pen" aria-hidden="true"></i></a>
                                        <a href="delete_student.php?id=<?php echo (int) $stu['user_id']; ?>" class="tl-btn tl-btn--danger tl-btn--sm"
                                           data-tl-href-confirm="Delete this student? This cannot be undone and will fail if the student has active training records."><i class="fa fa-trash" aria-hidden="true"></i></a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="tl-empty" style="border:0;">
                <svg class="tl-empty__art" viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"><circle cx="60" cy="44" r="18"/><path d="M28 96c4-18 18-28 32-28s28 10 32 28"/></svg>
                <h3>No students enrolled yet</h3>
                <p>Add students to start placing them into cooperative training.</p>
                <a href="add_student.php" class="tl-btn tl-btn--primary">Add your first student</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
$tl_foot_extra = <<<'HTML'
<script>
(function () {
    var f = document.getElementById('tlStudentFilter');
    var t = document.getElementById('tlStudentTable');
    if (f && t) {
        f.addEventListener('input', function () {
            var q = this.value.toLowerCase();
            t.querySelectorAll('tbody tr').forEach(function (row) {
                row.style.display = row.textContent.toLowerCase().indexOf(q) > -1 ? '' : 'none';
            });
        });
    }
    document.querySelectorAll('[data-tl-href-confirm]').forEach(function (a) {
        a.addEventListener('click', function (e) {
            if (!window.confirm(a.getAttribute('data-tl-href-confirm'))) e.preventDefault();
        });
    });
})();
</script>
HTML;
include 'includes/footer.php';
