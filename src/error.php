<?php
/**
 * Friendly error page for TrainLink.
 *
 * This file is NOT wired up as the server's error handler automatically —
 * PHP alone can't do that. To have your web server actually send visitors
 * here on a 404 or 500, add a rule for it in your hosting control panel or
 * .htaccess, e.g. (Apache):
 *   ErrorDocument 404 /error.php?code=404
 *   ErrorDocument 500 /error.php?code=500
 */
session_start();

$code = isset($_GET['code']) && in_array($_GET['code'], ['404', '403', '500'], true) ? $_GET['code'] : '404';

$copy = [
    '404' => [
        'title' => 'Page Not Found',
        'message' => "The page you're looking for doesn't exist or may have moved.",
    ],
    '403' => [
        'title' => 'Access Denied',
        'message' => "You don't have permission to view this page.",
    ],
    '500' => [
        'title' => 'Something Went Wrong',
        'message' => 'An unexpected error occurred on our end. Please try again shortly.',
    ],
][$code];

include 'includes/header.php';
?>

    <div class="container-fluid py-5" style="margin-top: 60px; margin-bottom: 60px;">
        <div class="container py-5 text-center">
            <div class="empty-state" style="max-width: 480px; margin: 0 auto;">
                <div class="empty-icon" style="width: 96px; height: 96px; font-size: 40px;">
                    <i class="fa fa-exclamation-triangle"></i>
                </div>
                <h1 class="display-4 mb-2" style="font-family: 'Jost', sans-serif;"><?php echo htmlspecialchars($code); ?></h1>
                <h5><?php echo htmlspecialchars($copy['title']); ?></h5>
                <p class="mb-4"><?php echo htmlspecialchars($copy['message']); ?></p>
                <a href="index.php" class="btn btn-primary px-4"><i class="fa fa-home mr-2"></i>Back to Home</a>
            </div>
        </div>
    </div>

<?php include 'includes/footer.php'; ?>
