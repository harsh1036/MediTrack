<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$s = $_GET['s'] ?? '';
$redirect = $_GET['redirect'] ?? '/MediTrack/public/dashboard.php';

if ($id && in_array($s, ['taken', 'missed'], true)) {
	$pdo = get_db();
	
	// Check current status - only allow update if still pending
	$checkStmt = $pdo->prepare('SELECT status FROM schedule_logs WHERE id = ? AND user_id = ?');
	$checkStmt->execute([$id, $_SESSION['user_id']]);
	$current = $checkStmt->fetch();
	
	if ($current && $current['status'] === 'pending') {
		// Update status
		$stmt = $pdo->prepare('UPDATE schedule_logs SET status = ? WHERE id = ? AND user_id = ?');
		$stmt->execute([$s, $id, $_SESSION['user_id']]);
		
		// Set success message
		$_SESSION['message'] = 'Medication status updated successfully.';
	} else {
		// Set error message
		$_SESSION['error'] = 'Cannot update - medication status already set.';
	}
}

redirect($redirect);
?>


