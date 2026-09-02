<?php
/* ============================================================================
   TrainLink — shared dashboard shell (Phase 2)
   Presentational only. Included by the per-role includes/header.php + footer.php
   which keep their own session_start() + role checks unchanged.
   Assumes the including page lives ONE directory below the project root
   (student/, academic_supervisor/, trainning_supervisor/, university/).
   ========================================================================== */

/* Tiny polyfills so the shell works even if mbstring is unavailable. */
if (!function_exists('mb_substr'))     { function mb_substr($s, $start, $len = null, $enc = null) { return $len === null ? substr((string) $s, $start) : substr((string) $s, $start, $len); } }
if (!function_exists('mb_strtoupper')) { function mb_strtoupper($s, $enc = null) { return strtoupper((string) $s); } }
if (!function_exists('mb_strimwidth')) { function mb_strimwidth($s, $start, $width, $marker = '', $enc = null) { $s = (string) $s; return strlen($s) - $start > $width ? rtrim(substr($s, $start, $width)) . $marker : substr($s, $start); } }

if (!function_exists('tl_esc')) {
    function tl_esc($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('tl_date')) {
    function tl_date($s, $withTime = false) {
        if (empty($s)) return '&mdash;';
        $t = strtotime($s);
        if ($t === false) return tl_esc($s);
        return date($withTime ? 'M j, Y &middot; g:i A' : 'M j, Y', $t);
    }
}
if (!function_exists('tl_initials')) {
    function tl_initials($name) {
        $parts = preg_split('/\s+/', trim((string) $name));
        if (!$parts || $parts[0] === '') return 'T';
        $a = mb_substr($parts[0], 0, 1);
        $b = count($parts) > 1 ? mb_substr($parts[count($parts) - 1], 0, 1) : '';
        return mb_strtoupper($a . $b);
    }
}
if (!function_exists('tl_logo_src')) {
    /* Resolve an uploaded logo filename to a URL, falling back to the placeholder SVG.
       $base is the relative path back to the project root ('../' inside a dashboard). */
    function tl_logo_src($logo, $base = '../') {
        if (!empty($logo)) return $base . 'uploads/logos/' . rawurlencode($logo);
        return $base . 'img/logo-placeholder.svg';
    }
}
if (!function_exists('tl_badge')) {
    /* Renders a status pill using the real DB status string. */
    function tl_badge($status, $label = null) {
        $s = strtolower(trim((string) $status));
        if ($s === '') $s = 'neutral';
        $label = $label !== null ? $label : ucfirst($s);
        return '<span class="tl-badge tl-badge--' . tl_esc($s) . '"><span class="tl-badge__dot"></span>' . tl_esc($label) . '</span>';
    }
}
if (!function_exists('tl_dash_nav')) {
    function tl_dash_nav($role) {
        switch ($role) {
            case 'student':
                return [
                    ['index',         'index.php',          'fa-th-large',            'Dashboard'],
                    ['profile',       'profile.php',        'fa-id-badge',            'My Profile'],
                    ['requests',      'requests.php',       'fa-paper-plane',         'Applications'],
                    ['opportunities', 'opportunities.php',  'fa-compass',             'Opportunities'],
                    ['companies',     'companies.php',      'fa-building',            'Training Entities'],
                    ['upload_report', 'upload_report.php',  'fa-file-alt',            'Reports'],
                    ['schedule',      'schedule.php',       'fa-calendar-check',      'Supervisor Visits'],
                    ['ratings',       'ratings.php',        'fa-star',                'Feedback'],
                    ['notifications', 'notifications.php',  'fa-bell',                'Notifications'],
                ];
            case 'academic_supervisor':
                return [
                    ['index',    'index.php',    'fa-th-large',       'Dashboard'],
                    ['students', 'students.php', 'fa-user-graduate', 'My Students'],
                    ['visits',   'visits.php',   'fa-calendar-check', 'Supervision Visits'],
                ];
            case 'training_supervisor':
                return [
                    ['index',               'index.php',               'fa-th-large',   'Dashboard'],
                    ['opportunities',       'opportunities.php',       'fa-briefcase',  'Opportunities'],
                    ['applications',        'applications.php',        'fa-inbox',      'Applicants'],
                    ['student_performance', 'student_performance.php', 'fa-chart-line', 'Trainees'],
                    ['visits',              'visits.php',              'fa-calendar-check', 'Supervisor Visits'],
                    ['profile',             'profile.php',             'fa-building',   'Company Profile'],
                ];
            case 'university_admin':
                return [
                    ['index',                     'index.php',                     'fa-th-large',   'Dashboard'],
                    ['students',                  'students.php',                  'fa-user-graduate', 'Students'],
                    ['companies',                 'companies.php',                 'fa-building',   'Training Entities'],
                    ['student_tracking',          'student_tracking.php',          'fa-route',      'Training Tracking'],
                    ['student_synchronization',   'student_synchronization.php',   'fa-sync',       'Synchronization'],
                    ['statistics_reports',        'statistics_reports.php',        'fa-chart-pie',  'Reports & Analytics'],
                    ['view_ratings',             'view_ratings.php',             'fa-star',       'Entity Ratings'],
                ];
        }
        return [];
    }
}

if (!function_exists('tl_dash_head')) {
    /**
     * $o keys:
     *   role     (string, required)  one of the four dashboard roles
     *   active   (string)            nav key to highlight (defaults to current file basename w/o .php)
     *   title    (string)            <title> + topbar title
     *   heading  (string)            optional <h1> for an in-content page header block
     *   subtitle (string)            optional text under the heading
     *   crumb    (string)            optional small uppercase eyebrow above heading
     *   actions  (string HTML)       optional buttons rendered on the right of the page header
     *   head_extra (string HTML)     optional extra <link>/<style> for <head>
     *   pdo      (PDO)               optional, enables the live notification dropdown
     */
    function tl_dash_head(array $o) {
        $role    = $o['role'] ?? '';
        $base    = '../';
        $current = basename($_SERVER['PHP_SELF'] ?? '');
        $active  = $o['active'] ?? preg_replace('/\.php$/', '', $current);
        $nav     = tl_dash_nav($role);
        if (empty($o['title'])) {
            $o['title'] = 'Dashboard';
            foreach ($nav as $it) { if ($it[0] === $active) { $o['title'] = $it[3]; break; } }
        }
        $title   = $o['title'];
        $name    = $_SESSION['full_name'] ?? 'TrainLink User';
        $roleLabel = [
            'student' => 'Student', 'academic_supervisor' => 'Academic Supervisor',
            'training_supervisor' => 'Training Entity', 'university_admin' => 'University Training Unit',
        ][$role] ?? 'Member';

        /* ---- live notifications (safe/optional) ---- */
        $notifs = []; $unread = 0;
        if (!empty($o['pdo']) && isset($_SESSION['user_id'])) {
            try {
                $st = $o['pdo']->prepare("SELECT title, message, link, is_read, created_at
                                          FROM notifications WHERE user_id = ?
                                          ORDER BY created_at DESC LIMIT 8");
                $st->execute([$_SESSION['user_id']]);
                $notifs = $st->fetchAll();
                $st2 = $o['pdo']->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
                $st2->execute([$_SESSION['user_id']]);
                $unread = (int) $st2->fetchColumn();
            } catch (Exception $e) { $notifs = []; $unread = 0; }
        }
        ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title><?php echo tl_esc($title); ?> &middot; TrainLink</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#1C4A64">
    <link href="<?php echo $base; ?>img/favicon.ico" rel="icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <link href="<?php echo $base; ?>css/style.css" rel="stylesheet">
    <link href="<?php echo $base; ?>css/trainlink-ui.css" rel="stylesheet">
    <?php echo $o['head_extra'] ?? ''; ?>
</head>
<body class="tl-page tl-dash-body">
<script>
    document.documentElement.className += ' tl-js';
    window.addEventListener('load', function () {
        setTimeout(function () {
            if (window.__tlUILoaded) return;
            document.querySelectorAll('[data-tl-reveal]').forEach(function (el) { el.classList.add('is-visible'); });
        }, 2000);
    });
</script>

<div class="tl-dash">
    <aside class="tl-sidebar" id="tlSidebar">
        <a class="tl-sidebar__brand" href="<?php echo $base; ?>index.php">
            <img src="<?php echo $base; ?>img/logo.png" alt="TrainLink">
        </a>
        <div class="tl-sidebar__role"><?php echo tl_esc($roleLabel); ?></div>
        <nav class="tl-sidebar__nav" aria-label="Dashboard">
            <?php foreach ($nav as $item): ?>
                <a class="tl-sidebar__link <?php echo $active === $item[0] ? 'is-active' : ''; ?>"
                   href="<?php echo tl_esc($item[1]); ?>"
                   <?php echo $active === $item[0] ? 'aria-current="page"' : ''; ?>>
                    <i class="fa <?php echo $item[2]; ?>" aria-hidden="true"></i>
                    <span><?php echo tl_esc($item[3]); ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="tl-sidebar__foot">
            <span class="tl-sidebar__avatar"><?php echo tl_esc(tl_initials($name)); ?></span>
            <span class="tl-sidebar__who">
                <strong><?php echo tl_esc($name); ?></strong>
                <span><?php echo tl_esc($roleLabel); ?></span>
            </span>
            <form action="<?php echo $base; ?>logout.php" method="post" data-tl-confirm="Log out of TrainLink?">
                <button class="tl-sidebar__logout" type="submit" title="Log out" aria-label="Log out">
                    <i class="fa fa-sign-out-alt" aria-hidden="true"></i>
                </button>
            </form>
        </div>
    </aside>

    <div class="tl-dash__main">
        <header class="tl-topbar">
            <button class="tl-topbar__toggle" type="button" data-tl-sidebar-toggle
                    aria-label="Toggle navigation" aria-expanded="false" aria-controls="tlSidebar">
                <i class="fa fa-bars" aria-hidden="true"></i>
            </button>
            <span class="tl-topbar__title"><?php echo tl_esc($o['heading'] ?? $title); ?></span>
            <span class="tl-topbar__spacer"></span>

            <div style="position:relative;">
                <button class="tl-topbar__action" type="button" data-tl-notif-toggle
                        aria-label="Notifications" aria-expanded="false" aria-haspopup="true">
                    <i class="fa fa-bell" aria-hidden="true"></i>
                    <?php if ($unread > 0): ?><span class="tl-topbar__badge"><?php echo $unread > 9 ? '9+' : $unread; ?></span><?php endif; ?>
                </button>
                <div class="tl-notif" role="menu" aria-label="Notifications">
                    <div class="tl-notif__head">
                        <strong>Notifications</strong>
                        <?php if ($unread > 0): ?><span class="tl-text-muted" style="font-size:.8rem;"><?php echo $unread; ?> unread</span><?php endif; ?>
                    </div>
                    <div class="tl-notif__list">
                        <?php if (empty($notifs)): ?>
                            <div class="tl-notif__empty">
                                <i class="fa fa-bell-slash" aria-hidden="true"></i>
                                You're all caught up.
                            </div>
                        <?php else: foreach ($notifs as $n):
                            $ml = strtolower($n['title'] . ' ' . $n['message']);
                            $cls = 'tl-notif__ic';
                            $ic = 'fa-info';
                            if (strpos($ml, 'accept') !== false || strpos($ml, 'approv') !== false) { $cls .= ' is-ok'; $ic = 'fa-check'; }
                            elseif (strpos($ml, 'reject') !== false || strpos($ml, 'declin') !== false) { $cls .= ' is-no'; $ic = 'fa-times'; }
                            $href = !empty($n['link']) ? tl_esc($n['link']) : '#';
                        ?>
                            <a class="tl-notif__item <?php echo $n['is_read'] ? '' : 'is-unread'; ?>" href="<?php echo $href; ?>">
                                <span class="<?php echo $cls; ?>"><i class="fa <?php echo $ic; ?>" aria-hidden="true"></i></span>
                                <span class="tl-notif__body">
                                    <strong><?php echo tl_esc($n['title']); ?></strong>
                                    <p><?php echo tl_esc(mb_strimwidth($n['message'], 0, 110, '…')); ?></p>
                                    <span class="tl-notif__time"><?php echo tl_date($n['created_at'], true); ?></span>
                                </span>
                            </a>
                        <?php endforeach; endif; ?>
                    </div>
                    <?php if ($role === 'student'): ?>
                        <div class="tl-notif__foot"><a class="tl-link" href="notifications.php">View all notifications</a></div>
                    <?php endif; ?>
                </div>
            </div>

            <span class="tl-topbar__user">
                <span class="tl-sidebar__avatar"><?php echo tl_esc(tl_initials($name)); ?></span>
                <span><?php echo tl_esc($name); ?></span>
            </span>
        </header>

        <main class="tl-dash__content">
            <?php if (!empty($o['heading'])): ?>
                <div class="tl-dash-head" data-tl-reveal>
                    <div>
                        <?php if (!empty($o['crumb'])): ?><div class="tl-dash-head__crumb"><?php echo tl_esc($o['crumb']); ?></div><?php endif; ?>
                        <h1><?php echo tl_esc($o['heading']); ?></h1>
                        <?php if (!empty($o['subtitle'])): ?><p><?php echo tl_esc($o['subtitle']); ?></p><?php endif; ?>
                    </div>
                    <?php if (!empty($o['actions'])): ?><div class="tl-dash-head__actions"><?php echo $o['actions']; ?></div><?php endif; ?>
                </div>
            <?php endif; ?>
<?php
    } /* tl_dash_head */
}

if (!function_exists('tl_dash_foot')) {
    /** $o keys: foot_extra (string HTML injected before </body>, e.g. page <script>) */
    function tl_dash_foot(array $o = []) {
        $base = '../';
        ?>
        </main>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo $base; ?>js/main.js"></script>
<script src="<?php echo $base; ?>js/trainlink-ui.js"></script>
<?php echo $o['foot_extra'] ?? ''; ?>
</body>
</html>
<?php
    } /* tl_dash_foot */
}
