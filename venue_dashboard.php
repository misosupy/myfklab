<?php
require_once 'session_check.php';
requireRole(['Admin', 'Staff']);
require 'db_connect.php';

$venues = mysqli_query($conn, "SELECT * FROM lab_venues ORDER BY space_type, room_name");
$bookings = mysqli_query($conn, "
    SELECT b.*, u.full_name, v.room_name, v.space_type
    FROM slot_bookings b
    JOIN users u ON b.user_ID = u.user_ID
    JOIN lab_venues v ON b.venue_ID = v.venue_ID
    ORDER BY b.booking_date DESC, b.start_time DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyFKLab - Lab Venues & Bookings</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include 'navbar.php'; ?>
<div class="container my-4">
    <h4 class="fw-bold mb-1">Lab Venues & Bookings Management</h4>
    <p class="text-muted small mb-4">Monitor laboratory room availability, manage closures, and oversee student slot bookings.</p>

    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-white fw-bold">Laboratory Venues & Workstations</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>ID</th><th>Room / Space Name</th><th>Type</th><th>Capacity</th><th>Status</th><th>Closure Reason</th></tr>
                </thead>
                <tbody>
                    <?php while ($v = mysqli_fetch_assoc($venues)): ?>
                    <tr>
                        <td>#<?php echo (int)$v['venue_ID']; ?></td>
                        <td class="fw-semibold"><?php echo htmlspecialchars($v['room_name']); ?></td>
                        <td><span class="badge bg-secondary"><?php echo htmlspecialchars($v['space_type']); ?></span></td>
                        <td><?php echo (int)$v['capacity']; ?> pax</td>
                        <td><span class="badge <?php echo $v['venue_status'] == 'Open' ? 'bg-success' : 'bg-danger'; ?>"><?php echo htmlspecialchars($v['venue_status']); ?></span></td>
                        <td class="small text-muted"><?php echo htmlspecialchars($v['closure_reason'] ?? '-'); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white fw-bold">All Student Slot Bookings</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>QR Ref</th><th>Student</th><th>Venue</th><th>Date</th><th>Time Slot</th><th>Status</th><th>Check-In / Out</th></tr>
                </thead>
                <tbody>
                    <?php while ($b = mysqli_fetch_assoc($bookings)): ?>
                    <tr>
                        <td><code><?php echo htmlspecialchars($b['booking_qr_code']); ?></code></td>
                        <td><strong><?php echo htmlspecialchars($b['user_ID']); ?></strong> - <?php echo htmlspecialchars($b['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($b['room_name']); ?> <span class="text-muted small">(<?php echo htmlspecialchars($b['space_type']); ?>)</span></td>
                        <td><?php echo htmlspecialchars($b['booking_date']); ?></td>
                        <td><?php echo htmlspecialchars(substr($b['start_time'], 0, 5) . ' - ' . substr($b['end_time'], 0, 5)); ?></td>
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