<?php
session_start();
include 'database/db.php';

$query = isset($_GET['query']) ? $_GET['query'] : '';
$where = "WHERE o.status = 'open'";
$params = [];

if ($query) {
    $where .= " AND (o.title LIKE ? OR o.description LIKE ? OR ts.company_name LIKE ?)";
    $params = ["%$query%", "%$query%", "%$query%"];
}

try {
    $stmt = $pdo->prepare("
        SELECT o.*, ts.company_name, ts.location as company_location, ts.logo_path
        FROM opportunities o
        JOIN training_supervisors ts ON o.training_supervisor_id = ts.user_id
        JOIN users u ON ts.user_id = u.id
        $where AND ts.company_status = 'approved' AND u.status = 1
        ORDER BY o.created_at DESC
    ");
    $stmt->execute($params);
    $opportunities = $stmt->fetchAll();
} catch (Exception $e) {
    $opportunities = [];
    $error = $e->getMessage();
}

include 'includes/header.php';

if (!function_exists('tl_logo_src')) {
    function tl_logo_src($logo, $prefix = '') {
        if (!empty($logo)) return $prefix . 'uploads/logos/' . rawurlencode($logo);
        return $prefix . 'img/logo-placeholder.svg';
    }
}
?>

<section class="tl-pagehead">
    <span class="tl-blob tl-blob--accent tl-blob--anim" style="width:440px;height:440px;top:-210px;left:-120px;opacity:.3;"></span>
    <div class="tl-container">
        <h1>Training Opportunities</h1>
        <p class="tl-pagehead__crumb"><a href="index.php">Home</a> <i class="fa fa-angle-right" aria-hidden="true"></i> Opportunities</p>
    </div>
</section>

<section class="tl-section tl-bg-mesh">
    <div class="tl-container">
        <form class="tl-hero__search" method="GET" action="opportunities.php" role="search" style="margin:0 auto 2.5rem;">
            <div class="tl-input-group">
                <input type="text" name="query" class="tl-input" required
                       value="<?php echo htmlspecialchars($query); ?>"
                       placeholder="Search by field, role or entity…" aria-label="Search training opportunities">
                <button type="submit" class="tl-btn tl-btn--primary"><i class="fa fa-search" aria-hidden="true"></i>&nbsp;Search</button>
            </div>
        </form>

        <?php if ($query): ?>
            <p class="tl-text-muted" style="text-align:center;margin-bottom:2rem;">
                <?php echo count($opportunities); ?> result<?php echo count($opportunities) === 1 ? '' : 's'; ?>
                for &ldquo;<strong><?php echo htmlspecialchars($query); ?></strong>&rdquo; &nbsp;·&nbsp;
                <a class="tl-link" href="opportunities.php">Clear</a>
            </p>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="tl-empty">
                <h3>We couldn’t load opportunities</h3>
                <p>Please try again shortly. If this keeps happening, let the training unit know.</p>
                <a href="opportunities.php" class="tl-btn tl-btn--outline">Retry</a>
            </div>
        <?php elseif (empty($opportunities)): ?>
            <div class="tl-empty">
                <svg class="tl-empty__art" viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-width="5" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="54" cy="54" r="30"/><path d="M76 76l22 22"/>
                </svg>
                <h3><?php echo $query ? 'No opportunities match your search' : 'No open opportunities right now'; ?></h3>
                <p><?php echo $query
                    ? 'Try a broader term, or browse everything that is currently open.'
                    : 'New training opportunities are published by entities regularly — check back soon.'; ?></p>
                <?php if ($query): ?><a href="opportunities.php" class="tl-btn tl-btn--primary">Browse all opportunities</a><?php endif; ?>
            </div>
        <?php else: ?>
            <div class="tl-grid tl-grid--3">
                <?php foreach ($opportunities as $op):
                    $months = 0;
                    if (!empty($op['start_date']) && !empty($op['end_date'])) {
                        $d = (new DateTime($op['start_date']))->diff(new DateTime($op['end_date']));
                        $months = $d->m + $d->y * 12;
                    }
                    $deadline = !empty($op['deadline']) ? strtotime($op['deadline']) : null;
                ?>
                    <article class="tl-opp" data-tl-reveal>
                        <div class="tl-opp__top">
                            <div class="tl-opp__brand">
                                <img src="<?php echo tl_logo_src($op['logo_path']); ?>" alt=""
                                     onerror="this.src='img/logo-placeholder.svg'">
                                <span><?php echo htmlspecialchars($op['company_name']); ?></span>
                            </div>
                            <h2 class="tl-opp__title"><?php echo htmlspecialchars($op['title']); ?></h2>
                        </div>
                        <div class="tl-opp__body">
                            <div class="tl-opp__row"><i class="fa fa-map-marker-alt" aria-hidden="true"></i><?php echo htmlspecialchars($op['company_location']); ?></div>
                            <div class="tl-opp__row"><i class="fa fa-clock" aria-hidden="true"></i><?php echo $months > 0 ? $months . ' months' : 'Flexible'; ?></div>
                            <div class="tl-opp__row"><i class="fa fa-play-circle" aria-hidden="true"></i><?php echo !empty($op['start_date']) ? date('M d, Y', strtotime($op['start_date'])) : 'TBA'; ?></div>
                            <div class="tl-opp__row"><i class="fa fa-hourglass-half" aria-hidden="true"></i><?php echo $deadline ? 'Apply by ' . date('M d', $deadline) : 'Rolling'; ?></div>
                        </div>
                        <div class="tl-opp__foot">
                            <a href="opportunity_detail.php?id=<?php echo (int) $op['id']; ?>" class="tl-btn tl-btn--primary tl-btn--sm">
                                View details <i class="fa fa-arrow-right tl-btn-arrow" aria-hidden="true"></i>
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
