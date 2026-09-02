<?php
$tl_title  = 'Notifications';
$tl_active = 'notifications';
include 'includes/header.php';

// Fetch notifications (newest first)
$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll();

// Viewing this page marks everything read (this was the existing behaviour).
$pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0")->execute([$user_id]);

function tl_notif_kind($n) {
    $ml = strtolower($n['title'] . ' ' . $n['message']);
    if (strpos($ml, 'accept') !== false || strpos($ml, 'approv') !== false) return ['ok', 'fa-check-circle'];
    if (strpos($ml, 'reject') !== false || strpos($ml, 'declin') !== false) return ['no', 'fa-times-circle'];
    return ['info', 'fa-info-circle'];
}
?>

<div class="tl-dash-head" data-tl-reveal>
    <div>
        <div class="tl-dash-head__crumb">Student</div>
        <h1>Notifications</h1>
        <p>Updates about your applications, training and supervision.</p>
    </div>
</div>

<?php if ($notifications): ?>
    <div class="tl-panel" data-tl-reveal>
        <div class="tl-panel__body tl-panel__body--flush">
            <?php foreach ($notifications as $n):
                [$kind, $icon] = tl_notif_kind($n);
                $wasUnread = !$n['is_read'];
                $href = !empty($n['link']) ? tl_esc($n['link']) : null;
            ?>
                <?php echo $href ? '<a class="tl-notif__item' . ($wasUnread ? ' is-unread' : '') . '" href="' . $href . '">' : '<div class="tl-notif__item' . ($wasUnread ? ' is-unread' : '') . '">'; ?>
                    <span class="tl-notif__ic is-<?php echo $kind; ?>"><i class="fa <?php echo $icon; ?>" aria-hidden="true"></i></span>
                    <span class="tl-notif__body">
                        <strong><?php echo tl_esc($n['title']); ?></strong>
                        <p><?php echo tl_esc($n['message']); ?></p>
                        <span class="tl-notif__time"><i class="far fa-clock" aria-hidden="true"></i> <?php echo tl_date($n['created_at'], true); ?></span>
                    </span>
                <?php echo $href ? '</a>' : '</div>'; ?>
            <?php endforeach; ?>
        </div>
    </div>
<?php else: ?>
    <div class="tl-empty" data-tl-reveal>
        <svg class="tl-empty__art" viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-width="5" stroke-linecap="round" stroke-linejoin="round">
            <path d="M40 84a20 20 0 0 0 40 0"/><path d="M30 72c0-6 4-8 4-20a26 26 0 0 1 52 0c0 12 4 14 4 20z"/>
        </svg>
        <h3>You're all caught up</h3>
        <p>New updates about applications and training will appear here.</p>
        <a href="requests.php" class="tl-btn tl-btn--primary">View my applications</a>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
