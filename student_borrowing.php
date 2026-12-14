<?php
require_once 'session_check.php';
requireRole(['Student']);
require 'db_connect.php';

$uid = mysqli_real_escape_string($conn, $_SESSION['user_ID']);
$enf = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM v_user_enforcement WHERE user_ID = '$uid'"));
$is_banned = ($enf && $enf['total_points'] >= 20);

$avail_eq   = mysqli_query($conn, "SELECT * FROM lab_equipment WHERE availability = 'Available'");
$my_borrows = mysqli_query($conn, "
    SELECT b.*, e.equipment_name, c.condition_status, c.inspection_notes
    FROM borrowing_records b
    JOIN lab_equipment e ON b.equipment_ID = e.equipment_ID
    LEFT JOIN equipment_condition_logs c ON b.borrow_ID = c.borrow_ID
    WHERE b.borrower_user_ID = '$uid'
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

    <?php if ($is_banned): ?>
        <div class="alert alert-danger border-0 shadow-sm">
            <strong>Borrowing Suspended:</strong> You currently have <?php echo (int)$enf['total_points']; ?> demerit points (<strong><?php echo htmlspecialchars($enf['enforcement_action']); ?></strong>). New equipment requests are blocked.
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm rounded-3 p-4 mb-4">
        <h6 class="fw-bold mb-3">Request Lab Equipment</h6>
        <form onsubmit="alert('UI Prototype Preview: Submits request to borrowing_records.'); return false;">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Available Equipment</label>
                    <select class="form-select" <?php echo $is_banned ? 'disabled' : ''; ?>>
                        <?php while($ae = mysqli_fetch_assoc($avail_eq)): ?>
                            <option><?php echo htmlspecialchars($ae['equipment_name'] . ' (' . $ae['location'] . ')'); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Expected Return Date & Time</label>
                    <input type="datetime-local" class="form-control" <?php echo $is_banned ? 'disabled' : ''; ?>>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary" <?php echo $is_banned ? 'disabled' : ''; ?>>Submit Borrow Request</button>
                </div>
            </div>
        </form>
    </div>

    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white fw-bold">My Borrowing History & Condition Logs</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Borrow QR</th><th>Equipment</th><th>Expected Return</th><th>Actual Return</th><th>Status</th><th>Return Condition</th></tr>
                </thead>
                <tbody>
                    <?php while($mb = mysqli_fetch_assoc($my_borrows)): ?>
                    <tr>
                        <td><code><?php echo htmlspecialchars($mb['borrow_qr_code']); ?></code></td>
                        <td class="fw-semibold"><?php echo htmlspecialchars($mb['equipment_name']); ?></td>
                        <td><?php echo htmlspecialchars($mb['expected_return']); ?></td>
                        <td><?php echo htmlspecialchars($mb['actual_return'] ?? '-'); ?></td>
                        <td><span class="badge bg-primary"><?php echo htmlspecialchars($mb['borrow_status']); ?></span></td>
                        <td>
                            <?php if ($mb['condition_status']): ?>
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