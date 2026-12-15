<?php
require_once 'session_check.php';
requireRole(['Admin', 'Staff']);
require 'db_connect.php';

$staff_id = $_SESSION['user_ID'];
$msg = "";
$err = "";

// INSERT: Direct Staff Checkout
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['direct_checkout'])) {
    $eq_id      = (int)$_POST['equipment_ID'];
    $student_id = $_POST['borrower_user_ID'];
    $exp_return = str_replace('T', ' ', $_POST['expected_return']) . ':00';
    $qr_code    = 'QR-BR-' . strtoupper(substr(uniqid(), -5));

    $stmt = mysqli_prepare($conn, "INSERT INTO borrowing_records (equipment_ID, borrower_user_ID, staff_user_ID, borrow_qr_code, pickup_datetime, expected_return, borrow_status) VALUES (?, ?, ?, ?, NOW(), ?, 'CheckedOut')");
    mysqli_stmt_bind_param($stmt, "issss", $eq_id, $student_id, $staff_id, $qr_code, $exp_return);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    mysqli_query($conn, "UPDATE lab_equipment SET availability = 'Borrowed' WHERE equipment_ID = $eq_id");
    $msg = "Direct checkout recorded ($qr_code).";
}

// UPDATE: Approve Pickup Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve_pickup'])) {
    $borrow_id = (int)$_POST['borrow_ID'];
    $eq_id     = (int)$_POST['equipment_ID'];

    $stmt = mysqli_prepare($conn, "UPDATE borrowing_records SET borrow_status = 'CheckedOut', staff_user_ID = ?, pickup_datetime = NOW() WHERE borrow_ID = ?");
    mysqli_stmt_bind_param($stmt, "si", $staff_id, $borrow_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    mysqli_query($conn, "UPDATE lab_equipment SET availability = 'Borrowed' WHERE equipment_ID = $eq_id");
    $msg = "Borrow request #$borrow_id approved and checked out.";
}

// INSERT / UPDATE: Log Return & Condition Inspection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['log_return'])) {
    $borrow_id = (int)$_POST['borrow_ID'];
    $eq_id     = (int)$_POST['equipment_ID'];
    $cond      = $_POST['condition_status'];
    $notes     = trim($_POST['inspection_notes']);

    $stmt1 = mysqli_prepare($conn, "UPDATE borrowing_records SET borrow_status = 'Returned', actual_return = NOW(), staff_user_ID = ? WHERE borrow_ID = ?");
    mysqli_stmt_bind_param($stmt1, "si", $staff_id, $borrow_id);
    mysqli_stmt_execute($stmt1);
    mysqli_stmt_close($stmt1);

    $stmt2 = mysqli_prepare($conn, "INSERT INTO equipment_condition_logs (borrow_ID, condition_status, inspection_notes) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE condition_status = VALUES(condition_status), inspection_notes = VALUES(inspection_notes)");
    mysqli_stmt_bind_param($stmt2, "iss", $borrow_id, $cond, $notes);
    mysqli_stmt_execute($stmt2);
    mysqli_stmt_close($stmt2);

    $new_avail = ($cond === 'Good') ? 'Available' : 'Maintenance';
    mysqli_query($conn, "UPDATE lab_equipment SET availability = '$new_avail' WHERE equipment_ID = $eq_id");
    $msg = "Return inspection logged for #$borrow_id (Equipment set to $new_avail).";
}

// DELETE: Borrowing Record
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_borrow'])) {
    $borrow_id = (int)$_POST['borrow_ID'];
    $stmt = mysqli_prepare($conn, "DELETE FROM borrowing_records WHERE borrow_ID = ?");
    mysqli_stmt_bind_param($stmt, "i", $borrow_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    $msg = "Borrowing record #$borrow_id deleted.";
}

// VIEW: Records, Available Equipment, Students
$records = mysqli_query($conn, "
    SELECT b.*, e.equipment_name, u.full_name AS borrower_name, c.condition_status, c.inspection_notes
    FROM borrowing_records b
    JOIN lab_equipment e ON b.equipment_ID = e.equipment_ID
    JOIN users u ON b.borrower_user_ID = u.user_ID
    LEFT JOIN equipment_condition_logs c ON b.borrow_ID = c.borrow_ID
    ORDER BY b.borrow_ID DESC
");
$avail_eq = mysqli_query($conn, "SELECT equipment_ID, equipment_name FROM lab_equipment WHERE availability = 'Available'");
$students = mysqli_query($conn, "SELECT user_ID, full_name FROM users WHERE role = 'Student' AND account_status = 'Verified'");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyFKLab - Equipment Borrowing & Inspection</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include 'navbar.php'; ?>
<div class="container my-4">
    <h4 class="fw-bold mb-1">Equipment Checkout & Return Inspection</h4>
    <p class="text-muted small mb-4">Approve equipment pickup requests, issue direct checkouts, and log return condition inspections.</p>

    <?php if ($msg): ?><div class="alert alert-success py-2 small"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-danger py-2 small"><?php echo htmlspecialchars($err); ?></div><?php endif; ?>

    <!-- Direct Checkout Form (INSERT) -->
    <div class="card border-0 shadow-sm rounded-3 p-4 mb-4">
        <h6 class="fw-bold mb-3">Walk-In Equipment Checkout</h6>
        <form method="POST">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Verified Student</label>
                    <select name="borrower_user_ID" class="form-select" required>
                        <?php while($s = mysqli_fetch_assoc($students)): ?>
                            <option value="<?php echo htmlspecialchars($s['user_ID']); ?>"><?php echo htmlspecialchars($s['user_ID'].' - '.$s['full_name']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Available Equipment</label>
                    <select name="equipment_ID" class="form-select" required>
                        <?php while($ae = mysqli_fetch_assoc($avail_eq)): ?>
                            <option value="<?php echo (int)$ae['equipment_ID']; ?>"><?php echo htmlspecialchars($ae['equipment_name']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Expected Return</label>
                    <input type="datetime-local" name="expected_return" class="form-control" required>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" name="direct_checkout" class="btn btn-primary w-100">Checkout</button>
                </div>
            </div>
        </form>
    </div>

    <!-- Borrowing Records & Inspection Table (VIEW, UPDATE, DELETE) -->
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white fw-bold">All Borrowing Records & Inspection Logs</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>QR Ref</th><th>Borrower</th><th>Equipment</th><th>Return Window</th><th>Status</th><th>Process / Condition Inspection</th><th>Delete</th></tr>
                </thead>
                <tbody>
                    <?php while($r = mysqli_fetch_assoc($records)): ?>
                    <tr>
                        <td><code><?php echo htmlspecialchars($r['borrow_qr_code']); ?></code></td>
                        <td><strong><?php echo htmlspecialchars($r['borrower_user_ID']); ?></strong> - <?php echo htmlspecialchars($r['borrower_name']); ?></td>
                        <td><?php echo htmlspecialchars($r['equipment_name']); ?></td>
                        <td class="small">
                            Exp: <?php echo htmlspecialchars($r['expected_return']); ?><br>
                            Act: <?php echo htmlspecialchars($r['actual_return'] ?? 'Pending'); ?>
                        </td>
                        <td><span class="badge bg-info text-dark"><?php echo htmlspecialchars($r['borrow_status']); ?></span></td>
                        <td>
                            <?php if ($r['borrow_status'] === 'Requested'): ?>
                                <form method="POST">
                                    <input type="hidden" name="borrow_ID" value="<?php echo (int)$r['borrow_ID']; ?>">
                                    <input type="hidden" name="equipment_ID" value="<?php echo (int)$r['equipment_ID']; ?>">
                                    <button type="submit" name="approve_pickup" class="btn btn-sm btn-success">Approve Pickup</button>
                                </form>
                            <?php elseif ($r['borrow_status'] === 'CheckedOut'): ?>
                                <form method="POST" class="d-flex flex-wrap gap-1">
                                    <input type="hidden" name="borrow_ID" value="<?php echo (int)$r['borrow_ID']; ?>">
                                    <input type="hidden" name="equipment_ID" value="<?php echo (int)$r['equipment_ID']; ?>">
                                    <select name="condition_status" class="form-select form-select-sm" style="width: 130px;">
                                        <option value="Good">Good</option>
                                        <option value="Minor Damage">Minor Damage</option>
                                        <option value="Severe Damage">Severe Damage</option>
                                        <option value="Missing">Missing</option>
                                    </select>
                                    <input type="text" name="inspection_notes" class="form-control form-control-sm" style="width: 150px;" placeholder="Notes..." required>
                                    <button type="submit" name="log_return" class="btn btn-sm btn-primary">Confirm Return</button>
                                </form>
                            <?php else: ?>
                                <span class="badge <?php echo $r['condition_status'] == 'Good' ? 'bg-success' : 'bg-danger'; ?>"><?php echo htmlspecialchars($r['condition_status'] ?? 'Returned'); ?></span>
                                <div class="small text-muted"><?php echo htmlspecialchars($r['inspection_notes'] ?? ''); ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="POST" onsubmit="return confirm('Delete this borrowing record?');">
                                <input type="hidden" name="borrow_ID" value="<?php echo (int)$r['borrow_ID']; ?>">
                                <button type="submit" name="delete_borrow" class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        </td>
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
