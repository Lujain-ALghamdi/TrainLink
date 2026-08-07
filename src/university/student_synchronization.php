<?php
$page_title = "Student Synchronization - University Admin";
include 'includes/header.php';

$message = '';
$messageType = '';

// Handle Actions (Now Persistence-based)
if (isset($_POST['action'])) {
    try {
        $university_id = $_SESSION['university_id'];
        if ($_POST['action'] == 'sync_all') {
            // Sync all students who have an evaluated final report AND belong to this university
            $stmt = $pdo->prepare("UPDATE students SET is_synced = 1 
                                    WHERE university_id = ? AND user_id IN (SELECT student_id FROM reports WHERE type = 'final' AND status = 'evaluated')");
            $stmt->execute([$university_id]);
            $message = "Graduation data synchronization for all eligible students initiated successfully.";
            $messageType = "success";
        } elseif ($_POST['action'] == 'sync_individual' && isset($_POST['user_id'])) {
            // Sync specific student AND check university ownership
            $stmt = $pdo->prepare("UPDATE students SET is_synced = 1 WHERE user_id = ? AND university_id = ?");
            $stmt->execute([$_POST['user_id'], $university_id]);
            $message = "Student data synced successfully.";
            $messageType = "success";
        } elseif ($_POST['action'] == 'desync') {
            // Revert sync for all students of this university
            $stmt = $pdo->prepare("UPDATE students SET is_synced = 0 WHERE university_id = ?");
            $stmt->execute([$university_id]);
            $message = "Synchronization data has been reverted for all students.";
            $messageType = "info";
        }
    } catch (Exception $e) {
        $message = "Operation failed: " . $e->getMessage();
        $messageType = "danger";
    }
}

// Fetch students and their training status
try {
    $university_id = $_SESSION['university_id'];
    $stmt = $pdo->prepare("SELECT u.full_name, u.email, s.user_id, s.academic_id, s.specialization, s.is_synced, s.gpa, uni.name as university_name,
                                (SELECT COUNT(*) FROM reports r WHERE r.student_id = u.id AND r.type = 'final' AND r.status = 'evaluated') as final_count,
                                (SELECT COUNT(*) FROM reports r WHERE r.student_id = u.id) as total_reports
                            FROM students s
                            JOIN users u ON s.user_id = u.id
                            LEFT JOIN universities uni ON s.university_id = uni.id
                            WHERE s.university_id = ?
                            ORDER BY u.full_name ASC");
    $stmt->execute([$university_id]);
    $students = $stmt->fetchAll();
} catch (Exception $e) {
    $students = [];
    $error = "Error: " . $e->getMessage();
}
?>

    <!-- Header Start -->
    <div class="jumbotron jumbotron-fluid page-header position-relative overlay-bottom" style="margin-bottom: 90px;">
        <div class="container text-center py-5">
            <h1 class="text-white display-1">Synchronization</h1>
            <div class="d-inline-flex text-white mb-5">
                <p class="m-0 text-uppercase"><a class="text-white">Home</a></p>
                <i class="fa fa-angle-double-right pt-1 px-3"></i>
                <p class="m-0 text-uppercase">Synchronization</p>
            </div>
        </div>
    </div>
    <!-- Header End -->

    <!-- Content Start -->
    <div class="container-fluid py-5">
        <div class="container pt-5 pb-3">
            <div class="text-center mb-5">
                <h5 class="text-primary text-uppercase mb-3" style="letter-spacing: 5px;">SIS Integration</h5>
                <h1>Graduate Synchronization</h1>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
                    <?php echo $message; ?>
                    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                </div>
            <?php endif; ?>

            <div class="row mb-4">
                <div class="col-lg-6">
                    <div class="card shadow-sm border-0 h-100">
                        <div class="card-body text-center p-4">
                            <i class="fa fa-sync fa-3x text-primary mb-3"></i>
                            <h4>Synchronize Graduates</h4>
                            <p class="text-muted">Send marks and completion status to the University SIS for all students who finished their training.</p>
                            <form method="POST">
                                <button type="submit" name="action" value="sync_all" class="btn btn-primary px-4 py-2">Synchronize All Eligible</button>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="card shadow-sm border-0 h-100">
                        <div class="card-body text-center p-4">
                            <i class="fa fa-unlink fa-3x text-danger mb-3"></i>
                            <h4>De-Synchronize</h4>
                            <p class="text-muted">Remove synchronization status if data needs to be recalculated or corrected.</p>
                            <form method="POST">
                                <button type="submit" name="action" value="desync" class="btn btn-outline-danger px-4 py-2">De-Synchronize All</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm mt-5">
                <div class="card-header bg-white border-0 pt-4">
                    <h5 class="font-weight-bold">System Status Overview</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover no-wrap">
                            <thead class="bg-light text-dark">
                                <tr>
                                    <th class="border-top-0">Student Name</th>
                                    <th class="border-top-0">Academic ID</th>
                                    <th class="border-top-0">University / GPA</th>
                                    <th class="border-top-0 text-center">Reports</th>
                                    <th class="border-top-0 text-center">Training Status</th>
                                    <th class="border-top-0 text-center">Sync Status</th>
                                    <th class="border-top-0 text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($students)): ?>
                                    <tr><td colspan="7" class="text-center">No students found.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($students as $stu): ?>
                                        <?php 
                                            $is_completed = $stu['final_count'] > 0;
                                            $sync_status = $stu['is_synced'] ? 'Synced' : ($is_completed ? 'Ready' : 'Pending');
                                            $sync_badge = $stu['is_synced'] ? 'success' : ($is_completed ? 'primary' : 'secondary');
                                        ?>
                                        <tr>
                                            <td class="align-middle">
                                                <h6 class="mb-0 font-weight-bold"><?php echo htmlspecialchars($stu['full_name']); ?></h6>
                                                <small class="text-muted"><?php echo htmlspecialchars($stu['specialization']); ?></small>
                                            </td>
                                            <td class="align-middle"><?php echo htmlspecialchars($stu['academic_id']); ?></td>
                                            <td class="align-middle">
                                                <div class="font-weight-bold"><?php echo htmlspecialchars($stu['university_name'] ?: 'N/A'); ?></div>
                                                <small class="text-primary"><?php echo htmlspecialchars($stu['gpa']); ?> GPA</small>
                                            </td>
                                            <td class="align-middle text-center"><?php echo $stu['total_reports']; ?></td>
                                            <td class="align-middle text-center">
                                                <?php if ($is_completed): ?>
                                                    <span class="badge badge-success px-3 py-2">Completed</span>
                                                <?php else: ?>
                                                    <span class="badge badge-warning px-3 py-2">In Progress</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="align-middle text-center">
                                                <span class="badge badge-<?php echo $sync_badge; ?> px-3 py-2"><?php echo $sync_status; ?></span>
                                            </td>
                                            <td class="align-middle text-center">
                                                <?php if (!$stu['is_synced'] && $is_completed): ?>
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="user_id" value="<?php echo $stu['user_id']; ?>">
                                                        <button type="submit" name="action" value="sync_individual" class="btn btn-sm btn-outline-primary">Sync Now</button>
                                                    </form>
                                                <?php elseif ($stu['is_synced']): ?>
                                                    <button class="btn btn-sm btn-success" disabled><i class="fa fa-check"></i> Done</button>
                                                <?php else: ?>
                                                    <span class="text-muted small">Not Ready</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Content End -->

<?php include 'includes/footer.php'; ?>
