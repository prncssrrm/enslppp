<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }
require_once 'config.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

/* ✅ detect Work Orders table (optional dropdown) */
$workTable = '';
foreach (['work_orders','work-orders'] as $t) {
    $check = $conn->prepare("SHOW TABLES LIKE ?");
    $check->execute([$t]);
    if ($check->fetchColumn()) { $workTable = $t; break; }
}

/* ✅ Categories */
$incomeCategories = ['Sales', 'Service', 'Delivery Fee', 'Other Income'];
$expenseCategories = ['Materials', 'Salary', 'Utilities', 'Transport', 'Maintenance', 'Other Expense'];

$msg = "";

/* ✅ ADD transaction */
if (isset($_POST['save_txn'])) {
    $txn_date = $_POST['txn_date'] ?? date('Y-m-d');
    $type = $_POST['type'] ?? 'Income';
    $category = trim($_POST['category'] ?? '');
    $reference_no = trim($_POST['reference_no'] ?? '');
    $wo_id = isset($_POST['wo_id']) && $_POST['wo_id'] !== '' ? (int)$_POST['wo_id'] : null;
    $description = trim($_POST['description'] ?? '');
    $payment_method = trim($_POST['payment_method'] ?? '');
    $amount = (float)($_POST['amount'] ?? 0);

    if ($category && $amount > 0 && ($type === 'Income' || $type === 'Expense')) {
        $stmt = $conn->prepare("
            INSERT INTO accounting_transactions
            (txn_date, type, category, reference_no, wo_id, description, payment_method, amount)
            VALUES (?,?,?,?,?,?,?,?)
        ");
        $stmt->execute([$txn_date, $type, $category, $reference_no, $wo_id, $description, $payment_method, $amount]);
        $msg = "✅ Transaction saved.";
    } else {
        $msg = "❌ Please complete required fields (Category + Amount).";
    }
}

/* ✅ DELETE transaction */
if (isset($_POST['delete_txn'])) {
    $id = (int)($_POST['id'] ?? 0);
    if ($id > 0) {
        $stmt = $conn->prepare("DELETE FROM accounting_transactions WHERE id=?");
        $stmt->execute([$id]);
        $msg = "🗑️ Transaction deleted.";
    }
}

/* ✅ Filters */
$from = $_GET['from'] ?? '';
$to   = $_GET['to'] ?? '';
$ftype = $_GET['ftype'] ?? 'All';

$where = [];
$params = [];

if ($from !== '') { $where[] = "txn_date >= ?"; $params[] = $from; }
if ($to !== '')   { $where[] = "txn_date <= ?"; $params[] = $to; }
if ($ftype === 'Income' || $ftype === 'Expense') { $where[] = "type = ?"; $params[] = $ftype; }

$whereSql = count($where) ? ("WHERE " . implode(" AND ", $where)) : "";

/* ✅ Summary totals */
$stmt = $conn->prepare("
    SELECT
      COALESCE(SUM(CASE WHEN type='Income' THEN amount ELSE 0 END),0) AS total_income,
      COALESCE(SUM(CASE WHEN type='Expense' THEN amount ELSE 0 END),0) AS total_expense
    FROM accounting_transactions
    $whereSql
");
$stmt->execute($params);
$sum = $stmt->fetch();
$total_income = (float)$sum['total_income'];
$total_expense = (float)$sum['total_expense'];
$net = $total_income - $total_expense;

/* ✅ Monthly Summary (Income/Expense/Net per Month) */
$stmt = $conn->prepare("
    SELECT
      DATE_FORMAT(txn_date, '%Y-%m') AS ym,
      COALESCE(SUM(CASE WHEN type='Income' THEN amount ELSE 0 END),0) AS income,
      COALESCE(SUM(CASE WHEN type='Expense' THEN amount ELSE 0 END),0) AS expense
    FROM accounting_transactions
    $whereSql
    GROUP BY ym
    ORDER BY ym DESC
");
$stmt->execute($params);
$monthly = $stmt->fetchAll();

/* ✅ List transactions */
$stmt = $conn->prepare("
    SELECT *
    FROM accounting_transactions
    $whereSql
    ORDER BY txn_date DESC, id DESC
");
$stmt->execute($params);
$rows = $stmt->fetchAll();

/* ✅ Work orders for dropdown (optional) */
$workOrders = [];
if ($workTable !== '') {
    $workOrders = $conn->query("SELECT id FROM `$workTable` ORDER BY id DESC")->fetchAll();
}

/* ✅ Build Print/PDF URL with filters */
$q = [];
if ($from !== '') $q['from'] = $from;
if ($to !== '') $q['to'] = $to;
if ($ftype !== '') $q['ftype'] = $ftype;
$printUrl = 'accounting_report.php' . (count($q) ? ('?' . http_build_query($q)) : '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Accounting</title>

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

.card{
  background:var(--card);
  border:1px solid var(--line);
  border-radius:18px;
  box-shadow: var(--shadow);
  padding:18px;
  margin-bottom:14px;
}
.card h2{
  margin:0 0 10px;
  font-size:16px;
  font-weight:900;
  letter-spacing:-.2px;
}
.hint{ color:var(--muted); font-size:13px; margin-top:-6px; margin-bottom:12px; }

.alert{
  border:1px solid rgba(13,110,253,.25);
  background:rgba(13,110,253,.08);
  color:var(--blue);
  padding:10px 12px;
  border-radius:14px;
  font-weight:800;
  margin-bottom:14px;
}

.row-actions{
  display:flex;
  align-items:flex-start;
  justify-content:space-between;
  gap:12px;
  flex-wrap:wrap;
}
.btn{
  display:inline-flex;
  align-items:center;
  justify-content:center;
  gap:8px;
  border-radius:999px;
  padding:10px 14px;
  font-weight:900;
  font-size:14px;
  text-decoration:none;
  cursor:pointer;
  border:none;
}
.btn-blue{
  background:var(--blue);
  color:#fff;
  box-shadow: 0 10px 22px rgba(13,110,253,.22);
}
.btn-blue:hover{ filter:brightness(.98); }
.btn-outline{
  background:#fff;
  border:1px solid rgba(13,110,253,.35);
  color:var(--blue);
}
.btn-outline:hover{ background: rgba(13,110,253,.08); color:var(--blue); }
.btn-red{
  background:#dc3545;
  color:#fff;
  border-radius:999px;
  padding:9px 12px;
  font-weight:900;
}

.grid{
  display:grid;
  grid-template-columns: repeat(4, 1fr);
  gap:12px;
}
@media (max-width: 1100px){
  .grid{ grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 680px){
  .grid{ grid-template-columns: 1fr; }
}
.label{
  font-size:12px;
  color:var(--muted);
  font-weight:800;
  margin-bottom:6px;
  text-transform:uppercase;
  letter-spacing:.4px;
}
input, select{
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
input:focus, select:focus{
  border-color: rgba(13,110,253,.55);
  box-shadow: 0 0 0 5px rgba(13,110,253,.12);
}

.summary{
  display:grid;
  grid-template-columns: repeat(3, 1fr);
  gap:12px;
}
@media (max-width: 900px){
  .summary{ grid-template-columns: 1fr; }
}
.sumBox{
  border:1px solid var(--line);
  border-radius:18px;
  padding:16px;
  background: linear-gradient(135deg, #ffffff 0%, #f6f9ff 100%);
}
.sumTop{
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:10px;
}
.sumLabel{ color:var(--muted); font-size:12px; font-weight:900; letter-spacing:.4px; text-transform:uppercase; }
.sumVal{ font-size:24px; font-weight:900; margin-top:8px; }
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
  color:var(--muted);
  white-space:nowrap;
}
.dot{ width:8px; height:8px; border-radius:50%; background:var(--muted); }
.pill.income{ border-color: rgba(25,135,84,.35); background: rgba(25,135,84,.12); color:#198754; }
.pill.income .dot{ background:#198754; }
.pill.expense{ border-color: rgba(220,53,69,.35); background: rgba(220,53,69,.12); color:#dc3545; }
.pill.expense .dot{ background:#dc3545; }
.pill.net{ border-color: rgba(13,110,253,.35); background: rgba(13,110,253,.12); color:var(--blue); }
.pill.net .dot{ background:var(--blue); }

.table-wrap{
  border:1px solid var(--line);
  border-radius:16px;
  overflow:auto;
}
table{ width:100%; border-collapse:collapse; min-width:980px; }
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
.small{ font-size:12px; color:var(--muted); }

.amount{
  font-weight:900;
}
.actions-cell form{ margin:0; }
.filter-grid{
  display:grid;
  grid-template-columns: 1fr 1fr 1fr 140px;
  gap:12px;
  align-items:end;
}
@media (max-width: 900px){
  .filter-grid{ grid-template-columns: 1fr 1fr; }
}
@media (max-width: 520px){
  .filter-grid{ grid-template-columns: 1fr; }
}
</style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main">

  <div class="hero">
    <div class="row-actions">
      <div>
        <h1>Accounting</h1>
        <div class="sub"></div>
      </div>
      <div style="display:flex; gap:10px; flex-wrap:wrap;">
        <a class="btn btn-outline" href="accounting.php">Refresh</a>
        <a class="btn btn-blue" href="<?= htmlspecialchars($printUrl) ?>" target="_blank">Print / Export PDF</a>
      </div>
    </div>
  </div>

  <?php if($msg): ?>
    <div class="alert"><?= htmlspecialchars($msg) ?></div>
  <?php endif; ?>

  <!-- ✅ SUMMARY -->
  <div class="card">
    <div class="row-actions">
      <div>
        <h2>Accounting Summary</h2>
        <div class="hint">Totals are based on your current filters.</div>
      </div>
      <div class="small">
        <?= ($from || $to || ($ftype !== 'All')) ? 'Filtered View' : 'All Records' ?>
      </div>
    </div>

    <div class="summary" style="margin-top:8px;">
      <div class="sumBox">
        <div class="sumTop">
          <div class="sumLabel">Total Income</div>
          <span class="pill income"><span class="dot"></span>Income</span>
        </div>
        <div class="sumVal">₱ <?= number_format($total_income, 2) ?></div>
      </div>

      <div class="sumBox">
        <div class="sumTop">
          <div class="sumLabel">Total Expense</div>
          <span class="pill expense"><span class="dot"></span>Expense</span>
        </div>
        <div class="sumVal">₱ <?= number_format($total_expense, 2) ?></div>
      </div>

      <div class="sumBox">
        <div class="sumTop">
          <div class="sumLabel">Net</div>
          <span class="pill net"><span class="dot"></span>Net</span>
        </div>
        <div class="sumVal">₱ <?= number_format($net, 2) ?></div>
      </div>
    </div>
  </div>

  <!-- ✅ ADD TRANSACTION -->
  <div class="card">
    <h2>Add Transaction</h2>
    <div class="hint">Required: <b>Category</b> + <b>Amount</b>.</div>

    <form method="POST" class="grid">
      <div>
        <div class="label">Date</div>
        <input type="date" name="txn_date" value="<?= htmlspecialchars(date('Y-m-d')) ?>" required>
      </div>

      <div>
        <div class="label">Type</div>
        <select name="type" required>
          <option value="Income">Income</option>
          <option value="Expense">Expense</option>
        </select>
      </div>

      <div>
        <div class="label">Category</div>
        <select name="category" required>
          <option value="">Select Category</option>
          <optgroup label="Income">
            <?php foreach($incomeCategories as $c): ?>
              <option value="<?= htmlspecialchars($c) ?>"><?= htmlspecialchars($c) ?></option>
            <?php endforeach; ?>
          </optgroup>
          <optgroup label="Expense">
            <?php foreach($expenseCategories as $c): ?>
              <option value="<?= htmlspecialchars($c) ?>"><?= htmlspecialchars($c) ?></option>
            <?php endforeach; ?>
          </optgroup>
        </select>
      </div>

      <div>
        <div class="label">Reference No</div>
        <input type="text" name="reference_no" placeholder="Optional">
      </div>

      <div>
        <div class="label">Work Order</div>
        <select name="wo_id">
          <option value="">Link to Work Order (optional)</option>
          <?php foreach($workOrders as $wo): ?>
            <option value="<?= (int)$wo['id'] ?>">WO ID: <?= (int)$wo['id'] ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <div class="label">Payment Method</div>
        <input type="text" name="payment_method" placeholder="Cash / GCash / Bank">
      </div>

      <div>
        <div class="label">Amount</div>
        <input type="number" step="0.01" name="amount" placeholder="0.00" required>
      </div>

      <div>
        <div class="label">Description</div>
        <input type="text" name="description" placeholder="Optional notes">
      </div>

      <div style="grid-column: 1 / -1; display:flex; justify-content:flex-end; gap:10px;">
        <button type="reset" class="btn btn-outline" style="border:none;">Clear</button>
        <button type="submit" name="save_txn" class="btn btn-blue">Save Transaction</button>
      </div>
    </form>
  </div>

  <!-- ✅ MONTHLY SUMMARY -->
  <div class="card">
    <h2>Monthly Summary</h2>
    <div class="hint">Income, expense, and net per month.</div>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th style="width:140px;">Month</th>
            <th>Income</th>
            <th>Expense</th>
            <th>Net</th>
          </tr>
        </thead>
        <tbody>
          <?php if(empty($monthly)): ?>
            <tr><td colspan="4" class="small" style="padding:18px;">No data yet.</td></tr>
          <?php endif; ?>

          <?php foreach($monthly as $m): ?>
            <?php $mnet = (float)$m['income'] - (float)$m['expense']; ?>
            <tr>
              <td><b><?= htmlspecialchars($m['ym']) ?></b></td>
              <td>₱ <?= number_format((float)$m['income'], 2) ?></td>
              <td>₱ <?= number_format((float)$m['expense'], 2) ?></td>
              <td class="amount">₱ <?= number_format($mnet, 2) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- ✅ TRANSACTIONS -->
  <div class="card">
    <div class="row-actions">
      <div>
        <h2>Transactions</h2>
        <div class="hint">Use filters to narrow results.</div>
      </div>
    </div>

    <form method="GET" class="filter-grid" style="margin-bottom:12px;">
      <div>
        <div class="label">From</div>
        <input type="date" name="from" value="<?= htmlspecialchars($from) ?>">
      </div>

      <div>
        <div class="label">To</div>
        <input type="date" name="to" value="<?= htmlspecialchars($to) ?>">
      </div>

      <div>
        <div class="label">Type</div>
        <select name="ftype">
          <option value="All" <?= $ftype==='All'?'selected':'' ?>>All</option>
          <option value="Income" <?= $ftype==='Income'?'selected':'' ?>>Income</option>
          <option value="Expense" <?= $ftype==='Expense'?'selected':'' ?>>Expense</option>
        </select>
      </div>

      <div style="display:flex; gap:10px;">
        <button type="submit" class="btn btn-blue" style="width:100%;">Filter</button>
      </div>
    </form>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th style="width:120px;">Date</th>
            <th style="width:120px;">Type</th>
            <th style="width:160px;">Category</th>
            <th style="width:140px;">Ref</th>
            <th style="width:90px;">WO</th>
            <th>Description</th>
            <th style="width:140px;">Method</th>
            <th style="width:140px;">Amount</th>
            <th style="width:120px;">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if(empty($rows)): ?>
            <tr><td colspan="9" class="small" style="padding:18px;">No transactions found.</td></tr>
          <?php endif; ?>

          <?php foreach($rows as $r): ?>
            <tr>
              <td><?= htmlspecialchars($r['txn_date']) ?></td>
              <td>
                <?php if($r['type']==='Income'): ?>
                  <span class="pill income"><span class="dot"></span>Income</span>
                <?php else: ?>
                  <span class="pill expense"><span class="dot"></span>Expense</span>
                <?php endif; ?>
              </td>
              <td><b><?= htmlspecialchars($r['category']) ?></b></td>
              <td class="small"><?= htmlspecialchars($r['reference_no'] ?? '') ?></td>
              <td class="small"><?= $r['wo_id'] ? 'WO '.$r['wo_id'] : '' ?></td>
              <td class="small"><?= htmlspecialchars($r['description'] ?? '') ?></td>
              <td class="small"><?= htmlspecialchars($r['payment_method'] ?? '') ?></td>
              <td class="amount">₱ <?= number_format((float)$r['amount'], 2) ?></td>
              <td class="actions-cell">
                <form method="POST" onsubmit="return confirm('Delete this transaction?');">
                  <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                  <button type="submit" name="delete_txn" class="btn-red">Delete</button>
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
