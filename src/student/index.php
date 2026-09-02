<?php
$tl_title   = 'Dashboard';
$tl_active  = 'index';
include 'includes/header.php';   // session guard + $pdo + $user_id + shell

/* -------- all dashboard data is read-only and defensive -------- */
$active_training = null;
$appCounts = ['pending' => 0, 'accepted' => 0, 'rejected' => 0, 'interview' => 0, 'total' => 0];
$att = ['present' => 0, 'absent' => 0, 'late' => 0, 'excused' => 0, 'total' => 0];
$rep = ['total' => 0, 'evaluated' => 0, 'pending' => 0, 'avg' => 0];
$upcoming_visits = [];
$recommended = [];

try {
    // Applications by status
    $st = $pdo->prepare("SELECT status, COUNT(*) c FROM applications WHERE student_id = ? GROUP BY status");
    $st->execute([$user_id]);
    foreach ($st->fetchAll() as $r) {
        $appCounts[$r['status']] = (int) $r['c'];
        $appCounts['total'] += (int) $r['c'];
    }

    // Active / most recent accepted training
    $st = $pdo->prepare("
        SELECT o.title, o.start_date, o.end_date, ts.company_name, ts.location, ts.logo_path, a.status
        FROM applications a
        JOIN opportunities o ON a.opportunity_id = o.id
        JOIN training_supervisors ts ON o.training_supervisor_id = ts.user_id
        WHERE a.student_id = ? AND a.status = 'accepted'
        ORDER BY a.applied_at DESC LIMIT 1");
    $st->execute([$user_id]);
    $active_training = $st->fetch() ?: null;

    // Attendance
    $st = $pdo->prepare("SELECT status, COUNT(*) c FROM attendance WHERE student_id = ? GROUP BY status");
    $st->execute([$user_id]);
    foreach ($st->fetchAll() as $r) {
        $att[$r['status']] = (int) $r['c'];
        $att['total'] += (int) $r['c'];
    }

    // Reports
    $st = $pdo->prepare("SELECT status, COUNT(*) c, AVG(CASE WHEN status='evaluated' THEN score END) avg_s
                         FROM reports WHERE student_id = ? GROUP BY status");
    $st->execute([$user_id]);
    $scoreSum = 0; $scoreN = 0;
    foreach ($st->fetchAll() as $r) {
        $rep['total'] += (int) $r['c'];
        if ($r['status'] === 'evaluated') { $rep['evaluated'] = (int) $r['c']; if ($r['avg_s'] !== null) $rep['avg'] = round($r['avg_s']); }
        if ($r['status'] === 'pending') { $rep['pending'] = (int) $r['c']; }
    }

    // Upcoming supervisor visits (same join logic as schedule.php)
    $st = $pdo->prepare("SELECT s.academic_supervisor_id FROM students s WHERE s.user_id = ?");
    $st->execute([$user_id]);
    $sup_id = $st->fetchColumn();
    $st = $pdo->prepare("SELECT o.training_supervisor_id FROM applications a
                         JOIN opportunities o ON a.opportunity_id = o.id
                         WHERE a.student_id = ? AND a.status = 'accepted'");
    $st->execute([$user_id]);
    $ts_ids = $st->fetchAll(PDO::FETCH_COLUMN);
    if ($sup_id && $ts_ids) {
        $in = implode(',', array_fill(0, count($ts_ids), '?'));
        $st = $pdo->prepare("SELECT v.scheduled_date, v.status, u.full_name AS supervisor, ts.company_name
                             FROM visits v
                             JOIN users u ON v.academic_supervisor_id = u.id
                             JOIN training_supervisors ts ON v.training_supervisor_id = ts.user_id
                             WHERE v.academic_supervisor_id = ? AND v.training_supervisor_id IN ($in)
                               AND v.status = 'upcoming'
                             ORDER BY v.scheduled_date ASC LIMIT 4");
        $st->execute(array_merge([$sup_id], $ts_ids));
        $upcoming_visits = $st->fetchAll();
    }

    // Recommended (open, not yet applied)
    $st = $pdo->prepare("
        SELECT o.id, o.title, o.deadline, ts.company_name, ts.location, ts.logo_path
        FROM opportunities o
        JOIN training_supervisors ts ON o.training_supervisor_id = ts.user_id
        JOIN users u ON ts.user_id = u.id
        WHERE o.status = 'open' AND ts.company_status = 'approved' AND u.status = 1
          AND o.id NOT IN (SELECT opportunity_id FROM applications WHERE student_id = ?)
        ORDER BY o.created_at DESC LIMIT 3");
    $st->execute([$user_id]);
    $recommended = $st->fetchAll();
} catch (Exception $e) {
    /* keep defaults; never surface a stack trace */
}

$att_rate = $att['total'] > 0 ? round((($att['present'] + $att['late'] + $att['excused']) / $att['total']) * 100) : null;

/* Training progress by elapsed time */
$progress = null;
if ($active_training && !empty($active_training['start_date']) && !empty($active_training['end_date'])) {
    $s = strtotime($active_training['start_date']); $e = strtotime($active_training['end_date']); $n = time();
    if ($e > $s) $progress = max(0, min(100, round((($n - $s) / ($e - $s)) * 100)));
}
?>

<div class="tl-dash-head" data-tl-reveal>
    <div>
        <div class="tl-dash-head__crumb">Student</div>
        <h1>Welcome back, <?php echo tl_esc(explode(' ', $_SESSION['full_name'] ?? 'there')[0]); ?></h1>
        <p>Here’s where your cooperative training stands today.</p>
    </div>
    <div class="tl-dash-head__actions">
        <a href="opportunities.php" class="tl-btn tl-btn--outline tl-btn--sm">Browse opportunities</a>
        <a href="upload_report.php" class="tl-btn tl-btn--primary tl-btn--sm">Upload a report</a>
    </div>
</div>

<div class="tl-metric-row">
    <div class="tl-metric" data-tl-reveal>
        <div class="tl-metric__top">
            <span class="tl-metric__value"><?php echo (int) $appCounts['total']; ?></span>
            <span class="tl-metric__ic tl-metric__ic--accent"><i class="fa fa-paper-plane" aria-hidden="true"></i></span>
        </div>
        <div class="tl-metric__label">Applications</div>
        <div class="tl-metric__hint"><?php echo (int) $appCounts['accepted']; ?> accepted &middot; <?php echo (int) $appCounts['pending']; ?> pending</div>
    </div>
    <div class="tl-metric" data-tl-reveal data-tl-delay="1">
        <div class="tl-metric__top">
            <span class="tl-metric__value"><?php echo $att_rate === null ? '—' : $att_rate . '%'; ?></span>
            <span class="tl-metric__ic tl-metric__ic--ok"><i class="fa fa-user-check" aria-hidden="true"></i></span>
        </div>
        <div class="tl-metric__label">Attendance rate</div>
        <div class="tl-metric__hint"><?php echo (int) $att['total']; ?> days recorded</div>
    </div>
    <div class="tl-metric" data-tl-reveal data-tl-delay="2">
        <div class="tl-metric__top">
            <span class="tl-metric__value"><?php echo (int) $rep['total']; ?></span>
            <span class="tl-metric__ic"><i class="fa fa-file-alt" aria-hidden="true"></i></span>
        </div>
        <div class="tl-metric__label">Reports submitted</div>
        <div class="tl-metric__hint"><?php echo (int) $rep['evaluated']; ?> evaluated &middot; <?php echo (int) $rep['pending']; ?> pending</div>
    </div>
    <div class="tl-metric" data-tl-reveal data-tl-delay="3">
        <div class="tl-metric__top">
            <span class="tl-metric__value"><?php echo $rep['evaluated'] > 0 ? $rep['avg'] . '<span style="font-size:1rem;color:var(--tl-muted)">/100</span>' : '—'; ?></span>
            <span class="tl-metric__ic tl-metric__ic--warn"><i class="fa fa-star" aria-hidden="true"></i></span>
        </div>
        <div class="tl-metric__label">Average report score</div>
        <div class="tl-metric__hint"><?php echo $rep['evaluated'] > 0 ? 'across evaluated reports' : 'no evaluations yet'; ?></div>
    </div>
</div>

<div class="tl-grid-3-1">
    <div>
        <!-- Current training -->
        <div class="tl-panel" data-tl-reveal>
            <div class="tl-panel__head"><h2>Current training</h2>
                <?php if ($active_training) echo tl_badge('active', 'In progress'); ?>
            </div>
            <div class="tl-panel__body">
                <?php if ($active_training): ?>
                    <div class="tl-flex tl-items-center tl-gap" style="margin-bottom:1.25rem;">
                        <img src="<?php echo tl_logo_src($active_training['logo_path']); ?>" alt=""
                             style="width:56px;height:56px;border-radius:14px;object-fit:contain;background:var(--tl-surface-2);border:1px solid var(--tl-border);padding:8px;"
                             onerror="this.src='../img/logo-placeholder.svg'">
                        <div>
                            <h3 style="margin:0;font-size:1.15rem;"><?php echo tl_esc($active_training['title']); ?></h3>
                            <p style="margin:.2rem 0 0;color:var(--tl-muted);font-size:.9rem;">
                                <i class="fa fa-building" aria-hidden="true"></i> <?php echo tl_esc($active_training['company_name']); ?>
                                &nbsp;·&nbsp; <i class="fa fa-map-marker-alt" aria-hidden="true"></i> <?php echo tl_esc($active_training['location']); ?>
                            </p>
                        </div>
                    </div>
                    <?php if ($progress !== null): ?>
                        <div class="tl-flex" style="justify-content:space-between;font-size:.85rem;color:var(--tl-muted);margin-bottom:.4rem;">
                            <span><?php echo tl_date($active_training['start_date']); ?></span>
                            <span><?php echo $progress; ?>% elapsed</span>
                            <span><?php echo tl_date($active_training['end_date']); ?></span>
                        </div>
                        <div class="progress"><div class="progress-bar" style="width:<?php echo $progress; ?>%"></div></div>
                    <?php endif; ?>
                    <div class="tl-flex tl-gap-sm tl-mt-3">
                        <a href="upload_report.php" class="tl-btn tl-btn--primary tl-btn--sm">Submit report</a>
                        <a href="schedule.php" class="tl-btn tl-btn--outline tl-btn--sm">View visits</a>
                        <a href="ratings.php" class="tl-btn tl-btn--ghost tl-btn--sm">Rate this training</a>
                    </div>
                <?php else: ?>
                    <div class="tl-empty" style="border:0;padding:1.5rem 0;">
                        <svg class="tl-empty__art" viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"><circle cx="54" cy="54" r="30"/><path d="M76 76l22 22"/></svg>
                        <h3>No active training yet</h3>
                        <p>Once an entity accepts your application, your placement details show here.</p>
                        <a href="opportunities.php" class="tl-btn tl-btn--primary">Find an opportunity</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Recommended -->
        <div class="tl-panel" data-tl-reveal>
            <div class="tl-panel__head"><h2>Recommended opportunities</h2>
                <a class="tl-link" href="opportunities.php">See all <i class="fa fa-arrow-right" aria-hidden="true"></i></a>
            </div>
            <div class="tl-panel__body">
                <?php if ($recommended): ?>
                    <div class="tl-grid tl-grid--3">
                        <?php foreach ($recommended as $op): ?>
                            <article class="tl-opp" data-tl-reveal>
                                <div class="tl-opp__top">
                                    <div class="tl-opp__brand">
                                        <img src="<?php echo tl_logo_src($op['logo_path']); ?>" alt="" onerror="this.src='../img/logo-placeholder.svg'">
                                        <span><?php echo tl_esc($op['company_name']); ?></span>
                                    </div>
                                    <h3 class="tl-opp__title" style="font-size:1.02rem;"><?php echo tl_esc($op['title']); ?></h3>
                                </div>
                                <div class="tl-opp__body" style="grid-template-columns:1fr;">
                                    <div class="tl-opp__row"><i class="fa fa-map-marker-alt" aria-hidden="true"></i><?php echo tl_esc($op['location']); ?></div>
                                    <div class="tl-opp__row"><i class="fa fa-hourglass-half" aria-hidden="true"></i><?php echo !empty($op['deadline']) ? 'Apply by ' . tl_date($op['deadline']) : 'Rolling deadline'; ?></div>
                                </div>
                                <div class="tl-opp__foot">
                                    <a href="opportunity_detail.php?id=<?php echo (int) $op['id']; ?>" class="tl-btn tl-btn--primary tl-btn--sm tl-btn--block">View details</a>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="tl-text-muted" style="margin:0;">No new opportunities to recommend right now — you’ve applied to everything that’s open.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div>
        <!-- Upcoming visits -->
        <div class="tl-panel" data-tl-reveal>
            <div class="tl-panel__head"><h3>Upcoming visits</h3></div>
            <div class="tl-panel__body">
                <?php if ($upcoming_visits): ?>
                    <ul class="tl-inline-list">
                        <?php foreach ($upcoming_visits as $v): ?>
                            <li>
                                <span><?php echo tl_esc($v['company_name']); ?><br>
                                    <small style="color:var(--tl-muted);"><?php echo tl_esc($v['supervisor']); ?></small></span>
                                <span><?php echo tl_date($v['scheduled_date'], true); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="tl-text-muted" style="margin:0;font-size:.9rem;">No visits scheduled.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Attendance breakdown -->
        <div class="tl-panel" data-tl-reveal>
            <div class="tl-panel__head"><h3>Attendance</h3></div>
            <div class="tl-panel__body">
                <?php if ($att['total'] > 0): ?>
                    <ul class="tl-inline-list">
                        <li><span>Present</span><span><?php echo (int) $att['present']; ?></span></li>
                        <li><span>Late</span><span><?php echo (int) $att['late']; ?></span></li>
                        <li><span>Excused</span><span><?php echo (int) $att['excused']; ?></span></li>
                        <li><span>Absent</span><span><?php echo (int) $att['absent']; ?></span></li>
                    </ul>
                <?php else: ?>
                    <p class="tl-text-muted" style="margin:0;font-size:.9rem;">No attendance recorded yet.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Quick links -->
        <div class="tl-panel" data-tl-reveal>
            <div class="tl-panel__head"><h3>Quick actions</h3></div>
            <div class="tl-panel__body" style="display:grid;gap:.5rem;">
                <a href="profile.php" class="tl-btn tl-btn--outline tl-btn--sm tl-btn--block">Update my profile</a>
                <a href="requests.php" class="tl-btn tl-btn--outline tl-btn--sm tl-btn--block">Track applications</a>
                <a href="companies.php" class="tl-btn tl-btn--outline tl-btn--sm tl-btn--block">Browse training entities</a>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
