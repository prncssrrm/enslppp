<?php 
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include 'config.php'; 

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Transaction Logs - ENSLP</title>

  <!-- Bootstrap -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">

  <!-- ✅ Inter Font (same vibe as your Accounting / Projects UI) -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

  <style>
    :root{
      --sidebar-width: 260px;

      --bg:#f5f8ff;
      --card:#ffffff;
      --text:#0f172a;
      --muted:#64748b;
      --line:rgba(15,23,42,.08);

      --primary:#2563eb;
      --primary2:#1d4ed8;
      --primarySoft:rgba(37,99,235,.12);

      --shadow: 0 14px 30px rgba(15,23,42,.08);
      --shadow2: 0 10px 22px rgba(37,99,235,.12);
      --radius: 18px;
    }

    *{ box-sizing:border-box; }

    body{
      margin:0;
      background:
        radial-gradient(900px 450px at 15% -10%, rgba(37,99,235,.12), transparent 60%),
        radial-gradient(800px 420px at 90% 0%, rgba(37,99,235,.08), transparent 55%),
        var(--bg);
      color:var(--text);
      font-family: 'Inter', system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
    }

    .main-content{
      margin-left: var(--sidebar-width);
      padding: 24px 22px 46px;
      width: calc(100% - var(--sidebar-width));
    }

    .wrap{ max-width: 1280px; margin: 0 auto; }

    /* ✅ HERO HEADER */
    .hero{
      border:1px solid var(--line);
      border-radius: 22px;
      background: linear-gradient(135deg, rgba(255,255,255,.95), rgba(239,246,255,.88));
      box-shadow: var(--shadow2);
      padding: 18px 18px;
      margin-bottom: 14px;
      display:flex;
      align-items:flex-start;
      justify-content:space-between;
      gap:14px;
      flex-wrap:wrap;
    }
    .hero-title{
      display:flex; gap:12px; align-items:center;
    }
    .hero-ico{
      width:46px; height:46px;
      border-radius: 16px;
      background: rgba(37,99,235,.12);
      border: 1px solid rgba(37,99,235,.18);
      display:grid; place-items:center;
      color: var(--primary);
      font-weight: 900;
      letter-spacing:-.02em;
    }
    .page-title{
      margin:0;
      font-size: 26px;
      font-weight: 800;
      letter-spacing: -0.035em;
      line-height:1.1;
    }
    .page-sub{
      margin:6px 0 0;
      color: var(--muted);
      font-size: 13.5px;
      font-weight: 500;
    }

    .hero-actions{
      display:flex;
      gap:10px;
      flex-wrap:wrap;
      align-items:center;
      justify-content:flex-end;
    }

    /* ✅ Search */
    .search{
      position: relative;
      width: 320px;
      max-width: 100%;
    }
    .search i{
      position:absolute;
      left: 12px;
      top: 50%;
      transform: translateY(-50%);
      color:#94a3b8;
      font-size: 16px;
    }
    .search input{
      width:100%;
      padding: 11px 12px 11px 38px;
      border-radius: 14px;
      border: 1px solid var(--line);
      outline:none;
      background:#fff;
      font-size: 14px;
      box-shadow: 0 10px 18px rgba(15,23,42,.05);
    }
    .search input:focus{
      border-color: rgba(37,99,235,.55);
      box-shadow: 0 0 0 4px var(--primarySoft);
    }

    /* ✅ Buttons */
    .btn-ui{
      display:inline-flex;
      align-items:center;
      justify-content:center;
      gap:8px;
      border-radius: 14px;
      padding: 11px 14px;
      font-weight: 800;
      cursor:pointer;
      border:1px solid transparent;
      transition: .14s ease;
      text-decoration:none;
      white-space:nowrap;
      font-family: inherit;
      font-size: 14px;
    }
    .btn-primary-ui{
      background: linear-gradient(180deg, var(--primary), var(--primary2));
      color:#fff;
      box-shadow: 0 14px 22px rgba(37,99,235,.20);
    }
    .btn-primary-ui:hover{ filter:brightness(.98); transform: translateY(-1px); }
    .btn-primary-ui:active{ transform: translateY(0); }

    .btn-soft-ui{
      background: rgba(37,99,235,.10);
      border-color: rgba(37,99,235,.18);
      color: var(--primary2);
    }
    .btn-soft-ui:hover{ background: rgba(37,99,235,.14); }

    /* ✅ Card */
    .content-card{
      background: rgba(255,255,255,.92);
      border: 1px solid var(--line);
      border-radius: var(--radius);
      box-shadow: var(--shadow);
      overflow: hidden;
      backdrop-filter: blur(6px);
    }

    /* ✅ Table */
    .table-wrap{ background:#fff; }
    table{ margin:0; }
    .table thead th{
      background: linear-gradient(180deg, #f8fbff, #eef4ff) !important;
      color:#334155 !important;
      font-size: 12px;
      text-transform: uppercase;
      letter-spacing: .06em;
      padding: 14px 14px !important;
      border-bottom: 1px solid var(--line) !important;
      white-space: nowrap;
      font-weight: 800;
    }
    .table td{
      padding: 14px 14px !important;
      vertical-align: middle;
      font-size: 14px;
      border-bottom: 1px solid rgba(15,23,42,.06) !important;
      color:#0f172a;
    }
    .table tbody tr:hover td{
      background: rgba(37,99,235,.06);
    }

    .muted{ color: var(--muted) !important; }

    /* ✅ Tags (badges) */
    .log-tag{
      display:inline-flex;
      align-items:center;
      gap:8px;
      padding: 6px 10px;
      border-radius: 999px;
      font-size: 12px;
      font-weight: 800;
      border: 1px solid var(--line);
      background: #f8fafc;
      color:#334155;
      white-space: nowrap;
    }
    .log-tag::before{
      content:"";
      width:8px;height:8px;border-radius:999px;
      background:#94a3b8;
    }

    .tag-out{ background:#111827; color:#fff; border-color:#111827; }
    .tag-out::before{ background:#fff; }
    .tag-in{ background:#eff6ff; color:#1d4ed8; border-color: rgba(37,99,235,.18); }
    .tag-in::before{ background:#2563eb; }

    .tag-hr{ background:#e3f2fd; color:#0d47a1; border-color:#bbdefb; }
    .tag-hr::before{ background:#0d47a1; }

    .tag-acc{ background:#ecfdf3; color:#166534; border-color: rgba(34,197,94,.22); }
    .tag-acc::before{ background:#22c55e; }

    .tag-proj{ background:#fff7ed; color:#9a3412; border-color: rgba(249,115,22,.22); }
    .tag-proj::before{ background:#f97316; }

    .tag-del{ background:#fdf2f8; color:#9d174d; border-color: rgba(236,72,153,.22); }
    .tag-del::before{ background:#ec4899; }

    /* Better small text */
    .smallish{ font-size: 13px; }

    @media (max-width: 900px){
      .main-content{ margin-left: 0; width: 100%; }
      .hero-actions{ width:100%; justify-content: stretch; }
      .search{ width: 100%; }
      .btn-ui{ width:100%; }
    }

    /* ✅ PRINT CLEAN */
    @media print{
      body{ background:#fff !important; }
      .main-content{ margin-left:0 !important; width:100% !important; padding:0 !important; }
      .hero-actions, .search, .btn-ui, .sidebar{ display:none !important; }
      .hero{ box-shadow:none !important; border:0 !important; padding:0 !important; margin-bottom: 10px !important; }
      .content-card{ box-shadow:none !important; border: 1px solid #ddd !important; }
    }
  </style>
</head>

<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
  <div class="wrap">

    <!-- ✅ HERO HEADER -->
    <div class="hero">
      <div class="hero-title">
        <div class="hero-ico"><i class="bi bi-activity"></i></div>
        <div>
          <h1 class="page-title">Activity Logs</h1>
          <p class="page-sub"></p>
        </div>
      </div>

      <div class="hero-actions">
        <div class="search">
          <i class="bi bi-search"></i>
          <input type="text" id="logSearch" placeholder="Search logs...">
        </div>
        <button class="btn-ui btn-primary-ui" onclick="window.print()">
          <i class="bi bi-printer"></i> Print Report
        </button>
      </div>
    </div>

    <!-- ✅ TABLE CARD -->
    <div class="content-card">
      <div class="table-responsive table-wrap">
        <table class="table table-hover mb-0" id="logsTable">
          <thead>
            <tr>
              <th class="ps-4">Date/Time</th>
              <th>User</th>
              <th>Module/Action</th>
              <th>Item/Details</th>
              <th class="text-center">Qty/Value</th>
              <th>Remarks</th>
            </tr>
          </thead>
          <tbody>
            <?php
              $query = "SELECT l.*, u.username 
                        FROM inventory_logs l 
                        LEFT JOIN users u ON l.user_id = u.id 
                        ORDER BY l.timestamp DESC";
              $stmt = $conn->query($query);

              if($stmt->rowCount() > 0):
                while($row = $stmt->fetch(PDO::FETCH_ASSOC)):

                  $action = $row['action_type'];
                  $tagClass = 'tag-in';

                  if (stripos($action, 'Out') !== false) $tagClass = 'tag-out';
                  if (stripos($action, 'HR') !== false || stripos($action, 'Payroll') !== false) $tagClass = 'tag-hr';
                  if (stripos($action, 'Acc') !== false || stripos($action, 'Expense') !== false) $tagClass = 'tag-acc';
                  if (stripos($action, 'Project') !== false || stripos($action, 'Workflow') !== false) $tagClass = 'tag-proj';
                  if (stripos($action, 'Delivery') !== false || stripos($action, 'Ship') !== false) $tagClass = 'tag-del';
            ?>
            <tr>
              <td class="ps-4 muted smallish"><?= date('M d, Y | h:i A', strtotime($row['timestamp'])) ?></td>
              <td class="fw-bold"><?= htmlspecialchars($row['username'] ?? 'System') ?></td>
              <td><span class="log-tag <?= $tagClass ?>"><?= htmlspecialchars($action) ?></span></td>
              <td><?= htmlspecialchars($row['item_name']) ?></td>
              <td class="text-center fw-bold"><?= number_format($row['quantity']) ?></td>
              <td class="muted smallish"><em><?= htmlspecialchars($row['remarks'] ?? '---') ?></em></td>
            </tr>
            <?php endwhile; else: ?>
            <tr>
              <td colspan="6" class="text-center py-5 muted">
                No system activities recorded yet.
              </td>
            </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</div>

<script>
  document.getElementById('logSearch').addEventListener('keyup', function() {
    const term = this.value.toLowerCase();
    document.querySelectorAll('#logsTable tbody tr').forEach(row => {
      row.style.display = row.innerText.toLowerCase().includes(term) ? "" : "none";
    });
  });
</script>

</body>
</html>
