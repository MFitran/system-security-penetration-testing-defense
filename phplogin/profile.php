<?php
// profile.php
// Hardening: Enforce HTTPS
if (!isset($_SERVER['HTTPS']) || $_SERVER['HTTPS'] !== 'on') {
    header("Location: https://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'], true, 301);
    exit;
}

// Hardening: Configure secure session cookie parameters
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 1);
ini_set('session.cookie_samesite', 'Strict');

require 'db.php';
session_start();

// Hardening: Access control check
if (!isset($_SESSION['account_loggedin']) || $_SESSION['account_loggedin'] !== true) {
    header('Location: index.php');
    exit;
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Hardening: Access control check (ID Harvesting prevention / Horizontal Privilege Escalation prevention)
// Ensure user can only request and see their own profile ID
if ($id !== intval($_SESSION['account_id'])) {
    header('Location: home.php');
    exit;
}

// Hardening: Prepared Statement to prevent SQL Injection
$sql = "SELECT fullname, email FROM accounts WHERE id = ?";
$stmt = mysqli_prepare($con, $sql);

if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);
} else {
    error_log("Database Statement Preparation Error in Profile: " . mysqli_error($con));
    die('Gagal memuat data profil.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Profil - Detail</title>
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
        .profile-container {
            background: #252930;
            padding: 30px 40px;
            border-radius: 8px;
            border: 1px solid #3a3f48;
            border-top: 3px solid #2c5282;
            width: 100%;
            max-width: 450px;
            box-sizing: border-box;
        }
        h2 {
            margin-top: 0;
            color: #ffffff;
            text-align: center;
            border-bottom: 1px solid #3a3f48;
            padding-bottom: 15px;
        }
        .profile-info {
            margin: 20px 0;
        }
        .info-label {
            font-size: 13px;
            color: #8c96a3;
            margin-bottom: 2px;
        }
        .info-value {
            font-size: 16px;
            color: #ffffff;
            margin-bottom: 15px;
            word-wrap: break-word;
        }
        .actions {
            text-align: center;
            margin-top: 25px;
        }
        a {
            color: #63b3ed;
            text-decoration: none;
            font-weight: bold;
        }
        a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
<div class="profile-container">
    <h2>Profil Pengguna</h2>
    <div class="profile-info">
        <div class="info-label">Nama Lengkap</div>
        <!-- Hardening: HTML output encoding via htmlspecialchars() to prevent Stored XSS -->
        <div class="info-value"><?php echo htmlspecialchars($row['fullname'] ?? '', ENT_QUOTES, 'UTF-8'); ?></div>
        
        <div class="info-label">Email</div>
        <!-- Hardening: HTML output encoding via htmlspecialchars() to prevent Stored XSS -->
        <div class="info-value"><?php echo htmlspecialchars($row['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?></div>
    </div>
    <div class="actions">
        <p><a href="home.php">Kembali ke Dashboard</a></p>
    </div>
</div>
</body>
</html>
