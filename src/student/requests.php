<?php
$tl_title  = 'Applications';
$tl_active = 'requests';
include 'includes/header.php';

// Fetch user's requests
$stmt = $pdo->prepare("
    SELECT a.id, a.status, a.applied_at, a.notes, o.title as opportunity_title, o.id as opportunity_id, t.company_name
    FROM applications a
    JOIN opportunities o ON a.opportunity_id = o.id
    JOIN training_supervisors t ON o.training_supervisor_id = t.user_id
    WHERE a.student_id = ?
    ORDER BY a.applied_at DESC
");
$stmt->execute([$user_id]);
$requests = $stmt->fetchAll();

$counts = ['pending' => 0, 'accepted' => 0, 'rejected' => 0, 'interview' => 0];
foreach ($requests as $r) { if (isset($counts[$r['status']])) $counts[$r['status']]++; }
?>

<div class="tl-dash-head" data-tl-reveal>
    <div>
        <div class="tl-dash-head__crumb">Student</div>
        <h1>My Applications</h1>
        <p>Every opportunity you’ve applied to and where it currently stands.</p>
    </div>
    <div class="tl-dash-head__actions">
        <a href="opportunities.php" class="tl-btn tl-btn--primary tl-btn--sm">Apply to more</a>
    </div>
</div>

<div class="tl-metric-row">
    <div class="tl-metric" data-tl-reveal><div class="tl-metric__value"><?php echo count($requests); ?></div><div class="tl-metric__label">Total applications</div></div>
    <div class="tl-metric" data-tl-reveal data-tl-delay="1"><div class="tl-metric__value"><?php echo $counts['pending']; ?></div><div class="tl-metric__label">Awaiting review</div></div>
    <div class="tl-metric" data-tl-reveal data-tl-delay="2"><div class="tl-metric__value"><?php echo $counts['accepted']; ?></div><div class="tl-metric__label">Accepted</div></div>
    <div class="tl-metric" data-tl-reveal data-tl-delay="3"><div class="tl-metric__value"><?php echo $counts['rejected']; ?></div><div class="tl-metric__label">Not selected</div></div>
</div>

<div class="tl-panel" data-tl-reveal>
    <div class="tl-panel__head"><h2>Application history</h2></div>
    <div class="tl-panel__body tl-panel__body--flush">
        <?php if ($requests): ?>
            <div class="tl-table-wrap" style="border:0;box-shadow:none;">
                <table class="tl-table tl-table--cards">
                    <thead>
                        <tr><th>Entity</th><th>Opportunity</th><th>Applied</th><th>Status</th><th>Note</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($requests as $req): ?>
                            <tr>
                                <td data-label="Entity"><?php echo tl_esc($req['company_name']); ?></td>
                                <td data-label="Opportunity">
                                    <a class="tl-link" href="opportunity_detail.php?id=<?php echo (int) $req['opportunity_id']; ?>"><?php echo tl_esc($req['opportunity_title']); ?></a>
                                </td>
                                <td data-label="Applied"><?php echo tl_date($req['applied_at']); ?></td>
                                <td data-label="Status"><?php echo tl_badge($req['status']); ?></td>
                                <td data-label="Note">
                                    <?php echo ($req['status'] === 'rejected' && !empty($req['notes']))
                                        ? tl_esc($req['notes'])
                                        : '<span class="tl-text-muted">—</span>'; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="tl-empty" style="border:0;">
                <svg class="tl-empty__art" viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"><path d="M30 24h48l12 12v60H30z"/><path d="M44 56h32M44 72h20"/></svg>
                <h3>No applications yet</h3>
                <p>When you apply to a training opportunity it appears here with its live status.</p>
                <a href="opportunities.php" class="tl-btn tl-btn--primary">Browse opportunities</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
