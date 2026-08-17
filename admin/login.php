<?php
/**
 * Lubcan Technologies - Admin Login
 */
require_once __DIR__ . '/../config/functions.php';

// If already logged in, redirect to dashboard
if (isAdminLoggedIn()) {
    header('Location: index.php');
    exit;
}

$errorMessage = '';
$infoMessage = sanitizeInput($_GET['msg'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim(sanitizeInput($_POST['username'] ?? ''));
    $password = trim($_POST['password'] ?? '');

    if (!empty($username) && !empty($password)) {
        $db = getDBConnection();
        $stmt = $db->prepare("SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            // Password verified successfully!
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_user_id'] = $user['id'];
            $_SESSION['admin_username'] = $user['username'];
            $_SESSION['admin_full_name'] = $user['full_name'];
            $_SESSION['admin_role'] = $user['role'];

            header('Location: index.php');
            exit;
        } else {
            $errorMessage = "Invalid username/email or password.";
        }
    } else {
        $errorMessage = "Please provide both username and password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | Lubcan Technologies</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="login-container">

<div class="login-card">
    <div class="login-logo">
        <div class="logo-icon"><i class="bi bi-cpu-fill"></i></div>
        <h2>Lubcan Technologies</h2>
        <p>Admin Portal & Inventory Management</p>
    </div>

    <?php if (!empty($errorMessage)): ?>
        <div class="admin-alert admin-alert-danger">
            <i class="bi bi-exclamation-octagon-fill"></i> <?= htmlspecialchars($errorMessage) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($infoMessage)): ?>
        <div class="admin-alert admin-alert-info">
            <i class="bi bi-info-circle-fill"></i> <?= htmlspecialchars($infoMessage) ?>
        </div>
    <?php endif; ?>

    <form action="login.php" method="POST">
        <div class="form-group" style="margin-bottom: 16px;">
            <label class="form-label">Username or Email</label>
            <div style="position: relative;">
                <input type="text" name="username" class="form-control" placeholder="Enter username (e.g. admin)" required autofocus value="<?= htmlspecialchars($_POST['username'] ?? 'admin') ?>">
            </div>
        </div>

        <div class="form-group" style="margin-bottom: 20px;">
            <label class="form-label">Password</label>
            <div style="position: relative;">
                <input type="password" name="password" class="form-control" placeholder="Enter password" required value="admin123">
            </div>
        </div>

        <button type="submit" class="btn-admin btn-admin-primary" style="width: 100%; padding: 12px; font-size: 15px; justify-content: center; border-radius: 8px;">
            <i class="bi bi-shield-lock-fill"></i> Sign In to Admin Panel
        </button>
    </form>

    <div style="margin-top: 24px; padding: 14px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 12.5px; color: #475569;">
        <div style="font-weight: 700; color: #0f172a; margin-bottom: 4px;"><i class="bi bi-key-fill text-warning me-1"></i> Default Admin Credentials:</div>
        <div>Username: <strong>admin</strong></div>
        <div>Password: <strong>admin123</strong></div>
        <div style="margin-top: 4px; font-size: 11px; color: #64748b;">(Passwords are securely hashed in the MySQL database using PHP <code>password_hash</code>).</div>
    </div>

    <div style="text-align: center; margin-top: 20px;">
        <a href="../index.php" style="color: #64748b; font-size: 13px; font-weight: 500;">
            <i class="bi bi-arrow-left"></i> Return to Public Storefront
        </a>
    </div>
</div>

</body>
</html>
