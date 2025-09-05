<?php
require_once __DIR__ . '/../includes/config.php';

if (!empty($_SESSION['user_id'])) {
	redirect('/MediTrack/public/dashboard.php');
} else {
	redirect('/MediTrack/public/login.php');
}
?>


