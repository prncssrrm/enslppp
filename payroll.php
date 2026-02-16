<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include 'config.php';

$q = trim($_GET['q'] ?? '');

function num($v){ return is_numeric($v) ? (float)$v : 0.0; }
function money2($v){ return number_format((float)$v, 2); }

function monthlyBaseForContrib(string $salary_type, float $salary_amount): float {
  if ($salary_type === 'Monthly') return $salary_amount;
  return $salary_amount * 26;
}

/* ================= SAVE ================= */
if (isset($_POST['add_payroll'])) {

    $employee_id   = (int)($_POST['employee_id'] ?? 0);
    $period_start  = $_POST['period_start'] ?? null;
    $period_end    = $_POST['period_end'] ?? null;
    $days_worked   = (float)($_POST['days_worked'] ?? 0);
    $ot_hours      = (float)($_POST['overtime_hours'] ?? 0);
    $ot_rate       = (float)($_POST['overtime_rate'] ?? 0);
    $allowances       = (float)($_POST['allowances'] ?? 0);
    $other_deductions = (float)($_POST['other_deductions'] ?? 0);

    $stmt = $conn->prepare("
      SELECT salary_type, salary_amount, daily_rate, monthly_salary
      FROM employees WHERE id = ? LIMIT 1
    ");
    $stmt->execute([$employee_id]);
    $emp = $stmt->fetch();

    $salary_type   = $emp['salary_type'] ?? '';
    $salary_amount = num($emp['salary_amount'] ?? 0);

    if ($salary_type === '' || $salary_amount <= 0) {
      $oldMonthly = num($emp['monthly_salary'] ?? 0);
      $oldDaily   = num($emp['daily_rate'] ?? 0);
      if ($oldMonthly > 0) { $salary_type = 'Monthly'; $salary_amount = $oldMonthly; }
      else { $salary_type = 'Daily'; $salary_amount = $oldDaily; }
    }

    $overtime_pay = $ot_hours * $ot_rate;

    if ($salary_type === 'Daily') {
      $basic_pay = $salary_amount * $days_worked;
    } else {
      $basic_pay = $salary_amount / 2;
    }

    $monthly_base = monthlyBaseForContrib($salary_type, $salary_amount);

    $philhealth = round($monthly_base * 0.025, 2);
    $pagibig    = round(min($monthly_base * 0.02, 100), 2);
    $sss        = round($monthly_base * 0.045, 2);

    $gross = $basic_pay + $overtime_pay + $allowances;
    $total_deductions = $sss + $philhealth + $pagibig + $other_deductions;
    $net = $gross - $total_deductions;

    $ins = $conn->prepare("
        INSERT INTO payroll 
        (employee_id, period_start, period_end, days_worked, overtime_hours, overtime_rate,
         allowances, sss, philhealth, pagibig, other_deductions,
         basic_pay, overtime_pay, gross_pay, net_pay, pay_type)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'REGULAR')
    ");
    $ins->execute([
        $employee_id, $period_start, $period_end,
        $days_worked, $ot_hours, $ot_rate,
        $allowances, $sss, $philhealth, $pagibig, $other_deductions,
        $basic_pay, $overtime_pay, $gross, $net
    ]);

    header("Location: payroll.php" . ($q !== '' ? "?q=" . urlencode($q) : ""));
    exit();
}

/* ================= DELETE ================= */
if (isset($_GET['delete'])) {
    $id = (int)($_GET['delete'] ?? 0);
    $del = $conn->prepare("DELETE FROM payroll WHERE id = ? LIMIT 1");
    $del->execute([$id]);
    header("Location: payroll.php" . ($q !== '' ? "?q=" . urlencode($q) : ""));
    exit();
}

/* ================= EMPLOYEES ================= */
$emps = $conn->query("
  SELECT id, full_name, department, salary_type, salary_amount, daily_rate, monthly_salary
  FROM employees ORDER BY full_name ASC
")->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Payroll | ENSLP IMS</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap" rel="stylesheet">

<style>
:root{
  --primary:#0d6efd;
  --primary-dark:#1e40af;
  --bg:#f7f9fc;
  --card:#ffffff;
  --border:#e5e7eb;
  --text:#0f172a;
  --muted:#64748b;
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

/* HERO */
.hero{
  border:1px solid var(--border);
  background:linear-gradient(135deg,#ffffff 0%, #eaf2ff 100%);
  border-radius:20px;
  padding:20px 22px;
  box-shadow:var(--shadow);
  margin-bottom:14px;
}
.hero .title{
  display:flex;
  align-items:center;
  gap:14px;
}
.hero .icon{
  width:46px;
  height:46px;
  border-radius:16px;
  display:flex;
  align-items:center;
  justify-content:center;
  background:rgba(13,110,253,.12);
  color:var(--primary);
  font-size:22px;
}
.hero h4{
  margin:0;
  font-weight:900;
  letter-spacing:-.2px;
}
.hero .sub{
  color:var(--muted);
  font-size:.9rem;
  margin-top:4px;
}

/* BUTTONS */
.pill{ border-radius:999px !important; font-weight:900; }
.btn-blue{
  background:var(--primary) !important;
  border:0 !important;
  color:#fff !important;
  box-shadow: 0 10px 22px rgba(13,110,253,.22);
}
.btn-blue:hover{ filter:brightness(.98); color:#fff !important; }
.btn-soft{
  background:#fff !important;
  border:1px solid var(--border) !important;
  color:var(--text) !important;
}
.btn-soft:hover{ background:#fbfdff !important; }

/* TABLE */
.table-container{
  background:var(--card);
  border-radius:18px;
  border:1px solid var(--border);
  overflow:hidden;
  box-shadow:var(--shadow);
}
.table thead th{
  background:#f5f8ff !important;
  border-bottom:1px solid var(--border);
  font-size:12px;
  letter-spacing:.4px;
  text-transform:uppercase;
  color:var(--muted);
  padding:12px 14px !important;
  white-space:nowrap;
}
.table tbody td{
  padding:12px 14px !important;
  font-size:.92rem;
  vertical-align:middle;
  border-bottom:1px solid var(--border);
}
.table-hover tbody tr:hover{ background:#fbfdff; }

/* BADGES */
.badge-soft{
  border:1px solid var(--border);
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
.dot{ width:8px; height:8px; border-radius:50%; background:var(--primary); }
.money{
  font-weight:900;
  letter-spacing:.2px;
}
.money.net{ color:var(--primary); }

/* MODAL */
.modal-content{
  border-radius:18px !important;
  border:1px solid var(--border) !important;
  box-shadow:var(--shadow) !important;
}
.modal-header{
  border-bottom:1px solid var(--border) !important;
  background:linear-gradient(135deg,#ffffff 0%, #eaf2ff 100%);
}
.modal-title{ font-weight:900; }
.modal-footer{ border-top:1px solid var(--border) !important; }

.modal-label{
  font-size:12px;
  font-weight:900;
  color:var(--muted);
  text-transform:uppercase;
  letter-spacing:.4px;
}
.modal-input{
  border-radius:14px !important;
  border:1px solid var(--border) !important;
  padding:10px 12px !important;
}
.modal-input:focus{
  border-color:rgba(13,110,253,.55) !important;
  box-shadow:0 0 0 5px rgba(13,110,253,.12) !important;
}

.section-title{
  font-size:12px;
  font-weight:900;
  text-transform:uppercase;
  letter-spacing:.4px;
  color:var(--primary);
  margin-top:8px;
  margin-bottom:6px;
}

.info-box{
  background:#f5f8ff;
  border:1px solid rgba(13,110,253,.18);
  border-radius:16px;
  padding:12px 14px;
}

.btn-save{
  background:var(--primary) !important;
  border:0 !important;
  border-radius:999px !important;
  padding:12px;
  font-weight:900;
  color:#fff !important;
  box-shadow:0 10px 22px rgba(13,110,253,.22);
}
.btn-save:hover{ filter:brightness(.98); }

@media(max-width:992px){
  .main-content{ margin-left:0; }
}
</style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">

  <div class="hero d-flex justify-content-between align-items-start flex-wrap gap-3">
    <div class="title">
      <div class="icon"><i class="bi bi-wallet2"></i></div>
      <div>
        <h4>Payroll</h4>
        <div class="sub"></div>
      </div>
    </div>

    <button class="btn btn-blue pill px-4" data-bs-toggle="modal" data-bs-target="#addPayrollModal">
      <i class="bi bi-plus-lg me-1"></i> New Payroll
    </button>
  </div>

  <div class="table-container">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th>Employee</th>
          <th>Department</th>
          <th>Cutoff</th>
          <th>Gross</th>
          <th>Net</th>
          <th class="text-center">Action</th>
        </tr>
      </thead>
      <tbody>
      <?php
      $stmt = $conn->query("
        SELECT pr.*, e.full_name, e.department
        FROM payroll pr
        JOIN employees e ON e.id = pr.employee_id
        ORDER BY pr.id DESC
      ");
      while($row=$stmt->fetch()):
      ?>
        <tr>
          <td class="fw-bold"><?= htmlspecialchars($row['full_name']) ?></td>
          <td><span class="badge-soft"><span class="dot"></span><?= htmlspecialchars($row['department']) ?></span></td>
          <td class="text-muted"><?= $row['period_start']?> to <?= $row['period_end']?></td>
          <td class="money">₱ <?= money2($row['gross_pay'])?></td>
          <td class="money net">₱ <?= money2($row['net_pay'])?></td>
          <td class="text-center">
            <a href="payslip.php?id=<?= $row['id']?>" class="btn btn-sm btn-soft pill" title="Print Payslip">
              <i class="bi bi-printer me-1"></i> Print
            </a>
            <a href="?delete=<?= $row['id']?>" onclick="return confirm('Delete?')" class="btn btn-sm btn-outline-danger pill" title="Delete">
              <i class="bi bi-trash me-1"></i> Delete
            </a>
          </td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>

</div>

<!-- MODAL -->
<div class="modal fade" id="addPayrollModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <form method="POST" class="modal-content border-0">

      <div class="modal-header">
        <div>
          <h5 class="modal-title mb-0">New Payroll</h5>
          <div class="text-muted small">Fill in payroll details for this cutoff</div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">

        <!-- EMPLOYEE -->
        <div class="mb-3">
          <label class="modal-label">Employee</label>
          <select name="employee_id" class="form-select modal-input" required>
            <option value="" disabled selected>Select employee</option>
            <?php foreach($emps as $e): ?>
              <option value="<?= (int)$e['id'] ?>">
                <?= htmlspecialchars($e['full_name']) ?> (<?= htmlspecialchars($e['department'] ?? '-') ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- PERIOD -->
        <div class="section-title">Period</div>
        <div class="row g-2 mb-3">
          <div class="col-md-6">
            <label class="modal-label">Period Start</label>
            <input type="date" name="period_start" class="form-control modal-input" required>
          </div>
          <div class="col-md-6">
            <label class="modal-label">Period End</label>
            <input type="date" name="period_end" class="form-control modal-input" required>
          </div>
        </div>

        <!-- WORK -->
        <div class="section-title">Work</div>

        <div class="mb-3">
          <label class="modal-label">Days Worked</label>
          <input type="number" name="days_worked" step="0.5" min="0"
                 class="form-control modal-input"
                 placeholder="e.g. 10" required>
          <div class="form-text">
            Tip: For Monthly employees, basic pay = Monthly / 2 (semi-monthly).
          </div>
        </div>

        <div class="row g-2 mb-3">
          <div class="col-md-6">
            <label class="modal-label">Overtime Hours</label>
            <input type="number" name="overtime_hours" step="0.5" min="0"
                   class="form-control modal-input"
                   placeholder="e.g. 2.5"
                   value="0">
          </div>
          <div class="col-md-6">
            <label class="modal-label">Overtime Rate (per hour)</label>
            <input type="number" name="overtime_rate" step="0.01" min="0"
                   class="form-control modal-input"
                   placeholder="e.g. 75.00"
                   value="0">
          </div>
        </div>

        <!-- EXTRAS -->
        <div class="section-title">Extras</div>

        <div class="row g-2 mb-3">
          <div class="col-md-6">
            <label class="modal-label">Allowances</label>
            <input type="number" name="allowances" step="0.01" min="0"
                   class="form-control modal-input"
                   placeholder="e.g. 500.00"
                   value="0">
          </div>
          <div class="col-md-6">
            <label class="modal-label">Other Deductions</label>
            <input type="number" name="other_deductions" step="0.01" min="0"
                   class="form-control modal-input"
                   placeholder="e.g. cash advance / loan"
                   value="0">
          </div>
        </div>

        <!-- INFO -->
        <div class="info-box">
          <div class="fw-bold mb-1">Auto Deductions</div>
          <small class="text-muted">
            SSS / PhilHealth / Pag-IBIG are computed automatically from monthly base.
          </small>
        </div>

      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-soft pill" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" name="add_payroll" class="btn-save w-100">
          <i class="bi bi-check2-circle me-1"></i> Save Payroll
        </button>
      </div>

    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
