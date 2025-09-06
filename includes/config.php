<?php
// Database configuration
// Adjust to your local MySQL settings
$DB_HOST = 'localhost';
$DB_NAME = 'meditrack';
$DB_USER = 'root';
$DB_PASS = '';

// Session settings
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

// Common helper: redirect
function redirect(string $path): void {
	header('Location: ' . $path);
	exit();
}

// Twilio SMS credentials (fill with your actual credentials)
// Example: get these from your Twilio Console
$TWILIO_ACCOUNT_SID = getenv('TWILIO_ACCOUNT_SID') ?: '';
$TWILIO_AUTH_TOKEN = getenv('TWILIO_AUTH_TOKEN') ?: '';
$TWILIO_FROM_NUMBER = getenv('TWILIO_FROM_NUMBER') ?: '';

// Email configuration
$EMAIL_SMTP_HOST = getenv('EMAIL_SMTP_HOST') ?: 'smtp.gmail.com';
$EMAIL_SMTP_PORT = getenv('EMAIL_SMTP_PORT') ?: 587;
$EMAIL_SMTP_USERNAME = getenv('EMAIL_SMTP_USERNAME') ?: 'crmprojectintern@gmail.com';
$EMAIL_SMTP_PASSWORD = getenv('EMAIL_SMTP_PASSWORD') ?: 'xfmu pmfz obzc lssb';
$EMAIL_FROM_ADDRESS = getenv('EMAIL_FROM_ADDRESS') ?: 'crmprojectintern@gmail.com';
$EMAIL_FROM_NAME = getenv('EMAIL_FROM_NAME') ?: 'MediTrack Reminder System';
$EMAIL_SMTP_SECURE = getenv('EMAIL_SMTP_SECURE') ?: 'tls'; // 'tls' or 'ssl'

?>


