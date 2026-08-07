<?php
session_start();
include 'includes/header.php';
?>

    <!-- Header Start -->
    <div class="jumbotron jumbotron-fluid page-header position-relative overlay-bottom" style="margin-bottom: 90px;"
        dir="rtl">
        <div class="container text-center py-5">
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
                <div class="col-lg-7">
                    <div class="section-title position-relative mb-4">
                        <h6 class="position-relative text-secondary text-uppercase pb-2"
                            style="font-family: cairo;text-align: right">About Platform</h6>
                        <h1 class="display-4" style="font-family: cairo;text-align: right">Overview of Our Training
                            Platform</h1>
                    </div>
                    <p style="font-family: cairo;text-align: right">We are an educational platform that trains students
                        at
                        Jeddah University by selecting government or private entities where they receive TrainLink
                        under the supervision of the university.</p>
                    <div class="row pt-3 mx-0" style="margin-top: 130px;">
                        <div class="col-3 px-0">
                            <div class="bg-success text-center p-4" style="height: 140px;">
                                <h1 class="text-white" data-toggle="counter-up">45</h1>
                                <h6 class="text-uppercase text-white" style="font-family: cairo">Training<span
                                        class="d-block">Plans</span></h6>
                            </div>
                        </div>
                        <div class="col-3 px-0">
                            <div class="bg-info text-center p-4" style="height: 140px;">
                                <h1 class="text-white" data-toggle="counter-up">128</h1>
                                <h6 class="text-uppercase text-white" style="font-family: cairo">Training<span
                                        class="d-block">Opportunities</span></h6>
                            </div>
                        </div>
                        <div class="col-3 px-0">
                            <div class="bg-secondary text-center p-4" style="height: 140px;">
                                <h1 class="text-white" data-toggle="counter-up">32</h1>
                                <h6 class="text-uppercase text-white" style="font-family: cairo">Government &<span
                                        class="d-block">Private Entities</span></h6>
                            </div>
                        </div>
                        <div class="col-3 px-0">
                            <div class="bg-warning text-center p-4" style="height: 140px;">
                                <h1 class="text-white" data-toggle="counter-up">867</h1>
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

    <!-- Feature Start -->
    <div class="container-fluid bg-image" style="margin: 90px 0;">
        <div class="container">
            <div class="row">
                <div class="col-lg-7 my-5 pt-5 pb-lg-5" dir="rtl">
                    <div class="section-title position-relative mb-4">
                        <h6 class="position-relative text-secondary text-uppercase pb-2" style="text-align: right">Why
                            Choose Us?</h6>
                        <h1 class="display-4" style="text-align: right">Our TrainLink Achieves Multiple Goals
                            through Jeddah University:</h1>
                    </div>
                    <p class="mb-4 pb-2" style="text-align: right">We are a platform that presents training entities to
                        students for TrainLink through Jeddah University and allows them to submit reports.</p>
                    <div class="d-flex mb-3" style="text-align: right">
                        <div class="btn-icon bg-secondary mr-4">
                            <i class="fa fa-2x fa fa-building text-white"></i>
                        </div>
                        <div class="mt-n1" style="margin-right: 10px">
                            <h4>Training Entities</h4>
                            <p>We provide students with training entities through Jeddah University.</p>
                        </div>
                    </div>
                    <div class="d-flex mb-3" style="text-align: right">
                        <div class="btn-icon bg-primary mr-4">
                            <i class="fa fa-2x fa-graduation-cap text-white"></i>
                        </div>
                        <div class="mt-n1" style="margin-right: 10px">
                            <h4>Training Opportunities</h4>
                            <p>We provide students with training opportunities through supervised training entities
                                under
                                Jeddah University.</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-5" style="min-height: 500px;">
                    <div class="position-relative h-100">
                        <img class="position-absolute w-100 h-100" src="img/jaddah.jpg" style="object-fit: cover;">
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Feature End -->

<?php include 'includes/footer.php'; ?>
