<?php
require_once 'session_check.php';
requireRole(['Student']);
require 'db_connect.php';

$uid = $_SESSION['user_ID'];
$uid_esc = mysqli_real_escape_string($conn, $uid);
$msg = "";

$enf = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM v_user_enforcement WHERE user_ID = '$uid_esc'"));
$is_banned = ($enf && $enf['total_points'] >= 20);

// INSERT: Submit Borrow Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_borrow']) && !$is_banned) {
    $eq_id      = (int)$_POST['equipment_ID'];
    $exp_return = str_replace('T', ' ', $_POST['expected_return']) . ':00';
    $qr_code    = 'QR-BR-' . strtoupper(substr(uniqid(), -5));

    $stmt = mysqli_prepare($conn, "INSERT INTO borrowing_records (equipment_ID, borrower_user_ID, borrow_qr_code, expected_return, borrow_status) VALUES (?, ?, ?, ?, 'Requested')");
    mysqli_stmt_bind_param($stmt, "isss", $eq_id, $uid, $qr_code, $exp_return);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    $msg = "Borrow request submitted! Pickup QR: $qr_code";
}

// UPDATE: Change Expected Return Date (Only while status = Requested)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_borrow'])) {
    $borrow_id  = (int)$_POST['borrow_ID'];
    $exp_return = str_replace('T', ' ', $_POST['expected_return']) . ':00';

    $stmt = mysqli_prepare($conn, "UPDATE borrowing_records SET expected_return = ? WHERE borrow_ID = ? AND borrower_user_ID = ? AND borrow_status = 'Requested'");
    mysqli_stmt_bind_param($stmt, "sis", $exp_return, $borrow_id, $uid);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    $msg = "Expected return updated for request #$borrow_id.";
}

// DELETE: Cancel Pending Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_borrow'])) {
    $borrow_id = (int)$_POST['borrow_ID'];
    $stmt = mysqli_prepare($conn, "DELETE FROM borrowing_records WHERE borrow_ID = ? AND borrower_user_ID = ? AND borrow_status = 'Requested'");
    mysqli_stmt_bind_param($stmt, "is", $borrow_id, $uid);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    $msg = "Borrow request #$borrow_id cancelled.";
}

// VIEW: Available Equipment & Student Borrow History
$avail_eq   = mysqli_query($conn, "SELECT * FROM lab_equipment WHERE availability = 'Available'");
$my_borrows = mysqli_query($conn, "
    SELECT b.*, e.equipment_name, c.condition_status, c.inspection_notes
    FROM borrowing_records b
    JOIN lab_equipment e ON b.equipment_ID = e.equipment_ID
    LEFT JOIN equipment_condition_logs c ON b.borrow_ID = c.borrow_ID
    WHERE b.borrower_user_ID = '$uid_esc'
    ORDER BY b.borrow_ID DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyFKLab - Equipment Borrowing</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include 'navbar.php'; ?>
<div class="container my-4">
    <h4 class="fw-bold mb-1">Equipment Borrowing & Return Tracking</h4>
    <p class="text-muted small mb-4">Request laboratory hardware, generate pickup QR codes, and view return inspection logs.</p>

    <?php if ($msg): ?><div class="alert alert-success py-2 small"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>

    <?php if ($is_banned): ?>
        <div class="alert alert-danger border-0 shadow-sm">
            <strong>Borrowing Suspended:</strong> You currently have <?php echo (int)$enf['total_points']; ?> demerit points (<strong><?php echo htmlspecialchars($enf['enforcement_action']); ?></strong>). New equipment requests are blocked.
        </div>
    <?php endif; ?>

    <!-- Request Form (INSERT) -->
    <div class="card border-0 shadow-sm rounded-3 p-4 mb-4">
        <h6 class="fw-bold mb-3">Request Lab Equipment</h6>
        <form method="POST">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Available Equipment</label>
                    <select name="equipment_ID" class="form-select" <?php echo $is_banned ? 'disabled' : ''; ?> required>
                        <?php while($ae = mysqli_fetch_assoc($avail_eq)): ?>
                            <option value="<?php echo (int)$ae['equipment_ID']; ?>"><?php echo htmlspecialchars($ae['equipment_name'] . ' (' . $ae['location'] . ')'); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Expected Return Date & Time</label>
                    <input type="datetime-local" name="expected_return" class="form-control" <?php echo $is_banned ? 'disabled' : ''; ?> required>
                </div>
                <div class="col-12">
                    <button type="submit" name="request_borrow" class="btn btn-primary" <?php echo $is_banned ? 'disabled' : ''; ?>>Submit Borrow Request</button>
                </div>
            </div>
        </form>
    </div>

    <!-- Borrowing History Table (VIEW, UPDATE, DELETE) -->
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white fw-bold">My Borrowing History & Condition Logs</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Borrow QR</th><th>Equipment</th><th>Expected Return</th><th>Actual Return</th><th>Status</th><th>Return Condition / Action</th></tr>
                </thead>
                <tbody>
                    <?php while($mb = mysqli_fetch_assoc($my_borrows)): ?>
                    <tr>
                        <td><code><?php echo htmlspecialchars($mb['borrow_qr_code']); ?></code></td>
                        <td class="fw-semibold"><?php echo htmlspecialchars($mb['equipment_name']); ?></td>
                        <td>
                            <?php if ($mb['borrow_status'] === 'Requested'): ?>
                                <form method="POST" class="d-flex gap-1">
                                    <input type="hidden" name="borrow_ID" value="<?php echo (int)$mb['borrow_ID']; ?>">
                                    <input type="datetime-local" name="expected_return" class="form-control form-control-sm" value="<?php echo date('Y-m-d\TH:i', strtotime($mb['expected_return'])); ?>">
                                    <button type="submit" name="update_borrow" class="btn btn-sm btn-outline-primary">Save</button>
                                </form>
                            <?php else: ?>
                                <?php echo htmlspecialchars($mb['expected_return']); ?>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($mb['actual_return'] ?? '-'); ?></td>
                        <td><span class="badge bg-primary"><?php echo htmlspecialchars($mb['borrow_status']); ?></span></td>
                        <td>
                            <?php if ($mb['borrow_status'] === 'Requested'): ?>
                                <form method="POST" onsubmit="return confirm('Cancel this borrow request?');">
                                    <input type="hidden" name="borrow_ID" value="<?php echo (int)$mb['borrow_ID']; ?>">
                                    <button type="submit" name="cancel_borrow" class="btn btn-sm btn-outline-danger">Cancel Request</button>
                                </form>
                            <?php elseif ($mb['condition_status']): ?>
                                <span class="badge <?php echo $mb['condition_status'] == 'Good' ? 'bg-success' : 'bg-warning text-dark'; ?>"><?php echo htmlspecialchars($mb['condition_status']); ?></span>
                                <div class="small text-muted"><?php echo htmlspecialchars($mb['inspection_notes']); ?></div>
                            <?php else: ?> - <?php endif; ?>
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
