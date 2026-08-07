<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'training_supervisor') {
    header("Location: ../signin.php");
    exit();
}
include '../database/db.php';
$supervisor_id = $_SESSION['user_id'];

// Fetch Visits
$stmt = $pdo->prepare("
    SELECT v.id, v.scheduled_date as date, v.status, IFNULL(v.notes, 'No additional notes provided.') as description, 
           '60 minutes' as duration, 'Company Office' as location,
           u.full_name as supervisor, 
           CONCAT('Visit from ', u.full_name) as title
    FROM visits v
    JOIN users u ON v.academic_supervisor_id = u.id
    WHERE v.training_supervisor_id = ?
    ORDER BY v.scheduled_date ASC
");
$stmt->execute([$supervisor_id]);
$visits = $stmt->fetchAll();

$total_visits = count($visits);
$completed_visits = 0;
$upcoming_visits = 0;
foreach ($visits as $v) {
    if ($v['status'] === 'completed') $completed_visits++;
    if ($v['status'] === 'upcoming') $upcoming_visits++;
}

$visits_json = json_encode($visits);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>TrainLink</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="Free HTML Templates" name="keywords">
    <meta content="Free HTML Templates" name="description">

    <link href="img/favicon.ico" rel="icon">
    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@500;600;700&family=Open+Sans:wght@400;600&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@200&display=swap" rel="stylesheet">

    <!-- Calendar CSS -->
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css" rel="stylesheet">
    <link href="../css/owl.carousel.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
    
    <style>
        body, * {
            direction: ltr !important;
            text-align: left !important;
        }

        .calendar-container {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }

        .visit-card {
            background: #f8f9fa;
            border-left: 4px solid #1D4231;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
        }

        .visit-upcoming {
            border-left-color: #28a745;
        }

        .visit-completed {
            border-left-color: #6c757d;
        }

        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .status-upcoming {
            background: #d4edda;
            color: #155724;
        }

        .status-completed {
            background: #e2e3e5;
            color: #383d41;
        }

        .fc-event {
            cursor: pointer;
        }

        .fc-toolbar-title {
            font-size: 1.5rem !important;
        }
    </style>
</head>

<body>

    <!-- Navbar Start -->
    <div class="container-fluid p-0">
        <nav class="navbar navbar-expand-lg bg-white navbar-light py-3 py-lg-0 px-lg-5">
            <a href="../index.php" class="navbar-brand ml-lg-3">
                <h1 class="m-0 text-uppercase" style="font-family: cairo;color: #1D4231">TrainLink</h1>
            </a>
            <button type="button" class="navbar-toggler" data-toggle="collapse" data-target="#navbarCollapse">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse justify-content-between px-lg-3" id="navbarCollapse">
                <div class="navbar-nav mx-auto py-0">
                    <a href="profile.php" style="font-family: cairo" class="nav-item nav-link">Profile</a>
                    <a href="opportunities.php" style="font-family: cairo" class="nav-item nav-link">Manage Opportunities</a>
                    <a href="applications.php" style="font-family: cairo" class="nav-item nav-link">Student Requests</a>
                    <a href="student_performance.php" style="font-family: cairo" class="nav-item nav-link">Student Performance</a>
                    <a href="visits.php" style="font-family: cairo" class="nav-item nav-link active">Supervisor Visits</a>
                </div>
                <form action="../logout.php" method="post" onsubmit="return confirmLogout()">
                    <button type="submit" class="btn btn-primary py-2 px-4 d-none d-lg-block" style="font-family: 'Cairo'; padding: 10px 24px;">Logout</button>
                </form>
            </div>
        </nav>
    </div>
    <!-- Navbar End -->

    <!-- Header Start -->
    <div class="jumbotron jumbotron-fluid page-header position-relative overlay-bottom" style="margin-bottom: 90px;" dir="ltr">
        <div class="container text-center py-5">
            <h1 class="text-white display-1">Supervisor Visits</h1>
            <div class="d-inline-flex text-white mb-5">
                <p class="m-0 text-uppercase"><a class="text-white" href="../index.php">Home</a></p>
                <i class="fa fa-angle-double-right pt-1 px-3"></i>
                <p class="m-0 text-uppercase">Supervisor Visits</p>
            </div>
        </div>
    </div>
    <!-- Header End -->

    <!-- Schedule Content Start -->
    <div class="container-fluid py-5">
        <div class="container py-5">
            <!-- Page Header -->
            <div class="row mb-4">
                <div class="col-lg-12">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h2 class="mb-1">Academic Supervisor Visits</h2>
                            <p class="text-muted">Track all scheduled visits from university supervisors</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Left Column - Calendar -->
                <div class="col-lg-8">
                    <div class="calendar-container">
                        <div id="calendar"></div>
                    </div>

                    <!-- Upcoming Visits -->
                    <div class="calendar-container">
                        <h4 class="mb-3">
                            <i class="fa fa-calendar-alt mr-2 text-primary"></i>Scheduled Visits List
                        </h4>
                        <div id="upcomingVisits">
                            <!-- Visits will be loaded here -->
                        </div>
                    </div>
                </div>

                <!-- Right Column - Info & Guidelines -->
                <div class="col-lg-4">
                    <!-- Statistics Card -->
                    <div class="calendar-container bg-primary text-white">
                        <h4 class="text-white mb-3">Visit Stats</h4>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Total Scheduled:</span>
                            <span class="font-weight-bold"><?php echo $total_visits; ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Completed:</span>
                            <span class="font-weight-bold"><?php echo $completed_visits; ?></span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span>Pending:</span>
                            <span class="font-weight-bold"><?php echo $upcoming_visits; ?></span>
                        </div>
                    </div>

                    <!-- Visit Guidelines -->
                    <div class="calendar-container">
                        <h4 class="mb-3">
                            <i class="fa fa-info-circle mr-2 text-primary"></i>Supervisor Policy
                        </h4>
                        <ul class="pl-3 mb-0">
                            <li class="mb-2">Confirm availability via email</li>
                            <li class="mb-2">Keep performance records ready</li>
                            <li class="mb-2">Professionalism is mandatory</li>
                            <li>Late cancellations are discouraged</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Schedule Content End -->

    <!-- Footer Start -->
    <div class="container-fluid text-white-50 border-top py-4" style="border-color: rgba(256, 256, 256, .1) !important;background-color: #1C4A64">
        <div class="container">
            <div class="row">
                <div class="col-md-6 text-center text-md-left mb-3 mb-md-0">
                    <p class="m-0">All rights reserved &copy; <a class="text-white" href="#">TrainLink</a></p>
                </div>
            </div>
        </div>
    </div>
    <!-- Footer End -->

    <!-- Back to Top -->
    <a href="#" class="btn btn-lg btn-primary rounded-0 btn-lg-square back-to-top"><i class="fa fa-angle-double-up"></i></a>

    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/js/bootstrap.bundle.min.js"></script>
    <script src="../js/easing.min.js"></script>
    <script src="../js/waypoints.min.js"></script>
    <script src="../js/counterup.min.js"></script>
    <script src="../js/owl.carousel.min.js"></script>
    <script src="../js/main.js"></script>

    <script>
        function confirmLogout() {
            return confirm("Are you sure you want to logout?");
        }

        const visits = <?php echo $visits_json; ?>;

        document.addEventListener('DOMContentLoaded', function () {
            const calendarEl = document.getElementById('calendar');

            const calendarEvents = visits.map(visit => ({
                id: visit.id,
                title: visit.title,
                start: visit.date,
                backgroundColor: getEventColor(visit.status),
                borderColor: getEventColor(visit.status),
                textColor: 'white'
            }));

            const today = new Date();

            const calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                initialDate: today,
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek,timeGridDay'
                },
                events: calendarEvents,
                eventClick: function (info) {
                    showVisitDetails(info.event);
                },
                height: 500
            });

            calendar.render();
            loadUpcomingVisits();
        });

        function getEventColor(status) {
            switch (status) {
                case 'upcoming': return '#28a745';
                case 'completed': return '#6c757d';
                case 'cancelled': return '#dc3545';
                default: return '#1D4231';
            }
        }

        function getStatusBadge(status) {
            switch (status) {
                case 'upcoming': return '<span class="status-badge status-upcoming">Upcoming</span>';
                case 'completed': return '<span class="status-badge status-completed">Completed</span>';
                case 'cancelled': return '<span class="badge badge-danger">Cancelled</span>';
                default: return '';
            }
        }

        function loadUpcomingVisits() {
            const container = document.getElementById('upcomingVisits');
            let html = '';

            if (visits.length === 0) {
                container.innerHTML = '<p class="text-muted">No scheduled visits.</p>';
                return;
            }

            visits.forEach(visit => {
                const date = new Date(visit.date);
                const formattedDate = date.toLocaleDateString('en-US', {
                    weekday: 'long', year: 'numeric', month: 'long', day: 'numeric'
                });
                const formattedTime = date.toLocaleTimeString('en-US', {
                    hour: '2-digit', minute: '2-digit'
                });

                html += `
                <div class="visit-card ${visit.status === 'upcoming' ? 'visit-upcoming' : 'visit-completed'}">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h6 class="mb-0">${visit.title}</h6>
                        ${getStatusBadge(visit.status)}
                    </div>
                    <p class="mb-1"><i class="fa fa-user mr-2 text-primary"></i><strong>Supervisor:</strong> ${visit.supervisor}</p>
                    <p class="mb-1"><i class="fa fa-calendar-alt mr-2 text-primary"></i>${formattedDate}</p>
                    <p class="mb-1"><i class="fa fa-clock mr-2 text-primary"></i>${formattedTime} (${visit.duration})</p>
                    <p class="mb-2"><i class="fa fa-map-marker-alt mr-2 text-primary"></i>${visit.location}</p>
                    <button onclick="viewVisitDetails(${visit.id})" class="btn btn-outline-primary btn-sm">
                        View Details
                    </button>
                </div>
            `;
            });

            container.innerHTML = html;
        }

        function showVisitDetails(event) {
            const visit = visits.find(v => v.id == event.id);
            if (visit) {
                const date = new Date(visit.date);
                const modalHtml = `
                <div class="modal fade" id="visitModal" tabindex="-1" role="dialog">
                    <div class="modal-dialog modal-dialog-centered" role="document">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">${visit.title}</h5>
                                <button type="button" class="close" data-dismiss="modal">
                                    <span>&times;</span>
                                </button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">${getStatusBadge(visit.status)}</div>
                                <p><strong>Supervisor:</strong> ${visit.supervisor}</p>
                                <p><strong>Date:</strong> ${date.toLocaleDateString()}</p>
                                <p><strong>Time:</strong> ${date.toLocaleTimeString()}</p>
                                <p><strong>Location:</strong> ${visit.location}</p>
                                <p><strong>Description:</strong> ${visit.description}</p>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
                const existingModal = document.getElementById('visitModal');
                if (existingModal) existingModal.remove();
                document.body.insertAdjacentHTML('beforeend', modalHtml);
                $('#visitModal').modal('show');
            }
        }

        function viewVisitDetails(id) {
            showVisitDetails({ id: id.toString() });
        }
    </script>
</body>

</html>
