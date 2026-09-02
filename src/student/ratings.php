<?php
$tl_title  = 'Feedback';
$tl_active = 'ratings';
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
    .rating-stars { font-size: 22px; color: #e0a63b; cursor: pointer; }
    .rating-stars .far { color: var(--tl-border-strong); }
    .rating-stars .fas { color: #e0a63b; }
    .criteria-item { margin-bottom: 1.15rem; }
    .criteria-label { display: flex; justify-content: space-between; align-items: center; margin-bottom: .35rem; font-weight: 600; color: var(--tl-ink); }
    .progress-bar-rating { height: 8px; border-radius: 999px; background: var(--tl-surface-2); overflow: hidden; margin-top: .4rem; }
    .progress-fill { height: 100%; background: var(--tl-primary); transition: width .3s ease; }
</style>

<div class="tl-dash-head" data-tl-reveal>
    <div>
        <div class="tl-dash-head__crumb">Student</div>
        <h1>Rate Your Training</h1>
        <p>Share feedback about your training entity — it helps future students and the university.</p>
    </div>
</div>

<?php if ($msg): ?>
    <div class="alert alert-<?php echo htmlspecialchars($msg_type); ?>" role="alert"
         data-tl-toast data-type="<?php echo htmlspecialchars($msg_type); ?>"><?php echo htmlspecialchars($msg); ?></div>
<?php endif; ?>

<div class="tl-panel" data-tl-reveal style="max-width:720px;">
    <div class="tl-panel__head"><h2>Your feedback</h2></div>
    <div class="tl-panel__body">
        <form id="ratingForm" method="post" action="ratings.php">
            <div class="tl-field">
                <label class="tl-label">Training opportunity</label>
                <?php if ($opportunity): ?>
                    <input class="tl-input" type="text" readonly value="<?php echo htmlspecialchars($opportunity['title'] . ' — ' . $opportunity['company_name']); ?>">
                    <input type="hidden" name="oppo_info" value="<?php echo $opportunity['oppo_id'] . '_' . $opportunity['ts_id']; ?>">
                <?php else: ?>
                    <div class="alert alert-warning" style="margin:0;">You don’t have an accepted training opportunity to rate yet.</div>
                <?php endif; ?>
            </div>

            <?php
            $criteria = ['quality' => 'Training quality', 'support' => 'Mentor support', 'environment' => 'Learning environment', 'overall' => 'Overall experience'];
            foreach ($criteria as $key => $label): ?>
                <div class="criteria-item">
                    <div class="criteria-label"><span><?php echo $label; ?></span><span id="<?php echo $key; ?>Score">0</span></div>
                    <input type="hidden" name="<?php echo $key; ?>" id="<?php echo $key; ?>Input" value="0">
                    <div class="rating-stars" id="<?php echo $key; ?>Stars">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <i class="far fa-star" data-rating="<?php echo $i; ?>" data-criteria="<?php echo $key; ?>"></i>
                        <?php endfor; ?>
                    </div>
                    <div class="progress-bar-rating"><div class="progress-fill" id="<?php echo $key; ?>Progress" style="width:0%"></div></div>
                </div>
            <?php endforeach; ?>

            <div class="tl-field">
                <label class="tl-label" for="reviewComment">Your review <span class="tl-req">*</span></label>
                <textarea class="tl-textarea" name="comment" id="reviewComment" rows="4"
                          placeholder="Describe your experience with this training entity…" required></textarea>
            </div>

            <div class="tl-flex tl-gap-sm" style="justify-content:flex-end;">
                <a href="index.php" class="tl-btn tl-btn--ghost tl-btn--sm">Cancel</a>
                <button type="submit" name="rate" class="tl-btn tl-btn--primary tl-btn--sm" <?php echo !$opportunity ? 'disabled' : ''; ?>>
                    <i class="fa fa-paper-plane" aria-hidden="true"></i> Submit rating
                </button>
            </div>
        </form>
    </div>
</div>

<?php
ob_start(); ?>
<script>
    let currentRatings = { quality: 0, support: 0, environment: 0, overall: 0 };
    document.addEventListener('DOMContentLoaded', initStarRatings);

    function initStarRatings() {
        ['quality', 'support', 'environment', 'overall'].forEach(criteria => {
            const stars = document.querySelectorAll(`#${criteria}Stars .fa-star`);
            stars.forEach(star => {
                star.addEventListener('mouseover', function () {
                    const r = parseInt(this.getAttribute('data-rating'));
                    highlightStars(criteria, r); updateScoreUI(criteria, r);
                });
                star.addEventListener('click', function () {
                    const r = parseInt(this.getAttribute('data-rating'));
                    currentRatings[criteria] = r;
                    document.getElementById(`${criteria}Input`).value = r;
                    highlightStars(criteria, r); updateScoreUI(criteria, r);
                });
            });
            document.getElementById(`${criteria}Stars`).addEventListener('mouseleave', function () {
                const v = currentRatings[criteria];
                highlightStars(criteria, v); updateScoreUI(criteria, v);
            });
        });
    }
    function highlightStars(criteria, rating) {
        document.querySelectorAll(`#${criteria}Stars .fa-star`).forEach(star => {
            const sr = parseInt(star.getAttribute('data-rating'));
            star.classList.toggle('fas', sr <= rating);
            star.classList.toggle('far', sr > rating);
        });
    }
    function updateScoreUI(criteria, rating) {
        document.getElementById(`${criteria}Score`).textContent = rating;
        document.getElementById(`${criteria}Progress`).style.width = `${(rating / 5) * 100}%`;
    }
    document.getElementById('ratingForm').addEventListener('submit', function (e) {
        const r = currentRatings;
        if (!r.quality || !r.support || !r.environment || !r.overall) {
            e.preventDefault();
            if (window.tlToast) tlToast({ type: 'warning', message: 'Please rate all four criteria before submitting.' });
            else alert('Please rate all criteria before submitting.');
        }
    });
</script>
<?php
$tl_foot_extra = ob_get_clean();
include 'includes/footer.php';
