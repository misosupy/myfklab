<?php
require_once 'session_check.php';
requireRole(['Admin', 'Staff']);
require 'db_connect.php';

$collected = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(fine_amount),0) AS total FROM penalty_notices WHERE payment_status IN ('Paid','Cleared')"))['total'];
$unpaid    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(fine_amount),0) AS total FROM penalty_notices WHERE payment_status = 'Unpaid'"))['total'];

$chart_q = mysqli_query($conn, "
    SELECT v.violation_label, COUNT(p.penalty_ID) AS total_cases
    FROM violation_types v
    LEFT JOIN penalty_notices p ON v.violation_type_ID = p.violation_type_ID
    GROUP BY v.violation_type_ID, v.violation_label
");
$chart_labels = [];
$chart_data   = [];
while ($c = mysqli_fetch_assoc($chart_q)) {
    $chart_labels[] = $c['violation_label'];
    $chart_data[]   = (int)$c['total_cases'];
}

$penalties = mysqli_query($conn, "
    SELECT p.*, u.full_name, v.violation_label, v.demerit_points
    FROM penalty_notices p
    JOIN users u ON p.offender_user_ID = u.user_ID
    JOIN violation_types v ON p.violation_type_ID = v.violation_type_ID
    ORDER BY p.issued_datetime DESC
");

$enforcements = mysqli_query($conn, "SELECT * FROM v_user_enforcement WHERE total_points > 0 ORDER BY total_points DESC");
$violations   = mysqli_query($conn, "SELECT * FROM violation_types");
$rules        = mysqli_query($conn, "SELECT * FROM enforcement_rules ORDER BY min_points ASC");
$students     = mysqli_query($conn, "SELECT user_ID, full_name FROM users WHERE role = 'Student'");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyFKLab - Penalty & Demerit Enforcement</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-light">
<?php include 'navbar.php'; ?>
<div class="container my-4">
    <h4 class="fw-bold mb-1">Penalty & Demerit Enforcement</h4>
    <p class="text-muted small mb-4">Real-time violation analytics, automated sanction tracking, QR verification, and rule configuration.</p>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3"><div class="card-body">
                <span class="text-muted small">Total Fines Collected</span>
                <h3 class="fw-bold text-success mt-1">RM <?php echo number_format($collected, 2); ?></h3>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3"><div class="card-body">
                <span class="text-muted small">Unpaid Fines Pending</span>
                <h3 class="fw-bold text-danger mt-1">RM <?php echo number_format($unpaid, 2); ?></h3>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3"><div class="card-body">
                <span class="text-muted small">Students With Active Demerits</span>
                <h3 class="fw-bold text-warning mt-1"><?php echo mysqli_num_rows($enforcements); ?></h3>
            </div></div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-5">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white fw-bold">Violations by Category (Analytics)</div>
                <div class="card-body d-flex align-items-center justify-content-center">
                    <canvas id="violationChart" style="max-height: 220px;"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-7">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center">
                    <span>Student Demerit & Sanction Standing</span>
                    <span class="badge bg-info text-dark">Source: v_user_enforcement</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Student ID</th><th>Full Name</th><th>Total Points</th><th>Active Enforcement Action</th></tr>
                        </thead>
                        <tbody>
                            <?php while($e = mysqli_fetch_assoc($enforcements)): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($e['user_ID']); ?></strong></td>
                                <td><?php echo htmlspecialchars($e['full_name']); ?></td>
                                <td><span class="badge bg-dark"><?php echo (int)$e['total_points']; ?> pts</span></td>
                                <td><span class="badge bg-warning text-dark"><?php echo htmlspecialchars($e['enforcement_action']); ?></span></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <ul class="nav nav-tabs mb-3" id="penaltyTabs" role="tablist">
        <li class="nav-item"><button class="nav-link active fw-semibold" data-bs-toggle="tab" data-bs-target="#tab-registry" type="button">1. Penalty Registry & QR Status</button></li>
        <li class="nav-item"><button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tab-issue" type="button">2. Issue Penalty Notice Form</button></li>
        <li class="nav-item"><button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tab-rules" type="button">3. Enforcement Rules Config</button></li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="tab-registry">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Penalty QR</th><th>Offender</th><th>Violation</th><th>Demerit</th><th>Fine (RM)</th><th>Payment Status</th><th>Remarks</th></tr>
                        </thead>
                        <tbody>
                            <?php while($row = mysqli_fetch_assoc($penalties)): ?>
                            <tr>
                                <td><span class="badge bg-secondary"><?php echo htmlspecialchars($row['penalty_qr_code']); ?></span></td>
                                <td><strong><?php echo htmlspecialchars($row['offender_user_ID']); ?></strong> - <?php echo htmlspecialchars($row['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['violation_label']); ?></td>
                                <td><span class="badge bg-dark">+<?php echo (int)$row['demerit_points']; ?> pts</span></td>
                                <td><?php echo number_format($row['fine_amount'], 2); ?></td>
                                <td><span class="badge <?php echo $row['payment_status'] == 'Unpaid' ? 'bg-danger' : 'bg-success'; ?>"><?php echo htmlspecialchars($row['payment_status']); ?></span></td>
                                <td class="small text-muted"><?php echo htmlspecialchars($row['remarks']); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="tab-issue">
            <div class="card border-0 shadow-sm rounded-3 p-4">
                <h6 class="fw-bold mb-3">Issue New Penalty Notice</h6>
                <form onsubmit="alert('UI Prototype Preview: Form connects to penalty_notices & user_demerit_logs.'); return false;">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Select Student (Offender)</label>
                            <select class="form-select">
                                <?php while($s = mysqli_fetch_assoc($students)): ?>
                                    <option><?php echo htmlspecialchars($s['user_ID'] . ' - ' . $s['full_name']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Violation Type</label>
                            <select class="form-select">
                                <?php while($v = mysqli_fetch_assoc($violations)): ?>
                                    <option><?php echo htmlspecialchars($v['violation_label'] . ' (+' . $v['demerit_points'] . ' Demerit Pts)'); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Fine Amount (RM)</label>
                            <input type="number" step="0.01" class="form-control" placeholder="0.00">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Payment Due Date</label>
                            <input type="date" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Remarks / Incident Details</label>
                            <textarea class="form-control" rows="2" placeholder="Describe incident or equipment condition..."></textarea>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">Generate Penalty & QR Notice</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="tab-pane fade" id="tab-rules">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white fw-bold">Automated Sanction Thresholds</div>
                <table class="table table-bordered mb-0">
                    <thead class="table-light">
                        <tr><th>Tier</th><th>Min Points</th><th>Max Points</th><th>Automated Enforcement Action</th></tr>
                    </thead>
                    <tbody>
                        <?php while($r = mysqli_fetch_assoc($rules)): ?>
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
</div>
<script>
const ctx = document.getElementById('violationChart').getContext('2d');
new Chart(ctx, {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode($chart_labels); ?>,
        datasets: [{ data: <?php echo json_encode($chart_data); ?>, backgroundColor: ['#0d6efd', '#ffc107', '#dc3545'] }]
    },
    options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
});
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>