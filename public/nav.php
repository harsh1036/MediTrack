<?php
if (!isset($_SESSION)) {
    session_start();
}
?>
<nav class="navbar navbar-light bg-white border-bottom">
	<div class="container">
		<a class="navbar-brand" href="/MediTrack/public/dashboard.php">MedReminder</a>
		<div class="d-flex gap-2 align-items-center">
			<span class="muted d-none d-md-inline">Hello, <?php echo htmlspecialchars($_SESSION['user_name'] ?? ''); ?></span>
			<a class="btn btn-outline-danger btn-sm" href="/MediTrack/public/logout.php">Logout</a>
		</div>
	</div>
</nav>