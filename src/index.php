<?php
session_start();
include 'database/db.php';

/* ---- Real platform statistics (no hardcoded values) ---------------------- */

// Applications submitted through the platform
$stmt = $pdo->query("SELECT COUNT(*) FROM applications");
$apps_count = $stmt->fetchColumn();

// Open training opportunities from approved, active entities
$stmt = $pdo->query("SELECT COUNT(*) FROM opportunities o
                    JOIN training_supervisors ts ON o.training_supervisor_id = ts.user_id
                    JOIN users u ON ts.user_id = u.id
                    WHERE o.status = 'open' AND ts.company_status = 'approved' AND u.status = 1");
$opps_count = $stmt->fetchColumn();

// Approved training entities
$stmt = $pdo->query("SELECT COUNT(*) FROM training_supervisors ts
                    JOIN users u ON ts.user_id = u.id
                    WHERE ts.company_status = 'approved' AND u.status = 1");
$companies_count = $stmt->fetchColumn();

// Registered students
$stmt = $pdo->query("SELECT COUNT(*) FROM students");
$students_count = $stmt->fetchColumn();

/* ---- A few real opportunities for the preview strip --------------------- */
$stmt = $pdo->query("SELECT o.id, o.title, o.start_date, o.end_date, ts.company_name, ts.location, ts.logo_path
                     FROM opportunities o
                     JOIN training_supervisors ts ON o.training_supervisor_id = ts.user_id
                     JOIN users u ON ts.user_id = u.id
                     WHERE o.status = 'open' AND ts.company_status = 'approved' AND u.status = 1
                     ORDER BY o.created_at DESC LIMIT 3");
$preview_opps = $stmt->fetchAll();

if (!function_exists('tl_logo_src')) {
    function tl_logo_src($logo, $prefix = '') {
        if (!empty($logo)) return $prefix . 'uploads/logos/' . rawurlencode($logo);
        return $prefix . 'img/logo-placeholder.svg';
    }
}

include 'includes/header.php';
?>

<!-- ============================ HERO ============================ -->
<header class="tl-hero">
    <span class="tl-blob tl-blob--accent tl-blob--anim" style="width:520px;height:520px;top:-180px;right:-120px;"></span>
    <span class="tl-blob tl-blob--primary tl-blob--anim" style="width:420px;height:420px;bottom:-220px;left:-140px;animation-delay:-6s;"></span>

    <div class="tl-container">
        <div class="tl-hero__inner">
            <div data-tl-reveal>
                <span class="tl-eyebrow tl-hero__eyebrow">University Cooperative Training</span>
                <h1>One platform where <span class="tl-hl">students</span>, universities &amp; <span class="tl-hl">training entities</span> connect.</h1>
                <p class="tl-lead">TrainLink coordinates the full cooperative-training journey — discovering opportunities,
                    applying, supervision visits, attendance, reports and final evaluation — for everyone involved.</p>

                <div class="tl-hero__actions">
                    <a href="opportunities.php" class="tl-btn tl-btn--primary tl-btn--lg">
                        Browse Opportunities <i class="fa fa-arrow-right tl-btn-arrow" aria-hidden="true"></i>
                    </a>
                    <a href="about.php" class="tl-btn tl-btn--outline tl-btn--lg">How it works</a>
                </div>

                <form class="tl-hero__search" method="get" action="opportunities.php" role="search">
                    <div class="tl-input-group">
                        <input type="text" name="query" class="tl-input" required
                               placeholder="Search by field, company or role…" aria-label="Search training opportunities">
                        <button type="submit" class="tl-btn tl-btn--primary">
                            <i class="fa fa-search" aria-hidden="true"></i><span class="d-none d-sm-inline">&nbsp;Search</span>
                        </button>
                    </div>
                </form>

                <div class="tl-hero__trust">
                    <span><i class="fa fa-shield-alt" aria-hidden="true"></i> University-supervised</span>
                    <span><i class="fa fa-file-signature" aria-hidden="true"></i> Structured evaluations</span>
                    <span><i class="fa fa-sync" aria-hidden="true"></i> Live progress tracking</span>
                </div>
            </div>

            <div class="tl-hero__visual" data-tl-reveal data-tl-delay="2">
                <div data-tl-tilt>
                    <?php include 'includes/network_svg.php'; ?>
                </div>
                <div class="tl-net-float tl-net-float--a"><i class="fa fa-check-circle" aria-hidden="true"></i> Application accepted</div>
                <div class="tl-net-float tl-net-float--b"><i class="fa fa-calendar-check" aria-hidden="true"></i> Supervisor visit scheduled</div>
            </div>
        </div>
    </div>
</header>

<!-- ===================== PLATFORM OVERVIEW ===================== -->
<section class="tl-section tl-bg-mesh">
    <div class="tl-container">
        <div class="tl-section-head" data-tl-reveal>
            <span class="tl-eyebrow">Platform Overview</span>
            <h2 class="tl-h2">Everything cooperative training needs, in one place</h2>
            <p class="tl-lead">Replace scattered spreadsheets, email threads and paperwork with a single coordinated system.</p>
        </div>

        <div class="tl-grid tl-grid--3">
            <?php
            $overview = [
                ['fa-compass', 'Opportunity discovery', 'Students browse and search verified training opportunities published by approved entities.'],
                ['fa-paper-plane', 'Applications &amp; matching', 'One-click applications with clear status — pending, interview, accepted or rejected.'],
                ['fa-user-check', 'Academic supervision', 'Academic supervisors track assigned students, schedule visits and log progress.'],
                ['fa-clipboard-list', 'Attendance &amp; reports', 'Weekly, midterm and final reports are submitted, scored and archived per student.'],
                ['fa-star-half-alt', 'Structured evaluation', 'Training entities evaluate trainees against consistent criteria the university receives.'],
                ['fa-bell', 'Notifications', 'Every stakeholder is notified the moment something needs their attention.'],
            ];
            $i = 0;
            foreach ($overview as $o): $i++; ?>
                <article class="tl-card tl-card--hover" data-tl-reveal data-tl-delay="<?php echo $i % 3 + 1; ?>">
                    <div class="tl-card__icon"><i class="fa <?php echo $o[0]; ?>" aria-hidden="true"></i></div>
                    <h3><?php echo $o[1]; ?></h3>
                    <p><?php echo $o[2]; ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ===================== WHO IT CONNECTS ====================== -->
<section class="tl-section tl-bg-sunken">
    <div class="tl-container">
        <div class="tl-section-head" data-tl-reveal>
            <span class="tl-eyebrow">Who TrainLink Connects</span>
            <h2 class="tl-h2">Five roles, one coordinated workflow</h2>
        </div>
        <div class="tl-grid tl-grid--3">
            <?php
            $roles = [
                ['fa-user-graduate', 'Students', 'Discover opportunities, apply, log attendance and submit training reports.'],
                ['fa-university', 'Universities', 'The training unit oversees students, entities, supervisors and outcomes.'],
                ['fa-chalkboard-teacher', 'Academic Supervisors', 'Monitor assigned students, run supervision visits and record evaluations.'],
                ['fa-building', 'Training Entities', 'Publish opportunities, review applications and host trainees.'],
                ['fa-user-tie', 'Training Supervisors', 'Guide trainees day-to-day and assess their on-site performance.'],
                ['fa-project-diagram', 'The Connection', 'Every action flows to the right people automatically, end to end.'],
            ];
            $i = 0;
            foreach ($roles as $r): $i++; ?>
                <article class="tl-card tl-card--hover" data-tl-reveal data-tl-delay="<?php echo $i % 3 + 1; ?>">
                    <div class="tl-card__icon"><i class="fa <?php echo $r[0]; ?>" aria-hidden="true"></i></div>
                    <h3><?php echo $r[1]; ?></h3>
                    <p><?php echo $r[2]; ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ===================== HOW IT WORKS ========================= -->
<section class="tl-section tl-bg-mesh">
    <div class="tl-container">
        <div class="tl-section-head" data-tl-reveal>
            <span class="tl-eyebrow">How TrainLink Works</span>
            <h2 class="tl-h2">From profile to final results</h2>
        </div>
        <div class="tl-timeline tl-narrow">
            <?php
            $steps = [
                ['Student builds a profile', 'Academic record, specialization and CV in one place.'],
                ['Discovers &amp; applies', 'Browses open opportunities and applies in a click.'],
                ['Entity reviews the application', 'Accept, move to interview, or decline — with status visible to the student.'],
                ['Training begins', 'The student starts on-site; attendance is recorded.'],
                ['Supervision &amp; reports', 'The academic supervisor visits; weekly and midterm reports are submitted and scored.'],
                ['Evaluation &amp; results', 'The training entity submits the final evaluation and the university receives the outcome.'],
            ];
            foreach ($steps as $n => $s): ?>
                <div class="tl-step" data-tl-reveal>
                    <div class="tl-step__num"><?php echo $n + 1; ?></div>
                    <div class="tl-step__body">
                        <h4><?php echo $s[0]; ?></h4>
                        <p><?php echo $s[1]; ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php if (!empty($preview_opps)): ?>
<!-- ===================== OPPORTUNITY PREVIEW ================== -->
<section class="tl-section tl-bg-sunken">
    <div class="tl-container">
        <div class="tl-flex tl-items-center" style="justify-content:space-between;flex-wrap:wrap;gap:1rem;margin-bottom:2rem;">
            <div data-tl-reveal>
                <span class="tl-eyebrow">Open Now</span>
                <h2 class="tl-h2" style="margin-top:.6rem;">Latest training opportunities</h2>
            </div>
            <a href="opportunities.php" class="tl-link" data-tl-reveal>View all <i class="fa fa-arrow-right" aria-hidden="true"></i></a>
        </div>
        <div class="tl-grid tl-grid--3">
            <?php foreach ($preview_opps as $op):
                $months = 0;
                if (!empty($op['start_date']) && !empty($op['end_date'])) {
                    $d = (new DateTime($op['start_date']))->diff(new DateTime($op['end_date']));
                    $months = $d->m + $d->y * 12;
                }
            ?>
                <article class="tl-opp" data-tl-reveal>
                    <div class="tl-opp__top">
                        <div class="tl-opp__brand">
                            <img src="<?php echo tl_logo_src($op['logo_path']); ?>" alt="" onerror="this.src='img/logo-placeholder.svg'">
                            <span><?php echo htmlspecialchars($op['company_name']); ?></span>
                        </div>
                        <h3 class="tl-opp__title"><?php echo htmlspecialchars($op['title']); ?></h3>
                    </div>
                    <div class="tl-opp__body">
                        <div class="tl-opp__row"><i class="fa fa-map-marker-alt" aria-hidden="true"></i><?php echo htmlspecialchars($op['location']); ?></div>
                        <div class="tl-opp__row"><i class="fa fa-clock" aria-hidden="true"></i><?php echo $months > 0 ? $months . ' months' : 'Flexible'; ?></div>
                        <div class="tl-opp__row"><i class="fa fa-calendar-alt" aria-hidden="true"></i><?php echo !empty($op['start_date']) ? date('M Y', strtotime($op['start_date'])) : 'TBA'; ?></div>
                        <div class="tl-opp__row"><span class="tl-badge tl-badge--open"><span class="tl-badge__dot"></span>Open</span></div>
                    </div>
                    <div class="tl-opp__foot">
                        <a href="opportunity_detail.php?id=<?php echo (int) $op['id']; ?>" class="tl-btn tl-btn--primary tl-btn--sm">View details</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ===================== STATISTICS (REAL) =================== -->
<section class="tl-section tl-bg-mesh--deep tl-on-dark">
    <span class="tl-blob tl-blob--accent tl-blob--anim" style="width:460px;height:460px;top:-160px;left:-120px;opacity:.35;"></span>
    <div class="tl-container">
        <div class="tl-section-head" data-tl-reveal>
            <span class="tl-eyebrow" style="color:var(--tl-accent-light);">By the Numbers</span>
            <h2 class="tl-h2" style="color:#fff;">Live platform activity</h2>
        </div>
        <div class="tl-grid tl-grid--4">
            <div class="tl-stat tl-stat--on-dark" data-tl-reveal data-tl-delay="1">
                <div class="tl-stat__icon"><i class="fa fa-briefcase" aria-hidden="true"></i></div>
                <div class="tl-stat__value"><span data-tl-count="<?php echo (int) $opps_count; ?>">0</span></div>
                <div class="tl-stat__label">Open opportunities</div>
                <div class="tl-stat__hint">Published by approved entities</div>
            </div>
            <div class="tl-stat tl-stat--on-dark" data-tl-reveal data-tl-delay="2">
                <div class="tl-stat__icon"><i class="fa fa-building" aria-hidden="true"></i></div>
                <div class="tl-stat__value"><span data-tl-count="<?php echo (int) $companies_count; ?>">0</span></div>
                <div class="tl-stat__label">Training entities</div>
                <div class="tl-stat__hint">Verified &amp; active</div>
            </div>
            <div class="tl-stat tl-stat--on-dark" data-tl-reveal data-tl-delay="3">
                <div class="tl-stat__icon"><i class="fa fa-user-graduate" aria-hidden="true"></i></div>
                <div class="tl-stat__value"><span data-tl-count="<?php echo (int) $students_count; ?>">0</span></div>
                <div class="tl-stat__label">Registered students</div>
                <div class="tl-stat__hint">Across participating programs</div>
            </div>
            <div class="tl-stat tl-stat--on-dark" data-tl-reveal data-tl-delay="4">
                <div class="tl-stat__icon"><i class="fa fa-paper-plane" aria-hidden="true"></i></div>
                <div class="tl-stat__value"><span data-tl-count="<?php echo (int) $apps_count; ?>">0</span></div>
                <div class="tl-stat__label">Applications submitted</div>
                <div class="tl-stat__hint">Tracked end to end</div>
            </div>
        </div>
    </div>
</section>

<!-- ===================== BENEFITS ============================ -->
<section class="tl-section tl-bg-sunken">
    <div class="tl-container">
        <div class="tl-section-head" data-tl-reveal>
            <span class="tl-eyebrow">Why TrainLink</span>
            <h2 class="tl-h2">Value for every side of the partnership</h2>
        </div>
        <div class="tl-grid tl-grid--3">
            <article class="tl-card" data-tl-reveal data-tl-delay="1">
                <div class="tl-card__icon"><i class="fa fa-user-graduate" aria-hidden="true"></i></div>
                <h3>For students</h3>
                <ul class="tl-mt-2" style="color:var(--tl-muted);padding-left:1.1rem;line-height:1.9;">
                    <li>Verified opportunities in one searchable place</li>
                    <li>Transparent application status</li>
                    <li>Attendance, reports and feedback in one record</li>
                </ul>
            </article>
            <article class="tl-card" data-tl-reveal data-tl-delay="2">
                <div class="tl-card__icon"><i class="fa fa-university" aria-hidden="true"></i></div>
                <h3>For universities</h3>
                <ul class="tl-mt-2" style="color:var(--tl-muted);padding-left:1.1rem;line-height:1.9;">
                    <li>One oversight view of students and entities</li>
                    <li>Consistent, comparable evaluations</li>
                    <li>Reports and analytics without manual collation</li>
                </ul>
            </article>
            <article class="tl-card" data-tl-reveal data-tl-delay="3">
                <div class="tl-card__icon"><i class="fa fa-building" aria-hidden="true"></i></div>
                <h3>For training entities</h3>
                <ul class="tl-mt-2" style="color:var(--tl-muted);padding-left:1.1rem;line-height:1.9;">
                    <li>Reach motivated, pre-screened students</li>
                    <li>Structured application and evaluation flow</li>
                    <li>Direct line to academic supervisors</li>
                </ul>
            </article>
        </div>
    </div>
</section>

<!-- ===================== CTA ================================= -->
<section class="tl-section tl-bg-mesh">
    <div class="tl-container">
        <div class="tl-cta" data-tl-reveal>
            <span class="tl-blob tl-blob--accent tl-blob--anim" style="width:360px;height:360px;top:-140px;right:-80px;opacity:.3;"></span>
            <h2>Ready to run cooperative training the modern way?</h2>
            <p>Register your training entity to publish opportunities, or sign in to pick up where your program left off.</p>
            <div class="tl-cta__actions">
                <a href="signup.php" class="tl-btn tl-btn--on-dark tl-btn--lg">Register an Entity <i class="fa fa-arrow-right tl-btn-arrow" aria-hidden="true"></i></a>
                <a href="opportunities.php" class="tl-btn tl-btn--on-dark-outline tl-btn--lg">Browse Opportunities</a>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
