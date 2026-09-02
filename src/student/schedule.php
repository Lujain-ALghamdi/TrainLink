<?php
$tl_title  = 'Supervisor Visits';
$tl_active = 'schedule';
$tl_head_extra = '<link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css" rel="stylesheet">';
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
    .calendar-container { background: var(--tl-surface); border: 1px solid var(--tl-border); border-radius: var(--tl-r); padding: 1.35rem; box-shadow: var(--tl-shadow-sm); margin-bottom: 1.5rem; }
    .calendar-container h4 { font-size: 1.05rem; }
    .visit-card { background: var(--tl-surface-2); border-left: 4px solid var(--tl-primary); border-radius: var(--tl-r-xs); padding: 1rem 1.1rem; margin-bottom: .9rem; }
    .visit-upcoming { border-left-color: var(--tl-success); }
    .visit-completed { border-left-color: var(--tl-muted); }
    .visit-cancelled { border-left-color: var(--tl-danger); }
    .supervisor-card { background: var(--tl-surface); border: 1px solid var(--tl-border); border-radius: var(--tl-r); padding: 1.35rem; box-shadow: var(--tl-shadow-sm); margin-bottom: 1.5rem; }
    .status-badge { padding: .3rem .7rem; border-radius: 999px; font-size: .74rem; font-weight: 700; }
    .status-upcoming { background: var(--tl-success-bg); color: #167a50; }
    .status-completed { background: var(--tl-surface-2); color: var(--tl-muted); }
    .fc-event { cursor: pointer; }
    .fc-toolbar-title { font-size: 1.15rem !important; }
    .fc .fc-button-primary { background: var(--tl-primary); border-color: var(--tl-primary); }
</style>

<div class="tl-dash-head" data-tl-reveal>
    <div>
        <div class="tl-dash-head__crumb">Student</div>
        <h1>Academic Supervisor Visits</h1>
        <p>Visits scheduled by your academic supervisor to your training site.</p>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="calendar-container">
            <div id="calendar"></div>
        </div>
        <div class="calendar-container">
            <h4 class="mb-3"><i class="fa fa-calendar-alt mr-2 text-primary"></i>Upcoming Visits</h4>
            <div id="upcomingVisits"></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="supervisor-card">
            <h5 class="mb-1"><?php echo htmlspecialchars($supervisor_name); ?></h5>
            <p class="text-muted mb-2">Academic Supervisor</p>
            <p class="mb-2"><i class="fa fa-envelope mr-2 text-primary"></i> <?php echo htmlspecialchars($supervisor_email); ?></p>
            <p class="mb-0"><i class="fa fa-phone mr-2 text-primary"></i> <?php echo htmlspecialchars($supervisor_phone); ?></p>
        </div>
        <div class="calendar-container">
            <h4 class="mb-3"><i class="fa fa-info-circle mr-2 text-primary"></i>Visit Guidelines</h4>
            <ul class="pl-3 mb-0" style="line-height:1.9;color:var(--tl-muted);">
                <li>Arrive 10 minutes early</li>
                <li>Bring your training reports</li>
                <li>Prepare questions in advance</li>
                <li>Dress professionally</li>
                <li>Notify if you cannot attend</li>
            </ul>
        </div>
    </div>
</div>

<?php
ob_start(); ?>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>
<script>
    const visits = <?php echo $visits_json; ?>;

    document.addEventListener('DOMContentLoaded', function () {
        const calendarEl = document.getElementById('calendar');
        const calendarEvents = visits.map(visit => ({
            id: visit.id,
            title: visit.title,
            start: visit.date,
            end: new Date(new Date(visit.date).getTime() + 60 * 60 * 1000).toISOString(),
            extendedProps: { supervisor: visit.supervisor, location: visit.location, status: visit.status, description: visit.description, duration: visit.duration },
            backgroundColor: getEventColor(visit.status),
            borderColor: getEventColor(visit.status),
            textColor: 'white'
        }));

        const calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth,timeGridWeek,timeGridDay' },
            events: calendarEvents,
            eventClick: function (info) { showVisitDetails(info.event); },
            height: 500,
            businessHours: { daysOfWeek: [0, 1, 2, 3, 4], startTime: '08:00', endTime: '17:00' }
        });
        calendar.render();
        loadUpcomingVisits();
    });

    function getEventColor(status) {
        switch (status) {
            case 'upcoming': return '#1f9d69';
            case 'completed': return '#647885';
            case 'cancelled': return '#d64550';
            default: return '#3d87b5';
        }
    }
    function getStatusBadge(status) {
        switch (status) {
            case 'upcoming': return '<span class="status-badge status-upcoming">Upcoming</span>';
            case 'completed': return '<span class="status-badge status-completed">Completed</span>';
            case 'cancelled': return '<span class="status-badge" style="background:#fbe9ea;color:#a3313b;">Cancelled</span>';
            default: return '';
        }
    }
    function loadUpcomingVisits() {
        const c = document.getElementById('upcomingVisits');
        const up = visits.filter(v => v.status === 'upcoming');
        if (up.length === 0) {
            c.innerHTML = '<div class="text-center py-4"><i class="fa fa-calendar-times fa-2x text-muted mb-3"></i><p class="mb-0">No upcoming visits scheduled</p></div>';
            return;
        }
        let html = '';
        up.forEach(visit => {
            const date = new Date(visit.date);
            const fd = date.toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
            const ft = date.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
            html += `
            <div class="visit-card visit-upcoming">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <h6 class="mb-0">${visit.title}</h6>${getStatusBadge(visit.status)}
                </div>
                <p class="mb-1"><i class="fa fa-calendar-alt mr-2"></i>${fd}</p>
                <p class="mb-1"><i class="fa fa-clock mr-2"></i>${ft} (${visit.duration})</p>
                <p class="mb-2"><i class="fa fa-map-marker-alt mr-2"></i>${visit.location}</p>
                <button onclick="viewVisitDetails(${visit.id})" class="btn btn-outline-primary btn-sm">View Details</button>
            </div>`;
        });
        c.innerHTML = html;
    }
    function showVisitDetails(event) {
        const visit = visits.find(v => v.id === parseInt(event.id));
        if (!visit) return;
        const date = new Date(visit.date);
        const fd = date.toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
        const ft = date.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
        const modalHtml = `
        <div class="modal fade" id="visitModal" tabindex="-1" role="dialog">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content">
                    <div class="modal-header"><h5 class="modal-title">${visit.title}</h5>
                        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
                    <div class="modal-body">
                        <div class="mb-3">${getStatusBadge(visit.status)}</div>
                        <p><strong>Supervisor:</strong> ${visit.supervisor}</p>
                        <p><strong>Date:</strong> ${fd}</p>
                        <p><strong>Time:</strong> ${ft}</p>
                        <p><strong>Duration:</strong> ${visit.duration}</p>
                        <p><strong>Location:</strong> ${visit.location}</p>
                        <p><strong>Notes:</strong> ${visit.description}</p>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button></div>
                </div>
            </div>
        </div>`;
        const ex = document.getElementById('visitModal'); if (ex) ex.remove();
        document.body.insertAdjacentHTML('beforeend', modalHtml);
        $('#visitModal').modal('show');
    }
    function viewVisitDetails(id) {
        const visit = visits.find(v => v.id === id);
        if (visit) showVisitDetails({ id: visit.id.toString() });
    }
</script>
<?php
$tl_foot_extra = ob_get_clean();
include 'includes/footer.php';
