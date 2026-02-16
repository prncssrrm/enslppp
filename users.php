<?php 
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include 'config.php'; 

// --- ACCESS CONTROL (Case-insensitive check para safe) ---
$user_role = isset($_SESSION['role']) ? strtolower(trim($_SESSION['role'])) : '';
if (!isset($_SESSION['user_id']) || $user_role !== 'admin') {
    header("Location: index.php");
    exit();
}

// --- DELETE LOGIC ---
if (isset($_GET['delete_user'])) {
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND id != ?");
    $stmt->execute([$_GET['delete_user'], $_SESSION['user_id']]);
    header("Location: users.php?status=deleted");
    exit();
}

// --- ADD LOGIC ---
if (isset($_POST['add_user'])) {
    $username = trim($_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role']; 

    $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
    $stmt->execute([$username, $password, $role]);
    header("Location: users.php?status=added");
    exit();
}

// --- UPDATE LOGIC ---
if (isset($_POST['update_user'])) {
    $id = $_POST['user_id'];
    $username = trim($_POST['username']);
    $role = $_POST['role'];

    if (!empty($_POST['password'])) {
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET username = ?, password = ?, role = ? WHERE id = ?");
        $stmt->execute([$username, $password, $role, $id]);
    } else {
        $stmt = $conn->prepare("UPDATE users SET username = ?, role = ? WHERE id = ?");
        $stmt->execute([$username, $role, $id]);
    }
    header("Location: users.php?status=updated");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>User Management - ENSLP IMS</title>

  <!-- ✅ Inter Font -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

  <!-- Bootstrap -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">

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
      color: var(--text);
      font-family: 'Inter', system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
    }

    .main-content{
      margin-left: var(--sidebar-width) !important;
      padding: 24px 22px 46px !important;
      width: calc(100% - var(--sidebar-width));
      min-height: 100vh;
      transition: none !important;
    }

    .wrap{ max-width: 1200px; margin: 0 auto; }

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
      line-height: 1.1;
    }
    .page-sub{
      margin: 6px 0 0;
      color: var(--muted);
      font-size: 13.5px;
      font-weight: 500;
    }

    .hero-actions{
      display:flex;
      gap:10px;
      align-items:center;
      flex-wrap:wrap;
    }

    /* ✅ Buttons (same as your modern pages) */
    .btn-ui{
      display:inline-flex;
      align-items:center;
      justify-content:center;
      gap:8px;
      border-radius: 14px;
      padding: 11px 14px;
      font-weight: 800;
      cursor: pointer;
      border: 1px solid transparent;
      transition: .14s ease;
      text-decoration: none;
      white-space: nowrap;
      font-family: inherit;
      font-size: 14px;
    }
    .btn-primary-ui{
      background: linear-gradient(180deg, var(--primary), var(--primary2));
      color:#fff !important;
      box-shadow: 0 14px 22px rgba(37,99,235,.20);
    }
    .btn-primary-ui:hover{ filter:brightness(.98); transform: translateY(-1px); }
    .btn-primary-ui:active{ transform: translateY(0); }

    .btn-soft-ui{
      background: rgba(37,99,235,.10);
      border-color: rgba(37,99,235,.18);
      color: var(--primary2) !important;
    }
    .btn-soft-ui:hover{ background: rgba(37,99,235,.14); }

    /* ✅ Card */
    .module-card{
      background: rgba(255,255,255,.92);
      border: 1px solid var(--line);
      border-radius: var(--radius);
      box-shadow: var(--shadow);
      overflow: hidden;
      backdrop-filter: blur(6px);
    }

    /* ✅ Table */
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
      color: var(--text);
    }
    .table tbody tr:hover td{
      background: rgba(37,99,235,.06);
    }

    .user-meta{
      color: var(--muted);
      font-size: 12.5px;
      font-weight: 500;
    }

    /* ✅ Role badges */
    .role-badge{
      display:inline-flex;
      align-items:center;
      gap:8px;
      padding: 6px 10px;
      border-radius: 999px;
      font-size: 12px;
      font-weight: 800;
      border: 1px solid var(--line);
      background:#f8fafc;
      color:#334155;
      white-space: nowrap;
      text-transform: uppercase;
    }
    .role-badge::before{
      content:"";
      width:8px;height:8px;border-radius:999px;
      background:#94a3b8;
    }

    .r-admin{ background:#eff6ff; color:#1d4ed8; border-color: rgba(37,99,235,.18); }
    .r-admin::before{ background:#2563eb; }

    .r-production{ background:#fff7ed; color:#9a3412; border-color: rgba(249,115,22,.22); }
    .r-production::before{ background:#f97316; }

    .r-staff{ background:#ecfdf3; color:#166534; border-color: rgba(34,197,94,.22); }
    .r-staff::before{ background:#22c55e; }

    /* ✅ Action icons */
    .icon-btn{
      width: 38px;
      height: 38px;
      border-radius: 12px;
      display:inline-flex;
      align-items:center;
      justify-content:center;
      border: 1px solid var(--line);
      background: #fff;
      transition: .14s ease;
      color: #0f172a;
      text-decoration: none;
    }
    .icon-btn:hover{
      transform: translateY(-1px);
      background: rgba(37,99,235,.06);
      border-color: rgba(37,99,235,.22);
      color: var(--primary2);
    }
    .icon-danger:hover{
      background: rgba(239,68,68,.08);
      border-color: rgba(239,68,68,.18);
      color: #b91c1c;
    }

    /* ✅ Modal polish */
    .modal-content{
      border: 1px solid var(--line);
      border-radius: 18px;
      box-shadow: var(--shadow);
      overflow: hidden;
    }
    .modal-header{
      background: linear-gradient(135deg, rgba(255,255,255,.98), rgba(239,246,255,.92));
      border-bottom: 1px solid var(--line) !important;
    }
    .form-label{
      font-size: 12px;
      font-weight: 800;
      letter-spacing: .06em;
      color: #475569;
    }
    .form-control, .form-select{
      border-radius: 14px;
      border: 1px solid var(--line);
      padding: 11px 12px;
      font-family: inherit;
    }
    .form-control:focus, .form-select:focus{
      border-color: rgba(37,99,235,.55);
      box-shadow: 0 0 0 4px var(--primarySoft);
    }

    @media (max-width: 992px){
      .main-content{ margin-left: 0 !important; width: 100%; }
    }
  </style>
</head>

<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
  <div class="wrap">

    <!-- ✅ HERO -->
    <div class="hero">
      <div class="hero-title">
        <div class="hero-ico"><i class="bi bi-people"></i></div>
        <div>
          <h1 class="page-title">User Management</h1>
          <p class="page-sub"></p>
        </div>
      </div>

      <div class="hero-actions">
        <button class="btn-ui btn-primary-ui" data-bs-toggle="modal" data-bs-target="#addUserModal">
          <i class="bi bi-person-plus"></i> Add User
        </button>
      </div>
    </div>

    <!-- ✅ TABLE -->
    <div class="module-card">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead>
            <tr>
              <th class="ps-4">Username</th>
              <th>Role</th>
              <th class="text-end pe-4">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php
              $users = $conn->query("SELECT * FROM users ORDER BY id DESC");
              while($row = $users->fetch(PDO::FETCH_ASSOC)):

                $role = strtolower(trim($row['role'] ?? 'staff'));
                $roleClass = 'r-staff';
                if ($role === 'admin') $roleClass = 'r-admin';
                if ($role === 'production') $roleClass = 'r-production';
            ?>
            <tr>
              <td class="ps-4">
                <div class="fw-bold"><?= htmlspecialchars($row['username']) ?></div>
                <div class="user-meta">ID: #<?= (int)$row['id'] ?></div>
              </td>

              <td>
                <span class="role-badge <?= $roleClass ?>">
                  <?= htmlspecialchars($row['role']) ?>
                </span>
              </td>

              <td class="text-end pe-4">
                <button class="icon-btn"
                        onclick="openEditModal('<?= $row['id'] ?>', '<?= htmlspecialchars($row['username']) ?>', '<?= $row['role'] ?>')"
                        title="Edit">
                  <i class="bi bi-pencil-square"></i>
                </button>

                <?php if($row['id'] != $_SESSION['user_id']): ?>
                  <button class="icon-btn icon-danger"
                          onclick="confirmDelete(<?= (int)$row['id'] ?>, '<?= htmlspecialchars($row['username']) ?>')"
                          title="Delete">
                    <i class="bi bi-trash3"></i>
                  </button>
                <?php endif; ?>
              </td>
            </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</div>

<!-- ✅ ADD MODAL -->
<div class="modal fade" id="addUserModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="POST">
        <div class="modal-header">
          <div>
            <h5 class="fw-bold mb-0">New User</h5>
            <div class="text-muted" style="font-size:13px;">Create a system account</div>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>

        <div class="modal-body p-4">
          <div class="mb-3">
            <label class="form-label">USERNAME</label>
            <input type="text" name="username" class="form-control" required>
          </div>

          <div class="mb-3">
            <label class="form-label">PASSWORD</label>
            <input type="password" name="password" class="form-control" required>
          </div>

          <div class="mb-0">
            <label class="form-label">ROLE</label>
            <select name="role" class="form-select" required>
              <option value="Admin">Admin</option>
              <option value="Production">Production</option>
              <option value="Staff">Staff</option>
            </select>
          </div>
        </div>

        <div class="modal-footer border-0 px-4 pb-4">
          <button type="submit" name="add_user" class="btn-ui btn-primary-ui w-100">
            Create Account
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ✅ EDIT MODAL -->
<div class="modal fade" id="editUserModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="POST">
        <input type="hidden" name="user_id" id="edit_user_id">

        <div class="modal-header">
          <div>
            <h5 class="fw-bold mb-0">Edit User</h5>
            <div class="text-muted" style="font-size:13px;">Update username, password, or role</div>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>

        <div class="modal-body p-4">
          <div class="mb-3">
            <label class="form-label">USERNAME</label>
            <input type="text" name="username" id="edit_username" class="form-control" required>
          </div>

          <div class="mb-3">
            <label class="form-label">NEW PASSWORD (Optional)</label>
            <input type="password" name="password" class="form-control" placeholder="Leave blank to keep current">
          </div>

          <div class="mb-0">
            <label class="form-label">ROLE</label>
            <select name="role" id="edit_role" class="form-select" required>
              <option value="Admin">Admin</option>
              <option value="Production">Production</option>
              <option value="Staff">Staff</option>
            </select>
          </div>
        </div>

        <div class="modal-footer border-0 px-4 pb-4">
          <button type="submit" name="update_user" class="btn-ui btn-primary-ui w-100">
            Save Changes
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
  const urlParams = new URLSearchParams(window.location.search);
  if(urlParams.get('status')) {
    Swal.fire({ icon: 'success', title: 'Success!', showConfirmButton: false, timer: 1000 });
  }

  function openEditModal(id, username, role) {
    document.getElementById('edit_user_id').value = id;
    document.getElementById('edit_username').value = username;
    document.getElementById('edit_role').value = role;
    new bootstrap.Modal(document.getElementById('editUserModal')).show();
  }

  function confirmDelete(id, name) {
    Swal.fire({
      title: 'Delete User?',
      text: `Remove ${name}?`,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#d33',
      confirmButtonText: 'Yes, delete it'
    }).then((result) => {
      if (result.isConfirmed) window.location.href = `users.php?delete_user=${id}`;
    })
  }
</script>
</body>
</html>
