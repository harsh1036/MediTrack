<?php
/**
 * Enhanced MediTrack Configuration
 * Configuration settings for the enhanced MediTrack system
 */

// Database configuration
define('ENHANCED_DB_HOST', 'localhost');
define('ENHANCED_DB_NAME', 'meditrack_enhanced');
define('ENHANCED_DB_USER', 'root');
define('ENHANCED_DB_PASS', '');

// Enhanced system features
define('ENHANCED_AI_SCHEDULING', true);
define('ENHANCED_NOTIFICATIONS', true);
define('ENHANCED_ANALYTICS', true);
define('ENHANCED_CLOUD_STORAGE', true);

// Notification settings
define('ENHANCED_EMAIL_ENABLED', true);
define('ENHANCED_SMS_ENABLED', false); // Requires Twilio setup
define('ENHANCED_PUSH_ENABLED', false); // Requires Firebase setup

// AI Scheduling settings
define('ENHANCED_AI_OPTIMIZATION', true);
define('ENHANCED_MEAL_INTEGRATION', true);
define('ENHANCED_TIMEZONE_SUPPORT', true);

// Cloud storage settings
define('ENHANCED_STORAGE_PROVIDER', 'local'); // local, aws_s3, azure_blob
define('ENHANCED_UPLOAD_PATH', __DIR__ . '/../uploads/');

// Security settings
define('ENHANCED_ENCRYPTION_KEY', 'your-encryption-key-here');
define('ENHANCED_SESSION_TIMEOUT', 3600); // 1 hour

// Feature flags
$ENHANCED_FEATURES = [
    'ai_scheduling' => true,
    'smart_notifications' => true,
    'advanced_analytics' => true,
    'cloud_storage' => true,
    'multi_role_support' => true,
    'prescription_management' => true,
    'caregiver_support' => true,
    'escalation_alerts' => true
];

// API endpoints
$ENHANCED_API_ENDPOINTS = [
    'medications' => '/api/medications',
    'prescriptions' => '/api/prescriptions',
    'notifications' => '/api/notifications',
    'analytics' => '/api/analytics',
    'users' => '/api/users'
];

// Timezone settings
date_default_timezone_set('UTC');

// Error reporting for development
if (defined('ENHANCED_DEBUG') && ENHANCED_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}
?>
