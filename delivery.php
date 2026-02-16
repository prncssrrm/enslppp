<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }

require_once 'config.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Detect work orders table
$workTable = '';
foreach (['work_orders','work-orders'] as $t) {
    $check = $conn->prepare("SHOW TABLES LIKE ?");
    $check->execute([$t]);
    if ($check->fetchColumn()) {
        $workTable = $t;
        break;
    }
}

if ($workTable == '') {
    die("Work Orders table not found.");
}

// Create deliveries table if not exists
$conn->exec("
CREATE TABLE IF NOT EXISTS deliveries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    dr_no VARCHAR(30) NOT NULL UNIQUE,
    wo_id INT NOT NULL,
    delivered_to VARCHAR(150) NOT NULL,
    address VARCHAR(255),
    delivered_date DATE NOT NULL,
    status VARCHAR(30) DEFAULT 'Pending',
    remarks VARCHAR(255),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL
)
");

// Generate DR number
function makeDRNo($conn) {
    $year = date('Y');
    $stmt = $conn->prepare("SELECT COUNT(*) FROM deliveries WHERE dr_no LIKE ?");
    $stmt->execute(["DR-$year-%"]);
    $next = $stmt->fetchColumn() + 1;
    return "DR-$year-" . str_pad($next, 4, "0", STR_PAD_LEFT);
}

$msg = "";

// Save delivery
if (isset($_POST['save_delivery'])) {
    $dr_no = makeDRNo($conn);
    $wo_id = $_POST['wo_id'];
    $delivered_to = $_POST['delivered_to'];
    $address = $_POST['address'];
    $delivered_date = $_POST['delivered_date'];
    $status = $_POST['status'];
    $remarks = $_POST['remarks'];

    $stmt = $conn->prepare("
        INSERT INTO deliveries (dr_no, wo_id, delivered_to, address, delivered_date, status, remarks)
        VALUES (?,?,?,?,?,?,?)
    ");
    $stmt->execute([$dr_no,$wo_id,$delivered_to,$address,$delivered_date,$status,$remarks]);

    $msg = "Delivery created: $dr_no";
}

// Update status
if (isset($_POST['update_status'])) {
    $stmt = $conn->prepare("UPDATE deliveries SET status=?, updated_at=NOW() WHERE id=?");
    $stmt->execute([$_POST['new_status'], $_POST['delivery_id']]);
    $msg = "Status updated.";
}

// Fetch work orders
$workOrders = $conn->query("SELECT * FROM `$workTable` ORDER BY id DESC")->fetchAll();

// Fetch deliveries
$deliveries = $conn->query("SELECT * FROM deliveries ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Delivery</title>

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
*{ box-sizing:border-box; }
body{
  margin:0;
  font-family:Inter, system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
  background:var(--bg);
  color:var(--text);
}
.main{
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
.hero h1{
  margin:0;
  font-size:28px;
  font-weight:900;
  letter-spacing:-.4px;
}
.hero .sub{ color:var(--muted); margin-top:6px; }

.grid{
  display:grid;
  grid-template-columns: 1.1fr .9fr;
  gap:14px;
  align-items:start;
}
@media (max-width: 1100px){
  .grid{ grid-template-columns: 1fr; }
}

.card{
  background:var(--card);
  border:1px solid var(--line);
  border-radius:18px;
  box-shadow: var(--shadow);
  padding:18px;
}
.card h2{
  margin:0 0 10px;
  font-size:16px;
  font-weight:900;
  letter-spacing:-.2px;
}
.card .hint{ color:var(--muted); font-size:13px; margin-top:-6px; margin-bottom:14px; }

.alert{
  border:1px solid rgba(13,110,253,.25);
  background:rgba(13,110,253,.08);
  color:var(--blue);
  padding:10px 12px;
  border-radius:14px;
  font-weight:700;
  margin-bottom:14px;
}

.form-row{
  display:grid;
  grid-template-columns: 1fr 1fr;
  gap:12px;
}
@media (max-width: 700px){
  .form-row{ grid-template-columns: 1fr; }
}

.label{
  font-size:12px;
  color:var(--muted);
  font-weight:800;
  margin-bottom:6px;
  text-transform:uppercase;
  letter-spacing:.4px;
}
.input, select, textarea{
  width:100%;
  padding:11px 12px;
  border-radius:14px;
  border:1px solid var(--line);
  background:#fff;
  outline:none;
  font-size:14px;
  color:var(--text);
  transition: .15s ease;
}
.input:focus, select:focus, textarea:focus{
  border-color: rgba(13,110,253,.55);
  box-shadow: 0 0 0 5px rgba(13,110,253,.12);
}
textarea{ resize:vertical; min-height:42px; }

.actions{
  display:flex;
  gap:10px;
  justify-content:flex-end;
  margin-top:12px;
}
.btn{
  border:none;
  cursor:pointer;
  border-radius:999px;
  padding:10px 14px;
  font-weight:800;
  font-size:14px;
}
.btn-primary{
  background:var(--blue);
  color:#fff;
  box-shadow: 0 10px 22px rgba(13,110,253,.22);
}
.btn-primary:hover{ filter:brightness(.98); }
.btn-outline{
  background:#fff;
  border:1px solid rgba(13,110,253,.35);
  color:var(--blue);
}
.btn-outline:hover{ background: rgba(13,110,253,.08); }

.table-wrap{
  border:1px solid var(--line);
  border-radius:16px;
  overflow:auto;
}
table{ width:100%; border-collapse:collapse; min-width:860px; }
thead th{
  background:#f5f8ff;
  color:var(--muted);
  font-size:12px;
  text-transform:uppercase;
  letter-spacing:.4px;
  padding:12px;
  text-align:left;
  border-bottom:1px solid var(--line);
}
tbody td{
  padding:12px;
  border-bottom:1px solid var(--line);
  vertical-align:top;
}
tbody tr:hover{ background:#fbfdff; }

.pill{
  display:inline-flex;
  align-items:center;
  gap:8px;
  padding:6px 10px;
  border-radius:999px;
  font-weight:900;
  font-size:12px;
  border:1px solid var(--line);
  background:#fff;
  white-space:nowrap;
}
.dot{ width:8px; height:8px; border-radius:50%; background:var(--muted); }

.pill.pending{ border-color: rgba(255,193,7,.35); background: rgba(255,193,7,.12); color:#8a6d00; }
.pill.pending .dot{ background:#ffc107; }

.pill.out{ border-color: rgba(13,110,253,.35); background: rgba(13,110,253,.12); color:var(--blue); }
.pill.out .dot{ background:var(--blue); }

.pill.delivered{ border-color: rgba(25,135,84,.35); background: rgba(25,135,84,.12); color:#198754; }
.pill.delivered .dot{ background:#198754; }

.pill.cancelled{ border-color: rgba(220,53,69,.35); background: rgba(220,53,69,.12); color:#dc3545; }
.pill.cancelled .dot{ background:#dc3545; }

.smallmuted{ color:var(--muted); font-size:12px; }
.badge-dr{
  display:inline-flex;
  padding:6px 10px;
  border-radius:999px;
  background: rgba(13,110,253,.10);
  border:1px solid rgba(13,110,253,.25);
  color:var(--blue);
  font-weight:900;
  font-size:12px;
}
.inline-form{
  display:flex;
  gap:8px;
  align-items:center;
  flex-wrap:wrap;
}
.inline-form select{
  width:auto;
  min-width: 190px;
  padding:9px 12px;
  border-radius:999px;
}
.inline-form button{
  padding:9px 12px;
  border-radius:999px;
  background:var(--blue);
  color:white;
  font-weight:900;
}
</style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main">

  <div class="hero">
    <h1>Delivery</h1>
    <div class="sub"></div>
  </div>

  <?php if($msg): ?>
    <div class="alert"><?= htmlspecialchars($msg) ?></div>
  <?php endif; ?>

  <div class="grid">
    <!-- ✅ Create Delivery -->
    <div class="card">
      
      

      <form method="POST">
        <div class="form-row">
          <div>
            <div class="label">Work Order</div>
            <select name="wo_id" required>
              <option value="">Select Work Order</option>
              <?php foreach($workOrders as $wo): ?>
                <option value="<?= (int)$wo['id'] ?>">
                  <?= htmlspecialchars($wo['wo_no'] ?? ('WO ID: '.$wo['id'])) ?>
                  <?= !empty($wo['product_name']) ? ' — '.htmlspecialchars($wo['product_name']) : '' ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <div class="label">Delivered Date</div>
            <input class="input" type="date" name="delivered_date" value="<?= date('Y-m-d') ?>" required>
          </div>

          <div>
            <div class="label">Delivered To</div>
            <input class="input" type="text" name="delivered_to" placeholder="Company / Person name" required>
          </div>

          <div>
            <div class="label">Status</div>
            <select name="status">
              <option>Pending</option>
              <option>Out for Delivery</option>
              <option>Delivered</option>
              <option>Cancelled</option>
            </select>
          </div>

          <div style="grid-column:1/-1;">
            <div class="label">Address</div>
            <input class="input" type="text" name="address" placeholder="Complete address (optional)">
          </div>

          <div style="grid-column:1/-1;">
            <div class="label">Remarks</div>
            <textarea name="remarks" class="input" placeholder="Notes / instructions (optional)"></textarea>
          </div>
        </div>

        <div class="actions">
          <button type="reset" class="btn btn-outline">Clear</button>
          <button type="submit" name="save_delivery" class="btn btn-primary">Save Delivery</button>
        </div>
      </form>
    </div>

    <!-- ✅ Quick Stats -->
    <div class="card">
      <h2>Quick Summary</h2>
      <div class="hint">Overview for today.</div>

      <?php
        $total = count($deliveries);
        $pending = 0; $out = 0; $del = 0; $can = 0;
        foreach($deliveries as $d){
          if ($d['status'] === 'Pending') $pending++;
          elseif ($d['status'] === 'Out for Delivery') $out++;
          elseif ($d['status'] === 'Delivered') $del++;
          elseif ($d['status'] === 'Cancelled') $can++;
        }
      ?>

      <div class="rowline" style="display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--line);">
        <div class="strong">Total Deliveries</div>
        <div class="badge-dr"><?= (int)$total ?></div>
      </div>
      <div class="rowline" style="display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--line);">
        <div class="smallmuted">Pending</div>
        <div class="pill pending"><span class="dot"></span><?= (int)$pending ?></div>
      </div>
      <div class="rowline" style="display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--line);">
        <div class="smallmuted">Out for Delivery</div>
        <div class="pill out"><span class="dot"></span><?= (int)$out ?></div>
      </div>
      <div class="rowline" style="display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--line);">
        <div class="smallmuted">Delivered</div>
        <div class="pill delivered"><span class="dot"></span><?= (int)$del ?></div>
      </div>
      <div class="rowline" style="display:flex;justify-content:space-between;padding:10px 0;">
        <div class="smallmuted">Cancelled</div>
        <div class="pill cancelled"><span class="dot"></span><?= (int)$can ?></div>
      </div>

      <div class="smallmuted" style="margin-top:10px;">
        Tip: Update status sa table list below.
      </div>
    </div>
  </div>

  <!-- ✅ Delivery List -->
  <div class="card" style="margin-top:14px;">
    <h2>Delivery List</h2>
    <div class="hint">Update the status quickly per delivery record.</div>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th style="width:70px;">ID</th>
            <th style="width:150px;">DR No</th>
            <th style="width:140px;">Work Order</th>
            <th>Delivered To</th>
            <th style="width:140px;">Date</th>
            <th style="width:170px;">Status</th>
            <th style="width:260px;">Update</th>
          </tr>
        </thead>

        <tbody>
        <?php if(empty($deliveries)): ?>
          <tr><td colspan="7" class="smallmuted" style="padding:18px;">No deliveries yet.</td></tr>
        <?php endif; ?>

        <?php foreach($deliveries as $d): ?>
          <?php
            $statusClass = 'pending';
            if ($d['status'] === 'Out for Delivery') $statusClass = 'out';
            if ($d['status'] === 'Delivered') $statusClass = 'delivered';
            if ($d['status'] === 'Cancelled') $statusClass = 'cancelled';
          ?>
          <tr>
            <td><?= (int)$d['id'] ?></td>
            <td><span class="badge-dr"><?= htmlspecialchars($d['dr_no']) ?></span></td>
            <td class="smallmuted">WO #<?= (int)$d['wo_id'] ?></td>
            <td>
              <div class="strong"><?= htmlspecialchars($d['delivered_to']) ?></div>
              <?php if(!empty($d['address'])): ?>
                <div class="smallmuted"><?= htmlspecialchars($d['address']) ?></div>
              <?php endif; ?>
            </td>
            <td><?= htmlspecialchars($d['delivered_date']) ?></td>
            <td>
              <span class="pill <?= $statusClass ?>"><span class="dot"></span><?= htmlspecialchars($d['status']) ?></span>
            </td>
            <td>
              <form method="POST" class="inline-form">
                <input type="hidden" name="delivery_id" value="<?= (int)$d['id'] ?>">
                <select name="new_status">
                  <option <?= $d['status']=='Pending'?'selected':'' ?>>Pending</option>
                  <option <?= $d['status']=='Out for Delivery'?'selected':'' ?>>Out for Delivery</option>
                  <option <?= $d['status']=='Delivered'?'selected':'' ?>>Delivered</option>
                  <option <?= $d['status']=='Cancelled'?'selected':'' ?>>Cancelled</option>
                </select>
                <button type="submit" name="update_status">Save</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>

      </table>
    </div>
  </div>

</div>
</body>
</html>
