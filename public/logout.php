<?php
require_once __DIR__ . '/../includes/auth.php';
logout_user();
redirect('/MediTrack/public/login.php');
?>


