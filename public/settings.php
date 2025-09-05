<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$pdo = get_db();
$msg = '';

// Load existing preferences
$rows = [];
try {
	$stmt = $pdo->prepare('SELECT `type`, time_before, active FROM reminders WHERE user_id = ?');
	$stmt->execute([$_SESSION['user_id']]);
	$rows = $stmt->fetchAll();
} catch (PDOException $e) {
	// Auto-create reminders table if missing, then retry
	if (strpos($e->getMessage(), 'reminders') !== false) {
		$pdo->exec(
			"CREATE TABLE IF NOT EXISTS reminders (
				reminder_id INT AUTO_INCREMENT PRIMARY KEY,
				user_id INT NOT NULL,
				`type` ENUM('email','browser') NOT NULL,
				time_before INT NOT NULL DEFAULT 15,
				active TINYINT(1) NOT NULL DEFAULT 1,
				created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
				UNIQUE KEY user_type_unique (user_id, `type`),
				FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
			)"
		);
		$stmt = $pdo->prepare('SELECT `type`, time_before, active FROM reminders WHERE user_id = ?');
		$stmt->execute([$_SESSION['user_id']]);
		$rows = $stmt->fetchAll();
	} else {
		throw $e;
	}
}
$prefs = [
	'email' => ['time_before' => 15, 'active' => 0],
	'browser' => ['time_before' => 15, 'active' => 0],
];
foreach ($rows as $r) {
	$prefs[$r['type']] = ['time_before' => (int)$r['time_before'], 'active' => (int)$r['active']];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$email_active = isset($_POST['email_active']) ? 1 : 0;
	$email_before = max(0, (int)($_POST['email_before'] ?? 15));
	$browser_active = isset($_POST['browser_active']) ? 1 : 0;
	$browser_before = max(0, (int)($_POST['browser_before'] ?? 10));

	$pdo->beginTransaction();
	$upsert = $pdo->prepare('INSERT INTO reminders (user_id, `type`, time_before, active) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE time_before = VALUES(time_before), active = VALUES(active)');
	$upsert->execute([$_SESSION['user_id'], 'email', $email_before, $email_active]);
	$upsert->execute([$_SESSION['user_id'], 'browser', $browser_before, $browser_active]);
	$pdo->commit();

	$msg = 'Preferences saved';
	$prefs['email'] = ['time_before' => $email_before, 'active' => $email_active];
	$prefs['browser'] = ['time_before' => $browser_before, 'active' => $browser_active];
}
?>
<!doctype html>
<html>
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Settings</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
	<link href="/MediTrack/assets/style.css" rel="stylesheet">
	<script src="/MediTrack/assets/app.js" defer></script>
</head>
<body class="bg-light">
<nav class="navbar navbar-light bg-white border-bottom"><div class="container"><a class="navbar-brand" href="/MediTrack/public/dashboard.php">MedReminder</a><div class="d-flex gap-2 align-items-center"><a class="btn btn-outline-secondary btn-sm" href="/MediTrack/public/dashboard.php">Dashboard</a><a class="btn btn-outline-primary btn-sm" href="/MediTrack/public/add_medication.php">Medications</a><a class="btn btn-outline-secondary btn-sm" href="/MediTrack/public/reports.php">Reports</a><a class="btn btn-outline-secondary btn-sm" href="/MediTrack/public/settings.php">Settings</a><a class="btn btn-outline-danger btn-sm" href="/MediTrack/public/logout.php">Logout</a></div></div></nav>
<div class="container py-4">
	<div class="layout">
		<aside class="sidebar">
			<div class="list-group">
				<a class="list-group-item" href="/MediTrack/public/dashboard.php">Dashboard</a>
				<a class="list-group-item" href="/MediTrack/public/add_medication.php">Medications</a>
				<a class="list-group-item" href="/MediTrack/public/reports.php">Reports</a>
				<a class="list-group-item active" href="/MediTrack/public/settings.php">Settings</a>
				<a class="list-group-item" href="/MediTrack/public/logout.php">Logout</a>
			</div>
		</aside>
		<main class="content">
			<h4 class="mb-3">Notification Preferences</h4>
			<?php if ($msg): ?><div class="alert alert-success"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
			<form method="post" class="card shadow-sm p-3">
		<div class="form-check form-switch mb-3">
			<input class="form-check-input" type="checkbox" id="email_active" name="email_active" <?php echo $prefs['email']['active'] ? 'checked' : ''; ?>>
			<label class="form-check-label" for="email_active">Email reminders</label>
		</div>
		<div class="mb-3">
			<label class="form-label">Email: minutes before</label>
			<input type="number" class="form-control" name="email_before" min="0" value="<?php echo (int)$prefs['email']['time_before']; ?>">
		</div>
		<hr>
		<div class="form-check form-switch mb-3">
			<input class="form-check-input" type="checkbox" id="browser_active" name="browser_active" <?php echo $prefs['browser']['active'] ? 'checked' : ''; ?>>
			<label class="form-check-label" for="browser_active">Browser notifications</label>
		</div>
		<div class="mb-3">
			<label class="form-label">Browser: minutes before</label>
			<input type="number" class="form-control" name="browser_before" min="0" value="<?php echo (int)$prefs['browser']['time_before']; ?>">
		</div>
				<button class="btn btn-primary" type="submit">Save</button>
				<a class="btn btn-secondary" href="/MediTrack/public/dashboard.php">Back</a>
			</form>
		</main>
	</div>
</div>
</body>
</html>


