<?php
require_once 'session_check.php';
requireRole(['Student']);
require 'db_connect.php';

$uid = mysqli_real_escape_string($conn, $_SESSION['user_ID']);

$enf_q        = mysqli_query($conn, "SELECT * FROM v_user_enforcement WHERE user_ID = '$uid'");
$enf          = mysqli_fetch_assoc($enf_q);
$total_points = $enf ? (int)$enf['total_points'] : 0;
$action       = ($enf && $enf['enforcement_action']) ? $enf['enforcement_action'] : 'Good Standing (No Active Sanctions)';

$unpaid_q = mysqli_query($conn, "SELECT COALESCE(SUM(fine_amount), 0) AS total FROM penalty_notices WHERE offender_user_ID = '$uid' AND payment_status = 'Unpaid'");
$unpaid   = mysqli_fetch_assoc($unpaid_q)['total'];

$penalties = mysqli_query($conn, "
    SELECT p.*, v.violation_label, v.demerit_points
    FROM penalty_notices p
    JOIN violation_types v ON p.violation_type_ID = v.violation_type_ID
    WHERE p.offender_user_ID = '$uid'
    ORDER BY p.issued_datetime DESC
");

$rules = mysqli_query($conn, "SELECT * FROM enforcement_rules ORDER BY min_points ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyFKLab - My Penalties & Demerits</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include 'navbar.php'; ?>
<div class="container my-4">
    <h4 class="fw-bold mb-1">My Penalties & Demerits</h4>
    <p class="text-muted small mb-4">Track your violation notices, unpaid fines, cumulative demerit points, and active lab sanctions.</p>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3"><div class="card-body">
                <span class="text-muted small">Cumulative Demerit Points</span>
                <h3 class="fw-bold <?php echo $total_points >= 20 ? 'text-danger' : 'text-dark'; ?> mt-1"><?php echo $total_points; ?> pts</h3>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3"><div class="card-body">
                <span class="text-muted small">Unpaid Fines</span>
                <h3 class="fw-bold text-danger mt-1">RM <?php echo number_format($unpaid, 2); ?></h3>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3"><div class="card-body">
                <span class="text-muted small">Current Standing</span>
                <div class="fw-bold mt-2 <?php echo $total_points > 0 ? 'text-warning' : 'text-success'; ?>"><?php echo htmlspecialchars($action); ?></div>
            </div></div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-white fw-bold">My Penalty Notices</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Penalty QR</th><th>Violation</th><th>Demerit</th><th>Fine (RM)</th><th>Due Date</th><th>Status</th><th>Remarks</th></tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($penalties) > 0): ?>
                        <?php while ($p = mysqli_fetch_assoc($penalties)): ?>
                        <tr>
                            <td><code><?php echo htmlspecialchars($p['penalty_qr_code']); ?></code></td>
                            <td class="fw-semibold"><?php echo htmlspecialchars($p['violation_label']); ?></td>
                            <td><span class="badge bg-dark">+<?php echo (int)$p['demerit_points']; ?> pts</span></td>
                            <td><?php echo number_format($p['fine_amount'], 2); ?></td>
                            <td><?php echo htmlspecialchars($p['due_date']); ?></td>
                            <td><span class="badge <?php echo $p['payment_status'] == 'Unpaid' ? 'bg-danger' : 'bg-success'; ?>"><?php echo htmlspecialchars($p['payment_status']); ?></span></td>
                            <td class="small text-muted"><?php echo htmlspecialchars($p['remarks'] ?? '-'); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="7" class="text-center text-muted py-3">No penalty notices recorded.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white fw-bold">Demerit Sanction Thresholds</div>
        <div class="table-responsive">
            <table class="table table-bordered mb-0">
                <thead class="table-light">
                    <tr><th>Tier</th><th>Min Points</th><th>Max Points</th><th>Enforcement Action</th></tr>
                </thead>
                <tbody>
                    <?php while ($r = mysqli_fetch_assoc($rules)): ?>
                    <tr>
                        <td>#<?php echo (int)$r['rule_ID']; ?></td>
                        <td><?php echo (int)$r['min_points']; ?> pts</td>
                        <td><?php echo $r['max_points'] ? (int)$r['max_points'] . ' pts' : '80+ pts'; ?></td>
                        <td class="fw-semibold text-danger"><?php echo htmlspecialchars($r['enforcement_action']); ?></td>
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