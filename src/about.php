<?php
session_start();
include 'database/db.php';

// Real, database-driven stats (previously hardcoded placeholder numbers)
$plans_count = $pdo->query("SELECT COUNT(*) FROM opportunities")->fetchColumn();
$opps_count = $pdo->query("
    SELECT COUNT(*) FROM opportunities o
    JOIN training_supervisors ts ON o.training_supervisor_id = ts.user_id
    JOIN users u ON ts.user_id = u.id
    WHERE o.status = 'open' AND ts.company_status = 'approved' AND u.status = 1
")->fetchColumn();
$companies_count = $pdo->query("
    SELECT COUNT(*) FROM training_supervisors ts
    JOIN users u ON ts.user_id = u.id
    WHERE ts.company_status = 'approved' AND u.status = 1
")->fetchColumn();
$students_count = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();

include 'includes/header.php';
?>

    <!-- Header Start -->
    <div class="jumbotron jumbotron-fluid hero-bg position-relative overlay-bottom" style="margin-bottom: 90px;">
        <div class="container text-center py-5" style="position: relative; z-index: 1;">
            <h1 class="text-white display-1">About Platform</h1>
            <div class="d-inline-flex text-white mb-5">
                <p class="m-0 text-uppercase"><a class="text-white" href="index.php">Home</a></p>
                <i class="fa fa-angle-double-right pt-1 px-3"></i>
                <p class="m-0 text-uppercase">About Platform</p>
            </div>

        </div>
    </div>
    <!-- Header End -->

    <!-- About Start -->
    <div class="container-fluid py-5">
        <div class="container py-5">
            <div class="row">
                <div class="col-lg-7 reveal">
                    <div class="section-title position-relative mb-4">
                        <h6 class="position-relative text-secondary text-uppercase pb-2"
                            style="font-family: cairo;">About Platform</h6>
                        <h1 class="display-4" style="font-family: cairo;">Overview of Our Training
                            Platform</h1>
                    </div>
                    <p style="font-family: cairo;">We are an educational platform that trains students
                        at
                        Jeddah University by selecting government or private entities where they receive TrainLink
                        under the supervision of the university.</p>
                    <div class="row pt-3 mx-0" style="margin-top: 60px;">
                        <div class="col-6 col-lg-3 px-2 mb-3">
                            <div class="stat-card">
                                <div class="stat-icon"><i class="fa fa-briefcase"></i></div>
                                <h1 class="stat-value" data-toggle="counter-up"><?php echo $plans_count; ?></h1>
                                <div class="stat-label">Training Plans</div>
                            </div>
                        </div>
                        <div class="col-6 col-lg-3 px-2 mb-3">
                            <div class="stat-card stat-card-accent">
                                <div class="stat-icon"><i class="fa fa-clipboard-list"></i></div>
                                <h1 class="stat-value" data-toggle="counter-up"><?php echo $opps_count; ?></h1>
                                <div class="stat-label">Opportunities</div>
                            </div>
                        </div>
                        <div class="col-6 col-lg-3 px-2 mb-3">
                            <div class="stat-card">
                                <div class="stat-icon"><i class="fa fa-building"></i></div>
                                <h1 class="stat-value" data-toggle="counter-up"><?php echo $companies_count; ?></h1>
                                <div class="stat-label">Govt &amp; Private Entities</div>
                            </div>
                        </div>
                        <div class="col-6 col-lg-3 px-2 mb-3">
                            <div class="stat-card stat-card-accent">
                                <div class="stat-icon"><i class="fa fa-user-graduate"></i></div>
                                <h1 class="stat-value" data-toggle="counter-up"><?php echo $students_count; ?></h1>
                                <div class="stat-label">Enrolled Students</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-5 mb-5 mb-lg-0 reveal" style="min-height: 400px;">
                    <div class="position-relative h-100" style="border-radius: var(--radius-lg, 20px); overflow: hidden;">
                        <img class="position-absolute w-100 h-100" src="img/logo.png" style="object-fit: contain; background: var(--surface-alt, #F1F6FA); padding: 40px;">
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- About End -->

    <!-- Feature Start -->
    <div class="container-fluid section-mesh" style="margin: 90px 0; padding: 0;">
        <div class="container" style="position: relative; z-index: 1;">
            <div class="row">
                <div class="col-lg-7 my-5 pt-5 pb-lg-5 reveal">
                    <div class="section-title position-relative mb-4">
                        <h6 class="position-relative text-secondary text-uppercase pb-2">Why
                            Choose Us?</h6>
                        <h1 class="display-4">Our TrainLink Achieves Multiple Goals
                            through Jeddah University:</h1>
                    </div>
                    <p class="mb-4 pb-2">We are a platform that presents training entities to
                        students for TrainLink through Jeddah University and allows them to submit reports.</p>
                    <div class="d-flex mb-3">
                        <div class="btn-icon bg-secondary mr-4">
                            <i class="fa fa-2x fa fa-building text-white"></i>
                        </div>
                        <div class="mt-n1">
                            <h4>Training Entities</h4>
                            <p>We provide students with training entities through Jeddah University.</p>
                        </div>
                    </div>
                    <div class="d-flex mb-3">
                        <div class="btn-icon bg-primary mr-4">
                            <i class="fa fa-2x fa-graduation-cap text-white"></i>
                        </div>
                        <div class="mt-n1">
                            <h4>Training Opportunities</h4>
                            <p>We provide students with training opportunities through supervised training entities
                                under
                                Jeddah University.</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-5 reveal" style="min-height: 500px;">
                    <div class="position-relative h-100" style="border-radius: var(--radius-lg, 20px); overflow: hidden;">
                        <img class="position-absolute w-100 h-100" src="img/jaddah.jpg" style="object-fit: cover;">
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Feature End -->

<?php include 'includes/footer.php'; ?>
