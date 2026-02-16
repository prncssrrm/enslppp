<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'config.php'; // ✅ palitan ng dbconn.php kung yun gamit mo

$current_page = basename($_SERVER['PHP_SELF']);

try { $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); } catch (Throwable $e) {}

$q = trim($_GET['q'] ?? '');
$statusFilter = trim($_GET['status'] ?? ''); // optional: Completed/Failed/In Progress/Pending

// ✅ Detect if finished_at exists (safe)
$hasFinishedAt = false;
try {
    $chk = $conn->query("SHOW COLUMNS FROM work_orders LIKE 'finished_at'")->fetch();
    $hasFinishedAt = $chk ? true : false;
} catch (Throwable $e) { $hasFinishedAt = false; }

// ✅ Build query
$where = [];
$params = [];

if ($q !== '') {
    $where[] = "(wo_no LIKE ? OR product_name LIKE ? OR remarks LIKE ?)";
    $params[] = "%$q%";
    $params[] = "%$q%";
    $params[] = "%$q%";
}

if ($statusFilter !== '') {
    $where[] = "status = ?";
    $params[] = $statusFilter;
}

$whereSql = $where ? ("WHERE " . implode(" AND ", $where)) : "";

// ✅ Stats (overall, not filtered)
$stats = [
  'total' => 0,
  'success' => 0,
  'failed' => 0,
  'yield' => 0
];

try {
    $total = (int)$conn->query("SELECT COUNT(*) FROM work_orders")->fetchColumn();
    $success = (int)$conn->query("SELECT COUNT(*) FROM work_orders WHERE status='Completed'")->fetchColumn();
    $failed  = (int)$conn->query("SELECT COUNT(*) FROM work_orders WHERE status='Failed'")->fetchColumn();
    $yield = ($total > 0) ? round(($success / $total) * 100) : 0;

    $stats = ['total'=>$total,'success'=>$success,'failed'=>$failed,'yield'=>$yield];
} catch (Throwable $e) {}

// ✅ Table rows
$rows = [];
try {
    $dateFinishedExpr = $hasFinishedAt
        ? "COALESCE(finished_at, created_at)"
        : "created_at";

    $sql = "
        SELECT
            id,
            wo_no,
            product_name,
            status,
            remarks,
            current_step,
            created_at,
            $dateFinishedExpr AS date_finished
        FROM work_orders
        $whereSql
        ORDER BY date_finished DESC, id DESC
        LIMIT 200
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $rows = [];
}

function niceDate($dt) {
    if (!$dt) return '-';
    $ts = strtotime($dt);
    if (!$ts) return '-';
    return date("M d, Y", $ts);
}

function badge($status) {
    $s = strtolower(trim((string)$status));
    if ($s === 'completed') return ['success','COMPLETED'];
    if ($s === 'failed') return ['danger','FAILED'];
    if ($s === 'in progress') return ['primary','IN PROGRESS'];
    return ['secondary', strtoupper($status ?: 'PENDING')];
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Production History - ENSLP IMS</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap" rel="stylesheet">

  <style>
    :root{
      --primary:#2563eb;
      --primary-700:#1d4ed8;
      --primary-50:#eff6ff;

      --bg:#f5f8ff;
      --card:#ffffff;
      --border:#e6eefc;

      --text:#0f172a;
      --muted:#64748b;

      --shadow:0 14px 28px rgba(37,99,235,.10);
      --shadow-sm:0 10px 22px rgba(15,23,42,.07);

      --radius:20px;
    }

    body{
      background:
        radial-gradient(1100px 520px at 15% -12%, rgba(37,99,235,.14), transparent 60%),
        radial-gradient(900px 520px at 95% 0%, rgba(37,99,235,.10), transparent 60%),
        var(--bg);
      margin:0;
      color:var(--text);
      font-family: Inter, ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, Arial, "Noto Sans", "Helvetica Neue", sans-serif;
    }

    .page-wrap{
      margin-left:260px;
      padding:28px;
      min-height:100vh;
    }

    /* header */
    .hero{
      background:
        radial-gradient(800px 220px at 100% 0%, rgba(37,99,235,.10), transparent 60%),
        linear-gradient(180deg,#fff, rgba(255,255,255,.92));
      border:1px solid var(--border);
      border-radius: var(--radius);
      padding:18px 18px;
      box-shadow: var(--shadow-sm);
      display:flex;
      align-items:flex-start;
      justify-content:space-between;
      gap:14px;
      margin-bottom:14px;
    }

    .hero-left{
      display:flex;
      gap:12px;
      align-items:flex-start;
      min-width:0;
    }

    .hero-icon{
      width:48px;height:48px;
      border-radius:16px;
      background:var(--primary-50);
      border:1px solid rgba(37,99,235,.18);
      display:grid;
      place-items:center;
      color:var(--primary);
      font-size:20px;
      box-shadow:0 10px 18px rgba(37,99,235,.10);
      flex:0 0 auto;
    }

    .hero-title{
      margin:0;
      font-weight:900;
      letter-spacing:-.2px;
      font-size:1.45rem;
      line-height:1.15;
    }
    .subtitle{
      color:var(--muted);
      margin-top:4px;
      font-size:.9rem;
      font-weight:600;
    }

    .pill{
      border-radius:999px;
      padding:10px 14px;
      font-weight:900;
      letter-spacing:.2px;
    }
    .btn-primaryx{
      background: linear-gradient(180deg, var(--primary), var(--primary-700));
      border:none;
      box-shadow:0 16px 26px rgba(37,99,235,.22);
    }
    .btn-primaryx:hover{ filter:brightness(.99); transform: translateY(-1px); }
    .btn-primaryx:active{ transform: translateY(0); }

    .btn-soft{
      background:#fff;
      border:1px solid var(--border);
      color:var(--primary-700);
    }
    .btn-soft:hover{ background: rgba(37,99,235,.06); border-color: rgba(37,99,235,.22); color:var(--primary-700); }

    /* filter bar */
    .filter-card{
      background:#fff;
      border:1px solid var(--border);
      border-radius: var(--radius);
      padding:14px;
      box-shadow: var(--shadow-sm);
      margin-bottom:12px;
    }
    .input-group-text{
      background:#fff;
      border-color: var(--border);
      border-right:0;
      border-radius: 14px 0 0 14px;
      color: var(--muted);
    }
    .form-control, .form-select{
      border-color: var(--border);
      border-radius:14px;
      box-shadow:0 2px 12px rgba(15,23,42,.03);
    }
    .input-group .form-control{
      border-left:0;
      border-radius:0 14px 14px 0;
    }
    .form-control:focus, .form-select:focus{
      border-color: rgba(37,99,235,.55);
      box-shadow: 0 0 0 .22rem rgba(37,99,235,.16);
    }

    /* tabs */
    .tabs{
      display:flex;
      gap:10px;
      flex-wrap:wrap;
      margin: 10px 0 12px;
    }
    .tab{
      border-radius:999px;
      padding:10px 14px;
      font-weight:900;
      border:1px solid var(--border);
      background:#fff;
      color:var(--muted);
      text-decoration:none;
    }
    .tab.active{
      background: var(--primary-50);
      border-color: rgba(37,99,235,.22);
      color: var(--primary-700);
      box-shadow: 0 10px 18px rgba(37,99,235,.10);
    }
    .tab:hover{ background: rgba(37,99,235,.06); color: var(--primary-700); }

    /* stats */
    .stats{
      display:grid;
      grid-template-columns: repeat(4, minmax(0,1fr));
      gap:12px;
      margin-bottom: 12px;
    }
    .stat-card{
      border-radius: var(--radius);
      border:1px solid var(--border);
      background:#fff;
      box-shadow: var(--shadow-sm);
      overflow:hidden;
      position:relative;
    }
    .stat-card::after{
      content:"";
      position:absolute;
      width:220px;height:220px;
      border-radius:50%;
      right:-120px; top:-150px;
      background: rgba(37,99,235,.07);
    }
    .stat-body{
      padding:14px 14px;
      display:flex;
      align-items:center;
      justify-content:space-between;
      gap:12px;
      position:relative;
      z-index:1;
    }
    .stat-k{
      color:var(--muted);
      font-size:.72rem;
      font-weight:900;
      letter-spacing:.7px;
      text-transform:uppercase;
      margin-bottom:4px;
    }
    .stat-v{
      font-weight:900;
      font-size:1.25rem;
      letter-spacing:-.2px;
      margin:0;
    }
    .stat-ico{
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

    /* table */
    .table-card{
      border-radius: var(--radius);
      overflow:hidden;
      box-shadow: var(--shadow-sm);
      border:1px solid var(--border);
      background:#fff;
    }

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

    .muted{
      color:var(--muted);
      font-size:12px;
      font-weight:600;
    }
    .td-strong{ font-weight:800; }

    /* nicer badges */
    .badge{
      border-radius:999px;
      padding:8px 12px;
      font-weight:900;
      letter-spacing:.2px;
    }

    /* make bootstrap colors a bit softer */
    .badge.bg-success{ background: rgba(25,135,84,.14) !important; color:#198754 !important; border:1px solid rgba(25,135,84,.22); }
    .badge.bg-danger{ background: rgba(220,53,69,.14) !important; color:#dc3545 !important; border:1px solid rgba(220,53,69,.22); }
    .badge.bg-primary{ background: rgba(37,99,235,.14) !important; color:var(--primary-700) !important; border:1px solid rgba(37,99,235,.22); }
    .badge.bg-secondary{ background: rgba(100,116,139,.14) !important; color:#475569 !important; border:1px solid rgba(100,116,139,.22); }

    @media (max-width: 992px){
      .page-wrap{ margin-left:0; padding:18px 14px; }
      .stats{ grid-template-columns: 1fr; }
      .hero{ align-items:flex-start; }
    }
  </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="page-wrap">

  <!-- HERO -->
  <div class="hero">
    <div class="hero-left">
      <div class="hero-icon"><i class="bi bi-graph-up-arrow"></i></div>
      <div style="min-width:0;">
        <h1 class="hero-title">Production History</h1>
        <div class="subtitle"></div>
      </div>
    </div>

    <div class="d-flex gap-2 flex-wrap">
      <a href="production_history.php" class="btn btn-soft pill fw-semibold">
        <i class="bi bi-clock-history me-1"></i> History
      </a>
      <a href="stock_movement.php" class="btn btn-primaryx pill text-white fw-semibold">
        <i class="bi bi-box-seam me-1"></i> Stock Movement
      </a>
    </div>
  </div>

  <!-- FILTERS -->
  <div class="filter-card">
    <form class="row g-2 align-items-center" method="GET">
      <div class="col-lg-6">
        <div class="input-group">
          <span class="input-group-text"><i class="bi bi-search"></i></span>
          <input type="text" name="q" class="form-control" placeholder="Search WO, product, remarks..." value="<?= htmlspecialchars($q) ?>">
        </div>
      </div>

      <div class="col-lg-3">
        <select class="form-select" name="status">
          <option value="">All Status</option>
          <?php foreach (['Pending','In Progress','Completed','Failed'] as $s): ?>
            <option value="<?= $s ?>" <?= ($statusFilter===$s)?'selected':'' ?>><?= $s ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-lg-3 d-grid">
        <button class="btn btn-primaryx pill text-white">
          <i class="bi bi-funnel me-1"></i> Filter
        </button>
      </div>
    </form>

    <!-- tabs -->
    <div class="tabs">
      <a href="production_history.php" class="tab active"><i class="bi bi-ui-checks-grid me-1"></i>Production History</a>
      <a href="stock_movement.php" class="tab"><i class="bi bi-arrow-left-right me-1"></i>Stock Movement</a>
    </div>
  </div>

  <!-- STATS -->
  <div class="stats">
    <div class="stat-card">
      <div class="stat-body">
        <div>
          <div class="stat-k">Total Jobs</div>
          <p class="stat-v mb-0"><?= (int)$stats['total'] ?></p>
        </div>
        <div class="stat-ico"><i class="bi bi-list-check"></i></div>
      </div>
    </div>

    <div class="stat-card">
      <div class="stat-body">
        <div>
          <div class="stat-k">Success</div>
          <p class="stat-v mb-0" style="color:#198754;"><?= (int)$stats['success'] ?></p>
        </div>
        <div class="stat-ico"><i class="bi bi-check2-circle"></i></div>
      </div>
    </div>

    <div class="stat-card">
      <div class="stat-body">
        <div>
          <div class="stat-k">Failed</div>
          <p class="stat-v mb-0" style="color:#dc3545;"><?= (int)$stats['failed'] ?></p>
        </div>
        <div class="stat-ico"><i class="bi bi-x-circle"></i></div>
      </div>
    </div>

    <div class="stat-card">
      <div class="stat-body">
        <div>
          <div class="stat-k">Yield</div>
          <p class="stat-v mb-0"><?= (int)$stats['yield'] ?>%</p>
        </div>
        <div class="stat-ico"><i class="bi bi-percent"></i></div>
      </div>
    </div>
  </div>

  <!-- TABLE -->
  <div class="table-card">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th style="width:80px;">ID</th>
            <th>Product</th>
            <th style="width:180px;">Status</th>
            <th style="width:170px;">Date Finished</th>
            <th>Remarks</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$rows): ?>
            <tr><td colspan="5" class="text-center text-muted py-4">No records found.</td></tr>
          <?php else: ?>
            <?php foreach ($rows as $r): ?>
              <?php [$b,$label] = badge($r['status'] ?? ''); ?>
              <tr>
                <td class="td-strong">#<?= (int)$r['id'] ?></td>
                <td class="td-strong">
                  <?= htmlspecialchars($r['product_name'] ?? '-') ?>
                  <div class="muted mt-1">
                    WO: <?= htmlspecialchars($r['wo_no'] ?? '-') ?>
                    <?php if (!empty($r['current_step'])): ?>
                      • Step: <?= htmlspecialchars($r['current_step']) ?>
                    <?php endif; ?>
                  </div>
                </td>
                <td><span class="badge bg-<?= $b ?>"><?= $label ?></span></td>
                <td><?= htmlspecialchars(niceDate($r['date_finished'] ?? null)) ?></td>
                <td><?= htmlspecialchars($r['remarks'] ?? 'No remarks') ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table
