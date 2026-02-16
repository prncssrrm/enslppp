<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include 'config.php';

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES); }

$date_from = $_GET['from'] ?? date('Y-m-01');
$date_to   = $_GET['to']   ?? date('Y-m-d');
$q         = trim($_GET['q'] ?? '');

$message = "";

/* =========================
   ACTIONS
========================= */

// TIME IN (today or selected date)
if (isset($_POST['time_in'])) {
  $employee_id = (int)($_POST['employee_id'] ?? 0);
  $att_date    = $_POST['att_date'] ?? date('Y-m-d');
  $time        = date('H:i:s'); // now

  if ($employee_id <= 0) die("Invalid employee.");

  // insert-or-update
  $stmt = $conn->prepare("
    INSERT INTO attendance (employee_id, att_date, time_in, status)
    VALUES (?, ?, ?, 'Present')
    ON DUPLICATE KEY UPDATE time_in = IFNULL(time_in, VALUES(time_in)), status='Present'
  ");
  $stmt->execute([$employee_id, $att_date, $time]);

  $message = "Time In saved.";
  header("Location: attendance.php?from=".urlencode($date_from)."&to=".urlencode($date_to)."&q=".urlencode($q)."&msg=".urlencode($message));
  exit();
}

// TIME OUT (today or selected date)
if (isset($_POST['time_out'])) {
  $employee_id = (int)($_POST['employee_id'] ?? 0);
  $att_date    = $_POST['att_date'] ?? date('Y-m-d');
  $time        = date('H:i:s'); // now

  if ($employee_id <= 0) die("Invalid employee.");

  $stmt = $conn->prepare("
    INSERT INTO attendance (employee_id, att_date, time_out, status)
    VALUES (?, ?, ?, 'Present')
    ON DUPLICATE KEY UPDATE time_out = VALUES(time_out), status='Present'
  ");
  $stmt->execute([$employee_id, $att_date, $time]);

  $message = "Time Out saved.";
  header("Location: attendance.php?from=".urlencode($date_from)."&to=".urlencode($date_to)."&q=".urlencode($q)."&msg=".urlencode($message));
  exit();
}

// SAVE / UPDATE MANUAL
if (isset($_POST['save_attendance'])) {
  $id          = (int)($_POST['id'] ?? 0);
  $employee_id = (int)($_POST['employee_id'] ?? 0);
  $att_date    = $_POST['att_date'] ?? date('Y-m-d');
  $time_in     = $_POST['time_in'] !== '' ? $_POST['time_in'] : null;
  $time_out    = $_POST['time_out'] !== '' ? $_POST['time_out'] : null;
  $status      = $_POST['status'] ?? 'Present';
  $remarks     = trim($_POST['remarks'] ?? '');

  if ($employee_id <= 0) die("Invalid employee.");
  if (!in_array($status, ['Present','Absent','On Leave','Half Day'], true)) die("Invalid status.");

  if ($id > 0) {
    $stmt = $conn->prepare("
      UPDATE attendance
      SET employee_id=?, att_date=?, time_in=?, time_out=?, status=?, remarks=?
      WHERE id=?
      LIMIT 1
    ");
    $stmt->execute([$employee_id, $att_date, $time_in, $time_out, $status, $remarks, $id]);
    $message = "Attendance updated.";
  } else {
    $stmt = $conn->prepare("
      INSERT INTO attendance (employee_id, att_date, time_in, time_out, status, remarks)
      VALUES (?, ?, ?, ?, ?, ?)
      ON DUPLICATE KEY UPDATE time_in=VALUES(time_in), time_out=VALUES(time_out), status=VALUES(status), remarks=VALUES(remarks)
    ");
    $stmt->execute([$employee_id, $att_date, $time_in, $time_out, $status, $remarks]);
    $message = "Attendance saved.";
  }

  header("Location: attendance.php?from=".urlencode($date_from)."&to=".urlencode($date_to)."&q=".urlencode($q)."&msg=".urlencode($message));
  exit();
}

// DELETE
if (isset($_GET['delete'])) {
  $id = (int)($_GET['delete'] ?? 0);
  if ($id > 0) {
    $stmt = $conn->prepare("DELETE FROM attendance WHERE id=? LIMIT 1");
    $stmt->execute([$id]);
  }
  $message = "Attendance deleted.";
  header("Location: attendance.php?from=".urlencode($date_from)."&to=".urlencode($date_to)."&q=".urlencode($q)."&msg=".urlencode($message));
  exit();
}

// flash message
if (!empty($_GET['msg'])) $message = $_GET['msg'];

// employees for dropdown
$emps = $conn->query("SELECT id, full_name, department FROM employees ORDER BY full_name ASC")->fetchAll();

// fetch attendance list with filters
$params = [$date_from, $date_to];
$whereQ = "";
if ($q !== '') {
  $whereQ = " AND (e.full_name LIKE ? OR e.department LIKE ?)";
  $like = "%$q%";
  $params[] = $like; $params[] = $like;
}

$list = $conn->prepare("
  SELECT a.*, e.full_name, e.department
  FROM attendance a
  JOIN employees e ON e.id = a.employee_id
  WHERE a.att_date BETWEEN ? AND ?
  $whereQ
  ORDER BY a.att_date DESC, e.full_name ASC
");
$list->execute($params);
$rows = $list->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Attendance | ENSLP IMS</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap" rel="stylesheet">

  <style>
    :root{
      --blue:#0d6efd;
      --blue-2:#eaf2ff;
      --text:#0f172a;
      --muted:#64748b;
      --line:#e5e7eb;
      --card:#ffffff;
      --bg:#f7f9fc;
      --shadow: 0 12px 32px rgba(15,23,42,.07);
    }

    body{
      background:var(--bg);
      font-family:Inter, system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
      color:var(--text);
      margin:0;
    }

    .main-content{
      margin-left:260px;
      padding:26px;
      min-height:100vh;
      position:relative;
      z-index:1;
    }

    .hero{
      border:1px solid var(--line);
      background: linear-gradient(135deg, #ffffff 0%, var(--blue-2) 100%);
      border-radius:20px;
      padding:22px;
      box-shadow: var(--shadow);
      margin-bottom:14px;
    }

    .page-title{
      margin:0;
      font-size:28px;
      font-weight:900;
      letter-spacing:-.4px;
    }
    .page-sub{
      color:var(--muted);
      font-size:.9rem;
      margin-top:6px;
    }

    .pill{ border-radius:999px !important; font-weight:900; }

    .btn-blue{
      background:var(--blue) !important;
      border:0 !important;
      color:#fff !important;
      box-shadow: 0 10px 22px rgba(13,110,253,.22);
    }
    .btn-blue:hover{ filter:brightness(.98); color:#fff !important; }

    .btn-soft{
      background:#fff !important;
      border:1px solid var(--line) !important;
      color:var(--text) !important;
    }
    .btn-soft:hover{ background:#fbfdff !important; }

    .toolbar{
      border:1px solid var(--line);
      background:var(--card);
      border-radius:18px;
      padding:14px;
      box-shadow: var(--shadow);
      margin-bottom:14px;
    }

    .form-label-sm{
      font-weight:800;
      color:var(--muted);
      font-size:12px;
      text-transform:uppercase;
      letter-spacing:.4px;
      margin-bottom:6px;
    }

    .form-control, .form-select{
      border-radius:14px !important;
      border:1px solid var(--line) !important;
      padding:10px 12px !important;
      background:#fff !important;
    }
    .form-control:focus, .form-select:focus{
      border-color: rgba(13,110,253,.55) !important;
      box-shadow: 0 0 0 5px rgba(13,110,253,.12) !important;
    }

    .searchwide{ min-width:280px; }

    .card-soft{
      border:1px solid var(--line);
      border-radius:18px;
      box-shadow: var(--shadow);
      overflow:hidden;
    }

    .table-container{
      background:var(--card);
      border:1px solid var(--line);
      border-radius:18px;
      overflow:hidden;
      box-shadow: var(--shadow);
    }

    .table thead th{
      font-size:12px;
      letter-spacing:.4px;
      color:var(--muted);
      text-transform:uppercase;
      background:#f5f8ff !important;
      border-bottom:1px solid var(--line);
      padding:12px 14px !important;
      white-space:nowrap;
    }
    .table tbody td{
      padding:12px 14px !important;
      font-size:0.92rem;
      vertical-align:middle;
      border-bottom:1px solid var(--line);
    }
    .table-hover tbody tr:hover{ background:#fbfdff; }

    .badge-soft{
      border:1px solid var(--line);
      background:#fff;
      color:#1f3b7a;
      font-weight:900;
      border-radius:999px;
      padding:7px 10px;
      font-size:12px;
      display:inline-flex;
      align-items:center;
      gap:8px;
      white-space:nowrap;
    }
    .dot{ width:8px; height:8px; border-radius:50%; background:var(--blue); }
    .muted2{ color:var(--muted); font-size:12px; }

    .action-btn{
      border-radius:999px !important;
      padding:8px 12px !important;
      font-weight:900;
      line-height:1;
    }

    .alert{
      border-radius:16px;
      border:1px solid var(--line);
      box-shadow: var(--shadow);
    }

    .modal-content{
      border-radius:18px !important;
      border:1px solid var(--line) !important;
      box-shadow: var(--shadow) !important;
    }
    .modal-header{
      border-bottom:1px solid var(--line) !important;
      background: linear-gradient(135deg, #ffffff 0%, var(--blue-2) 100%);
    }
    .modal-title, .modal-header h6{ font-weight:900; }
    .modal-footer{ border-top:1px solid var(--line) !important; }

    @media (max-width: 992px){
      .main-content{ margin-left:0; }
      .searchwide{ min-width: 180px; width:100%; }
    }
  </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">

  <div class="hero d-flex justify-content-between align-items-start flex-wrap gap-3">
    <div>
      <div class="page-title">Attendance</div>
      <div class="page-sub"></div>
    </div>

    <button class="btn btn-blue pill" data-bs-toggle="modal" data-bs-target="#manualModal">
      <i class="bi bi-plus-lg me-1"></i> Manual Add
    </button>
  </div>

  <?php if($message): ?>
    <div class="alert alert-success py-2"><?= h($message) ?></div>
  <?php endif; ?>

  <!-- Filters -->
  <div class="toolbar">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-md-2">
        <div class="form-label-sm">From</div>
        <input type="date" name="from" class="form-control" value="<?= h($date_from) ?>" required>
      </div>
      <div class="col-md-2">
        <div class="form-label-sm">To</div>
        <input type="date" name="to" class="form-control" value="<?= h($date_to) ?>" required>
      </div>
      <div class="col-md-4">
        <div class="form-label-sm">Search</div>
        <input type="text" name="q" class="form-control searchwide" placeholder="Search employee/department" value="<?= h($q) ?>">
      </div>
      <div class="col-md-4 d-flex gap-2">
        <button class="btn btn-blue pill" type="submit"><i class="bi bi-search me-1"></i> Filter</button>
        <a class="btn btn-soft pill" href="attendance.php">Clear</a>
      </div>
    </form>
  </div>

  <!-- Quick Time In/Out -->
  <div class="card card-soft mb-3">
    <div class="card-body">
      <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
        <div>
          <div class="fw-black" style="font-weight:900;">Quick Time In / Time Out</div>
          <div class="muted2"></div>
        </div>
        <div class="muted2">
          Today: <b><?= h(date('M d, Y')) ?></b>
        </div>
      </div>

      <div class="row g-2 align-items-end">
        <div class="col-md-5">
          <div class="form-label-sm">Employee</div>
          <select class="form-select" id="quick_employee">
            <option value="" selected disabled>Select employee</option>
            <?php foreach($emps as $e): ?>
              <option value="<?= (int)$e['id'] ?>"><?= h($e['full_name']) ?> (<?= h($e['department'] ?? '-') ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-3">
          <div class="form-label-sm">Date</div>
          <input type="date" class="form-control" id="quick_date" value="<?= h(date('Y-m-d')) ?>">
        </div>

        <div class="col-md-4 d-flex gap-2">
          <form method="POST" class="m-0 w-50" onsubmit="return fillQuick(this)">
            <input type="hidden" name="employee_id">
            <input type="hidden" name="att_date">
            <button class="btn btn-success pill w-100" name="time_in" value="1">
              <i class="bi bi-box-arrow-in-right me-1"></i> Time In
            </button>
          </form>

          <form method="POST" class="m-0 w-50" onsubmit="return fillQuick(this)">
            <input type="hidden" name="employee_id">
            <input type="hidden" name="att_date">
            <button class="btn btn-blue pill w-100" name="time_out" value="1">
              <i class="bi bi-box-arrow-right me-1"></i> Time Out
            </button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <!-- Attendance Table -->
  <div class="table-container">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th>Date</th>
          <th>Employee</th>
          <th>Department</th>
          <th>Time In</th>
          <th>Time Out</th>
          <th>Status</th>
          <th>Remarks</th>
          <th class="text-center">Action</th>
        </tr>
      </thead>
      <tbody>
      <?php if(count($rows) > 0): foreach($rows as $r): ?>
        <tr>
          <td class="muted2"><?= h($r['att_date']) ?></td>
          <td class="fw-bold"><?= h($r['full_name']) ?></td>
          <td><span class="badge-soft"><span class="dot"></span><?= h($r['department'] ?? '-') ?></span></td>
          <td><?= h($r['time_in'] ?? '') ?></td>
          <td><?= h($r['time_out'] ?? '') ?></td>
          <td><span class="badge-soft"><span class="dot"></span><?= h($r['status']) ?></span></td>
          <td class="muted2"><?= h($r['remarks'] ?? '') ?></td>
          <td class="text-center">
            <button class="btn btn-outline-primary action-btn btn-edit"
              data-bs-toggle="modal" data-bs-target="#manualModal"
              data-id="<?= (int)$r['id'] ?>"
              data-employee_id="<?= (int)$r['employee_id'] ?>"
              data-att_date="<?= h($r['att_date']) ?>"
              data-time_in="<?= h($r['time_in'] ?? '') ?>"
              data-time_out="<?= h($r['time_out'] ?? '') ?>"
              data-status="<?= h($r['status']) ?>"
              data-remarks="<?= h($r['remarks'] ?? '') ?>"
              title="Edit">
              <i class="bi bi-pencil-square me-1"></i> Edit
            </button>

            <a class="btn btn-outline-danger action-btn"
              href="attendance.php?delete=<?= (int)$r['id'] ?>&from=<?= urlencode($date_from) ?>&to=<?= urlencode($date_to) ?>&q=<?= urlencode($q) ?>"
              onclick="return confirm('Delete this attendance record?')"
              title="Delete">
              <i class="bi bi-trash3 me-1"></i> Delete
            </a>
          </td>
        </tr>
      <?php endforeach; else: ?>
        <tr><td colspan="8" class="text-center py-4 text-muted">No attendance records found.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Manual Add/Edit Modal -->
<div class="modal fade" id="manualModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <form method="POST" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-bold mb-0" id="modalTitle">Manual Attendance</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
        <input type="hidden" name="id" id="att_id">

        <div class="row g-3">
          <div class="col-md-12">
            <label class="form-label-sm">Employee</label>
            <select name="employee_id" id="att_employee_id" class="form-select" required>
              <option value="" disabled>Select employee</option>
              <?php foreach($emps as $e): ?>
                <option value="<?= (int)$e['id'] ?>"><?= h($e['full_name']) ?> (<?= h($e['department'] ?? '-') ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label-sm">Date</label>
            <input type="date" name="att_date" id="att_date" class="form-control" required>
          </div>

          <div class="col-md-6">
            <label class="form-label-sm">Status</label>
            <select name="status" id="att_status" class="form-select" required>
              <option>Present</option>
              <option>Absent</option>
              <option>On Leave</option>
              <option>Half Day</option>
            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label-sm">Time In</label>
            <input type="time" name="time_in" id="att_time_in" class="form-control">
          </div>

          <div class="col-md-6">
            <label class="form-label-sm">Time Out</label>
            <input type="time" name="time_out" id="att_time_out" class="form-control">
          </div>

          <div class="col-12">
            <label class="form-label-sm">Remarks</label>
            <input type="text" name="remarks" id="att_remarks" class="form-control" placeholder="optional">
          </div>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-soft pill" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-blue pill" type="submit" name="save_attendance">
          <i class="bi bi-check2-circle me-1"></i> Save
        </button>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
function fillQuick(form){
  const emp = document.getElementById('quick_employee').value;
  const dt  = document.getElementById('quick_date').value;
  if (!emp || !dt) { alert('Select employee and date first.'); return false; }
  form.querySelector('input[name="employee_id"]').value = emp;
  form.querySelector('input[name="att_date"]').value = dt;
  return true;
}

document.addEventListener('click', function(e){
  const btn = e.target.closest('.btn-edit');
  if(!btn) return;

  document.getElementById('modalTitle').textContent = 'Edit Attendance';
  document.getElementById('att_id').value = btn.dataset.id || '';
  document.getElementById('att_employee_id').value = btn.dataset.employee_id || '';
  document.getElementById('att_date').value = btn.dataset.att_date || '';
  document.getElementById('att_time_in').value = btn.dataset.time_in || '';
  document.getElementById('att_time_out').value = btn.dataset.time_out || '';
  document.getElementById('att_status').value = btn.dataset.status || 'Present';
  document.getElementById('att_remarks').value = btn.dataset.remarks || '';
});

// when opening modal for add (not edit), clear fields
const modal = document.getElementById('manualModal');
modal.addEventListener('show.bs.modal', (event) => {
  const trigger = event.relatedTarget;
  if (!trigger || !trigger.classList.contains('btn-edit')) {
    document.getElementById('modalTitle').textContent = 'Manual Attendance';
    document.getElementById('att_id').value = '';
    document.getElementById('att_employee_id').value = '';
    document.getElementById('att_date').value = new Date().toISOString().slice(0,10);
    document.getElementById('att_time_in').value = '';
    document.getElementById('att_time_out').value = '';
    document.getElementById('att_status').value = 'Present';
    document.getElementById('att_remarks').value = '';
  }
});
</script>

</body>
</html>
