<?php
require_once 'functions.php';
requireRole('user');

// Get user data
$userId = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT username, email, created_at FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>User Dashboard</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .dashboard-stats {
            margin: 20px 0;
            padding: 15px;
            background: #f9f9f9;
            border-radius: 5px;
        }
        .stat-item {
            margin: 10px 0;
            padding: 10px;
            border-bottom: 1px solid #eee;
        }
        .stat-label {
            font-weight: bold;
            color: #555;
        }
        .stat-value {
            float: right;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Welcome, <?= htmlspecialchars($_SESSION['username']) ?>!</h2>
        <p>This is your personal dashboard.</p>
        
        <div class="dashboard-stats">
            <h3>Your Profile Information</h3>
            <div class="stat-item">
                <span class="stat-label">Username:</span>
                <span class="stat-value"><?= htmlspecialchars($user['username']) ?></span>
            </div>
            <div class="stat-item">
                <span class="stat-label">Email:</span>
                <span class="stat-value"><?= htmlspecialchars($user['email']) ?></span>
            </div>
            <div class="stat-item">
                <span class="stat-label">Member Since:</span>
                <span class="stat-value"><?= date('F j, Y', strtotime($user['created_at'])) ?></span>
            </div>
            <div class="stat-item">
                <span class="stat-label">Role:</span>
                <span class="stat-value">Standard User</span>
            </div>
        </div>
        
        <div class="dashboard-actions">
            <h3>Quick Actions</h3>
            <ul>

            </ul>
        </div>
        
        <a href="logout.php" class="logout-btn">Logout</a>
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