<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include 'config.php';

$year = (int)($_GET['year'] ?? date('Y'));
$message = "";

/*
|--------------------------------------------------------------------------
| GENERATE 13TH MONTH PAY
|--------------------------------------------------------------------------
*/
if (isset($_POST['generate_13th'])) {

    $year = (int)$_POST['year'];

    // Get all employees with monthly salary
    $emps = $conn->query("
        SELECT id, full_name, monthly_salary
        FROM employees
        WHERE monthly_salary > 0
        ORDER BY full_name ASC
    ")->fetchAll();

    foreach ($emps as $e) {

        $employee_id = $e['id'];

        // Compute total BASIC PAY for the year
        $stmt = $conn->prepare("
            SELECT SUM(basic_pay) as total_basic
            FROM payroll
            WHERE employee_id = ?
              AND YEAR(period_start) = ?
              AND pay_type = 'REGULAR'
        ");
        $stmt->execute([$employee_id, $year]);
        $row = $stmt->fetch();

        $total_basic = (float)($row['total_basic'] ?? 0);

        if ($total_basic <= 0) continue;

        $thirteenth = $total_basic / 12;

        // Check if already generated
        $check = $conn->prepare("
            SELECT id FROM payroll
            WHERE employee_id = ?
              AND pay_type = '13TH'
              AND YEAR(period_start) = ?
            LIMIT 1
        ");
        $check->execute([$employee_id, $year]);

        if ($check->rowCount() == 0) {

            $ins = $conn->prepare("
                INSERT INTO payroll
                (employee_id, period_start, period_end,
                 basic_pay, sss, philhealth, pagibig,
                 total_deductions, net_pay, pay_type)
                VALUES (?, ?, ?, ?, 0, 0, 0, 0, ?, '13TH')
            ");

            $ins->execute([
                $employee_id,
                "$year-12-01",
                "$year-12-31",
                $thirteenth,
                $thirteenth
            ]);
        }
    }

    $message = "13th Month Pay generated successfully for year $year.";
}

/* ================= UI STATS (display only) ================= */
$stats_total = 0;
$stats_count = 0;

try {
  $st = $conn->prepare("
    SELECT COUNT(*) as cnt, COALESCE(SUM(basic_pay),0) as total
    FROM payroll
    WHERE pay_type='13TH' AND YEAR(period_start)=?
  ");
  $st->execute([$year]);
  $srow = $st->fetch();
  $stats_count = (int)($srow['cnt'] ?? 0);
  $stats_total = (float)($srow['total'] ?? 0);
} catch (Throwable $e) {}

$emp_monthly_count = 0;
try {
  $emc = $conn->query("SELECT COUNT(*) as c FROM employees WHERE monthly_salary > 0")->fetch();
  $emp_monthly_count = (int)($emc['c'] ?? 0);
} catch (Throwable $e) {}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>13th Month Pay | ENSLP IMS</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap" rel="stylesheet">

  <style>
    :root{
      --primary:#2563eb;
      --primary-700:#1d4ed8;
      --primary-900:#1e3a8a;
      --primary-50:#eff6ff;

      --bg:#f5f8ff;
      --card:#ffffff;
      --border:#e6eefc;

      --text:#0f172a;
      --muted:#64748b;

      --shadow:0 16px 34px rgba(37,99,235,.12);
      --shadow-sm:0 10px 22px rgba(15,23,42,.07);

      --radius:20px;
    }

    body{
      background:
        radial-gradient(1100px 520px at 15% -12%, rgba(37,99,235,.14), transparent 60%),
        radial-gradient(900px 520px at 95% 0%, rgba(37,99,235,.10), transparent 60%),
        var(--bg);
      font-family: Inter, ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, Arial, "Noto Sans", "Helvetica Neue", sans-serif;
      color:var(--text);
    }

    .main-content{
      margin-left:260px;
      padding:28px 30px;
      min-height:100vh;
    }

    /* header */
    .header-card{
      background:
        radial-gradient(800px 220px at 100% 0%, rgba(37,99,235,.10), transparent 60%),
        linear-gradient(180deg,#fff, rgba(255,255,255,.92));
      border:1px solid var(--border);
      border-radius: var(--radius);
      padding:18px 18px;
      box-shadow: var(--shadow-sm);
      display:flex;
      align-items:center;
      justify-content:space-between;
      gap:14px;
      margin-bottom:16px;
      overflow:hidden;
      position:relative;
    }

    .header-left{
      display:flex;
      align-items:center;
      gap:12px;
      min-width: 0;
    }
    .header-icon{
      width:48px;
      height:48px;
      border-radius:16px;
      display:grid;
      place-items:center;
      background: var(--primary-50);
      border:1px solid rgba(37,99,235,.18);
      color: var(--primary);
      font-size:22px;
      box-shadow: 0 10px 20px rgba(37,99,235,.14);
      flex:0 0 auto;
    }

    .page-title{
      font-size:1.45rem;
      font-weight:900;
      margin:0;
      letter-spacing:-.2px;
      line-height:1.15;
    }
    .page-sub{
      color:var(--muted);
      font-size:.88rem;
      margin-top:3px;
      font-weight:600;
    }

    .pill{
      display:inline-flex;
      align-items:center;
      gap:8px;
      padding:9px 12px;
      border-radius:999px;
      background:#fff;
      border:1px solid var(--border);
      box-shadow:0 10px 20px rgba(15,23,42,.04);
      color:var(--primary-900);
      font-weight:900;
      font-size:.85rem;
      white-space:nowrap;
    }
    .pill i{ color:var(--primary); }

    /* alerts */
    .alert{
      border-radius:16px;
      font-weight:700;
      box-shadow: 0 10px 18px rgba(15,23,42,.05);
      border:1px solid var(--border);
    }
    .alert-success{
      background: linear-gradient(180deg,#ecfdf5,#e8fbf0);
      border-color: rgba(16,185,129,.28);
      color:#0f5132;
    }

    /* stats */
    .stats-grid{
      display:grid;
      grid-template-columns: repeat(3, minmax(0,1fr));
      gap:12px;
      margin: 12px 0 18px;
    }
    .stat{
      background:#fff;
      border:1px solid var(--border);
      border-radius: var(--radius);
      padding:14px 14px;
      box-shadow: var(--shadow-sm);
      display:flex;
      align-items:center;
      justify-content:space-between;
      gap:10px;
      position:relative;
      overflow:hidden;
    }
    .stat::after{
      content:"";
      position:absolute;
      width:180px;height:180px;
      border-radius:50%;
      right:-90px; top:-110px;
      background: rgba(37,99,235,.08);
    }
    .stat .k{
      color:var(--muted);
      font-size:.74rem;
      font-weight:900;
      letter-spacing:.65px;
      text-transform:uppercase;
    }
    .stat .v{
      font-weight:900;
      font-size:1.2rem;
      margin-top:5px;
      letter-spacing:-.2px;
    }
    .stat .ico{
      width:42px;height:42px;
      border-radius:16px;
      background: var(--primary-50);
      border:1px solid rgba(37,99,235,.18);
      display:grid;
      place-items:center;
      color: var(--primary);
      box-shadow:0 10px 18px rgba(37,99,235,.10);
      flex:0 0 auto;
    }

    /* layout grid below */
    .grid2{
      display:grid;
      grid-template-columns: 520px minmax(0,1fr);
      gap:16px;
      align-items:start;
    }

    /* generator card */
    .cardx{
      background:var(--card);
      border:1px solid var(--border);
      border-radius: var(--radius);
      padding:18px;
      box-shadow: var(--shadow);
    }

    .labelx{
      font-size:.72rem;
      letter-spacing:.7px;
      color:var(--muted);
      font-weight:900;
      text-transform:uppercase;
      margin-bottom:8px;
      display:block;
    }
    .form-control{
      border-radius:14px;
      border:1px solid var(--border);
      padding:12px 12px;
      box-shadow: 0 2px 12px rgba(15,23,42,.03);
    }
    .form-control:focus{
      border-color: rgba(37,99,235,.55);
      box-shadow: 0 0 0 .22rem rgba(37,99,235,.18);
    }

    .btn-primaryx{
      background: linear-gradient(180deg, var(--primary), var(--primary-700));
      border:none;
      border-radius:14px;
      padding:12px 14px;
      font-weight:900;
      letter-spacing:.2px;
      box-shadow:0 16px 26px rgba(37,99,235,.24);
    }
    .btn-primaryx:hover{ filter:brightness(.99); transform: translateY(-1px); }
    .btn-primaryx:active{ transform: translateY(0); }

    .hint{
      display:flex;
      align-items:flex-start;
      gap:10px;
      margin-top:10px;
      padding:10px 12px;
      border-radius:16px;
      background: #fbfdff;
      border: 1px solid var(--border);
      color: var(--muted);
      font-size: .88rem;
      font-weight:600;
    }
    .hint i{ color:var(--primary); margin-top:2px; }

    /* table */
    .table-head{
      display:flex;
      justify-content:space-between;
      align-items:flex-end;
      gap:12px;
      margin: 2px 0 10px;
    }
    .table-title{
      font-weight:900;
      margin:0;
      letter-spacing:-.2px;
    }
    .table-sub{
      color:var(--muted);
      font-weight:600;
      font-size:.92rem;
    }

    .table-wrap{
      background:var(--card);
      border:1px solid var(--border);
      border-radius: var(--radius);
      overflow:hidden;
      box-shadow: var(--shadow-sm);
    }
    table{ margin:0; }
    .table thead th{
      font-size:.72rem;
      text-transform:uppercase;
      color:#475569;
      letter-spacing:.8px;
      padding:14px 16px !important;
      background: linear-gradient(180deg,#f8fbff,#eef4ff);
      border-bottom:1px solid var(--border) !important;
      white-space:nowrap;
    }
    .table tbody td{
      padding:14px 16px !important;
      border-bottom:1px solid #f1f5ff;
      font-size:.93rem;
      vertical-align:middle;
    }
    .table tbody tr:hover{ background:#f3f7ff; }

    .year-pill{
      display:inline-flex;
      align-items:center;
      gap:8px;
      padding:6px 10px;
      border-radius:999px;
      background: var(--primary-50);
      border:1px solid rgba(37,99,235,.20);
      color:#1e3a8a;
      font-weight:900;
      font-size:.8rem;
    }
    .amt{
      font-weight:900;
      color:#0f172a;
    }
    .amt small{
      color:var(--muted);
      font-weight:800;
      margin-right:6px;
    }

    @media (max-width: 992px){
      .main-content{ margin-left:0; padding:18px 14px; }
      .stats-grid{ grid-template-columns: 1fr; }
      .grid2{ grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">

  <!-- Header -->
  <div class="header-card">
    <div class="header-left">
      <div class="header-icon"><i class="bi bi-gift"></i></div>
      <div style="min-width:0;">
        <h4 class="page-title">13th Month Pay</h4>
        <div class="page-sub"></div>
      </div>
    </div>

    <div class="d-flex gap-2 flex-wrap">
      <div class="pill"><i class="bi bi-calendar3"></i> Year: <?= (int)$year ?></div>
      <div class="pill"><i class="bi bi-shield-check"></i> Auto Safe</div>
    </div>
  </div>

  <?php if($message): ?>
    <div class="alert alert-success mb-3"><i class="bi bi-check2-circle me-1"></i><?= htmlspecialchars($message) ?></div>
  <?php endif; ?>

  <!-- Stats -->
  <div class="stats-grid">
    <div class="stat">
      <div>
        <div class="k">Employees (Monthly)</div>
        <div class="v"><?= (int)$emp_monthly_count ?></div>
      </div>
      <div class="ico"><i class="bi bi-people"></i></div>
    </div>

    <div class="stat">
      <div>
        <div class="k">Generated (This Year)</div>
        <div class="v"><?= (int)$stats_count ?></div>
      </div>
      <div class="ico"><i class="bi bi-check2-circle"></i></div>
    </div>

    <div class="stat">
      <div>
        <div class="k">Total Amount (This Year)</div>
        <div class="v">₱ <?= number_format((float)$stats_total, 2) ?></div>
      </div>
      <div class="ico"><i class="bi bi-cash-coin"></i></div>
    </div>
  </div>

  <div class="grid2">

    <!-- Generator -->
    <div class="cardx">
      <div class="d-flex align-items-center justify-content-between mb-2">
        <div>
          <div class="fw-bold" style="font-size:1.05rem;">Generate</div>
          <div class="text-muted" style="font-size:.9rem;">Select year then generate records</div>
        </div>
        <span class="year-pill"><i class="bi bi-calendar2-week"></i><?= (int)$year ?></span>
      </div>

      <form method="POST">
        <label class="labelx">Select Year</label>
        <input type="number" name="year" class="form-control mb-3" value="<?= (int)$year ?>" required>

        <button type="submit" name="generate_13th" class="btn btn-primaryx w-100">
          <i class="bi bi-magic me-1"></i> Generate 13th Month
        </button>

        <div class="hint">
          <i class="bi bi-info-circle"></i>
          <div>
            <div class="mt-1" style="font-size:.82rem;">
              Uses total <b>REGULAR</b> basic pay for the year ÷ 12.
            </div>
          </div>
        </div>
      </form>
    </div>

    <!-- List -->
    <div>
      <div class="table-head">
        <div>
          <h6 class="table-title">Generated Records</h6>
          <div class="table-sub">All 13th month entries (latest first)</div>
        </div>
      </div>

      <div class="table-wrap">
        <table class="table table-hover align-middle">
          <thead>
            <tr>
              <th style="width:55%;">Employee</th>
              <th style="width:20%;">Year</th>
              <th class="text-end" style="width:25%;">Amount</th>
            </tr>
          </thead>
          <tbody>
          <?php
            $list = $conn->prepare("
              SELECT p.*, e.full_name
              FROM payroll p
              JOIN employees e ON e.id = p.employee_id
              WHERE p.pay_type = '13TH'
              ORDER BY p.period_start DESC
            ");
            $list->execute();

            if ($list->rowCount() > 0):
              while($r = $list->fetch()):
          ?>
            <tr>
              <td class="fw-semibold"><?= htmlspecialchars($r['full_name']) ?></td>
              <td>
                <span class="year-pill">
                  <i class="bi bi-calendar3"></i><?= (int)date('Y', strtotime($r['period_start'])) ?>
                </span>
              </td>
              <td class="text-end amt">
                <small>₱</small><?= number_format((float)$r['basic_pay'], 2) ?>
              </td>
            </tr>
          <?php endwhile; else: ?>
            <tr>
              <td colspan="3" class="text-center py-4" style="color:var(--muted); font-weight:600;">
                No 13th month generated yet.
              </td>
            </tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>

    </div>
  </div>

</div>

</body>
</html>
