<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$pdo = get_db();

// Filters
$date = $_GET['date'] ?? (new DateTime('today'))->format('Y-m-d');
$medId = (int)($_GET['med'] ?? 0);
$status = $_GET['status'] ?? '';

// Medications for dropdown
$medsStmt = $pdo->prepare('SELECT id, medicine_name FROM medications WHERE user_id = ? ORDER BY medicine_name');
$medsStmt->execute([$_SESSION['user_id']]);
$medOptions = $medsStmt->fetchAll();

// Build filter SQL
$params = [$_SESSION['user_id'], $date];
$filters = '';
if ($medId > 0) { $filters .= ' AND m.id = ?'; $params[] = $medId; }
if (in_array($status, ['pending','taken','missed'], true)) { $filters .= ' AND sl.status = ?'; $params[] = $status; }

// Fetch schedule for the day with multiple daily doses support
$stmt = $pdo->prepare('SELECT sl.id as log_id, m.id as med_id, m.medicine_name, m.dosage, sl.status, 
	s.time as sched_time, s.frequency_type,
	dd.dose_time as multiple_dose_time
	FROM schedule_logs sl
	JOIN medications m ON m.id = sl.medication_id
	LEFT JOIN schedules s ON s.medication_id = m.id
	LEFT JOIN daily_doses dd ON dd.schedule_id = s.schedule_id
	WHERE sl.user_id = ? AND sl.date = ?' . $filters . '
	ORDER BY COALESCE(dd.dose_time, s.time, "23:59:59"), m.medicine_name');
$stmt->execute($params);
$rows = $stmt->fetchAll();

// Quick stats
$total = count($rows);
$taken = 0; $missed = 0; $pending = 0;
foreach ($rows as $r) {
	if ($r['status'] === 'taken') { $taken++; }
	elseif ($r['status'] === 'missed') { $missed++; }
	else { $pending++; }
}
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
<nav class="navbar navbar-light bg-white border-bottom topbar">
	<div class="container d-flex align-items-center justify-content-between">
		<a class="navbar-brand" href="/MediTrack/public/dashboard.php">MedReminder</a>
		<ul class="nav topbar-nav">
			<li class="nav-item"><a class="nav-link active" href="/MediTrack/public/dashboard.php">Dashboard</a></li>
			<li class="nav-item"><a class="nav-link" href="/MediTrack/public/add_medication.php">Medications</a></li>
			<li class="nav-item"><a class="nav-link" href="/MediTrack/public/reports.php">Reports</a></li>
			<li class="nav-item"><a class="nav-link" href="/MediTrack/public/settings.php">Settings</a></li>
		</ul>
		<div class="d-flex align-items-center gap-2">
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
			<?php if (isset($_SESSION['message'])): ?>
				<div class="alert alert-success alert-dismissible fade show" role="alert">
					<?php echo htmlspecialchars($_SESSION['message']); ?>
					<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
				</div>
				<?php unset($_SESSION['message']); ?>
			<?php endif; ?>
			<?php if (isset($_SESSION['error'])): ?>
				<div class="alert alert-danger alert-dismissible fade show" role="alert">
					<?php echo htmlspecialchars($_SESSION['error']); ?>
					<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
				</div>
				<?php unset($_SESSION['error']); ?>
			<?php endif; ?>
			<div class="page-header d-flex justify-content-between align-items-center">
				<h3 class="mb-0">Schedule</h3>
				<div>
					<a class="btn btn-sm btn-outline-secondary" href="/MediTrack/public/reports.php">Weekly View</a>
				</div>
			</div>

			<div class="row g-3 mb-3">
				<div class="col-12 col-md-4"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Total</div><div class="h4 mb-0"><?php echo (int)$total; ?></div></div></div></div>
				<div class="col-12 col-md-4"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Pending</div><div class="h4 mb-0 text-warning"><?php echo (int)$pending; ?></div></div></div></div>
				<div class="col-12 col-md-4"><div class="card shadow-sm"><div class="card-body d-flex justify-content-between"><div><div class="text-muted small">Taken</div><div class="h5 mb-0 text-success"><?php echo (int)$taken; ?></div></div><div><div class="text-muted small">Missed</div><div class="h5 mb-0 text-danger"><?php echo (int)$missed; ?></div></div></div></div></div>
			</div>

			<form method="get" class="card p-3 mb-3">
				<div class="row g-2 align-items-end">
					<div class="col-md-4">
						<label class="form-label">Date</label>
						<input type="date" class="form-control" name="date" value="<?php echo htmlspecialchars($date); ?>">
					</div>
					<div class="col-md-4">
						<label class="form-label">Medication</label>
						<select class="form-select" name="med">
							<option value="0">All</option>
							<?php foreach ($medOptions as $m): ?>
								<option value="<?php echo (int)$m['id']; ?>" <?php echo $medId===(int)$m['id']?'selected':''; ?>><?php echo htmlspecialchars($m['medicine_name']); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="col-md-4">
						<label class="form-label">Status</label>
						<select class="form-select" name="status">
							<option value="">All</option>
							<option value="pending" <?php echo $status==='pending'?'selected':''; ?>>Pending</option>
							<option value="taken" <?php echo $status==='taken'?'selected':''; ?>>Taken</option>
							<option value="missed" <?php echo $status==='missed'?'selected':''; ?>>Missed</option>
						</select>
					</div>
					<div class="col-12 text-end">
						<button class="btn btn-primary" type="submit">Apply Filters</button>
					</div>
				</div>
			</form>

			<?php if (!$rows): ?>
				<div class="alert alert-info">No scheduled doses match your filters.</div>
			<?php else: ?>
				<div class="card p-0">
					<div class="table-responsive">
						<table class="table table-hover mb-0 align-middle">
							<thead class="table-light">
								<tr>
									<th style="width:120px">Time</th>
									<th>Medication</th>
									<th>Dosage</th>
									<th style="width:120px">Status</th>
									<th style="width:160px">Actions</th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ($rows as $r): ?>
									<tr>
										<td>
											<span class="badge bg-light text-dark">
												<?php 
												$display_time = '';
												if ($r['frequency_type'] === 'multiple_daily' && $r['multiple_dose_time']) {
													$display_time = substr($r['multiple_dose_time'], 0, 5);
												} elseif ($r['sched_time']) {
													$display_time = substr($r['sched_time'], 0, 5);
												} else {
													$display_time = '--';
												}
												echo htmlspecialchars($display_time);
												?>
											</span>
										</td>
										<td><?php echo htmlspecialchars($r['medicine_name']); ?></td>
										<td class="text-muted"><?php echo htmlspecialchars($r['dosage']); ?></td>
										<td><span class="badge bg-<?php echo $r['status']==='taken'?'success':($r['status']==='missed'?'danger':'secondary'); ?> text-capitalize"><?php echo htmlspecialchars($r['status']); ?></span></td>
										<td>
											<?php if ($r['status'] === 'pending'): ?>
												<a class="btn btn-success btn-sm" href="/MediTrack/public/mark.php?id=<?php echo (int)$r['log_id']; ?>&s=taken&redirect=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>">Taken</a>
												<a class="btn btn-outline-danger btn-sm" href="/MediTrack/public/mark.php?id=<?php echo (int)$r['log_id']; ?>&s=missed&redirect=<?php echo urlencode($_SERVER['REQUEST_URI']); ?>">Missed</a>
											<?php else: ?>
												<span class="text-muted small">Status locked</span>
											<?php endif; ?>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				</div>
			<?php endif; ?>
		</main>
	</div>
</div>
</body>
</html>


