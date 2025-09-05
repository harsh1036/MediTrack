<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$message = '';
$editing = false;
$current = null;

$pdo = get_db();

// Handle delete
if (isset($_GET['delete'])) {
	$id = (int)$_GET['delete'];
	$stmt = $pdo->prepare('DELETE FROM medications WHERE id = ? AND user_id = ?');
	$stmt->execute([$id, $_SESSION['user_id']]);
	$message = 'Medication deleted.';
}

// If editing, load current medication
if (isset($_GET['edit'])) {
	$editing = true;
	$id = (int)$_GET['edit'];
	$stmt = $pdo->prepare('SELECT * FROM medications WHERE id = ? AND user_id = ? LIMIT 1');
	$stmt->execute([$id, $_SESSION['user_id']]);
	$current = $stmt->fetch();
	if (!$current) { $editing = false; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$medicine_name = trim($_POST['medicine_name'] ?? '');
	$dosage = trim($_POST['dosage'] ?? '');
	$frequency = trim($_POST['frequency'] ?? 'daily');
	$start_date = $_POST['start_date'] ?? '';
	$end_date = $_POST['end_date'] ?? '';
	$time = $_POST['time'] ?? '';
	$instructions = trim($_POST['instructions'] ?? '');
	$med_id = isset($_POST['med_id']) ? (int)$_POST['med_id'] : 0;
	
	// Advanced scheduling parameters
	$frequency_type = $_POST['frequency_type'] ?? 'daily';
	$skip_weekends = isset($_POST['skip_weekends']) ? 1 : 0;
	$skip_holidays = isset($_POST['skip_holidays']) ? 1 : 0;
	$interval_days = isset($_POST['interval_days']) ? (int)$_POST['interval_days'] : null;
	$multiple_times = $_POST['multiple_times'] ?? [];
	$weekly_days = $_POST['weekly_days'] ?? [];

	if ($med_id > 0) {
		// Update existing
		$stmt = $pdo->prepare('UPDATE medications SET medicine_name = ?, dosage = ?, frequency = ?, start_date = ?, end_date = ?, instructions = ? WHERE id = ? AND user_id = ?');
		$stmt->execute([$medicine_name, $dosage, $frequency, $start_date, $end_date ?: null, $instructions ?: null, $med_id, $_SESSION['user_id']]);
		// Optionally update time in schedules if provided
		if ($time) {
			try {
				$pdo->prepare('UPDATE schedules SET `time` = ? WHERE med_id = ?')->execute([$time, $med_id]);
			} catch (PDOException $e) {
				// ignore if schedules missing for legacy entries
			}
		}
		$message = 'Medication updated.';
		$editing = false;
		$current = null;
	} else {
		// Create new medication with advanced scheduling
		if ($medicine_name && $dosage && $start_date) {
			$pdo->beginTransaction();
			try {
				// Insert medication
				$stmt = $pdo->prepare('INSERT INTO medications (user_id, medicine_name, dosage, frequency, start_date, end_date, instructions) VALUES (?, ?, ?, ?, ?, ?, ?)');
				$stmt->execute([$_SESSION['user_id'], $medicine_name, $dosage, $frequency, $start_date, $end_date ?: null, $instructions ?: null]);
				$medicine_id = (int)$pdo->lastInsertId();

				// Create schedule based on frequency type
				$schedule_id = null;
				if ($frequency_type === 'multiple_daily' && !empty($multiple_times)) {
					// Multiple daily doses
					$stmt = $pdo->prepare('INSERT INTO schedules (med_id, frequency_type, `time`, skip_weekends, skip_holidays) VALUES (?, ?, ?, ?, ?)');
					$stmt->execute([$medicine_id, 'multiple_daily', $multiple_times[0], $skip_weekends, $skip_holidays]);
					$schedule_id = (int)$pdo->lastInsertId();
					
					// Add all dose times
					foreach ($multiple_times as $dose_time) {
						if ($dose_time) {
							$stmt = $pdo->prepare('INSERT INTO daily_doses (schedule_id, dose_time, dose_quantity) VALUES (?, ?, ?)');
							$stmt->execute([$schedule_id, $dose_time, 1]);
						}
					}
				} elseif ($frequency_type === 'weekly' && !empty($weekly_days)) {
					// Weekly schedule
					$stmt = $pdo->prepare('INSERT INTO schedules (med_id, frequency_type, `time`, skip_weekends, skip_holidays) VALUES (?, ?, ?, ?, ?)');
					$stmt->execute([$medicine_id, 'weekly', $time, $skip_weekends, $skip_holidays]);
					$schedule_id = (int)$pdo->lastInsertId();
					
					// Add selected days
					foreach ($weekly_days as $day) {
						$stmt = $pdo->prepare('INSERT INTO weekly_schedule_days (schedule_id, day_of_week) VALUES (?, ?)');
						$stmt->execute([$schedule_id, (int)$day]);
					}
				} elseif ($frequency_type === 'custom_interval' && $interval_days > 0) {
					// Custom interval (every X days)
					$stmt = $pdo->prepare('INSERT INTO schedules (med_id, frequency_type, `time`, skip_weekends, skip_holidays, interval_days) VALUES (?, ?, ?, ?, ?, ?)');
					$stmt->execute([$medicine_id, 'custom_interval', $time, $skip_weekends, $skip_holidays, $interval_days]);
					$schedule_id = (int)$pdo->lastInsertId();
				} else {
					// Daily schedule (default)
					$stmt = $pdo->prepare('INSERT INTO schedules (med_id, frequency_type, `time`, skip_weekends, skip_holidays) VALUES (?, ?, ?, ?, ?)');
					$stmt->execute([$medicine_id, 'daily', $time, $skip_weekends, $skip_holidays]);
					$schedule_id = (int)$pdo->lastInsertId();
				}

				// Generate schedule logs based on frequency type
				generateScheduleLogs($pdo, $_SESSION['user_id'], $medicine_id, $schedule_id, $frequency_type, $start_date, $end_date, $skip_weekends, $skip_holidays, $interval_days, $multiple_times, $weekly_days);
				
				$pdo->commit();
				$message = 'Medication added with advanced scheduling.';
			} catch (Exception $e) {
				$pdo->rollback();
				$message = 'Error: ' . $e->getMessage();
			}
		}
	}
}

// Function to generate schedule logs based on frequency type
function generateScheduleLogs($pdo, $user_id, $medicine_id, $schedule_id, $frequency_type, $start_date, $end_date, $skip_weekends, $skip_holidays, $interval_days, $multiple_times, $weekly_days) {
	$from = new DateTime($start_date);
	$to = $end_date ? new DateTime($end_date) : (new DateTime($start_date))->modify('+30 days');
	
	// Get holidays if skip_holidays is enabled
	$holidays = [];
	if ($skip_holidays) {
		$stmt = $pdo->prepare('SELECT holiday_date FROM holidays WHERE holiday_date BETWEEN ? AND ?');
		$stmt->execute([$from->format('Y-m-d'), $to->format('Y-m-d')]);
		$holidays = array_column($stmt->fetchAll(), 'holiday_date');
	}
	
	switch ($frequency_type) {
		case 'multiple_daily':
			// Generate entries for each day with multiple times
			for ($d = clone $from; $d <= $to; $d->modify('+1 day')) {
				if ($skip_weekends && in_array($d->format('w'), ['0', '6'])) continue;
				if ($skip_holidays && in_array($d->format('Y-m-d'), $holidays)) continue;
				
				foreach ($multiple_times as $time) {
					if ($time) {
						$stmt = $pdo->prepare('INSERT INTO schedule_logs (user_id, medicine_id, date, status) VALUES (?, ?, ?, ?)');
						$stmt->execute([$user_id, $medicine_id, $d->format('Y-m-d'), 'pending']);
					}
				}
			}
			break;
			
		case 'weekly':
			// Generate entries only for selected days
			for ($d = clone $from; $d <= $to; $d->modify('+1 day')) {
				$day_of_week = (int)$d->format('w'); // 0=Sunday, 1=Monday, etc.
				if (!in_array($day_of_week, $weekly_days)) continue;
				if ($skip_holidays && in_array($d->format('Y-m-d'), $holidays)) continue;
				
				$stmt = $pdo->prepare('INSERT INTO schedule_logs (user_id, medicine_id, date, status) VALUES (?, ?, ?, ?)');
				$stmt->execute([$user_id, $medicine_id, $d->format('Y-m-d'), 'pending']);
			}
			break;
			
		case 'custom_interval':
			// Generate entries every X days
			$current = clone $from;
			while ($current <= $to) {
				if (!$skip_weekends || !in_array($current->format('w'), ['0', '6'])) {
					if (!$skip_holidays || !in_array($current->format('Y-m-d'), $holidays)) {
						$stmt = $pdo->prepare('INSERT INTO schedule_logs (user_id, medicine_id, date, status) VALUES (?, ?, ?, ?)');
						$stmt->execute([$user_id, $medicine_id, $current->format('Y-m-d'), 'pending']);
					}
				}
				$current->modify("+{$interval_days} days");
			}
			break;
			
		default: // daily
			// Generate entries for each day
			for ($d = clone $from; $d <= $to; $d->modify('+1 day')) {
				if ($skip_weekends && in_array($d->format('w'), ['0', '6'])) continue;
				if ($skip_holidays && in_array($d->format('Y-m-d'), $holidays)) continue;
				
				$stmt = $pdo->prepare('INSERT INTO schedule_logs (user_id, medicine_id, date, status) VALUES (?, ?, ?, ?)');
				$stmt->execute([$user_id, $medicine_id, $d->format('Y-m-d'), 'pending']);
			}
			break;
	}
}

// Fetch user's medications for list and edit
$listStmt = $pdo->prepare('SELECT id, medicine_name, dosage, start_date, end_date, instructions FROM medications WHERE user_id = ? ORDER BY created_at DESC');
$listStmt->execute([$_SESSION['user_id']]);
$myMeds = $listStmt->fetchAll();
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
<nav class="navbar navbar-light bg-white border-bottom topbar"><div class="container d-flex align-items-center justify-content-between"><a class="navbar-brand" href="/MediTrack/public/dashboard.php">MedReminder</a><ul class="nav topbar-nav"><li class="nav-item"><a class="nav-link" href="/MediTrack/public/dashboard.php">Dashboard</a></li><li class="nav-item"><a class="nav-link active" href="/MediTrack/public/add_medication.php">Medications</a></li><li class="nav-item"><a class="nav-link" href="/MediTrack/public/reports.php">Reports</a></li><li class="nav-item"><a class="nav-link" href="/MediTrack/public/settings.php">Settings</a></li></ul><div class="d-flex align-items-center gap-2"><a class="btn btn-outline-danger btn-sm" href="/MediTrack/public/logout.php">Logout</a></div></div></nav>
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
			<div class="card shadow-sm mb-3">
				<div class="card-body">
					<h4 class="mb-3"><?php echo $editing ? 'Edit Medication' : 'Add Medication'; ?></h4>
					<?php if ($message): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
					<form method="post">
						<?php if ($editing && $current): ?>
							<input type="hidden" name="med_id" value="<?php echo (int)$current['id']; ?>">
						<?php endif; ?>
						<div class="mb-3">
							<label class="form-label">Medication Name</label>
							<input name="medicine_name" class="form-control" required value="<?php echo htmlspecialchars($current['medicine_name'] ?? ''); ?>">
						</div>
						<div class="mb-3">
							<label class="form-label">Dosage</label>
							<input name="dosage" class="form-control" placeholder="e.g., 500mg" required value="<?php echo htmlspecialchars($current['dosage'] ?? ''); ?>">
						</div>
						<div class="mb-3">
							<label class="form-label">Frequency Type</label>
							<select name="frequency_type" class="form-select" id="frequencyType" onchange="toggleFrequencyOptions()">
								<option value="daily">Daily</option>
								<option value="multiple_daily">Multiple Times Daily</option>
								<option value="weekly">Weekly (Specific Days)</option>
								<option value="custom_interval">Custom Interval</option>
							</select>
						</div>
						
						<!-- Multiple Daily Doses -->
						<div id="multipleDailyOptions" class="mb-3" style="display: none;">
							<label class="form-label">Daily Dose Times</label>
							<div id="doseTimes">
								<div class="input-group mb-2">
									<input type="time" name="multiple_times[]" class="form-control" placeholder="Time">
									<button type="button" class="btn btn-outline-danger" onclick="removeDoseTime(this)">Remove</button>
								</div>
							</div>
							<button type="button" class="btn btn-sm btn-outline-primary" onclick="addDoseTime()">Add Another Time</button>
							<div class="form-text">Add multiple times for the same day (e.g., 8:00 AM, 2:00 PM, 8:00 PM)</div>
						</div>
						
						<!-- Weekly Schedule -->
						<div id="weeklyOptions" class="mb-3" style="display: none;">
							<label class="form-label">Select Days</label>
							<div class="row">
								<div class="col-6">
									<div class="form-check">
										<input class="form-check-input" type="checkbox" name="weekly_days[]" value="1" id="monday">
										<label class="form-check-label" for="monday">Monday</label>
									</div>
									<div class="form-check">
										<input class="form-check-input" type="checkbox" name="weekly_days[]" value="2" id="tuesday">
										<label class="form-check-label" for="tuesday">Tuesday</label>
									</div>
									<div class="form-check">
										<input class="form-check-input" type="checkbox" name="weekly_days[]" value="3" id="wednesday">
										<label class="form-check-label" for="wednesday">Wednesday</label>
									</div>
									<div class="form-check">
										<input class="form-check-input" type="checkbox" name="weekly_days[]" value="4" id="thursday">
										<label class="form-check-label" for="thursday">Thursday</label>
									</div>
								</div>
								<div class="col-6">
									<div class="form-check">
										<input class="form-check-input" type="checkbox" name="weekly_days[]" value="5" id="friday">
										<label class="form-check-label" for="friday">Friday</label>
									</div>
									<div class="form-check">
										<input class="form-check-input" type="checkbox" name="weekly_days[]" value="6" id="saturday">
										<label class="form-check-label" for="saturday">Saturday</label>
									</div>
									<div class="form-check">
										<input class="form-check-input" type="checkbox" name="weekly_days[]" value="0" id="sunday">
										<label class="form-check-label" for="sunday">Sunday</label>
									</div>
								</div>
							</div>
						</div>
						
						<!-- Custom Interval -->
						<div id="customIntervalOptions" class="mb-3" style="display: none;">
							<label class="form-label">Interval Days</label>
							<input type="number" name="interval_days" class="form-control" min="1" max="30" placeholder="e.g., 2 for every 2 days">
							<div class="form-text">Enter number of days between doses (e.g., 2 = every 2 days, 3 = every 3 days)</div>
						</div>
						<div class="row g-2 mb-3">
							<div class="col">
								<label class="form-label">Start Date</label>
								<input type="date" name="start_date" class="form-control" required value="<?php echo htmlspecialchars($current['start_date'] ?? ''); ?>">
							</div>
							<div class="col">
								<label class="form-label">End Date</label>
								<input type="date" name="end_date" class="form-control" value="<?php echo htmlspecialchars($current['end_date'] ?? ''); ?>">
							</div>
						</div>
						<div class="mb-3" id="singleTimeOption">
							<label class="form-label">Time of Day</label>
							<input type="time" name="time" class="form-control" <?php echo $editing?'':'required'; ?> value="<?php echo htmlspecialchars($current['time'] ?? ''); ?>">
							<div class="form-text">We'll notify you before this time based on your settings.</div>
						</div>
						
						<!-- Skip Options -->
						<div class="mb-3">
							<label class="form-label">Skip Options</label>
							<div class="form-check">
								<input class="form-check-input" type="checkbox" name="skip_weekends" id="skipWeekends">
								<label class="form-check-label" for="skipWeekends">Skip Weekends (Saturday & Sunday)</label>
							</div>
							<div class="form-check">
								<input class="form-check-input" type="checkbox" name="skip_holidays" id="skipHolidays">
								<label class="form-check-label" for="skipHolidays">Skip Holidays</label>
							</div>
							<div class="form-text">When enabled, medication will not be scheduled on weekends or holidays.</div>
						</div>
						<div class="mb-3">
							<label class="form-label">Instructions</label>
							<textarea name="instructions" class="form-control" rows="2" placeholder="e.g., Take after food."><?php echo htmlspecialchars($current['instructions'] ?? ''); ?></textarea>
							<div class="form-text">Examples: before food, after food, with water, etc.</div>
						</div>
						<button class="btn btn-success" type="submit"><?php echo $editing ? 'Update' : 'Save'; ?></button>
						<?php if ($editing): ?><a class="btn btn-secondary" href="/MediTrack/public/add_medication.php">Cancel</a><?php else: ?><a class="btn btn-secondary" href="/MediTrack/public/dashboard.php">Cancel</a><?php endif; ?>
					</form>
				</div>
			</div>

			<div class="card shadow-sm">
				<div class="card-body">
					<h5 class="mb-3">Your Prescriptions</h5>
					<?php if (!$myMeds): ?>
						<div class="text-muted">No medications yet.</div>
					<?php else: ?>
						<div class="table-responsive">
							<table class="table table-hover align-middle mb-0">
								<thead class="table-light">
									<tr>
										<th>Name</th>
										<th>Dosage</th>
										<th>Start</th>
										<th>End</th>
										<th>Instructions</th>
										<th style="width:160px">Actions</th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ($myMeds as $m): ?>
										<tr>
											<td><?php echo htmlspecialchars($m['medicine_name']); ?></td>
											<td class="text-muted"><?php echo htmlspecialchars($m['dosage']); ?></td>
											<td><?php echo htmlspecialchars($m['start_date']); ?></td>
											<td><?php echo htmlspecialchars($m['end_date'] ?? ''); ?></td>
											<td class="text-muted"><?php echo htmlspecialchars($m['instructions'] ?? ''); ?></td>
											<td>
												<a class="btn btn-sm btn-outline-primary" href="/MediTrack/public/add_medication.php?edit=<?php echo (int)$m['id']; ?>">Edit</a>
												<a class="btn btn-sm btn-outline-danger" href="/MediTrack/public/add_medication.php?delete=<?php echo (int)$m['id']; ?>" onclick="return confirm('Delete this medication?');">Delete</a>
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

<script>
function toggleFrequencyOptions() {
	const frequencyType = document.getElementById('frequencyType').value;
	const multipleDailyOptions = document.getElementById('multipleDailyOptions');
	const weeklyOptions = document.getElementById('weeklyOptions');
	const customIntervalOptions = document.getElementById('customIntervalOptions');
	const singleTimeOption = document.getElementById('singleTimeOption');
	
	// Hide all options first
	multipleDailyOptions.style.display = 'none';
	weeklyOptions.style.display = 'none';
	customIntervalOptions.style.display = 'none';
	singleTimeOption.style.display = 'none';
	
	// Show relevant options
	switch(frequencyType) {
		case 'multiple_daily':
			multipleDailyOptions.style.display = 'block';
			break;
		case 'weekly':
			weeklyOptions.style.display = 'block';
			singleTimeOption.style.display = 'block';
			break;
		case 'custom_interval':
			customIntervalOptions.style.display = 'block';
			singleTimeOption.style.display = 'block';
			break;
		default: // daily
			singleTimeOption.style.display = 'block';
			break;
	}
}

function addDoseTime() {
	const doseTimes = document.getElementById('doseTimes');
	const newDoseTime = document.createElement('div');
	newDoseTime.className = 'input-group mb-2';
	newDoseTime.innerHTML = `
		<input type="time" name="multiple_times[]" class="form-control" placeholder="Time">
		<button type="button" class="btn btn-outline-danger" onclick="removeDoseTime(this)">Remove</button>
	`;
	doseTimes.appendChild(newDoseTime);
}

function removeDoseTime(button) {
	button.parentElement.remove();
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
	toggleFrequencyOptions();
});
</script>
</body>
</html>



