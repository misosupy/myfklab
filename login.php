<?php
session_start();
require 'db_connect.php';

if (isset($_SESSION['user_ID']) && isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'Student') {
        header("Location: student_profile.php");
    } else {
        header("Location: admin_users.php");
    }
    exit();
}

$error = "";
if (isset($_GET['timeout'])) {
    $error = "Your session has expired due to inactivity. Please sign in again.";
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $stmt = mysqli_prepare($conn, "SELECT user_ID, username, password_hash, full_name, role, account_status FROM users WHERE username = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($row = mysqli_fetch_assoc($result)) {
        if ($row['account_status'] !== 'Verified') {
            $error = "Akaun anda masih berstatus Pending pengesahan.";
        } elseif (password_verify($password, $row['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_ID']       = $row['user_ID'];
            $_SESSION['username']      = $row['username'];
            $_SESSION['full_name']     = $row['full_name'];
            $_SESSION['role']          = $row['role'];
            $_SESSION['last_activity'] = time();

            if ($row['role'] === 'Student') {
                header("Location: student_profile.php");
            } else {
                header("Location: admin_users.php");
            }
            exit();
        } else {
            $error = "Kata laluan tidak sah.";
        }
    } else {
        $error = "Nama pengguna tidak dijumpai.";
    }
    mysqli_stmt_close($stmt);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyFKLab - Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-light login-page">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow-sm border-0 rounded-4">
                <div class="card-body p-4">
                    <div class="text-center mb-4">
                        <h3 class="fw-bold text-primary">MyFKLab</h3>
                        <p class="text-muted small">Faculty of Computing Lab Management System</p>
                    </div>

                    <?php if ($error): ?>
                        <div class="alert alert-danger py-2 small"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Username</label>
                            <input type="text" name="username" class="form-control" placeholder="e.g. siti_staff / ahmad_ali" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Password</label>
                            <input type="password" name="password" class="form-control" placeholder="Enter password" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 fw-semibold">Sign In</button>
                    </form>

                    <div class="mt-3 p-2 bg-light rounded small text-muted">
                        <strong>Demo Accounts (Password: <code>password</code>)</strong><br>
                        Staff: <code>siti_staff</code> | Admin: <code>admin_fk</code><br>
                        Student: <code>ahmad_ali</code>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>