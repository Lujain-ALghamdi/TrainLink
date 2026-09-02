<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'training_supervisor') {
    header("Location: ../signin.php");
    exit();
}
include '../database/db.php';
$supervisor_id = $_SESSION['user_id'];

// Fetch Visits (read-only)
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

$tl_title  = 'Supervisor Visits';
$tl_active = 'visits';
$tl_head_extra = '<link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css" rel="stylesheet">';
include 'includes/header.php';
?>

<style>
    .calendar-container { background: var(--tl-surface); border: 1px solid var(--tl-border); border-radius: var(--tl-r); padding: 1.35rem; box-shadow: var(--tl-shadow-sm); margin-bottom: 1.5rem; }
    .visit-card { background: var(--tl-surface-2); border-left: 4px solid var(--tl-primary); border-radius: var(--tl-r-xs); padding: 1rem 1.1rem; margin-bottom: .9rem; }
    .visit-upcoming { border-left-color: var(--tl-success); }
    .visit-completed { border-left-color: var(--tl-muted); }
    .status-badge { padding: .3rem .7rem; border-radius: 999px; font-size: .72rem; font-weight: 700; }
    .status-upcoming { background: var(--tl-success-bg); color: #167a50; }
    .status-completed { background: var(--tl-surface-2); color: var(--tl-muted); }
    .fc-event { cursor: pointer; } .fc-toolbar-title { font-size: 1.15rem !important; }
    .fc .fc-button-primary { background: var(--tl-primary); border-color: var(--tl-primary); }
</style>

<div class="tl-dash-head" data-tl-reveal>
    <div>
        <div class="tl-dash-head__crumb">Training Entity</div>
        <h1>Academic Supervisor Visits</h1>
        <p>Visits scheduled by university academic supervisors to your site.</p>
    </div>
</div>

<div class="tl-metric-row">
    <div class="tl-metric" data-tl-reveal><div class="tl-metric__value"><?php echo $total_visits; ?></div><div class="tl-metric__label">Total scheduled</div></div>
    <div class="tl-metric" data-tl-reveal data-tl-delay="1"><div class="tl-metric__value"><?php echo $completed_visits; ?></div><div class="tl-metric__label">Completed</div></div>
    <div class="tl-metric" data-tl-reveal data-tl-delay="2"><div class="tl-metric__value"><?php echo $upcoming_visits; ?></div><div class="tl-metric__label">Upcoming</div></div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="calendar-container"><div id="calendar"></div></div>
        <div class="calendar-container">
            <h4 class="mb-3" style="font-size:1.05rem;"><i class="fa fa-calendar-alt mr-2 text-primary"></i>Scheduled visits</h4>
            <div id="upcomingVisits"></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="calendar-container">
            <h4 class="mb-3" style="font-size:1.05rem;"><i class="fa fa-info-circle mr-2 text-primary"></i>Supervisor policy</h4>
            <ul class="pl-3 mb-0" style="line-height:1.9;color:var(--tl-muted);">
                <li>Confirm availability by email</li>
                <li>Have trainee performance records ready</li>
                <li>Professional conduct is expected</li>
                <li>Avoid late cancellations</li>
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
        const events = visits.map(v => ({
            id: v.id, title: v.title, start: v.date,
            backgroundColor: getEventColor(v.status), borderColor: getEventColor(v.status), textColor: 'white'
        }));
        const calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth,timeGridWeek,timeGridDay' },
            events: events,
            eventClick: function (info) { showVisitDetails(info.event); },
            height: 500
        });
        calendar.render();
        loadUpcomingVisits();
    });
    function getEventColor(s) {
        switch (s) { case 'upcoming': return '#1f9d69'; case 'completed': return '#647885'; case 'cancelled': return '#d64550'; default: return '#1C4A64'; }
    }
    function getStatusBadge(s) {
        switch (s) {
            case 'upcoming': return '<span class="status-badge status-upcoming">Upcoming</span>';
            case 'completed': return '<span class="status-badge status-completed">Completed</span>';
            case 'cancelled': return '<span class="status-badge" style="background:#fbe9ea;color:#a3313b;">Cancelled</span>';
            default: return '';
        }
    }
    function loadUpcomingVisits() {
        const c = document.getElementById('upcomingVisits');
        if (!visits.length) { c.innerHTML = '<p class="text-muted">No scheduled visits.</p>'; return; }
        let html = '';
        visits.forEach(v => {
            const d = new Date(v.date);
            const fd = d.toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
            const ft = d.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
            html += `
            <div class="visit-card ${v.status === 'upcoming' ? 'visit-upcoming' : 'visit-completed'}">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <h6 class="mb-0">${v.title}</h6>${getStatusBadge(v.status)}
                </div>
                <p class="mb-1"><i class="fa fa-user mr-2 text-primary"></i><strong>Supervisor:</strong> ${v.supervisor}</p>
                <p class="mb-1"><i class="fa fa-calendar-alt mr-2 text-primary"></i>${fd}</p>
                <p class="mb-1"><i class="fa fa-clock mr-2 text-primary"></i>${ft} (${v.duration})</p>
                <p class="mb-2"><i class="fa fa-map-marker-alt mr-2 text-primary"></i>${v.location}</p>
                <button onclick="viewVisitDetails(${v.id})" class="btn btn-outline-primary btn-sm">View details</button>
            </div>`;
        });
        c.innerHTML = html;
    }
    function showVisitDetails(event) {
        const v = visits.find(x => x.id == event.id);
        if (!v) return;
        const d = new Date(v.date);
        const modalHtml = `
        <div class="modal fade" id="visitModal" tabindex="-1" role="dialog">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content">
                    <div class="modal-header"><h5 class="modal-title">${v.title}</h5>
                        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
                    <div class="modal-body">
                        <div class="mb-3">${getStatusBadge(v.status)}</div>
                        <p><strong>Supervisor:</strong> ${v.supervisor}</p>
                        <p><strong>Date:</strong> ${d.toLocaleDateString()}</p>
                        <p><strong>Time:</strong> ${d.toLocaleTimeString()}</p>
                        <p><strong>Location:</strong> ${v.location}</p>
                        <p><strong>Notes:</strong> ${v.description}</p>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button></div>
                </div>
            </div>
        </div>`;
        const ex = document.getElementById('visitModal'); if (ex) ex.remove();
        document.body.insertAdjacentHTML('beforeend', modalHtml);
        $('#visitModal').modal('show');
    }
    function viewVisitDetails(id) { showVisitDetails({ id: id.toString() }); }
</script>
<?php
$tl_foot_extra = ob_get_clean();
include 'includes/footer.php';
