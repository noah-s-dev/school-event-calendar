<?php
/**
 * Admin Logout
 * School Event Calendar CMS
 */

require_once '../includes/config.php';

// Only process if user is logged in
if (isLoggedIn()) {
    try {
        // Remove session record from database
        $sessionId = session_id();
        $stmt = $pdo->prepare("DELETE FROM admin_sessions WHERE id = ?");
        $stmt->execute([$sessionId]);
        
        // Log logout
        logError("Admin logout: " . $_SESSION['admin_username']);
        
    } catch (PDOException $e) {
        logError("Logout error: " . $e->getMessage());
    }
    
    // Clear session data
    $_SESSION = array();
    
    // Delete session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Destroy session
    session_destroy();
}

// Redirect to login page
header('Location: login.php?logged_out=1');
exit();
?>

