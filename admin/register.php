<?php
/**
 * Admin Registration Page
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

// Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $username = sanitizeInput($_POST['username'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $fullName = sanitizeInput($_POST['full_name'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        // Validation
        if (empty($username) || empty($email) || empty($fullName) || empty($password) || empty($confirmPassword)) {
            $error = 'All fields are required.';
        } elseif (strlen($username) < 3 || strlen($username) > 50) {
            $error = 'Username must be between 3 and 50 characters.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (strlen($password) < PASSWORD_MIN_LENGTH) {
            $error = 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters long.';
        } elseif ($password !== $confirmPassword) {
            $error = 'Passwords do not match.';
        } else {
            try {
                // Check if username or email already exists
                $stmt = $pdo->prepare("SELECT id FROM administrators WHERE username = ? OR email = ?");
                $stmt->execute([$username, $email]);
                
                if ($stmt->fetch()) {
                    $error = 'Username or email already exists. Please choose different credentials.';
                } else {
                    // Create new administrator
                    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                    
                    $stmt = $pdo->prepare("
                        INSERT INTO administrators (username, email, password_hash, full_name) 
                        VALUES (?, ?, ?, ?)
                    ");
                    
                    if ($stmt->execute([$username, $email, $passwordHash, $fullName])) {
                        $success = 'Registration successful! You can now log in with your credentials.';
                        
                        // Clear form data
                        $username = $email = $fullName = '';
                        
                        // Log successful registration
                        logError("New administrator registered: $username ($email)");
                    } else {
                        $error = 'Registration failed. Please try again.';
                    }
                }
            } catch (PDOException $e) {
                logError("Registration error: " . $e->getMessage());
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
    <title>Admin Registration - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-box register-box">
            <div class="login-header">
                <h1><i class="fas fa-user-plus"></i> Admin Registration</h1>
                <p>Create a new administrator account for <?php echo APP_NAME; ?></p>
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
            
            <form method="POST" action="" class="login-form" id="registrationForm">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                
                <div class="form-group">
                    <label for="username">
                        <i class="fas fa-user"></i> Username *
                    </label>
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        value="<?php echo htmlspecialchars($username ?? ''); ?>"
                        required 
                        minlength="3"
                        maxlength="50"
                        autocomplete="username"
                        class="form-control"
                        placeholder="Choose a unique username"
                    >
                    <small class="form-text">3-50 characters, letters, numbers, and underscores only</small>
                </div>
                
                <div class="form-group">
                    <label for="email">
                        <i class="fas fa-envelope"></i> Email Address *
                    </label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        value="<?php echo htmlspecialchars($email ?? ''); ?>"
                        required 
                        autocomplete="email"
                        class="form-control"
                        placeholder="Enter your email address"
                    >
                </div>
                
                <div class="form-group">
                    <label for="full_name">
                        <i class="fas fa-id-card"></i> Full Name *
                    </label>
                    <input 
                        type="text" 
                        id="full_name" 
                        name="full_name" 
                        value="<?php echo htmlspecialchars($fullName ?? ''); ?>"
                        required 
                        maxlength="100"
                        autocomplete="name"
                        class="form-control"
                        placeholder="Enter your full name"
                    >
                </div>
                
                <div class="form-group">
                    <label for="password">
                        <i class="fas fa-lock"></i> Password *
                    </label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        required 
                        minlength="<?php echo PASSWORD_MIN_LENGTH; ?>"
                        autocomplete="new-password"
                        class="form-control"
                        placeholder="Create a secure password"
                    >
                    <small class="form-text">Minimum <?php echo PASSWORD_MIN_LENGTH; ?> characters</small>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">
                        <i class="fas fa-lock"></i> Confirm Password *
                    </label>
                    <input 
                        type="password" 
                        id="confirm_password" 
                        name="confirm_password" 
                        required 
                        autocomplete="new-password"
                        class="form-control"
                        placeholder="Confirm your password"
                    >
                </div>
                
                <div class="password-strength" id="passwordStrength"></div>
                
                <button type="submit" class="btn btn-primary btn-block" id="submitBtn">
                    <i class="fas fa-user-plus"></i> Create Account
                </button>
            </form>
            
            <div class="login-footer">
                <p><a href="login.php"><i class="fas fa-arrow-left"></i> Back to Login</a></p>
                <p><a href="../index.php">View Calendar</a></p>
            </div>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('registrationForm');
            const password = document.getElementById('password');
            const confirmPassword = document.getElementById('confirm_password');
            const strengthDiv = document.getElementById('passwordStrength');
            const submitBtn = document.getElementById('submitBtn');
            
            // Password strength checker
            password.addEventListener('input', function() {
                const value = this.value;
                let strength = 0;
                let feedback = [];
                
                if (value.length >= <?php echo PASSWORD_MIN_LENGTH; ?>) strength++;
                else feedback.push('At least <?php echo PASSWORD_MIN_LENGTH; ?> characters');
                
                if (/[a-z]/.test(value)) strength++;
                else feedback.push('Lowercase letter');
                
                if (/[A-Z]/.test(value)) strength++;
                else feedback.push('Uppercase letter');
                
                if (/[0-9]/.test(value)) strength++;
                else feedback.push('Number');
                
                if (/[^A-Za-z0-9]/.test(value)) strength++;
                else feedback.push('Special character');
                
                let strengthText = '';
                let strengthClass = '';
                
                if (strength < 2) {
                    strengthText = 'Weak';
                    strengthClass = 'weak';
                } else if (strength < 4) {
                    strengthText = 'Medium';
                    strengthClass = 'medium';
                } else {
                    strengthText = 'Strong';
                    strengthClass = 'strong';
                }
                
                strengthDiv.innerHTML = `
                    <div class="strength-meter ${strengthClass}">
                        Password Strength: ${strengthText}
                        ${feedback.length > 0 ? '<br>Missing: ' + feedback.join(', ') : ''}
                    </div>
                `;
            });
            
            // Password confirmation checker
            function checkPasswordMatch() {
                if (confirmPassword.value && password.value !== confirmPassword.value) {
                    confirmPassword.setCustomValidity('Passwords do not match');
                } else {
                    confirmPassword.setCustomValidity('');
                }
            }
            
            password.addEventListener('input', checkPasswordMatch);
            confirmPassword.addEventListener('input', checkPasswordMatch);
            
            // Username validation
            const username = document.getElementById('username');
            username.addEventListener('input', function() {
                const value = this.value;
                if (!/^[a-zA-Z0-9_]+$/.test(value)) {
                    this.setCustomValidity('Username can only contain letters, numbers, and underscores');
                } else {
                    this.setCustomValidity('');
                }
            });
            
            // Auto-focus on username field
            username.focus();
        });
    </script>
</body>
</html>

