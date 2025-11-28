<?php

/**
 * Admin Login Page
 * School Event Calendar CMS
 */

require_once '../includes/config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}

$error = '';
$success = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $username = sanitizeInput($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($password)) {
            $error = 'Please enter both username and password.';
        } else {
            try {
                // Check login attempts (basic rate limiting)
                $ip = $_SERVER['REMOTE_ADDR'];
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) as attempts 
                    FROM admin_sessions 
                    WHERE ip_address = ? AND created_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)
                ");
                $stmt->execute([$ip]);
                $attempts = $stmt->fetch()['attempts'];

                if ($attempts >= MAX_LOGIN_ATTEMPTS) {
                    $error = 'Too many login attempts. Please try again in 15 minutes.';
                } else {
                    // Verify credentials
                    $stmt = $pdo->prepare("
                        SELECT id, username, password_hash, full_name, is_active 
                        FROM administrators 
                        WHERE username = ? OR email = ?
                    ");
                    $stmt->execute([$username, $username]);
                    $admin = $stmt->fetch();

                    if ($admin && password_verify($password, $admin['password_hash'])) {
                        if (!$admin['is_active']) {
                            $error = 'Your account has been deactivated. Please contact the system administrator.';
                        } else {
                            // Successful login
                            session_regenerate_id(true);
                            $_SESSION['admin_id'] = $admin['id'];
                            $_SESSION['admin_username'] = $admin['username'];
                            $_SESSION['admin_name'] = $admin['full_name'];
                            $_SESSION['login_time'] = time();

                            // Update last login
                            $stmt = $pdo->prepare("UPDATE administrators SET last_login = NOW() WHERE id = ?");
                            $stmt->execute([$admin['id']]);

                            // Create session record
                            $sessionId = session_id();
                            $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
                            $expiresAt = date('Y-m-d H:i:s', time() + SESSION_LIFETIME);

                            $stmt = $pdo->prepare("
                                INSERT INTO admin_sessions (id, admin_id, expires_at, ip_address, user_agent) 
                                VALUES (?, ?, ?, ?, ?)
                            ");
                            $stmt->execute([$sessionId, $admin['id'], $expiresAt, $ip, $userAgent]);

                            // Redirect to dashboard
                            header('Location: dashboard.php');
                            exit();
                        }
                    } else {
                        $error = 'Invalid username or password.';

                        // Log failed attempt
                        $stmt = $pdo->prepare("
                            INSERT INTO admin_sessions (id, admin_id, expires_at, ip_address, user_agent) 
                            VALUES (?, 0, NOW(), ?, ?)
                        ");
                        $stmt->execute([uniqid(), $ip, $userAgent ?? '']);
                    }
                }
            } catch (PDOException $e) {
                logError("Login error: " . $e->getMessage());
                $error = 'A system error occurred. Please try again later.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>

<body class="login-page">
    <div class="login-container">
        <div class="login-box">
            <div class="login-header">
                <h1><i class="fas fa-user-shield"></i> Admin Login</h1>
                <p>Access the <?php echo APP_NAME; ?> administration panel</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="login-form">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">

                <div class="form-group">
                    <label for="username">
                        <i class="fas fa-user"></i> Username or Email
                    </label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        value="<?php echo htmlspecialchars($username ?? ''); ?>"
                        required
                        autocomplete="username"
                        class="form-control"
                        placeholder="Enter your username or email">
                </div>

                <div class="form-group">
                    <label for="password">
                        <i class="fas fa-lock"></i> Password
                    </label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        required
                        autocomplete="current-password"
                        class="form-control"
                        placeholder="Enter your password">
                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    <i class="fas fa-sign-in-alt"></i> Login
                </button>
            </form>

            <div class="login-footer">
                <p><a href="../index.php"><i class="fas fa-arrow-left"></i> Back to Calendar</a></p>
                <p><a href="register.php">Need an account? Register here</a></p>
            </div>
        </div>
        <!-- Copyright Footer -->
        <div style="margin: 0 auto; text-align: center; margin-top: 20px;">
            <span class="text-dark">© 2025 . </span>
            <span class="text-dark">Developed by </span>
            <a href="https://rivertheme.com" target="_blank" rel="noopener" class="text-dark">RiverTheme</a>
        </div>
    </div>

    <script>
        // Auto-focus on username field
        document.getElementById('username').focus();

        // Show/hide password functionality
        document.addEventListener('DOMContentLoaded', function() {
            const passwordField = document.getElementById('password');
            const toggleBtn = document.createElement('button');
            toggleBtn.type = 'button';
            toggleBtn.className = 'password-toggle';
            toggleBtn.innerHTML = '<i class="fas fa-eye"></i>';
            toggleBtn.onclick = function() {
                if (passwordField.type === 'password') {
                    passwordField.type = 'text';
                    toggleBtn.innerHTML = '<i class="fas fa-eye-slash"></i>';
                } else {
                    passwordField.type = 'password';
                    toggleBtn.innerHTML = '<i class="fas fa-eye"></i>';
                }
            };
            passwordField.parentNode.appendChild(toggleBtn);
        });
    </script>
</body>

</html>