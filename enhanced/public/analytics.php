<?php
require_once __DIR__ . '/../includes/auth_enhanced.php';
require_login();

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];
$pdo = get_db();

// Get date range from URL parameters
$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$end_date = $_GET['end_date'] ?? date('Y-m-d');
$medication_id = $_GET['medication_id'] ?? '';

// Get analytics data
$analytics_data = getAnalyticsData($user_id, $user_role, $start_date, $end_date, $medication_id);

function getAnalyticsData($user_id, $user_role, $start_date, $end_date, $medication_id) {
    global $pdo;
    $data = [];
    
    if ($user_role === 'patient') {
        // Patient analytics
        $data = getPatientAnalytics($user_id, $start_date, $end_date, $medication_id);
    } elseif ($user_role === 'doctor') {
        // Doctor analytics
        $data = getDoctorAnalytics($user_id, $start_date, $end_date);
    } elseif ($user_role === 'pharmacist') {
        // Pharmacist analytics
        $data = getPharmacistAnalytics($user_id, $start_date, $end_date);
    } elseif ($user_role === 'admin') {
        // Admin analytics
        $data = getAdminAnalytics($start_date, $end_date);
    }
    
    return $data;
}

function getPatientAnalytics($user_id, $start_date, $end_date, $medication_id) {
    global $pdo;
    $data = [];
    
    // Overall adherence stats
    $stmt = $pdo->prepare('
        SELECT 
            COUNT(*) as total_doses,
            SUM(CASE WHEN status = "taken" THEN 1 ELSE 0 END) as taken_doses,
            SUM(CASE WHEN status = "missed" THEN 1 ELSE 0 END) as missed_doses,
            SUM(CASE WHEN status = "pending" THEN 1 ELSE 0 END) as pending_doses
        FROM schedule_logs 
        WHERE user_id = ? AND date BETWEEN ? AND ?
        ' . ($medication_id ? 'AND medication_id = ?' : '')
    );
    
    $params = [$user_id, $start_date, $end_date];
    if ($medication_id) {
        $params[] = $medication_id;
    }
    $stmt->execute($params);
    $data['overall_stats'] = $stmt->fetch();
    
    // Daily adherence trend
    $stmt = $pdo->prepare('
        SELECT 
            date,
            COUNT(*) as total_doses,
            SUM(CASE WHEN status = "taken" THEN 1 ELSE 0 END) as taken_doses,
            ROUND((SUM(CASE WHEN status = "taken" THEN 1 ELSE 0 END) / COUNT(*)) * 100, 2) as adherence_percentage
        FROM schedule_logs 
        WHERE user_id = ? AND date BETWEEN ? AND ?
        ' . ($medication_id ? 'AND medication_id = ?' : '') . '
        GROUP BY date
        ORDER BY date
    ');
    $stmt->execute($params);
    $data['daily_trend'] = $stmt->fetchAll();
    
    // Medication-specific stats
    $stmt = $pdo->prepare('
        SELECT 
            m.medicine_name,
            COUNT(sl.id) as total_doses,
            SUM(CASE WHEN sl.status = "taken" THEN 1 ELSE 0 END) as taken_doses,
            ROUND((SUM(CASE WHEN sl.status = "taken" THEN 1 ELSE 0 END) / COUNT(sl.id)) * 100, 2) as adherence_percentage
        FROM schedule_logs sl
        JOIN medications m ON sl.medication_id = m.id
        WHERE sl.user_id = ? AND sl.date BETWEEN ? AND ?
        GROUP BY m.id, m.medicine_name
        ORDER BY adherence_percentage DESC
    ');
    $stmt->execute([$user_id, $start_date, $end_date]);
    $data['medication_stats'] = $stmt->fetchAll();
    
    // Time-based adherence patterns
    $stmt = $pdo->prepare('
        SELECT 
            HOUR(scheduled_time) as hour,
            COUNT(*) as total_doses,
            SUM(CASE WHEN status = "taken" THEN 1 ELSE 0 END) as taken_doses,
            ROUND((SUM(CASE WHEN status = "taken" THEN 1 ELSE 0 END) / COUNT(*)) * 100, 2) as adherence_percentage
        FROM schedule_logs 
        WHERE user_id = ? AND date BETWEEN ? AND ?
        ' . ($medication_id ? 'AND medication_id = ?' : '') . '
        GROUP BY HOUR(scheduled_time)
        ORDER BY hour
    ');
    $stmt->execute($params);
    $data['hourly_patterns'] = $stmt->fetchAll();
    
    // Weekly patterns
    $stmt = $pdo->prepare('
        SELECT 
            DAYOFWEEK(date) as day_of_week,
            COUNT(*) as total_doses,
            SUM(CASE WHEN status = "taken" THEN 1 ELSE 0 END) as taken_doses,
            ROUND((SUM(CASE WHEN status = "taken" THEN 1 ELSE 0 END) / COUNT(*)) * 100, 2) as adherence_percentage
        FROM schedule_logs 
        WHERE user_id = ? AND date BETWEEN ? AND ?
        ' . ($medication_id ? 'AND medication_id = ?' : '') . '
        GROUP BY DAYOFWEEK(date)
        ORDER BY day_of_week
    ');
    $stmt->execute($params);
    $data['weekly_patterns'] = $stmt->fetchAll();
    
    return $data;
}

function getDoctorAnalytics($user_id, $start_date, $end_date) {
    global $pdo;
    $data = [];
    
    // Patient adherence overview
    $stmt = $pdo->prepare('
        SELECT 
            u.name as patient_name,
            COUNT(sl.id) as total_doses,
            SUM(CASE WHEN sl.status = "taken" THEN 1 ELSE 0 END) as taken_doses,
            ROUND((SUM(CASE WHEN sl.status = "taken" THEN 1 ELSE 0 END) / COUNT(sl.id)) * 100, 2) as adherence_percentage
        FROM schedule_logs sl
        JOIN medications m ON sl.medication_id = m.id
        JOIN users u ON m.user_id = u.id
        WHERE m.prescribed_by = ? AND sl.date BETWEEN ? AND ?
        GROUP BY u.id, u.name
        ORDER BY adherence_percentage ASC
    ');
    $stmt->execute([$user_id, $start_date, $end_date]);
    $data['patient_adherence'] = $stmt->fetchAll();
    
    // Prescription statistics
    $stmt = $pdo->prepare('
        SELECT 
            COUNT(*) as total_prescriptions,
            SUM(CASE WHEN status = "active" THEN 1 ELSE 0 END) as active_prescriptions,
            SUM(CASE WHEN status = "expired" THEN 1 ELSE 0 END) as expired_prescriptions
        FROM prescriptions 
        WHERE doctor_id = ? AND issue_date BETWEEN ? AND ?
    ');
    $stmt->execute([$user_id, $start_date, $end_date]);
    $data['prescription_stats'] = $stmt->fetch();
    
    return $data;
}

function getPharmacistAnalytics($user_id, $start_date, $end_date) {
    global $pdo;
    $data = [];
    
    // Prescription verification stats
    $stmt = $pdo->prepare('
        SELECT 
            COUNT(*) as total_prescriptions,
            SUM(CASE WHEN status = "active" THEN 1 ELSE 0 END) as pending_verification,
            SUM(CASE WHEN status = "verified" THEN 1 ELSE 0 END) as verified_prescriptions
        FROM prescriptions 
        WHERE issue_date BETWEEN ? AND ?
    ');
    $stmt->execute([$start_date, $end_date]);
    $data['verification_stats'] = $stmt->fetch();
    
    return $data;
}

function getAdminAnalytics($start_date, $end_date) {
    global $pdo;
    $data = [];
    
    // User statistics
    $stmt = $pdo->prepare('
        SELECT 
            role,
            COUNT(*) as count
        FROM users 
        WHERE created_at BETWEEN ? AND ?
        GROUP BY role
    ');
    $stmt->execute([$start_date, $end_date]);
    $data['user_stats'] = $stmt->fetchAll();
    
    // System usage statistics
    $stmt = $pdo->prepare('
        SELECT 
            COUNT(*) as total_medications,
            COUNT(DISTINCT user_id) as active_users,
            SUM(CASE WHEN status = "taken" THEN 1 ELSE 0 END) as total_doses_taken
        FROM schedule_logs 
        WHERE date BETWEEN ? AND ?
    ');
    $stmt->execute([$start_date, $end_date]);
    $data['usage_stats'] = $stmt->fetch();
    
    return $data;
}

// Get medications for filter dropdown
$stmt = $pdo->prepare('SELECT id, medicine_name FROM medications WHERE user_id = ? ORDER BY medicine_name');
$stmt->execute([$user_id]);
$medications = $stmt->fetchAll();
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MediTrack - Analytics</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/MediTrack/assets/style.css" rel="stylesheet">
    <script src="/MediTrack/assets/app.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-light">
<nav class="navbar navbar-light bg-white border-bottom topbar">
    <div class="container d-flex align-items-center justify-content-between">
        <a class="navbar-brand" href="/MediTrack/public/dashboard_enhanced.php">MediTrack</a>
        <ul class="nav topbar-nav">
            <li class="nav-item"><a class="nav-link" href="/MediTrack/public/dashboard_enhanced.php">Dashboard</a></li>
            <li class="nav-item"><a class="nav-link" href="/MediTrack/public/add_medication_enhanced.php">Medications</a></li>
            <li class="nav-item"><a class="nav-link" href="/MediTrack/public/prescriptions.php">Prescriptions</a></li>
            <li class="nav-item"><a class="nav-link active" href="/MediTrack/public/analytics.php">Analytics</a></li>
            <li class="nav-item"><a class="nav-link" href="/MediTrack/public/settings.php">Settings</a></li>
        </ul>
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-<?php echo $user_role === 'patient' ? 'primary' : ($user_role === 'doctor' ? 'success' : ($user_role === 'pharmacist' ? 'info' : 'warning')); ?>">
                <?php echo ucfirst($user_role); ?>
            </span>
            <span class="muted d-none d-md-inline">Hello, <?php echo htmlspecialchars($_SESSION['user_name'] ?? ''); ?></span>
            <a class="btn btn-outline-danger btn-sm" href="/MediTrack/public/logout.php">Logout</a>
        </div>
    </div>
</nav>

<div class="container py-4">
    <div class="layout">
        <aside class="sidebar">
            <div class="list-group">
                <a class="list-group-item" href="/MediTrack/public/dashboard_enhanced.php">Dashboard</a>
                <a class="list-group-item" href="/MediTrack/public/add_medication_enhanced.php">My Medications</a>
                <a class="list-group-item" href="/MediTrack/public/prescriptions.php">Prescriptions</a>
                <a class="list-group-item" href="/MediTrack/public/profile.php">Health Profile</a>
                <a class="list-group-item active" href="/MediTrack/public/analytics.php">Analytics</a>
                <a class="list-group-item" href="/MediTrack/public/settings.php">Settings</a>
                <a class="list-group-item" href="/MediTrack/public/logout.php">Logout</a>
            </div>
        </aside>
        
        <main class="content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4>Analytics & Insights</h4>
                <div class="d-flex gap-2">
                    <form method="get" class="d-flex gap-2">
                        <input type="date" name="start_date" class="form-control form-control-sm" value="<?php echo $start_date; ?>">
                        <input type="date" name="end_date" class="form-control form-control-sm" value="<?php echo $end_date; ?>">
                        <?php if ($user_role === 'patient' && !empty($medications)): ?>
                            <select name="medication_id" class="form-select form-select-sm">
                                <option value="">All Medications</option>
                                <?php foreach ($medications as $med): ?>
                                    <option value="<?php echo $med['id']; ?>" <?php echo $medication_id == $med['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($med['medicine_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        <?php endif; ?>
                        <button type="submit" class="btn btn-outline-primary btn-sm">Filter</button>
                    </form>
                </div>
            </div>

            <?php if ($user_role === 'patient'): ?>
                <!-- Patient Analytics -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card bg-primary text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="card-title">Total Doses</h6>
                                        <h3><?php echo $analytics_data['overall_stats']['total_doses'] ?? 0; ?></h3>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="bi bi-pill" style="font-size: 2rem;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-success text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="card-title">Taken</h6>
                                        <h3><?php echo $analytics_data['overall_stats']['taken_doses'] ?? 0; ?></h3>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="bi bi-check-circle" style="font-size: 2rem;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-danger text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="card-title">Missed</h6>
                                        <h3><?php echo $analytics_data['overall_stats']['missed_doses'] ?? 0; ?></h3>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="bi bi-x-circle" style="font-size: 2rem;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-info text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="card-title">Adherence</h6>
                                        <h3><?php 
                                            $total = $analytics_data['overall_stats']['total_doses'] ?? 0;
                                            $taken = $analytics_data['overall_stats']['taken_doses'] ?? 0;
                                            echo $total > 0 ? round(($taken / $total) * 100) : 0;
                                        ?>%</h3>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="bi bi-graph-up" style="font-size: 2rem;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Daily Adherence Trend Chart -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Daily Adherence Trend</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="dailyTrendChart" height="100"></canvas>
                    </div>
                </div>

                <!-- Medication Performance -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Medication Performance</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="medicationChart" height="200"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Hourly Adherence Patterns</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="hourlyChart" height="200"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

            <?php elseif ($user_role === 'doctor'): ?>
                <!-- Doctor Analytics -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card bg-primary text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="card-title">Total Prescriptions</h6>
                                        <h3><?php echo $analytics_data['prescription_stats']['total_prescriptions'] ?? 0; ?></h3>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="bi bi-file-medical" style="font-size: 2rem;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card bg-success text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="card-title">Active Prescriptions</h6>
                                        <h3><?php echo $analytics_data['prescription_stats']['active_prescriptions'] ?? 0; ?></h3>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="bi bi-check-circle" style="font-size: 2rem;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card bg-warning text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="card-title">Expired Prescriptions</h6>
                                        <h3><?php echo $analytics_data['prescription_stats']['expired_prescriptions'] ?? 0; ?></h3>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="bi bi-exclamation-triangle" style="font-size: 2rem;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Patient Adherence Table -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Patient Adherence Overview</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Patient</th>
                                        <th>Total Doses</th>
                                        <th>Taken</th>
                                        <th>Adherence %</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($analytics_data['patient_adherence'] as $patient): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($patient['patient_name']); ?></td>
                                            <td><?php echo $patient['total_doses']; ?></td>
                                            <td><?php echo $patient['taken_doses']; ?></td>
                                            <td><?php echo $patient['adherence_percentage']; ?>%</td>
                                            <td>
                                                <?php
                                                $adherence = $patient['adherence_percentage'];
                                                $status_class = $adherence >= 90 ? 'success' : ($adherence >= 70 ? 'warning' : 'danger');
                                                $status_text = $adherence >= 90 ? 'Excellent' : ($adherence >= 70 ? 'Good' : 'Needs Attention');
                                                ?>
                                                <span class="badge bg-<?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            <?php elseif ($user_role === 'admin'): ?>
                <!-- Admin Analytics -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card bg-primary text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="card-title">Total Medications</h6>
                                        <h3><?php echo $analytics_data['usage_stats']['total_medications'] ?? 0; ?></h3>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="bi bi-pill" style="font-size: 2rem;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card bg-success text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="card-title">Active Users</h6>
                                        <h3><?php echo $analytics_data['usage_stats']['active_users'] ?? 0; ?></h3>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="bi bi-people" style="font-size: 2rem;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card bg-info text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="card-title">Doses Taken</h6>
                                        <h3><?php echo $analytics_data['usage_stats']['total_doses_taken'] ?? 0; ?></h3>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="bi bi-check-circle" style="font-size: 2rem;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- User Distribution Chart -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">User Distribution</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="userDistributionChart" height="100"></canvas>
                    </div>
                </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<script>
// Chart configurations
<?php if ($user_role === 'patient'): ?>
// Daily Trend Chart
const dailyTrendCtx = document.getElementById('dailyTrendChart').getContext('2d');
const dailyTrendData = <?php echo json_encode($analytics_data['daily_trend']); ?>;
new Chart(dailyTrendCtx, {
    type: 'line',
    data: {
        labels: dailyTrendData.map(d => d.date),
        datasets: [{
            label: 'Adherence %',
            data: dailyTrendData.map(d => d.adherence_percentage),
            borderColor: 'rgb(75, 192, 192)',
            backgroundColor: 'rgba(75, 192, 192, 0.2)',
            tension: 0.1
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true,
                max: 100
            }
        }
    }
});

// Medication Performance Chart
const medicationCtx = document.getElementById('medicationChart').getContext('2d');
const medicationData = <?php echo json_encode($analytics_data['medication_stats']); ?>;
new Chart(medicationCtx, {
    type: 'doughnut',
    data: {
        labels: medicationData.map(m => m.medicine_name),
        datasets: [{
            data: medicationData.map(m => m.adherence_percentage),
            backgroundColor: [
                '#FF6384',
                '#36A2EB',
                '#FFCE56',
                '#4BC0C0',
                '#9966FF'
            ]
        }]
    },
    options: {
        responsive: true
    }
});

// Hourly Patterns Chart
const hourlyCtx = document.getElementById('hourlyChart').getContext('2d');
const hourlyData = <?php echo json_encode($analytics_data['hourly_patterns']); ?>;
new Chart(hourlyCtx, {
    type: 'bar',
    data: {
        labels: hourlyData.map(h => h.hour + ':00'),
        datasets: [{
            label: 'Adherence %',
            data: hourlyData.map(h => h.adherence_percentage),
            backgroundColor: 'rgba(54, 162, 235, 0.6)'
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true,
                max: 100
            }
        }
    }
});

<?php elseif ($user_role === 'admin'): ?>
// User Distribution Chart
const userDistCtx = document.getElementById('userDistributionChart').getContext('2d');
const userDistData = <?php echo json_encode($analytics_data['user_stats']); ?>;
new Chart(userDistCtx, {
    type: 'pie',
    data: {
        labels: userDistData.map(u => u.role),
        datasets: [{
            data: userDistData.map(u => u.count),
            backgroundColor: [
                '#FF6384',
                '#36A2EB',
                '#FFCE56',
                '#4BC0C0'
            ]
        }]
    },
    options: {
        responsive: true
    }
});
<?php endif; ?>
</script>

</body>
</html>
