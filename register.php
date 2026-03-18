<?php
require_once 'functions.php';

// Redirect if already logged in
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

    $username = sanitizeInput($_POST['username']);
    $email    = sanitizeInput($_POST['email']);
    $password = $_POST['password'];
    $confirm  = $_POST['confirm_password'];
    $accountType = $_POST['account_type'] ?? 'user'; // 'user' or 'admin'

    // Basic validation
    $errors = [];
    if (empty($username) || strlen($username) < 3) {
        $errors[] = 'Username must be at least 3 characters.';
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $errors[] = 'Username can only contain letters, numbers, and underscores.';
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email address.';
    } elseif (!preg_match('/@ntc\.edu\.ph$/', $email)) {
        $errors[] = 'Only @ntc.edu.ph email addresses are allowed for registration.';
    }
    
    if (strlen($password) < 28) {
        $errors[] = 'Password must be at least 28 characters.';
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^a-zA-Z\d])/', $password)) {
        $errors[] = 'Password must contain at least one uppercase letter, one lowercase letter, one number, and one special character.';
    }
    
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        // Step 1: Decide which table to use
        $table = ($accountType === 'admin') ? 'admins' : 'users';

        // Step 2: Check if username or email already exists in that specific table
        $stmt = $pdo->prepare("SELECT id FROM $table WHERE username = ?");
        if ($stmt->execute([$username]) && $stmt->fetch()) {
            $errors[] = 'This username is already taken.';
        }
        
        $stmt = $pdo->prepare("SELECT id FROM $table WHERE email = ?");
        if ($stmt->execute([$email]) && $stmt->fetch()) {
            $errors[] = 'This email address is already registered.';
        } else {
            // Step 3: Hash password and insert into the chosen table
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO $table (username, email, password) VALUES (?, ?, ?)");
            
            if ($stmt->execute([$username, $email, $hashed])) {
                logActivity($pdo->lastInsertId(), $accountType, 'registration');
                setFlashMessage(ucfirst($accountType) . ' registration successful! You can now log in.', 'success');
                header('Location: index.php');
                exit;
            } else {
                $errors[] = 'Registration failed. Please try again.';
            }
        }
    }

    // If errors, store them in session to display in pop-up
    if (!empty($errors)) {
        $_SESSION['message'] = implode('<br>', $errors);
        $_SESSION['message_type'] = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register - Secure System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h2>Register</h2>
        <form method="post" action="">
            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
            
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" name="username" id="username" required 
                       pattern="[a-zA-Z0-9_]+" title="Letters, numbers, and underscores only">
                <small>Only letters, numbers, and underscores allowed</small>
            </div>
            
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" name="email" id="email" required>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" name="password" id="password" required 
                       pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^a-zA-Z\d]).{28,}" 
                       title="Must contain at least one uppercase, one lowercase, one number, one special character, and be 28+ characters">
                <small>At least 28 characters with uppercase, lowercase, number, and special character</small>
            </div>
            
            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" name="confirm_password" id="confirm_password" required>
            </div>

            <div class="form-group">
                <label for="account_type">Register As</label>
                <select name="account_type" id="account_type" required>
                    <option value="user">Standard User</option>
                    <option value="admin">Administrator</option>
                </select>
            </div>
            
            <button type="submit">Register</button>
        </form>
        <p>Already have an account? <a href="index.php">Login</a></p>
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
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const usernameInput = document.getElementById('username');
        const emailInput = document.getElementById('email');
        const passwordInput = document.getElementById('password');
        const confirmPasswordInput = document.getElementById('confirm_password');
        const accountTypeSelect = document.getElementById('account_type');
        
        // Create helper text elements if they don't exist
        function createHelperText(input, id) {
            let helper = document.getElementById(id);
            if (!helper) {
                helper = document.createElement('small');
                helper.id = id;
                input.parentNode.appendChild(helper);
            }
            return helper;
        }
        
        const usernameHelper = createHelperText(usernameInput, 'username-helper');
        const emailHelper = createHelperText(emailInput, 'email-helper');
        const passwordHelper = createHelperText(passwordInput, 'password-helper');
        const confirmHelper = createHelperText(confirmPasswordInput, 'confirm-helper');
        
        // Initially hide helper texts
        usernameHelper.style.display = 'none';
        emailHelper.style.display = 'none';
        passwordHelper.style.display = 'none';
        confirmHelper.style.display = 'none';

        function checkExists(type, value, accountType) {
            if (!value) return;
            
            const helper = type === 'username' ? usernameHelper : emailHelper;
            
            fetch('check_user.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `type=${encodeURIComponent(type)}&value=${encodeURIComponent(value)}&account_type=${encodeURIComponent(accountType)}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.exists) {
                    helper.textContent = type === 'username' ? 
                        '❌ This username is already taken.' : 
                        '❌ This email address is already registered.';
                    helper.className = 'error-hint';
                    helper.style.display = 'block';
                } else {
                    helper.textContent = type === 'username' ? 
                        '✅ Username is available' : 
                        '✅ Email is available';
                    helper.className = 'success-hint';
                    helper.style.display = 'block';
                }
            })
            .catch(error => console.error('Error:', error));
        }

        function validatePassword() {
            const password = passwordInput.value;
            const confirm = confirmPasswordInput.value;
            
            // Password strength validation
            if (password.length > 0) {
                const hasUpperCase = /[A-Z]/.test(password);
                const hasLowerCase = /[a-z]/.test(password);
                const hasNumbers = /\d/.test(password);
                const hasSpecial = /[^a-zA-Z\d]/.test(password);
                const isValidLength = password.length >= 28;
                
                if (!isValidLength || !hasUpperCase || !hasLowerCase || !hasNumbers || !hasSpecial) {
                    passwordHelper.textContent = '❌ Password must be at least 28 characters with uppercase, lowercase, number, and special character';
                    passwordHelper.className = 'error-hint';
                    passwordHelper.style.display = 'block';
                } else {
                    passwordHelper.textContent = '✅ Password strength is good';
                    passwordHelper.className = 'success-hint';
                    passwordHelper.style.display = 'block';
                }
            } else {
                passwordHelper.style.display = 'none';
            }
            
            // Confirm password validation
            if (confirm.length > 0) {
                if (password !== confirm) {
                    confirmHelper.textContent = '❌ Passwords do not match';
                    confirmHelper.className = 'error-hint';
                    confirmHelper.style.display = 'block';
                } else {
                    confirmHelper.textContent = '✅ Passwords match';
                    confirmHelper.className = 'success-hint';
                    confirmHelper.style.display = 'block';
                }
            } else {
                confirmHelper.style.display = 'none';
            }
        }

        // Username validation on blur
        usernameInput.addEventListener('blur', function() {
            const accountType = accountTypeSelect.value;
            if (this.value.length >= 3) {
                checkExists('username', this.value, accountType);
            } else if (this.value.length > 0) {
                usernameHelper.textContent = '❌ Username must be at least 3 characters';
                usernameHelper.className = 'error-hint';
                usernameHelper.style.display = 'block';
            } else {
                usernameHelper.style.display = 'none';
            }
        });

        // Email validation on blur
        emailInput.addEventListener('blur', function() {
            const accountType = accountTypeSelect.value;
            const email = this.value;
            const emailPattern = /@ntc\.edu\.ph$/;
            
            if (email.length > 0) {
                if (!filter_var(email, FILTER_VALIDATE_EMAIL)) {
                    emailHelper.textContent = '❌ Invalid email address';
                    emailHelper.className = 'error-hint';
                    emailHelper.style.display = 'block';
                } else if (!emailPattern.test(email)) {
                    emailHelper.textContent = '❌ Only @ntc.edu.ph email addresses are allowed';
                    emailHelper.className = 'error-hint';
                    emailHelper.style.display = 'block';
                } else {
                    checkExists('email', email, accountType);
                }
            } else {
                emailHelper.style.display = 'none';
            }
        });

        // Password validation on input
        passwordInput.addEventListener('input', validatePassword);
        confirmPasswordInput.addEventListener('input', validatePassword);

        // Re-check when account type changes
        accountTypeSelect.addEventListener('change', function() {
            if (usernameInput.value) {
                checkExists('username', usernameInput.value, this.value);
            }
            if (emailInput.value) {
                checkExists('email', emailInput.value, this.value);
            }
        });
        
        // Helper function for email validation (PHP's filter_var equivalent in JS)
        function filter_var(email, type) {
            if (type === FILTER_VALIDATE_EMAIL) {
                const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                return re.test(email);
            }
            return false;
        }
        
        // Define constant
        const FILTER_VALIDATE_EMAIL = 274;
    });
    </script>
</body>
</html>