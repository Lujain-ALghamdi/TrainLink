<?php
include 'includes/header.php';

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

    <!-- Calendar CSS (page-specific library, not part of the shared theme) -->
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css" rel="stylesheet">

    <style>
        .calendar-container {
            background: var(--surface, #fff);
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }

        .visit-card {
            background: var(--surface-alt, #f8f9fa);
            border-left: 4px solid #1C4A64;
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

    <!-- Header Start -->
    <div class="jumbotron jumbotron-fluid page-header position-relative overlay-bottom" style="margin-bottom: 90px;">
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
                    <div class="stat-card mb-4">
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

    <!-- Calendar JS (page-specific library, loaded before the shared footer scripts) -->
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>

    <script>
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
                default: return '#1C4A64';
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
                container.innerHTML = '<div class="empty-state"><div class="empty-icon"><i class="fa fa-calendar-alt"></i></div><h5>No scheduled visits</h5><p>Visits scheduled by your academic supervisor will appear here.</p></div>';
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

<?php include 'includes/footer.php'; ?>
