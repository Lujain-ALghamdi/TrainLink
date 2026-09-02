<?php
session_start();
include 'database/db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header("Location: opportunities.php");
    exit();
}

try {
    $stmt = $pdo->prepare("
        SELECT o.*, ts.company_name, ts.location as company_location, ts.website, ts.logo_path
        FROM opportunities o
        JOIN training_supervisors ts ON o.training_supervisor_id = ts.user_id
        JOIN users u ON ts.user_id = u.id
        WHERE o.id = ? AND ts.company_status = 'approved' AND u.status = 1
    ");
    $stmt->execute([$id]);
    $opportunity = $stmt->fetch();

    if (!$opportunity) {
        header("Location: opportunities.php");
        exit();
    }

    // Check if student has already applied
    $hasApplied = false;
    if (isset($_SESSION['user_id']) && $_SESSION['role'] == 'student') {
        $stmt = $pdo->prepare("SELECT id FROM applications WHERE student_id = ? AND opportunity_id = ?");
        $stmt->execute([$_SESSION['user_id'], $id]);
        if ($stmt->fetch()) {
            $hasApplied = true;
        }
    }
} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}

// Handle Application
$message = '';
$messageType = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['apply'])) {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student') {
        $message = "Only students can apply for opportunities.";
        $messageType = "danger";
    } elseif ($hasApplied) {
        $message = "You have already applied for this opportunity.";
        $messageType = "warning";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO applications (student_id, opportunity_id, status) VALUES (?, ?, 'pending')");
            $stmt->execute([$_SESSION['user_id'], $id]);
            $hasApplied = true;
            $message = "Your application has been submitted successfully!";
            $messageType = "success";
        } catch (Exception $e) {
            $message = "Error: " . $e->getMessage();
            $messageType = "danger";
        }
    }
}

include 'includes/header.php';

$logo = !empty($opportunity['logo_path'])
    ? 'uploads/logos/' . rawurlencode($opportunity['logo_path'])
    : 'img/logo-placeholder.svg';

$statusMap = [
    'open'   => ['tl-badge--open', 'Open for applications'],
    'closed' => ['tl-badge--closed', 'Closed'],
    'filled' => ['tl-badge--filled', 'Positions filled'],
];
$st = $statusMap[$opportunity['status']] ?? ['tl-badge', ucfirst((string) $opportunity['status'])];

$months = 0;
if (!empty($opportunity['start_date']) && !empty($opportunity['end_date'])) {
    $d = (new DateTime($opportunity['start_date']))->diff(new DateTime($opportunity['end_date']));
    $months = $d->m + $d->y * 12;
}

if (!function_exists('tl_block'))
function tl_block($title, $text) {
    if (empty(trim((string) $text))) return;
    echo '<section class="tl-card tl-mb-3" data-tl-reveal>';
    echo '<h2 class="tl-h2" style="font-size:1.35rem;margin-bottom:.75rem;">' . htmlspecialchars($title) . '</h2>';
    echo '<div style="color:var(--tl-text);line-height:1.8;">' . nl2br(htmlspecialchars($text)) . '</div>';
    echo '</section>';
}
?>

<section class="tl-pagehead">
    <span class="tl-blob tl-blob--accent tl-blob--anim" style="width:420px;height:420px;top:-220px;right:-100px;opacity:.28;"></span>
    <div class="tl-container">
        <p class="tl-pagehead__crumb">
            <a href="index.php">Home</a> <i class="fa fa-angle-right" aria-hidden="true"></i>
            <a href="opportunities.php">Opportunities</a> <i class="fa fa-angle-right" aria-hidden="true"></i>
            <?php echo htmlspecialchars($opportunity['title']); ?>
        </p>
        <div class="tl-flex tl-items-center tl-gap" style="margin-top:1.1rem;flex-wrap:wrap;">
            <img src="<?php echo $logo; ?>" alt="" onerror="this.src='img/logo-placeholder.svg'"
                 style="width:64px;height:64px;border-radius:16px;background:#fff;padding:8px;object-fit:contain;">
            <div>
                <h1 style="margin:0;"><?php echo htmlspecialchars($opportunity['title']); ?></h1>
                <p style="margin:.35rem 0 0;color:var(--tl-on-primary);">
                    <i class="fa fa-building" aria-hidden="true"></i> <?php echo htmlspecialchars($opportunity['company_name']); ?>
                    &nbsp;·&nbsp; <i class="fa fa-map-marker-alt" aria-hidden="true"></i> <?php echo htmlspecialchars($opportunity['company_location']); ?>
                </p>
            </div>
        </div>
    </div>
</section>

<section class="tl-section tl-bg-mesh tl-section--tight">
    <div class="tl-container">
        <?php if ($message): ?>
            <div class="alert alert-<?php echo htmlspecialchars($messageType); ?>" role="alert" style="margin-bottom:1.75rem;">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div style="display:grid;grid-template-columns:1fr 360px;gap:2rem;align-items:start;" class="tl-detail-grid">
            <div>
                <?php tl_block('Overview', $opportunity['description']); ?>
                <?php tl_block('Requirements', $opportunity['requirements']); ?>
                <?php tl_block('Goals', $opportunity['goals']); ?>
                <?php tl_block('Learning Outcomes', $opportunity['learning_outcomes']); ?>
            </div>

            <aside style="position:sticky;top:calc(var(--tl-nav-h) + 20px);display:grid;gap:1.25rem;">
                <div class="tl-card" data-tl-reveal>
                    <span class="tl-badge <?php echo $st[0]; ?>"><span class="tl-badge__dot"></span><?php echo htmlspecialchars($st[1]); ?></span>
                    <ul style="list-style:none;padding:0;margin:1.25rem 0 0;display:grid;gap:.85rem;">
                        <li class="tl-flex" style="justify-content:space-between;gap:1rem;"><span class="tl-text-muted">Entity</span><strong><?php echo htmlspecialchars($opportunity['company_name']); ?></strong></li>
                        <li class="tl-flex" style="justify-content:space-between;gap:1rem;"><span class="tl-text-muted">Location</span><strong><?php echo htmlspecialchars($opportunity['company_location']); ?></strong></li>
                        <li class="tl-flex" style="justify-content:space-between;gap:1rem;"><span class="tl-text-muted">Duration</span><strong><?php echo $months > 0 ? $months . ' months' : 'Flexible'; ?></strong></li>
                        <li class="tl-flex" style="justify-content:space-between;gap:1rem;"><span class="tl-text-muted">Start</span><strong><?php echo !empty($opportunity['start_date']) ? date('M d, Y', strtotime($opportunity['start_date'])) : 'TBA'; ?></strong></li>
                        <li class="tl-flex" style="justify-content:space-between;gap:1rem;"><span class="tl-text-muted">End</span><strong><?php echo !empty($opportunity['end_date']) ? date('M d, Y', strtotime($opportunity['end_date'])) : 'TBA'; ?></strong></li>
                        <li class="tl-flex" style="justify-content:space-between;gap:1rem;"><span class="tl-text-muted">Deadline</span><strong><?php echo !empty($opportunity['deadline']) ? date('M d, Y', strtotime($opportunity['deadline'])) : 'Rolling'; ?></strong></li>
                    </ul>
                </div>

                <div class="tl-card" data-tl-reveal>
                    <?php if ($hasApplied): ?>
                        <button disabled class="tl-btn tl-btn--success tl-btn--block">
                            <i class="fa fa-check-circle" aria-hidden="true"></i> Application submitted
                        </button>
                        <p class="tl-help tl-mt-2" style="text-align:center;">Track its status from your dashboard.</p>
                    <?php elseif (isset($_SESSION['user_id']) && $_SESSION['role'] === 'student'): ?>
                        <?php if ($opportunity['status'] === 'open'): ?>
                            <form method="POST">
                                <button type="submit" name="apply" class="tl-btn tl-btn--primary tl-btn--block tl-btn--lg">
                                    Apply Now <i class="fa fa-arrow-right tl-btn-arrow" aria-hidden="true"></i>
                                </button>
                            </form>
                        <?php else: ?>
                            <button disabled class="tl-btn tl-btn--outline tl-btn--block">This opportunity is not accepting applications</button>
                        <?php endif; ?>
                    <?php elseif (isset($_SESSION['user_id'])): ?>
                        <button disabled class="tl-btn tl-btn--outline tl-btn--block">Only students can apply</button>
                    <?php else: ?>
                        <p class="tl-help" style="text-align:center;margin-bottom:1rem;">Sign in as a student to apply.</p>
                        <div class="tl-flex tl-gap-sm">
                            <a class="tl-btn tl-btn--primary tl-btn--block" href="signin.php">Sign In</a>
                            <a class="tl-btn tl-btn--outline tl-btn--block" href="signup.php">Sign Up</a>
                        </div>
                    <?php endif; ?>

                    <a class="tl-btn tl-btn--ghost tl-btn--block tl-mt-2" href="opportunities.php">
                        <i class="fa fa-arrow-left" aria-hidden="true"></i> Back to opportunities
                    </a>
                </div>
            </aside>
        </div>
    </div>
</section>

<style>
    @media (max-width: 900px) {
        .tl-detail-grid { grid-template-columns: 1fr !important; }
        .tl-detail-grid aside { position: static !important; }
    }
</style>

<?php include 'includes/footer.php'; ?>
