<?php
$page_title = "Add Student - University Admin";
include 'includes/header.php';

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add'])) {
    $name = $_POST['name'];
    $acad_number = $_POST['acad_number'];
    $email = $_POST['email'];
    $plain_password = $_POST['password'];
    $spec = $_POST['spec'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];
    $average = $_POST['average'];
    
    try {
        // Validation
        if (!preg_match('/@outlook\.com$/i', $email)) {
            throw new Exception("Email must end with @outlook.com");
        }

        if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\W).{8,}$/', $plain_password)) {
            throw new Exception("Password must be at least 8 characters long and contain at least one uppercase letter, one lowercase letter, and one special character (e.g., @$!%*?&).");
        }

        if (!preg_match('/^05\d{8}$/', $phone)) {
            throw new Exception("Phone number must be 10 digits and start with 05.");
        }

        if ($average > 5.0) {
            throw new Exception("Average/GPA cannot be more than 5.0.");
        }

        if (!preg_match('/^\d{10}$/', $acad_number)) {
            throw new Exception("Academic number must be exactly 10 digits.");
        }

        $password = password_hash($plain_password, PASSWORD_DEFAULT);
        
        $pdo->beginTransaction();
        
        // 1. Check if email exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            throw new Exception("Email already exists.");
        }
        
        // 2. Insert into users
        $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password_hash, role, phone, status) VALUES (?, ?, ?, 'student', ?, 1)");
        $stmt->execute([$name, $email, $password, $phone]);
        $userId = $pdo->lastInsertId();
        
        // 3. Handle CV Upload
        $cvPath = '';
        if (isset($_FILES['cv']) && $_FILES['cv']['error'] == 0) {
            $allowed = ['pdf'];
            $filename = $_FILES['cv']['name'];
            $ext = pathinfo($filename, PATHINFO_EXTENSION);
            if (!in_array(strtolower($ext), $allowed)) {
                throw new Exception("Only PDF files are allowed for CV.");
            }
            
            $newName = "CV_" . $userId . "_" . time() . "." . $ext;
            $targetDir = "../uploads/cv/";
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0777, true);
            }
            
            if (move_uploaded_file($_FILES['cv']['tmp_name'], $targetDir . $newName)) {
                $cvPath = $newName;
            } else {
                throw new Exception("Failed to upload CV.");
            }
        }
        
        // 4. Insert into students
        $university_id = $_SESSION['university_id'];
        $stmt = $pdo->prepare("INSERT INTO students (user_id, academic_id, university_id, specialization, gpa, address, cv_file_path) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$userId, $acad_number, $university_id, $spec, $average, $address, $cvPath]);
        
        $pdo->commit();
        $message = "Student added successfully!";
        $messageType = "success";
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
            <h1 class="text-white display-1">Students</h1>
            <div class="d-inline-flex text-white mb-5">
                <p class="m-0 text-uppercase"><a class="text-white">Home</a></p>
                <i class="fa fa-angle-double-right pt-1 px-3"></i>
                <p class="m-0 text-uppercase">Add Student</p>
            </div>
        </div>
    </div>

    <div class="container-fluid px-0 py-5">
        <div class="row justify-content-center bg-image mx-0 mb-5">
            <div class="col-lg-6 py-5">
                <div class="bg-white p-5 my-5">
                    <h1 class="text-center mb-4">Add Student</h1>
                    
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
                                        placeholder="Full Name" required style="padding: 25px 20px;">
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <label>Academic Number</label>
                                    <input type="text" name="acad_number" class="form-control bg-light border-0"
                                         placeholder="Academic Number (10 digits)" required style="padding: 25px 20px;">
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <label>Email</label>
                                    <input type="email" name="email" class="form-control bg-light border-0" required
                                         placeholder="Email Address (@outlook.com)" style="padding: 25px 20px;">
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <label>Password</label>
                                    <input type="password" name="password" class="form-control bg-light border-0"
                                         required placeholder="Password (8+ chars, Upper, Lower, Special)" style="padding: 25px 20px;">
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <label>Specialization</label>
                                    <input type="text" name="spec" class="form-control bg-light border-0" required
                                        placeholder="Major / Specialization" style="padding: 25px 20px;">
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <label>Phone Number</label>
                                    <input type="text" name="phone" class="form-control bg-light border-0" required
                                         placeholder="Phone Number (10 digits, starts with 05)" style="padding: 25px 20px;">
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <label>Address</label>
                                    <input type="text" name="address" class="form-control bg-light border-0" required
                                        placeholder="Home Address" style="padding: 25px 20px;">
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <label>GPA / Average</label>
                                    <input type="number" step="0.01" name="average" class="form-control bg-light border-0" required
                                         placeholder="GPA (Max 5.0)" style="padding: 25px 20px;">
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <label>Resume (PDF)</label>
                                    <input type="file" name="cv" accept=".pdf" class="form-control-file border p-2 bg-light" required>
                                </div>
                            </div>
                        </div>
                        <div class="form-row mt-3">
                            <div class="col-sm-12">
                                <button class="btn btn-primary btn-block" name="add" type="submit"
                                    style="height: 60px">Add Student</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

<?php include 'includes/footer.php'; ?>
