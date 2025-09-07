<?php
require_once __DIR__ . '/../includes/auth_enhanced.php';
require_once __DIR__ . '/../includes/db_enhanced.php';
require_once __DIR__ . '/../includes/layout.php';
require_login();

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];
$dashboard_data = get_dashboard_data($user_id, $user_role);

// Get today's date
$today = date('Y-m-d');
$current_time = date('H:i:s');
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MediTrack - Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/MediTrack/assets/style.css" rel="stylesheet">
    <script src="/MediTrack/assets/app.js" defer></script>
    <script src="/MediTrack/assets/notifications.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-light">
<nav class="navbar navbar-light bg-white border-bottom topbar">
    <div class="container d-flex align-items-center justify-content-between">
        <a class="navbar-brand" href="/MediTrack/public/dashboard_enhanced.php">MediTrack</a>
        <ul class="nav topbar-nav">
            <li class="nav-item"><a class="nav-link active" href="/MediTrack/enhanced/public/dashboard_enhanced.php">Dashboard</a></li>
            <?php if ($user_role === 'patient'): ?>
                <li class="nav-item"><a class="nav-link" href="/MediTrack/enhanced/public/add_medication_enhanced.php">Medications</a></li>
                <li class="nav-item"><a class="nav-link" href="/MediTrack/enhanced/public/prescriptions_enhanced.php">Prescriptions</a></li>
            <?php elseif ($user_role === 'doctor'): ?>
                <li class="nav-item"><a class="nav-link" href="/MediTrack/enhanced/public/patients.php">Patients</a></li>
                <li class="nav-item"><a class="nav-link" href="/MediTrack/enhanced/public/prescriptions_enhanced.php">Prescriptions</a></li>
            <?php elseif ($user_role === 'pharmacist'): ?>
                <li class="nav-item"><a class="nav-link" href="/MediTrack/enhanced/public/prescriptions_enhanced.php">Prescriptions</a></li>
                <li class="nav-item"><a class="nav-link" href="/MediTrack/enhanced/public/inventory.php">Inventory</a></li>
            <?php elseif ($user_role === 'admin'): ?>
                <li class="nav-item"><a class="nav-link" href="/MediTrack/enhanced/public/users.php">Users</a></li>
                <li class="nav-item"><a class="nav-link" href="/MediTrack/enhanced/public/system_enhanced.php">System</a></li>
            <?php endif; ?>
            <li class="nav-item"><a class="nav-link" href="/MediTrack/enhanced/public/reports_enhanced.php">Reports</a></li>
            <li class="nav-item"><a class="nav-link" href="/MediTrack/enhanced/public/settings.php">Settings</a></li>
        </ul>
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-<?php echo $user_role === 'patient' ? 'primary' : ($user_role === 'doctor' ? 'success' : ($user_role === 'pharmacist' ? 'info' : 'warning')); ?>">
                <?php echo ucfirst($user_role); ?>
            </span>
            <span class="muted d-none d-md-inline">Hello, <?php echo htmlspecialchars($_SESSION['user_name'] ?? ''); ?></span>
            <a class="btn btn-outline-danger btn-sm" href="/MediTrack/enhanced/public/logout_enhanced.php">Logout</a>
        </div>
    </div>
</nav>

<div class="container py-4">
    <div class="layout">
        <aside class="sidebar">
            <div class="list-group">
                <a class="list-group-item active" href="/MediTrack/public/dashboard_enhanced.php">Dashboard</a>
                <?php if ($user_role === 'patient'): ?>
                    <a class="list-group-item" href="/MediTrack/enhanced/public/add_medication_enhanced.php">My Medications</a>
                    <a class="list-group-item" href="/MediTrack/enhanced/public/prescriptions_enhanced.php">Prescriptions</a>
                    <a class="list-group-item" href="/MediTrack/enhanced/public/profile_enhanced.php">Health Profile</a>
                <?php elseif ($user_role === 'doctor'): ?>
                    <a class="list-group-item" href="/MediTrack/enhanced/public/patients_enhanced.php">My Patients</a>
                    <a class="list-group-item" href="/MediTrack/enhanced/public/prescriptions_enhanced.php">
                    <a class="list-group-item" href="/MediTrack/enhanced/public/schedule_enhanced.php">Schedule</a>
                <?php elseif ($user_role === 'pharmacist'): ?>
                    <a class="list-group-item" href="/MediTrack/enhanced/public/prescriptions_enhanced.php">Prescriptions</a>
                    <a class="list-group-item" href="/MediTrack/enhanced/public/inventory_enhanced.php">Inventory</a>
                    <a class="list-group-item" href="/MediTrack/enhanced/public/verification_enhanced.php">Verification</a>
                <?php elseif ($user_role === 'admin'): ?>
                    <a class="list-group-item" href="/MediTrack/enhanced/public/users_enhanced.php">User Management</a>
                    <a class="list-group-item" href="/MediTrack/enhanced/public/system_enhanced.php">System Settings</a>
                    <a class="list-group-item" href="/MediTrack/enhanced/public/analytics_enhanced.php">Analytics</a>
                <?php endif; ?>
                <a class="list-group-item" href="/MediTrack/enhanced/public/reports_enhanced.php">Reports</a>
                <a class="list-group-item" href="/MediTrack/enhanced/public/settings_enhanced.php">Settings</a>
                <a class="list-group-item" href="/MediTrack/enhanced/public/logout_enhanced.php">Logout</a>
            </div>
        </aside>
        
        <main class="content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4>Dashboard</h4>
                <div class="text-muted">
                    <i class="bi bi-calendar3"></i> <?php echo date('l, F j, Y'); ?>
                </div>
            </div>

            <?php if ($user_role === 'patient'): ?>
                <!-- Patient Dashboard -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card bg-primary text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="card-title">Today's Doses</h6>
                                        <h3><?php echo count($dashboard_data['medications'] ?? []); ?></h3>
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
                                        <h3><?php echo $dashboard_data['adherence_stats']['taken_doses'] ?? 0; ?></h3>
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
                                        <h3><?php echo $dashboard_data['adherence_stats']['missed_doses'] ?? 0; ?></h3>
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
                                            $total = $dashboard_data['adherence_stats']['total_doses'] ?? 0;
                                            $taken = $dashboard_data['adherence_stats']['taken_doses'] ?? 0;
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

                <!-- Today's Medications -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Today's Medication Schedule</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($dashboard_data['medications'])): ?>
                            <div class="text-center py-4">
                                <i class="bi bi-pill" style="font-size: 3rem; color: #ccc;"></i>
                                <p class="text-muted mt-2">No medications scheduled for today</p>
                                <a href="/MediTrack/public/add_medication.php" class="btn btn-primary">Add Medication</a>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Medication</th>
                                            <th>Dosage</th>
                                            <th>Time</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($dashboard_data['medications'] as $med): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($med['medicine_name']); ?></strong>
                                                    <?php if ($med['generic_name']): ?>
                                                        <br><small class="text-muted"><?php echo htmlspecialchars($med['generic_name']); ?></small>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($med['dosage']); ?></td>
                                                <td><?php echo date('g:i A', strtotime($med['scheduled_time'])); ?></td>
                                                <td>
                                                    <?php
                                                    $status = $med['status'] ?? 'pending';
                                                    $status_class = $status === 'taken' ? 'success' : ($status === 'missed' ? 'danger' : 'warning');
                                                    $status_text = ucfirst($status);
                                                    ?>
                                                    <span class="badge bg-<?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                                                </td>
                                                <td>
                                                    <?php if ($status === 'pending'): ?>
                                                        <a href="/MediTrack/public/mark.php?id=<?php echo $med['id']; ?>&status=taken" class="btn btn-sm btn-success">Mark Taken</a>
                                                        <a href="/MediTrack/public/mark.php?id=<?php echo $med['id']; ?>&status=missed" class="btn btn-sm btn-danger">Mark Missed</a>
                                                    <?php else: ?>
                                                        <small class="text-muted">
                                                            <?php if ($med['actual_time']): ?>
                                                                Taken at <?php echo date('g:i A', strtotime($med['actual_time'])); ?>
                                                            <?php endif; ?>
                                                        </small>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            <?php elseif ($user_role === 'doctor'): ?>
                <!-- Doctor Dashboard -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card bg-primary text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="card-title">Total Patients</h6>
                                        <h3><?php echo $dashboard_data['patient_count'] ?? 0; ?></h3>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="bi bi-people" style="font-size: 2rem;"></i>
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
                                        <h3><?php echo count($dashboard_data['recent_prescriptions'] ?? []); ?></h3>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="bi bi-file-medical" style="font-size: 2rem;"></i>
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
                                        <h6 class="card-title">Today's Appointments</h6>
                                        <h3>0</h3>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="bi bi-calendar-check" style="font-size: 2rem;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Prescriptions -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Recent Prescriptions</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($dashboard_data['recent_prescriptions'])): ?>
                            <div class="text-center py-4">
                                <i class="bi bi-file-medical" style="font-size: 3rem; color: #ccc;"></i>
                                <p class="text-muted mt-2">No prescriptions yet</p>
                                <a href="/MediTrack/public/prescriptions.php" class="btn btn-primary">Create Prescription</a>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Patient</th>
                                            <th>Prescription #</th>
                                            <th>Date</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($dashboard_data['recent_prescriptions'] as $prescription): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($prescription['patient_name']); ?></td>
                                                <td><?php echo htmlspecialchars($prescription['prescription_number']); ?></td>
                                                <td><?php echo date('M j, Y', strtotime($prescription['issue_date'])); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php echo $prescription['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                                        <?php echo ucfirst($prescription['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <a href="/MediTrack/public/prescription.php?id=<?php echo $prescription['id']; ?>" class="btn btn-sm btn-outline-primary">View</a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            <?php elseif ($user_role === 'pharmacist'): ?>
                <!-- Pharmacist Dashboard -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card bg-primary text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="card-title">Pending Prescriptions</h6>
                                        <h3><?php echo count($dashboard_data['pending_prescriptions'] ?? []); ?></h3>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="bi bi-file-medical" style="font-size: 2rem;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card bg-success text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="card-title">Verified Today</h6>
                                        <h3>0</h3>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="bi bi-check-circle" style="font-size: 2rem;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Pending Prescriptions -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Pending Prescriptions</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($dashboard_data['pending_prescriptions'])): ?>
                            <div class="text-center py-4">
                                <i class="bi bi-file-medical" style="font-size: 3rem; color: #ccc;"></i>
                                <p class="text-muted mt-2">No pending prescriptions</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Patient</th>
                                            <th>Doctor</th>
                                            <th>Prescription #</th>
                                            <th>Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($dashboard_data['pending_prescriptions'] as $prescription): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($prescription['patient_name']); ?></td>
                                                <td><?php echo htmlspecialchars($prescription['doctor_name']); ?></td>
                                                <td><?php echo htmlspecialchars($prescription['prescription_number']); ?></td>
                                                <td><?php echo date('M j, Y', strtotime($prescription['issue_date'])); ?></td>
                                                <td>
                                                    <a href="/MediTrack/public/verify_prescription.php?id=<?php echo $prescription['id']; ?>" class="btn btn-sm btn-primary">Verify</a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            <?php elseif ($user_role === 'admin'): ?>
                <!-- Admin Dashboard -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card bg-primary text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="card-title">Total Users</h6>
                                        <h3><?php echo $dashboard_data['total_users'] ?? 0; ?></h3>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="bi bi-people" style="font-size: 2rem;"></i>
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
                                        <h6 class="card-title">Total Medications</h6>
                                        <h3><?php echo $dashboard_data['total_medications'] ?? 0; ?></h3>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="bi bi-pill" style="font-size: 2rem;"></i>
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
                                        <h6 class="card-title">Total Prescriptions</h6>
                                        <h3><?php echo $dashboard_data['total_prescriptions'] ?? 0; ?></h3>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="bi bi-file-medical" style="font-size: 2rem;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- System Overview -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">System Overview</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6>User Distribution</h6>
                                <canvas id="userChart" width="400" height="200"></canvas>
                            </div>
                            <div class="col-md-6">
                                <h6>Recent Activity</h6>
                                <div class="list-group">
                                    <div class="list-group-item">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h6 class="mb-1">System Started</h6>
                                            <small>Just now</small>
                                        </div>
                                        <p class="mb-1">MediTrack system is running normally.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Quick Actions -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Quick Actions</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <?php if ($user_role === 'patient'): ?>
                            <div class="col-md-3">
                                <a href="/MediTrack/public/add_medication.php" class="btn btn-outline-primary w-100 mb-2">
                                    <i class="bi bi-plus-circle"></i> Add Medication
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="/MediTrack/public/profile.php" class="btn btn-outline-info w-100 mb-2">
                                    <i class="bi bi-person"></i> Health Profile
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="/MediTrack/public/reports.php" class="btn btn-outline-success w-100 mb-2">
                                    <i class="bi bi-graph-up"></i> View Reports
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="/MediTrack/public/settings.php" class="btn btn-outline-secondary w-100 mb-2">
                                    <i class="bi bi-gear"></i> Settings
                                </a>
                            </div>
                        <?php elseif ($user_role === 'doctor'): ?>
                            <div class="col-md-3">
                                <a href="/MediTrack/public/prescriptions.php" class="btn btn-outline-primary w-100 mb-2">
                                    <i class="bi bi-plus-circle"></i> Create Prescription
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="/MediTrack/public/patients.php" class="btn btn-outline-info w-100 mb-2">
                                    <i class="bi bi-people"></i> View Patients
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="/MediTrack/public/reports.php" class="btn btn-outline-success w-100 mb-2">
                                    <i class="bi bi-graph-up"></i> Analytics
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="/MediTrack/public/schedule.php" class="btn btn-outline-warning w-100 mb-2">
                                    <i class="bi bi-calendar"></i> Schedule
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
// Chart for admin dashboard
<?php if ($user_role === 'admin'): ?>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('userChart').getContext('2d');
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Patients', 'Doctors', 'Pharmacists', 'Admins'],
            datasets: [{
                data: [<?php echo $dashboard_data['total_users'] ?? 0; ?>, 0, 0, 1],
                backgroundColor: ['#007bff', '#28a745', '#17a2b8', '#ffc107']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });
});
<?php endif; ?>
</script>

</body>
</html>
