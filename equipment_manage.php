<?php
require_once 'session_check.php';
requireRole(['Admin', 'Staff']);
require 'db_connect.php';

$message = "";
$error = "";

// INSERT
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['action']) && $_POST['action'] === 'insert') {
    $owner   = trim($_POST['owner_user_ID']);
    $name    = trim($_POST['equipment_name']);
    $cat     = trim($_POST['category']);
    $specs   = trim($_POST['specifications']);
    $loc     = trim($_POST['location']);
    $qr      = trim($_POST['equipment_qr_tag']);
    $avail   = $_POST['availability'];

    if ($owner === '' || $name === '' || $cat === '' || $specs === '' || $loc === '' || $qr === '') {
        $error = "All fields are required.";
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO lab_equipment (owner_user_ID, equipment_name, category, specifications, location, equipment_qr_tag, availability) VALUES (?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sssssss", $owner, $name, $cat, $specs, $loc, $qr, $avail);
        if (mysqli_stmt_execute($stmt)) {
            $message = "Equipment added successfully (ID: " . mysqli_insert_id($conn) . ").";
        } else {
            $error = "Insert failed: " . mysqli_error($conn);
        }
        mysqli_stmt_close($stmt);
    }
}

// UPDATE
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['action']) && $_POST['action'] === 'update') {
    $id     = (int)$_POST['equipment_ID'];
    $name   = trim($_POST['equipment_name']);
    $cat    = trim($_POST['category']);
    $specs  = trim($_POST['specifications']);
    $loc    = trim($_POST['location']);
    $avail  = $_POST['availability'];

    $stmt = mysqli_prepare($conn, "UPDATE lab_equipment SET equipment_name = ?, category = ?, specifications = ?, location = ?, availability = ? WHERE equipment_ID = ?");
    mysqli_stmt_bind_param($stmt, "sssssi", $name, $cat, $specs, $loc, $avail, $id);
    if (mysqli_stmt_execute($stmt)) {
        $message = "Equipment updated successfully.";
    } else {
        $error = "Update failed: " . mysqli_error($conn);
    }
    mysqli_stmt_close($stmt);
}

// DELETE
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = (int)$_POST['equipment_ID'];
    $stmt = mysqli_prepare($conn, "DELETE FROM lab_equipment WHERE equipment_ID = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    if (mysqli_stmt_execute($stmt)) {
        $message = "Equipment deleted successfully.";
    } else {
        $error = "Delete failed: " . mysqli_error($conn);
    }
    mysqli_stmt_close($stmt);
}

// VIEW
$equipments = mysqli_query($conn, "SELECT e.*, u.full_name AS owner_name FROM lab_equipment e JOIN users u ON e.owner_user_ID = u.user_ID ORDER BY e.equipment_ID DESC");
$staff_users = mysqli_query($conn, "SELECT user_ID, full_name FROM users WHERE role IN ('Staff','Admin') ORDER BY full_name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyFKLab - Equipment Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include 'navbar.php'; ?>
<div class="container my-4">
    <h4 class="fw-bold mb-1">Lab Equipment Management</h4>
    <p class="text-muted small mb-4">Create, update, delete, and view laboratory equipment assets.</p>

    <?php if ($message): ?><div class="alert alert-success py-2 small"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger py-2 small"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-white fw-bold">Add New Equipment</div>
        <div class="card-body">
            <form method="POST" class="row g-3">
                <input type="hidden" name="action" value="insert">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Custodian (Staff/Admin)</label>
                    <select name="owner_user_ID" class="form-select" required>
                        <?php while ($s = mysqli_fetch_assoc($staff_users)): ?>
                            <option value="<?php echo htmlspecialchars($s['user_ID']); ?>"><?php echo htmlspecialchars($s['full_name']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Equipment Name</label>
                    <input type="text" name="equipment_name" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Category</label>
                    <input type="text" name="category" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Specifications</label>
                    <textarea name="specifications" class="form-control" rows="2" required></textarea>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Location</label>
                    <input type="text" name="location" class="form-control" value="FK Technical Unit" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">QR Tag</label>
                    <input type="text" name="equipment_qr_tag" class="form-control" placeholder="QR-EQ-005" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Availability</label>
                    <select name="availability" class="form-select" required>
                        <option value="Available">Available</option>
                        <option value="Borrowed">Borrowed</option>
                        <option value="Maintenance">Maintenance</option>
                    </select>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary btn-sm fw-semibold">Add Equipment</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white fw-bold">Lab Equipment Inventory</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>ID</th><th>QR Tag</th><th>Name</th><th>Category</th><th>Location</th><th>Custodian</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php while ($eq = mysqli_fetch_assoc($equipments)): ?>
                    <tr>
                        <td><?php echo (int)$eq['equipment_ID']; ?></td>
                        <td><code><?php echo htmlspecialchars($eq['equipment_qr_tag']); ?></code></td>
                        <td class="fw-semibold"><?php echo htmlspecialchars($eq['equipment_name']); ?></td>
                        <td><?php echo htmlspecialchars($eq['category']); ?></td>
                        <td><?php echo htmlspecialchars($eq['location']); ?></td>
                        <td><?php echo htmlspecialchars($eq['owner_name']); ?></td>
                        <td><span class="badge <?php echo $eq['availability'] == 'Available' ? 'bg-success' : ($eq['availability'] == 'Borrowed' ? 'bg-warning text-dark' : 'bg-danger'); ?>"><?php echo htmlspecialchars($eq['availability']); ?></span></td>
                        <td>
                            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editModal<?php echo (int)$eq['equipment_ID']; ?>">Edit</button>
                            <form method="POST" class="d-inline" onsubmit="return confirm('Delete this equipment?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="equipment_ID" value="<?php echo (int)$eq['equipment_ID']; ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        </td>
                    </tr>

                    <div class="modal fade" id="editModal<?php echo (int)$eq['equipment_ID']; ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form method="POST">
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="equipment_ID" value="<?php echo (int)$eq['equipment_ID']; ?>">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Edit Equipment #<?php echo (int)$eq['equipment_ID']; ?></h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="mb-2">
                                            <label class="form-label small">Name</label>
                                            <input type="text" name="equipment_name" class="form-control" value="<?php echo htmlspecialchars($eq['equipment_name']); ?>" required>
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small">Category</label>
                                            <input type="text" name="category" class="form-control" value="<?php echo htmlspecialchars($eq['category']); ?>" required>
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small">Specifications</label>
                                            <textarea name="specifications" class="form-control" rows="2" required><?php echo htmlspecialchars($eq['specifications']); ?></textarea>
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small">Location</label>
                                            <input type="text" name="location" class="form-control" value="<?php echo htmlspecialchars($eq['location']); ?>" required>
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small">Availability</label>
                                            <select name="availability" class="form-select" required>
                                                <option value="Available" <?php echo $eq['availability'] == 'Available' ? 'selected' : ''; ?>>Available</option>
                                                <option value="Borrowed" <?php echo $eq['availability'] == 'Borrowed' ? 'selected' : ''; ?>>Borrowed</option>
                                                <option value="Maintenance" <?php echo $eq['availability'] == 'Maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="submit" class="btn btn-primary btn-sm">Save Changes</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>