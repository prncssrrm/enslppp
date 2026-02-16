<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$current_page = basename($_SERVER['PHP_SELF']);
$user_role = isset($_SESSION['role']) ? strtolower(trim($_SESSION['role'])) : '';

// ✅ HR pages list (para auto-open yung collapse)
$hr_pages = ['employees.php','payroll.php','attendance.php','thirteenth_month.php'];
$is_hr_open = in_array($current_page, $hr_pages);

// ✅ PROJECT pages list (para auto-open din)
$project_pages = ['projects.php','production_history.php','stock_movement.php','workflow.php','steps.php','work_orders.php'];
$is_project_open = in_array($current_page, $project_pages);
?>

<!-- ✅ Bootstrap Icons (needed for bi icons) -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">

<style>
    :root {
        --sb-width: 260px;
        --primary-blue: #0d6efd;
        --sidebar-bg: #1a1d20;
    }

    body {
        font-family: 'Inter', sans-serif !important;
        margin: 0 !important;
        background-color: #f8f9fa;
    }

    /* ✅ make sure sidebar always clickable */
    .sidebar { 
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        bottom: 0 !important;
        width: var(--sb-width) !important; 
        background-color: var(--sidebar-bg) !important;
        z-index: 99999 !important;  /* ✅ raised */
        padding: 20px 15px !important;
        display: flex !important;
        flex-direction: column !important;
        box-sizing: border-box !important;
    }

    .brand-section {
        padding: 0 10px 15px 10px !important;
        border-bottom: 1px solid #2d3238 !important;
        margin-bottom: 10px !important;
    }
    
    .brand-section h4 {
        font-size: 1.2rem !important;
        font-weight: 700 !important;
        color: white !important;
        margin: 0 !important;
        display: flex !important;
        align-items: center !important;
        gap: 10px !important;
    }

    .menu-header {
        color: #6c757d !important;
        font-size: 0.65rem !important;
        font-weight: 700 !important;
        text-transform: uppercase !important;
        letter-spacing: 1px !important;
        margin: 12px 0 5px 12px !important;
    }

    .nav-link {
        display: flex !important;
        align-items: center !important;
        color: #adb5bd !important;
        padding: 8px 15px !important;
        text-decoration: none !important;
        border-radius: 6px !important;
        margin-bottom: 2px !important;
        transition: all 0.2s ease !important;
        font-size: 0.85rem !important;
        cursor: pointer !important;
    }

    .nav-link i {
        width: 22px !important;
        font-size: 1rem !important;
        margin-right: 8px !important;
        text-align: center !important;
    }

    .nav-link:hover { background-color: rgba(255,255,255,0.05) !important; color: white !important; }
    
    .nav-link.active {
        background-color: var(--primary-blue) !important;
        color: white !important;
    }

    .user-footer { 
        margin-top: auto !important; 
        padding-top: 15px !important; 
        border-top: 1px solid #2d3238 !important; 
    }

    .user-name { color: white !important; font-size: 0.8rem !important; font-weight: 600 !important; }
    .logout-btn { color: #dc3545 !important; padding: 5px 15px !important; font-size: 0.8rem !important; }
</style>

<div class="sidebar">
    <div class="brand-section">
        <h4><i class="bi bi-cpu-fill text-primary"></i> ENSLP </h4>
    </div>

    <!-- ✅ DASHBOARD (fixed link) -->
    <a href="dashboard.php" class="nav-link <?= ($current_page == 'dashboard.php') ? 'active' : '' ?>">
        <i class="bi bi-speedometer2"></i> Dashboard
    </a>

    <!-- ✅ HR MODULE COLLAPSIBLE -->
    <a class="nav-link d-flex justify-content-between align-items-center <?= $is_hr_open ? 'active' : '' ?>"
       data-bs-toggle="collapse"
       href="#hrMenu"
       role="button"
       aria-expanded="<?= $is_hr_open ? 'true' : 'false' ?>"
       aria-controls="hrMenu">
        <span><i class="bi bi-person-vcard"></i> HR Management</span>
        <i class="bi bi-chevron-down small"></i>
    </a>

    <div class="collapse <?= $is_hr_open ? 'show' : '' ?>" id="hrMenu">
        <a href="employees.php" class="nav-link ps-4 <?= ($current_page == 'employees.php') ? 'active' : '' ?>">
            <i class="bi bi-people"></i> Employees
        </a>

        <a href="payroll.php" class="nav-link ps-4 <?= ($current_page == 'payroll.php') ? 'active' : '' ?>">
            <i class="bi bi-receipt-cutoff"></i> Payroll
        </a>

        <a href="thirteenth_month.php" class="nav-link ps-4 <?= ($current_page == 'thirteenth_month.php') ? 'active' : '' ?>">
            <i class="bi bi-gift"></i> 13th Month
        </a>

        <a href="attendance.php" class="nav-link ps-4 <?= ($current_page == 'attendance.php') ? 'active' : '' ?>">
            <i class="bi bi-calendar-check"></i> Attendance
        </a>
    </div>

    <!-- ✅ INVENTORY -->
    <a href="inventory.php" class="nav-link <?= ($current_page == 'inventory.php') ? 'active' : '' ?>">
        <i class="bi bi-box-seam"></i> Inventory
    </a>

    <!-- ✅ PROJECT MODULE COLLAPSIBLE -->
    <a class="nav-link d-flex justify-content-between align-items-center <?= $is_project_open ? 'active' : '' ?>"
       data-bs-toggle="collapse"
       href="#projectMenu"
       role="button"
       aria-expanded="<?= $is_project_open ? 'true' : 'false' ?>"
       aria-controls="projectMenu">
        <span><i class="bi bi-diagram-3"></i> Project</span>
        <i class="bi bi-chevron-down small"></i>
    </a>

    <div class="collapse <?= $is_project_open ? 'show' : '' ?>" id="projectMenu">
        <a href="projects.php" class="nav-link ps-4 <?= ($current_page == 'projects.php') ? 'active' : '' ?>">
            <i class="bi bi-kanban"></i> Work Orders
        </a>

        <a href="production_history.php" class="nav-link ps-4 <?= ($current_page == 'production_history.php') ? 'active' : '' ?>">
            <i class="bi bi-clock-history"></i> Production History
        </a>

        <a href="stock_movement.php" class="nav-link ps-4 <?= ($current_page == 'stock_movement.php') ? 'active' : '' ?>">
            <i class="bi bi-arrow-left-right"></i> Stock Movement
        </a>
    </div>

    <!-- ✅ ACCOUNTING -->
    <a href="accounting.php" class="nav-link <?= ($current_page == 'accounting.php') ? 'active' : '' ?>">
        <i class="bi bi-calculator"></i> Accounting
    </a>

    <!-- ✅ DELIVERY -->
    <a href="delivery.php" class="nav-link <?= ($current_page == 'delivery.php') ? 'active' : '' ?>">
        <i class="bi bi-truck"></i> Delivery
    </a>

    <?php if ($user_role === 'admin'): ?>
        <p class="menu-header">Admin</p>
        <a href="users.php" class="nav-link <?= ($current_page == 'users.php') ? 'active' : '' ?>">
            <i class="bi bi-people"></i> Users
        </a>
        <a href="logs.php" class="nav-link <?= ($current_page == 'logs.php') ? 'active' : '' ?>">
            <i class="bi bi-clock-history"></i> Logs
        </a>
    <?php endif; ?>

    <div class="user-footer">
        <div class="px-2 mb-2">
            <small class="text-muted d-block" style="font-size: 0.65rem;">User:</small>
            <span class="user-name"><?= htmlspecialchars($_SESSION['full_name'] ?? 'User') ?></span>
        </div>
        <a href="logout.php" class="nav-link logout-btn">
            <i class="bi bi-box-arrow-right"></i> Logout
        </a>
    </div>
</div>

<!-- ✅ Bootstrap JS (needed for collapse to work) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
