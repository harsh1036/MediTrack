<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$pdo = get_db();
$today = (new DateTime('today'))->format('Y-m-d');

// Fetch today's schedule
$stmt = $pdo->prepare('SELECT sl.id as log_id, m.medicine_name, m.dosage, sl.status
	FROM schedule_logs sl
	JOIN medications m ON m.id = sl.medicine_id
	WHERE sl.user_id = ? AND sl.date = ?
	ORDER BY m.medicine_name');
$stmt->execute([$_SESSION['user_id'], $today]);
$rows = $stmt->fetchAll();
?>
<!doctype html>
<html>
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>MedReminder - Dashboard</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
	<link href="/MediTrack/assets/style.css" rel="stylesheet">
	<script src="/MediTrack/assets/app.js" defer></script>
    <script src="/MediTrack/assets/notifications.js" defer></script>
</head>
<body class="bg-light">
<nav class="navbar navbar-light bg-white border-bottom">
	<div class="container">
		<a class="navbar-brand" href="/MediTrack/public/dashboard.php">MedReminder</a>
		<div class="d-flex gap-2 align-items-center">
			<a class="btn btn-outline-secondary btn-sm" href="/MediTrack/public/dashboard.php">Dashboard</a>
			<a class="btn btn-outline-primary btn-sm" href="/MediTrack/public/add_medication.php">Medications</a>
			<a class="btn btn-outline-secondary btn-sm" href="/MediTrack/public/reports.php">Reports</a>
			<a class="btn btn-outline-secondary btn-sm" href="/MediTrack/public/settings.php">Settings</a>
			<span class="muted d-none d-md-inline">Hello, <?php echo htmlspecialchars($_SESSION['user_name'] ?? ''); ?></span>
			<a class="btn btn-outline-danger btn-sm" href="/MediTrack/public/logout.php">Logout</a>
		</div>
	</div>
</nav>

<div class="container py-4">
	<div class="layout">
		<aside class="sidebar">
			<div class="list-group">
				<a class="list-group-item active" href="/MediTrack/public/dashboard.php">Dashboard</a>
				<a class="list-group-item" href="/MediTrack/public/add_medication.php">Medications</a>
				<a class="list-group-item" href="/MediTrack/public/reports.php">Reports</a>
				<a class="list-group-item" href="/MediTrack/public/settings.php">Settings</a>
				<a class="list-group-item" href="/MediTrack/public/logout.php">Logout</a>
			</div>
		</aside>
		<main class="content">
			<div class="page-header">
				<h3>Today's Schedule (<?php echo $today; ?>)</h3>
				<div>
					<a class="btn btn-sm btn-outline-secondary" href="/MediTrack/public/reports.php">Weekly View</a>
				</div>
			</div>
			<?php if (!$rows): ?>
				<div class="alert alert-info">No scheduled doses today. Add a medication.</div>
			<?php else: ?>
				<div class="list-group schedule-list">
					<?php foreach ($rows as $r): ?>
						<div class="list-group-item d-flex justify-content-between align-items-center <?php echo $r['status']==='taken'?'success':''; ?>">
							<div>
								<strong><?php echo htmlspecialchars($r['medicine_name']); ?></strong>
								<div class="text-muted small"><?php echo htmlspecialchars($r['dosage']); ?></div>
							</div>
							<div class="btn-group">
								<span class="badge bg-<?php echo $r['status']==='taken'?'success':($r['status']==='missed'?'danger':'secondary'); ?> me-2 text-capitalize"><?php echo htmlspecialchars($r['status']); ?></span>
								<a class="btn btn-outline-success btn-sm" href="/MediTrack/public/mark.php?id=<?php echo (int)$r['log_id']; ?>&s=taken">Taken</a>
								<a class="btn btn-outline-danger btn-sm" href="/MediTrack/public/mark.php?id=<?php echo (int)$r['log_id']; ?>&s=missed">Missed</a>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</main>
	</div>
</div>
</body>
</html>


