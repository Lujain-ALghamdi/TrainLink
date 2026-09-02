<?php
$tl_title  = 'Training Entities';
$tl_active = 'companies';
include 'includes/header.php';

$search_query = trim($_POST['query'] ?? ($_GET['query'] ?? ''));

$sql = "SELECT ts.*,
               (SELECT COUNT(*) FROM opportunities o WHERE o.training_supervisor_id = ts.user_id AND o.status = 'open') AS open_count
        FROM training_supervisors ts
        JOIN users u ON ts.user_id = u.id
        WHERE ts.company_status = 'approved' AND u.status = 1";
$params = [];
if ($search_query) {
    $sql .= " AND (ts.company_name LIKE ? OR ts.location LIKE ?)";
    $params[] = "%$search_query%";
    $params[] = "%$search_query%";
}
$sql .= " ORDER BY ts.company_name ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$companies = $stmt->fetchAll();
?>

<div class="tl-dash-head" data-tl-reveal>
    <div>
        <div class="tl-dash-head__crumb">Student</div>
        <h1>Training Entities</h1>
        <p>Approved organisations hosting cooperative training.</p>
    </div>
</div>

<form method="post" action="companies.php" role="search" style="max-width:520px;margin-bottom:2rem;" data-tl-reveal>
    <div class="tl-input-group">
        <input type="text" name="query" class="tl-input" value="<?php echo tl_esc($search_query); ?>"
               placeholder="Search by name or city…" aria-label="Search entities">
        <button type="submit" name="search" class="tl-btn tl-btn--primary"><i class="fa fa-search" aria-hidden="true"></i></button>
    </div>
</form>

<?php if ($companies): ?>
    <div class="tl-grid tl-grid--3">
        <?php foreach ($companies as $c): ?>
            <a class="tl-company" data-tl-reveal href="opportunities.php?query=<?php echo urlencode($c['company_name']); ?>">
                <div class="tl-flex tl-items-center tl-gap">
                    <img class="tl-company__logo" src="<?php echo tl_logo_src($c['logo_path']); ?>"
                         alt="<?php echo tl_esc($c['company_name']); ?> logo" onerror="this.src='../img/logo-placeholder.svg'">
                    <div>
                        <h3 class="tl-company__name"><?php echo tl_esc($c['company_name']); ?></h3>
                        <?php if (!empty($c['department'])): ?><span class="tl-badge tl-badge--accent"><?php echo tl_esc($c['department']); ?></span><?php endif; ?>
                    </div>
                </div>
                <div class="tl-company__meta">
                    <?php if (!empty($c['location'])): ?><span><i class="fa fa-map-marker-alt" aria-hidden="true"></i><?php echo tl_esc($c['location']); ?></span><?php endif; ?>
                </div>
                <div class="tl-company__foot">
                    <span class="tl-badge"><?php echo (int) $c['open_count']; ?> open opportunit<?php echo ((int) $c['open_count'] === 1 ? 'y' : 'ies'); ?></span>
                    <span class="tl-company__cta">View <i class="fa fa-arrow-right" aria-hidden="true"></i></span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="tl-empty" data-tl-reveal>
        <svg class="tl-empty__art" viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"><path d="M30 92V40l30-16 30 16v52"/><path d="M20 92h80"/><path d="M48 92V70h24v22"/></svg>
        <h3>No training entities found</h3>
        <p><?php echo $search_query ? 'Try a different search term.' : 'Approved entities will appear here.'; ?></p>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
