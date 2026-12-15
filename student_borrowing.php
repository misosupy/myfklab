<?php
require_once 'session_check.php';
requireRole(['Student']);
require 'db_connect.php';

$uid     = $_SESSION['user_ID'];
$uid_esc = mysqli_real_escape_string($conn, $uid);
$msg     = "";
$err     = "";

// Check student demerit standing from v_user_enforcement
$enf       = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM v_user_enforcement WHERE user_ID = '$uid_esc'"));
$is_banned = ($enf && (int)$enf['total_points'] >= 20);

// INSERT: Submit New Borrow Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_borrow'])) {
    if ($is_banned) {
        $err = "Borrowing is suspended due to demerit points.";
    } else {
        $eq_id      = (int)$_POST['equipment_ID'];
        $exp_return = date('Y-m-d H:i:s', strtotime($_POST['expected_return']));
        $qr_code    = 'QR-BR-' . strtoupper(substr(uniqid(), -5));

        $stmt = mysqli_prepare($conn, "INSERT INTO borrowing_records (equipment_ID, borrower_user_ID, borrow_qr_code, expected_return, borrow_status) VALUES (?, ?, ?, ?, 'Requested')");
        mysqli_stmt_bind_param($stmt, "isss", $eq_id, $uid, $qr_code, $exp_return);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $msg = "Borrow request submitted! Pickup QR: $qr_code";
    }
}

// UPDATE: Edit Equipment & Expected Return (for 'Requested' records)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_borrow'])) {
    $borrow_id  = (int)$_POST['borrow_ID'];
    $eq_id      = (int)$_POST['equipment_ID'];
    $exp_return = date('Y-m-d H:i:s', strtotime($_POST['expected_return']));

    $stmt = mysqli_prepare($conn, "UPDATE borrowing_records SET equipment_ID = ?, expected_return = ? WHERE borrow_ID = ? AND borrower_user_ID = ? AND borrow_status = 'Requested'");
    mysqli_stmt_bind_param($stmt, "isis", $eq_id, $exp_return, $borrow_id, $uid);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    $msg = "Borrow request #$borrow_id updated.";
}

// DELETE: Cancel & Remove Pending Borrow Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_borrow'])) {
    $borrow_id = (int)$_POST['borrow_ID'];
    $stmt = mysqli_prepare($conn, "DELETE FROM borrowing_records WHERE borrow_ID = ? AND borrower_user_ID = ? AND borrow_status = 'Requested'");
    mysqli_stmt_bind_param($stmt, "is", $borrow_id, $uid);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    $msg = "Borrow request #$borrow_id deleted.";
}

// VIEW: Fetch Available Equipment into an Array (reused for Insert & Update dropdowns)
$avail_q    = mysqli_query($conn, "SELECT equipment_ID, equipment_name, location FROM lab_equipment WHERE availability = 'Available' ORDER BY equipment_name");
$avail_list = [];
while ($ae = mysqli_fetch_assoc($avail_q)) {
    $avail_list[] = $ae;
}

// VIEW: Student's Borrowing History & Inspection Logs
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
    <p class="text-muted small mb-4">Request laboratory hardware, edit or cancel pending requests, and view return inspection logs.</p>

    <?php if ($msg): ?><div class="alert alert-success py-2 small"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-danger py-2 small"><?php echo htmlspecialchars($err); ?></div><?php endif; ?>

    <?php if ($is_banned): ?>
        <div class="alert alert-danger border-0 shadow-sm">
            <strong>Borrowing Suspended:</strong> You currently have <?php echo (int)$enf['total_points']; ?> demerit points (<strong><?php echo htmlspecialchars($enf['enforcement_action']); ?></strong>). New equipment requests are blocked.
        </div>
    <?php else: ?>
        <div class="alert alert-info border-0 shadow-sm py-2 small">
            <strong>Current Demerit Standing:</strong> <?php echo $enf ? (int)$enf['total_points'] : 0; ?> pts — Equipment borrowing is <strong>Active</strong>.
        </div>
    <?php endif; ?>

    <!-- INSERT FORM -->
    <div class="card border-0 shadow-sm rounded-3 p-4 mb-4">
        <h6 class="fw-bold mb-3">Request Lab Equipment</h6>
        <form method="POST">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Available Equipment</label>
                    <select name="equipment_ID" class="form-select" <?php echo $is_banned ? 'disabled' : ''; ?> required>
                        <?php foreach ($avail_list as $ae): ?>
                            <option value="<?php echo (int)$ae['equipment_ID']; ?>">
                                <?php echo htmlspecialchars($ae['equipment_name'] . ' (' . $ae['location'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Expected Return Date & Time</label>
                    <input type="datetime-local" name="expected_return" class="form-control" value="<?php echo date('Y-m-d\T17:00', strtotime('+2 days')); ?>" <?php echo $is_banned ? 'disabled' : ''; ?> required>
                </div>
                <div class="col-12">
                    <button type="submit" name="request_borrow" class="btn btn-primary" <?php echo $is_banned ? 'disabled' : ''; ?>>Submit Borrow Request</button>
                </div>
            </div>
        </form>
    </div>

    <!-- VIEW, UPDATE & DELETE TABLE -->
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white fw-bold">My Borrowing History & Condition Logs</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Borrow QR</th>
                        <th>Equipment & Expected Return</th>
                        <th>Actual Return</th>
                        <th>Status</th>
                        <th>Return Condition / Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($mb = mysqli_fetch_assoc($my_borrows)): ?>
                    <tr>
                        <td><code><?php echo htmlspecialchars($mb['borrow_qr_code']); ?></code></td>
                        <td>
                            <?php if ($mb['borrow_status'] === 'Requested'): ?>
                                <form method="POST" class="d-flex flex-wrap gap-1 align-items-center">
                                    <input type="hidden" name="borrow_ID" value="<?php echo (int)$mb['borrow_ID']; ?>">
                                    <select name="equipment_ID" class="form-select form-select-sm" style="width: 210px;">
                                        <?php foreach ($avail_list as $ae): ?>
                                            <option value="<?php echo (int)$ae['equipment_ID']; ?>" <?php echo ((int)$ae['equipment_ID'] === (int)$mb['equipment_ID']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($ae['equipment_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <input type="datetime-local" name="expected_return" class="form-control form-control-sm" style="width: 190px;" value="<?php echo date('Y-m-d\TH:i', strtotime($mb['expected_return'])); ?>" required>
                                    <button type="submit" name="update_borrow" class="btn btn-sm btn-outline-primary">Update</button>
                                </form>
                            <?php else: ?>
                                <div class="fw-semibold"><?php echo htmlspecialchars($mb['equipment_name']); ?></div>
                                <div class="small text-muted">Due: <?php echo htmlspecialchars($mb['expected_return']); ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="small"><?php echo htmlspecialchars($mb['actual_return'] ?? '-'); ?></td>
                        <td><span class="badge <?php echo $mb['borrow_status'] == 'Returned' ? 'bg-success' : ($mb['borrow_status'] == 'CheckedOut' ? 'bg-warning text-dark' : 'bg-primary'); ?>"><?php echo htmlspecialchars($mb['borrow_status']); ?></span></td>
                        <td>
                            <?php if ($mb['borrow_status'] === 'Requested'): ?>
                                <form method="POST" onsubmit="return confirm('Delete this borrow request?');">
                                    <input type="hidden" name="borrow_ID" value="<?php echo (int)$mb['borrow_ID']; ?>">
                                    <button type="submit" name="cancel_borrow" class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            <?php elseif ($mb['condition_status']): ?>
                                <span class="badge <?php echo $mb['condition_status'] == 'Good' ? 'bg-success' : 'bg-warning text-dark'; ?>"><?php echo htmlspecialchars($mb['condition_status']); ?></span>
                                <div class="small text-muted"><?php echo htmlspecialchars($mb['inspection_notes']); ?></div>
                            <?php else: ?>
                                <span class="text-muted small">In Use</span>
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
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
