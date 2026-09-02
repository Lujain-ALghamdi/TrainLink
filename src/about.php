<?php
session_start();
include 'database/db.php';

/* Real figures for the About page (read-only counts). */
try {
    $opps_count     = $pdo->query("SELECT COUNT(*) FROM opportunities o JOIN training_supervisors ts ON o.training_supervisor_id = ts.user_id JOIN users u ON ts.user_id = u.id WHERE o.status = 'open' AND ts.company_status = 'approved' AND u.status = 1")->fetchColumn();
    $companies_count = $pdo->query("SELECT COUNT(*) FROM training_supervisors ts JOIN users u ON ts.user_id = u.id WHERE ts.company_status = 'approved' AND u.status = 1")->fetchColumn();
    $students_count  = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
    $apps_count      = $pdo->query("SELECT COUNT(*) FROM applications")->fetchColumn();
} catch (Exception $e) {
    $opps_count = $companies_count = $students_count = $apps_count = 0;
}

include 'includes/header.php';
?>

<section class="tl-pagehead">
    <span class="tl-blob tl-blob--accent tl-blob--anim" style="width:440px;height:440px;top:-220px;right:-120px;opacity:.3;"></span>
    <div class="tl-container">
        <h1>About TrainLink</h1>
        <p class="tl-pagehead__crumb"><a href="index.php">Home</a> <i class="fa fa-angle-right" aria-hidden="true"></i> About</p>
    </div>
</section>

<!-- Overview -->
<section class="tl-section tl-bg-mesh">
    <div class="tl-container">
        <div class="tl-hero__inner">
            <div data-tl-reveal>
                <span class="tl-eyebrow">The Platform</span>
                <h2 class="tl-h2 tl-mt-2">A single system for university cooperative training</h2>
                <p class="tl-lead tl-mt-2">TrainLink is operated by a university training unit to place students with
                    government and private training entities, then supervise that training end to end — attendance,
                    supervision visits, reports and final evaluation — all in one coordinated workflow.</p>
                <p class="tl-mt-2 tl-text-muted">It replaces disconnected spreadsheets, email threads and paper forms
                    with a shared source of truth for students, supervisors, entities and the university.</p>
                <a href="opportunities.php" class="tl-btn tl-btn--primary tl-mt-3">Explore opportunities <i class="fa fa-arrow-right tl-btn-arrow" aria-hidden="true"></i></a>
            </div>
            <div class="tl-media" data-tl-reveal data-tl-delay="2" style="aspect-ratio:4/3;">
                <img src="img/jaddah.jpg" alt="University campus in Jeddah" loading="lazy">
                <span class="tl-media__caption">University of Jeddah — training unit</span>
            </div>
        </div>
    </div>
</section>

<!-- Real numbers -->
<section class="tl-section tl-bg-mesh--deep tl-on-dark tl-section--tight">
    <div class="tl-container">
        <div class="tl-grid tl-grid--4">
            <div class="tl-stat tl-stat--on-dark" data-tl-reveal data-tl-delay="1">
                <div class="tl-stat__value"><span data-tl-count="<?php echo (int) $opps_count; ?>">0</span></div>
                <div class="tl-stat__label">Open opportunities</div>
            </div>
            <div class="tl-stat tl-stat--on-dark" data-tl-reveal data-tl-delay="2">
                <div class="tl-stat__value"><span data-tl-count="<?php echo (int) $companies_count; ?>">0</span></div>
                <div class="tl-stat__label">Training entities</div>
            </div>
            <div class="tl-stat tl-stat--on-dark" data-tl-reveal data-tl-delay="3">
                <div class="tl-stat__value"><span data-tl-count="<?php echo (int) $students_count; ?>">0</span></div>
                <div class="tl-stat__label">Registered students</div>
            </div>
            <div class="tl-stat tl-stat--on-dark" data-tl-reveal data-tl-delay="4">
                <div class="tl-stat__value"><span data-tl-count="<?php echo (int) $apps_count; ?>">0</span></div>
                <div class="tl-stat__label">Applications submitted</div>
            </div>
        </div>
    </div>
</section>

<!-- What it delivers -->
<section class="tl-section tl-bg-sunken">
    <div class="tl-container">
        <div class="tl-section-head" data-tl-reveal>
            <span class="tl-eyebrow">Why Choose TrainLink</span>
            <h2 class="tl-h2">Built around how cooperative training actually runs</h2>
        </div>
        <div class="tl-grid tl-grid--3">
            <?php
            $points = [
                ['fa-building', 'Verified training entities', 'Only entities approved by the training unit can publish opportunities and host students.'],
                ['fa-route', 'A guided student journey', 'From profile and application to attendance, reports and results — one continuous track.'],
                ['fa-user-check', 'Real academic supervision', 'Supervisors are assigned students, schedule visits and record structured evaluations.'],
                ['fa-balance-scale', 'Consistent evaluation', 'Entities assess trainees against the same criteria, so the university gets comparable results.'],
                ['fa-bell', 'Nothing slips', 'Notifications reach the right person the moment an action is needed.'],
                ['fa-lock', 'Controlled access', 'Every role sees exactly what it should — students, supervisors, entities and admins.'],
            ];
            $i = 0;
            foreach ($points as $p): $i++; ?>
                <article class="tl-card tl-card--hover" data-tl-reveal data-tl-delay="<?php echo $i % 3 + 1; ?>">
                    <div class="tl-card__icon"><i class="fa <?php echo $p[0]; ?>" aria-hidden="true"></i></div>
                    <h3><?php echo $p[1]; ?></h3>
                    <p><?php echo $p[2]; ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- CTA -->
<section class="tl-section tl-bg-mesh">
    <div class="tl-container">
        <div class="tl-cta" data-tl-reveal>
            <h2>Bring your program onto TrainLink</h2>
            <p>Register a training entity, or sign in to manage students, opportunities and evaluations.</p>
            <div class="tl-cta__actions">
                <a href="signup.php" class="tl-btn tl-btn--on-dark tl-btn--lg">Register an Entity</a>
                <a href="contact.php" class="tl-btn tl-btn--on-dark-outline tl-btn--lg">Contact the training unit</a>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
