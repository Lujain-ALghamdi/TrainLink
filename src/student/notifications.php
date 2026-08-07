<?php
include 'includes/header.php';

// Mark all as read if requested
if (isset($_GET['mark_read'])) {
    $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?")->execute([$user_id]);
    header("Location: notifications.php");
    exit();
}

// Fetch notifications
$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$notifications_db = $stmt->fetchAll();

$notifications = [];
foreach ($notifications_db as $noti) {
    // Basic heuristics to match the mock data look based on words
    $type = 'general';
    $msg_lower = strtolower($noti['message'] . ' ' . $noti['title']);
    if (strpos($msg_lower, 'accept') !== false || strpos($msg_lower, 'approv') !== false) {
        $type = 'accepted';
    } elseif (strpos($msg_lower, 'reject') !== false || strpos($msg_lower, 'declin') !== false) {
        $type = 'rejected';
    }
    
    $notifications[] = [
        'id' => $noti['id'],
        'type' => $type,
        'title' => $noti['title'],
        'message' => $noti['message'],
        'time' => (new DateTime($noti['created_at']))->format('M j, Y g:i A'),
        'read' => (bool)$noti['is_read']
    ];
}
$notifications_json = json_encode($notifications);

// Mark as read after fetching
$pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0")->execute([$user_id]);
?>

<style>
/* CSS from HTML */
body, * { direction: ltr !important; text-align: left !important; }
.notification-card { transition: all 0.3s ease; border-left: 5px solid transparent; }
.notification-card:hover { transform: translateY(-2px); box-shadow: 0 .5rem 1rem rgba(0, 0, 0, .15) !important; }
.notification-card.accepted { border-left-color: #28a745; background-color: #f8fff9; }
.notification-card.rejected { border-left-color: #dc3545; background-color: #fdf8f8; }
.notification-card.general { border-left-color: #007bff; background-color: #f8f9ff; }
.notification-icon { width: 50px; height: 50px; display: flex; align-items: center; justify-content: center; border-radius: 50%; font-size: 20px; }
.bg-accepted { background-color: #d4edda; color: #155724; }
.bg-rejected { background-color: #f8d7da; color: #721c24; }
.bg-general { background-color: #cce5ff; color: #004085; }
</style>

    <!-- Header Start -->
    <div class="jumbotron jumbotron-fluid page-header position-relative overlay-bottom" style="margin-bottom: 90px;">
        <div class="container text-center py-5">
            <h1 class="text-white display-1">Notifications</h1>
            <div class="d-inline-flex text-white mb-5">
                <p class="m-0 text-uppercase"><a class="text-white" href="index.php">Home</a></p>
                <i class="fa fa-angle-double-right pt-1 px-3"></i>
                <p class="m-0 text-uppercase">Notifications</p>
            </div>
        </div>
    </div>
    <!-- Header End -->

    <!-- Notifications List Start -->
    <div class="container-fluid py-5">
        <div class="container pt-5 pb-3">
            <div class="text-center mb-5">
                <h5 class="text-primary text-uppercase mb-3" style="letter-spacing: 5px;">Your Notifications</h5>
            </div>

            <div class="row justify-content-center">
                <div class="col-lg-8" id="notifications-container">
                    <!-- Notifications will be injected here by JS -->
                </div>
            </div>

            <!-- Empty State Template (Hidden by default) -->
            <div id="empty-state" class="text-center d-none">
                <i class="fa fa-bell-slash fa-5x text-muted mb-4"></i>
                <h4>No Notifications</h4>
                <p class="text-muted">You're all caught up! Check back later for updates.</p>
                <a href="requests.php" class="btn btn-primary mt-3">View My Requests</a>
            </div>

        </div>
    </div>
    <!-- Notifications List End -->

<?php include 'includes/footer.php'; ?>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const container = document.getElementById('notifications-container');
            const emptyState = document.getElementById('empty-state');

            const notifications = <?php echo $notifications_json; ?>;

            if (notifications.length === 0) {
                container.classList.add('d-none');
                emptyState.classList.remove('d-none');
            } else {
                notifications.forEach(notification => {
                    const isAccepted = notification.type === 'accepted';
                    const isRejected = notification.type === 'rejected';
                    
                    let iconClass = 'fa-info';
                    let bgClass = 'bg-general';
                    let cardClass = 'general';

                    if (isAccepted) {
                        iconClass = 'fa-check';
                        bgClass = 'bg-accepted';
                        cardClass = 'accepted';
                    } else if (isRejected) {
                        iconClass = 'fa-times';
                        bgClass = 'bg-rejected';
                        cardClass = 'rejected';
                    }

                    const card = document.createElement('div');
                    card.className = `card shadow-sm mb-4 notification-card ${cardClass}`;
                    card.innerHTML = `
                        <div class="card-body">
                            <div class="d-flex align-items-start">
                                <div class="notification-icon ${bgClass} mr-4 rounded-circle flex-shrink-0">
                                    <i class="fa ${iconClass}"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <h5 class="mb-0 ${isAccepted ? 'text-success' : (isRejected ? 'text-danger' : 'text-primary')}">${notification.title}</h5>
                                        <small class="text-muted"><i class="far fa-clock mr-1"></i>${notification.time}</small>
                                    </div>
                                    <p class="text-muted mb-0">${notification.message}</p>
                                </div>
                            </div>
                        </div>
                    `;
                    container.appendChild(card);
                });
            }
        });
    </script>
