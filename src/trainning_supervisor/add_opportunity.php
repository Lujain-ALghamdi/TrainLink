<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'training_supervisor') {
    header("Location: ../signin.php");
    exit();
}
include '../database/db.php';
$supervisor_id = $_SESSION['user_id'];

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    $title = $_POST['title'];
    $desc = $_POST['desc'];
    $target = $_POST['target'];
    $outcomes = $_POST['outcomes'];
    $from_date = $_POST['from_date'];
    $to_date = $_POST['to_date'];
    $req = $_POST['req'];

    if (empty($title) || empty($desc) || empty($target) || empty($outcomes) || empty($from_date) || empty($to_date) || empty($req)) {
        $message = "Please fill all required fields.";
        $messageType = "danger";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO opportunities (training_supervisor_id, title, description, requirements, goals, learning_outcomes, start_date, end_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$supervisor_id, $title, $desc, $req, $target, $outcomes, $from_date, $to_date]);

            header("Location: opportunities.php?added=1");
            exit();
        } catch (PDOException $e) {
            $message = "Could not save the opportunity. Please review the dates and try again.";
            $messageType = "danger";
        }
    }
}

$tl_title  = 'New Opportunity';
$tl_active = 'opportunities';
include 'includes/header.php';
?>

<div class="tl-dash-head" data-tl-reveal>
    <div>
        <div class="tl-dash-head__crumb"><a href="opportunities.php" style="color:inherit;">Opportunities</a> / New</div>
        <h1>Publish a training opportunity</h1>
        <p>Students will be able to discover and apply to this placement.</p>
    </div>
    <div class="tl-dash-head__actions"><a href="opportunities.php" class="tl-btn tl-btn--ghost tl-btn--sm"><i class="fa fa-arrow-left" aria-hidden="true"></i> Back</a></div>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo tl_esc($messageType); ?>" role="alert" data-tl-toast data-type="<?php echo tl_esc($messageType); ?>"><?php echo tl_esc($message); ?></div>
<?php endif; ?>

<div class="tl-panel" data-tl-reveal style="max-width:760px;">
    <div class="tl-panel__head"><h2>Opportunity details</h2></div>
    <div class="tl-panel__body">
        <form method="post" action="add_opportunity.php">
            <div class="tl-field">
                <label class="tl-label" for="ao-title">Opportunity title <span class="tl-req">*</span></label>
                <input class="tl-input" id="ao-title" name="title" type="text" required placeholder="e.g. Backend Web Development Intern">
            </div>
            <div class="tl-field">
                <label class="tl-label" for="ao-desc">Specialization / field <span class="tl-req">*</span></label>
                <input class="tl-input" id="ao-desc" name="desc" type="text" required placeholder="e.g. Software Engineering">
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
                <div class="tl-field">
                    <label class="tl-label" for="ao-from">Start date <span class="tl-req">*</span></label>
                    <input class="tl-input" id="ao-from" name="from_date" type="date" required>
                </div>
                <div class="tl-field">
                    <label class="tl-label" for="ao-to">End date <span class="tl-req">*</span></label>
                    <input class="tl-input" id="ao-to" name="to_date" type="date" required>
                </div>
            </div>
            <div class="tl-field">
                <label class="tl-label" for="ao-target">Training goal <span class="tl-req">*</span></label>
                <textarea class="tl-textarea" id="ao-target" name="target" rows="3" required placeholder="What will the trainee work towards?"></textarea>
            </div>
            <div class="tl-field">
                <label class="tl-label" for="ao-outcomes">Learning outcomes <span class="tl-req">*</span></label>
                <textarea class="tl-textarea" id="ao-outcomes" name="outcomes" rows="3" required placeholder="One outcome per line"></textarea>
            </div>
            <div class="tl-field">
                <label class="tl-label" for="ao-req">Requirements <span class="tl-req">*</span></label>
                <textarea class="tl-textarea" id="ao-req" name="req" rows="3" required placeholder="One requirement per line"></textarea>
            </div>
            <button name="add" type="submit" class="tl-btn tl-btn--primary tl-btn--block">
                <i class="fa fa-check" aria-hidden="true"></i> Publish opportunity
            </button>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
