<?php
session_start();
require 'db_connect.php';

if (isset($_SESSION['user_ID'])) {
    if ($_SESSION['role'] === 'Student') {
        header("Location: my_penalties.php");
    } else {
        header("Location: penalty_dashboard.php");
    }
    exit();
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = mysqli_real_escape_string($conn, trim($_POST['username'] ?? ''));
    $password = $_POST['password'] ?? '';

    $query = "SELECT * FROM users WHERE username = '$username' OR user_ID = '$username' LIMIT 1";
    $result = mysqli_query($conn, $query);

    if ($result && mysqli_num_rows($result) === 1) {
        $user = mysqli_fetch_assoc($result);
        // Menyokong kedua-dua kata laluan biasa (demo) dan password_hash
        if ($password === $user['password'] || password_verify($password, $user['password'])) {
            $_SESSION['user_ID']   = $user['user_ID'];
            $_SESSION['username']  = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role']      = $user['role'];

            if ($user['role'] === 'Student') {
                header("Location: my_penalties.php");
            } else {
                header("Location: penalty_dashboard.php");
            }
            exit();
        } else {
            $error = "Invalid username or password. Please try again.";
        }
    } else {
        $error = "Invalid username or password. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyFKLab - Sign In</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --umpsa-navy: #0B4F8A;
            --umpsa-teal: #009B9E;
            --umpsa-gold: #F5C518;
        }
        body {
            background: linear-gradient(135deg, #f0f6f9 0%, #e1edf2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }
        .login-card {
            width: 100%;
            max-width: 430px;
            background: #ffffff;
            border-radius: 14px;
            box-shadow: 0 12px 32px rgba(11, 79, 138, 0.12);
            border-top: 5px solid var(--umpsa-navy);
            overflow: hidden;
        }
        .brand-accent-bar {
            height: 3px;
            background: linear-gradient(90deg, var(--umpsa-teal) 0%, var(--umpsa-gold) 50%, var(--umpsa-navy) 100%);
        }
        .logo-wrapper img {
            max-height: 115px;
            width: auto;
            object-fit: contain;
        }
        .system-title {
            color: var(--umpsa-navy);
            font-weight: 800;
            letter-spacing: -0.3px;
        }
        .system-subtitle {
            color: var(--umpsa-teal);
            font-weight: 600;
            font-size: 0.85rem;
        }
        .form-label {
            color: #1e293b;
            font-weight: 600;
            font-size: 0.88rem;
        }
        .form-control {
            background-color: #f8fafc;
            border: 1.5px solid #cbd5e1;
            padding: 0.65rem 0.9rem;
            border-radius: 8px;
            transition: all 0.2s ease;
        }
        .form-control:focus {
            background-color: #ffffff;
            border-color: var(--umpsa-teal);
            box-shadow: 0 0 0 0.2rem rgba(0, 155, 158, 0.18);
        }
        .btn-umpsa {
            background: linear-gradient(90deg, var(--umpsa-navy) 0%, #0d62ab 100%);
            border: none;
            color: #ffffff;
            font-weight: 600;
            padding: 0.7rem;
            border-radius: 8px;
            transition: all 0.2s ease;
        }
        .btn-umpsa:hover {
            background: linear-gradient(90deg, var(--umpsa-teal) 0%, var(--umpsa-navy) 100%);
            color: #ffffff;
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(0, 155, 158, 0.25);
        }
        .card-footer-note {
            background-color: #f8fafc;
            border-top: 1px solid #e2e8f0;
            font-size: 0.78rem;
            color: #64748b;
        }
    </style>
</head>
<body>

<div class="container px-3">
    <div class="login-card mx-auto">
        <div class="brand-accent-bar"></div>
        <div class="p-4 p-sm-5 pb-4">
            <!-- Logo UMPSA Fakulti Komputeran -->
            <div class="text-center logo-wrapper mb-3">
                <img src="umpsa_fk.png" alt="UMPSA Fakulti Komputeran Logo">
            </div>

            <!-- Tajuk Sistem -->
            <div class="text-center mb-4">
                <h4 class="system-title mb-1">MyFKLab</h4>
                <p class="system-subtitle mb-0">Faculty of Computing Lab Management System</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger py-2 small border-0 d-flex align-items-center" role="alert">
                    <i class="bi bi-exclamation-circle-fill me-2"></i>
                    <div><?php echo htmlspecialchars($error); ?></div>
                </div>
            <?php endif; ?>

            <!-- Borang Log Masuk -->
            <form method="POST" autocomplete="off">
                <div class="mb-3">
                    <label for="username" class="form-label">Username / Staff & Student ID</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0 text-muted">
                            <i class="bi bi-person"></i>
                        </span>
                        <input type="text" id="username" name="username" class="form-control border-start-0 ps-1" placeholder="Enter your username or ID" required autofocus>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label">Password</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0 text-muted">
                            <i class="bi bi-lock"></i>
                        </span>
                        <input type="password" id="password" name="password" class="form-control border-start-0 ps-1" placeholder="Enter your password" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-umpsa w-100">
                    Sign In <i class="bi bi-box-arrow-in-right ms-1"></i>
                </button>
            </form>
        </div>

        <div class="card-footer-note text-center py-3">
            &copy; 2026 Universiti Malaysia Pahang Al-Sultan Abdullah &bull; Fakulti Komputeran
        </div>
    </div>
</div>

</body>
</html>