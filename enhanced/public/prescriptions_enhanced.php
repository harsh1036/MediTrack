<?php
require_once __DIR__ . '/../includes/auth_enhanced.php';
require_once __DIR__ . '/../includes/db_enhanced.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/cloud_storage.php';
require_login();

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];
$pdo = get_enhanced_db();
$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'upload_prescription') {
        $prescription_name = trim($_POST['prescription_name'] ?? '');
        $doctor_name = trim($_POST['doctor_name'] ?? '');
        $prescription_date = $_POST['prescription_date'] ?? '';
        $notes = trim($_POST['notes'] ?? '');
        
        if (empty($prescription_name) || empty($_FILES['prescription_file']['name'])) {
            $error = 'Prescription name and file are required.';
        } else {
            try {
                $uploadHandler = new FileUploadHandler();
                $upload_result = $uploadHandler->handleUpload($_FILES['prescription_file'], 'prescriptions');
                
                if ($upload_result['success']) {
                    $stmt = $pdo->prepare('
                        INSERT INTO prescriptions (user_id, prescription_name, doctor_name, prescription_date, file_path, file_name, notes, status, created_at) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, "pending", NOW())
                    ');
                    $stmt->execute([
                        $user_id, 
                        $prescription_name, 
                        $doctor_name, 
                        $prescription_date, 
                        $upload_result['file_path'], 
                        $upload_result['file_name'], 
                        $notes
                    ]);
                    $message = 'Prescription uploaded successfully!';
                    log_user_action('prescription_uploaded', ['prescription_name' => $prescription_name]);
                } else {
                    $error = 'File upload failed: ' . $upload_result['error'];
                }
            } catch (Exception $e) {
                $error = 'Failed to upload prescription: ' . $e->getMessage();
            }
        }
    }
    
    elseif ($action === 'verify_prescription') {
        $prescription_id = (int)($_POST['prescription_id'] ?? 0);
        $verification_status = $_POST['verification_status'] ?? '';
        $verification_notes = trim($_POST['verification_notes'] ?? '');
        
        if ($prescription_id && in_array($verification_status, ['verified', 'rejected'])) {
            $stmt = $pdo->prepare('
                UPDATE prescriptions 
                SET status = ?, verification_notes = ?, verified_by = ?, verified_at = NOW() 
                WHERE id = ?
            ');
            $stmt->execute([$verification_status, $verification_notes, $user_id, $prescription_id]);
            $message = 'Prescription verification updated!';
            log_user_action('prescription_verified', ['prescription_id' => $prescription_id, 'status' => $verification_status]);
        }
    }
    
    elseif ($action === 'delete_prescription') {
        $prescription_id = (int)($_POST['prescription_id'] ?? 0);
        if ($prescription_id) {
            // Get file path for deletion
            $stmt = $pdo->prepare('SELECT file_path FROM prescriptions WHERE id = ? AND user_id = ?');
            $stmt->execute([$prescription_id, $user_id]);
            $prescription = $stmt->fetch();
            
            if ($prescription) {
                // Delete file
                if (file_exists($prescription['file_path'])) {
                    unlink($prescription['file_path']);
                }
                
                // Delete database record
                $stmt = $pdo->prepare('DELETE FROM prescriptions WHERE id = ? AND user_id = ?');
                $stmt->execute([$prescription_id, $user_id]);
                $message = 'Prescription deleted successfully!';
                log_user_action('prescription_deleted', ['prescription_id' => $prescription_id]);
            }
        }
    }
}

// Get prescriptions based on user role
$where_clause = '';
$params = [];

if ($user_role === 'patient') {
    $where_clause = 'WHERE p.user_id = ?';
    $params = [$user_id];
} elseif ($user_role === 'doctor') {
    $where_clause = 'WHERE p.doctor_id = ? OR p.user_id IN (SELECT patient_id FROM doctor_patients WHERE doctor_id = ?)';
    $params = [$user_id, $user_id];
} elseif ($user_role === 'pharmacist') {
    $where_clause = 'WHERE p.status IN ("pending", "verified")';
    $params = [];
} elseif ($user_role === 'admin') {
    $where_clause = '';
    $params = [];
}

$stmt = $pdo->prepare("
    SELECT p.*, u.name as patient_name, u.email as patient_email,
           d.name as doctor_name, d.email as doctor_email,
           v.name as verified_by_name
    FROM prescriptions p
    LEFT JOIN users u ON p.user_id = u.id
    LEFT JOIN users d ON p.doctor_id = d.id
    LEFT JOIN users v ON p.verified_by = v.id
    {$where_clause}
    ORDER BY p.created_at DESC
");
$stmt->execute($params);
$prescriptions = $stmt->fetchAll();

// Get statistics
$stats_stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'verified' THEN 1 ELSE 0 END) as verified,
        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected
    FROM prescriptions 
    " . ($user_role === 'patient' ? 'WHERE user_id = ?' : '')
);
$stats_stmt->execute($user_role === 'patient' ? [$user_id] : []);
$stats = $stats_stmt->fetch();

ob_start();
?>

<?php if ($message): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title">Total</h6>
                        <h3><?php echo $stats['total']; ?></h3>
                    </div>
                    <div class="align-self-center">
                        <i class="bi bi-file-medical" style="font-size: 2rem;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-warning text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="card-title">Pending</h6>
                        <h3><?php echo $stats['pending']; ?></h3>
                    </div>
                    <div class="align-self-center">
                        <i class="bi bi-clock" style="font-size: 2rem;"></i>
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
                        <h6 class="card-title">Verified</h6>
                        <h3><?php echo $stats['verified']; ?></h3>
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
                        <h6 class="card-title">Rejected</h6>
                        <h3><?php echo $stats['rejected']; ?></h3>
                    </div>
                    <div class="align-self-center">
                        <i class="bi bi-x-circle" style="font-size: 2rem;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Upload Form (for patients) -->
    <?php if ($user_role === 'patient'): ?>
        <div class="col-md-4">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="bi bi-cloud-upload"></i> Upload Prescription
                    </h5>
                </div>
                <div class="card-body">
                    <form method="post" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="upload_prescription">
                        
                        <div class="mb-3">
                            <label class="form-label">Prescription Name *</label>
                            <input type="text" name="prescription_name" class="form-control" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Doctor Name</label>
                            <input type="text" name="doctor_name" class="form-control">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Prescription Date</label>
                            <input type="date" name="prescription_date" class="form-control">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Prescription File *</label>
                            <input type="file" name="prescription_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                            <div class="form-text">Accepted formats: PDF, JPG, PNG (Max 10MB)</div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Notes</label>
                            <textarea name="notes" class="form-control" rows="3"></textarea>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-upload"></i> Upload Prescription
                        </button>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Prescriptions List -->
    <div class="col-md-<?php echo $user_role === 'patient' ? '8' : '12'; ?>">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="bi bi-file-medical"></i> Prescriptions
                </h5>
                <div class="d-flex gap-2">
                    <button class="btn btn-outline-primary btn-sm" onclick="window.print()">
                        <i class="bi bi-printer"></i> Print
                    </button>
                </div>
            </div>
            <div class="card-body p-0">
                <?php if (empty($prescriptions)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-file-medical text-muted" style="font-size: 3rem;"></i>
                        <p class="text-muted mt-3">No prescriptions found.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Prescription</th>
                                    <th>Patient</th>
                                    <th>Doctor</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($prescriptions as $prescription): ?>
                                    <tr>
                                        <td>
                                            <div>
                                                <strong><?php echo htmlspecialchars($prescription['prescription_name']); ?></strong>
                                                <?php if ($prescription['notes']): ?>
                                                    <br><small class="text-muted"><?php echo htmlspecialchars($prescription['notes']); ?></small>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if ($prescription['patient_name']): ?>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($prescription['patient_name']); ?></strong>
                                                    <br><small class="text-muted"><?php echo htmlspecialchars($prescription['patient_email']); ?></small>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-muted">Unknown</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($prescription['doctor_name']): ?>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($prescription['doctor_name']); ?></strong>
                                                    <br><small class="text-muted"><?php echo htmlspecialchars($prescription['doctor_email']); ?></small>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-muted">Not specified</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php echo $prescription['prescription_date'] ? date('M j, Y', strtotime($prescription['prescription_date'])) : 'Not specified'; ?>
                                            <br><small class="text-muted">Uploaded: <?php echo date('M j, Y', strtotime($prescription['created_at'])); ?></small>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo $prescription['status'] === 'verified' ? 'success' : ($prescription['status'] === 'rejected' ? 'danger' : 'warning'); ?>">
                                                <?php echo ucfirst($prescription['status']); ?>
                                            </span>
                                            <?php if ($prescription['verified_by_name']): ?>
                                                <br><small class="text-muted">by <?php echo htmlspecialchars($prescription['verified_by_name']); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <?php if ($prescription['file_path'] && file_exists($prescription['file_path'])): ?>
                                                    <a href="<?php echo htmlspecialchars($prescription['file_path']); ?>" target="_blank" class="btn btn-outline-primary" title="View File">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                <?php endif; ?>
                                                
                                                <?php if (in_array($user_role, ['pharmacist', 'admin']) && $prescription['status'] === 'pending'): ?>
                                                    <button class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#verifyModal<?php echo $prescription['id']; ?>" title="Verify">
                                                        <i class="bi bi-check"></i>
                                                    </button>
                                                <?php endif; ?>
                                                
                                                <?php if ($user_role === 'patient' || $user_role === 'admin'): ?>
                                                    <form method="post" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this prescription?')">
                                                        <input type="hidden" name="action" value="delete_prescription">
                                                        <input type="hidden" name="prescription_id" value="<?php echo $prescription['id']; ?>">
                                                        <button type="submit" class="btn btn-outline-danger" title="Delete">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Verification Modals -->
<?php foreach ($prescriptions as $prescription): ?>
    <?php if (in_array($user_role, ['pharmacist', 'admin']) && $prescription['status'] === 'pending'): ?>
        <div class="modal fade" id="verifyModal<?php echo $prescription['id']; ?>" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Verify Prescription</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form method="post">
                        <div class="modal-body">
                            <input type="hidden" name="action" value="verify_prescription">
                            <input type="hidden" name="prescription_id" value="<?php echo $prescription['id']; ?>">
                            
                            <div class="mb-3">
                                <label class="form-label">Prescription</label>
                                <p class="form-control-plaintext"><?php echo htmlspecialchars($prescription['prescription_name']); ?></p>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Verification Status *</label>
                                <select name="verification_status" class="form-select" required>
                                    <option value="">Select Status</option>
                                    <option value="verified">Verified</option>
                                    <option value="rejected">Rejected</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Verification Notes</label>
                                <textarea name="verification_notes" class="form-control" rows="3" placeholder="Add verification notes..."></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Verify Prescription</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>
<?php endforeach; ?>

<?php
$content = ob_get_clean();

// Render the page using the layout system
renderEnhancedPage(
    'Enhanced Prescriptions',
    $content,
    $user_role,
    'prescriptions',
    'Manage prescriptions and verification workflow'
);
?>
