<?php
require_once __DIR__ . '/../includes/auth_enhanced.php';
require_login();

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];
$pdo = get_db();
$message = '';
$error = '';

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['prescription_file'])) {
    $patient_id = (int)($_POST['patient_id'] ?? 0);
    $prescription_number = trim($_POST['prescription_number'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    
    // Validate required fields
    if (empty($prescription_number)) {
        $error = 'Prescription number is required.';
    } elseif ($user_role === 'doctor' && empty($patient_id)) {
        $error = 'Please select a patient.';
    } else {
        // Handle file upload
        $upload_dir = __DIR__ . '/../uploads/prescriptions/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file_extension = pathinfo($_FILES['prescription_file']['name'], PATHINFO_EXTENSION);
        $allowed_extensions = ['pdf', 'jpg', 'jpeg', 'png'];
        
        if (!in_array(strtolower($file_extension), $allowed_extensions)) {
            $error = 'Invalid file type. Only PDF, JPG, JPEG, and PNG files are allowed.';
        } elseif ($_FILES['prescription_file']['size'] > 5 * 1024 * 1024) { // 5MB limit
            $error = 'File size too large. Maximum 5MB allowed.';
        } else {
            $file_name = uniqid() . '_' . time() . '.' . $file_extension;
            $file_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['prescription_file']['tmp_name'], $file_path)) {
                // Create prescription record
                $stmt = $pdo->prepare('
                    INSERT INTO prescriptions (patient_id, doctor_id, prescription_number, issue_date, notes, file_path, status) 
                    VALUES (?, ?, ?, CURDATE(), ?, ?, "active")
                ');
                
                $actual_patient_id = $user_role === 'patient' ? $user_id : $patient_id;
                $doctor_id = $user_role === 'doctor' ? $user_id : null;
                
                if ($stmt->execute([$actual_patient_id, $doctor_id, $prescription_number, $notes, $file_path])) {
                    $message = 'Prescription uploaded successfully!';
                    log_user_action('prescription_uploaded', [
                        'prescription_number' => $prescription_number,
                        'patient_id' => $actual_patient_id
                    ]);
                } else {
                    $error = 'Failed to save prescription record.';
                }
            } else {
                $error = 'Failed to upload file.';
            }
        }
    }
}

// Get prescriptions based on user role
$prescriptions = [];
if ($user_role === 'patient') {
    $stmt = $pdo->prepare('
        SELECT p.*, d.name as doctor_name, d.specialization
        FROM prescriptions p
        LEFT JOIN users d ON p.doctor_id = d.id
        WHERE p.patient_id = ?
        ORDER BY p.created_at DESC
    ');
    $stmt->execute([$user_id]);
    $prescriptions = $stmt->fetchAll();
} elseif ($user_role === 'doctor') {
    $stmt = $pdo->prepare('
        SELECT p.*, u.name as patient_name
        FROM prescriptions p
        JOIN users u ON p.patient_id = u.id
        WHERE p.doctor_id = ?
        ORDER BY p.created_at DESC
    ');
    $stmt->execute([$user_id]);
    $prescriptions = $stmt->fetchAll();
} elseif ($user_role === 'pharmacist') {
    $stmt = $pdo->prepare('
        SELECT p.*, u.name as patient_name, d.name as doctor_name
        FROM prescriptions p
        JOIN users u ON p.patient_id = u.id
        LEFT JOIN users d ON p.doctor_id = d.id
        WHERE p.status = "active"
        ORDER BY p.created_at DESC
    ');
    $stmt->execute();
    $prescriptions = $stmt->fetchAll();
} elseif ($user_role === 'admin') {
    $stmt = $pdo->prepare('
        SELECT p.*, u.name as patient_name, d.name as doctor_name
        FROM prescriptions p
        JOIN users u ON p.patient_id = u.id
        LEFT JOIN users d ON p.doctor_id = d.id
        ORDER BY p.created_at DESC
    ');
    $stmt->execute();
    $prescriptions = $stmt->fetchAll();
}

// Get patients for doctor dropdown
$patients = [];
if ($user_role === 'doctor') {
    $stmt = $pdo->prepare('
        SELECT DISTINCT u.id, u.name, u.email
        FROM prescriptions p
        JOIN users u ON p.patient_id = u.id
        WHERE p.doctor_id = ?
        ORDER BY u.name
    ');
    $stmt->execute([$user_id]);
    $patients = $stmt->fetchAll();
}
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MediTrack - Prescriptions</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/MediTrack/assets/style.css" rel="stylesheet">
    <script src="/MediTrack/assets/app.js" defer></script>
</head>
<body class="bg-light">
<nav class="navbar navbar-light bg-white border-bottom topbar">
    <div class="container d-flex align-items-center justify-content-between">
        <a class="navbar-brand" href="/MediTrack/public/dashboard_enhanced.php">MediTrack</a>
        <ul class="nav topbar-nav">
            <li class="nav-item"><a class="nav-link" href="/MediTrack/public/dashboard_enhanced.php">Dashboard</a></li>
            <?php if ($user_role === 'patient'): ?>
                <li class="nav-item"><a class="nav-link" href="/MediTrack/public/add_medication.php">Medications</a></li>
            <?php elseif ($user_role === 'doctor'): ?>
                <li class="nav-item"><a class="nav-link" href="/MediTrack/public/patients.php">Patients</a></li>
            <?php endif; ?>
            <li class="nav-item"><a class="nav-link active" href="/MediTrack/public/prescriptions.php">Prescriptions</a></li>
            <li class="nav-item"><a class="nav-link" href="/MediTrack/public/reports.php">Reports</a></li>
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
                <?php if ($user_role === 'patient'): ?>
                    <a class="list-group-item" href="/MediTrack/public/add_medication.php">My Medications</a>
                    <a class="list-group-item" href="/MediTrack/public/profile.php">Health Profile</a>
                <?php elseif ($user_role === 'doctor'): ?>
                    <a class="list-group-item" href="/MediTrack/public/patients.php">My Patients</a>
                    <a class="list-group-item" href="/MediTrack/public/schedule.php">Schedule</a>
                <?php elseif ($user_role === 'pharmacist'): ?>
                    <a class="list-group-item" href="/MediTrack/public/inventory.php">Inventory</a>
                    <a class="list-group-item" href="/MediTrack/public/verification.php">Verification</a>
                <?php endif; ?>
                <a class="list-group-item active" href="/MediTrack/public/prescriptions.php">Prescriptions</a>
                <a class="list-group-item" href="/MediTrack/public/reports.php">Reports</a>
                <a class="list-group-item" href="/MediTrack/public/settings.php">Settings</a>
                <a class="list-group-item" href="/MediTrack/public/logout.php">Logout</a>
            </div>
        </aside>
        
        <main class="content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4>Prescriptions</h4>
                <?php if (in_array($user_role, ['patient', 'doctor'])): ?>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#uploadModal">
                        <i class="bi bi-plus-circle"></i> Upload Prescription
                    </button>
                <?php endif; ?>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <!-- Prescriptions List -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <?php if ($user_role === 'patient'): ?>
                            My Prescriptions
                        <?php elseif ($user_role === 'doctor'): ?>
                            Prescriptions I've Written
                        <?php elseif ($user_role === 'pharmacist'): ?>
                            Prescriptions to Verify
                        <?php else: ?>
                            All Prescriptions
                        <?php endif; ?>
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (empty($prescriptions)): ?>
                        <div class="text-center py-4">
                            <i class="bi bi-file-medical" style="font-size: 3rem; color: #ccc;"></i>
                            <p class="text-muted mt-2">No prescriptions found</p>
                            <?php if (in_array($user_role, ['patient', 'doctor'])): ?>
                                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#uploadModal">
                                    Upload First Prescription
                                </button>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Prescription #</th>
                                        <?php if ($user_role === 'doctor'): ?>
                                            <th>Patient</th>
                                        <?php elseif ($user_role === 'pharmacist'): ?>
                                            <th>Patient</th>
                                            <th>Doctor</th>
                                        <?php elseif ($user_role === 'admin'): ?>
                                            <th>Patient</th>
                                            <th>Doctor</th>
                                        <?php endif; ?>
                                        <th>Date</th>
                                        <th>Status</th>
                                        <th>File</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($prescriptions as $prescription): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($prescription['prescription_number']); ?></strong>
                                                <?php if ($prescription['notes']): ?>
                                                    <br><small class="text-muted"><?php echo htmlspecialchars(substr($prescription['notes'], 0, 50)) . (strlen($prescription['notes']) > 50 ? '...' : ''); ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <?php if (in_array($user_role, ['doctor', 'pharmacist', 'admin'])): ?>
                                                <td><?php echo htmlspecialchars($prescription['patient_name']); ?></td>
                                            <?php endif; ?>
                                            <?php if (in_array($user_role, ['pharmacist', 'admin'])): ?>
                                                <td>
                                                    <?php if ($prescription['doctor_name']): ?>
                                                        <?php echo htmlspecialchars($prescription['doctor_name']); ?>
                                                        <?php if ($prescription['specialization']): ?>
                                                            <br><small class="text-muted"><?php echo htmlspecialchars($prescription['specialization']); ?></small>
                                                        <?php endif; ?>
                                                    <?php else: ?>
                                                        <span class="text-muted">Self-uploaded</span>
                                                    <?php endif; ?>
                                                </td>
                                            <?php endif; ?>
                                            <td><?php echo date('M j, Y', strtotime($prescription['issue_date'])); ?></td>
                                            <td>
                                                <span class="badge bg-<?php echo $prescription['status'] === 'active' ? 'success' : ($prescription['status'] === 'expired' ? 'warning' : 'secondary'); ?>">
                                                    <?php echo ucfirst($prescription['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($prescription['file_path']): ?>
                                                    <a href="/MediTrack/uploads/prescriptions/<?php echo basename($prescription['file_path']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                                        <i class="bi bi-download"></i> View
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-muted">No file</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <a href="/MediTrack/public/prescription.php?id=<?php echo $prescription['id']; ?>" class="btn btn-sm btn-outline-info">Details</a>
                                                <?php if ($user_role === 'pharmacist' && $prescription['status'] === 'active'): ?>
                                                    <a href="/MediTrack/public/verify_prescription.php?id=<?php echo $prescription['id']; ?>" class="btn btn-sm btn-success">Verify</a>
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
        </main>
    </div>
</div>

<!-- Upload Modal -->
<?php if (in_array($user_role, ['patient', 'doctor'])): ?>
<div class="modal fade" id="uploadModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Upload Prescription</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="post" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Prescription Number *</label>
                        <input type="text" name="prescription_number" class="form-control" required>
                    </div>
                    
                    <?php if ($user_role === 'doctor'): ?>
                        <div class="mb-3">
                            <label class="form-label">Patient *</label>
                            <select name="patient_id" class="form-select" required>
                                <option value="">Select Patient</option>
                                <?php foreach ($patients as $patient): ?>
                                    <option value="<?php echo $patient['id']; ?>"><?php echo htmlspecialchars($patient['name']); ?> (<?php echo htmlspecialchars($patient['email']); ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label class="form-label">Prescription File *</label>
                        <input type="file" name="prescription_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                        <div class="form-text">Supported formats: PDF, JPG, JPEG, PNG (Max 5MB)</div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-control" rows="3" placeholder="Additional notes about this prescription..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Upload Prescription</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
