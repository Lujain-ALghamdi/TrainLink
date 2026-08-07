<?php
$page_title = "Students - University Admin";
include 'includes/header.php';

// Fetch students with their university and user details
try {
    $university_id = $_SESSION['university_id'];
    $stmt = $pdo->prepare("SELECT s.*, u.full_name, u.email, uni.name as university_name 
                            FROM students s 
                            JOIN users u ON s.user_id = u.id 
                            LEFT JOIN universities uni ON s.university_id = uni.id
                            WHERE s.university_id = ?
                            ORDER BY u.full_name ASC");
    $stmt->execute([$university_id]);
    $students = $stmt->fetchAll();
} catch (Exception $e) {
    $students = [];
    $error = "Error fetching students: " . $e->getMessage();
}
?>

    <!-- Header Start -->
    <div class="jumbotron jumbotron-fluid page-header position-relative overlay-bottom" style="margin-bottom: 90px;">
        <div class="container text-center py-5">
            <h1 class="text-white display-1">Students</h1>
            <div class="d-inline-flex text-white mb-5">
                <p class="m-0 text-uppercase"><a class="text-white" >Home</a></p>
                <i class="fa fa-angle-double-right pt-1 px-3"></i>
                <p class="m-0 text-uppercase">Students</p>
            </div>
        </div>
    </div>
    <!-- Header End -->

    <!-- Category Start -->
    <div class="container-fluid py-5">
        <div class="container pt-5 pb-3">
            <div class="row">
                <div class="col-lg-3">
                    <div class="text-center mb-5">
                        <h5 class="text-primary text-uppercase mb-3" style="letter-spacing: 5px;">Students</h5>
                    </div>
                </div>
                <div class="col-lg-7">
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-lg-2">
                    <a style="background-color: #53B687;border: 1px solid #53B687;color: #FFF" class="btn btn-primary"
                        href="add_student.php"><i class="fa fa-plus"></i> Add Student</a>
                </div>
            </div>
            <div class="">
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table user-table no-wrap">
                                <thead>
                                    <tr>
                                        <th class="border-top-0">#</th>
                                        <th class="border-top-0">Name</th>
                                        <th class="border-top-0">Academic Number</th>
                                        <th class="border-top-0">Email</th>
                                        <th class="border-top-0">University</th>
                                        <th class="border-top-0">Specialization</th>
                                        <th class="border-top-0">GPA</th>
                                        <th class="border-top-0">CV</th>
                                        <th class="border-top-0">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($students)): ?>
                                        <tr>
                                            <td colspan="8" class="text-center">No students found.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($students as $index => $stu): ?>
                                            <tr>
                                                <td><?php echo $index + 1; ?></td>
                                                <td><?php echo htmlspecialchars($stu['full_name']); ?></td>
                                                <td><?php echo htmlspecialchars($stu['academic_id']); ?></td>
                                                <td><?php echo htmlspecialchars($stu['email']); ?></td>
                                                <td><?php echo htmlspecialchars($stu['university_name'] ?: 'N/A'); ?></td>
                                                <td><?php echo htmlspecialchars($stu['specialization']); ?></td>
                                                <td><?php echo htmlspecialchars($stu['gpa']); ?> GPA</td>
                                                <td>
                                                    <?php if ($stu['cv_file_path']): ?>
                                                        <a href="../uploads/cv/<?php echo htmlspecialchars($stu['cv_file_path']); ?>" target="_blank">
                                                            <i class="fa fa-download"></i> View
                                                        </a>
                                                    <?php else: ?>
                                                        <span class="text-muted">No CV</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <a href="edit_student.php?id=<?php echo $stu['user_id']; ?>" class="btn btn-sm btn-outline-primary mr-2" style="width: 80px;">
                                                        <i class="fa fa-edit"></i> Edit
                                                    </a>
                                                    <a href="delete_student.php?id=<?php echo $stu['user_id']; ?>" 
                                                       class="btn btn-sm btn-outline-danger" style="width: 80px;"
                                                       onclick="return confirm('Are you sure you want to delete this student? This action cannot be undone and will fail if the student has active training records.')">
                                                        <i class="fa fa-trash"></i> Delete
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
<?php if (isset($_GET['msg'])): ?>
    <script>alert("<?php echo htmlspecialchars($_GET['msg']); ?>");</script>
<?php endif; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Category End -->

<?php include 'includes/footer.php'; ?>
