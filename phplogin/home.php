<?php
// home.php
// Hardening: Enforce HTTPS
if (!isset($_SERVER['HTTPS']) || $_SERVER['HTTPS'] !== 'on') {
    header("Location: https://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'], true, 301);
    exit;
}

// Hardening: Configure secure session cookie params
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 1);
ini_set('session.cookie_samesite', 'Strict');

session_start();
require 'db.php';

// Hardening: Access control check
if (!isset($_SESSION['account_loggedin']) || $_SESSION['account_loggedin'] !== true) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Home - Dashboard</title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            background-color: #1a1d24;
            margin: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            color: #e0e0e0;
        }
        .page-container {
            background: #252930;
            padding: 30px 40px;
            border-radius: 8px;
            border: 1px solid #3a3f48;
            border-top: 3px solid #2c5282;
            width: 100%;
            max-width: 500px;
            box-sizing: border-box;
            text-align: center;
        }
        h2 {
            color: #ffffff;
            margin-top: 0;
        }
        .menu {
            margin: 25px 0;
        }
        a {
            color: #63b3ed;
            text-decoration: none;
            font-weight: bold;
        }
        a:hover {
            text-decoration: underline;
        }
        .logout-btn {
            display: inline-block;
            margin-top: 15px;
            color: #fc8181;
        }
    </style>
</head>
<body>
<div class="page-container">
    <!-- Hardening: Mitigate XSS using htmlspecialchars() on user-controlled session variables -->
    <h2>Selamat datang, <?php echo htmlspecialchars($_SESSION['account_name'], ENT_QUOTES, 'UTF-8'); ?>!</h2>
    <div class="menu">
        <p><a href="profile.php?id=<?php echo urlencode($_SESSION['account_id']); ?>">Lihat Profil Saya</a></p>
        <p><a href="logout.php" class="logout-btn">Logout</a></p>
    </div>
</div>
</body>
</html>
