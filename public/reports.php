<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$pdo = get_db();

// Handle export functionality
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
	// Set headers for CSV download
	header('Content-Type: text/csv');
	header('Content-Disposition: attachment; filename="medication_report_' . date('Y-m-d') . '.csv"');
	
	$output = fopen('php://output', 'w');
	fputcsv($output, ['Date', 'Medication', 'Dosage', 'Status']);
	
	// Get data for export
	$from = $_GET['from'] ?? '';
	$to = $_GET['to'] ?? '';
	$med = (int)($_GET['med'] ?? 0);
	if (!$from || !$to) {
		$to = (new DateTime('today'))->format('Y-m-d');
		$from = (new DateTime($to))->modify('-29 days')->format('Y-m-d');
	}
	
	$params = [$_SESSION['user_id'], $from, $to];
	$medFilterSql = '';
	if ($med > 0) { $medFilterSql = ' AND m.id = ?'; $params[] = $med; }
	
	$exportStmt = $pdo->prepare(
		"SELECT sl.date, m.medicine_name, m.dosage, sl.status
		 FROM schedule_logs sl
		 JOIN medications m ON m.id = sl.medicine_id
		 WHERE sl.user_id = ? AND sl.date BETWEEN ? AND ?" . $medFilterSql . "
		 ORDER BY sl.date DESC, m.medicine_name ASC"
	);
	$exportStmt->execute($params);
	
	while ($row = $exportStmt->fetch()) {
		fputcsv($output, [$row['date'], $row['medicine_name'], $row['dosage'], $row['status']]);
	}
	
	fclose($output);
	exit;
}

// Filters with improved validation
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';
$med = (int)($_GET['med'] ?? 0);
$preset = $_GET['preset'] ?? '';

// Handle date presets
if ($preset) {
	$today = new DateTime('today');
	switch ($preset) {
		case '7days':
			$from = $today->modify('-6 days')->format('Y-m-d');
			$to = (new DateTime('today'))->format('Y-m-d');
			break;
		case '30days':
			$from = $today->modify('-29 days')->format('Y-m-d');
			$to = (new DateTime('today'))->format('Y-m-d');
			break;
		case '90days':
			$from = $today->modify('-89 days')->format('Y-m-d');
			$to = (new DateTime('today'))->format('Y-m-d');
			break;
		case 'this_month':
			$from = (new DateTime('first day of this month'))->format('Y-m-d');
			$to = (new DateTime('last day of this month'))->format('Y-m-d');
			break;
		case 'last_month':
			$from = (new DateTime('first day of last month'))->format('Y-m-d');
			$to = (new DateTime('last day of last month'))->format('Y-m-d');
			break;
	}
}

// Default to last 30 days if no dates provided
if (!$from || !$to) {
	$to = (new DateTime('today'))->format('Y-m-d');
	$from = (new DateTime($to))->modify('-29 days')->format('Y-m-d');
}

// Validate date range
$fromDate = new DateTime($from);
$toDate = new DateTime($to);
if ($fromDate > $toDate) {
	$_SESSION['error'] = 'From date cannot be after To date.';
	$to = (new DateTime('today'))->format('Y-m-d');
	$from = (new DateTime($to))->modify('-29 days')->format('Y-m-d');
}

// Medications for dropdown
$medsStmt = $pdo->prepare('SELECT id, medicine_name FROM medications WHERE user_id = ? ORDER BY medicine_name');
$medsStmt->execute([$_SESSION['user_id']]);
$medOptions = $medsStmt->fetchAll();

// Common params and optional med filter
$params = [$_SESSION['user_id'], $from, $to];
$medFilterSql = '';
if ($med > 0) { $medFilterSql = ' AND m.id = ?'; $params[] = $med; }

// Chart data (weekly adherence for better readability)
$chartStmt = $pdo->prepare(
	"SELECT 
		DATE(DATE_SUB(sl.date, INTERVAL WEEKDAY(sl.date) DAY)) as week_start,
		SUM(sl.status='taken') AS taken, 
		COUNT(*) AS total
	 FROM schedule_logs sl
	 JOIN medications m ON m.id = sl.medicine_id
	 WHERE sl.user_id = ? AND sl.date BETWEEN ? AND ?" . $medFilterSql . "
	 GROUP BY DATE(DATE_SUB(sl.date, INTERVAL WEEKDAY(sl.date) DAY))
	 ORDER BY week_start ASC"
);
$chartStmt->execute($params);
$chartRows = $chartStmt->fetchAll();
$labels = array_map(function($r) {
	$start = new DateTime($r['week_start']);
	$end = clone $start;
	$end->modify('+6 days');
	return $start->format('M j') . '-' . $end->format('j');
}, $chartRows);
$values = array_map(fn($r) => (int)round(($r['taken']/$r['total'])*100), $chartRows);

// Summary
$summaryStmt = $pdo->prepare(
	"SELECT SUM(sl.status='taken') AS taken, SUM(sl.status='missed') AS missed, COUNT(*) AS total
	 FROM schedule_logs sl
	 JOIN medications m ON m.id = sl.medicine_id
	 WHERE sl.user_id = ? AND sl.date BETWEEN ? AND ?" . $medFilterSql
);
$summaryStmt->execute($params);
$s = $summaryStmt->fetch() ?: ['taken'=>0,'missed'=>0,'total'=>0];
$adherence = $s['total'] ? round(($s['taken']/$s['total'])*100) : 0;

// Table
$tableStmt = $pdo->prepare(
	"SELECT sl.id, sl.date, m.medicine_name, m.dosage, sl.status
	 FROM schedule_logs sl
	 JOIN medications m ON m.id = sl.medicine_id
	 WHERE sl.user_id = ? AND sl.date BETWEEN ? AND ?" . $medFilterSql . "
	 ORDER BY sl.date DESC, m.medicine_name ASC LIMIT 200"
);
$tableStmt->execute($params);
$rows = $tableStmt->fetchAll();
?>
<!doctype html>
<html>
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Reports - MedReminder</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
	<link href="/MediTrack/assets/style.css" rel="stylesheet">
	<script src="/MediTrack/assets/app.js" defer></script>
	<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
</head>
<body class="bg-light">
<nav class="navbar navbar-light bg-white border-bottom topbar">
	<div class="container d-flex align-items-center justify-content-between">
		<a class="navbar-brand" href="/MediTrack/public/dashboard.php">MedReminder</a>
		<ul class="nav topbar-nav">
			<li class="nav-item"><a class="nav-link" href="/MediTrack/public/dashboard.php">Dashboard</a></li>
			<li class="nav-item"><a class="nav-link" href="/MediTrack/public/add_medication.php">Medications</a></li>
			<li class="nav-item"><a class="nav-link active" href="/MediTrack/public/reports.php">Reports</a></li>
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
				<a class="list-group-item" href="/MediTrack/public/dashboard.php">Dashboard</a>
				<a class="list-group-item" href="/MediTrack/public/add_medication.php">Medications</a>
				<a class="list-group-item active" href="/MediTrack/public/reports.php">Reports</a>
				<a class="list-group-item" href="/MediTrack/public/settings.php">Settings</a>
				<a class="list-group-item" href="/MediTrack/public/logout.php">Logout</a>
			</div>
		</aside>
		<main class="content">
			<div class="page-header d-flex justify-content-between align-items-center">
				<h3 class="mb-0">Medication Reports</h3>
				<div class="text-muted small"><?php echo htmlspecialchars($from); ?> to <?php echo htmlspecialchars($to); ?></div>
			</div>

			<!-- Summary Cards -->
			<div class="row g-3 mb-4">
				<div class="col-md-3">
					<div class="card shadow-sm border-start border-primary border-4">
						<div class="card-body text-center">
							<div class="text-muted small mb-1">Adherence Rate</div>
							<div class="h3 mb-0 text-primary fw-bold"><?php echo (int)$adherence; ?>%</div>
							<?php if ($adherence >= 80): ?>
								<div class="text-success small">Excellent!</div>
							<?php elseif ($adherence >= 60): ?>
								<div class="text-warning small">Good</div>
							<?php else: ?>
								<div class="text-danger small">Needs Improvement</div>
							<?php endif; ?>
						</div>
					</div>
				</div>
				<div class="col-md-3">
					<div class="card shadow-sm border-start border-info border-4">
						<div class="card-body text-center">
							<div class="text-muted small mb-1">Total Scheduled</div>
							<div class="h4 mb-0 fw-bold"><?php echo (int)$s['total']; ?></div>
							<div class="text-muted small">doses</div>
						</div>
					</div>
				</div>
				<div class="col-md-3">
					<div class="card shadow-sm border-start border-success border-4">
						<div class="card-body text-center">
							<div class="text-muted small mb-1">Taken</div>
							<div class="h4 mb-0 text-success fw-bold"><?php echo (int)$s['taken']; ?></div>
							<div class="text-muted small"><?php echo $s['total'] > 0 ? round(($s['taken']/$s['total'])*100) . '%' : '0%'; ?></div>
						</div>
					</div>
				</div>
				<div class="col-md-3">
					<div class="card shadow-sm border-start border-danger border-4">
						<div class="card-body text-center">
							<div class="text-muted small mb-1">Missed</div>
							<div class="h4 mb-0 text-danger fw-bold"><?php echo (int)$s['missed']; ?></div>
							<div class="text-muted small"><?php echo $s['total'] > 0 ? round(($s['missed']/$s['total'])*100) . '%' : '0%'; ?></div>
						</div>
					</div>
				</div>
			</div>

			<!-- Filters -->
			<form class="card shadow-sm p-3 mb-4" method="get">
				<div class="row g-3 align-items-end">
					<div class="col-md-2">
						<label class="form-label fw-semibold">Quick Presets</label>
						<select class="form-select" name="preset" onchange="this.form.submit()">
							<option value="">Custom Range</option>
							<option value="7days" <?php echo $preset==='7days'?'selected':''; ?>>Last 7 Days</option>
							<option value="30days" <?php echo $preset==='30days'?'selected':''; ?>>Last 30 Days</option>
							<option value="90days" <?php echo $preset==='90days'?'selected':''; ?>>Last 90 Days</option>
							<option value="this_month" <?php echo $preset==='this_month'?'selected':''; ?>>This Month</option>
							<option value="last_month" <?php echo $preset==='last_month'?'selected':''; ?>>Last Month</option>
						</select>
					</div>
					<div class="col-md-2">
						<label class="form-label fw-semibold">From Date</label>
						<input type="date" class="form-control" name="from" value="<?php echo htmlspecialchars($from); ?>">
					</div>
					<div class="col-md-2">
						<label class="form-label fw-semibold">To Date</label>
						<input type="date" class="form-control" name="to" value="<?php echo htmlspecialchars($to); ?>">
					</div>
					<div class="col-md-3">
						<label class="form-label fw-semibold">Medication</label>
						<select class="form-select" name="med">
							<option value="0">All Medications</option>
							<?php foreach ($medOptions as $m): ?>
								<option value="<?php echo (int)$m['id']; ?>" <?php echo $med===(int)$m['id']?'selected':''; ?>><?php echo htmlspecialchars($m['medicine_name']); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div class="col-md-3">
						<button class="btn btn-primary me-2" type="submit">
							<svg width="16" height="16" fill="currentColor" class="me-1">
								<path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001c.03.04.062.078.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1.007 1.007 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0z"/>
							</svg>
							Filter
						</button>
						<a href="?<?php echo http_build_query(array_merge($_GET, ['export' => 'csv'])); ?>" class="btn btn-outline-success">
							<svg width="16" height="16" fill="currentColor" class="me-1">
								<path d="M8.5 1.5a.5.5 0 0 0-1 0v1.5H6a.5.5 0 0 0 0 1h1.5V5a.5.5 0 0 0 1 0V4h1.5a.5.5 0 0 0 0-1H8.5V1.5zM2 2a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H2zm12 1a1 1 0 0 1 1 1v8a1 1 0 0 1-1 1H2a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h12z"/>
							</svg>
							Export CSV
						</a>
					</div>
				</div>
			</form>

			<!-- Chart -->
			<?php if (!empty($chartRows)): ?>
			<div class="card shadow-sm p-4 mb-4">
				<div class="d-flex justify-content-between align-items-center mb-3">
					<h5 class="mb-0">Weekly Adherence Trend</h5>
					<div class="text-muted small">
						<span class="badge bg-primary me-2">Average: <?php echo round(array_sum($values) / count($values)); ?>%</span>
						<span class="badge bg-success">Best: <?php echo max($values); ?>%</span>
					</div>
				</div>
				<div style="height: 350px;">
					<canvas id="chart"></canvas>
				</div>
			</div>
			<?php endif; ?>

			<!-- Data Table -->
			<div class="card shadow-sm">
				<div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center">
					<h5 class="mb-0">Medication History</h5>
					<?php if (!empty($rows)): ?>
						<div class="text-muted small">
							Showing <?php echo count($rows); ?> records
							<?php if (count($rows) >= 200): ?>
								(limited to 200 most recent)
							<?php endif; ?>
						</div>
					<?php endif; ?>
				</div>
				<div class="card-body p-0">
					<?php if (empty($rows)): ?>
						<div class="text-center py-5">
							<div class="text-muted mb-3">
								<svg width="48" height="48" fill="currentColor" class="text-muted mb-3">
									<path d="M8 4a4 4 0 0 0-4 4v8a4 4 0 0 0 4 4h8a4 4 0 0 0 4-4V8a4 4 0 0 0-4-4H8zm0 1a3 3 0 0 1 3-3h8a3 3 0 0 1 3 3v8a3 3 0 0 1-3 3H8a3 3 0 0 1-3-3V8a3 3 0 0 1 3-3z"/>
								</svg>
							</div>
							<div class="text-muted">No medication records found for the selected period.</div>
							<div class="text-muted small mt-2">Try adjusting your date range or medication filter.</div>
						</div>
					<?php else: ?>
						<div class="table-responsive">
							<table class="table table-hover mb-0 align-middle">
								<thead class="table-light">
									<tr>
										<th style="width:140px" class="fw-semibold">Date</th>
										<th class="fw-semibold">Medication</th>
										<th class="fw-semibold">Dosage</th>
										<th style="width:120px" class="fw-semibold">Status</th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ($rows as $r): ?>
										<tr>
											<td class="fw-medium">
												<?php 
													$date = new DateTime($r['date']);
													echo $date->format('M j, Y');
												?>
											</td>
											<td><?php echo htmlspecialchars($r['medicine_name']); ?></td>
											<td class="text-muted"><?php echo htmlspecialchars($r['dosage']); ?></td>
											<td>
												<span class="badge bg-<?php echo $r['status']==='taken'?'success':($r['status']==='missed'?'danger':'secondary'); ?> text-capitalize px-3 py-2">
													<?php echo htmlspecialchars($r['status']); ?>
												</span>
											</td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
					<?php endif; ?>
				</div>
			</div>
		</main>
	</div>
</div>

<!-- Success/Error Messages -->
<?php if (isset($_SESSION['message'])): ?>
	<div class="toast-container position-fixed top-0 end-0 p-3">
		<div class="toast show" role="alert">
			<div class="toast-header bg-success text-white">
				<strong class="me-auto">Success</strong>
				<button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
			</div>
			<div class="toast-body">
				<?php echo htmlspecialchars($_SESSION['message']); unset($_SESSION['message']); ?>
			</div>
		</div>
	</div>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
	<div class="toast-container position-fixed top-0 end-0 p-3">
		<div class="toast show" role="alert">
			<div class="toast-header bg-danger text-white">
				<strong class="me-auto">Error</strong>
				<button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
			</div>
			<div class="toast-body">
				<?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
			</div>
		</div>
	</div>
<?php endif; ?>
<?php if (!empty($chartRows)): ?>
<script>
const ctx = document.getElementById('chart');
new Chart(ctx, {
	type: 'line',
	data: {
		labels: <?php echo json_encode($labels); ?>,
		datasets: [{ 
			label: 'Adherence %', 
			data: <?php echo json_encode($values); ?>, 
			borderColor: '#2563eb',
			backgroundColor: 'rgba(37, 99, 235, 0.1)',
			tension: 0.4,
			fill: true
		}]
	},
	options: { 
		responsive: true,
		maintainAspectRatio: false,
		scales: { 
			y: { 
				beginAtZero: true, 
				max: 100,
				ticks: {
					callback: function(value) {
						return value + '%';
					},
					stepSize: 20
				},
				grid: {
					color: 'rgba(0,0,0,0.1)'
				}
			},
			x: {
				ticks: {
					maxTicksLimit: 8,
					font: {
						size: 12
					}
				},
				grid: {
					color: 'rgba(0,0,0,0.1)'
				}
			}
		},
		plugins: {
			legend: {
				display: false
			},
			tooltip: {
				callbacks: {
					label: function(context) {
						return 'Adherence: ' + context.parsed.y + '%';
					}
				}
			}
		},
		elements: {
			point: {
				radius: 4,
				hoverRadius: 6
			}
		}
	}
});
</script>
<?php endif; ?>
</body>
</html>


