<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

require_once "config.php"; // PDO ($conn)
function h($s){ return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }

$self = 'projects.php';

$msg = "";
$err = "";

/* Status options */
$WO_STATUSES = ["Pending","In Progress","On Hold","Completed"];

/* =========================
   FLASH MESSAGES (GET)
========================= */
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'wo_created') $msg = "Work Order Created!";
    if ($_GET['msg'] === 'wo_updated') $msg = "Work Order Updated!";
    if ($_GET['msg'] === 'wo_deleted') $msg = "Work Order Deleted!";
}

/* =========================
   DELETE WORK ORDER (GET)
========================= */
if (isset($_GET['delete_wo'])) {
    $wid = (int)$_GET['delete_wo'];
    try {
        $stmt = $conn->prepare("DELETE FROM work_orders WHERE id=?");
        $stmt->execute([$wid]);
        header("Location: $self?msg=wo_deleted");
        exit();
    } catch (PDOException $e) {
        $err = "DB Error (Delete WO): " . $e->getMessage();
    }
}

/* =========================
   HANDLE POST
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* =========================
       CREATE WORK ORDER
    ========================= */
    if (isset($_POST['add_wo'])) {

        $product_name   = trim($_POST['product_name'] ?? '');
        $client_name    = trim($_POST['wo_client_name'] ?? '');
        $status         = $_POST['wo_status'] ?? 'Pending';
        $date_started   = $_POST['date_started'] ?? '';
        $date_completed = $_POST['date_completed'] ?? null;

        if (!$product_name || !$client_name || !$date_started) {
            $err = "Work Order: required Product Name, Client Name, Date Started.";
        } else {

            // date_completed logic
            if ($status !== 'Completed') {
                $date_completed = null;
            } else {
                if (empty($date_completed)) $date_completed = date('Y-m-d');
            }

            // ✅ generate WO number: WO-YYYY-0001 (based on last id)
            $year = date('Y');
            $last = $conn->query("SELECT id FROM work_orders ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
            $next = (int)($last['id'] ?? 0) + 1;
            $wo_no = "WO-$year-" . str_pad((string)$next, 4, "0", STR_PAD_LEFT);

            // ✅ defaults
            $qty          = 0;
            $start_date   = $date_started;
            $due_date     = null;
            $remarks      = null;
            $finished_at  = null;
            $current_step = "Allocation";

            try {
                $stmt = $conn->prepare("
                    INSERT INTO work_orders
                    (wo_no, product_name, client_name, qty, start_date, due_date, status, date_started, date_completed, remarks, created_at, finished_at, current_step)
                    VALUES
                    (?,?,?,?,?,?,?,?,?,?, NOW(), ?, ?)
                ");
                $stmt->execute([
                    $wo_no,
                    $product_name,
                    $client_name,
                    $qty,
                    $start_date,
                    $due_date,
                    $status,
                    $date_started,
                    $date_completed,
                    $remarks,
                    $finished_at,
                    $current_step
                ]);

                header("Location: $self?msg=wo_created");
                exit();

            } catch (PDOException $e) {
                $err = "DB Error (Create WO): " . $e->getMessage();
            }
        }
    }

    /* =========================
       UPDATE WORK ORDER (Modal)
    ========================= */
    if (isset($_POST['update_wo'])) {

        $id             = (int)($_POST['id'] ?? 0);
        $status         = $_POST['wo_status'] ?? 'Pending';
        $date_started   = $_POST['date_started'] ?? '';
        $date_completed = $_POST['date_completed'] ?? null;

        if (!$id || !$date_started) {
            $err = "Update Work Order: Date Started is required.";
        } else {

            if ($status !== 'Completed') {
                $date_completed = null;
                $finished_at = null;
            } else {
                if (empty($date_completed)) $date_completed = date('Y-m-d');
                $finished_at = date('Y-m-d H:i:s');
            }

            try {
                $stmt = $conn->prepare("
                    UPDATE work_orders
                    SET
                      status=?,
                      date_started=?,
                      start_date=?,
                      date_completed=?,
                      finished_at=?
                    WHERE id=?
                ");
                $stmt->execute([
                    $status,
                    $date_started,
                    $date_started,
                    $date_completed,
                    $finished_at,
                    $id
                ]);

                header("Location: $self?msg=wo_updated");
                exit();

            } catch (PDOException $e) {
                $err = "DB Error (Update WO): " . $e->getMessage();
            }
        }
    }
}

/* =========================
   FETCH WORK ORDERS
========================= */
try {
    $work_orders = $conn->query("SELECT * FROM work_orders ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $work_orders = [];
    $err = "DB Error (Fetch WO): " . $e->getMessage();
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Work Orders</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

<style>
  :root{
    --sb-width: 260px;
    --bg:#f5f8ff;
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
    font-family:'Inter',system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;
  }
  .main-content{ margin-left: var(--sb-width); padding: 24px 22px 46px; }
  .wrap{ max-width: 1280px; margin:0 auto; }

  .hero{
    border:1px solid var(--line);
    border-radius:22px;
    background: linear-gradient(135deg, rgba(255,255,255,.95), rgba(239,246,255,.88));
    box-shadow: var(--shadow2);
    padding:18px;
    margin-bottom:14px;
    display:flex; align-items:flex-start; justify-content:space-between; gap:14px; flex-wrap:wrap;
  }
  .hero-title{ display:flex; gap:12px; align-items:center; }
  .hero-ico{
    width:46px;height:46px;border-radius:16px;
    background: rgba(37,99,235,.12);
    border:1px solid rgba(37,99,235,.18);
    display:grid;place-items:center;
    color:var(--primary); font-weight:900;
  }
  .page-title{ margin:0; font-size:26px; font-weight:800; letter-spacing:-.035em; line-height:1.1; }
  .page-sub{ margin:6px 0 0; color:var(--muted); font-size:13.5px; font-weight:500; }
  .hero-chips{ display:flex; gap:10px; flex-wrap:wrap; align-items:center; }
  .chip{
    display:inline-flex; align-items:center; gap:8px;
    padding: 8px 12px; border-radius:999px;
    border:1px solid var(--line); background:#fff;
    color:#334155; font-size:13px; font-weight:700;
    box-shadow: 0 10px 18px rgba(15,23,42,.05);
  }
  .dot{ width:10px;height:10px;border-radius:999px;background:var(--primary); box-shadow:0 0 0 5px rgba(37,99,235,.12); }

  .card{
    background: rgba(255,255,255,.92);
    border:1px solid var(--line);
    border-radius: var(--radius);
    box-shadow: var(--shadow);
    padding:16px;
    margin-bottom:16px;
    backdrop-filter: blur(6px);
  }
  .card h3{ margin:0 0 12px; font-size:16px; font-weight:800; letter-spacing:-.02em; }
  .card-sub{ margin:-6px 0 12px; color:var(--muted); font-size:13px; font-weight:500; }

  .row{ display:flex; gap:10px; flex-wrap:wrap; align-items:end; }
  .field{ flex:1; min-width:170px; display:flex; flex-direction:column; gap:6px; }
  .label{ font-size:12px; color:var(--muted); font-weight:700; letter-spacing:.02em; }

  input, select, button{
    width:100%;
    border-radius:14px;
    border:1px solid var(--line);
    background:#fff;
    padding:11px 12px;
    font-size:14px;
    color:var(--text);
    outline:none;
    font-family: inherit;
  }
  input:focus, select:focus{
    border-color: rgba(37,99,235,.55);
    box-shadow: 0 0 0 4px var(--primarySoft);
  }

  .btn{
    display:inline-flex; align-items:center; justify-content:center; gap:8px;
    border-radius:14px; padding:11px 14px; font-weight:800;
    cursor:pointer; border:1px solid transparent; transition:.14s ease;
    text-decoration:none; white-space:nowrap;
  }
  .btn-primary{
    background: linear-gradient(180deg, var(--primary), var(--primary2));
    color:#fff;
    box-shadow: 0 14px 22px rgba(37,99,235,.20);
  }
  .btn-primary:hover{ filter:brightness(.98); transform: translateY(-1px); }

  .btn-ghost{
    background:#fff;
    border:1px solid rgba(15,23,42,.12);
    color:#0f172a;
  }
  .btn-danger{
    background:#fff;
    border:1px solid rgba(225,29,72,.22);
    color:#9f1239;
  }

  .msg{
    padding:12px 14px; border-radius:16px; margin:0 0 12px;
    border:1px solid var(--line);
    box-shadow: 0 12px 24px rgba(15,23,42,.06);
    font-weight:700; font-size:14px;
  }
  .ok{ background:#ecfdf3; border-color:#bbf7d0; color:#166534; }
  .bad{ background:#fff1f2; border-color:#fecdd3; color:#9f1239; }

  .table-wrap{ border:1px solid var(--line); border-radius:16px; overflow:hidden; background:#fff; }
  table{ width:100%; border-collapse:collapse; }
  thead th{
    background: linear-gradient(180deg, #f8fbff, #eef4ff);
    padding: 12px 10px;
    font-size:12px; color:#334155;
    text-transform: uppercase; letter-spacing:.06em;
    border-bottom:1px solid var(--line);
    white-space:nowrap; font-weight:800;
  }
  td{
    padding: 12px 10px;
    border-bottom: 1px solid rgba(15,23,42,.06);
    font-size:14px;
    vertical-align: top;
  }
  tbody tr:nth-child(even) td{ background: rgba(37,99,235,0.02); }
  tbody tr:hover td{ background: rgba(37,99,235,0.06); }

  .cell-strong{ font-weight:800; }
  .muted{ color:var(--muted); font-size:13px; }

  .badge{
    display:inline-flex; align-items:center; gap:8px;
    padding: 6px 10px; border-radius:999px;
    font-size:12px; font-weight:800;
    border:1px solid var(--line);
    background:#f8fafc; color:#334155;
  }
  .badge::before{ content:""; width:8px;height:8px;border-radius:999px;background:#94a3b8; }
  .b-pending{ background:#eff6ff; border-color: rgba(37,99,235,.18); color:#1d4ed8; }
  .b-pending::before{ background:#2563eb; }
  .b-progress{ background:#ecfeff; border-color: rgba(6,182,212,.22); color:#0e7490; }
  .b-progress::before{ background:#06b6d4; }
  .b-hold{ background:#fff7ed; border-color: rgba(249,115,22,.22); color:#9a3412; }
  .b-hold::before{ background:#f97316; }
  .b-completed{ background:#ecfdf3; border-color: rgba(34,197,94,.22); color:#166534; }
  .b-completed::before{ background:#22c55e; }

  /* ✅ actions */
  .actions{ display:flex; gap:8px; flex-wrap:wrap; justify-content:flex-end; }
  .actions .btn{ padding:9px 12px; border-radius:12px; width:auto; }

  /* ✅ modal */
  .modal-backdrop{
    position:fixed; inset:0;
    background: rgba(2,6,23,.55);
    display:none;
    align-items:center;
    justify-content:center;
    padding: 18px;
    z-index: 99999;
  }
  .modal{
    width: min(720px, 100%);
    background: rgba(255,255,255,.96);
    border: 1px solid rgba(255,255,255,.45);
    border-radius: 18px;
    box-shadow: 0 24px 60px rgba(2,6,23,.35);
    overflow:hidden;
    backdrop-filter: blur(10px);
    transform: translateY(6px);
  }
  .modal-head{
    padding: 14px 16px;
    display:flex; align-items:center; justify-content:space-between; gap:10px;
    border-bottom: 1px solid var(--line);
    background: linear-gradient(180deg, #f8fbff, #eef4ff);
  }
  .modal-title{
    margin:0;
    font-size:14px;
    font-weight:900;
    letter-spacing:-.02em;
  }
  .modal-close{
    width:38px; height:38px;
    border-radius:12px;
    border:1px solid rgba(15,23,42,.12);
    background:#fff;
    font-weight:900;
    cursor:pointer;
  }
  .modal-body{ padding: 14px 16px; }
  .modal-foot{
    padding: 14px 16px;
    border-top:1px solid var(--line);
    display:flex; gap:10px; justify-content:flex-end; flex-wrap:wrap;
    background:#fff;
  }
  .grid{
    display:grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
  }
  .grid .field{ min-width:0; }
  .full{ grid-column: 1 / -1; }

  @media (max-width: 900px){
    .main-content{ margin-left:0; }
    .grid{ grid-template-columns: 1fr; }
  }
</style>
</head>

<body>
<?php include 'sidebar.php'; ?>

<div class="main-content">
  <div class="wrap">

    <div class="hero">
      <div class="hero-title">
        <div class="hero-ico">PW</div>
        <div>
          <h1 class="page-title">Work Orders</h1>
          <p class="page-sub">Simple work order list (no tracking/workflow).</p>
        </div>
      </div>
      <div class="hero-chips">
        <span class="chip"><span class="dot"></span> System Active</span>
        <span class="chip">Blue / White Theme</span>
      </div>
    </div>

    <?php if ($msg): ?><div class="msg ok"><?=h($msg)?></div><?php endif; ?>
    <?php if ($err): ?><div class="msg bad"><?=h($err)?></div><?php endif; ?>

    <!-- ✅ CREATE WORK ORDER -->
    <div class="card">
      <h3>Create Work Order</h3>

      <form method="post" class="row">
        <div class="field">
          <div class="label">Product Name</div>
          <input name="product_name" placeholder="e.g. PCB / FFC Cable" required>
        </div>

        <div class="field">
          <div class="label">Client Name</div>
          <input name="wo_client_name" placeholder="e.g. ABC Electronics" required>
        </div>

        <div class="field">
          <div class="label">Status</div>
          <select name="wo_status">
            <?php foreach($WO_STATUSES as $s): ?>
              <option value="<?=h($s)?>"><?=h($s)?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="field">
          <div class="label">Date Started</div>
          <input type="date" name="date_started" required>
        </div>

        <div class="field">
          <div class="label">Date Completed (only if Completed)</div>
          <input type="date" name="date_completed">
        </div>

        <div class="field" style="min-width:160px;">
          <button class="btn btn-primary" name="add_wo">Create</button>
        </div>
      </form>
    </div>

    <!-- ✅ WORK ORDER LIST (VIEW ONLY + ACTIONS) -->
    <div class="card">
      <h3>Work Orders</h3>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th style="width:70px">ID</th>
              <th style="width:160px">WO No</th>
              <th>Product</th>
              <th>Client</th>
              <th style="width:170px">Status</th>
              <th style="width:150px">Date Started</th>
              <th style="width:170px">Date Completed</th>
              <th style="width:190px; text-align:right;">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$work_orders): ?>
              <tr><td colspan="8" class="muted">No work orders yet.</td></tr>
            <?php endif; ?>

            <?php foreach($work_orders as $wo):
              $st = $wo['status'] ?? 'Pending';
              $badgeClass = 'b-pending';
              if ($st === 'In Progress') $badgeClass = 'b-progress';
              if ($st === 'On Hold') $badgeClass = 'b-hold';
              if ($st === 'Completed') $badgeClass = 'b-completed';
            ?>
              <tr>
                <td><?=h($wo['id'])?></td>
                <td class="cell-strong"><?=h($wo['wo_no'] ?? '')?></td>
                <td class="cell-strong"><?=h($wo['product_name'] ?? '')?></td>
                <td><?=h($wo['client_name'] ?? '')?></td>
                <td><span class="badge <?=$badgeClass?>"><?=h($st)?></span></td>
                <td><?=h($wo['date_started'] ?? '')?></td>
                <td><?=h($wo['date_completed'] ?? '---')?></td>
                <td>
                  <div class="actions">
                    <button
                      type="button"
                      class="btn btn-ghost"
                      onclick='openEditModal(<?=json_encode([
                        "id"=>$wo["id"],
                        "wo_no"=>$wo["wo_no"] ?? "",
                        "product_name"=>$wo["product_name"] ?? "",
                        "client_name"=>$wo["client_name"] ?? "",
                        "status"=>$wo["status"] ?? "Pending",
                        "date_started"=>$wo["date_started"] ?? "",
                        "date_completed"=>$wo["date_completed"] ?? ""
                      ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)?>)'>
                      Edit
                    </button>

                    <a class="btn btn-danger"
                       href="<?=$self?>?delete_wo=<?=h($wo['id'])?>"
                       onclick="return confirm('Delete this Work Order?')">
                      Delete
                    </a>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</div>

<!-- ✅ EDIT MODAL -->
<div class="modal-backdrop" id="editBackdrop" onclick="backdropClose(event)">
  <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modalTitle" onclick="event.stopPropagation()">
    <div class="modal-head">
      <h4 class="modal-title" id="modalTitle">Edit Work Order</h4>
      <button class="modal-close" type="button" onclick="closeEditModal()">✕</button>
    </div>

    <form method="post" id="editForm">
      <div class="modal-body">
        <input type="hidden" name="id" id="m_id">

        <div class="grid">
          <div class="field full">
            <div class="label">WO No</div>
            <input id="m_wo_no" disabled>
            <div class="muted" style="margin-top:6px;">WO No is auto-generated.</div>
          </div>

          <div class="field">
            <div class="label">Product</div>
            <input id="m_product" disabled>
          </div>

          <div class="field">
            <div class="label">Client</div>
            <input id="m_client" disabled>
          </div>

          <div class="field">
            <div class="label">Status</div>
            <select name="wo_status" id="m_status" onchange="toggleCompletedDate()">
              <?php foreach($WO_STATUSES as $s): ?>
                <option value="<?=h($s)?>"><?=h($s)?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="field">
            <div class="label">Date Started</div>
            <input type="date" name="date_started" id="m_date_started" required>
          </div>

          <div class="field full" id="completedWrap">
            <div class="label">Date Completed (only if Completed)</div>
            <input type="date" name="date_completed" id="m_date_completed">
            <div class="muted" style="margin-top:6px;">If status is not Completed, this will be saved as empty.</div>
          </div>
        </div>
      </div>

      <div class="modal-foot">
        <button type="button" class="btn btn-ghost" onclick="closeEditModal()">Cancel</button>
        <button class="btn btn-primary" name="update_wo">Save Changes</button>
      </div>
    </form>
  </div>
</div>

<script>
  const backdrop = document.getElementById('editBackdrop');

  function openEditModal(data){
    // fill fields
    document.getElementById('m_id').value = data.id || '';
    document.getElementById('m_wo_no').value = data.wo_no || '';
    document.getElementById('m_product').value = data.product_name || '';
    document.getElementById('m_client').value = data.client_name || '';
    document.getElementById('m_status').value = data.status || 'Pending';
    document.getElementById('m_date_started').value = (data.date_started || '').slice(0,10);
    document.getElementById('m_date_completed').value = (data.date_completed || '').slice(0,10);

    toggleCompletedDate();
    backdrop.style.display = 'flex';

    // escape key
    document.addEventListener('keydown', escClose);
  }

  function closeEditModal(){
    backdrop.style.display = 'none';
    document.removeEventListener('keydown', escClose);
  }

  function escClose(e){
    if (e.key === 'Escape') closeEditModal();
  }

  function backdropClose(e){
    // if click outside modal
    if (e.target === backdrop) closeEditModal();
  }

  function toggleCompletedDate(){
    const st = document.getElementById('m_status').value;
    const wrap = document.getElementById('completedWrap');
    const completed = document.getElementById('m_date_completed');

    if (st === 'Completed') {
      wrap.style.display = 'block';
      // optional: if empty, auto-set today visually (still editable)
      if (!completed.value) {
        const d = new Date();
        const yyyy = d.getFullYear();
        const mm = String(d.getMonth()+1).padStart(2,'0');
        const dd = String(d.getDate()).padStart(2,'0');
        completed.value = `${yyyy}-${mm}-${dd}`;
      }
    } else {
      wrap.style.display = 'none';
      completed.value = ''; // ensure clears on submit
    }
  }
</script>

</body>
</html>
