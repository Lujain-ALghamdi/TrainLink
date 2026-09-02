<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'academic_supervisor') {
    header("Location: ../signin.php");
    exit();
}
include '../database/db.php';
$academic_supervisor_id = $_SESSION['user_id'];

// Auto-update past upcoming visits to completed
$stmt = $pdo->prepare("UPDATE visits SET status = 'completed' WHERE status = 'upcoming' AND scheduled_date <= NOW()");
$stmt->execute();

// Handle Add/Edit/Delete requests via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add' || $action === 'edit') {
        $visit_id = $_POST['visit_id'] ?? null;
        $ts_id = $_POST['training_supervisor_id'];
        $date = $_POST['date']; // YYYY-MM-DD
        $time = $_POST['time']; // HH:MM
        $notes = $_POST['notes'] ?? '';

        $scheduled_date = date('Y-m-d H:i:s', strtotime("$date $time"));

        if ($action === 'add') {
            $stmt = $pdo->prepare("INSERT INTO visits (academic_supervisor_id, training_supervisor_id, scheduled_date, notes, status) VALUES (?, ?, ?, ?, 'upcoming')");
            $stmt->execute([$academic_supervisor_id, $ts_id, $scheduled_date, $notes]);
        }
        else {
            $stmt = $pdo->prepare("UPDATE visits SET training_supervisor_id = ?, scheduled_date = ?, notes = ? WHERE id = ? AND academic_supervisor_id = ?");
            $stmt->execute([$ts_id, $scheduled_date, $notes, $visit_id, $academic_supervisor_id]);
        }
    }
    elseif ($action === 'delete') {
        $visit_id = $_POST['visit_id'];
        $stmt = $pdo->prepare("DELETE FROM visits WHERE id = ? AND academic_supervisor_id = ?");
        $stmt->execute([$visit_id, $academic_supervisor_id]);
    }

    // Redirect to clear POST data
    header("Location: visits.php");
    exit();
}

// Fetch all approved Training Supervisors
$stmt = $pdo->prepare("
    SELECT ts.user_id, u.full_name, ts.company_name
    FROM training_supervisors ts
    JOIN users u ON ts.user_id = u.id
    WHERE ts.company_status = 'approved'
    ORDER BY ts.company_name ASC
");
$stmt->execute();
$training_supervisors = $stmt->fetchAll();

// Fetch scheduled visits
$stmt = $pdo->prepare("
    SELECT v.id, v.scheduled_date, v.status, v.notes, v.training_supervisor_id,
           ts.company_name, u.full_name as ts_name
    FROM visits v
    JOIN training_supervisors ts ON v.training_supervisor_id = ts.user_id
    JOIN users u ON ts.user_id = u.id
    WHERE v.academic_supervisor_id = ? AND ts.company_status = 'approved'
    ORDER BY v.scheduled_date ASC
");
$stmt->execute([$academic_supervisor_id]);
$visits = $stmt->fetchAll();

// Prepare data for JS
$visitsData = [];
$total = count($visits);
$completed = 0;

foreach ($visits as $v) {
    if ($v['status'] === 'completed') {
        $completed++;
    }
    $visitsData[] = [
        'id' => $v['id'],
        'ts_id' => $v['training_supervisor_id'],
        'company' => $v['company_name'] . ' (' . $v['ts_name'] . ')',
        'date' => date('Y-m-d', strtotime($v['scheduled_date'])),
        'time' => date('H:i', strtotime($v['scheduled_date'])),
        'notes' => $v['notes'],
        'status' => $v['status']
    ];
}
$pending = $total - $completed;

$tl_title  = 'Supervision Visits';
$tl_active = 'visits';
$tl_head_extra = '<link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css" rel="stylesheet">';
$tl_actions = '<button class="tl-btn tl-btn--primary tl-btn--sm" data-toggle="modal" data-target="#visitModal" onclick="openAddModal()"><i class="fa fa-plus" aria-hidden="true"></i> Schedule visit</button>';
include 'includes/header.php';
?>

<style>
    .calendar-container { background: var(--tl-surface); border: 1px solid var(--tl-border); border-radius: var(--tl-r); padding: 1.35rem; box-shadow: var(--tl-shadow-sm); margin-bottom: 1.5rem; }
    .visit-card { background: var(--tl-surface-2); border-left: 4px solid var(--tl-primary); border-radius: var(--tl-r-xs); padding: 1rem 1.1rem; margin-bottom: .9rem; }
    .visit-upcoming { border-left-color: var(--tl-success); }
    .visit-completed { border-left-color: var(--tl-muted); }
    .visit-cancelled { border-left-color: var(--tl-danger); }
    .status-badge { padding: .3rem .7rem; border-radius: 999px; font-size: .72rem; font-weight: 700; }
    .status-upcoming { background: var(--tl-success-bg); color: #167a50; }
    .status-completed { background: var(--tl-surface-2); color: var(--tl-muted); }
    .status-cancelled { background: var(--tl-danger-bg); color: #a3313b; }
    .fc-event { cursor: pointer; } .fc-toolbar-title { font-size: 1.15rem !important; }
    .fc .fc-button-primary { background: var(--tl-primary); border-color: var(--tl-primary); }
    .visit-actions { margin-top: .8rem; border-top: 1px solid var(--tl-border); padding-top: .8rem; }
</style>

<div class="tl-dash-head" data-tl-reveal>
    <div>
        <div class="tl-dash-head__crumb">Academic Supervisor</div>
        <h1>Supervision Visits</h1>
        <p>Plan and track your visits to training entities.</p>
    </div>
    <div class="tl-dash-head__actions"><?php echo $tl_actions; ?></div>
</div>

<div class="tl-metric-row">
    <div class="tl-metric" data-tl-reveal><div class="tl-metric__value"><?php echo $total; ?></div><div class="tl-metric__label">Total scheduled</div></div>
    <div class="tl-metric" data-tl-reveal data-tl-delay="1"><div class="tl-metric__value"><?php echo $completed; ?></div><div class="tl-metric__label">Completed</div></div>
    <div class="tl-metric" data-tl-reveal data-tl-delay="2"><div class="tl-metric__value"><?php echo $pending; ?></div><div class="tl-metric__label">Upcoming</div></div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="calendar-container"><div id="calendar"></div></div>
        <div class="calendar-container">
            <h4 class="mb-3" style="font-size:1.05rem;"><i class="fa fa-calendar-alt mr-2 text-primary"></i>My scheduled visits</h4>
            <div id="scheduledVisitsList"></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="calendar-container">
            <h4 class="mb-3" style="font-size:1.05rem;"><i class="fa fa-info-circle mr-2 text-primary"></i>Guidance</h4>
            <ul class="pl-3 mb-0" style="line-height:1.9;color:var(--tl-muted);">
                <li>Confirm the entity supervisor’s availability before scheduling.</li>
                <li>Click a calendar event to edit or delete it.</li>
                <li>Follow up with the student right after the visit.</li>
            </ul>
        </div>
    </div>
</div>

<!-- Unified Visit Modal Add/Edit -->
<div class="modal fade" id="visitModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="visitModalLabel">Schedule new visit</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <form method="POST" action="visits.php" id="visitForm">
                    <input type="hidden" name="action" id="visitAction" value="add">
                    <input type="hidden" name="visit_id" id="visitIdInput" value="">
                    <div class="form-group">
                        <label>Training entity &amp; supervisor</label>
                        <select class="form-control" name="training_supervisor_id" id="tsSelect" required>
                            <option value="" disabled selected>Select entity / supervisor</option>
                            <?php foreach ($training_supervisors as $ts): ?>
                                <option value="<?php echo $ts['user_id']; ?>"><?php echo htmlspecialchars($ts['company_name'] . ' (' . $ts['full_name'] . ')'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group"><label>Date</label>
                        <input type="date" name="date" id="visitDate" class="form-control" required min="<?php echo date('Y-m-d'); ?>"></div>
                    <div class="form-group"><label>Time</label>
                        <input type="time" name="time" id="visitTime" class="form-control" required></div>
                    <div class="form-group"><label>Notes</label>
                        <textarea name="notes" id="visitNotes" class="form-control" rows="3"></textarea></div>
                    <button type="submit" class="btn btn-primary" id="saveVisitBtn">Save visit</button>
                </form>
                <form id="deleteForm" method="POST" action="visits.php" style="display:none;">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="visit_id" id="deleteVisitId">
                </form>
            </div>
        </div>
    </div>
</div>

<?php
ob_start(); ?>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>
<script>
    const visits = <?php echo json_encode($visitsData); ?>;
    let calendar;

    document.addEventListener('DOMContentLoaded', function () {
        const calendarEl = document.getElementById('calendar');
        calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth,timeGridWeek,timeGridDay' },
            events: getCalendarEvents(),
            eventClick: function (info) { openEditModal(info.event.id); },
            height: 500
        });
        calendar.render();
        renderVisitsList();
    });

    function getCalendarEvents() {
        return visits.map(v => {
            let color = '#1f9d69';
            if (v.status === 'completed') color = '#647885';
            else if (v.status === 'cancelled') color = '#d64550';
            return { id: v.id.toString(), title: v.company, start: v.date + 'T' + v.time, backgroundColor: color, borderColor: color };
        });
    }
    function renderVisitsList() {
        const c = document.getElementById('scheduledVisitsList');
        c.innerHTML = '';
        if (!visits.length) { c.innerHTML = '<p class="text-center text-muted">No scheduled visits.</p>'; return; }
        visits.forEach(visit => {
            const dp = visit.date.split('-');
            const d = new Date(dp[0], dp[1] - 1, dp[2]);
            const fd = d.toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
            const hh = parseInt(visit.time.split(':')[0]); const mm = visit.time.split(':')[1];
            const t12 = `${hh % 12 || 12}:${mm} ${hh >= 12 ? 'PM' : 'AM'}`;
            c.insertAdjacentHTML('beforeend', `
                <div class="visit-card visit-${visit.status}">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h6 class="mb-0">${visit.company}</h6>
                        <span class="status-badge status-${visit.status}">${visit.status.charAt(0).toUpperCase() + visit.status.slice(1)}</span>
                    </div>
                    <p class="mb-1"><i class="fa fa-calendar-alt mr-2 text-primary"></i>${fd}</p>
                    <p class="mb-1"><i class="fa fa-clock mr-2 text-primary"></i>${t12}</p>
                    ${visit.notes ? `<p class="mb-2 text-muted small"><i class="fa fa-sticky-note mr-2"></i>${visit.notes}</p>` : ''}
                    <div class="visit-actions">
                        <button class="btn btn-sm btn-outline-info mr-2" onclick="openEditModal(${visit.id})"><i class="fa fa-edit"></i> Edit</button>
                        <button class="btn btn-sm btn-outline-danger" onclick="deleteVisit(${visit.id})"><i class="fa fa-trash"></i> Delete</button>
                    </div>
                </div>`);
        });
    }
    function openAddModal() {
        $('#visitForm')[0].reset();
        $('#visitAction').val('add'); $('#visitIdInput').val('');
        $('#visitModalLabel').text('Schedule new visit'); $('#saveVisitBtn').text('Save visit');
    }
    function openEditModal(id) {
        const visit = visits.find(v => v.id == id);
        if (!visit) return;
        $('#visitAction').val('edit'); $('#visitIdInput').val(visit.id);
        $('#tsSelect').val(visit.ts_id);
        $('#visitDate').val(visit.date).removeAttr('min');
        $('#visitTime').val(visit.time); $('#visitNotes').val(visit.notes);
        $('#visitModalLabel').text('Edit visit'); $('#saveVisitBtn').text('Update visit');
        $('#visitModal').modal('show');
    }
    function deleteVisit(id) {
        if (confirm('Delete this visit? This cannot be undone.')) {
            $('#deleteVisitId').val(id); $('#deleteForm').submit();
        }
    }
</script>
<?php
$tl_foot_extra = ob_get_clean();
include 'includes/footer.php';
