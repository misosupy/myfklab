<?php
require_once 'session_check.php';
requireRole(['Admin', 'Staff']);
require 'db_connect.php';

$records = mysqli_query($conn, "
    SELECT b.*, e.equipment_name, u.full_name AS borrower_name, c.condition_status, c.inspection_notes
    FROM borrowing_records b
    JOIN lab_equipment e ON b.equipment_ID = e.equipment_ID
    JOIN users u ON b.borrower_user_ID = u.user_ID
    LEFT JOIN equipment_condition_logs c ON b.borrow_ID = c.borrow_ID
    ORDER BY b.borrow_ID DESC
");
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
    <p class="text-muted small mb-4">Approve equipment pickup requests, track due dates, and log return condition inspections.</p>

    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white fw-bold">All Borrowing Records & Inspection Logs</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>QR Ref</th><th>Borrower</th><th>Equipment</th><th>Expected Return</th><th>Actual Return</th><th>Status</th><th>Condition Inspection</th></tr>
                </thead>
                <tbody>
                    <?php while($r = mysqli_fetch_assoc($records)): ?>
                    <tr>
                        <td><code><?php echo htmlspecialchars($r['borrow_qr_code']); ?></code></td>
                        <td><strong><?php echo htmlspecialchars($r['borrower_user_ID']); ?></strong> - <?php echo htmlspecialchars($r['borrower_name']); ?></td>
                        <td><?php echo htmlspecialchars($r['equipment_name']); ?></td>
                        <td><?php echo htmlspecialchars($r['expected_return']); ?></td>
                        <td><?php echo htmlspecialchars($r['actual_return'] ?? 'Not Returned'); ?></td>
                        <td><span class="badge bg-info text-dark"><?php echo htmlspecialchars($r['borrow_status']); ?></span></td>
                        <td>
                            <?php if ($r['condition_status']): ?>
                                <span class="badge <?php echo $r['condition_status'] == 'Good' ? 'bg-success' : 'bg-danger'; ?>"><?php echo htmlspecialchars($r['condition_status']); ?></span>
                                <div class="small text-muted"><?php echo htmlspecialchars($r['inspection_notes']); ?></div>
                            <?php else: ?>
                                <span class="text-muted small">Pending Return</span>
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