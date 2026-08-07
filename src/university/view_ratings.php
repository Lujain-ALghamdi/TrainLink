<?php
$page_title = "View Ratings - University Admin";
include 'includes/header.php';

$message = '';
$messageType = '';

// Handle Rating Deletion
if (isset($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];
    try {
        $stmt = $pdo->prepare("DELETE FROM company_ratings WHERE id = ?");
        $stmt->execute([$delete_id]);
        $message = "Rating deleted successfully.";
        $messageType = "success";
    } catch (Exception $e) {
        $message = "Error deleting rating: " . $e->getMessage();
        $messageType = "danger";
    }
}

// Fetch all ratings (Filtered by University)
try {
    $university_id = $_SESSION['university_id'];
    $stmt = $pdo->prepare("SELECT cr.*, u.full_name as student_name, ts.company_name 
                            FROM company_ratings cr
                            JOIN users u ON cr.student_id = u.id
                            JOIN students s ON u.id = s.user_id
                            JOIN training_supervisors ts ON cr.training_supervisor_id = ts.user_id
                            WHERE s.university_id = ?
                            ORDER BY cr.created_at DESC");
    $stmt->execute([$university_id]);
    $ratings = $stmt->fetchAll();
} catch (Exception $e) {
    $ratings = [];
    $error = "Error fetching ratings: " . $e->getMessage();
}
?>

    <style>
        .rating-stars { color: #FFD700; }
    </style>

    <!-- Header Start -->
    <div class="jumbotron jumbotron-fluid page-header position-relative overlay-bottom" style="margin-bottom: 90px;">
        <div class="container text-center py-5">
            <h1 class="text-white display-1">Student Feedback</h1>
            <div class="d-inline-flex text-white mb-5">
                <p class="m-0 text-uppercase"><a class="text-white" >Home</a></p>
                <i class="fa fa-angle-double-right pt-1 px-3"></i>
                <p class="m-0 text-uppercase">View Ratings</p>
            </div>
        </div>
    </div>
    <!-- Header End -->

    <!-- Content Start -->
    <div class="container-fluid py-5">
        <div class="container pt-5 pb-3">
            <div class="text-center mb-5">
                <h5 class="text-primary text-uppercase mb-3" style="letter-spacing: 5px;">Training Evaluations</h5>
                <h1>What Students Say</h1>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
                    <?php echo $message; ?>
                    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                </div>
            <?php endif; ?>

            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover no-wrap">
                            <thead class="bg-light text-dark">
                                <tr>
                                    <th class="border-top-0">#</th>
                                    <th class="border-top-0">Student Name</th>
                                    <th class="border-top-0">Company Name</th>
                                    <th class="border-top-0">Rating</th>
                                    <th class="border-top-0">Comment</th>
                                    <th class="border-top-0 text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($ratings)): ?>
                                    <tr><td colspan="6" class="text-center">No student ratings found.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($ratings as $index => $r): ?>
                                        <tr>
                                            <td class="align-middle"><?php echo $index + 1; ?></td>
                                            <td class="align-middle"><?php echo htmlspecialchars($r['student_name']); ?></td>
                                            <td class="align-middle"><?php echo htmlspecialchars($r['company_name']); ?></td>
                                            <td class="align-middle">
                                                <div class="rating-stars">
                                                    <?php for($i=1; $i<=5; $i++): ?>
                                                        <i class="fa<?php echo $i <= $r['overall_rating'] ? '' : 'r'; ?> fa-star"></i>
                                                    <?php endfor; ?>
                                                </div>
                                                <small class="text-muted"><?php echo $r['overall_rating']; ?>/5</small>
                                            </td>
                                            <td class="align-middle">
                                                <div style="max-width: 300px; white-space: normal;">
                                                    <?php echo htmlspecialchars($r['comment'] ?: 'No comment provided.'); ?>
                                                </div>
                                            </td>
                                            <td class="align-middle text-center">
                                                <a href="?delete_id=<?php echo $r['id']; ?>" 
                                                   class="btn btn-sm btn-outline-danger"
                                                   onclick="return confirm('Delete this rating?')">
                                                    <i class="fa fa-trash"></i>
                                                </a>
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
