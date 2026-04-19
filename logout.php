<?php
/**
 * LUXEHOME - Logout
 */
require_once 'includes/config.php';

// Log activity
if (isLoggedIn()) {
    logActivity('user_logout', 'User logged out');
}

// Clear session
session_destroy();

// Clear remember cookie
if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/');
}

setFlashMessage('success', 'You have been logged out successfully.');
redirect('index.php');
