<?php
include 'includes/header.php';
$academic_supervisor_id = $supervisor_id;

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
            position: relative;
        }

        .visit-upcoming {
            border-left-color: #28a745;
        }

        .visit-completed {
            border-left-color: #6c757d;
        }

        .visit-cancelled {
            border-left-color: #dc3545;
        }

        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .status-upcoming { background: #d4edda; color: #155724; }
        .status-completed { background: #e2e3e5; color: #383d41; }
        .status-cancelled { background: #f8d7da; color: #721c24; }

        .fc-event { cursor: pointer; }
        .fc-toolbar-title { font-size: 1.5rem !important; }

        .visit-actions {
            margin-top: 10px;
            border-top: 1px solid #ddd;
            padding-top: 10px;
        }
    </style>

    <!-- Header Start -->
    <div class="jumbotron jumbotron-fluid page-header position-relative overlay-bottom" style="margin-bottom: 90px;">
        <div class="container text-center py-5">
            <h1 class="text-white display-1">Schedule Visits</h1>
            <div class="d-inline-flex text-white mb-5">
                <p class="m-0 text-uppercase"><a class="text-white" href="../index.php">Home</a></p>
                <i class="fa fa-angle-double-right pt-1 px-3"></i>
                <p class="m-0 text-uppercase">Schedule Visits</p>
            </div>
        </div>
    </div>
    <!-- Header End -->

    <!-- Visits Content Start -->
    <div class="container-fluid py-5">
        <div class="container py-5">
            <div class="row mb-4">
                <div class="col-lg-12">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h2 class="mb-1">Schedule & Manage Visits</h2>
                            <p class="text-muted">Plan and track your visits to training companies</p>
                        </div>
                        <button class="btn btn-primary" data-toggle="modal" data-target="#visitModal" onclick="openAddModal()">
                            <i class="fa fa-plus mr-2"></i>Schedule New Visit
                        </button>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Left Column - Calendar & List -->
                <div class="col-lg-8">
                    <div class="calendar-container">
                        <div id="calendar"></div>
                    </div>

                    <div class="calendar-container">
                        <h4 class="mb-4"><i class="fa fa-calendar-alt mr-2 text-primary"></i>My Scheduled Visits</h4>
                        <div id="scheduledVisitsList">
                            <!-- JS driven UI here -->
                        </div>
                    </div>
                </div>

                <!-- Right Column - Stats & Guidance -->
                <div class="col-lg-4">
                    <div class="stat-card mb-4">
                        <h4 class="text-white mb-3">Visit Overview</h4>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Total Scheduled:</span>
                            <span class="font-weight-bold"><?php echo $total; ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Completed:</span>
                            <span class="font-weight-bold"><?php echo $completed; ?></span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span>Pending:</span>
                            <span class="font-weight-bold"><?php echo $pending; ?></span>
                        </div>
                    </div>

                    <div class="calendar-container">
                        <h4 class="mb-3"><i class="fa fa-info-circle mr-2 text-primary"></i>Visit Instructions</h4>
                        <ul class="pl-3 mb-0">
                            <li class="mb-2">Ensure company supervisor availability before scheduling.</li>
                            <li class="mb-2">Click on an event in the calendar to quickly update the visit details or delete it.</li>
                            <li class="mb-2">Follow up with students about their progress directly after concluding the visit.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Visits Content End -->

    <!-- Unified Visit Modal Add/Edit -->
    <div class="modal fade" id="visitModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="visitModalLabel">Schedule New Visit</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <form method="POST" action="visits.php" id="visitForm">
                        <input type="hidden" name="action" id="visitAction" value="add">
                        <input type="hidden" name="visit_id" id="visitIdInput" value="">

                        <div class="form-group">
                            <label>Training Supervisor & Company</label>
                            <select class="form-control" name="training_supervisor_id" id="tsSelect" required>
                                <option value="" disabled selected>Select Company / Supervisor</option>
                                <?php foreach ($training_supervisors as $ts): ?>
                                    <option value="<?php echo $ts['user_id']; ?>">
                                        <?php echo htmlspecialchars($ts['company_name'] . ' (' . $ts['full_name'] . ')'); ?>
                                    </option>
                                <?php
endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Date</label>
                            <input type="date" name="date" id="visitDate" class="form-control" required min="<?php echo date('Y-m-d'); ?>">
                        </div>
                        <div class="form-group">
                            <label>Time</label>
                            <input type="time" name="time" id="visitTime" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Notes</label>
                            <textarea name="notes" id="visitNotes" class="form-control" rows="3"></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary" id="saveVisitBtn">Save Visit</button>
                    </form>

                    <!-- Separate Delete Form hidden. Useful to submit via JS -->
                    <form id="deleteForm" method="POST" action="visits.php" style="display:none;">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="visit_id" id="deleteVisitId">
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Calendar JS (page-specific library, loaded before the shared footer scripts) -->
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>

    <script>
        const visits = <?php echo json_encode($visitsData); ?>;

        let calendar;

        document.addEventListener('DOMContentLoaded', function () {
            const calendarEl = document.getElementById('calendar');
            calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek,timeGridDay'
                },
                events: getCalendarEvents(),
                eventClick: function (info) {
                    openEditModal(info.event.id);
                },
                height: 500
            });
            calendar.render();
            renderVisitsList();
        });

        function getCalendarEvents() {
            return visits.map(v => {
                let color = '#28a745'; // upcoming
                if(v.status === 'completed') color = '#6c757d';
                else if(v.status === 'cancelled') color = '#dc3545';

                return {
                    id: v.id.toString(),
                    title: v.company,
                    start: v.date + 'T' + v.time,
                    backgroundColor: color,
                    borderColor: color
                };
            });
        }

        function renderVisitsList() {
            const listContainer = document.getElementById('scheduledVisitsList');
            listContainer.innerHTML = '';

            if(visits.length === 0){
                listContainer.innerHTML = '<div class="empty-state"><div class="empty-icon"><i class="fa fa-calendar-alt"></i></div><h5>No scheduled visits</h5><p>Visits you schedule with training companies will appear here.</p></div>';
                return;
            }

            visits.forEach(visit => {
                const visitDate = new Date(visit.date); // Need to parse properly due to local timezone
                const dateParts = visit.date.split('-');
                const properlyFormattedDate = new Date(dateParts[0], dateParts[1]-1, dateParts[2]);

                const formattedDate = properlyFormattedDate.toLocaleDateString('en-US', {
                    weekday: 'long', year: 'numeric', month: 'long', day: 'numeric'
                });

                let timeDisplay = visit.time;
                const hh = parseInt(visit.time.split(':')[0]);
                const mm = visit.time.split(':')[1];
                const ampm = hh >= 12 ? 'PM' : 'AM';
                const h12 = hh % 12 || 12;
                timeDisplay = `${h12}:${mm} ${ampm}`;

                const cardHtml = `
                    <div class="visit-card visit-${visit.status}">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <h6 class="mb-0">${visit.company}</h6>
                            <span class="status-badge status-${visit.status}">
                                ${visit.status.charAt(0).toUpperCase() + visit.status.slice(1)}
                            </span>
                        </div>
                        <p class="mb-1"><i class="fa fa-calendar-alt mr-2 text-primary"></i>${formattedDate}</p>
                        <p class="mb-1"><i class="fa fa-clock mr-2 text-primary"></i>${timeDisplay}</p>
                        ${visit.notes ? `<p class="mb-2 text-muted small"><i class="fa fa-sticky-note mr-2"></i>${visit.notes}</p>` : ''}

                        <div class="visit-actions">
                            <button class="btn btn-sm btn-outline-info mr-2" onclick="openEditModal(${visit.id})">
                                <i class="fa fa-edit"></i> Edit
                            </button>
                            <button class="btn btn-sm btn-outline-danger" onclick="deleteVisit(${visit.id})">
                                <i class="fa fa-trash"></i> Delete
                            </button>
                        </div>
                    </div>
                `;
                listContainer.insertAdjacentHTML('beforeend', cardHtml);
            });
        }

        function openAddModal() {
            $('#visitForm')[0].reset();
            $('#visitAction').val('add');
            $('#visitIdInput').val('');
            $('#visitModalLabel').text('Schedule New Visit');
            $('#saveVisitBtn').text('Save Visit');
        }

        function openEditModal(id) {
            const visit = visits.find(v => v.id == id);
            if (!visit) return;

            $('#visitAction').val('edit');
            $('#visitIdInput').val(visit.id);
            $('#tsSelect').val(visit.ts_id);
            $('#visitDate').val(visit.date);
            $('#visitDate').removeAttr('min'); // allow saving edits from the past
            $('#visitTime').val(visit.time);
            $('#visitNotes').val(visit.notes);

            $('#visitModalLabel').text('Edit Visit');
            $('#saveVisitBtn').text('Update Visit');
            $('#visitModal').modal('show');
        }

        function deleteVisit(id) {
            if (confirm("Are you sure you want to delete this visit?")) {
                $('#deleteVisitId').val(id);
                $('#deleteForm').submit();
            }
        }
    </script>

<?php include 'includes/footer.php'; ?>
