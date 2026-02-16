<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'config.php'; // PDO $conn

try { $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); } catch (Throwable $e) {}

$flash = "";
$flash_type = "success";

/* =========================
   A) ADD ITEM
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_item'])) {
    $item_name     = trim($_POST['item_name'] ?? '');
    $unit          = trim($_POST['unit'] ?? 'pcs');
    $quantity      = (int)($_POST['quantity'] ?? 0);
    $reorder_level = (int)($_POST['reorder_level'] ?? 0);

    try {
        if ($item_name === '') throw new Exception("Item name is required.");
        if ($quantity < 0) throw new Exception("Quantity cannot be negative.");
        if ($reorder_level < 0) throw new Exception("Reorder level cannot be negative.");

        $stmt = $conn->prepare("
            INSERT INTO inventory_items (item_name, unit, quantity, reorder_level, created_at)
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$item_name, $unit ?: 'pcs', $quantity, $reorder_level]);

        header("Location: inventory.php?added=1");
        exit;
    } catch (Throwable $e) {
        $flash = $e->getMessage();
        $flash_type = "danger";
    }
}

/* =========================
   B) UPDATE ITEM
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_item'])) {
    $id            = (int)($_POST['id'] ?? 0);
    $item_name     = trim($_POST['item_name'] ?? '');
    $unit          = trim($_POST['unit'] ?? 'pcs');
    $quantity      = (int)($_POST['quantity'] ?? 0);
    $reorder_level = (int)($_POST['reorder_level'] ?? 0);

    try {
        if ($id <= 0) throw new Exception("Invalid item.");
        if ($item_name === '') throw new Exception("Item name is required.");
        if ($quantity < 0) throw new Exception("Quantity cannot be negative.");
        if ($reorder_level < 0) throw new Exception("Reorder level cannot be negative.");

        $stmt = $conn->prepare("
            UPDATE inventory_items
            SET item_name = ?, unit = ?, quantity = ?, reorder_level = ?
            WHERE id = ?
        ");
        $stmt->execute([$item_name, $unit ?: 'pcs', $quantity, $reorder_level, $id]);

        header("Location: inventory.php?updated=1");
        exit;
    } catch (Throwable $e) {
        $flash = $e->getMessage();
        $flash_type = "danger";
    }
}

/* =========================
   C) DELETE ITEM
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_item'])) {
    $id = (int)($_POST['id'] ?? 0);

    try {
        if ($id <= 0) throw new Exception("Invalid item.");

        // ✅ optional: block delete if referenced by stock_movements
        $chk = $conn->prepare("SELECT COUNT(*) FROM stock_movements WHERE item_id = ?");
        $chk->execute([$id]);
        $used = (int)$chk->fetchColumn();

        if ($used > 0) {
            throw new Exception("Cannot delete. This item has stock movement records.");
        }

        $stmt = $conn->prepare("DELETE FROM inventory_items WHERE id = ?");
        $stmt->execute([$id]);

        header("Location: inventory.php?deleted=1");
        exit;
    } catch (Throwable $e) {
        $flash = $e->getMessage();
        $flash_type = "danger";
    }
}

/* =========================
   D) FLASH MESSAGES
========================= */
if (isset($_GET['added']))   { $flash = "Item added successfully."; $flash_type="success"; }
if (isset($_GET['updated'])) { $flash = "Item updated successfully."; $flash_type="success"; }
if (isset($_GET['deleted'])) { $flash = "Item deleted successfully."; $flash_type="success"; }

/* =========================
   E) FETCH ITEMS (with search)
========================= */
$q = trim($_GET['q'] ?? '');
$params = [];
$sql = "SELECT id, item_name, unit, quantity, reorder_level, created_at FROM inventory_items";

if ($q !== '') {
    $sql .= " WHERE item_name LIKE ?";
    $params[] = "%{$q}%";
}
$sql .= " ORDER BY item_name ASC";

$items = [];
try {
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    if (!$flash) {
        $flash = "DB error: " . $e->getMessage();
        $flash_type = "danger";
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Inventory - ENSLP IMS</title>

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
    .hero h1{ margin:0; font-size:28px; font-weight:900; letter-spacing:-.4px; }
    .subtitle{ color:var(--muted); margin-top:6px; }

    .btn-pill{ border-radius:999px; padding:10px 14px; font-weight:900; }
    .btn-blue{
      background:var(--blue);
      border:0;
      color:#fff;
      box-shadow: 0 10px 22px rgba(13,110,253,.22);
    }
    .btn-blue:hover{ filter:brightness(.98); color:#fff; }

    .toolbar{
      border:1px solid var(--line);
      background:var(--card);
      border-radius:18px;
      padding:14px;
      box-shadow: var(--shadow);
      margin-bottom:14px;
    }

    .searchbox{
      border-radius:999px;
      padding:10px 14px;
      border:1px solid var(--line);
    }
    .searchbox:focus{
      border-color: rgba(13,110,253,.55);
      box-shadow: 0 0 0 5px rgba(13,110,253,.12);
    }

    .card-soft{
      border:1px solid var(--line);
      border-radius:18px;
      background:var(--card);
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

    .item-name{ font-weight:900; }
    .muted2{ color:var(--muted); font-size:12px; }

    .qty-pill{
      display:inline-flex;
      align-items:center;
      gap:8px;
      padding:6px 10px;
      border-radius:999px;
      border:1px solid var(--line);
      background:#fff;
      font-weight:900;
      white-space:nowrap;
    }

    .status-pill{
      border-radius:999px;
      padding:7px 10px;
      font-weight:900;
      font-size:12px;
      display:inline-flex;
      align-items:center;
      gap:8px;
      border:1px solid var(--line);
      background:#fff;
    }
    .dot{ width:8px; height:8px; border-radius:50%; background:var(--muted); }
    .low{ border-color: rgba(220,53,69,.35); background: rgba(220,53,69,.12); color:#dc3545; }
    .low .dot{ background:#dc3545; }
    .ok{ border-color: rgba(25,135,84,.35); background: rgba(25,135,84,.12); color:#198754; }
    .ok .dot{ background:#198754; }

    .action-btn{
      border-radius:999px;
      padding:8px 12px;
      font-weight:900;
      font-size:13px;
      line-height:1;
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

    .form-label{
      font-weight:800;
      color:var(--muted);
      font-size:12px;
      text-transform:uppercase;
      letter-spacing:.4px;
    }
    .form-control{
      border-radius:14px;
      border:1px solid var(--line);
      padding:10px 12px;
    }
    .form-control:focus{
      border-color: rgba(13,110,253,.55);
      box-shadow: 0 0 0 5px rgba(13,110,253,.12);
    }

    .btn-outline-dark{ border-radius:999px; font-weight:900; padding:10px 14px; }
    .alert{
      border-radius:16px;
      border:1px solid var(--line);
      box-shadow: var(--shadow);
    }
  </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="page-content">

  <div class="hero d-flex justify-content-between align-items-start flex-wrap gap-3">
    <div>
      <h1>Inventory</h1>
      <div class="subtitle"></div>
    </div>

    <button class="btn btn-blue btn-pill" data-bs-toggle="modal" data-bs-target="#addItemModal">
      <i class="bi bi-plus-lg me-1"></i> Add Item
    </button>
  </div>

  <div class="toolbar d-flex justify-content-between align-items-center flex-wrap gap-2">
    <form method="GET" class="d-flex align-items-center gap-2 flex-wrap" style="margin:0;">
      <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" class="form-control searchbox" placeholder="Search inventory...">
      <button class="btn btn-outline-dark btn-pill" type="submit">
        <i class="bi bi-search me-1"></i> Search
      </button>
      <?php if ($q !== ''): ?>
        <a href="inventory.php" class="btn btn-light btn-pill" style="border:1px solid var(--line);">
          Clear
        </a>
      <?php endif; ?>
    </form>

    <div class="muted2">
      Showing <b><?= count($items) ?></b> item(s)
    </div>
  </div>

  <?php if ($flash): ?>
    <div class="alert alert-<?= htmlspecialchars($flash_type) ?>"><?= htmlspecialchars($flash) ?></div>
  <?php endif; ?>

  <div class="card-soft">
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead>
          <tr>
            <th style="width: 36%;">Item</th>
            <th style="width: 10%;">Unit</th>
            <th style="width: 16%;">Available</th>
            <th style="width: 14%;">Reorder</th>
            <th style="width: 10%;">Status</th>
            <th style="width: 14%;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$items): ?>
            <tr>
              <td colspan="6" class="text-center text-muted py-4">No items yet.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($items as $it): ?>
              <?php
                $qty = (int)$it['quantity'];
                $re  = (int)$it['reorder_level'];
                $isLow = ($re > 0 && $qty <= $re);
              ?>
              <tr>
                <td>
                  <div class="item-name"><?= htmlspecialchars($it['item_name']) ?></div>
                  <div class="muted2">ID: <?= (int)$it['id'] ?></div>
                </td>
                <td><?= htmlspecialchars($it['unit'] ?: 'pcs') ?></td>
                <td>
                  <span class="qty-pill">
                    <i class="bi bi-box-seam" style="color:var(--blue)"></i>
                    <?= $qty ?>
                  </span>
                </td>
                <td><?= $re ?></td>
                <td>
                  <?php if ($isLow): ?>
                    <span class="status-pill low"><span class="dot"></span>LOW</span>
                  <?php else: ?>
                    <span class="status-pill ok"><span class="dot"></span>OK</span>
                  <?php endif; ?>
                </td>
                <td>
                  <button
                    type="button"
                    class="btn btn-outline-primary action-btn"
                    data-bs-toggle="modal"
                    data-bs-target="#editItemModal"
                    data-id="<?= (int)$it['id'] ?>"
                    data-name="<?= htmlspecialchars($it['item_name'], ENT_QUOTES) ?>"
                    data-unit="<?= htmlspecialchars($it['unit'] ?: 'pcs', ENT_QUOTES) ?>"
                    data-qty="<?= (int)$it['quantity'] ?>"
                    data-reorder="<?= (int)$it['reorder_level'] ?>"
                  >
                    Edit
                  </button>

                  <button
                    type="button"
                    class="btn btn-outline-danger action-btn"
                    data-bs-toggle="modal"
                    data-bs-target="#deleteItemModal"
                    data-id="<?= (int)$it['id'] ?>"
                    data-name="<?= htmlspecialchars($it['item_name'], ENT_QUOTES) ?>"
                  >
                    Delete
                  </button>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<!-- ✅ ADD ITEM MODAL -->
<div class="modal fade" id="addItemModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <form method="POST">
        <div class="modal-header">
          <h5 class="modal-title">Add Inventory Item</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Item Name</label>
              <input type="text" name="item_name" class="form-control" placeholder="e.g. Copper Foil" required>
            </div>

            <div class="col-md-3">
              <label class="form-label">Unit</label>
              <input type="text" name="unit" class="form-control" value="pcs" placeholder="pcs / kg / roll">
            </div>

            <div class="col-md-3">
              <label class="form-label">Starting Qty</label>
              <input type="number" name="quantity" class="form-control" min="0" value="0" required>
            </div>

            <div class="col-md-4">
              <label class="form-label">Reorder Level</label>
              <input type="number" name="reorder_level" class="form-control" min="0" value="0">
              <div class="muted2 mt-1">If qty ≤ reorder level, magiging LOW stock.</div>
            </div>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-light btn-pill" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" name="add_item" class="btn btn-blue btn-pill">Save Item</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ✅ EDIT ITEM MODAL -->
<div class="modal fade" id="editItemModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <form method="POST">
        <input type="hidden" name="id" id="edit_id">
        <div class="modal-header">
          <h5 class="modal-title">Edit Item</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Item Name</label>
              <input type="text" name="item_name" id="edit_name" class="form-control" required>
            </div>

            <div class="col-md-3">
              <label class="form-label">Unit</label>
              <input type="text" name="unit" id="edit_unit" class="form-control" required>
            </div>

            <div class="col-md-3">
              <label class="form-label">Quantity</label>
              <input type="number" name="quantity" id="edit_qty" class="form-control" min="0" required>
            </div>

            <div class="col-md-4">
              <label class="form-label">Reorder Level</label>
              <input type="number" name="reorder_level" id="edit_reorder" class="form-control" min="0" required>
            </div>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-light btn-pill" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" name="update_item" class="btn btn-blue btn-pill">Save Changes</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ✅ DELETE CONFIRM MODAL -->
<div class="modal fade" id="deleteItemModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="POST">
        <input type="hidden" name="id" id="delete_id">
        <div class="modal-header">
          <h5 class="modal-title">Delete Item</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <div class="modal-body">
          <p class="mb-1">Are you sure you want to delete:</p>
          <div class="fw-bold" id="delete_name">Item</div>
          <div class="muted2 mt-2">Note: If item has stock movements, delete will be blocked.</div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-light btn-pill" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" name="delete_item" class="btn btn-danger btn-pill">Yes, Delete</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
  // Fill EDIT modal
  document.getElementById('editItemModal').addEventListener('show.bs.modal', function (event) {
    const btn = event.relatedTarget;
    document.getElementById('edit_id').value      = btn.getAttribute('data-id');
    document.getElementById('edit_name').value    = btn.getAttribute('data-name');
    document.getElementById('edit_unit').value    = btn.getAttribute('data-unit');
    document.getElementById('edit_qty').value     = btn.getAttribute('data-qty');
    document.getElementById('edit_reorder').value = btn.getAttribute('data-reorder');
  });

  // Fill DELETE modal
  document.getElementById('deleteItemModal').addEventListener('show.bs.modal', function (event) {
    const btn = event.relatedTarget;
    document.getElementById('delete_id').value = btn.getAttribute('data-id');
    document.getElementById('delete_name').textContent = btn.getAttribute('data-name');
  });
</script>

</body>
</html>
