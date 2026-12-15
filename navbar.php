<?php
require_once 'session_check.php';
requireLogin();

$current_page = basename($_SERVER['PHP_SELF']);
$role = $_SESSION['role'];
$is_student = ($role === 'Student');
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="style.css">

<!-- LEFT SIDEBAR -->
<aside id="sidebar" class="<?php echo $is_student ? 'bg-primary sidebar-student' : 'bg-dark sidebar-admin'; ?> text-white p-3 d-flex flex-column shadow">
    <div class="d-flex align-items-center justify-content-between pb-3 mb-3 border-bottom border-light border-opacity-25">
        <div>
            <span class="fs-5 fw-bold">MyFKLab</span>
            <span class="badge <?php echo $is_student ? 'bg-light text-primary' : 'bg-primary'; ?> ms-1"><?php echo htmlspecialchars($role); ?></span>
        </div>
        <button class="btn btn-sm btn-outline-light d-md-none" onclick="toggleSidebar()"><i class="bi bi-x-lg"></i></button>
    </div>

    <ul class="nav flex-column gap-2 mb-auto">
        <?php if ($is_student): ?>
            <li>
                <a href="student_profile.php" class="sidebar-link <?php echo $current_page == 'student_profile.php' ? 'active' : ''; ?>">
                    <i class="bi bi-person-badge"></i> <span>Profile & Equipment Catalog</span>
                </a>
            </li>
            <li>
                <a href="student_booking.php" class="sidebar-link <?php echo $current_page == 'student_booking.php' ? 'active' : ''; ?>">
                    <i class="bi bi-calendar-check"></i> <span>Lab & Workstation Booking</span>
                </a>
            </li>
            <li>
                <a href="student_borrowing.php" class="sidebar-link <?php echo $current_page == 'student_borrowing.php' ? 'active' : ''; ?>">
                    <i class="bi bi-cpu"></i> <span>Equipment Borrowing</span>
                </a>
            </li>
            <li>
                <a href="student_penalties.php" class="sidebar-link <?php echo $current_page == 'student_penalties.php' ? 'active' : ''; ?>">
                    <i class="bi bi-exclamation-triangle"></i> <span>My Penalties & Demerits</span>
                </a>
            </li>
        <?php else: ?>
            <li>
                <a href="admin_users.php" class="sidebar-link <?php echo $current_page == 'admin_users.php' ? 'active' : ''; ?>">
                    <i class="bi bi-people"></i> <span>Users & Lab Inventory</span>
                </a>
            </li>
            <li>
                <a href="venue_dashboard.php" class="sidebar-link <?php echo $current_page == 'venue_dashboard.php' ? 'active' : ''; ?>">
                    <i class="bi bi-building"></i> <span>Lab Venues & Bookings</span>
                </a>
            </li>
            <li>
                <a href="admin_borrowing.php" class="sidebar-link <?php echo $current_page == 'admin_borrowing.php' ? 'active' : ''; ?>">
                    <i class="bi bi-box-seam"></i> <span>Borrowing & Inspection</span>
                </a>
            </li>
            <li>
                <a href="equipment_manage.php" class="sidebar-link <?php echo $current_page == 'equipment_manage.php' ? 'active' : ''; ?>">
                    <i class="bi bi-tools"></i> <span>Equipment Management</span>
                </a>
            </li>
            <li>
                <a href="penalty_dashboard.php" class="sidebar-link <?php echo $current_page == 'penalty_dashboard.php' ? 'active' : ''; ?>">
                    <i class="bi bi-shield-exclamation"></i> <span>Penalty Enforcement</span>
                </a>
            </li>
        <?php endif; ?>
    </ul>

    <div class="pt-3 mt-3 border-top border-light border-opacity-25">
        <div class="small fw-semibold"><?php echo htmlspecialchars($_SESSION['full_name']); ?></div>
        <div class="small text-white-50 mb-2"><?php echo htmlspecialchars($_SESSION['user_ID']); ?> (<?php echo htmlspecialchars($role); ?>)</div>
        <a href="logout.php" class="btn btn-sm btn-outline-light w-100"><i class="bi bi-box-arrow-left me-1"></i> Logout</a>
    </div>
</aside>

<!-- RIGHT SECTION (TOP BAR + PAGE CONTENT) -->
<div id="main-wrapper">
    <header class="bg-white border-bottom px-3 py-2 d-flex align-items-center justify-content-between shadow-sm">
        <button class="btn btn-outline-secondary btn-sm d-flex align-items-center gap-2" onclick="toggleSidebar()">
            <i class="bi bi-list fs-5"></i> <span class="fw-semibold">Menu</span>
        </button>
        <span class="text-muted small">Faculty of Computing Lab Management System</span>
    </header>

<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('collapsed');
}
</script>
