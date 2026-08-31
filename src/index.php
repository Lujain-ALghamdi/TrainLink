<?php
session_start();
include 'includes/header.php';

// Prepare stats
// 1. Training Plans (Using total opportunities as a fallback or a fixed number)
$stmt = $pdo->query("SELECT COUNT(*) FROM opportunities");
$plans_count = $stmt->fetchColumn();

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
    <div class="jumbotron jumbotron-fluid hero-bg position-relative overlay-bottom" style="margin-bottom: 90px">
        <div class="container text-center my-5 py-5" style="position: relative; z-index: 1;">
            <h1 class="text-white mt-4 mb-4" style="font-family: cairo">Training Platform</h1>
            <h6 class="text-white" style="font-family: cairo;font-size: 22px">We are a university TrainLink unit
                offering training opportunities through companies and private partners for students at Jeddah
                University.</h6>
            <div class="mx-auto mb-5" style="width: 100%; max-width: 600px;">
                <form method="post" action="opportunities.php">
                    <div class="input-group">
                        <input type="text" name="query" required class="form-control border-light"
                            style="padding: 30px 25px;" placeholder="Search for any training opportunity">
                        <div class="input-group-append">
                            <button name="search" type="submit" class="btn btn-secondary px-4 px-lg-5">Search</button>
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
            <div class="row align-items-center">
                <div class="col-lg-7 reveal">
                    <div class="section-title position-relative mb-4">
                        <h6 class="position-relative text-secondary text-uppercase pb-2" style="font-family: cairo;">
                            About the Platform</h6>
                        <h1 class="display-4" style="font-family: cairo;">Overview of Our TrainLink
                        </h1>
                    </div>
                    <p style="font-family: cairo;margin-top: 20px;">We are a university TrainLink unit
                        offering training opportunities through companies and private partners for students at Jeddah
                        University.</p>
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
                                <div class="stat-label">Partner Companies</div>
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
                <div class="col-lg-5 mb-5 mb-lg-0 reveal">
                    <!-- Student / University / Company / Supervisor connection illustration -->
                    <svg viewBox="0 0 420 420" class="network-illustration" role="img" aria-label="Illustration of TrainLink connecting students, universities, training companies and academic supervisors">
                        <defs>
                            <linearGradient id="netBg" x1="0" y1="0" x2="1" y2="1">
                                <stop offset="0%" stop-color="#1C4A64"/>
                                <stop offset="100%" stop-color="#60A7D3"/>
                            </linearGradient>
                        </defs>
                        <rect x="0" y="0" width="420" height="420" rx="24" fill="url(#netBg)" opacity="0.06"/>

                        <!-- connecting lines -->
                        <g fill="none" stroke="#1C4A64" stroke-width="2" opacity="0.35">
                            <line class="link-line" x1="210" y1="210" x2="210" y2="70"/>
                            <line class="link-line" x1="210" y1="210" x2="350" y2="150"/>
                            <line class="link-line" x1="210" y1="210" x2="350" y2="290"/>
                            <line class="link-line" x1="210" y1="210" x2="70" y2="290"/>
                            <line class="link-line" x1="210" y1="210" x2="70" y2="150"/>
                        </g>

                        <!-- outer nodes -->
                        <g font-family="Jost, sans-serif" font-size="13" font-weight="600" fill="#1C4A64">
                            <circle class="node-dot" cx="210" cy="70" r="7" fill="#1C4A64"/>
                            <text x="210" y="48" text-anchor="middle">University</text>

                            <circle class="node-dot" cx="350" cy="150" r="7" fill="#60A7D3"/>
                            <text x="350" y="128" text-anchor="middle">Supervisor</text>

                            <circle class="node-dot" cx="350" cy="290" r="7" fill="#60A7D3"/>
                            <text x="350" y="318" text-anchor="middle">Company</text>

                            <circle class="node-dot" cx="70" cy="290" r="7" fill="#1C4A64"/>
                            <text x="70" y="318" text-anchor="middle">Student</text>

                            <circle class="node-dot" cx="70" cy="150" r="7" fill="#60A7D3"/>
                            <text x="70" y="128" text-anchor="middle">Reports</text>
                        </g>

                        <!-- center node: TrainLink -->
                        <circle cx="210" cy="210" r="46" fill="#1C4A64"/>
                        <circle cx="210" cy="210" r="46" fill="none" stroke="#60A7D3" stroke-width="3" opacity="0.6"/>
                        <text x="210" y="206" text-anchor="middle" fill="#fff" font-family="Jost, sans-serif" font-size="15" font-weight="700">TrainLink</text>
                        <text x="210" y="224" text-anchor="middle" fill="#ECF4FF" font-family="Open Sans, sans-serif" font-size="10">Connecting everyone</text>
                    </svg>
                </div>
            </div>
        </div>
    </div>
    <!-- About End -->

    <!-- Services Start -->
    <div class="container-fluid py-5 section-mesh">
        <div class="container py-5" style="position: relative; z-index: 1;">
            <div class="section-title text-center position-relative mb-5 reveal">
                <h6 class="position-relative text-secondary text-uppercase pb-2" style="font-family: cairo">Our Services
                </h6>
                <h1 class="display-4" style="font-family: cairo">We Offer the Following Services</h1>
            </div>
            <div class="row">
                <div class="col-lg-4 col-md-6 mb-4 reveal">
                    <div class="service-item text-center p-4 h-100">
                        <i class="fa fa-3x fa-graduation-cap text-primary mb-4"></i>
                        <h4 class="mb-3" style="font-family: cairo">Student Training</h4>
                        <p style="font-family: cairo">Providing practical training opportunities for students to gain
                            real-world experience.</p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6 mb-4 reveal">
                    <div class="service-item text-center p-4 h-100">
                        <i class="fa fa-3x fa-university text-primary mb-4"></i>
                        <h4 class="mb-3" style="font-family: cairo">Collaboration with Companies</h4>
                        <p style="font-family: cairo">Cooperating with government and private organizations for
                            internships and projects.</p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6 mb-4 reveal">
                    <div class="service-item text-center p-4 h-100">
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
