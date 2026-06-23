<?php
// db.php
// Hardening: Connection configuration
// In a production environment, use a least-privilege user instead of 'root'.
// For the lab environment, we default to the XAMPP default 'root' with empty password.

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'phplogin';

$con = mysqli_connect($db_host, $db_user, $db_pass, $db_name);

if (!$con) {
    // Hardening: Log database connection failure to system error logs, not to client output.
    error_log('Database connection error: ' . mysqli_connect_error());
    die('Koneksi database bermasalah. Silakan hubungi administrator.');
}
?>
