<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$pdo = get_db();

// Filters (default last 14 days)
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';
$med = (int)($_GET['med'] ?? 0);
if (!$from || !$to) {
    $to = (new DateTime('today'))->format('Y-m-d');
    $from = (new DateTime($to))->modify('-13 days')->format('Y-m-d');
}

// Medications for dropdown
$medsStmt = $pdo->prepare('
    SELECT id, medicine_name 
    FROM medications 
    WHERE user_id = ? 
    ORDER BY medicine_name
');
$medsStmt->execute([$_SESSION['user_id']]);
$medOptions = $medsStmt->fetchAll();

// Common params and optional med filter
$params = [$_SESSION['user_id'], $from, $to];
$medFilterSql = '';
if ($med > 0) {
    $medFilterSql = ' AND m.id = ?';
    $params[] = $med;
}

// Chart data (per-day adherence)
$chartStmt = $pdo->prepare("
    SELECT 
        sl.date,
        SUM(sl.status='taken') AS taken,
        COUNT(*) AS total
    FROM schedule_logs sl
    JOIN medications m ON m.id = sl.medicine_id
    WHERE sl.user_id = ? 
    AND sl.date BETWEEN ? AND ?
    {$medFilterSql}
    GROUP BY sl.date 
    ORDER BY sl.date ASC
");
$chartStmt->execute($params);
$chartRows = $chartStmt->fetchAll();
$labels = array_map(fn($r) => $r['date'], $chartRows);
$values = array_map(fn($r) => (int)round(($r['taken']/$r['total'])*100), $chartRows);

// Summary stats
$summaryStmt = $pdo->prepare("
    SELECT 
        SUM(sl.status='taken') AS taken,
        SUM(sl.status='missed') AS missed,
        COUNT(*) AS total
    FROM schedule_logs sl
    JOIN medications m ON m.id = sl.medicine_id
    WHERE sl.user_id = ? 
    AND sl.date BETWEEN ? AND ?
    {$medFilterSql}
");
$summaryStmt->execute($params);
$s = $summaryStmt->fetch() ?: ['taken'=>0, 'missed'=>0, 'total'=>0];
$adherence = $s['total'] ? round(($s['taken']/$s['total'])*100) : 0;

// Detail table data
$tableStmt = $pdo->prepare("
    SELECT 
        sl.id,
        sl.date,
        m.medicine_name,
        m.dosage,
        sl.status
    FROM schedule_logs sl
    JOIN medications m ON m.id = sl.medicine_id
    WHERE sl.user_id = ? 
    AND sl.date BETWEEN ? AND ?
    {$medFilterSql}
    ORDER BY sl.date DESC, m.medicine_name ASC 
    LIMIT 200
");
$tableStmt->execute($params);
$rows = $tableStmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reports - MediTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/MediTrack/assets/style.css" rel="stylesheet">
	<link href="/MediTrack/assets/style.css" rel="stylesheet">
    <script src="/MediTrack/assets/app.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
</head>
<body class="bg-light">
    <?php include_once __DIR__ . '/nav.php'; ?>
    
    <div class="app-layout">
        <!-- Sidebar -->
        <?php include_once __DIR__ . '/sidebar.php'; ?>
        
        <div class="main-wrapper">
            <div class="container py-4">
                <main class="content">
                    <div class="page-header">
                        <h3>Medication Adherence</h3>
                    </div>

                    <!-- Filters -->
                    <form class="card p-3 mb-3" method="get">
                        <div class="row g-2 align-items-end">
                            <div class="col-md-3">
                                <label class="form-label">From</label>
                                <input type="date" class="form-control" name="from" 
                                       value="<?php echo htmlspecialchars($from); ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">To</label>
                                <input type="date" class="form-control" name="to" 
                                       value="<?php echo htmlspecialchars($to); ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Medication</label>
                                <select class="form-select" name="med">
                                    <option value="0">All Medications</option>
                                    <?php foreach ($medOptions as $m): ?>
                                        <option value="<?php echo (int)$m['id']; ?>" 
                                                <?php echo $med===(int)$m['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($m['medicine_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <button class="btn btn-primary w-100" type="submit">Apply Filter</button>
                            </div>
                        </div>
                    </form>

                    <!-- Summary Cards -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-3">
                            <div class="card p-3 text-center">
                                <div class="muted">Adherence Rate</div>
                                <div class="fs-3 fw-bold"><?php echo (int)$adherence; ?>%</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card p-3 text-center">
                                <div class="muted">Scheduled</div>
                                <div class="fs-5 fw-bold"><?php echo (int)$s['total']; ?></div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card p-3 text-center">
                                <div class="muted">Taken</div>
                                <div class="fs-5 fw-bold text-success"><?php echo (int)$s['taken']; ?></div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card p-3 text-center">
                                <div class="muted">Missed</div>
                                <div class="fs-5 fw-bold text-danger"><?php echo (int)$s['missed']; ?></div>
                            </div>
                        </div>
                    </div>

                    <!-- Chart -->
                    <div class="card p-3 mb-4">
                        <canvas id="chart" height="120"></canvas>
                    </div>

                    <!-- Data Table -->
                    <div class="card p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width:140px">Date</th>
                                        <th>Medication</th>
                                        <th>Dosage</th>
                                        <th style="width:120px">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($rows as $r): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($r['date']); ?></td>
                                            <td><?php echo htmlspecialchars($r['medicine_name']); ?></td>
                                            <td class="text-muted"><?php echo htmlspecialchars($r['dosage']); ?></td>
                                            <td>
                                                <span class="badge bg-<?php echo $r['status']==='taken' ? 'success' : 
                                                    ($r['status']==='missed' ? 'danger' : 'secondary'); ?> text-capitalize">
                                                    <?php echo htmlspecialchars($r['status']); ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </main>
            </div>
        </div>
    </div>

    <!-- Chart Initialization -->
    <script>
        const ctx = document.getElementById('chart');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($labels); ?>,
                datasets: [{
                    label: 'Adherence %',
                    data: <?php echo json_encode($values); ?>,
                    backgroundColor: '#3b82f6'
                }]
            },
            options: {
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100
                    }
                }
            }
        });
    </script>
</body>
</html>