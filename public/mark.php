<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$s = $_GET['s'] ?? '';
if ($id && in_array($s, ['taken', 'missed'], true)) {
	$pdo = get_db();
	$stmt = $pdo->prepare('UPDATE schedule_logs SET status = ? WHERE id = ? AND user_id = ?');
	$stmt->execute([$s, $id, $_SESSION['user_id']]);
}
redirect('/MediTrack/public/dashboard.php');
?>


