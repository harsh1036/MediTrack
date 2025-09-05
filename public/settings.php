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
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Settings - MediTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="/MediTrack/assets/style.css" rel="stylesheet">
    <script src="/MediTrack/assets/app.js" defer></script>
</head>
<body class="bg-light">
    <?php include_once __DIR__ . '/nav.php'; ?>
    
    <div class="app-layout">
        <?php include_once __DIR__ . '/sidebar.php'; ?>
        
        <div class="main-wrapper">
            <div class="container-fluid px-4 py-4">
                <main class="content">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <h3 class="card-title mb-0">Notification Settings</h3>
                                <a href="/MediTrack/public/dashboard.php" class="btn btn-outline-secondary btn-sm">
                                    <i class="bi bi-arrow-left"></i> Back to Dashboard
                                </a>
                            </div>

                            <?php if ($msg): ?>
                                <div class="alert alert-success">
                                    <i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($msg); ?>
                                </div>
                            <?php endif; ?>

                            <form method="post">
                                <div class="card mb-3">
                                    <div class="card-body">
                                        <h5 class="card-title">
                                            <i class="bi bi-envelope"></i> Email Notifications
                                        </h5>
                                        <div class="form-check form-switch mb-3">
                                            <input class="form-check-input" type="checkbox" id="email_active" 
                                                   name="email_active" <?php echo $prefs['email']['active'] ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="email_active">Enable email reminders</label>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Reminder time (minutes before)</label>
                                            <input type="number" class="form-control" name="email_before" min="0" 
                                                   value="<?php echo (int)$prefs['email']['time_before']; ?>">
                                            <div class="form-text">How many minutes before the scheduled time to send the reminder</div>
                                        </div>
                                    </div>
                                </div>

                                <div class="card mb-4">
                                    <div class="card-body">
                                        <h5 class="card-title">
                                            <i class="bi bi-bell"></i> Browser Notifications
                                        </h5>
                                        <div class="form-check form-switch mb-3">
                                            <input class="form-check-input" type="checkbox" id="browser_active" 
                                                   name="browser_active" <?php echo $prefs['browser']['active'] ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="browser_active">Enable browser notifications</label>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Reminder time (minutes before)</label>
                                            <input type="number" class="form-control" name="browser_before" min="0" 
                                                   value="<?php echo (int)$prefs['browser']['time_before']; ?>">
                                            <div class="form-text">How many minutes before the scheduled time to show the notification</div>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex gap-2">
                                    <button class="btn btn-primary" type="submit">
                                        <i class="bi bi-save"></i> Save Changes
                                    </button>
                                    <a class="btn btn-outline-secondary" href="/MediTrack/public/dashboard.php">Cancel</a>
                                </div>
                            </form>
                        </div>
                    </div>
                </main>
            </div>
        </div>
    </div>
</body>
</html>


