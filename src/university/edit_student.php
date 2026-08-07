<?php
$page_title = "Edit Student - University Admin";
include 'includes/header.php';

$message = '';
$messageType = '';

if (!isset($_GET['id'])) {
    header("Location: students.php");
    exit();
}

$student_user_id = $_GET['id'];

// Fetch current data
try {
    $university_id = $_SESSION['university_id'];
    $stmt = $pdo->prepare("SELECT u.full_name, u.email, u.phone, s.* 
                            FROM users u 
                            JOIN students s ON u.id = s.user_id 
                            WHERE u.id = ? AND s.university_id = ?");
    $stmt->execute([$student_user_id, $university_id]);
    $student = $stmt->fetch();
    
    if (!$student) {
        header("Location: students.php?msg=" . urlencode("Student not found or access denied."));
        exit();
    }
} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update'])) {
    $name = $_POST['name'];
    $acad_number = $_POST['acad_number'];
    $email = $_POST['email'];
    $spec = $_POST['spec'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];
    $average = $_POST['average'];
    
    try {
        $pdo->beginTransaction();
        
        // 1. Check if email exists for other users
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $student_user_id]);
        if ($stmt->fetch()) {
            throw new Exception("Email already exists for another user.");
        }
        
        // 2. Update users table
        $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, phone = ? WHERE id = ?");
        $stmt->execute([$name, $email, $phone, $student_user_id]);
        
        // 3. Handle optional CV Upload
        $cvUpdateSql = "";
        $params = [$acad_number, $spec, $average, $address];
        
        if (isset($_FILES['cv']) && $_FILES['cv']['error'] == 0) {
            $allowed = ['pdf'];
            $filename = $_FILES['cv']['name'];
            $ext = pathinfo($filename, PATHINFO_EXTENSION);
            if (!in_array(strtolower($ext), $allowed)) {
                throw new Exception("Only PDF files are allowed for CV.");
            }
            
            $newName = "CV_" . $student_user_id . "_" . time() . "." . $ext;
            $targetDir = "../uploads/cv/";
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0777, true);
            }
            
            if (move_uploaded_file($_FILES['cv']['tmp_name'], $targetDir . $newName)) {
                $cvUpdateSql = ", cv_file_path = ?";
                $params[] = $newName;
            } else {
                throw new Exception("Failed to upload CV.");
            }
        }
        
        $params[] = $student_user_id;
        
        // 4. Update students table
        $stmt = $pdo->prepare("UPDATE students SET academic_id = ?, specialization = ?, gpa = ?, address = ? $cvUpdateSql WHERE user_id = ?");
        $stmt->execute($params);
        
        $pdo->commit();
        $message = "Student updated successfully!";
        $messageType = "success";
        
        // Refresh local data
        $stmt = $pdo->prepare("SELECT u.full_name, u.email, u.phone, s.* FROM users u JOIN students s ON u.id = s.user_id WHERE u.id = ?");
        $stmt->execute([$student_user_id]);
        $student = $stmt->fetch();
        
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $message = "Error: " . $e->getMessage();
        $messageType = "danger";
    }
}
?>

    <div class="jumbotron jumbotron-fluid page-header position-relative overlay-bottom" style="margin-bottom: 90px;">
        <div class="container text-center py-5">
            <h1 class="text-white display-1">Edit Student</h1>
            <div class="d-inline-flex text-white mb-5">
                <p class="m-0 text-uppercase"><a class="text-white" href="students.php">Students</a></p>
                <i class="fa fa-angle-double-right pt-1 px-3"></i>
                <p class="m-0 text-uppercase">Edit</p>
            </div>
        </div>
    </div>

    <div class="container-fluid px-0 py-5">
        <div class="row justify-content-center bg-image mx-0 mb-5">
            <div class="col-lg-6 py-5">
                <div class="bg-white p-5 my-5">
                    <h1 class="text-center mb-4">Edit Student Details</h1>
                    
                    <?php if ($message): ?>
                        <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
                            <?php echo $message; ?>
                            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                        </div>
                    <?php endif; ?>

                    <form method="post" enctype="multipart/form-data">
                        <div class="form-row">
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <label>Name</label>
                                    <input type="text" name="name" class="form-control bg-light border-0"
                                        value="<?php echo htmlspecialchars($student['full_name']); ?>" required style="padding: 25px 20px;">
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <label>Academic Number</label>
                                    <input type="text" name="acad_number" class="form-control bg-light border-0"
                                        value="<?php echo htmlspecialchars($student['academic_id']); ?>" required style="padding: 25px 20px;">
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <label>Email</label>
                                    <input type="email" name="email" class="form-control bg-light border-0" required
                                        value="<?php echo htmlspecialchars($student['email']); ?>" style="padding: 25px 20px;">
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <label>Specialization</label>
                                    <input type="text" name="spec" class="form-control bg-light border-0" required
                                        value="<?php echo htmlspecialchars($student['specialization']); ?>" style="padding: 25px 20px;">
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <label>Phone Number</label>
                                    <input type="text" name="phone" class="form-control bg-light border-0" required
                                        value="<?php echo htmlspecialchars($student['phone']); ?>" style="padding: 25px 20px;">
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <label>Address</label>
                                    <input type="text" name="address" class="form-control bg-light border-0" required
                                        value="<?php echo htmlspecialchars($student['address']); ?>" style="padding: 25px 20px;">
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <label>GPA / Average</label>
                                    <input type="number" step="0.01" name="average" class="form-control bg-light border-0" required
                                        value="<?php echo htmlspecialchars($student['gpa']); ?>" style="padding: 25px 20px;">
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <label>Resume (PDF) - Leave empty to keep current</label>
                                    <input type="file" name="cv" accept=".pdf" class="form-control-file border p-2 bg-light">
                                    <?php if ($student['cv_file_path']): ?>
                                        <small class="text-success mt-1 d-block">Current CV: <a href="../uploads/cv/<?php echo $student['cv_file_path']; ?>" target="_blank">View File</a></small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div class="form-row mt-3">
                            <div class="col-sm-12">
                                <button class="btn btn-primary btn-block" name="update" type="submit"
                                    style="height: 60px">Update Student</button>
                                <a href="students.php" class="btn btn-secondary btn-block mt-2">Back to List</a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

<?php include 'includes/footer.php'; ?>
