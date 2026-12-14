<?php
require_once 'session_check.php';
requireRole(['Student']);
require 'db_connect.php';

$uid = mysqli_real_escape_string($conn, $_SESSION['user_ID']);

$enf_q = mysqli_query($conn, "SELECT * FROM v_user_enforcement WHERE user_ID = '$uid'");
$enf   = mysqli_fetch_assoc($enf_q);
$is_banned = ($enf && $enf['total_points'] >= 50);

$venues      = mysqli_query($conn, "SELECT * FROM lab_venues ORDER BY space_type, room_name");
$open_venues = mysqli_query($conn, "SELECT * FROM lab_venues WHERE venue_status = 'Open'");
$my_bookings = mysqli_query($conn, "
    SELECT b.*, v.room_name, v.space_type
    FROM slot_bookings b
    JOIN lab_venues v ON b.venue_ID = v.venue_ID
    WHERE b.user_ID = '$uid'
    ORDER BY b.booking_date DESC, b.start_time DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyFKLab - Lab & Workstation Booking</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include 'navbar.php'; ?>
<div class="container my-4">
    <h4 class="fw-bold mb-1">Lab & Workstation Slot Booking</h4>
    <p class="text-muted small mb-4">Check live lab availability, book laboratory slots, and generate QR check-in passes.</p>

    <?php if ($is_banned): ?>
        <div class="alert alert-danger border-0 shadow-sm">
            <strong>Booking Restricted:</strong> You currently have <?php echo (int)$enf['total_points']; ?> demerit points (<?php echo htmlspecialchars($enf['enforcement_action']); ?>). Room booking is disabled.
        </div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
        <?php while($v = mysqli_fetch_assoc($venues)): ?>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <span class="badge bg-secondary"><?php echo htmlspecialchars($v['space_type']); ?></span>
                        <span class="badge <?php echo $v['venue_status'] == 'Open' ? 'bg-success' : 'bg-danger'; ?>"><?php echo htmlspecialchars($v['venue_status']); ?></span>
                    </div>
                    <h6 class="fw-bold mt-2 mb-1"><?php echo htmlspecialchars($v['room_name']); ?></h6>
                    <p class="small text-muted mb-0">Capacity: <?php echo (int)$v['capacity']; ?> pax</p>
                    <?php if ($v['closure_reason']): ?>
                        <div class="mt-2 small text-danger">Note: <?php echo htmlspecialchars($v['closure_reason']); ?></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>

    <div class="card border-0 shadow-sm rounded-3 p-4 mb-4">
        <h6 class="fw-bold mb-3">Book a Lab / Workstation Slot</h6>
        <form onsubmit="alert('UI Prototype Preview: Booking connects to slot_bookings & generates booking_qr_code.'); return false;">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Select Open Venue</label>
                    <select class="form-select" <?php echo $is_banned ? 'disabled' : ''; ?>>
                        <?php while($ov = mysqli_fetch_assoc($open_venues)): ?>
                            <option><?php echo htmlspecialchars($ov['room_name'] . ' (' . $ov['space_type'] . ' - Cap: ' . $ov['capacity'] . ')'); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Booking Date</label>
                    <input type="date" class="form-control" value="2026-12-05" <?php echo $is_banned ? 'disabled' : ''; ?>>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Start Time</label>
                    <input type="time" class="form-control" value="10:00" <?php echo $is_banned ? 'disabled' : ''; ?>>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">End Time</label>
                    <input type="time" class="form-control" value="12:00" <?php echo $is_banned ? 'disabled' : ''; ?>>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary" <?php echo $is_banned ? 'disabled' : ''; ?>>Confirm Slot & Generate QR</button>
                </div>
            </div>
        </form>
    </div>

    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white fw-bold">My Slot Bookings & Check-In QR Passes</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Booking ID</th><th>Venue</th><th>Date</th><th>Time Slot</th><th>Status</th><th>Check-In / Out Log</th><th>Entry QR</th></tr>
                </thead>
                <tbody>
                    <?php while($b = mysqli_fetch_assoc($my_bookings)): ?>
                    <tr>
                        <td><strong>#<?php echo (int)$b['booking_ID']; ?></strong></td>
                        <td><?php echo htmlspecialchars($b['room_name']); ?> <span class="text-muted small">(<?php echo htmlspecialchars($b['space_type']); ?>)</span></td>
                        <td><?php echo htmlspecialchars($b['booking_date']); ?></td>
                        <td><?php echo htmlspecialchars(substr($b['start_time'],0,5) . ' - ' . substr($b['end_time'],0,5)); ?></td>
                        <td>
                            <?php
                                $badge = 'bg-primary';
                                if ($b['booking_status'] == 'Completed') $badge = 'bg-success';
                                elseif ($b['booking_status'] == 'CheckedIn') $badge = 'bg-info text-dark';
                                elseif ($b['booking_status'] == 'Cancelled') $badge = 'bg-secondary';
                            ?>
                            <span class="badge <?php echo $badge; ?>"><?php echo htmlspecialchars($b['booking_status']); ?></span>
                        </td>
                        <td class="small text-muted">
                            In: <?php echo htmlspecialchars($b['actual_checkin'] ?? '-'); ?><br>
                            Out: <?php echo htmlspecialchars($b['actual_checkout'] ?? '-'); ?>
                        </td>
                        <td>
                            <img src="https://api.qrserver.com/v1/create-qr-code/?size=55x55&data=<?php echo urlencode($b['booking_qr_code']); ?>" alt="QR" class="border p-1 bg-white">
                            <div class="small text-muted" style="font-size: 10px;"><?php echo htmlspecialchars($b['booking_qr_code']); ?></div>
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