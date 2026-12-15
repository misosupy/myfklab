<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_ID']) or $_SESSION['role'] !== 'Student') {
    header("Location: login.php");
    exit();
}

$student_id = mysqli_real_escape_string($conn, $_SESSION['user_ID']);
$full_name  = $_SESSION['full_name'] ?? $student_id;

// 1. Kira jumlah mata demerit terkumpul (Cumulative - kekal walaupun saman sudah Paid / No Fine)
$pts_q = mysqli_query($conn, "
    SELECT COALESCE(SUM(v.demerit_points), 0) AS total_demerit
    FROM penalty_notices p
    JOIN violation_types v ON p.violation_type_ID = v.violation_type_ID
    WHERE p.offender_user_ID = '$student_id'
");
$total_demerit = ($pts_q) ? (int)mysqli_fetch_assoc($pts_q)['total_demerit'] : 0;

// 2. Kira baki denda tertunggak (Unpaid Fines)
$unpaid_q = mysqli_query($conn, "
    SELECT COALESCE(SUM(fine_amount), 0) AS unpaid_total
    FROM penalty_notices
    WHERE offender_user_ID = '$student_id' AND payment_status = 'Unpaid' AND fine_amount > 0
");
$unpaid_total = ($unpaid_q) ? (float)mysqli_fetch_assoc($unpaid_q)['unpaid_total'] : 0.00;

// 3. Semak status tindakan/sekatan semasa berdasarkan enforcement_rules
$sanction_text  = "Good Standing (No Active Restrictions)";
$sanction_badge = "bg-success";
if ($total_demerit > 0) {
    $rule_q = mysqli_query($conn, "
        SELECT enforcement_action
        FROM enforcement_rules
        WHERE min_points <= $total_demerit AND (max_points >= $total_demerit OR max_points IS NULL)
        ORDER BY min_points DESC LIMIT 1
    ");
    if ($rule_q and mysqli_num_rows($rule_q) > 0) {
        $sanction_text = mysqli_fetch_assoc($rule_q)['enforcement_action'];
    } else {
        $sanction_text = "Warning Recorded";
    }
    $sanction_badge = ($total_demerit >= 50) ? "bg-danger" : (($total_demerit >= 20) ? "bg-warning text-dark" : "bg-info text-dark");
}

// 4. Tarik semua rekod notis saman pelajar ini
$records_q = mysqli_query($conn, "
    SELECT p.*, v.violation_label, v.demerit_points
    FROM penalty_notices p
    JOIN violation_types v ON p.violation_type_ID = v.violation_type_ID
    WHERE p.offender_user_ID = '$student_id'
    ORDER BY p.penalty_ID DESC
");

$rules_q = mysqli_query($conn, "SELECT * FROM enforcement_rules ORDER BY min_points ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyFKLab - My Penalties & Demerit</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <style>
        :root {
            --umpsa-navy: #0B4F8A;
            --umpsa-teal: #009B9E;
            --umpsa-gold: #F5C518;
        }
        .page-title {
            color: var(--umpsa-navy);
            font-weight: 800;
        }
        .stat-card-navy {
            border-top: 4px solid var(--umpsa-navy) !important;
        }
        .stat-card-teal {
            border-top: 4px solid var(--umpsa-teal) !important;
        }
        .stat-card-gold {
            border-top: 4px solid var(--umpsa-gold) !important;
        }
        .btn-qr-umpsa {
            background-color: var(--umpsa-navy);
            color: #ffffff;
            border: none;
            transition: all 0.2s ease;
        }
        .btn-qr-umpsa:hover {
            background-color: var(--umpsa-teal);
            color: #ffffff;
        }
        .modal-header-umpsa {
            background: linear-gradient(90deg, var(--umpsa-navy) 0%, #0d62ab 100%);
            color: #ffffff;
        }
        .slip-logo {
            max-height: 38px;
            width: auto;
            object-fit: contain;
        }
    </style>
</head>
<body class="bg-light">

<?php include 'navbar.php'; ?>

<div class="container my-4">
    <h4 class="page-title mb-1">My Penalties & Demerit Standing</h4>
    <p class="text-muted small mb-4">View your cumulative demerit points, active lab sanctions, and official penalty slips.</p>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 h-100 stat-card-navy">
                <div class="card-body">
                    <span class="text-muted small fw-semibold">Cumulative Demerit Points</span>
                    <h3 class="fw-bold text-dark mt-1 mb-1"><?php echo $total_demerit; ?> <span class="fs-6 fw-normal text-muted">pts</span></h3>
                    <small class="text-muted">Points accumulate across the semester</small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 h-100 stat-card-teal">
                <div class="card-body">
                    <span class="text-muted small fw-semibold">Outstanding Fines</span>
                    <h3 class="fw-bold <?php echo $unpaid_total > 0 ? 'text-danger' : 'text-success'; ?> mt-1 mb-1">
                        RM <?php echo number_format($unpaid_total, 2); ?>
                    </h3>
                    <small class="text-muted"><?php echo $unpaid_total > 0 ? 'Present QR slip at lab counter to settle' : 'No pending payments'; ?></small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 h-100 stat-card-gold">
                <div class="card-body">
                    <span class="text-muted small fw-semibold">Current Enforcement Status</span>
                    <div class="mt-2">
                        <span class="badge <?php echo $sanction_badge; ?> fs-6 text-wrap text-start">
                            <?php echo htmlspecialchars($sanction_text); ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Penalty History Table -->
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center py-3">
            <span style="color: var(--umpsa-navy);">Penalty Notice History</span>
            <span class="badge bg-light text-dark border px-3 py-2"><?php echo htmlspecialchars($student_id); ?></span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Penalty QR</th>
                        <th>Violation</th>
                        <th>Demerit</th>
                        <th>Fine (RM)</th>
                        <th>Due Date</th>
                        <th>Status</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($records_q and mysqli_num_rows($records_q) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($records_q)): ?>
                        <?php
                            $is_zero = ((float)$row['fine_amount'] <= 0);
                            $raw_stat = !empty($row['payment_status']) ? $row['payment_status'] : 'Unpaid';
                            $display_status = $is_zero ? 'No Fine' : ($raw_stat === 'Paid' ? 'Paid' : 'Unpaid');
                            $badge_class = $is_zero ? 'bg-secondary' : ($display_status === 'Paid' ? 'bg-success' : 'bg-danger');
                        ?>
                        <tr>
                            <td>
                                <button type="button" class="btn btn-sm btn-qr-umpsa fw-semibold"
                                    onclick="showQrModal(
                                        '<?php echo htmlspecialchars($row['penalty_qr_code'], ENT_QUOTES); ?>',
                                        '<?php echo htmlspecialchars($student_id . ' - ' . $full_name, ENT_QUOTES); ?>',
                                        '<?php echo htmlspecialchars($row['violation_label'] . ' (+' . $row['demerit_points'] . ' pts)', ENT_QUOTES); ?>',
                                        'RM <?php echo number_format($row['fine_amount'], 2); ?>',
                                        '<?php echo htmlspecialchars($row['due_date'], ENT_QUOTES); ?>',
                                        '<?php echo htmlspecialchars($display_status, ENT_QUOTES); ?>',
                                        '<?php echo htmlspecialchars($badge_class, ENT_QUOTES); ?>',
                                        '<?php echo htmlspecialchars($row['remarks'], ENT_QUOTES); ?>'
                                    )">
                                    <i class="bi bi-qr-code me-1"></i><?php echo htmlspecialchars($row['penalty_qr_code']); ?>
                                </button>
                            </td>
                            <td class="fw-semibold"><?php echo htmlspecialchars($row['violation_label']); ?></td>
                            <td><span class="badge bg-dark">+<?php echo (int)$row['demerit_points']; ?> pts</span></td>
                            <td><?php echo number_format($row['fine_amount'], 2); ?></td>
                            <td><?php echo htmlspecialchars($row['due_date']); ?></td>
                            <td><span class="badge <?php echo $badge_class; ?>"><?php echo $display_status; ?></span></td>
                            <td class="small text-muted"><?php echo htmlspecialchars($row['remarks']); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">You have no penalty records. Keep up the good lab discipline!</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Enforcement Rules Reference -->
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white fw-bold py-3" style="color: var(--umpsa-navy);">Lab Demerit & Sanction Guidelines</div>
        <div class="table-responsive">
            <table class="table table-bordered mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Demerit Range</th>
                        <th>Sanction / Enforcement Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($r = mysqli_fetch_assoc($rules_q)): ?>
                    <tr>
                        <td class="fw-semibold">
                            <?php echo $r['max_points'] ? (int)$r['min_points'] . ' - ' . (int)$r['max_points'] . ' pts' : (int)$r['min_points'] . '+ pts'; ?>
                        </td>
                        <td class="fw-semibold text-danger"><?php echo htmlspecialchars($r['enforcement_action']); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL: PENALTY QR SLIP -->
<div class="modal fade" id="qrPenaltyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow text-center overflow-hidden">
            <div class="modal-header modal-header-umpsa py-2">
                <h6 class="modal-title fw-bold mx-auto">MyFKLab Official Penalty Slip</h6>
                <button type="button" class="btn-close btn-close-white ms-0" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-2">
                    <img src="umpsa_fk.png" alt="UMPSA FK" class="slip-logo">
                </div>
                <div id="qrcodeCanvas" class="d-flex justify-content-center mb-3 p-2 bg-white border rounded"></div>
                <h5 class="fw-bold mb-1" style="color: var(--umpsa-navy);" id="qr_code_text"></h5>
                <span class="badge mb-3" id="qr_status_text"></span>
                <div class="text-start small border-top pt-2">
                    <p class="mb-1"><strong>Student:</strong> <span id="qr_student_text"></span></p>
                    <p class="mb-1"><strong>Offense:</strong> <span id="qr_viol_text"></span></p>
                    <p class="mb-1"><strong>Fine:</strong> <span id="qr_fine_text" class="text-danger fw-bold"></span></p>
                    <p class="mb-1"><strong>Due Date:</strong> <span id="qr_due_text"></span></p>
                    <p class="mb-0 text-muted"><strong>Remarks:</strong> <span id="qr_remarks_text"></span></p>
                </div>
            </div>
            <div class="modal-footer justify-content-center py-2 bg-light">
                <button type="button" class="btn btn-sm btn-secondary px-4" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function showQrModal(qr, student, viol, fine, due, status, badgeClass, remarks) {
    const qrContainer = document.getElementById('qrcodeCanvas');
    qrContainer.innerHTML = '';
    const qrPayload = `MYFKLAB-PENALTY|${qr}|${student}|${viol}|${fine}|Status:${status}`;
    new QRCode(qrContainer, {
        text: qrPayload,
        width: 150,
        height: 150
    });

    document.getElementById('qr_code_text').innerText = qr;
    document.getElementById('qr_student_text').innerText = student;
    document.getElementById('qr_viol_text').innerText = viol;
    document.getElementById('qr_fine_text').innerText = fine;
    document.getElementById('qr_due_text').innerText = due;

    const statusBadge = document.getElementById('qr_status_text');
    statusBadge.innerText = status;
    statusBadge.className = 'badge mb-3 ' + badgeClass;

    document.getElementById('qr_remarks_text').innerText = remarks;

    new bootstrap.Modal(document.getElementById('qrPenaltyModal')).show();
}
</script>
</body>
</html>