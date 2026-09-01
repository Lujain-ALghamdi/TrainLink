<?php
include 'includes/header.php';

// Fetch student's academic supervisor
$stmt = $pdo->prepare("
    SELECT u.full_name, u.email, u.phone, a.department, a.office_location, s.academic_supervisor_id
    FROM students s
    LEFT JOIN users u ON s.academic_supervisor_id = u.id
    LEFT JOIN academic_supervisors a ON u.id = a.user_id
    WHERE s.user_id = ?
");
$stmt->execute([$user_id]);
$supervisor_info = $stmt->fetch();

$supervisor_name = $supervisor_info['full_name'] ?? 'Not Assigned';
$supervisor_email = $supervisor_info['email'] ?? 'N/A';
$supervisor_phone = $supervisor_info['phone'] ?? 'N/A';
$supervisor_id = $supervisor_info['academic_supervisor_id'];

// Get all training supervisors for this student's accepted opportunities
$stmt = $pdo->prepare("
    SELECT o.training_supervisor_id 
    FROM applications a 
    JOIN opportunities o ON a.opportunity_id = o.id 
    WHERE a.student_id = ? AND a.status = 'accepted'
");
$stmt->execute([$user_id]);
$ts_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);

$visits_data = [];
if ($supervisor_id && count($ts_ids) > 0) {
    $in = str_repeat('?,', count($ts_ids) - 1) . '?';
    $params = array_merge([$supervisor_id], $ts_ids);
    
    $v_stmt = $pdo->prepare("
        SELECT v.*, u.full_name as supervisor 
        FROM visits v 
        JOIN users u ON v.academic_supervisor_id = u.id 
        WHERE v.academic_supervisor_id = ? AND v.training_supervisor_id IN ($in)
    ");
    $v_stmt->execute($params);
    $visits = $v_stmt->fetchAll();
    
    foreach ($visits as $v) {
        $visits_data[] = [
            'id' => $v['id'],
            'title' => 'Supervisor Visit',
            'supervisor' => $v['supervisor'],
            'date' => $v['scheduled_date'],
            'duration' => '60 minutes',
            'location' => 'Training Site',
            'status' => $v['status'],
            'description' => $v['notes'] ?? 'Scheduled visit'
        ];
    }
}
$visits_json = json_encode($visits_data);
?>

<style>
/* Calendar specific styles from original html */
.calendar-container { background: white; border-radius: 10px; padding: 20px; box-shadow: 0 2px 15px rgba(0, 0, 0, 0.1); margin-bottom: 30px; }
.visit-card { background: #f8f9fa; border-left: 4px solid #2563EB; border-radius: 8px; padding: 15px; margin-bottom: 15px; }
.visit-upcoming { border-left-color: #28a745; }
.visit-completed { border-left-color: #6c757d; }
.visit-cancelled { border-left-color: #dc3545; }
.supervisor-card { background: white; border-radius: 8px; padding: 15px; text-align: center; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1); margin-bottom: 15px; }
.supervisor-avatar { width: 80px; height: 80px; border-radius: 50%; object-fit: cover; margin-bottom: 10px; }
.status-badge { padding: 5px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; }
.status-upcoming { background: #d4edda; color: #155724; }
.status-completed { background: #e2e3e5; color: #383d41; }
.fc-event { cursor: pointer; }
.fc-toolbar-title { font-size: 1.5rem !important; }
.upload-report-btn { background: #2563EB; border-color: #2563EB; color: white; padding: 10px 20px; font-weight: bold; }
.upload-report-btn:hover { background: #153524; border-color: #153524; color: white; }
</style>
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css" rel="stylesheet">


    <!-- Header Start -->
    <div class="jumbotron jumbotron-fluid page-header position-relative overlay-bottom" style="margin-bottom: 90px;">
        <div class="container text-center py-5">
            <h1 class="text-white display-1">Supervisor Schedule</h1>
            <div class="d-inline-flex text-white mb-5">
                <p class="m-0 text-uppercase"><a class="text-white" href="index.php">Home</a></p>
                <i class="fa fa-angle-double-right pt-1 px-3"></i>
                <p class="m-0 text-uppercase">Schedule</p>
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
                            <p class="text-muted">View scheduled visits from your academic supervisor</p>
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
                            <i class="fa fa-calendar-alt mr-2 text-primary"></i>Upcoming Visits
                        </h4>
                        <div id="upcomingVisits">
                            <!-- Visits will be loaded here -->
                        </div>
                    </div>
                </div>

                <!-- Right Column - Supervisor Info & Guidelines -->
                <div class="col-lg-4">
                    <!-- Supervisor Information -->
                    <div class="supervisor-card">
                        <h5 class="mb-1"><?php echo htmlspecialchars($supervisor_name); ?></h5>
                        <p class="text-muted mb-2">Academic Supervisor</p>
                        <p class="mb-2"><i class="fa fa-envelope mr-2 text-primary"></i> <?php echo htmlspecialchars($supervisor_email); ?></p>
                        <p class="mb-3"><i class="fa fa-phone mr-2 text-primary"></i> <?php echo htmlspecialchars($supervisor_phone); ?></p>
                    </div>

                    <!-- Visit Guidelines -->
                    <div class="calendar-container">
                        <h4 class="mb-3">
                            <i class="fa fa-info-circle mr-2 text-primary"></i>Visit Guidelines
                        </h4>
                        <ul class="pl-3 mb-0">
                            <li class="mb-2">Arrive 10 minutes early</li>
                            <li class="mb-2">Bring your training reports</li>
                            <li class="mb-2">Prepare questions in advance</li>
                            <li class="mb-2">Dress professionally</li>
                            <li>Notify if you cannot attend</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Schedule Content End -->

<?php include 'includes/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>
<script>
    // Server data injections
    const visits = <?php echo $visits_json; ?>;

    // Initialize calendar
    document.addEventListener('DOMContentLoaded', function () {
        const calendarEl = document.getElementById('calendar');

        // Prepare calendar events
        const calendarEvents = visits.map(visit => ({
            id: visit.id,
            title: visit.title,
            start: visit.date,
            end: new Date(new Date(visit.date).getTime() + 60 * 60 * 1000).toISOString(),
            extendedProps: {
                supervisor: visit.supervisor,
                location: visit.location,
                status: visit.status,
                description: visit.description,
                duration: visit.duration
            },
            backgroundColor: getEventColor(visit.status),
            borderColor: getEventColor(visit.status),
            textColor: 'white'
        }));

        const calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek,timeGridDay'
            },
            events: calendarEvents,
            eventClick: function (info) {
                showVisitDetails(info.event);
            },
            height: 500,
            businessHours: {
                daysOfWeek: [0, 1, 2, 3, 4], // Sunday - Thursday
                startTime: '08:00',
                endTime: '17:00'
            }
        });

        calendar.render();

        // Load upcoming visits
        loadUpcomingVisits();
    });

    function getEventColor(status) {
        switch (status) {
            case 'upcoming': return '#28a745';
            case 'completed': return '#6c757d';
            case 'cancelled': return '#dc3545';
            default: return '#007bff';
        }
    }

    function getStatusBadge(status) {
        switch (status) {
            case 'upcoming': return '<span class="status-badge status-upcoming">Upcoming</span>';
            case 'completed': return '<span class="status-badge status-completed">Completed</span>';
            case 'cancelled': return '<span class="status-badge bg-danger text-white">Cancelled</span>';
            default: return '';
        }
    }

    function loadUpcomingVisits() {
        const upcomingVisitsContainer = document.getElementById('upcomingVisits');
        const upcomingVisits = visits.filter(v => v.status === 'upcoming');

        if (upcomingVisits.length === 0) {
            upcomingVisitsContainer.innerHTML = `
            <div class="text-center py-4">
                <i class="fa fa-calendar-times fa-2x text-muted mb-3"></i>
                <p class="mb-0">No upcoming visits scheduled</p>
            </div>
        `;
            return;
        }

        let html = '';
        upcomingVisits.forEach(visit => {
            const date = new Date(visit.date);
            const formattedDate = date.toLocaleDateString('en-US', {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            });
            const formattedTime = date.toLocaleTimeString('en-US', {
                hour: '2-digit',
                minute: '2-digit'
            });

            html += `
            <div class="visit-card visit-upcoming">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <h6 class="mb-0">${visit.title}</h6>
                    ${getStatusBadge(visit.status)}
                </div>
                <p class="mb-1"><i class="fa fa-calendar-alt mr-2"></i>${formattedDate}</p>
                <p class="mb-1"><i class="fa fa-clock mr-2"></i>${formattedTime} (${visit.duration})</p>
                <p class="mb-2"><i class="fa fa-map-marker-alt mr-2"></i>${visit.location}</p>
                <button onclick="viewVisitDetails(${visit.id})" class="btn btn-outline-primary btn-sm">
                    View Details
                </button>
            </div>
        `;
        });

        upcomingVisitsContainer.innerHTML = html;
    }

    function showVisitDetails(event) {
        const visit = visits.find(v => v.id === parseInt(event.id));
        if (visit) {
            const date = new Date(visit.date);
            const formattedDate = date.toLocaleDateString('en-US', {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            });
            const formattedTime = date.toLocaleTimeString('en-US', {
                hour: '2-digit',
                minute: '2-digit'
            });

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
                            <div class="mb-3">
                                ${getStatusBadge(visit.status)}
                            </div>
                            <p><strong>Supervisor:</strong> ${visit.supervisor}</p>
                            <p><strong>Date:</strong> ${formattedDate}</p>
                            <p><strong>Time:</strong> ${formattedTime}</p>
                            <p><strong>Duration:</strong> ${visit.duration}</p>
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

            // Remove existing modal if any
            const existingModal = document.getElementById('visitModal');
            if (existingModal) existingModal.remove();

            // Add new modal
            document.body.insertAdjacentHTML('beforeend', modalHtml);
            $('#visitModal').modal('show');
        }
    }

    function viewVisitDetails(id) {
        const visit = visits.find(v => v.id === id);
        if (visit) showVisitDetails({ id: visit.id.toString() });
    }
</script>
