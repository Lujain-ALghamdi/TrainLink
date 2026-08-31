<?php
include 'includes/header.php';

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    $title = $_POST['title'];
    $desc = $_POST['desc'];
    $target = $_POST['target'];
    $outcomes = $_POST['outcomes'];
    $from_date = $_POST['from_date'];
    $to_date = $_POST['to_date'];
    // $duration = $_POST['duration'];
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
            $message = "Error: " . $e->getMessage();
            $messageType = "danger";
        }
    }
}
?>

    <div class="jumbotron jumbotron-fluid page-header position-relative overlay-bottom" style="margin-bottom: 90px;">
        <div class="container text-center py-5">
            <h1 class="text-white display-1">Add Opportunity</h1>
            <div class="d-inline-flex text-white mb-5">
                <p class="m-0 text-uppercase"><a class="text-white" href="../index.php">Home</a></p>
                <i class="fa fa-angle-double-right pt-1 px-3"></i>
                <p class="m-0 text-uppercase">Add New Opportunity</p>
            </div>
        </div>
    </div>
    <div class="container-fluid px-0 py-5">
        <div class="row justify-content-center bg-image mx-0 mb-5">
            <div class="col-lg-6 py-5">
                <div class="card p-5 my-5">
                    <h1 class="text-center mb-4">Add New Opportunity</h1>

                    <?php if ($message): ?>
                        <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
                            <?php echo $message; ?>
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="add_opportunity.php">
                        <div class="form-row">
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <label>Opportunity Title</label>
                                    <input name="title" type="text" class="form-control"
                                        placeholder="Opportunity Title" required>
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <label>Specialization</label>
                                    <input name="desc" type="text" class="form-control"
                                        placeholder="Specialization" required>
                                </div>
                            </div>

                            <div class="col-sm-12">
                                <div class="form-group">
                                    <label>Opportunity Goal</label>
                                    <textarea name="target" class="form-control" required
                                        placeholder="Opportunity Goal" style="height: 150px"></textarea>
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <label>Learning Outcomes</label>
                                    <textarea name="outcomes" class="form-control" required
                                        placeholder="Learning Outcomes" style="height: 150px"></textarea>
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <label>From</label>
                                    <input name="from_date" type="date" class="form-control" required
                                        placeholder="From">
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <label>To</label>
                                    <input name="to_date" type="date" class="form-control" required
                                        placeholder="To">
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <label>Duration (e.g. 3 months)</label>
                                    <input name="duration" type="text" class="form-control" required
                                        placeholder="Duration">
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <label>Requirements</label>
                                    <textarea name="req" class="form-control" required
                                        placeholder="Requirements" style="height: 150px"></textarea>
                                </div>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="col-sm-12">
                                <button name="add" class="btn btn-primary btn-block" type="submit">Add Opportunity</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

<?php include 'includes/footer.php'; ?>
