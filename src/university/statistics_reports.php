<?php
$page_title = "Reports & Analytics - University Admin";
$tl_active  = 'statistics_reports';
include 'includes/header.php';

try {
    $university_id = $_SESSION['university_id'];

    // 1. Top 5 Rated Companies (Filtered by University)
    $stmt = $pdo->prepare("SELECT ts.company_name, AVG(r.score) as avg_score
                            FROM reports r
                            JOIN opportunities o ON r.opportunity_id = o.id
                            JOIN training_supervisors ts ON o.training_supervisor_id = ts.user_id
                            JOIN students s ON r.student_id = s.user_id
                            WHERE r.score IS NOT NULL AND s.university_id = ?
                            GROUP BY ts.user_id
                            ORDER BY avg_score DESC
                            LIMIT 5");
    $stmt->execute([$university_id]);
    $top_companies = $stmt->fetchAll();

    // 2. Bottom 5 Rated Companies (Filtered by University)
    $stmt = $pdo->prepare("SELECT ts.company_name, AVG(r.score) as avg_score
                            FROM reports r
                            JOIN opportunities o ON r.opportunity_id = o.id
                            JOIN training_supervisors ts ON o.training_supervisor_id = ts.user_id
                            JOIN students s ON r.student_id = s.user_id
                            WHERE r.score IS NOT NULL AND s.university_id = ?
                            GROUP BY ts.user_id
                            ORDER BY avg_score ASC
                            LIMIT 5");
    $stmt->execute([$university_id]);
    $bottom_companies = $stmt->fetchAll();

    // 3. Student Evaluation Summary (Filtered by University)
    $stmt = $pdo->prepare("SELECT 
                                SUM(CASE WHEN score >= 90 THEN 1 ELSE 0 END) as excellent,
                                SUM(CASE WHEN score >= 75 AND score < 90 THEN 1 ELSE 0 END) as good,
                                SUM(CASE WHEN score >= 60 AND score < 75 THEN 1 ELSE 0 END) as average,
                                SUM(CASE WHEN score < 60 THEN 1 ELSE 0 END) as below_average,
                                COUNT(*) as total
                            FROM reports r
                            JOIN students s ON r.student_id = s.user_id
                            WHERE r.type = 'final' AND r.score IS NOT NULL AND s.university_id = ?");
    $stmt->execute([$university_id]);
    $eval_summary = $stmt->fetch();
    
    $total = $eval_summary['total'] ?: 1; // Avoid division by zero
    $pct_excellent = round(($eval_summary['excellent'] / $total) * 100);
    $pct_good = round(($eval_summary['good'] / $total) * 100);
    $pct_avg = round(($eval_summary['average'] / $total) * 100);
    $pct_below = round(($eval_summary['below_average'] / $total) * 100);

    // 4. Most Requested Entities (Filtered by University)
    $stmt = $pdo->prepare("SELECT ts.company_name, COUNT(a.id) as request_count
                            FROM applications a
                            JOIN opportunities o ON a.opportunity_id = o.id
                            JOIN training_supervisors ts ON o.training_supervisor_id = ts.user_id
                            JOIN students s ON a.student_id = s.user_id
                            WHERE s.university_id = ?
                            GROUP BY ts.user_id
                            ORDER BY request_count DESC
                            LIMIT 5");
    $stmt->execute([$university_id]);
    $most_requested = $stmt->fetchAll();

} catch (Exception $e) {
    $error = "Some analytics could not be loaded right now.";
}
$top_companies    = $top_companies    ?? [];
$bottom_companies = $bottom_companies ?? [];
$most_requested   = $most_requested   ?? [];
$pct_excellent = $pct_excellent ?? 0;
$pct_good      = $pct_good      ?? 0;
$pct_avg       = $pct_avg       ?? 0;
$pct_below     = $pct_below     ?? 0;

// Headline figures for this university (real data)
try {
    $uid = $_SESSION['university_id'];
    $sc_total = $pdo->prepare("SELECT COUNT(*) FROM students WHERE university_id = ?"); $sc_total->execute([$uid]); $sc_total = (int) $sc_total->fetchColumn();
    $sc_active = $pdo->prepare("SELECT COUNT(DISTINCT a.student_id) FROM applications a JOIN students s ON a.student_id = s.user_id WHERE s.university_id = ? AND a.status = 'accepted'"); $sc_active->execute([$uid]); $sc_active = (int) $sc_active->fetchColumn();
    $sc_final = $pdo->prepare("SELECT COUNT(*) FROM reports r JOIN students s ON r.student_id = s.user_id WHERE s.university_id = ? AND r.type = 'final' AND r.status = 'evaluated'"); $sc_final->execute([$uid]); $sc_final = (int) $sc_final->fetchColumn();
    $sc_reports = $pdo->prepare("SELECT COUNT(*) FROM reports r JOIN students s ON r.student_id = s.user_id WHERE s.university_id = ?"); $sc_reports->execute([$uid]); $sc_reports = (int) $sc_reports->fetchColumn();
} catch (Exception $e) { $sc_total = $sc_active = $sc_final = $sc_reports = 0; }
?>

    <div class="tl-dash-head" data-tl-reveal>
        <div>
            <div class="tl-dash-head__crumb">University Training Unit</div>
            <h1>Reports &amp; Analytics</h1>
            <p>Outcomes and entity performance across your cooperative-training programme.</p>
        </div>
    </div>

    <div class="tl-metric-row">
        <div class="tl-metric" data-tl-reveal><div class="tl-metric__value"><?php echo $sc_total; ?></div><div class="tl-metric__label">Enrolled students</div></div>
        <div class="tl-metric" data-tl-reveal data-tl-delay="1"><div class="tl-metric__value"><?php echo $sc_active; ?></div><div class="tl-metric__label">In active training</div></div>
        <div class="tl-metric" data-tl-reveal data-tl-delay="2"><div class="tl-metric__value"><?php echo $sc_final; ?></div><div class="tl-metric__label">Completed &amp; evaluated</div></div>
        <div class="tl-metric" data-tl-reveal data-tl-delay="3"><div class="tl-metric__value"><?php echo $sc_reports; ?></div><div class="tl-metric__label">Reports on file</div></div>
    </div>

    <div class="container-fluid px-0">
        <div class="container-fluid px-0">
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <!-- Company Evaluation Section -->
            <div class="row mb-5">
                <div class="col-lg-6">
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-white border-0 pt-4">
                            <h5 class="font-weight-bold text-success"><i class="fa fa-trophy text-warning mr-2"></i> Top Rated Companies</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-borderless">
                                    <tbody>
                                        <?php if (empty($top_companies)): ?>
                                            <tr><td>No rating data available yet.</td></tr>
                                        <?php else: ?>
                                            <?php foreach ($top_companies as $index => $row): ?>
                                                <tr>
                                                    <th scope="row"><?php echo $index + 1; ?></th>
                                                    <td><?php echo htmlspecialchars($row['company_name']); ?></td>
                                                    <td class="text-right text-warning"><i class="fa fa-star"></i> <?php echo number_format($row['avg_score'], 1); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-white border-0 pt-4">
                            <h5 class="font-weight-bold text-danger"><i class="fa fa-exclamation-circle mr-2"></i> Low Rated Companies</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-borderless">
                                    <tbody>
                                        <?php if (empty($bottom_companies)): ?>
                                            <tr><td>No rating data available yet.</td></tr>
                                        <?php else: ?>
                                            <?php foreach ($bottom_companies as $index => $row): ?>
                                                <tr>
                                                    <th scope="row"><?php echo $index + 1; ?></th>
                                                    <td><?php echo htmlspecialchars($row['company_name']); ?></td>
                                                    <td class="text-right text-danger"><i class="fa fa-star"></i> <?php echo number_format($row['avg_score'], 1); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Student Evaluation & Most Requested -->
            <div class="row">
                <div class="col-lg-6">
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-white border-0 pt-4">
                            <h5 class="font-weight-bold"><i class="fa fa-user-graduate text-primary mr-2"></i> Student Evaluation Summary</h5>
                        </div>
                        <div class="card-body">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Excellent (90-100)</span>
                                <span class="font-weight-bold"><?php echo $pct_excellent; ?>%</span>
                            </div>
                            <div class="progress mb-4" style="height: 10px;">
                                <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo $pct_excellent; ?>%"></div>
                            </div>

                            <div class="d-flex justify-content-between mb-2">
                                <span>Good (75-89)</span>
                                <span class="font-weight-bold"><?php echo $pct_good; ?>%</span>
                            </div>
                            <div class="progress mb-4" style="height: 10px;">
                                <div class="progress-bar bg-primary" role="progressbar" style="width: <?php echo $pct_good; ?>%"></div>
                            </div>

                            <div class="d-flex justify-content-between mb-2">
                                <span>Average (60-74)</span>
                                <span class="font-weight-bold"><?php echo $pct_avg; ?>%</span>
                            </div>
                            <div class="progress mb-4" style="height: 10px;">
                                <div class="progress-bar bg-warning" role="progressbar" style="width: <?php echo $pct_avg; ?>%"></div>
                            </div>

                            <div class="d-flex justify-content-between mb-2">
                                <span>Below Average (<60)</span>
                                <span class="font-weight-bold"><?php echo $pct_below; ?>%</span>
                            </div>
                            <div class="progress" style="height: 10px;">
                                <div class="progress-bar bg-danger" role="progressbar" style="width: <?php echo $pct_below; ?>%"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-white border-0 pt-4">
                            <h5 class="font-weight-bold"><i class="fa fa-fire text-danger mr-2"></i> Most Requested Entities</h5>
                        </div>
                        <div class="card-body">
                            <ul class="list-group list-group-flush">
                                <?php if (empty($most_requested)): ?>
                                    <li class="list-group-item">No application data available yet.</li>
                                <?php else: ?>
                                    <?php foreach ($most_requested as $row): ?>
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            <?php echo htmlspecialchars($row['company_name']); ?>
                                            <span class="badge badge-primary badge-pill" style="width: auto; padding: 10px 15px;"><?php echo $row['request_count']; ?> Requests</span>
                                        </li>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
    <!-- Content End -->

<?php include 'includes/footer.php'; ?>
