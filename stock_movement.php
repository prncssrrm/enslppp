<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'config.php'; // PDO $conn
try { $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); } catch (Throwable $e) {}

$flash = "";
$flash_type = "success";

/* ============================
   HELPERS
============================ */
function adjustStock(PDO $conn, int $item_id, string $type, int $qty): void {
    // type: IN adds, OUT subtracts
    if ($type === 'IN') {
        $u = $conn->prepare("UPDATE inventory_items SET quantity = quantity + ? WHERE id = ?");
        $u->execute([$qty, $item_id]);
    } else {
        $u = $conn->prepare("UPDATE inventory_items SET quantity = quantity - ? WHERE id = ?");
        $u->execute([$qty, $item_id]);
    }
}

function getItemStock(PDO $conn, int $item_id): int {
    $s = $conn->prepare("SELECT quantity FROM inventory_items WHERE id=?");
    $s->execute([$item_id]);
    return (int)$s->fetchColumn();
}

/* ============================
   A) ADD NEW TRANSACTION
   ✅ Step Name removed from NEW transaction
============================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_txn'])) {
    $item_id       = (int)($_POST['item_id'] ?? 0);
    $movement_type = strtoupper(trim($_POST['movement_type'] ?? ''));
    $quantity      = (int)($_POST['quantity'] ?? 0);
    $wo_id_raw     = trim($_POST['wo_id'] ?? '');
    $wo_id         = ($wo_id_raw !== '') ? (int)$wo_id_raw : null;
    $notes         = trim($_POST['notes'] ?? '');

    $processed_by  = $_SESSION['username'] ?? $_SESSION['full_name'] ?? 'admin';

    try {
        if ($item_id <= 0) throw new Exception("Please select an item.");
        if (!in_array($movement_type, ['IN','OUT'], true)) throw new Exception("Invalid movement type.");
        if ($quantity <= 0) throw new Exception("Quantity must be greater than zero.");

        // stock validation for OUT
        $current_stock = getItemStock($conn, $item_id);
        if ($movement_type === 'OUT' && $current_stock < $quantity) {
            throw new Exception("Not enough stock. Current: {$current_stock}, requested OUT: {$quantity}.");
        }

        $conn->beginTransaction();

        // ✅ INSERT without step_name
        $ins = $conn->prepare("
            INSERT INTO stock_movements
            (item_id, wo_id, movement_type, quantity, notes, processed_by, created_at)
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        $ins->execute([
            $item_id,
            $wo_id,
            $movement_type,
            $quantity,
            ($notes !== '' ? $notes : null),
            $processed_by
        ]);

        adjustStock($conn, $item_id, $movement_type, $quantity);

        $conn->commit();
        header("Location: stock_movement.php?saved=1");
        exit;

    } catch (Throwable $e) {
        if ($conn->inTransaction()) $conn->rollBack();
        $flash = $e->getMessage();
        $flash_type = "danger";
    }
}

/* ============================
   B) EDIT TRANSACTION
   - rollback old effect
   - apply new effect
   (Step Name still available in EDIT)
============================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_txn'])) {
    $txn_id        = (int)($_POST['txn_id'] ?? 0);
    $new_item_id   = (int)($_POST['item_id'] ?? 0);
    $new_type      = strtoupper(trim($_POST['movement_type'] ?? ''));
    $new_qty       = (int)($_POST['quantity'] ?? 0);
    $new_wo_id_raw = trim($_POST['wo_id'] ?? '');
    $new_wo_id     = ($new_wo_id_raw !== '') ? (int)$new_wo_id_raw : null;
    $new_step      = trim($_POST['step_name'] ?? '');
    $new_notes     = trim($_POST['notes'] ?? '');

    try {
        if ($txn_id <= 0) throw new Exception("Invalid transaction.");
        if ($new_item_id <= 0) throw new Exception("Please select an item.");
        if (!in_array($new_type, ['IN','OUT'], true)) throw new Exception("Invalid movement type.");
        if ($new_qty <= 0) throw new Exception("Quantity must be greater than zero.");

        // fetch old transaction
        $old = $conn->prepare("SELECT item_id, movement_type, quantity FROM stock_movements WHERE id=?");
        $old->execute([$txn_id]);
        $oldRow = $old->fetch(PDO::FETCH_ASSOC);
        if (!$oldRow) throw new Exception("Transaction not found.");

        $old_item = (int)$oldRow['item_id'];
        $old_type = (string)$oldRow['movement_type'];
        $old_qty  = (int)$oldRow['quantity'];

        $conn->beginTransaction();

        // rollback old effect
        $rollback_type = ($old_type === 'IN') ? 'OUT' : 'IN';
        adjustStock($conn, $old_item, $rollback_type, $old_qty);

        // validate new OUT against current stock
        $current_stock = getItemStock($conn, $new_item_id);
        if ($new_type === 'OUT' && $current_stock < $new_qty) {
            throw new Exception("Not enough stock after rollback. Current: {$current_stock}, requested OUT: {$new_qty}.");
        }

        // update transaction row
        $up = $conn->prepare("
            UPDATE stock_movements
            SET item_id=?, wo_id=?, step_name=?, movement_type=?, quantity=?, notes=?
            WHERE id=?
        ");
        $up->execute([
            $new_item_id,
            $new_wo_id,
            ($new_step !== '' ? $new_step : null),
            $new_type,
            $new_qty,
            ($new_notes !== '' ? $new_notes : null),
            $txn_id
        ]);

        // apply new effect
        adjustStock($conn, $new_item_id, $new_type, $new_qty);

        $conn->commit();
        header("Location: stock_movement.php?updated=1");
        exit;

    } catch (Throwable $e) {
        if ($conn->inTransaction()) $conn->rollBack();
        $flash = $e->getMessage();
        $flash_type = "danger";
    }
}

/* ============================
   C) DELETE TRANSACTION
   - rollback effect then delete
============================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_txn'])) {
    $txn_id = (int)($_POST['txn_id'] ?? 0);

    try {
        if ($txn_id <= 0) throw new Exception("Invalid transaction.");

        // fetch transaction
        $old = $conn->prepare("SELECT item_id, movement_type, quantity FROM stock_movements WHERE id=?");
        $old->execute([$txn_id]);
        $oldRow = $old->fetch(PDO::FETCH_ASSOC);
        if (!$oldRow) throw new Exception("Transaction not found.");

        $old_item = (int)$oldRow['item_id'];
        $old_type = (string)$oldRow['movement_type'];
        $old_qty  = (int)$oldRow['quantity'];

        $conn->beginTransaction();

        // rollback
        $rollback_type = ($old_type === 'IN') ? 'OUT' : 'IN';
        adjustStock($conn, $old_item, $rollback_type, $old_qty);

        // delete row
        $del = $conn->prepare("DELETE FROM stock_movements WHERE id=?");
        $del->execute([$txn_id]);

        $conn->commit();
        header("Location: stock_movement.php?deleted=1");
        exit;

    } catch (Throwable $e) {
        if ($conn->inTransaction()) $conn->rollBack();
        $flash = $e->getMessage();
        $flash_type = "danger";
    }
}

/* ============================
   D) FLASH
============================ */
if (isset($_GET['saved']))   { $flash = "Transaction saved successfully."; $flash_type="success"; }
if (isset($_GET['updated'])) { $flash = "Transaction updated successfully."; $flash_type="success"; }
if (isset($_GET['deleted'])) { $flash = "Transaction deleted successfully."; $flash_type="success"; }

/* ============================
   E) DROPDOWN DATA
============================ */
$items = $conn->query("SELECT id, item_name, unit, quantity FROM inventory_items ORDER BY item_name ASC")->fetchAll(PDO::FETCH_ASSOC);
$wo_list = $conn->query("SELECT id, wo_no, product_name, status FROM work_orders ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);

/* ============================
   F) TABLE DATA
============================ */
$rows = $conn->query("
    SELECT
        sm.*,
        ii.item_name,
        ii.unit,
        wo.wo_no
    FROM stock_movements sm
    LEFT JOIN inventory_items ii ON ii.id = sm.item_id
    LEFT JOIN work_orders wo ON wo.id = sm.wo_id
    ORDER BY sm.created_at DESC
    LIMIT 300
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Stock Movement - ENSLP IMS</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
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
    .page-content{
      margin-left:260px;
      padding:26px;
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

    .btn-pill{
      border-radius:999px;
      padding:10px 14px;
      font-weight:900;
    }
    .btn-blue{
      background:var(--blue);
      border:0;
      color:#fff;
      box-shadow: 0 10px 22px rgba(13,110,253,.22);
    }
    .btn-blue:hover{ filter:brightness(.98); color:#fff; }

    .alert{
      border-radius:16px;
      border:1px solid var(--line);
      box-shadow: var(--shadow);
    }

    .card-soft{
      border:1px solid var(--line);
      background:var(--card);
      border-radius:18px;
      box-shadow: var(--shadow);
      overflow:hidden;
    }

    .table thead th{
      font-size:12px;
      letter-spacing:.4px;
      color:var(--muted);
      text-transform:uppercase;
      background:#f5f8ff !important;
      border-bottom:1px solid var(--line);
      padding:12px;
      white-space:nowrap;
    }
    .table tbody td{
      padding:12px;
      border-bottom:1px solid var(--line);
      vertical-align:top;
    }
    .table tbody tr:hover{ background:#fbfdff; }
    .muted{ color:var(--muted); font-size:12px; }
    .strong{ font-weight:900; }

    .badge-soft{
      display:inline-flex;
      align-items:center;
      gap:8px;
      border-radius:999px;
      padding:6px 10px;
      font-weight:900;
      font-size:12px;
      border:1px solid var(--line);
      background:#fff;
      white-space:nowrap;
    }
    .dot{ width:8px; height:8px; border-radius:50%; background:var(--muted); }
    .in{ border-color: rgba(25,135,84,.35); background: rgba(25,135,84,.12); color:#198754; }
    .in .dot{ background:#198754; }
    .out{ border-color: rgba(220,53,69,.35); background: rgba(220,53,69,.12); color:#dc3545; }
    .out .dot{ background:#dc3545; }

    .action-btn{
      border-radius:999px;
      padding:8px 12px;
      font-weight:900;
      font-size:13px;
    }
    .action-btn + .action-btn{ margin-left:8px; }

    /* Modal polish */
    .modal-content{
      border-radius:18px;
      border:1px solid var(--line);
      box-shadow: var(--shadow);
    }
    .modal-header{
      border-bottom:1px solid var(--line);
      background: linear-gradient(135deg, #ffffff 0%, var(--blue-2) 100%);
    }
    .modal-title{ font-weight:900; }
    .modal-footer{ border-top:1px solid var(--line); }
    .form-label{ font-weight:800; color:var(--muted); font-size:12px; text-transform:uppercase; letter-spacing:.4px; }
    .form-control, .form-select{
      border-radius:14px;
      border:1px solid var(--line);
      padding:10px 12px;
    }
    .form-control:focus, .form-select:focus{
      border-color: rgba(13,110,253,.55);
      box-shadow: 0 0 0 5px rgba(13,110,253,.12);
    }

    .btn-outline-primary{
      border-color: rgba(13,110,253,.35) !important;
      color: var(--blue) !important;
    }
    .btn-outline-primary:hover{
      background: rgba(13,110,253,.08) !important;
      color: var(--blue) !important;
    }

    .btn-outline-danger{
      border-color: rgba(220,53,69,.35) !important;
      color: #dc3545 !important;
    }
    .btn-outline-danger:hover{
      background: rgba(220,53,69,.10) !important;
      color: #dc3545 !important;
    }
  </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="page-content">

  <div class="hero d-flex justify-content-between align-items-start flex-wrap gap-3">
    <div>
      <h1>Stock Transactions</h1>
      <div class="sub"></div>
    </div>

    <button class="btn btn-pill btn-blue" data-bs-toggle="modal" data-bs-target="#newTxnModal">
      + New Transaction
    </button>
  </div>

  <?php if ($flash): ?>
    <div class="alert alert-<?= htmlspecialchars($flash_type) ?> mb-3"><?= htmlspecialchars($flash) ?></div>
  <?php endif; ?>

  <div class="card-soft">
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead>
          <tr>
            <th style="width:210px;">Date &amp; Time</th>
            <th>Item</th>
            <th style="width:140px;">Type</th>
            <th style="width:110px;">Qty</th>
            <th style="width:190px;">WO / Step</th>
            <th>Notes</th>
            <th style="width:170px;">Processed By</th>
            <th style="width:160px;">Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php if (!$rows): ?>
          <tr><td colspan="8" class="text-center text-muted py-4">No transactions yet.</td></tr>
        <?php else: ?>
          <?php foreach ($rows as $r): ?>
            <?php
              $dt = $r['created_at'] ? date("M d, Y | h:i A", strtotime($r['created_at'])) : '-';
              $isIn = ($r['movement_type'] === 'IN');
            ?>
            <tr>
              <td><?= htmlspecialchars($dt) ?></td>
              <td>
                <div class="strong"><?= htmlspecialchars($r['item_name'] ?? '-') ?></div>
                <div class="muted">ID: <?= (int)$r['item_id'] ?> • Unit: <?= htmlspecialchars($r['unit'] ?? 'pcs') ?></div>
              </td>
              <td>
                <span class="badge-soft <?= $isIn ? 'in' : 'out' ?>">
                  <span class="dot"></span><?= $isIn ? 'STOCK IN' : 'STOCK OUT' ?>
                </span>
              </td>
              <td class="strong"><?= (int)$r['quantity'] ?></td>
              <td>
                <div class="strong"><?= htmlspecialchars($r['wo_no'] ?? '-') ?></div>
                <div class="muted"><?= htmlspecialchars($r['step_name'] ?? '-') ?></div>
              </td>
              <td><?= htmlspecialchars($r['notes'] ?: 'No notes') ?></td>
              <td><?= htmlspecialchars($r['processed_by'] ?? '-') ?></td>
              <td>
                <button
                  type="button"
                  class="btn btn-outline-primary action-btn"
                  data-bs-toggle="modal"
                  data-bs-target="#editTxnModal"
                  data-id="<?= (int)$r['id'] ?>"
                  data-item="<?= (int)$r['item_id'] ?>"
                  data-wo="<?= $r['wo_id'] !== null ? (int)$r['wo_id'] : '' ?>"
                  data-step="<?= htmlspecialchars($r['step_name'] ?? '', ENT_QUOTES) ?>"
                  data-type="<?= htmlspecialchars($r['movement_type'] ?? 'OUT', ENT_QUOTES) ?>"
                  data-qty="<?= (int)$r['quantity'] ?>"
                  data-notes="<?= htmlspecialchars($r['notes'] ?? '', ENT_QUOTES) ?>"
                >Edit</button>

                <button
                  type="button"
                  class="btn btn-outline-danger action-btn"
                  data-bs-toggle="modal"
                  data-bs-target="#deleteTxnModal"
                  data-id="<?= (int)$r['id'] ?>"
                  data-label="<?= htmlspecialchars(($r['item_name'] ?? 'Item').' ('.$dt.')', ENT_QUOTES) ?>"
                >Delete</button>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<!-- ✅ NEW TRANSACTION MODAL (Step Name REMOVED) -->
<div class="modal fade" id="newTxnModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <form method="POST">
        <div class="modal-header">
          <h5 class="modal-title">New Transaction</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>

        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Item</label>
              <select name="item_id" class="form-select" required>
                <option value="">-- Select Item --</option>
                <?php foreach ($items as $it): ?>
                  <option value="<?= (int)$it['id'] ?>">
                    <?= htmlspecialchars($it['item_name']) ?> (<?= (int)$it['quantity'] ?> <?= htmlspecialchars($it['unit'] ?? 'pcs') ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-md-3">
              <label class="form-label">Type</label>
              <select name="movement_type" class="form-select" required>
                <option value="OUT">STOCK OUT</option>
                <option value="IN">STOCK IN</option>
              </select>
            </div>

            <div class="col-md-3">
              <label class="form-label">Quantity</label>
              <input type="number" name="quantity" class="form-control" min="1" required>
            </div>

            <div class="col-md-6">
              <label class="form-label">Reference Work Order</label>
              <select name="wo_id" class="form-select">
                <option value="">-- None --</option>
                <?php foreach ($wo_list as $wo): ?>
                  <option value="<?= (int)$wo['id'] ?>">
                    <?= htmlspecialchars($wo['wo_no']) ?> — <?= htmlspecialchars($wo['product_name'] ?? '') ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <div class="muted mt-1">Optional</div>
            </div>

            <div class="col-12">
              <label class="form-label">Notes</label>
              <textarea name="notes" class="form-control" rows="3" placeholder="Reason / notes..."></textarea>
            </div>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-light btn-pill" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" name="save_txn" class="btn btn-blue btn-pill">Save</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ✅ EDIT TRANSACTION MODAL (Step Name STILL HERE) -->
<div class="modal fade" id="editTxnModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <form method="POST">
        <input type="hidden" name="txn_id" id="edit_txn_id">
        <div class="modal-header">
          <h5 class="modal-title">Edit Transaction</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>

        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Item</label>
              <select name="item_id" id="edit_item_id" class="form-select" required>
                <?php foreach ($items as $it): ?>
                  <option value="<?= (int)$it['id'] ?>">
                    <?= htmlspecialchars($it['item_name']) ?> (<?= (int)$it['quantity'] ?> <?= htmlspecialchars($it['unit'] ?? 'pcs') ?>)
                  </option>
                <?php endforeach; ?>
              </select>
              <div class="muted mt-1">Changing item will move stock effect to the new item.</div>
            </div>

            <div class="col-md-3">
              <label class="form-label">Type</label>
              <select name="movement_type" id="edit_type" class="form-select" required>
                <option value="OUT">STOCK OUT</option>
                <option value="IN">STOCK IN</option>
              </select>
            </div>

            <div class="col-md-3">
              <label class="form-label">Quantity</label>
              <input type="number" name="quantity" id="edit_qty" class="form-control" min="1" required>
            </div>

            <div class="col-md-6">
              <label class="form-label">Reference Work Order</label>
              <select name="wo_id" id="edit_wo_id" class="form-select">
                <option value="">-- None --</option>
                <?php foreach ($wo_list as $wo): ?>
                  <option value="<?= (int)$wo['id'] ?>">
                    <?= htmlspecialchars($wo['wo_no']) ?> — <?= htmlspecialchars($wo['product_name'] ?? '') ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <div class="muted mt-1">Optional</div>
            </div>

            <div class="col-md-6">
              <label class="form-label">Step Name</label>
              <input type="text" name="step_name" id="edit_step" class="form-control">
              <div class="muted mt-1">Optional</div>
            </div>

            <div class="col-12">
              <label class="form-label">Notes</label>
              <textarea name="notes" id="edit_notes" class="form-control" rows="3"></textarea>
            </div>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-light btn-pill" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" name="update_txn" class="btn btn-blue btn-pill">Save Changes</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ✅ DELETE TRANSACTION MODAL -->
<div class="modal fade" id="deleteTxnModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="POST">
        <input type="hidden" name="txn_id" id="delete_txn_id">
        <div class="modal-header">
          <h5 class="modal-title">Delete Transaction</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>

        <div class="modal-body">
          <p class="mb-1">Are you sure you want to delete this transaction?</p>
          <div class="strong" id="delete_txn_label">Transaction</div>
          <div class="muted mt-2">This will rollback the stock effect in inventory.</div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-light btn-pill" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" name="delete_txn" class="btn btn-danger btn-pill">Yes, Delete</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
  // Fill EDIT modal
  document.getElementById('editTxnModal').addEventListener('show.bs.modal', function (event) {
    const btn = event.relatedTarget;
    document.getElementById('edit_txn_id').value = btn.getAttribute('data-id');
    document.getElementById('edit_item_id').value = btn.getAttribute('data-item');
    document.getElementById('edit_type').value = btn.getAttribute('data-type');
    document.getElementById('edit_qty').value = btn.getAttribute('data-qty');
    document.getElementById('edit_wo_id').value = btn.getAttribute('data-wo');
    document.getElementById('edit_step').value = btn.getAttribute('data-step');
    document.getElementById('edit_notes').value = btn.getAttribute('data-notes');
  });

  // Fill DELETE modal
  document.getElementById('deleteTxnModal').addEventListener('show.bs.modal', function (event) {
    const btn = event.relatedTarget;
    document.getElementById('delete_txn_id').value = btn.getAttribute('data-id');
    document.getElementById('delete_txn_label').textContent = btn.getAttribute('data-label');
  });
</script>
</body>
</html>
