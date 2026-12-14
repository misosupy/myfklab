<?php
require_once 'session_check.php';
requireRole(['Student']);
require 'db_connect.php';

$uid = mysqli_real_escape_string($conn, $_SESSION['user_ID']);

$profile_q = mysqli_query($conn, "
    SELECT u.user_ID, u.username, u.full_name, u.role, u.account_status,
           p.program_or_dept, p.emergency_contact
    FROM users u
    LEFT JOIN user_profiles p ON u.user_ID = p.user_ID
    WHERE u.user_ID = '$uid'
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

    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center">
            <span>My Student Profile</span>
            <span class="badge <?php echo $profile['account_status'] == 'Verified' ? 'bg-success' : 'bg-warning text-dark'; ?>">
                <?php echo htmlspecialchars($profile['account_status']); ?>
            </span>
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
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>