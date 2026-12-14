<?php
require_once 'session_check.php';
requireRole(['Admin', 'Staff']);
require 'db_connect.php';

$users = mysqli_query($conn, "SELECT u.*, p.program_or_dept, p.emergency_contact FROM users u LEFT JOIN user_profiles p ON u.user_ID = p.user_ID ORDER BY u.role, u.user_ID");
$equipments = mysqli_query($conn, "SELECT e.*, u.full_name AS owner_name FROM lab_equipment e JOIN users u ON e.owner_user_ID = u.user_ID");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyFKLab - User Verification & Lab Inventory</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include 'navbar.php'; ?>
<div class="container my-4">
    <h4 class="fw-bold mb-1">User Verification & Lab Inventory Management</h4>
    <p class="text-muted small mb-4">Manage registered student/staff accounts and laboratory equipment assets.</p>

    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-white fw-bold">Registered Users & Account Verification</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>User ID</th><th>Full Name</th><th>Role</th><th>Program / Dept</th><th>Emergency Contact</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php while($u = mysqli_fetch_assoc($users)): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($u['user_ID']); ?></strong></td>
                        <td><?php echo htmlspecialchars($u['full_name']); ?></td>
                        <td><span class="badge bg-secondary"><?php echo htmlspecialchars($u['role']); ?></span></td>
                        <td><?php echo htmlspecialchars($u['program_or_dept'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($u['emergency_contact'] ?? '-'); ?></td>
                        <td><span class="badge <?php echo $u['account_status'] == 'Verified' ? 'bg-success' : 'bg-warning text-dark'; ?>"><?php echo htmlspecialchars($u['account_status']); ?></span></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white fw-bold">Lab Equipment Inventory & QR Tags</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>QR Tag</th><th>Equipment Name</th><th>Category</th><th>Location</th><th>Custodian</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php while($eq = mysqli_fetch_assoc($equipments)): ?>
                    <tr>
                        <td><code><?php echo htmlspecialchars($eq['equipment_qr_tag']); ?></code></td>
                        <td class="fw-semibold"><?php echo htmlspecialchars($eq['equipment_name']); ?></td>
                        <td><?php echo htmlspecialchars($eq['category']); ?></td>
                        <td><?php echo htmlspecialchars($eq['location']); ?></td>
                        <td><?php echo htmlspecialchars($eq['owner_name']); ?></td>
                        <td><span class="badge <?php echo $eq['availability'] == 'Available' ? 'bg-success' : ($eq['availability'] == 'Borrowed' ? 'bg-warning text-dark' : 'bg-danger'); ?>"><?php echo htmlspecialchars($eq['availability']); ?></span></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>