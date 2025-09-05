<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$medicine_name = trim($_POST['medicine_name'] ?? '');
	$dosage = trim($_POST['dosage'] ?? '');
	$frequency = trim($_POST['frequency'] ?? 'daily');
	$start_date = $_POST['start_date'] ?? '';
	$end_date = $_POST['end_date'] ?? '';

	if ($medicine_name && $dosage && $start_date) {
		$pdo = get_db();
		$stmt = $pdo->prepare('INSERT INTO medications (user_id, medicine_name, dosage, frequency, start_date, end_date) VALUES (?, ?, ?, ?, ?, ?)');
		$stmt->execute([$_SESSION['user_id'], $medicine_name, $dosage, $frequency, $start_date, $end_date ?: null]);

		$medicine_id = (int)$pdo->lastInsertId();
		// Simple schedule generation: create one entry per day between start and end (or +30 days if no end)
		$from = new DateTime($start_date);
		$to = $end_date ? new DateTime($end_date) : (new DateTime($start_date))->modify('+30 days');
		for ($d = clone $from; $d <= $to; $d->modify('+1 day')) {
			$pdo->prepare('INSERT INTO schedule_logs (user_id, medicine_id, date, status) VALUES (?, ?, ?, ?)')
				->execute([$_SESSION['user_id'], $medicine_id, $d->format('Y-m-d'), 'pending']);
		}
		$message = 'Medication added and schedule generated.';
	}
}
?>
<!doctype html>
<html>
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Add Medication</title>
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
				<a class="list-group-item active" href="/MediTrack/public/add_medication.php">Medications</a>
				<a class="list-group-item" href="/MediTrack/public/reports.php">Reports</a>
				<a class="list-group-item" href="/MediTrack/public/settings.php">Settings</a>
				<a class="list-group-item" href="/MediTrack/public/logout.php">Logout</a>
			</div>
		</aside>
		<main class="content">
			<div class="card shadow-sm">
				<div class="card-body">
					<h4 class="mb-3">Add Medication</h4>
					<?php if ($message): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
					<form method="post">
						<div class="mb-3">
							<label class="form-label">Medication Name</label>
							<input name="medicine_name" class="form-control" required>
						</div>
						<div class="mb-3">
							<label class="form-label">Dosage</label>
							<input name="dosage" class="form-control" placeholder="e.g., 500mg" required>
						</div>
						<div class="mb-3">
							<label class="form-label">Frequency</label>
							<select name="frequency" class="form-select">
								<option value="daily">Daily</option>
								<option value="every_8_hours">Every 8 hours (not implemented)</option>
							</select>
						</div>
						<div class="row g-2 mb-3">
							<div class="col">
								<label class="form-label">Start Date</label>
								<input type="date" name="start_date" class="form-control" required>
							</div>
							<div class="col">
								<label class="form-label">End Date</label>
								<input type="date" name="end_date" class="form-control">
							</div>
						</div>
						<button class="btn btn-success" type="submit">Save</button>
						<a class="btn btn-secondary" href="/MediTrack/public/dashboard.php">Cancel</a>
					</form>
				</div>
			</div>
		</main>
	</div>
</div>
</body>
</html>


