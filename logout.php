<?php
session_start();
$_SESSION = [];
session_unset();
session_destroy();

if (!headers_sent()) {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="refresh" content="0;url=login.php">
    <title>Logging out...</title>
</head>
<body>
    <script>window.location.href = "login.php";</script>
    <p>Logging out... <a href="login.php">Click here if not redirected</a>.</p>
</body>
</html>