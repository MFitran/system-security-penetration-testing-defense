<?php
// logout.php
session_start();

// Hardening: Clear all session variables
$_SESSION = array();

// Hardening: Destroy the session cookie if present
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Hardening: Destroy the session on server
session_destroy();

// Hardening: Redirect and terminate execution
header('Location: index.php');
exit;
?>
