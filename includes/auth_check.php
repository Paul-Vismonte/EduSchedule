<?php
// Start the session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is not logged in
if (!isset($_SESSION['teacher_id'])) {
    // Store the current URL for redirection after login
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
    
    // Redirect to login page
    header('Location: /MidtermSoftEng/login.php');
    exit();
}

// Optional: You can add additional security checks here, like:
// - Session timeout
// - IP address validation
// - User agent validation
?>
