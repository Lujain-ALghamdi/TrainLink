<?php
include 'includes/header.php';

// Fetch user's accepted opportunity for rating
$stmt = $pdo->prepare("
    SELECT o.id as oppo_id, o.title, t.user_id as ts_id, t.company_name
    FROM applications a
    JOIN opportunities o ON a.opportunity_id = o.id
    JOIN training_supervisors t ON o.training_supervisor_id = t.user_id
    WHERE a.student_id = ? AND a.status = 'accepted'
    LIMIT 1
");
$stmt->execute([$user_id]);
$opportunity = $stmt->fetch();

$msg = '';
$msg_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['rate'])) {
    $oppo_info = $_POST['oppo_info'] ?? null;
    $quality = filter_input(INPUT_POST, 'quality', FILTER_VALIDATE_INT) ?: 0;
    $support = filter_input(INPUT_POST, 'support', FILTER_VALIDATE_INT) ?: 0;
    $environment = filter_input(INPUT_POST, 'environment', FILTER_VALIDATE_INT) ?: 0;
    $overall = filter_input(INPUT_POST, 'overall', FILTER_VALIDATE_INT) ?: 0;
    $comment = $_POST['comment'] ?? '';

    if ($oppo_info && $quality && $support && $environment && $overall && trim($comment)) {
        list($oppo_id, $ts_id) = explode('_', $oppo_info);

        $check = $pdo->prepare("SELECT id FROM company_ratings WHERE student_id = ? AND opportunity_id = ?");
        $check->execute([$user_id, $oppo_id]);
        if ($check->rowCount() > 0) {
            $msg = 'You have already rated this opportunity.';
            $msg_type = 'warning';
        } else {
            $insert = $pdo->prepare("INSERT INTO company_ratings (student_id, training_supervisor_id, opportunity_id, quality_rating, support_rating, environment_rating, overall_rating, comment) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            if ($insert->execute([$user_id, $ts_id, $oppo_id, $quality, $support, $environment, $overall, $comment])) {
                $msg = 'Rating submitted successfully! Thank you for your feedback.';
                $msg_type = 'success';
            } else {
                $msg = 'Failed to submit rating.';
                $msg_type = 'danger';
            }
        }
    } else {
        $msg = 'Please rate all criteria, select an opportunity, and provide a comment.';
        $msg_type = 'danger';
    }
}
?>

<style>
/* CSS from HTML */
body, * { direction: ltr !important; text-align: left !important; }
.rating-card { background: white; border-radius: 10px; padding: 20px; margin-bottom: 20px; box-shadow: 0 2px 15px rgba(0, 0, 0, 0.1); border-left: 4px solid #2563EB; }
.rating-stars { font-size: 24px; color: #ffc107; margin-bottom: 10px; cursor: pointer; }
.rating-stars .far { color: #ddd; }
.rating-stars .fas { color: #ffc107; }
.comment-card { background: #f8f9fa; border-radius: 8px; padding: 15px; margin-bottom: 15px; border: 1px solid #e9ecef; }
.comment-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
.comment-rating { color: #ffc107; font-size: 14px; }
.provider-card { background: white; border-radius: 8px; padding: 15px; text-align: center; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1); margin-bottom: 15px; transition: transform 0.3s ease; }
.provider-card:hover { transform: translateY(-5px); }
.provider-avatar { width: 80px; height: 80px; border-radius: 50%; object-fit: cover; margin-bottom: 10px; }
.rating-form-container { background: #f8f9fa; border-radius: 10px; padding: 25px; margin-bottom: 30px; }
.rating-criteria { margin-bottom: 20px; }
.criteria-item { margin-bottom: 15px; }
.criteria-label { display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px; }
.progress-bar-rating { height: 8px; border-radius: 4px; background: #e9ecef; overflow: hidden; }
.progress-fill { height: 100%; background: #2563EB; transition: width 0.3s ease; }
.filter-buttons { margin-bottom: 20px; }
.filter-btn { margin-right: 10px; margin-bottom: 10px; }
.rating-summary { background: white; border-radius: 10px; padding: 20px; margin-bottom: 20px; text-align: center; }
.average-rating { font-size: 3rem; font-weight: bold; color: #2563EB; margin-bottom: 10px; }
.review-count { color: #6c757d; margin-bottom: 20px; }
.empty-state { text-align: center; padding: 40px 20px; color: #6c757d; }
.empty-state-icon { font-size: 4rem; color: #dee2e6; margin-bottom: 20px; }
</style>

    <!-- Header Start -->
    <div class="jumbotron jumbotron-fluid page-header position-relative overlay-bottom" style="margin-bottom: 90px;">
        <div class="container text-center py-5">
            <h1 class="text-white display-1">Rate Your Training</h1>
            <div class="d-inline-flex text-white mb-5">
                <p class="m-0 text-uppercase"><a class="text-white" href="index.php">Home</a></p>
                <i class="fa fa-angle-double-right pt-1 px-3"></i>
                <p class="m-0 text-uppercase">Rate Your Training</p>
            </div>
        </div>
    </div>
    <!-- Header End -->

    <!-- Ratings Content Start -->
    <div class="container-fluid py-5">
        <div class="container py-5">

            <?php if($msg): ?>
                <div class="alert alert-<?php echo $msg_type; ?> alert-dismissible fade show text-center" role="alert">
                    <?php echo $msg; ?>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            <?php endif; ?>

            <!-- Page Header -->
            <div class="row mb-4">
                <div class="col-lg-12 text-center">
                    <h2 class="mb-1">Rate Your Training Experience</h2>
                    <p class="text-muted">Share your feedback about your training experience</p>
                </div>
            </div>

            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div id="ratingFormContainer" class="rating-form-container">
                        <form id="ratingForm" method="post" action="ratings.php">

                            <div class="form-group mb-4">
                                <label style="font-weight: bold;">Training Opportunity to Rate:</label>
                                <?php if($opportunity): ?>
                                    <input type="text" class="form-control bg-light border-0" readonly style="padding: 10px; height: 50px;" value="<?php echo htmlspecialchars($opportunity['title'] . ' (' . $opportunity['company_name'] . ')'); ?>">
                                    <input type="hidden" name="oppo_info" value="<?php echo $opportunity['oppo_id'] . '_' . $opportunity['ts_id']; ?>">
                                <?php else: ?>
                                    <div class="alert alert-warning">You don't have an accepted training opportunity to rate yet.</div>
                                <?php endif; ?>
                            </div>

                            <div class="rating-criteria mt-4">
                                <h6 class="mb-3" style="font-weight: bold;">Rate your experience:</h6>

                                <!-- Quality -->
                                <div class="criteria-item">
                                    <div class="criteria-label">
                                        <span>Training Quality</span>
                                        <span id="qualityScore">0</span>
                                    </div>
                                    <input type="hidden" name="quality" id="qualityInput" value="0">
                                    <div class="rating-stars" id="qualityStars">
                                        <i class="far fa-star" data-rating="1" data-criteria="quality"></i>
                                        <i class="far fa-star" data-rating="2" data-criteria="quality"></i>
                                        <i class="far fa-star" data-rating="3" data-criteria="quality"></i>
                                        <i class="far fa-star" data-rating="4" data-criteria="quality"></i>
                                        <i class="far fa-star" data-rating="5" data-criteria="quality"></i>
                                    </div>
                                    <div class="progress-bar-rating mt-2">
                                        <div class="progress-fill" id="qualityProgress" style="width: 0%"></div>
                                    </div>
                                </div>

                                <!-- Support -->
                                <div class="criteria-item">
                                    <div class="criteria-label">
                                        <span>Mentor Support</span>
                                        <span id="supportScore">0</span>
                                    </div>
                                    <input type="hidden" name="support" id="supportInput" value="0">
                                    <div class="rating-stars" id="supportStars">
                                        <i class="far fa-star" data-rating="1" data-criteria="support"></i>
                                        <i class="far fa-star" data-rating="2" data-criteria="support"></i>
                                        <i class="far fa-star" data-rating="3" data-criteria="support"></i>
                                        <i class="far fa-star" data-rating="4" data-criteria="support"></i>
                                        <i class="far fa-star" data-rating="5" data-criteria="support"></i>
                                    </div>
                                    <div class="progress-bar-rating mt-2">
                                        <div class="progress-fill" id="supportProgress" style="width: 0%"></div>
                                    </div>
                                </div>

                                <!-- Environment -->
                                <div class="criteria-item">
                                    <div class="criteria-label">
                                        <span>Learning Environment</span>
                                        <span id="environmentScore">0</span>
                                    </div>
                                    <input type="hidden" name="environment" id="environmentInput" value="0">
                                    <div class="rating-stars" id="environmentStars">
                                        <i class="far fa-star" data-rating="1" data-criteria="environment"></i>
                                        <i class="far fa-star" data-rating="2" data-criteria="environment"></i>
                                        <i class="far fa-star" data-rating="3" data-criteria="environment"></i>
                                        <i class="far fa-star" data-rating="4" data-criteria="environment"></i>
                                        <i class="far fa-star" data-rating="5" data-criteria="environment"></i>
                                    </div>
                                    <div class="progress-bar-rating mt-2">
                                        <div class="progress-fill" id="environmentProgress" style="width: 0%"></div>
                                    </div>
                                </div>

                                <!-- Overall -->
                                <div class="criteria-item">
                                    <div class="criteria-label">
                                        <span>Overall Experience</span>
                                        <span id="overallScore">0</span>
                                    </div>
                                    <input type="hidden" name="overall" id="overallInput" value="0">
                                    <div class="rating-stars" id="overallStars">
                                        <i class="far fa-star" data-rating="1" data-criteria="overall"></i>
                                        <i class="far fa-star" data-rating="2" data-criteria="overall"></i>
                                        <i class="far fa-star" data-rating="3" data-criteria="overall"></i>
                                        <i class="far fa-star" data-rating="4" data-criteria="overall"></i>
                                        <i class="far fa-star" data-rating="5" data-criteria="overall"></i>
                                    </div>
                                    <div class="progress-bar-rating mt-2">
                                        <div class="progress-fill" id="overallProgress" style="width: 0%"></div>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="reviewComment" class="mb-2" style="font-weight: bold;">Your Review:</label>
                                <textarea name="comment" class="form-control" id="reviewComment" rows="4"
                                    placeholder="Share your detailed experience with this training provider..."
                                    required></textarea>
                            </div>

                            <div class="d-flex justify-content-between">
                                <a href="index.php" class="btn btn-secondary">
                                    Cancel
                                </a>
                                <button type="submit" name="rate" class="btn btn-primary" <?php echo !$opportunity ? 'disabled' : ''; ?>>
                                    <i class="fa fa-paper-plane mr-2"></i>Submit Rating
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Ratings Content End -->

<?php include 'includes/footer.php'; ?>

<script>
    let currentRatings = {
        quality: 0,
        support: 0,
        environment: 0,
        overall: 0
    };

    document.addEventListener('DOMContentLoaded', function () {
        initStarRatings();
    });

    function initStarRatings() {
        ['quality', 'support', 'environment', 'overall'].forEach(criteria => {
            const stars = document.querySelectorAll(`#${criteria}Stars .fa-star`);

            stars.forEach(star => {
                star.addEventListener('mouseover', function () {
                    const rating = parseInt(this.getAttribute('data-rating'));
                    highlightStars(criteria, rating);
                    updateScoreUI(criteria, rating);
                });

                star.addEventListener('click', function () {
                    const rating = parseInt(this.getAttribute('data-rating'));
                    currentRatings[criteria] = rating;
                    document.getElementById(`${criteria}Input`).value = rating;
                    highlightStars(criteria, rating);
                    updateScoreUI(criteria, rating);
                });
            });

            document.getElementById(`${criteria}Stars`).addEventListener('mouseleave', function () {
                if (currentRatings[criteria] > 0) {
                    highlightStars(criteria, currentRatings[criteria]);
                    updateScoreUI(criteria, currentRatings[criteria]);
                } else {
                    highlightStars(criteria, 0);
                    updateScoreUI(criteria, 0);
                }
            });
        });
    }

    function highlightStars(criteria, rating) {
        const stars = document.querySelectorAll(`#${criteria}Stars .fa-star, #${criteria}Stars .far, #${criteria}Stars .fas`);
        stars.forEach(star => {
            const starRating = parseInt(star.getAttribute('data-rating'));
            if (starRating <= rating) {
                star.classList.remove('far');
                star.classList.add('fas');
            } else {
                star.classList.remove('fas');
                star.classList.add('far');
            }
        });
    }

    function updateScoreUI(criteria, rating) {
        document.getElementById(`${criteria}Score`).textContent = rating;
        const percentage = (rating / 5) * 100;
        document.getElementById(`${criteria}Progress`).style.width = `${percentage}%`;
    }

    document.getElementById('ratingForm').addEventListener('submit', function(e) {
        if (currentRatings.quality === 0 || currentRatings.support === 0 || currentRatings.environment === 0 || currentRatings.overall === 0) {
            e.preventDefault();
            alert('Please rate all criteria before submitting.');
        }
    });
</script>
