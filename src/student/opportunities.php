<?php
$tl_title  = 'Opportunities';
$tl_active = 'opportunities';
include 'includes/header.php';

$search_query = trim($_POST['query'] ?? ($_GET['query'] ?? ''));

$sql = "
    SELECT o.id, o.title, o.start_date, o.end_date, o.deadline, t.company_name, t.location, t.logo_path
    FROM opportunities o
    JOIN training_supervisors t ON o.training_supervisor_id = t.user_id
    JOIN users u ON t.user_id = u.id
    WHERE o.status = 'open' AND t.company_status = 'approved' AND u.status = 1
";
$params = [];
if ($search_query) {
    $sql .= " AND (o.title LIKE ? OR t.company_name LIKE ?)";
    $params[] = "%$search_query%";
    $params[] = "%$search_query%";
}
$sql .= " ORDER BY o.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$opportunities = $stmt->fetchAll();

// Which ones the student already applied to
$applied = [];
$st = $pdo->prepare("SELECT opportunity_id, status FROM applications WHERE student_id = ?");
$st->execute([$user_id]);
foreach ($st->fetchAll() as $r) { $applied[$r['opportunity_id']] = $r['status']; }
?>

<div class="tl-dash-head" data-tl-reveal>
    <div>
        <div class="tl-dash-head__crumb">Student</div>
        <h1>Training Opportunities</h1>
        <p>Open placements from approved training entities.</p>
    </div>
</div>

<form method="post" action="opportunities.php" role="search" style="max-width:520px;margin-bottom:2rem;" data-tl-reveal>
    <div class="tl-input-group">
        <input type="text" name="query" class="tl-input" value="<?php echo tl_esc($search_query); ?>"
               placeholder="Search by role or entity…" aria-label="Search opportunities">
        <button type="submit" name="search" class="tl-btn tl-btn--primary"><i class="fa fa-search" aria-hidden="true"></i></button>
    </div>
    <?php if ($search_query): ?>
        <p class="tl-help" style="margin-top:.5rem;"><?php echo count($opportunities); ?> result(s) &middot; <a class="tl-link" href="opportunities.php">clear</a></p>
    <?php endif; ?>
</form>

<?php if ($opportunities): ?>
    <div class="tl-grid tl-grid--3">
        <?php foreach ($opportunities as $op):
            $months = 0;
            if (!empty($op['start_date']) && !empty($op['end_date'])) {
                $d = (new DateTime($op['start_date']))->diff(new DateTime($op['end_date']));
                $months = $d->m + $d->y * 12;
            }
            $st = $applied[$op['id']] ?? null;
        ?>
            <article class="tl-opp" data-tl-reveal>
                <div class="tl-opp__top">
                    <div class="tl-opp__brand">
                        <img src="<?php echo tl_logo_src($op['logo_path']); ?>" alt="" onerror="this.src='../img/logo-placeholder.svg'">
                        <span><?php echo tl_esc($op['company_name']); ?></span>
                    </div>
                    <h2 class="tl-opp__title"><?php echo tl_esc($op['title']); ?></h2>
                </div>
                <div class="tl-opp__body">
                    <div class="tl-opp__row"><i class="fa fa-map-marker-alt" aria-hidden="true"></i><?php echo tl_esc($op['location']); ?></div>
                    <div class="tl-opp__row"><i class="fa fa-clock" aria-hidden="true"></i><?php echo $months > 0 ? $months . ' months' : 'Flexible'; ?></div>
                    <div class="tl-opp__row"><i class="fa fa-play-circle" aria-hidden="true"></i><?php echo !empty($op['start_date']) ? tl_date($op['start_date']) : 'TBA'; ?></div>
                    <div class="tl-opp__row"><i class="fa fa-hourglass-half" aria-hidden="true"></i><?php echo !empty($op['deadline']) ? 'By ' . tl_date($op['deadline']) : 'Rolling'; ?></div>
                </div>
                <div class="tl-opp__foot">
                    <?php if ($st): ?>
                        <span class="tl-btn tl-btn--outline tl-btn--sm tl-btn--block" style="cursor:default;pointer-events:none;">
                            <?php echo ucfirst($st) === 'Pending' ? 'Applied · pending' : 'Applied · ' . tl_esc($st); ?>
                        </span>
                    <?php else: ?>
                        <a href="opportunity_detail.php?id=<?php echo (int) $op['id']; ?>" class="tl-btn tl-btn--primary tl-btn--sm tl-btn--block">
                            View &amp; apply <i class="fa fa-arrow-right tl-btn-arrow" aria-hidden="true"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="tl-empty" data-tl-reveal>
        <svg class="tl-empty__art" viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"><circle cx="54" cy="54" r="30"/><path d="M76 76l22 22"/></svg>
        <h3><?php echo $search_query ? 'No opportunities match your search' : 'No open opportunities right now'; ?></h3>
        <p><?php echo $search_query ? 'Try a broader term.' : 'New placements are published regularly — check back soon.'; ?></p>
        <?php if ($search_query): ?><a href="opportunities.php" class="tl-btn tl-btn--primary">Show all</a><?php endif; ?>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
