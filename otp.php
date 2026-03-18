<?php
require_once 'functions.php';

// If already fully logged in
if (isLoggedIn()) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: dashboard_Admin.php');
    } else {
        header('Location: dashboard_User.php');
    }
    exit;
}

// Check if we have temporary session variables for OTP
if (!isset($_SESSION['temp_user_id'])) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $entered_otp = implode('', $_POST['otp'] ?? []);
    
    if (isset($_SESSION['otp']) && $entered_otp === $_SESSION['otp']) {
        // Check if OTP is expired (e.g., 5 minutes)
        if (time() - $_SESSION['otp_time'] > 300) {
            setFlashMessage('OTP has expired. Please log in again.', 'error');
            unset($_SESSION['temp_user_id']);
            unset($_SESSION['otp']);
            header('Location: index.php');
            exit;
        }

        // OTP is correct
        $_SESSION['user_id'] = $_SESSION['temp_user_id'];
        $_SESSION['username'] = $_SESSION['temp_username'];
        $_SESSION['email'] = $_SESSION['temp_email'];
        $_SESSION['role'] = $_SESSION['temp_role'];
        $_SESSION['last_activity'] = time();

        $accountType = $_SESSION['temp_role'];
        logActivity($_SESSION['temp_user_id'], $accountType, 'login');

        // Cleanup temp session
        unset($_SESSION['temp_user_id']);
        unset($_SESSION['temp_username']);
        unset($_SESSION['temp_email']);
        unset($_SESSION['temp_role']);
        unset($_SESSION['otp']);
        unset($_SESSION['otp_time']);

        setFlashMessage('Login successful! Welcome back, ' . $_SESSION['username'] . '!', 'success');

        $redirect = ($accountType === 'admin') ? 'dashboard_Admin.php' : 'dashboard_User.php';
        header("Location: $redirect");
        exit;
    } else {
        setFlashMessage('Invalid OTP code. Please try again.', 'error');
    }
}

if (isset($_GET['resend'])) {
    $otp = sprintf('%06d', mt_rand(1, 999999));
    $_SESSION['otp'] = $otp;
    $_SESSION['otp_time'] = time();
    $otpMessage = date('Y-m-d H:i:s') . " - [RESEND] OTP for " . $_SESSION['temp_username'] . " (" . $_SESSION['temp_email'] . "): " . $otp . PHP_EOL;
    file_put_contents('otp.txt', $otpMessage, FILE_APPEND);
    setFlashMessage('A new authentication code has been sent.', 'success');
    header('Location: otp.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Two-Factor Authentication</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .auth-card {
            width: 100%;
        }
    </style>
</head>
<body>
    <div class="container">
        <form method="POST" action="">
            <div class="auth-card">
                <h2>Authentication Required</h2>
                <p>We've sent a 6-digit code to your email.</p>
                <div class="security-info">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                    <span>Secure connection</span>
                </div>

                <?php if (isset($_SESSION['message'])): ?>
                    <div class="message <?= $_SESSION['message_type'] ?>">
                        <?= htmlspecialchars($_SESSION['message']) ?>
                    </div>
                    <?php if($_SESSION['message_type'] === 'success'): ?>
                    <script>
                        setTimeout(() => {
                            document.querySelector('.message.success').style.display = 'none';
                        }, 5000);
                    </script>
                    <?php endif; ?>
                    <?php unset($_SESSION['message']); unset($_SESSION['message_type']); ?>
                <?php endif; ?>

                <div class="otp-inputs">
                    <input type="text" name="otp[]" class="otp-box" maxlength="1" pattern="[0-9]" inputmode="numeric" required autofocus>
                    <input type="text" name="otp[]" class="otp-box" maxlength="1" pattern="[0-9]" inputmode="numeric" required>
                    <input type="text" name="otp[]" class="otp-box" maxlength="1" pattern="[0-9]" inputmode="numeric" required>
                    <input type="text" name="otp[]" class="otp-box" maxlength="1" pattern="[0-9]" inputmode="numeric" required>
                    <input type="text" name="otp[]" class="otp-box" maxlength="1" pattern="[0-9]" inputmode="numeric" required>
                    <input type="text" name="otp[]" class="otp-box" maxlength="1" pattern="[0-9]" inputmode="numeric" required>
                </div>

                <button type="submit" class="verify-btn">Verify Identity</button>

                <div class="auth-footer">
                    <a href="logout.php">Cancel</a>
                    <span class="divider">•</span>
                    <a href="otp.php?resend=1">Resend Code</a>
                </div>
            </div>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const inputs = document.querySelectorAll('.otp-box');

            inputs.forEach((input, index) => {
                input.addEventListener('input', (e) => {
                    if (e.target.value.length === 1 && index < inputs.length - 1) {
                        inputs[index + 1].focus();
                    }
                });

                input.addEventListener('keydown', (e) => {
                    if (e.key === 'Backspace' && !e.target.value && index > 0) {
                        inputs[index - 1].focus();
                    }
                });
                
                // Allow pasting
                input.addEventListener('paste', (e) => {
                    e.preventDefault();
                    const pastedData = e.clipboardData.getData('text').slice(0, 6).replace(/[^0-9]/g, '');
                    for (let i = 0; i < pastedData.length; i++) {
                        if (inputs[i]) {
                            inputs[i].value = pastedData[i];
                            if (i < inputs.length - 1) {
                                inputs[i + 1].focus();
                            }
                        }
                    }
                });
            });
        });
    </script>
</body>
</html>
