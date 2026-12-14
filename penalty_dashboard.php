<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_ID']) || $_SESSION['role'] === 'Student') {
    header("Location: login.php");
    exit();
}

$msg = "";
$highlight_id = 0;
$auto_open_qr = null;

// Kesan nama lajur mata demerit dalam user_demerit_logs
$cols_res = mysqli_query($conn, "SHOW COLUMNS FROM user_demerit_logs");
$col_names = [];
while ($c = mysqli_fetch_assoc($cols_res)) {
    $col_names[] = $c['Field'];
}
$pts_col = 'demerit_points';
foreach (['points_change', 'points_added', 'demerit_points', 'points'] as $candidate) {
    if (in_array($candidate, $col_names)) {
        $pts_col = $candidate;
        break;
    }
}

// ==========================================
// 1. ISSUE NEW PENALTY NOTICE & LOG DEMERIT
// ==========================================
if (isset($_POST['insert_penalty'])) {
    $offender  = mysqli_real_escape_string($conn, $_POST['offender_user_ID'] ?? '');
    $viol_id   = (int)($_POST['violation_type_ID'] ?? 1);
    $fine      = (float)($_POST['fine_amount'] ?? 0);
    $due_date  = mysqli_real_escape_string($conn, $_POST['due_date'] ?? date('Y-m-d'));
    $remarks   = mysqli_real_escape_string($conn, $_POST['remarks'] ?? '');
    $issued_by = mysqli_real_escape_string($conn, $_SESSION['user_ID']);
    $qr_code   = 'QR-PEN-' . rand(100, 999);

    $db_status      = ($fine <= 0) ? 'Cleared' : 'Unpaid';
    $display_status = ($fine <= 0) ? 'No Fine' : 'Unpaid';

    $sql_ins = "INSERT INTO penalty_notices (offender_user_ID, issued_by_user_ID, violation_type_ID, penalty_qr_code, fine_amount, due_date, payment_status, remarks)
                VALUES ('$offender', '$issued_by', $viol_id, '$qr_code', $fine, '$due_date', '$db_status', '$remarks')";

    if (mysqli_query($conn, $sql_ins)) {
        $new_pen_id = mysqli_insert_id($conn);
        $highlight_id = $new_pen_id;

        $v_row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT violation_label, demerit_points FROM violation_types WHERE violation_type_ID = $viol_id"));
        $pts = (int)$v_row['demerit_points'];

        $tot_q = mysqli_query($conn, "SELECT COALESCE(SUM($pts_col), 0) AS cur_pts FROM user_demerit_logs WHERE user_ID = '$offender'");
        $cur_pts = ($tot_q) ? (int)mysqli_fetch_assoc($tot_q)['cur_pts'] : 0;
        $new_total_pts = $cur_pts + $pts;

        $rule_q = mysqli_query($conn, "SELECT rule_ID FROM enforcement_rules WHERE min_points <= $new_total_pts AND (max_points >= $new_total_pts OR max_points IS NULL) ORDER BY min_points DESC LIMIT 1");
        if ($rule_q && mysqli_num_rows($rule_q) > 0) {
            $rule_id = (int)mysqli_fetch_assoc($rule_q)['rule_ID'];
        } else {
            $fallback_q = mysqli_query($conn, "SELECT rule_ID FROM enforcement_rules ORDER BY min_points ASC LIMIT 1");
            $rule_id = ($fallback_q && mysqli_num_rows($fallback_q) > 0) ? (int)mysqli_fetch_assoc($fallback_q)['rule_ID'] : 1;
        }

        $insert_cols = ['user_ID', 'penalty_ID', $pts_col];
        $insert_vals = ["'$offender'", $new_pen_id, $pts];
        if (in_array('rule_ID', $col_names)) {
            $insert_cols[] = 'rule_ID';
            $insert_vals[] = $rule_id;
        }
        if (in_array('reason', $col_names)) {
            $insert_cols[] = 'reason';
            $insert_vals[] = "'$remarks'";
        }
        mysqli_query($conn, "INSERT INTO user_demerit_logs (" . implode(', ', $insert_cols) . ") VALUES (" . implode(', ', $insert_vals) . ")");

        $stu_row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT full_name FROM users WHERE user_ID = '$offender'"));
        $auto_open_qr = [
            'qr'      => $qr_code,
            'student' => $offender . ' - ' . $stu_row['full_name'],
            'viol'    => $v_row['violation_label'] . ' (+' . $pts . ' pts)',
            'fine'    => 'RM ' . number_format($fine, 2),
            'due'     => $due_date,
            'status'  => $display_status,
            'remarks' => $remarks
        ];

        $msg = "Penalty notice ($qr_code) and +$pts demerit points have been issued.";
    }
}

// ==========================================
// 2. EDIT PENALTY RECORD
// ==========================================
if (isset($_POST['update_penalty'])) {
    $pen_id    = (int)($_POST['penalty_ID'] ?? 0);
    $offender  = mysqli_real_escape_string($conn, $_POST['offender_user_ID'] ?? '');
    $viol_id   = (int)($_POST['violation_type_ID'] ?? 1);
    $fine      = (float)($_POST['fine_amount'] ?? 0);
    $due_date  = mysqli_real_escape_string($conn, $_POST['due_date'] ?? date('Y-m-d'));
    $raw_stat  = $_POST['payment_status'] ?? 'Unpaid';
    $remarks   = mysqli_real_escape_string($conn, $_POST['remarks'] ?? '');

    if ($fine <= 0) {
        $db_status = 'Cleared';
    } else {
        $db_status = ($raw_stat === 'Paid') ? 'Paid' : 'Unpaid';
    }

    $sql_upd = "UPDATE penalty_notices
                SET offender_user_ID = '$offender',
                    violation_type_ID = $viol_id,
                    fine_amount = $fine,
                    due_date = '$due_date',
                    payment_status = '$db_status',
                    remarks = '$remarks'
                WHERE penalty_ID = $pen_id";

    if (mysqli_query($conn, $sql_upd)) {
        $highlight_id = $pen_id;
        $v_row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT demerit_points FROM violation_types WHERE violation_type_ID = $viol_id"));
        $pts = (int)$v_row['demerit_points'];

        $upd_log_parts = ["user_ID = '$offender'", "$pts_col = $pts"];
        if (in_array('reason', $col_names)) {
            $upd_log_parts[] = "reason = '$remarks'";
        }
        mysqli_query($conn, "UPDATE user_demerit_logs SET " . implode(', ', $upd_log_parts) . " WHERE penalty_ID = $pen_id");

        $msg = "Penalty notice #$pen_id has been updated.";
    }
}

// ==========================================
// 3. MARK PAID
// ==========================================
if (isset($_GET['pay_id'])) {
    $pay_id = (int)$_GET['pay_id'];
    $highlight_id = $pay_id;
    mysqli_query($conn, "UPDATE penalty_notices SET payment_status = 'Paid' WHERE penalty_ID = $pay_id");
    $msg = "Payment status for Notice #$pay_id has been marked as Paid.";
}

// ==========================================
// 4. DELETE PENALTY RECORD
// ==========================================
if (isset($_GET['del_id'])) {
    $del_id = (int)$_GET['del_id'];
    mysqli_query($conn, "DELETE FROM user_demerit_logs WHERE penalty_ID = $del_id");
    mysqli_query($conn, "DELETE FROM penalty_notices WHERE penalty_ID = $del_id");
    $msg = "Penalty notice #$del_id has been removed.";
}

// ==========================================
// 5. FETCH DATA FOR DASHBOARD & ANALYTICS
// ==========================================
$collected = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(fine_amount),0) AS total FROM penalty_notices WHERE payment_status IN ('Paid','Cleared')"))['total'];
$unpaid    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(fine_amount),0) AS total FROM penalty_notices WHERE payment_status = 'Unpaid' AND fine_amount > 0"))['total'];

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

$student_standing_q = mysqli_query($conn, "
    SELECT u.user_ID, u.full_name,
           COALESCE(SUM(v.demerit_points), 0) AS cumulative_pts,
           COUNT(p.penalty_ID) AS total_offenses
    FROM users u
    JOIN penalty_notices p ON u.user_ID = p.offender_user_ID
    JOIN violation_types v ON p.violation_type_ID = v.violation_type_ID
    WHERE u.role = 'Student'
    GROUP BY u.user_ID, u.full_name
    ORDER BY cumulative_pts DESC
");

$penalties = mysqli_query($conn, "
    SELECT p.*, u.full_name, v.violation_label, v.demerit_points
    FROM penalty_notices p
    JOIN users u ON p.offender_user_ID = u.user_ID
    JOIN violation_types v ON p.violation_type_ID = v.violation_type_ID
    ORDER BY p.penalty_ID DESC
");

$total_notices = mysqli_num_rows($penalties);
$rules         = mysqli_query($conn, "SELECT * FROM enforcement_rules ORDER BY min_points ASC");

$students_arr = [];
$stu_res = mysqli_query($conn, "SELECT user_ID, full_name FROM users WHERE role = 'Student'");
while ($s = mysqli_fetch_assoc($stu_res)) { $students_arr[] = $s; }

$violations_arr = [];
$viol_res = mysqli_query($conn, "SELECT * FROM violation_types");
while ($v = mysqli_fetch_assoc($viol_res)) { $violations_arr[] = $v; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyFKLab - Penalty Enforcement</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
</head>
<body class="bg-light">

<?php include 'navbar.php'; ?>

<div class="container my-4">
    <h4 class="fw-bold mb-1">Penalty Enforcement</h4>
    <p class="text-muted small mb-4">Monitor lab violations, manage penalty notices, and review demerit enforcement rules.</p>

    <?php if ($msg): ?>
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
            <strong>Success:</strong> <?php echo $msg; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Top Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body">
                    <span class="text-muted small">Total Fines Collected</span>
                    <h3 class="fw-bold text-success mt-1">RM <?php echo number_format($collected, 2); ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body">
                    <span class="text-muted small">Unpaid Fines Pending</span>
                    <h3 class="fw-bold text-danger mt-1">RM <?php echo number_format($unpaid, 2); ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body">
                    <span class="text-muted small">Total Penalty Notices</span>
                    <h3 class="fw-bold text-primary mt-1"><?php echo $total_notices; ?></h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Analytics & Student Demerit Standing (2 Columns) -->
    <div class="row g-3 mb-4">
        <div class="col-md-5">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white fw-bold">Violations by Category</div>
                <div class="card-body d-flex align-items-center justify-content-center">
                    <canvas id="violationChart" style="max-height: 220px;"></canvas>
                </div>
            </div>
        </div>

        <div class="col-md-7">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center">
                    <span>Student Cumulative Demerit Standing</span>
                    <span class="badge bg-light text-dark border">Semester Summary</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Student</th>
                                <th class="text-center">Offenses</th>
                                <th class="text-center">Total Demerit</th>
                                <th>Current Sanction</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($student_standing_q) > 0): ?>
                                <?php while ($st = mysqli_fetch_assoc($student_standing_q)): ?>
                                <?php
                                    $c_pts = (int)$st['cumulative_pts'];
                                    $act_q = mysqli_query($conn, "SELECT enforcement_action FROM enforcement_rules WHERE min_points <= $c_pts AND (max_points >= $c_pts OR max_points IS NULL) ORDER BY min_points DESC LIMIT 1");
                                    $action_lbl = ($act_q && mysqli_num_rows($act_q) > 0) ? mysqli_fetch_assoc($act_q)['enforcement_action'] : 'Warning Recorded';
                                    $act_badge = ($c_pts >= 50) ? 'bg-danger' : (($c_pts >= 20) ? 'bg-warning text-dark' : 'bg-info text-dark');
                                ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($st['user_ID']); ?></strong><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($st['full_name']); ?></small>
                                    </td>
                                    <td class="text-center"><?php echo (int)$st['total_offenses']; ?></td>
                                    <td class="text-center"><span class="badge bg-dark"><?php echo $c_pts; ?> pts</span></td>
                                    <td><span class="badge <?php echo $act_badge; ?>"><?php echo htmlspecialchars($action_lbl); ?></span></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">No student demerit records yet.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <ul class="nav nav-tabs mb-3" id="mod4Tabs" role="tablist">
        <li class="nav-item"><button class="nav-link active fw-semibold" data-bs-toggle="tab" data-bs-target="#tab-registry" type="button">Penalty Registry</button></li>
        <li class="nav-item"><button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tab-issue" type="button">Issue Penalty Notice</button></li>
        <li class="nav-item"><button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tab-rules" type="button">Enforcement Rules</button></li>
    </ul>

    <div class="tab-content">
        <!-- TAB 1: PENALTY REGISTRY -->
        <div class="tab-pane fade show active" id="tab-registry">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Penalty QR</th>
                                <th>Offender</th>
                                <th>Violation</th>
                                <th>Demerit</th>
                                <th>Fine (RM)</th>
                                <th>Status</th>
                                <th>Remarks</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($row = mysqli_fetch_assoc($penalties)): ?>
                            <?php
                                $is_zero = ((float)$row['fine_amount'] <= 0);
                                $raw_db_status = !empty($row['payment_status']) ? $row['payment_status'] : 'Unpaid';
                                $display_status = $is_zero ? 'No Fine' : ($raw_db_status === 'Paid' ? 'Paid' : 'Unpaid');
                                $badge_class = $is_zero ? 'bg-secondary' : ($display_status === 'Paid' ? 'bg-success' : 'bg-danger');
                                $is_highlighted = ($highlight_id > 0 && (int)$row['penalty_ID'] === $highlight_id);
                            ?>
                            <tr class="<?php echo $is_highlighted ? 'table-warning' : ''; ?>">
                                <td>
                                    <button type="button" class="btn btn-sm btn-dark fw-semibold"
                                        onclick="showQrModal(
                                            '<?php echo htmlspecialchars($row['penalty_qr_code'], ENT_QUOTES); ?>',
                                            '<?php echo htmlspecialchars($row['offender_user_ID'] . ' - ' . $row['full_name'], ENT_QUOTES); ?>',
                                            '<?php echo htmlspecialchars($row['violation_label'] . ' (+' . $row['demerit_points'] . ' pts)', ENT_QUOTES); ?>',
                                            'RM <?php echo number_format($row['fine_amount'], 2); ?>',
                                            '<?php echo htmlspecialchars($row['due_date'], ENT_QUOTES); ?>',
                                            '<?php echo htmlspecialchars($display_status, ENT_QUOTES); ?>',
                                            '<?php echo htmlspecialchars($row['remarks'], ENT_QUOTES); ?>'
                                        )" title="View QR Slip">
                                        <i class="bi bi-qr-code me-1"></i><?php echo $row['penalty_qr_code']; ?>
                                    </button>
                                    <?php if ($is_highlighted): ?>
                                        <span class="badge bg-primary ms-1">Updated</span>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?php echo $row['offender_user_ID']; ?></strong> - <?php echo $row['full_name']; ?></td>
                                <td><?php echo $row['violation_label']; ?></td>
                                <td><span class="badge bg-dark">+<?php echo $row['demerit_points']; ?> pts</span></td>
                                <td><?php echo number_format($row['fine_amount'], 2); ?></td>
                                <td>
                                    <span class="badge <?php echo $badge_class; ?>">
                                        <?php echo $display_status; ?>
                                    </span>
                                </td>
                                <td class="small text-muted"><?php echo $row['remarks']; ?></td>
                                <td>
                                    <div class="d-flex gap-1 flex-wrap">
                                        <button type="button" class="btn btn-sm btn-outline-primary"
                                            onclick="openEditModal(
                                                <?php echo (int)$row['penalty_ID']; ?>,
                                                '<?php echo htmlspecialchars($row['penalty_qr_code'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['offender_user_ID'], ENT_QUOTES); ?>',
                                                <?php echo (int)$row['violation_type_ID']; ?>,
                                                '<?php echo number_format($row['fine_amount'], 2, '.', ''); ?>',
                                                '<?php echo htmlspecialchars($row['due_date'], ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($display_status, ENT_QUOTES); ?>',
                                                '<?php echo htmlspecialchars($row['remarks'], ENT_QUOTES); ?>'
                                            )">Edit</button>
                                        <?php if (!$is_zero && $display_status === 'Unpaid'): ?>
                                            <a href="?pay_id=<?php echo $row['penalty_ID']; ?>" class="btn btn-sm btn-success" onclick="return confirm('Confirm payment received for this notice?');">Mark Paid</a>
                                        <?php endif; ?>
                                        <a href="?del_id=<?php echo $row['penalty_ID']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this record?');">Delete</a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB 2: ISSUE PENALTY NOTICE -->
        <div class="tab-pane fade" id="tab-issue">
            <div class="card border-0 shadow-sm rounded-3 p-4">
                <h6 class="fw-bold mb-3">Issue New Penalty Notice</h6>
                <form method="POST">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Select Student (Offender)</label>
                            <select name="offender_user_ID" class="form-select" required>
                                <?php foreach($students_arr as $s): ?>
                                    <option value="<?php echo $s['user_ID']; ?>"><?php echo $s['user_ID'] . ' - ' . $s['full_name']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Violation Type</label>
                            <select name="violation_type_ID" class="form-select" required>
                                <?php foreach($violations_arr as $v): ?>
                                    <option value="<?php echo $v['violation_type_ID']; ?>"><?php echo $v['violation_label'] . ' (+' . $v['demerit_points'] . ' Demerit Pts)'; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Fine Amount (RM) <span class="text-muted fw-normal">(Set 0.00 for Demerit-only warning)</span></label>
                            <input type="number" step="0.01" min="0" name="fine_amount" class="form-control" value="25.00" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Payment Due Date</label>
                            <input type="date" name="due_date" class="form-control" value="2026-12-30" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Remarks / Incident Details</label>
                            <textarea name="remarks" class="form-control" rows="2" placeholder="Describe incident or equipment condition..." required></textarea>
                        </div>
                        <div class="col-12">
                            <button type="submit" name="insert_penalty" class="btn btn-primary">Save & Generate Penalty Notice</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- TAB 3: ENFORCEMENT RULES -->
        <div class="tab-pane fade" id="tab-rules">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white fw-bold">Automated Sanction Thresholds</div>
                <table class="table table-bordered mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Tier</th>
                            <th>Min Points</th>
                            <th>Max Points</th>
                            <th>Enforcement Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($r = mysqli_fetch_assoc($rules)): ?>
                        <tr>
                            <td>#<?php echo $r['rule_ID']; ?></td>
                            <td><?php echo $r['min_points']; ?> pts</td>
                            <td><?php echo $r['max_points'] ? $r['max_points'] . ' pts' : '80+ pts'; ?></td>
                            <td class="fw-semibold text-danger"><?php echo $r['enforcement_action']; ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</div>

<!-- MODAL 1: EDIT PENALTY NOTICE -->
<div class="modal fade" id="editPenaltyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h6 class="modal-title fw-bold">Edit Penalty Notice (<span id="edit_qr_label"></span>)</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="penalty_ID" id="edit_penalty_ID">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Student (Offender)</label>
                    <select name="offender_user_ID" id="edit_offender" class="form-select" required>
                        <?php foreach($students_arr as $s): ?>
                            <option value="<?php echo $s['user_ID']; ?>"><?php echo $s['user_ID'] . ' - ' . $s['full_name']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Violation Type</label>
                    <select name="violation_type_ID" id="edit_violation" class="form-select" required>
                        <?php foreach($violations_arr as $v): ?>
                            <option value="<?php echo $v['violation_type_ID']; ?>"><?php echo $v['violation_label'] . ' (+' . $v['demerit_points'] . ' Demerit Pts)'; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Fine Amount (RM)</label>
                        <input type="number" step="0.01" min="0" name="fine_amount" id="edit_fine" class="form-control" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Payment Status</label>
                        <select name="payment_status" id="edit_status" class="form-select">
                            <option value="Unpaid">Unpaid</option>
                            <option value="Paid">Paid</option>
                            <option value="No Fine">No Fine</option>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Due Date</label>
                    <input type="date" name="due_date" id="edit_due_date" class="form-control" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Remarks</label>
                    <textarea name="remarks" id="edit_remarks" class="form-control" rows="2" required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" name="update_penalty" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL 2: PENALTY QR SLIP -->
<div class="modal fade" id="qrPenaltyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow text-center">
            <div class="modal-header bg-dark text-white py-2">
                <h6 class="modal-title fw-bold mx-auto">MyFKLab Official Penalty Slip</h6>
                <button type="button" class="btn-close btn-close-white ms-0" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div id="qrcodeCanvas" class="d-flex justify-content-center mb-3 p-2 bg-white border rounded"></div>
                <h5 class="fw-bold mb-1" id="qr_code_text"></h5>
                <span class="badge bg-warning text-dark mb-3" id="qr_status_text"></span>
                <div class="text-start small border-top pt-2">
                    <p class="mb-1"><strong>Student:</strong> <span id="qr_student_text"></span></p>
                    <p class="mb-1"><strong>Offense:</strong> <span id="qr_viol_text"></span></p>
                    <p class="mb-1"><strong>Fine:</strong> <span id="qr_fine_text" class="text-danger fw-bold"></span></p>
                    <p class="mb-1"><strong>Due Date:</strong> <span id="qr_due_text"></span></p>
                    <p class="mb-0 text-muted"><strong>Remarks:</strong> <span id="qr_remarks_text"></span></p>
                </div>
            </div>
            <div class="modal-footer justify-content-center py-2">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const ctx = document.getElementById('violationChart').getContext('2d');
new Chart(ctx, {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode($chart_labels); ?>,
        datasets: [{
            data: <?php echo json_encode($chart_data); ?>,
            backgroundColor: ['#0d6efd', '#ffc107', '#dc3545']
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { position: 'bottom' } }
    }
});

function openEditModal(id, qr, offender, violId, fine, dueDate, status, remarks) {
    document.getElementById('edit_penalty_ID').value = id;
    document.getElementById('edit_qr_label').innerText = qr;
    document.getElementById('edit_offender').value = offender;
    document.getElementById('edit_violation').value = violId;
    document.getElementById('edit_fine').value = fine;
    document.getElementById('edit_due_date').value = dueDate;
    document.getElementById('edit_status').value = status;
    document.getElementById('edit_remarks').value = remarks;
    new bootstrap.Modal(document.getElementById('editPenaltyModal')).show();
}

function showQrModal(qr, student, viol, fine, due, status, remarks) {
    const qrContainer = document.getElementById('qrcodeCanvas');
    qrContainer.innerHTML = '';
    const qrPayload = `MYFKLAB-PENALTY|${qr}|${student}|${viol}|${fine}|Status:${status}`;
    new QRCode(qrContainer, {
        text: qrPayload,
        width: 160,
        height: 160
    });

    document.getElementById('qr_code_text').innerText = qr;
    document.getElementById('qr_student_text').innerText = student;
    document.getElementById('qr_viol_text').innerText = viol;
    document.getElementById('qr_fine_text').innerText = fine;
    document.getElementById('qr_due_text').innerText = due;
    document.getElementById('qr_status_text').innerText = status;
    document.getElementById('qr_remarks_text').innerText = remarks;

    new bootstrap.Modal(document.getElementById('qrPenaltyModal')).show();
}

<?php if ($auto_open_qr): ?>
window.addEventListener('DOMContentLoaded', function() {
    showQrModal(
        <?php echo json_encode($auto_open_qr['qr']); ?>,
        <?php echo json_encode($auto_open_qr['student']); ?>,
        <?php echo json_encode($auto_open_qr['viol']); ?>,
        <?php echo json_encode($auto_open_qr['fine']); ?>,
        <?php echo json_encode($auto_open_qr['due']); ?>,
        <?php echo json_encode($auto_open_qr['status']); ?>,
        <?php echo json_encode($auto_open_qr['remarks']); ?>
    );
});
<?php endif; ?>
</script>
</body>
</html>
