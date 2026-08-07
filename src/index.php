<?php
session_start();
include 'database/db.php';
include 'includes/header.php';

// Prepare stats
// 1. Training Plans (hardcoded as in student index)
$plans_count = 50; 

// 2. Training Opportunities
$stmt = $pdo->query("SELECT COUNT(*) FROM opportunities o 
                    JOIN training_supervisors ts ON o.training_supervisor_id = ts.user_id 
                    JOIN users u ON ts.user_id = u.id 
                    WHERE o.status = 'open' AND ts.company_status = 'approved' AND u.status = 1");
$opps_count = $stmt->fetchColumn();

// 3. Partner Companies
$stmt = $pdo->query("SELECT COUNT(*) FROM training_supervisors ts 
                    JOIN users u ON ts.user_id = u.id 
                    WHERE ts.company_status = 'approved' AND u.status = 1");
$companies_count = $stmt->fetchColumn();

// 4. Enrolled Students
$stmt = $pdo->query("SELECT COUNT(*) FROM students");
$students_count = $stmt->fetchColumn();
?>

    <!-- Header Start -->
    <div class="jumbotron jumbotron-fluid position-relative overlay-bottom" style="margin-bottom: 90px">
        <div class="container text-center my-5 py-5">
            <h1 class="text-white mt-4 mb-4" style="font-family: cairo">Training Platform</h1>
            <h6 class="text-white" style="font-family: cairo;font-size: 22px">We are a university TrainLink unit
                offering training opportunities through Companies and private Companies for students at Jeddah
                University.</h6>
            <div class="mx-auto mb-5" style="width: 100%; max-width: 600px;">
                <form method="get" action="opportunities.php">
                    <div class="input-group">
                        <input type="text" name="query" required class="form-control border-light"
                            style="padding: 30px 25px;" placeholder="Search for any training opportunity">
                        <div class="input-group-append">
                            <button type="submit" class="btn btn-secondary px-4 px-lg-5">Search</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- Header End -->

    <!-- About Start -->
    <div class="container-fluid py-5">
        <div class="container py-5">
            <div class="row">
                <div class="col-lg-7">
                    <div class="section-title position-relative mb-4">
                        <h6 class="position-relative text-secondary text-uppercase pb-2"
                            style="font-family: cairo;text-align: right">About the Platform</h6>
                        <h1 class="display-4" style="font-family: cairo;text-align: right">Overview of Our TrainLink
                        </h1>
                    </div>
                    <p style="font-family: cairo;text-align: right;margin-top: 20px;">We are a university TrainLink unit
                        offering training opportunities through Companies and private Companies for students at Jeddah
                        University.</p>
                    <div class="row pt-3 mx-0" style="margin-top: 130px;">
                        <div class="col-3 px-0">
                            <div class="bg-success text-center p-4" style="height: 140px;">
                                <h1 class="text-white" data-toggle="counter-up"><?php echo $plans_count; ?></h1>
                                <h6 class="text-uppercase text-white" style="font-family: cairo">Training<span
                                        class="d-block">Plans</span></h6>
                            </div>
                        </div>
                        <div class="col-3 px-0">
                            <div class="bg-info text-center p-4" style="height: 140px;">
                                <h1 class="text-white" data-toggle="counter-up"><?php echo $opps_count; ?></h1>
                                <h6 class="text-uppercase text-white" style="font-family: cairo">Training<span
                                        class="d-block">Opportunities</span></h6>
                            </div>
                        </div>
                        <div class="col-3 px-0">
                            <div class="bg-secondary text-center p-4" style="height: 140px;">
                                <h1 class="text-white" data-toggle="counter-up"><?php echo $companies_count; ?></h1>
                                <h6 class="text-uppercase text-white" style="font-family: cairo">Companies or<span
                                        class="d-block">Private Companies</span></h6>
                            </div>
                        </div>
                        <div class="col-3 px-0">
                            <div class="bg-warning text-center p-4" style="height: 140px;">
                                <h1 class="text-white" data-toggle="counter-up"><?php echo $students_count; ?></h1>
                                <h6 class="text-uppercase text-white" style="font-family: cairo">Enrolled<span
                                        class="d-block">Students</span></h6>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-5 mb-5 mb-lg-0" style="min-height: 500px;">
                    <div class="position-relative h-100">
                        <img class="position-absolute w-100 h-100" src="img/logo.png">
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- About End -->

    <!-- Services Start -->
    <div class="container-fluid py-5">
        <div class="container py-5">
            <div class="section-title text-center position-relative mb-5">
                <h6 class="position-relative text-secondary text-uppercase pb-2" style="font-family: cairo">Our Services
                </h6>
                <h1 class="display-4" style="font-family: cairo">We Offer the Following Services</h1>
            </div>
            <div class="row">
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="service-item bg-light text-center p-4">
                        <i class="fa fa-3x fa-graduation-cap text-primary mb-4"></i>
                        <h4 class="mb-3" style="font-family: cairo">Student Training</h4>
                        <p style="font-family: cairo">Providing practical training opportunities for students to gain
                            real-world experience.</p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="service-item bg-light text-center p-4">
                        <i class="fa fa-3x fa-university text-primary mb-4"></i>
                        <h4 class="mb-3" style="font-family: cairo">Collaboration with Companies</h4>
                        <p style="font-family: cairo">Cooperating with government and private organizations for
                            internships and projects.</p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="service-item bg-light text-center p-4">
                        <i class="fa fa-3x fa-certificate text-primary mb-4"></i>
                        <h4 class="mb-3" style="font-family: cairo">Certificates & Accreditation</h4>
                        <p style="font-family: cairo">Providing certified completion certificates for students after
                            training programs.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Services End -->

<?php include 'includes/footer.php'; ?>
