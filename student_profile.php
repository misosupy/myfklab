<?php
require_once 'session_check.php';
requireRole(['Student']);
require 'db_connect.php';

$message = "";
$error = "";
$uid = $_SESSION['user_ID'];

// UPDATE profile
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $prog    = trim($_POST['program_or_dept']);
    $contact = trim($_POST['emergency_contact']);

    $stmt = mysqli_prepare($conn, "UPDATE user_profiles SET program_or_dept = ?, emergency_contact = ? WHERE user_ID = ?");
    mysqli_stmt_bind_param($stmt, "sss", $prog, $contact, $uid);
    if (mysqli_stmt_execute($stmt)) {
        $message = "Profile updated successfully.";
    } else {
        $error = "Update failed: " . mysqli_error($conn);
    }
    mysqli_stmt_close($stmt);
}

$profile_q = mysqli_query($conn, "
    SELECT u.user_ID, u.username, u.full_name, u.role, u.account_status,
           p.program_or_dept, p.emergency_contact
    FROM users u
    LEFT JOIN user_profiles p ON u.user_ID = p.user_ID
    WHERE u.user_ID = '" . mysqli_real_escape_string($conn, $uid) . "'
    LIMIT 1
");
$profile = mysqli_fetch_assoc($profile_q);

$equipments = mysqli_query($conn, "
    SELECT e.*, u.full_name AS owner_name
    FROM lab_equipment e
    JOIN users u ON e.owner_user_ID = u.user_ID
    ORDER BY e.category, e.equipment_name
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyFKLab - Profile & Equipment Catalog</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include 'navbar.php'; ?>
<div class="container my-4">
    <h4 class="fw-bold mb-1">Profile & Equipment Catalog</h4>
    <p class="text-muted small mb-4">View your verified student account details and browse available laboratory equipment.</p>

    <?php if ($message): ?><div class="alert alert-success py-2 small"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger py-2 small"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center">
            <span>My Student Profile</span>
            <div>
                <span class="badge <?php echo $profile['account_status'] == 'Verified' ? 'bg-success' : 'bg-warning text-dark'; ?>">
                    <?php echo htmlspecialchars($profile['account_status']); ?>
                </span>
                <button class="btn btn-sm btn-outline-primary ms-2" data-bs-toggle="modal" data-bs-target="#editProfileModal">Edit Profile</button>
            </div>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4"><div class="small text-muted">Student ID</div><div class="fw-semibold"><?php echo htmlspecialchars($profile['user_ID']); ?></div></div>
                <div class="col-md-4"><div class="small text-muted">Full Name</div><div class="fw-semibold"><?php echo htmlspecialchars($profile['full_name']); ?></div></div>
                <div class="col-md-4"><div class="small text-muted">Username</div><div class="fw-semibold"><?php echo htmlspecialchars($profile['username']); ?></div></div>
                <div class="col-md-6"><div class="small text-muted">Program / Department</div><div class="fw-semibold"><?php echo htmlspecialchars($profile['program_or_dept'] ?? '-'); ?></div></div>
                <div class="col-md-6"><div class="small text-muted">Emergency Contact</div><div class="fw-semibold"><?php echo htmlspecialchars($profile['emergency_contact'] ?? '-'); ?></div></div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editProfileModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="action" value="update_profile">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Profile</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-2"><label class="form-label small">Program / Department</label><input type="text" name="program_or_dept" class="form-control" value="<?php echo htmlspecialchars($profile['program_or_dept'] ?? ''); ?>" required></div>
                        <div class="mb-2"><label class="form-label small">Emergency Contact</label><input type="text" name="emergency_contact" class="form-control" value="<?php echo htmlspecialchars($profile['emergency_contact'] ?? ''); ?>" required></div>
                    </div>
                    <div class="modal-footer"><button type="submit" class="btn btn-primary btn-sm">Save Changes</button></div>
                </form>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white fw-bold">Laboratory Equipment Catalog</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>QR Tag</th><th>Equipment Name</th><th>Category</th><th>Specifications</th><th>Location</th><th>Availability</th></tr>
                </thead>
                <tbody>
                    <?php while ($eq = mysqli_fetch_assoc($equipments)): ?>
                    <tr>
                        <td><code><?php echo htmlspecialchars($eq['equipment_qr_tag']); ?></code></td>
                        <td class="fw-semibold"><?php echo htmlspecialchars($eq['equipment_name']); ?></td>
                        <td><?php echo htmlspecialchars($eq['category']); ?></td>
                        <td class="small text-muted"><?php echo htmlspecialchars($eq['specifications']); ?></td>
                        <td><?php echo htmlspecialchars($eq['location']); ?></td>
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
