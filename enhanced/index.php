<?php
/**
 * MediTrack Enhanced System Entry Point
 * This is the main entry point for the enhanced MediTrack system
 */

// Start session
session_start();

// Set the base path for the enhanced system
define('ENHANCED_BASE_PATH', __DIR__);
define('ROOT_PATH', dirname(__DIR__));

// Include the enhanced authentication system
require_once __DIR__ . '/includes/auth_enhanced.php';

// Check if user is logged in, if not redirect to login
if (empty($_SESSION['user_id'])) {
    header('Location: /MediTrack/public/login.php');
    exit;
}

// Redirect to enhanced dashboard
header('Location: /MediTrack/enhanced/public/dashboard_enhanced.php');
exit;
?>
