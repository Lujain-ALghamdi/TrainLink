<?php
include 'includes/header.php';

// Fetch assigned students
$stmt = $pdo->prepare("
    SELECT u.full_name, s.user_id as student_id, s.academic_id, t.company_name, o.end_date,
           (SELECT COUNT(*) FROM reports r WHERE r.student_id = s.user_id AND r.type != 'final') as reports_submitted
    FROM students s
    JOIN users u ON s.user_id = u.id
    LEFT JOIN applications app ON app.student_id = s.user_id AND app.status = 'accepted'
    LEFT JOIN opportunities o ON app.opportunity_id = o.id
    LEFT JOIN training_supervisors t ON o.training_supervisor_id = t.user_id
    WHERE s.academic_supervisor_id = ?
    ORDER BY u.full_name ASC
");
$stmt->execute([$supervisor_id]);
$students = $stmt->fetchAll();
?>

    <!-- Header Start -->
    <div class="jumbotron jumbotron-fluid page-header position-relative overlay-bottom" style="margin-bottom: 90px;">
        <div class="container text-center py-5">
            <h1 class="text-white display-1">Monitor Students</h1>
            <div class="d-inline-flex text-white mb-5">
                <p class="m-0 text-uppercase"><a class="text-white" href="../index.php">Home</a></p>
                <i class="fa fa-angle-double-right pt-1 px-3"></i>
                <p class="m-0 text-uppercase">Monitor Students</p>
            </div>
        </div>
    </div>
    <!-- Header End -->

    <!-- Students List Content Start -->
    <div class="container-fluid py-5">
        <div class="container py-5">
            <div class="text-center mb-5">
                <h5 class="text-primary text-uppercase mb-3" style="letter-spacing: 5px;">Assigned Students</h5>
            </div>
            <?php if (count($students) === 0): ?>
                <div class="empty-state">
                    <div class="empty-icon"><i class="fa fa-user-graduate"></i></div>
                    <h5>No students assigned yet</h5>
                    <p>Students assigned to your academic supervision will appear here.</p>
                </div>
            <?php else: ?>
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table user-table no-wrap">
                            <thead>
                                <tr>
                                    <th class="border-top-0">#</th>
                                    <th class="border-top-0">Student Name</th>
                                    <th class="border-top-0">ID</th>
                                    <th class="border-top-0">Company</th>
                                    <th class="border-top-0">Reports Submitted</th>
                                    <th class="border-top-0">Status</th>
                                    <th class="border-top-0">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $i = 1; foreach ($students as $student): ?>
                                <?php
                                    $is_completed = false;
                                    if ($student['end_date']) {
                                        $is_completed = (strtotime($student['end_date']) < time());
                                    }
                                    $company = $student['company_name'] ? htmlspecialchars($student['company_name']) : 'Unassigned';
                                ?>
                                <tr>
                                    <td><?php echo $i++; ?></td>
                                    <td><?php echo htmlspecialchars($student['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($student['academic_id']); ?></td>
                                    <td><?php echo $company; ?></td>
                                    <td><?php echo (int)$student['reports_submitted']; ?> total</td>
                                    <td>
                                        <?php if ($company === 'Unassigned'): ?>
                                            <span class="badge badge-secondary">Pending Match</span>
                                        <?php elseif ($is_completed): ?>
                                            <span class="badge badge-info">Completed</span>
                                        <?php else: ?>
                                            <span class="badge badge-success">Active</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="student_details.php?id=<?php echo $student['student_id']; ?>" class="btn btn-primary btn-sm"><i class="fa fa-eye"></i> View Details</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <!-- Students List Content End -->

<?php include 'includes/footer.php'; ?>
