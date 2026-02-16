<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'config.php'; // PDO connection ($conn)

function safeCount(PDO $conn, string $table): int {
    try {
        $stmt = $conn->query("SELECT COUNT(*) AS total FROM `$table`");
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int)($row['total'] ?? 0);
    } catch (Throwable $e) {
        return 0;
    }
}

// ✅ counts
$workOrders = safeCount($conn, "work_orders");
$inventory  = safeCount($conn, "inventory_items");
$stockTxn   = safeCount($conn, "stock_movements");

// ✅ quick latest activity (safe)
$latestWO = null;
$latestSM = null;
try {
    $latestWO = $conn->query("SELECT wo_no, product_name, status, created_at FROM work_orders ORDER BY id DESC LIMIT 1")
                     ->fetch(PDO::FETCH_ASSOC);
} catch (Throwable $e) {}

try {
    $latestSM = $conn->query("
        SELECT sm.created_at, sm.movement_type, sm.quantity, ii.item_name
        FROM stock_movements sm
        LEFT JOIN inventory_items ii ON ii.id = sm.item_id
        ORDER BY sm.id DESC
        LIMIT 1
    ")->fetch(PDO::FETCH_ASSOC);
} catch (Throwable $e) {}

// ✅ low stock list (top 5)
$lowStocks = [];
try {
    $lowStocks = $conn->query("
        SELECT id, item_name, quantity, reorder_level, unit
        FROM inventory_items
        WHERE reorder_level > 0 AND quantity <= reorder_level
        ORDER BY quantity ASC
        LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {}

$today = date("M d, Y");
$userName = $_SESSION['full_name'] ?? 'User';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap" rel="stylesheet">

  <style>
    :root{
      --blue:#0d6efd;
      --blue2:#1e40af;
      --blue-soft:#eaf2ff;
      --text:#0f172a;
      --muted:#64748b;
      --line:#e5e7eb;
      --card:#ffffff;
      --bg:#f7f9fc;
      --shadow: 0 12px 32px rgba(15,23,42,.07);
    }

    body{
      background:var(--bg);
      margin:0;
      color:var(--text);
      font-family: Inter, system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
    }

    /* layout */
    .page-content{
      margin-left:260px;
      padding:26px;
      position:relative;
      z-index:1;
      min-height:100vh;
    }
    @media (max-width: 992px){
      .page-content{ margin-left:0; }
    }

    /* shared cards */
    .cardx{
      border:1px solid var(--line);
      background:var(--card);
      border-radius:18px;
      box-shadow: var(--shadow);
    }

    /* hero */
    .hero{
      border:1px solid var(--line);
      background:
        radial-gradient(900px 260px at 100% 0%, rgba(13,110,253,.14), transparent 60%),
        linear-gradient(135deg, #ffffff 0%, var(--blue-soft) 100%);
      border-radius:22px;
      padding:22px;
      box-shadow: var(--shadow);
      overflow:hidden;
      position:relative;
    }
    .hero h1{
      font-weight:900;
      letter-spacing:-.6px;
      margin:0;
      font-size:32px;
      line-height:1.1;
    }
    .hero .sub{ color:var(--muted); margin-top:6px; font-weight:600; }
    .hero .hello{
      display:flex;
      align-items:center;
      gap:12px;
      margin-bottom:10px;
    }
    .hero .hello-badge{
      width:44px; height:44px;
      border-radius:16px;
      display:flex; align-items:center; justify-content:center;
      background:rgba(13,110,253,.12);
      color:var(--blue);
      font-size:20px;
      box-shadow:0 10px 20px rgba(13,110,253,.14);
    }

    .pill{
      display:inline-flex;
      align-items:center;
      gap:8px;
      border-radius:999px;
      padding:8px 12px;
      border:1px solid var(--line);
      background:#fff;
      color:var(--muted);
      font-size:13px;
      font-weight:800;
    }
    .dot{
      width:10px;height:10px;border-radius:50%;
      background:var(--blue);
      box-shadow:0 0 0 5px rgba(13,110,253,.12);
    }

    /* buttons */
    .btn-blue{
      background:var(--blue) !important;
      border-color:var(--blue) !important;
      border-radius:999px !important;
      padding:10px 14px !important;
      font-weight:900 !important;
      box-shadow:0 10px 22px rgba(13,110,253,.22);
    }
    .btn-blue:hover{ filter:brightness(.98); }
    .btn-outline-blue{
      border-radius:999px !important;
      padding:10px 14px !important;
      font-weight:900 !important;
      border:1px solid rgba(13,110,253,.35) !important;
      color:var(--blue) !important;
      background:#fff !important;
    }
    .btn-outline-blue:hover{ background: rgba(13,110,253,.08) !important; }

    /* KPI cards */
    .kpi-card{
      padding:18px;
      position:relative;
      overflow:hidden;
    }
    .kpi-card::after{
      content:"";
      position:absolute;
      inset:auto -40px -60px auto;
      width:180px; height:180px;
      border-radius:50%;
      background:rgba(13,110,253,.08);
      filter: blur(0);
    }
    .kpi-title{
      color:var(--muted);
      font-weight:900;
      font-size:12px;
      letter-spacing:.45px;
      text-transform:uppercase;
    }
    .kpi-number{ font-size:36px; font-weight:900; margin:6px 0 2px; letter-spacing:-.6px; }
    .kpi-sub{ color:var(--muted); font-size:13px; font-weight:600; }
    .kpi-icon{
      position:absolute;
      right:16px; top:16px;
      width:46px; height:46px;
      border-radius:16px;
      background: rgba(13,110,253,.12);
      display:flex; align-items:center; justify-content:center;
      color:var(--blue);
      font-weight:1000;
      font-size:18px;
      box-shadow:0 10px 20px rgba(13,110,253,.14);
    }
    .kpi-bar{
      height:7px;
      border-radius:999px;
      background: rgba(13,110,253,.12);
      margin-top:12px;
      overflow:hidden;
    }
    .kpi-bar > span{
      display:block;
      height:100%;
      background: linear-gradient(90deg, var(--blue), var(--blue2));
      border-radius:999px;
    }

    /* section headers */
    .section-head{
      display:flex;
      justify-content:space-between;
      align-items:flex-start;
      gap:12px;
      margin-bottom:8px;
    }
    .section-title{
      font-weight:900;
      letter-spacing:-.2px;
      margin:0;
      font-size:16px;
    }
    .section-sub{ color:var(--muted); font-size:13px; margin-top:3px; font-weight:600; }

    /* list rows */
    .rowline{
      display:flex;
      justify-content:space-between;
      gap:12px;
      padding:12px 0;
      border-bottom:1px solid var(--line);
    }
    .rowline:last-child{ border-bottom:0; }
    .muted{ color:var(--muted); font-size:13px; font-weight:600; }
    .strong{ font-weight:900; }

    .tag{
      border-radius:999px;
      padding:6px 10px;
      font-size:12px;
      font-weight:900;
      border:1px solid var(--line);
      background:#fff;
      color:var(--muted);
      white-space:nowrap;
      display:inline-flex;
      align-items:center;
      gap:8px;
    }
    .tag-blue{
      border-color: rgba(13,110,253,.25);
      background: rgba(13,110,253,.10);
      color: var(--blue);
    }
    .tag-low{
      border-color: rgba(220,53,69,.25);
      background: rgba(220,53,69,.10);
      color: #dc3545;
    }

    .soft-box{
      background:#fbfdff;
      border:1px solid var(--line);
      border-radius:16px;
      padding:14px;
    }

    /* little table-ish alignment in low stock items */
    .ls-qty{
      font-weight:900;
      color:var(--text);
    }
  </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="page-content">

  <!-- HERO -->
  <div class="hero mb-3">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
      <div>
        <div class="hello">
          <div class="hello-badge"><i class="bi bi-speedometer2"></i></div>
          <div>
            <h1>Dashboard</h1>
            <div class="sub"> <?= htmlspecialchars($today) ?></div>
          </div>
        </div>
        <div class="d-flex gap-2 flex-wrap mt-2">
          <span class="pill"><span class="dot"></span> System Active</span>
          <span class="pill"><i class="bi bi-shield-check"></i> Secure Session</span>
        </div>
      </div>

      <div class="d-flex gap-2 flex-wrap">
        <a href="projects.php" class="btn btn-blue text-white"><i class="bi bi-kanban me-1"></i> Open Work Orders</a>
        <a href="stock_movement.php" class="btn btn-outline-blue"><i class="bi bi-arrow-left-right me-1"></i> Stock Movement</a>
      </div>
    </div>
  </div>

  <!-- KPI -->
  <div class="row g-3 mb-3">
    <div class="col-md-4">
      <div class="cardx kpi-card">
        <div class="kpi-icon">WO</div>
        <div class="kpi-title">Work Orders</div>
        <div class="kpi-number"><?= (int)$workOrders ?></div>
        <div class="kpi-sub">total records</div>
        <div class="kpi-bar"><span style="width:<?= min(100, max(15, (int)$workOrders * 20)) ?>%"></span></div>
      </div>
    </div>

    <div class="col-md-4">
      <div class="cardx kpi-card">
        <div class="kpi-icon">INV</div>
        <div class="kpi-title">Inventory Items</div>
        <div class="kpi-number"><?= (int)$inventory ?></div>
        <div class="kpi-sub">total records</div>
        <div class="kpi-bar"><span style="width:<?= min(100, max(15, (int)$inventory * 12)) ?>%"></span></div>
      </div>
    </div>

    <div class="col-md-4">
      <div class="cardx kpi-card">
        <div class="kpi-icon">SM</div>
        <div class="kpi-title">Stock Movements</div>
        <div class="kpi-number"><?= (int)$stockTxn ?></div>
        <div class="kpi-sub">total records</div>
        <div class="kpi-bar"><span style="width:<?= min(100, max(15, (int)$stockTxn * 30)) ?>%"></span></div>
      </div>
    </div>
  </div>

  <!-- LOWER GRID -->
  <div class="row g-3">
    <!-- Latest activity -->
    <div class="col-lg-7">
      <div class="cardx p-4">
        <div class="section-head">
          <div>
            <div class="section-title">Latest Activity</div>
            <div class="section-sub">Recent updates from Work Orders & Stock Movement</div>
          </div>
          <span class="tag tag-blue"><i class="bi bi-broadcast"></i> Live</span>
        </div>

        <div class="soft-box mt-3">
          <div class="rowline">
            <div>
              <div class="strong">Latest Work Order</div>
              <div class="muted">
                <?php if ($latestWO): ?>
                  <?= htmlspecialchars($latestWO['wo_no'] ?? '-') ?> • <?= htmlspecialchars($latestWO['product_name'] ?? '-') ?>
                <?php else: ?>
                  No data yet
                <?php endif; ?>
              </div>
            </div>
            <div class="text-end">
              <div class="tag">
                <i class="bi bi-flag"></i>
                <?= htmlspecialchars($latestWO['status'] ?? '—') ?>
              </div>
              <div class="muted mt-1">
                <i class="bi bi-calendar3 me-1"></i>
                <?= htmlspecialchars(!empty($latestWO['created_at']) ? date("M d, Y", strtotime($latestWO['created_at'])) : '—') ?>
              </div>
            </div>
          </div>

          <div class="rowline">
            <div>
              <div class="strong">Latest Stock Movement</div>
              <div class="muted">
                <?php if ($latestSM): ?>
                  <?= htmlspecialchars($latestSM['item_name'] ?? '-') ?>
                <?php else: ?>
                  No data yet
                <?php endif; ?>
              </div>
            </div>
            <div class="text-end">
              <?php if ($latestSM): ?>
                <div class="tag <?= ($latestSM['movement_type'] ?? '') === 'IN' ? 'tag-blue' : 'tag-low' ?>">
                  <i class="bi <?= ($latestSM['movement_type'] ?? '') === 'IN' ? 'bi-box-arrow-in-down' : 'bi-box-arrow-up-right' ?>"></i>
                  <?= htmlspecialchars(($latestSM['movement_type'] ?? '-') . ' • ' . (int)($latestSM['quantity'] ?? 0)) ?>
                </div>
                <div class="muted mt-1">
                  <i class="bi bi-clock me-1"></i>
                  <?= htmlspecialchars(!empty($latestSM['created_at']) ? date("M d, Y", strtotime($latestSM['created_at'])) : '—') ?>
                </div>
              <?php else: ?>
                <div class="tag">—</div>
                <div class="muted mt-1">—</div>
              <?php endif; ?>
            </div>
          </div>
        </div>

      </div>
    </div>

    <!-- Low stock -->
    <div class="col-lg-5">
      <div class="cardx p-4">
        <div class="section-head">
          <div>
            <div class="section-title">Low Stock Alerts</div>
            <div class="section-sub">Items that need restocking</div>
          </div>
          <a href="inventory.php" class="tag tag-blue" style="text-decoration:none;">
            <i class="bi bi-box-seam"></i> Open Inventory
          </a>
        </div>

        <div class="soft-box mt-3">
          <?php if (!$lowStocks): ?>
            <div class="muted">No low stock items 🎉</div>
          <?php else: ?>
            <?php foreach ($lowStocks as $ls): ?>
              <div class="rowline">
                <div>
                  <div class="strong"><?= htmlspecialchars($ls['item_name']) ?></div>
                  <div class="muted">
                    Current: <span class="ls-qty"><?= (int)$ls['quantity'] ?></span> <?= htmlspecialchars($ls['unit'] ?? '') ?>
                    • Reorder: <?= (int)$ls['reorder_level'] ?>
                  </div>
                </div>
                <div class="text-end">
                  <span class="tag tag-low"><i class="bi bi-exclamation-triangle"></i> LOW</span>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>

      </div>
    </div>
  </div>

</div>

</body>
</html>
