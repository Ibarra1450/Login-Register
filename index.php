<?php
require_once 'functions.php';

// Check if already logged in
if (isLoggedIn()) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: dashboard_Admin.php');
    } else {
        header('Location: dashboard_User.php');
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRFToken($_POST['csrf_token'] ?? '');

    $email = sanitizeInput($_POST['email']);
    $password = $_POST['password'];
    $accountType = $_POST['account_type'] ?? 'user'; 

    $loginError = null;

    if (empty($email) || empty($password)) {
        $loginError = 'Please fill in all fields.';
    } elseif (empty($accountType)) {
        $loginError = 'Please select an account type.';
    } else {
        $table = ($accountType === 'admin') ? 'admins' : 'users';
        $account = getUserByEmail($email, $table);

        if (!$account) {
            $loginError = "No account found with that email for " . ucfirst($accountType);
        } elseif (!password_verify($password, $account['password'])) {
            $loginError = "Incorrect password for " . ucfirst($accountType);
        } else {
            // Initiate OTP authentication
            $_SESSION['temp_user_id'] = $account['id'];
            $_SESSION['temp_username'] = $account['username'];
            $_SESSION['temp_email'] = $account['email'];
            $_SESSION['temp_role'] = $accountType;
            
            // Generate 6-digit OTP
            $otp = sprintf('%06d', mt_rand(1, 999999));
            $_SESSION['otp'] = $otp;
            $_SESSION['otp_time'] = time();
            
            // Save OTP to otp.txt instead of showing it on screen
            $otpMessage = date('Y-m-d H:i:s') . " - OTP for " . $account['username'] . " (" . $account['email'] . "): " . $otp . PHP_EOL;
            file_put_contents('otp.txt', $otpMessage, FILE_APPEND);
            
            header("Location: otp.php");
            exit;
        }
    }

    if ($loginError) {
        setFlashMessage($loginError, 'error');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login - Secure System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h2>Login</h2>
        
        <?php if (isset($_SESSION['message']) && $_SESSION['message_type'] === 'error'): ?>
        <div class="error-message">
            <?= $_SESSION['message'] ?>
        </div>
        <?php endif; ?>
        
        <form method="post" action="">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
            
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" name="email" id="email" required autofocus>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" name="password" id="password" required>
            </div>
            
            <div class="form-group">
                <label for="account_type">Login As</label>
                <select name="account_type" id="account_type" required>
                    <option value="user">Standard User</option>
                    <option value="admin">Administrator</option>
                </select>
            </div>

            <button type="submit">Login</button>
        </form>
        <p>Don't have an account? <a href="register.php">Register</a></p>
    </div>

    <div id="chocolateBar" class="chocolate-bar hidden"></div>
    <?php if (isset($_SESSION['message'])): ?>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        showChocolateBar(<?= json_encode($_SESSION['message']) ?>, <?= json_encode($_SESSION['message_type'] ?? 'success') ?>);
    });
    </script>
    <?php unset($_SESSION['message']); unset($_SESSION['message_type']); ?>
    <?php endif; ?>
    <script src="main.js"></script>
</body>
</html>