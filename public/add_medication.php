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
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Add Medication - MediTrack</title>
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
                                <h3 class="card-title mb-0">Add Medication</h3>
                                <a href="/MediTrack/public/dashboard.php" class="btn btn-outline-secondary btn-sm">
                                    <i class="bi bi-arrow-left"></i> Back to Dashboard
                                </a>
                            </div>

                            <?php if ($message): ?>
                                <div class="alert alert-success">
                                    <i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($message); ?>
                                </div>
                            <?php endif; ?>

                            <form method="post" class="needs-validation" novalidate>
                                <div class="mb-3">
                                    <label class="form-label">Medication Name</label>
                                    <input name="medicine_name" class="form-control" required>
                                    <div class="invalid-feedback">Please enter medication name</div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Dosage</label>
                                    <input name="dosage" class="form-control" placeholder="e.g., 500mg" required>
                                    <div class="invalid-feedback">Please specify dosage</div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Frequency</label>
                                    <select name="frequency" class="form-select">
                                        <option value="daily">Daily</option>
                                        <option value="every_8_hours">Every 8 hours</option>
                                        <option value="every_12_hours">Every 12 hours</option>
                                        <option value="weekly">Weekly</option>
                                    </select>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Start Date</label>
                                        <input type="date" name="start_date" class="form-control" required>
                                        <div class="invalid-feedback">Please select start date</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">End Date</label>
                                        <input type="date" name="end_date" class="form-control">
                                        <div class="text-muted small mt-1">Optional (defaults to 30 days)</div>
                                    </div>
                                </div>

                                <div class="d-flex gap-2">
                                    <button class="btn btn-primary" type="submit">
                                        <i class="bi bi-plus-circle"></i> Add Medication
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

    <script>
    // Form validation
    (function() {
        'use strict';
        const forms = document.querySelectorAll('.needs-validation');
        Array.from(forms).forEach(form => {
            form.addEventListener('submit', event => {
                if (!form.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            }, false);
        });
    })();
    </script>
</body>
</html>


