<?php
require_once 'session_check.php';
requireRole(['Admin', 'Staff']);
require 'db_connect.php';

$message = "";
$error = "";

// INSERT user + profile
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['action']) && $_POST['action'] === 'insert_user') {
    $uid    = trim($_POST['user_ID']);
    $uname  = trim($_POST['username']);
    $pass   = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $fname  = trim($_POST['full_name']);
    $role   = $_POST['role'];
    $status = $_POST['account_status'];
    $prog   = trim($_POST['program_or_dept']);
    $contact= trim($_POST['emergency_contact']);

    if ($uid === '' || $uname === '' || $fname === '') {
        $error = "User ID, username and full name are required.";
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO users (user_ID, username, password_hash, full_name, role, account_status) VALUES (?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssssss", $uid, $uname, $pass, $fname, $role, $status);
        if (mysqli_stmt_execute($stmt)) {
            $stmt2 = mysqli_prepare($conn, "INSERT INTO user_profiles (user_ID, program_or_dept, emergency_contact) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($stmt2, "sss", $uid, $prog, $contact);
            mysqli_stmt_execute($stmt2);
            mysqli_stmt_close($stmt2);
            $message = "User added successfully.";
        } else {
            $error = "Insert failed: " . mysqli_error($conn);
        }
        mysqli_stmt_close($stmt);
    }
}

// UPDATE user
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['action']) && $_POST['action'] === 'update_user') {
    $uid    = trim($_POST['user_ID']);
    $fname  = trim($_POST['full_name']);
    $role   = $_POST['role'];
    $status = $_POST['account_status'];
    $prog   = trim($_POST['program_or_dept']);
    $contact= trim($_POST['emergency_contact']);

    $stmt = mysqli_prepare($conn, "UPDATE users SET full_name = ?, role = ?, account_status = ? WHERE user_ID = ?");
    mysqli_stmt_bind_param($stmt, "ssss", $fname, $role, $status, $uid);
    if (mysqli_stmt_execute($stmt)) {
        $stmt2 = mysqli_prepare($conn, "UPDATE user_profiles SET program_or_dept = ?, emergency_contact = ? WHERE user_ID = ?");
        mysqli_stmt_bind_param($stmt2, "sss", $prog, $contact, $uid);
        mysqli_stmt_execute($stmt2);
        mysqli_stmt_close($stmt2);
        $message = "User updated successfully.";
    } else {
        $error = "Update failed: " . mysqli_error($conn);
    }
    mysqli_stmt_close($stmt);
}

// DELETE user
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['action']) && $_POST['action'] === 'delete_user') {
    $uid = trim($_POST['user_ID']);
    if ($uid === $_SESSION['user_ID']) {
        $error = "You cannot delete your own account.";
    } else {
        $stmt = mysqli_prepare($conn, "DELETE FROM users WHERE user_ID = ?");
        mysqli_stmt_bind_param($stmt, "s", $uid);
        if (mysqli_stmt_execute($stmt)) {
            $message = "User deleted successfully.";
        } else {
            $error = "Delete failed: " . mysqli_error($conn);
        }
        mysqli_stmt_close($stmt);
    }
}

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

    <?php if ($message): ?><div class="alert alert-success py-2 small"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger py-2 small"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-white fw-bold">Registered Users & Account Verification</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>User ID</th><th>Full Name</th><th>Role</th><th>Program / Dept</th><th>Emergency Contact</th><th>Status</th><th>Actions</th></tr>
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
                        <td>
                            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editUser<?php echo htmlspecialchars($u['user_ID']); ?>">Edit</button>
                            <form method="POST" class="d-inline" onsubmit="return confirm('Delete this user?');">
                                <input type="hidden" name="action" value="delete_user">
                                <input type="hidden" name="user_ID" value="<?php echo htmlspecialchars($u['user_ID']); ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        </td>
                    </tr>

                    <div class="modal fade" id="editUser<?php echo htmlspecialchars($u['user_ID']); ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form method="POST">
                                    <input type="hidden" name="action" value="update_user">
                                    <input type="hidden" name="user_ID" value="<?php echo htmlspecialchars($u['user_ID']); ?>">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Edit User <?php echo htmlspecialchars($u['user_ID']); ?></h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="mb-2"><label class="form-label small">Full Name</label><input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($u['full_name']); ?>" required></div>
                                        <div class="mb-2"><label class="form-label small">Role</label>
                                            <select name="role" class="form-select">
                                                <option value="Student" <?php echo $u['role'] == 'Student' ? 'selected' : ''; ?>>Student</option>
                                                <option value="Staff" <?php echo $u['role'] == 'Staff' ? 'selected' : ''; ?>>Staff</option>
                                                <option value="Admin" <?php echo $u['role'] == 'Admin' ? 'selected' : ''; ?>>Admin</option>
                                            </select>
                                        </div>
                                        <div class="mb-2"><label class="form-label small">Account Status</label>
                                            <select name="account_status" class="form-select">
                                                <option value="Pending" <?php echo $u['account_status'] == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                                <option value="Verified" <?php echo $u['account_status'] == 'Verified' ? 'selected' : ''; ?>>Verified</option>
                                            </select>
                                        </div>
                                        <div class="mb-2"><label class="form-label small">Program / Dept</label><input type="text" name="program_or_dept" class="form-control" value="<?php echo htmlspecialchars($u['program_or_dept'] ?? ''); ?>"></div>
                                        <div class="mb-2"><label class="form-label small">Emergency Contact</label><input type="text" name="emergency_contact" class="form-control" value="<?php echo htmlspecialchars($u['emergency_contact'] ?? ''); ?>"></div>
                                    </div>
                                    <div class="modal-footer"><button type="submit" class="btn btn-primary btn-sm">Save Changes</button></div>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-white fw-bold">Add New User</div>
        <div class="card-body">
            <form method="POST" class="row g-3">
                <input type="hidden" name="action" value="insert_user">
                <div class="col-md-3"><label class="form-label small fw-semibold">User ID</label><input type="text" name="user_ID" class="form-control" placeholder="CB25001 / ST10002" required></div>
                <div class="col-md-3"><label class="form-label small fw-semibold">Username</label><input type="text" name="username" class="form-control" required></div>
                <div class="col-md-3"><label class="form-label small fw-semibold">Password</label><input type="password" name="password" class="form-control" required></div>
                <div class="col-md-3"><label class="form-label small fw-semibold">Full Name</label><input type="text" name="full_name" class="form-control" required></div>
                <div class="col-md-3"><label class="form-label small fw-semibold">Role</label>
                    <select name="role" class="form-select">
                        <option value="Student">Student</option>
                        <option value="Staff">Staff</option>
                        <option value="Admin">Admin</option>
                    </select>
                </div>
                <div class="col-md-3"><label class="form-label small fw-semibold">Status</label>
                    <select name="account_status" class="form-select">
                        <option value="Pending">Pending</option>
                        <option value="Verified">Verified</option>
                    </select>
                </div>
                <div class="col-md-3"><label class="form-label small fw-semibold">Program / Dept</label><input type="text" name="program_or_dept" class="form-control"></div>
                <div class="col-md-3"><label class="form-label small fw-semibold">Emergency Contact</label><input type="text" name="emergency_contact" class="form-control"></div>
                <div class="col-12"><button type="submit" class="btn btn-primary btn-sm fw-semibold">Add User</button></div>
            </form>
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
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
