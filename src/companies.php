<?php
session_start();
include 'database/db.php';

try {
    $stmt = $pdo->query("
        SELECT ts.*,
               (SELECT COUNT(*) FROM opportunities o
                  WHERE o.training_supervisor_id = ts.user_id AND o.status = 'open') AS open_count
        FROM training_supervisors ts
        JOIN users u ON ts.user_id = u.id
        WHERE ts.company_status = 'approved' AND u.status = 1
        ORDER BY ts.company_name ASC
    ");
    $companies = $stmt->fetchAll();
} catch (Exception $e) {
    $companies = [];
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
    <span class="tl-blob tl-blob--accent tl-blob--anim" style="width:420px;height:420px;top:-200px;right:-120px;opacity:.3;"></span>
    <div class="tl-container">
        <h1>Training Entities</h1>
        <p class="tl-pagehead__crumb"><a href="index.php">Home</a> <i class="fa fa-angle-right" aria-hidden="true"></i> Training Entities</p>
        <p style="max-width:560px;margin-top:1rem;color:var(--tl-on-primary);">
            Approved organisations hosting cooperative-training placements under university supervision.
        </p>
    </div>
</section>

<section class="tl-section tl-bg-mesh">
    <div class="tl-container">
        <form class="tl-hero__search" method="get" action="opportunities.php" role="search" style="margin:0 auto 3rem;">
            <div class="tl-input-group">
                <input type="text" name="query" class="tl-input" required
                       placeholder="Search opportunities by entity or field…" aria-label="Search opportunities">
                <button type="submit" class="tl-btn tl-btn--primary"><i class="fa fa-search" aria-hidden="true"></i></button>
            </div>
        </form>

        <?php if (!empty($error)): ?>
            <div class="tl-empty">
                <h3>We couldn’t load training entities</h3>
                <p>Please refresh the page in a moment. If the problem continues, contact support.</p>
                <a href="companies.php" class="tl-btn tl-btn--outline">Retry</a>
            </div>
        <?php elseif (empty($companies)): ?>
            <div class="tl-empty">
                <svg class="tl-empty__art" viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-width="5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M30 92V40l30-16 30 16v52"/><path d="M20 92h80"/><path d="M48 92V70h24v22"/>
                </svg>
                <h3>No training entities listed yet</h3>
                <p>Approved organisations will appear here once the university training unit activates them.</p>
                <a href="signup.php" class="tl-btn tl-btn--primary">Register an Entity</a>
            </div>
        <?php else: ?>
            <div class="tl-grid tl-grid--3">
                <?php foreach ($companies as $c): ?>
                    <a class="tl-company" data-tl-reveal
                       href="opportunities.php?query=<?php echo urlencode($c['company_name']); ?>">
                        <div class="tl-flex tl-items-center tl-gap">
                            <img class="tl-company__logo" src="<?php echo tl_logo_src($c['logo_path']); ?>"
                                 alt="<?php echo htmlspecialchars($c['company_name']); ?> logo"
                                 onerror="this.src='img/logo-placeholder.svg'">
                            <div>
                                <h3 class="tl-company__name"><?php echo htmlspecialchars($c['company_name']); ?></h3>
                                <?php if (!empty($c['department'])): ?>
                                    <span class="tl-badge tl-badge--accent"><?php echo htmlspecialchars($c['department']); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="tl-company__meta">
                            <?php if (!empty($c['location'])): ?>
                                <span><i class="fa fa-map-marker-alt" aria-hidden="true"></i><?php echo htmlspecialchars($c['location']); ?></span>
                            <?php endif; ?>
                            <?php if (!empty($c['website'])): ?>
                                <span><i class="fa fa-globe" aria-hidden="true"></i>Website</span>
                            <?php endif; ?>
                        </div>
                        <div class="tl-company__foot">
                            <span class="tl-badge">
                                <?php echo (int) $c['open_count']; ?>
                                open opportunit<?php echo ((int) $c['open_count'] === 1 ? 'y' : 'ies'); ?>
                            </span>
                            <span class="tl-company__cta">View <i class="fa fa-arrow-right" aria-hidden="true"></i></span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
