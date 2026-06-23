<?php
// authenticate.php
// Hardening: Enforce HTTPS
if (!isset($_SERVER['HTTPS']) || $_SERVER['HTTPS'] !== 'on') {
    header("Location: https://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'], true, 301);
    exit;
}

// Hardening: Secure session cookie attributes
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 1);
ini_set('session.cookie_samesite', 'Strict');

session_start();
require 'db.php';

// Hardening: CSRF Verification
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['login_error'] = 'Metode request tidak didukung.';
    header('Location: index.php');
    exit;
}

if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
    $_SESSION['login_error'] = 'Token CSRF tidak valid.';
    header('Location: index.php');
    exit;
}

// Hardening: Brute-Force limit (Max 5 attempts, lockout for 30 seconds)
if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
    $_SESSION['last_attempt_time'] = time();
}

if ($_SESSION['login_attempts'] >= 5) {
    $time_left = 30 - (time() - $_SESSION['last_attempt_time']);
    if ($time_left > 0) {
        $_SESSION['login_error'] = "Terlalu banyak percobaan login. Silakan tunggu " . $time_left . " detik.";
        header('Location: index.php');
        exit;
    } else {
        // Reset limit after lock time passes
        $_SESSION['login_attempts'] = 0;
    }
}

$_SESSION['last_attempt_time'] = time();
$user = trim($_POST['username'] ?? '');
$pass = $_POST['password'] ?? '';

if (empty($user) || empty($pass)) {
    $_SESSION['login_attempts']++;
    $_SESSION['login_error'] = 'Username dan password wajib diisi.';
    header('Location: index.php');
    exit;
}

// Hardening: Prevent SQL Injection using Prepared Statement
// Select the hashed password and the account's password salt
$sql = "SELECT id, password, pass_salt FROM accounts WHERE username = ?";
$stmt = mysqli_prepare($con, $sql);

if ($stmt) {
    mysqli_stmt_bind_param($stmt, "s", $user);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    
    if ($row = mysqli_fetch_assoc($res)) {
        $db_hash = $row['password'];
        $db_salt = $row['pass_salt'];

        // Hardening: Reconstruct salt/hash and verify safely
        // Concat input password and stored salt, then hash using HMAC-SHA256
        $check_hash = hash_hmac('sha256', $pass . $db_salt, 'secret');

        // Compare safely to avoid timing attacks
        if (hash_equals($db_hash, $check_hash)) {
            // Hardening: Reset login attempts on success
            $_SESSION['login_attempts'] = 0;

            // Hardening: Mitigate Session Fixation by regenerating session ID
            session_regenerate_id(true);

            $_SESSION['account_loggedin'] = true;
            $_SESSION['account_id'] = $row['id'];
            $_SESSION['account_name'] = $user;

            header('Location: home.php');
            mysqli_stmt_close($stmt);
            exit;
        }
    }
    
    mysqli_stmt_close($stmt);
} else {
    // Hardening: Secure error logging
    error_log("Database Statement Preparation Error in Authenticate: " . mysqli_error($con));
}

// Login failed
$_SESSION['login_attempts']++;
$_SESSION['login_error'] = 'Username / password salah.';
header('Location: index.php');
exit;
?>
