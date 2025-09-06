<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/simple_email.php';
require_login();

$pdo = get_db();
$msg = '';
$error = '';
$emailService = new SimpleEmailService();

// Load existing preferences
$rows = [];
$userPhone = '';

// First, ensure the phone column exists in users table
try {
	$pdo->query('SELECT phone FROM users LIMIT 1');
} catch (PDOException $e) {
	if (strpos($e->getMessage(), 'phone') !== false) {
		$pdo->exec("ALTER TABLE users ADD COLUMN phone VARCHAR(30) NULL");
	}
}

// Now load preferences and user phone
try {
	$stmt = $pdo->prepare('SELECT `type`, time_before, active FROM reminders WHERE user_id = ?');
	$stmt->execute([$_SESSION['user_id']]);
	$rows = $stmt->fetchAll();
	$u = $pdo->prepare('SELECT phone FROM users WHERE id = ?');
	$u->execute([$_SESSION['user_id']]);
	$userPhone = (string)($u->fetch()['phone'] ?? '');
} catch (PDOException $e) {
	// Auto-create reminders table if missing, then retry
	if (strpos($e->getMessage(), 'reminders') !== false) {
		$pdo->exec(
			"CREATE TABLE IF NOT EXISTS reminders (
				reminder_id INT AUTO_INCREMENT PRIMARY KEY,
				user_id INT NOT NULL,
				`type` ENUM('email','browser','sms') NOT NULL,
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
	'sms' => ['time_before' => 15, 'active' => 0],
];
foreach ($rows as $r) {
	$prefs[$r['type']] = ['time_before' => (int)$r['time_before'], 'active' => (int)$r['active']];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	// Handle email test
	if (isset($_POST['test_email'])) {
		$user_email = $_SESSION['user_email'] ?? '';
		$user_name = $_SESSION['user_name'] ?? 'User';
		
		if (empty($user_email)) {
			$error = 'User email not found. Please ensure your account has a valid email address.';
		} else {
			$success = $emailService->sendTestEmail($user_email, $user_name);
			if ($success) {
				$msg = 'Test email sent successfully! Check your inbox.';
			} else {
				$error = 'Failed to send test email. Please check your email configuration.';
			}
		}
	} else {
		// Handle regular form submission
		$email_active = isset($_POST['email_active']) ? 1 : 0;
		$email_before = max(0, (int)($_POST['email_before'] ?? 15));
		$browser_active = isset($_POST['browser_active']) ? 1 : 0;
		$browser_before = max(0, (int)($_POST['browser_before'] ?? 10));
		$sms_active = isset($_POST['sms_active']) ? 1 : 0;
		$sms_before = max(0, (int)($_POST['sms_before'] ?? 15));
		$new_phone = trim($_POST['phone'] ?? '');

		$pdo->beginTransaction();
		$upsert = $pdo->prepare('INSERT INTO reminders (user_id, `type`, time_before, active) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE time_before = VALUES(time_before), active = VALUES(active)');
		$upsert->execute([$_SESSION['user_id'], 'email', $email_before, $email_active]);
		$upsert->execute([$_SESSION['user_id'], 'browser', $browser_before, $browser_active]);
		$upsert->execute([$_SESSION['user_id'], 'sms', $sms_before, $sms_active]);
		if ($new_phone !== $userPhone) {
			try {
				$pdo->prepare('UPDATE users SET phone = ? WHERE id = ?')->execute([$new_phone ?: null, $_SESSION['user_id']]);
				$userPhone = $new_phone;
			} catch (PDOException $e) {
				if (strpos($e->getMessage(), 'phone') !== false) {
					$pdo->exec("ALTER TABLE users ADD COLUMN phone VARCHAR(30) NULL");
					$pdo->prepare('UPDATE users SET phone = ? WHERE id = ?')->execute([$new_phone ?: null, $_SESSION['user_id']]);
					$userPhone = $new_phone;
				} else { throw $e; }
			}
		}
		$pdo->commit();

		$msg = 'Preferences saved';
		$prefs['email'] = ['time_before' => $email_before, 'active' => $email_active];
		$prefs['browser'] = ['time_before' => $browser_before, 'active' => $browser_active];
		$prefs['sms'] = ['time_before' => $sms_before, 'active' => $sms_active];
	}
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
<nav class="navbar navbar-light bg-white border-bottom topbar"><div class="container d-flex align-items-center justify-content-between"><a class="navbar-brand" href="/MediTrack/public/dashboard.php">MedReminder</a><ul class="nav topbar-nav"><li class="nav-item"><a class="nav-link" href="/MediTrack/public/dashboard.php">Dashboard</a></li><li class="nav-item"><a class="nav-link" href="/MediTrack/public/add_medication.php">Medications</a></li><li class="nav-item"><a class="nav-link" href="/MediTrack/public/reports.php">Reports</a></li><li class="nav-item"><a class="nav-link active" href="/MediTrack/public/settings.php">Settings</a></li></ul><div class="d-flex align-items-center gap-2"><span class="muted d-none d-md-inline">Hello, <?php echo htmlspecialchars($_SESSION['user_name'] ?? ''); ?></span><a class="btn btn-outline-danger btn-sm" href="/MediTrack/public/logout.php">Logout</a></div></div></nav>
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
			<?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
			
			<!-- Email Configuration Status -->
			<?php 
			$emailConfig = $emailService->getConfigStatus();
			if (!$emailConfig['is_configured']): 
			?>
				<div class="alert alert-warning">
					<h6 class="alert-heading">⚠️ Email Configuration Required</h6>
					<p class="mb-2">Email notifications are not fully configured. To enable email reminders:</p>
					<ol class="mb-0">
						<li>Update your SMTP settings in <code>includes/config.php</code></li>
						<li>Set your email credentials (SMTP username, password)</li>
						<li>Configure your from address</li>
					</ol>
				</div>
			<?php else: ?>
				<div class="alert alert-success">
					<h6 class="alert-heading">✅ Email Configuration Active</h6>
					<p class="mb-0">Email notifications are properly configured and ready to use.</p>
				</div>
			<?php endif; ?>
			<form method="post" class="card shadow-sm p-3">
				<div class="mb-3">
					<label class="form-label">Phone number (for SMS)</label>
					<input class="form-control" type="text" name="phone" placeholder="e.g., +15551234567" value="<?php echo htmlspecialchars($userPhone); ?>">
				</div>
				<div class="card mb-4">
					<div class="card-header bg-primary text-white">
						<h6 class="mb-0">📧 Email Notifications</h6>
					</div>
					<div class="card-body">
						<div class="form-check form-switch mb-3">
							<input class="form-check-input" type="checkbox" id="email_active" name="email_active" <?php echo $prefs['email']['active'] ? 'checked' : ''; ?> <?php echo !$emailConfig['is_configured'] ? 'disabled' : ''; ?>>
							<label class="form-check-label" for="email_active">
								Email reminders
								<?php if (!$emailConfig['is_configured']): ?>
									<span class="badge bg-warning ms-2">Not Configured</span>
								<?php endif; ?>
							</label>
						</div>
						<div class="mb-3">
							<label class="form-label">Email: minutes before</label>
							<input type="number" class="form-control" name="email_before" min="0" value="<?php echo (int)$prefs['email']['time_before']; ?>" <?php echo !$emailConfig['is_configured'] ? 'disabled' : ''; ?>>
						</div>
						<?php if ($emailConfig['is_configured']): ?>
							<div class="d-flex gap-2">
								<button type="submit" name="test_email" class="btn btn-outline-primary btn-sm">
									<svg width="16" height="16" fill="currentColor" class="me-1">
										<path d="M8 4a.5.5 0 0 1 .5.5v3h3a.5.5 0 0 1 0 1h-3v3a.5.5 0 0 1-1 0v-3h-3a.5.5 0 0 1 0-1h3v-3A.5.5 0 0 1 8 4z"/>
									</svg>
									Send Test Email
								</button>
								<a href="/MediTrack/public/view_emails.php" class="btn btn-outline-secondary btn-sm">
									<svg width="16" height="16" fill="currentColor" class="me-1">
										<path d="M8 0a8 8 0 1 0 0 16A8 8 0 0 0 8 0zM4.5 7.5a.5.5 0 0 1 0-1h5.793L8.146 5.354a.5.5 0 1 1 .708-.708l3 3a.5.5 0 0 1 0 .708l-3 3a.5.5 0 0 1-.708-.708L10.293 8.5H4.5z"/>
									</svg>
									View Email Log
								</a>
							</div>
						<?php endif; ?>
					</div>
				</div>
				<div class="card mb-4">
					<div class="card-header bg-info text-white">
						<h6 class="mb-0">🌐 Browser Notifications</h6>
					</div>
					<div class="card-body">
						<div class="form-check form-switch mb-3">
							<input class="form-check-input" type="checkbox" id="browser_active" name="browser_active" <?php echo $prefs['browser']['active'] ? 'checked' : ''; ?>>
							<label class="form-check-label" for="browser_active">Browser notifications</label>
						</div>
						<div class="mb-3">
							<label class="form-label">Browser: minutes before</label>
							<input type="number" class="form-control" name="browser_before" min="0" value="<?php echo (int)$prefs['browser']['time_before']; ?>">
						</div>
					</div>
				</div>
				
				<div class="card mb-4">
					<div class="card-header bg-success text-white">
						<h6 class="mb-0">📱 SMS Notifications</h6>
					</div>
					<div class="card-body">
						<div class="form-check form-switch mb-3">
							<input class="form-check-input" type="checkbox" id="sms_active" name="sms_active" <?php echo $prefs['sms']['active'] ? 'checked' : ''; ?>>
							<label class="form-check-label" for="sms_active">SMS reminders</label>
						</div>
						<div class="mb-3">
							<label class="form-label">SMS: minutes before</label>
							<input type="number" class="form-control" name="sms_before" min="0" value="<?php echo (int)$prefs['sms']['time_before']; ?>">
						</div>
					</div>
				</div>
				<div class="d-flex gap-2">
					<button class="btn btn-primary" type="submit">
						<svg width="16" height="16" fill="currentColor" class="me-1">
							<path d="M8 3.5a.5.5 0 0 0-1 0V9a.5.5 0 0 0 .252.434l3.5 2a.5.5 0 0 0 .496-.868L8 8.71V3.5z"/>
							<path d="M8 16A8 8 0 1 0 8 0a8 8 0 0 0 0 16zm7-8A7 7 0 1 1 1 8a7 7 0 0 1 14 0z"/>
						</svg>
						Save Preferences
					</button>
					<a class="btn btn-secondary" href="/MediTrack/public/dashboard.php">
						<svg width="16" height="16" fill="currentColor" class="me-1">
							<path d="M8 0a8 8 0 1 0 0 16A8 8 0 0 0 8 0zM4.5 7.5a.5.5 0 0 1 0-1h5.793L8.146 5.354a.5.5 0 1 1 .708-.708l3 3a.5.5 0 0 1 0 .708l-3 3a.5.5 0 0 1-.708-.708L10.293 8.5H4.5z"/>
						</svg>
						Back to Dashboard
					</a>
				</div>
			</form>
		</main>
	</div>
</div>
</body>
</html>


