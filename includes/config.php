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

?>


