<?php
// register.php
// Hardening: Enforce HTTPS & HSTS
if (!isset($_SERVER['HTTPS']) || $_SERVER['HTTPS'] !== 'on') {
    header("Location: https://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'], true, 301);
    exit;
}
header("Strict-Transport-Security: max-age=31536000; includeSubDomains");

// Hardening: Set secure session cookie parameters
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 1);
ini_set('session.cookie_samesite', 'Strict');

require 'db.php';
session_start();

$registration_messages = [];

// Hardening: Generate CSRF token for register form
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Hardening: Verify CSRF Token
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $registration_messages[] = ['type' => 'error', 'text' => 'Token CSRF tidak valid.'];
    } else {
        $user = trim($_POST['username'] ?? '');
        $pass = $_POST['password'] ?? '';
        $fullname = trim($_POST['fullname'] ?? '');
        $email = trim($_POST['email'] ?? '');

        // Hardening: Buffer Overflow prevention / Input validation
        if (strlen($user) < 3 || strlen($user) > 50) {
            $registration_messages[] = ['type' => 'error', 'text' => 'Username minimal 3 karakter dan maksimal 50 karakter.'];
        }
        // Hardening: Input validation / XSS prevention in username
        elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $user)) {
            $registration_messages[] = ['type' => 'error', 'text' => 'Username hanya boleh mengandung huruf, angka, dan garis bawah.'];
        }
        elseif (strlen($pass) < 8) {
            $registration_messages[] = ['type' => 'error', 'text' => 'Password minimal harus 8 karakter.'];
        }
        elseif (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $registration_messages[] = ['type' => 'error', 'text' => 'Format email tidak valid.'];
        }
        else {
            // Hardening: Check if username is already taken using Prepared Statements
            $check_stmt = mysqli_prepare($con, "SELECT id FROM accounts WHERE username = ?");
            mysqli_stmt_bind_param($check_stmt, "s", $user);
            mysqli_stmt_execute($check_stmt);
            mysqli_stmt_store_result($check_stmt);
            
            if (mysqli_stmt_num_rows($check_stmt) > 0) {
                $registration_messages[] = ['type' => 'error', 'text' => 'Username sudah digunakan.'];
                mysqli_stmt_close($check_stmt);
            } else {
                mysqli_stmt_close($check_stmt);

                // Hardening: Salting & Hashing techniques
                // Generate a cryptographically secure random salt
                $salt = bin2hex(random_bytes(16));
                
                // Concat password and salt, then hash using HMAC-SHA256
                $hashed_password = hash_hmac('sha256', $pass . $salt, 'secret');

                // Hardening: Store credentials securely using Prepared Statements
                $sql_insert = "INSERT INTO accounts (username, password, email, fullname, pass_salt) VALUES (?, ?, ?, ?, ?)";
                $stmt_insert = mysqli_prepare($con, $sql_insert);
                
                if ($stmt_insert) {
                    mysqli_stmt_bind_param($stmt_insert, "sssss", $user, $hashed_password, $email, $fullname, $salt);
                    
                    if (mysqli_stmt_execute($stmt_insert)) {
                        $_SESSION['registration_success'] = 'Registrasi berhasil! Silakan login.';
                        header('Location: index.php');
                        exit;
                    } else {
                        // Hardening: Secure Logging (don't output MySQL error directly)
                        error_log("Database Error in Register: " . mysqli_stmt_error($stmt_insert));
                        $registration_messages[] = ['type' => 'error', 'text' => 'Terjadi masalah pada database. Silakan coba lagi.'];
                    }
                    mysqli_stmt_close($stmt_insert);
                } else {
                    error_log("Database Statement Preparation Error in Register: " . mysqli_error($con));
                    $registration_messages[] = ['type' => 'error', 'text' => 'Gagal memproses pendaftaran.'];
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Register - Lightweight Dark Theme</title>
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
            padding: 20px;
            box-sizing: border-box;
        }
        .form-container {
            background: #252930;
            padding: 30px 40px;
            border-radius: 8px;
            border: 1px solid #3a3f48;
            width: 100%;
            max-width: 380px;
            box-sizing: border-box;
        }
        h2 {
            margin-top: 0;
            margin-bottom: 20px;
            text-align: center;
            color: #ffffff;
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-size: 14px;
            color: #b0b5bc;
        }
        input[type="text"], input[type="password"], input[type="email"] {
            width: 100%;
            padding: 10px;
            border-radius: 4px;
            border: 1px solid #4f5662;
            background-color: #1a1d24;
            color: #ffffff;
            box-sizing: border-box;
        }
        input[type="text"]:focus, input[type="password"]:focus, input[type="email"]:focus {
            border-color: #2c5282;
            outline: none;
        }
        button {
            width: 100%;
            padding: 10px;
            border: none;
            border-radius: 4px;
            background-color: #2c5282;
            color: #ffffff;
            font-weight: bold;
            cursor: pointer;
            transition: background-color 0.2s;
            margin-top: 10px;
        }
        button:hover {
            background-color: #2b6cb0;
        }
        p {
            margin-top: 20px;
            text-align: center;
            font-size: 14px;
            color: #b0b5bc;
        }
        a {
            color: #63b3ed;
            text-decoration: none;
        }
        a:hover {
            text-decoration: underline;
        }
        .message-box {
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 15px;
            font-size: 14px;
        }
        .message-box.error {
            background-color: rgba(252, 129, 129, 0.2);
            border: 1px solid #fc8181;
            color: #fc8181;
        }
    </style>
</head>
<body>
<div class="form-container">
    <h2>Register</h2>
    <?php foreach ($registration_messages as $msg): ?>
        <div class="message-box <?php echo $msg['type']; ?>">
            <?php echo htmlspecialchars($msg['text']); ?>
        </div>
    <?php endforeach; ?>
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
        <div class="form-group">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" placeholder="Buat username" required autocomplete="off">
        </div>
        <div class="form-group">
            <label for="fullname">Nama Lengkap</label>
            <input type="text" id="fullname" name="fullname" placeholder="Masukkan nama lengkap">
        </div>
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" placeholder="Masukkan email">
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="Buat password" required>
        </div>
        <button type="submit">Register</button>
    </form>
    <p>Sudah punya akun? <a href="index.php">Login di sini</a></p>
</div>
</body>
</html>
