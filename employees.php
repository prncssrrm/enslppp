<?php 
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include 'config.php'; 

// keep search query (for redirects)
$q = trim($_GET['q'] ?? '');

// helper
function money2($n){ return number_format((float)$n, 2); }

// --- SAVE LOGIC ---
if (isset($_POST['add_employee'])) {
    $name   = trim($_POST['full_name'] ?? '');
    $pos    = $_POST['position'] ?? '';
    $dept   = $_POST['department'] ?? '';
    $status = $_POST['employment_status'] ?? '';
    $date   = $_POST['date_hired'] ?? null;

    $salary_type   = $_POST['salary_type'] ?? '';
    $salary_amount = (float)($_POST['salary_amount'] ?? 0);

    $con = $_POST['contact_no'] ?? '';

    if (!in_array($salary_type, ['Daily','Monthly'], true)) {
        die("Invalid salary type.");
    }
    if ($salary_amount <= 0) {
        die("Salary amount must be greater than 0.");
    }

    // ✅ backward-compatible columns
    $daily_rate = ($salary_type === 'Daily') ? $salary_amount : 0;
    $monthly_salary = ($salary_type === 'Monthly') ? $salary_amount : 0;

    $stmt = $conn->prepare("
        INSERT INTO employees 
        (full_name, position, department, employment_status, date_hired, salary_type, salary_amount, daily_rate, monthly_salary, contact_no)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$name, $pos, $dept, $status, $date, $salary_type, $salary_amount, $daily_rate, $monthly_salary, $con]);

    header("Location: employees.php" . ($q !== '' ? "?q=" . urlencode($q) : ""));
    exit();
}

// --- UPDATE LOGIC ---
if (isset($_POST['update_employee'])) {
    $id     = (int)($_POST['employee_id'] ?? 0);
    $name   = trim($_POST['full_name'] ?? '');
    $pos    = $_POST['position'] ?? '';
    $dept   = $_POST['department'] ?? '';
    $status = $_POST['employment_status'] ?? '';
    $date   = $_POST['date_hired'] ?? null;

    $salary_type   = $_POST['salary_type'] ?? '';
    $salary_amount = (float)($_POST['salary_amount'] ?? 0);

    $con = $_POST['contact_no'] ?? '';

    if ($id <= 0) { die("Invalid employee."); }
    if (!in_array($salary_type, ['Daily','Monthly'], true)) {
        die("Invalid salary type.");
    }
    if ($salary_amount <= 0) {
        die("Salary amount must be greater than 0.");
    }

    // ✅ backward-compatible columns
    $daily_rate = ($salary_type === 'Daily') ? $salary_amount : 0;
    $monthly_salary = ($salary_type === 'Monthly') ? $salary_amount : 0;

    $stmt = $conn->prepare("
        UPDATE employees
        SET 
          full_name = ?, 
          position = ?, 
          department = ?, 
          employment_status = ?, 
          date_hired = ?, 
          salary_type = ?,
          salary_amount = ?,
          daily_rate = ?,
          monthly_salary = ?,
          contact_no = ?
        WHERE id = ?
        LIMIT 1
    ");
    $stmt->execute([$name, $pos, $dept, $status, $date, $salary_type, $salary_amount, $daily_rate, $monthly_salary, $con, $id]);

    header("Location: employees.php" . ($q !== '' ? "?q=" . urlencode($q) : ""));
    exit();
}

// --- DELETE LOGIC ---
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM employees WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);

    // ✅ keep search after delete
    $q = trim($_GET['q'] ?? '');
    header("Location: employees.php" . ($q !== '' ? "?q=" . urlencode($q) : ""));
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Employees | ENSLP IMS</title>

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
      font-family:Inter, system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
      background:var(--bg);
      margin:0;
      color:var(--text);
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

    .toolbar{
      border:1px solid var(--line);
      background:var(--card);
      border-radius:18px;
      padding:14px;
      box-shadow: var(--shadow);
      margin-bottom:14px;
    }

    .searchbox{
      border-radius:999px !important;
      padding:10px 14px !important;
      border:1px solid var(--line) !important;
      background:#fff !important;
      min-width:260px;
    }
    .searchbox:focus{
      border-color: rgba(13,110,253,.55) !important;
      box-shadow: 0 0 0 5px rgba(13,110,253,.12) !important;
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

    .salary{
      font-weight:900;
      white-space:nowrap;
    }

    .muted2{ color:var(--muted); font-size:12px; }

    .icon-btn{
      border-radius:999px !important;
      padding:8px 12px !important;
      font-weight:900;
      line-height:1;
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

    .form-label{
      font-weight:800;
      color:var(--muted);
      font-size:12px;
      text-transform:uppercase;
      letter-spacing:.4px;
    }
    .form-control, .form-select{
      border-radius:14px !important;
      border:1px solid var(--line) !important;
      padding:10px 12px !important;
    }
    .form-control:focus, .form-select:focus{
      border-color: rgba(13,110,253,.55) !important;
      box-shadow: 0 0 0 5px rgba(13,110,253,.12) !important;
    }

    .alert{
      border-radius:16px;
      border:1px solid var(--line);
      box-shadow: var(--shadow);
    }

    @media (max-width: 992px){
      .main-content{ margin-left:0; }
      .searchbox{ min-width: 180px; width: 100%; }
    }
  </style>
</head>

<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">

  <div class="hero d-flex justify-content-between align-items-start flex-wrap gap-3">
    <div>
      <div class="page-title">Employee Management</div>
      <div class="page-sub"></div>
    </div>

    <button class="btn btn-blue pill" data-bs-toggle="modal" data-bs-target="#addModal">
      <i class="bi bi-person-plus-fill me-1"></i> Add Employee
    </button>
  </div>

  <div class="toolbar d-flex justify-content-between align-items-center flex-wrap gap-2">
    <form method="GET" class="d-flex gap-2 m-0 flex-wrap align-items-center">
      <input
        type="text"
        name="q"
        class="form-control searchbox"
        placeholder="Search name, position, dept, contact..."
        value="<?= htmlspecialchars($_GET['q'] ?? '') ?>"
      >
      <button class="btn btn-blue pill" type="submit" title="Search">
        <i class="bi bi-search me-1"></i> Search
      </button>
      <?php if (!empty($_GET['q'])): ?>
        <a href="employees.php" class="btn btn-light pill" style="border:1px solid var(--line);">
          Clear
        </a>
      <?php endif; ?>
    </form>

    <div class="muted2">
      Showing
      <?php
        // quick count without extra query: show rows displayed (after fetch below)
        // we'll print placeholder now; updated after table render not necessary
      ?>
      <b><?= isset($get) ? (int)$get->rowCount() : '' ?></b>
      record(s)
    </div>
  </div>

  <div class="table-container">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th>Full Name</th>
          <th>Position</th>
          <th>Department</th>
          <th>Status</th>
          <th>Date Hired</th>
          <th>Salary Type</th>
          <th>Salary</th>
          <th>Contact</th>
          <th class="text-center">Action</th>
        </tr>
      </thead>

      <tbody>
        <?php
        // ✅ SEARCH FILTER
        $q = trim($_GET['q'] ?? '');
        if ($q !== '') {
          $like = "%$q%";
          $get = $conn->prepare("
              SELECT * FROM employees
              WHERE full_name LIKE ?
                 OR position LIKE ?
                 OR department LIKE ?
                 OR contact_no LIKE ?
              ORDER BY full_name ASC
          ");
          $get->execute([$like, $like, $like, $like]);
        } else {
          $get = $conn->query("SELECT * FROM employees ORDER BY full_name ASC");
        }

        if($get->rowCount() > 0):
          while($row = $get->fetch()):
            $stype = $row['salary_type'] ?? '';
            $samt  = (float)($row['salary_amount'] ?? 0);

            // fallback for old records
            if ($stype === '' || $samt <= 0) {
              $oldMonthly = (float)($row['monthly_salary'] ?? 0);
              $oldDaily   = (float)($row['daily_rate'] ?? 0);
              if ($oldMonthly > 0) { $stype = 'Monthly'; $samt = $oldMonthly; }
              else { $stype = 'Daily'; $samt = $oldDaily; }
            }
        ?>
          <tr>
            <td>
              <div class="fw-bold"><?= htmlspecialchars($row['full_name']) ?></div>
              <div class="muted2">ID: <?= (int)$row['id'] ?></div>
            </td>

            <td><span class="badge-soft"><span class="dot"></span><?= htmlspecialchars($row['position']) ?></span></td>
            <td><span class="badge-soft"><span class="dot"></span><?= htmlspecialchars($row['department'] ?? '') ?></span></td>
            <td><span class="badge-soft"><span class="dot"></span><?= htmlspecialchars($row['employment_status'] ?? '') ?></span></td>
            <td><?= htmlspecialchars($row['date_hired'] ?? '') ?></td>
            <td><span class="badge-soft"><span class="dot"></span><?= htmlspecialchars($stype) ?></span></td>
            <td class="salary">₱ <?= money2($samt) ?></td>
            <td class="muted2"><?= htmlspecialchars($row['contact_no'] ?? '') ?></td>

            <td class="text-center">
              <button
                type="button"
                class="btn btn-outline-primary icon-btn btn-edit"
                data-bs-toggle="modal"
                data-bs-target="#editModal"
                data-id="<?= (int)$row['id'] ?>"
                data-full_name="<?= htmlspecialchars($row['full_name'] ?? '', ENT_QUOTES) ?>"
                data-position="<?= htmlspecialchars($row['position'] ?? '', ENT_QUOTES) ?>"
                data-department="<?= htmlspecialchars($row['department'] ?? '', ENT_QUOTES) ?>"
                data-status="<?= htmlspecialchars($row['employment_status'] ?? '', ENT_QUOTES) ?>"
                data-date_hired="<?= htmlspecialchars($row['date_hired'] ?? '', ENT_QUOTES) ?>"
                data-salary_type="<?= htmlspecialchars($stype, ENT_QUOTES) ?>"
                data-salary_amount="<?= htmlspecialchars((string)$samt, ENT_QUOTES) ?>"
                data-contact_no="<?= htmlspecialchars($row['contact_no'] ?? '', ENT_QUOTES) ?>"
                title="Edit"
              >
                <i class="bi bi-pencil-square me-1"></i> Edit
              </button>

              <a
                href="?delete=<?= (int)$row['id'] ?>&q=<?= urlencode($_GET['q'] ?? '') ?>"
                class="btn btn-outline-danger icon-btn"
                onclick="return confirm('Remove this employee?')"
                title="Delete"
              >
                <i class="bi bi-trash3 me-1"></i> Delete
              </a>
            </td>
          </tr>
        <?php endwhile; else: ?>
          <tr>
            <td colspan="9" class="text-center py-4 text-muted">
              <?= $q !== '' ? "No results found for: " . htmlspecialchars($q) : "No employee records found." ?>
            </td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

</div>

<!-- EDIT MODAL -->
<div class="modal fade" id="editModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <form method="POST" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Edit Employee</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
        <input type="hidden" name="employee_id" id="edit_employee_id">

        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Name</label>
            <input type="text" name="full_name" id="edit_full_name" class="form-control" required>
          </div>

          <div class="col-md-6">
            <label class="form-label">Contact</label>
            <input type="text" name="contact_no" id="edit_contact_no" class="form-control">
          </div>

          <div class="col-md-6">
            <label class="form-label">Position</label>
            <select name="position" id="edit_position" class="form-select" required>
              <option>Technician</option>
              <option>Production Operator</option>
              <option>Accounting</option>
              <option>Nurse</option>
              <option>Admin</option>
            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label">Department</label>
            <select name="department" id="edit_department" class="form-select" required>
              <option>Production</option>
              <option>Accounting</option>
              <option>Warehouse</option>
              <option>Administration</option>
              <option>Medical/ Health Services</option>
              <option>Delivery</option>
            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label">Employment Status</label>
            <select name="employment_status" id="edit_employment_status" class="form-select" required>
              <option>Regular</option>
              <option>Probationary</option>
              <option>Contractual</option>
              <option>Part-time</option>
            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label">Date Hired</label>
            <input type="date" name="date_hired" id="edit_date_hired" class="form-control" required>
          </div>

          <div class="col-md-6">
            <label class="form-label">Salary Type</label>
            <select name="salary_type" id="edit_salary_type" class="form-select" required>
              <option value="Daily">Daily Rate</option>
              <option value="Monthly">Monthly Salary</option>
            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label" id="edit_salary_amount_label">Salary Amount</label>
            <input type="number" name="salary_amount" id="edit_salary_amount" step="0.01" min="0.01" class="form-control" required>
          </div>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-light pill" style="border:1px solid var(--line);" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" name="update_employee" class="btn btn-blue pill">Save Changes</button>
      </div>
    </form>
  </div>
</div>

<!-- ADD MODAL -->
<div class="modal fade" id="addModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <form method="POST" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">New Employee</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Name</label>
            <input type="text" name="full_name" class="form-control" required>
          </div>

          <div class="col-md-6">
            <label class="form-label">Contact</label>
            <input type="text" name="contact_no" class="form-control">
          </div>

          <div class="col-md-6">
            <label class="form-label">Position</label>
            <select name="position" class="form-select" required>
              <option>Technician</option>
              <option>Production Operator</option>
              <option>Accounting</option>
              <option>Nurse</option>
              <option>Admin</option>
            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label">Department</label>
            <select name="department" class="form-select" required>
              <option value="" selected disabled>Select department</option>
              <option>Production</option>
              <option>Accounting</option>
              <option>Warehouse</option>
              <option>Administration</option>
              <option>Medical/ Health Services</option>
              <option>Delivery</option>
            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label">Employment Status</label>
            <select name="employment_status" class="form-select" required>
              <option value="" selected disabled>Select status</option>
              <option>Regular</option>
              <option>Probationary</option>
              <option>Contractual</option>
              <option>Part-time</option>
            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label">Date Hired</label>
            <input type="date" name="date_hired" class="form-control" required>
          </div>

          <div class="col-md-6">
            <label class="form-label">Salary Type</label>
            <select name="salary_type" id="salary_type" class="form-select" required>
              <option value="" selected disabled>Select type</option>
              <option value="Daily">Daily Rate</option>
              <option value="Monthly">Monthly Salary</option>
            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label" id="salary_amount_label">Salary Amount</label>
            <input type="number" name="salary_amount" id="salary_amount" step="0.01" min="0.01"
                   class="form-control" placeholder="e.g. 550.00" required>
          </div>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-light pill" style="border:1px solid var(--line);" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" name="add_employee" class="btn btn-blue pill">Save Record</button>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
function labelFor(type){
  if (type === 'Daily') return 'Daily Rate';
  if (type === 'Monthly') return 'Monthly Salary';
  return 'Salary Amount';
}

document.addEventListener('click', function (e) {
  const btn = e.target.closest('.btn-edit');
  if (!btn) return;

  document.getElementById('edit_employee_id').value = btn.dataset.id || '';
  document.getElementById('edit_full_name').value = btn.dataset.full_name || '';
  document.getElementById('edit_position').value = btn.dataset.position || '';
  document.getElementById('edit_department').value = btn.dataset.department || '';
  document.getElementById('edit_employment_status').value = btn.dataset.status || '';
  document.getElementById('edit_date_hired').value = btn.dataset.date_hired || '';

  const st = btn.dataset.salary_type || 'Daily';
  const sa = btn.dataset.salary_amount || '';

  document.getElementById('edit_salary_type').value = st;
  document.getElementById('edit_salary_amount').value = sa;
  document.getElementById('edit_salary_amount_label').textContent = labelFor(st);

  document.getElementById('edit_contact_no').value = btn.dataset.contact_no || '';
});

// add modal label change
const salaryType = document.getElementById('salary_type');
const salaryLabel = document.getElementById('salary_amount_label');
if (salaryType && salaryLabel) {
  salaryType.addEventListener('change', () => {
    salaryLabel.textContent = labelFor(salaryType.value);
  });
}

// edit modal label change
const editSalaryType = document.getElementById('edit_salary_type');
const editSalaryLabel = document.getElementById('edit_salary_amount_label');
if (editSalaryType && editSalaryLabel) {
  editSalaryType.addEventListener('change', () => {
    editSalaryLabel.textContent = labelFor(editSalaryType.value);
  });
}
</script>

</body>
</html>
