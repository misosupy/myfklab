<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_ID']) || $_SESSION['role'] !== 'Student') {
    header("Location: login.php");
    exit();
}

$user_id = mysqli_real_escape_string($conn, $_SESSION['user_ID']);

// 1. Kira Cumulative Demerit Points (kekal terkumpul walaupun denda sudah dibayar)
$pts_q = mysqli_query($conn, "
    SELECT COALESCE(SUM(v.demerit_points), 0) AS total_pts
    FROM penalty_notices p
    JOIN violation_types v ON p.violation_type_ID = v.violation_type_ID
    WHERE p.offender_user_ID = '$user_id'
");
$total_points = ($pts_q) ? (int)mysqli_fetch_assoc($pts_q)['total_pts'] : 0;

// 2. Semak status sekatan akaun berdasarkan jadual enforcement_rules
$standing = "Good Standing (No Active Restrictions)";
$standing_color = "text-success";
$card_border = "border-success";

if ($total_points > 0) {
    $rule_q = mysqli_query($conn, "
        SELECT enforcement_action
        FROM enforcement_rules
        WHERE min_points <= $total_points AND (max_points >= $total_points OR max_points IS NULL)
        ORDER BY min_points DESC LIMIT 1
    ");
    if ($rule_q && mysqli_num_rows($rule_q) > 0) {
        $standing = mysqli_fetch_assoc($rule_q)['enforcement_action'];
        $standing_color = ($total_points >= 50) ? "text-danger" : "text-warning";
        $card_border = ($total_points >= 50) ? "border-danger" : "border-warning";
    } else {
        $standing = "Active Demerit Recorded ($total_points pts)";
        $standing_color = "text-warning";
        $card_border = "border-warning";
    }
}

// 3. Tarik senarai notis penalti pelajar ini
$notices = mysqli_query($conn, "
    SELECT p.*, v.violation_label, v.demerit_points
    FROM penalty_notices p
    JOIN violation_types v ON p.violation_type_ID = v.violation_type_ID
    WHERE p.offender_user_ID = '$user_id'
    ORDER BY p.penalty_ID DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyFKLab - My Penalties & Demerit Standing</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
</head>
<body class="bg-light">

<?php include 'navbar.php'; ?>

<div class="container my-4">
    <h4 class="fw-bold mb-1">My Penalties & Demerit Standing</h4>
    <p class="text-muted small mb-4">View your cumulative demerit points, active lab restrictions, and QR penalty notices.</p>

    <!-- Kad Ringkasan Atas -->
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-body">
                    <span class="text-muted small">Cumulative Demerit Points</span>
                    <div class="d-flex align-items-baseline gap-2 mt-1">
                        <h2 class="fw-bold text-danger mb-0"><?php echo $total_points; ?></h2>
                        <span class="fw-semibold text-dark">Points</span>
                    </div>
                    <small class="text-muted d-block mt-1">Accumulated across all recorded lab violations this semester.</small>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card border-0 border-start border-4 <?php echo $card_border; ?> shadow-sm rounded-3 h-100">
                <div class="card-body">
                    <span class="text-muted small">Current Account Standing / Restriction</span>
                    <h5 class="fw-bold <?php echo $standing_color; ?> mt-2 mb-1"><?php echo htmlspecialchars($standing); ?></h5>
                    <small class="text-muted">Automatically evaluated against FK Lab Enforcement Rules.</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Jadual Notis Penalti & Kod QR -->
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white fw-bold">My Penalty Notices & Counter QR Codes</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Notice ID</th>
                        <th>Violation</th>
                        <th>Points</th>
                        <th>Fine (RM)</th>
                        <th>Due Date</th>
                        <th>Status</th>
                        <th>Remarks</th>
                        <th class="text-center">Counter QR</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($notices) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($notices)): ?>
                        <?php
                            $is_zero = ((float)$row['fine_amount'] <= 0);
                            $raw_status = !empty($row['payment_status']) ? $row['payment_status'] : 'Unpaid';
                            $display_status = $is_zero ? 'No Fine' : ($raw_status === 'Paid' ? 'Paid' : 'Unpaid');
                            $badge_class = $is_zero ? 'bg-secondary' : ($display_status === 'Paid' ? 'bg-success' : 'bg-danger');
                            $qr_dom_id = 'qr_row_' . (int)$row['penalty_ID'];
                        ?>
                        <tr>
                            <td class="fw-bold">#<?php echo (int)$row['penalty_ID']; ?></td>
                            <td><?php echo htmlspecialchars($row['violation_label']); ?></td>
                            <td><span class="badge bg-dark">+<?php echo (int)$row['demerit_points']; ?> pts</span></td>
                            <td><?php echo number_format($row['fine_amount'], 2); ?></td>
                            <td><?php echo htmlspecialchars($row['due_date']); ?></td>
                            <td><span class="badge <?php echo $badge_class; ?>"><?php echo $display_status; ?></span></td>
                            <td class="small text-muted"><?php echo htmlspecialchars($row['remarks']); ?></td>
                            <td class="text-center">
                                <div class="d-inline-flex flex-column align-items-center p-1 border rounded bg-white"
                                     style="cursor: pointer;"
                                     onclick="showStudentQrModal(
                                         '<?php echo htmlspecialchars($row['penalty_qr_code'], ENT_QUOTES); ?>',
                                         '<?php echo htmlspecialchars($row['violation_label'] . ' (+' . $row['demerit_points'] . ' pts)', ENT_QUOTES); ?>',
                                         'RM <?php echo number_format($row['fine_amount'], 2); ?>',
                                         '<?php echo htmlspecialchars($row['due_date'], ENT_QUOTES); ?>',
                                         '<?php echo htmlspecialchars($display_status, ENT_QUOTES); ?>',
                                         '<?php echo htmlspecialchars($row['remarks'], ENT_QUOTES); ?>'
                                     )" title="Click to enlarge QR slip">
                                    <div id="<?php echo $qr_dom_id; ?>"></div>
                                    <small class="text-muted mt-1" style="font-size: 0.7rem;"><?php echo htmlspecialchars($row['penalty_qr_code']); ?></small>
                                </div>
                                <script>
                                    new QRCode(document.getElementById("<?php echo $qr_dom_id; ?>"), {
                                        text: "<?php echo htmlspecialchars('MYFKLAB|' . $row['penalty_qr_code'] . '|' . $user_id . '|' . $display_status, ENT_QUOTES); ?>",
                                        width: 48,
                                        height: 48
                                    });
                                </script>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">No penalty notices recorded on your account.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</div>

<!-- Modal Besarkan Kod QR -->
<div class="modal fade" id="studentQrModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow text-center">
            <div class="modal-header bg-primary text-white py-2">
                <h6 class="modal-title fw-bold mx-auto">Counter Payment / Clearance QR</h6>
                <button type="button" class="btn-close btn-close-white ms-0" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div id="modalQrCanvas" class="d-flex justify-content-center mb-3 p-2 bg-white border rounded"></div>
                <h5 class="fw-bold mb-1" id="m_qr_code"></h5>
                <span class="badge bg-dark mb-3" id="m_qr_status"></span>
                <div class="text-start small border-top pt-2">
                    <p class="mb-1"><strong>Student ID:</strong> <?php echo htmlspecialchars($user_id); ?></p>
                    <p class="mb-1"><strong>Violation:</strong> <span id="m_qr_viol"></span></p>
                    <p class="mb-1"><strong>Fine:</strong> <span id="m_qr_fine" class="text-danger fw-bold"></span></p>
                    <p class="mb-1"><strong>Due Date:</strong> <span id="m_qr_due"></span></p>
                    <p class="mb-0 text-muted"><strong>Remarks:</strong> <span id="m_qr_remarks"></span></p>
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
function showStudentQrModal(qr, viol, fine, due, status, remarks) {
    const box = document.getElementById('modalQrCanvas');
    box.innerHTML = '';
    new QRCode(box, {
        text: `MYFKLAB|${qr}|<?php echo htmlspecialchars($user_id, ENT_QUOTES); ?>|${status}`,
        width: 160,
        height: 160
    });
    document.getElementById('m_qr_code').innerText = qr;
    document.getElementById('m_qr_status').innerText = status;
    document.getElementById('m_qr_viol').innerText = viol;
    document.getElementById('m_qr_fine').innerText = fine;
    document.getElementById('m_qr_due').innerText = due;
    document.getElementById('m_qr_remarks').innerText = remarks;
    new bootstrap.Modal(document.getElementById('studentQrModal')).show();
}
</script>
</body>
</html>
