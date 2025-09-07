<?php
require_once __DIR__ . '/../includes/auth_enhanced.php';
require_once __DIR__ . '/../includes/db_enhanced.php';
require_once __DIR__ . '/../includes/layout.php';
require_login();

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];
$pdo = get_enhanced_db();
$message = '';
$error = '';

// Get user profile
$user_profile = get_user_profile($user_id);
if (!$user_profile) {
    header('Location: /MediTrack/enhanced/public/dashboard_enhanced.php');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $timezone = $_POST['timezone'] ?? 'UTC';
        
        // Role-specific fields
        $additional_data = [];
        
        if ($user_role === 'patient') {
            $additional_data['date_of_birth'] = $_POST['date_of_birth'] ?? null;
            $additional_data['gender'] = $_POST['gender'] ?? null;
            $additional_data['blood_type'] = $_POST['blood_type'] ?? null;
            $additional_data['height_cm'] = !empty($_POST['height_cm']) ? (int)$_POST['height_cm'] : null;
            $additional_data['weight_kg'] = !empty($_POST['weight_kg']) ? (float)$_POST['weight_kg'] : null;
            $additional_data['emergency_contact_name'] = trim($_POST['emergency_contact_name'] ?? '');
            $additional_data['emergency_contact_phone'] = trim($_POST['emergency_contact_phone'] ?? '');
            $additional_data['emergency_contact_relation'] = trim($_POST['emergency_contact_relation'] ?? '');
        } elseif ($user_role === 'doctor') {
            $additional_data['license_number'] = trim($_POST['license_number'] ?? '');
            $additional_data['specialization'] = trim($_POST['specialization'] ?? '');
            $additional_data['hospital_clinic'] = trim($_POST['hospital_clinic'] ?? '');
        } elseif ($user_role === 'pharmacist') {
            $additional_data['license_number'] = trim($_POST['license_number'] ?? '');
            $additional_data['hospital_clinic'] = trim($_POST['hospital_clinic'] ?? '');
        }
        
        if (empty($name)) {
            $error = 'Name is required.';
        } else {
            try {
                $pdo->beginTransaction();
                
                // Update basic profile
                $stmt = $pdo->prepare('
                    UPDATE users SET name = ?, phone = ?, timezone = ? WHERE id = ?
                ');
                $stmt->execute([$name, $phone, $timezone, $user_id]);
                
                // Update role-specific fields
                foreach ($additional_data as $field => $value) {
                    $stmt = $pdo->prepare("UPDATE users SET {$field} = ? WHERE id = ?");
                    $stmt->execute([$value, $user_id]);
                }
                
                $pdo->commit();
                $message = 'Profile updated successfully!';
                
                // Update session
                $_SESSION['user_name'] = $name;
                
                // Log the action
                log_user_action('profile_updated', ['fields_updated' => array_keys($additional_data)]);
                
                // Refresh profile data
                $user_profile = get_user_profile($user_id);
                
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = 'Failed to update profile: ' . $e->getMessage();
            }
        }
    }
    
    elseif ($action === 'add_allergy') {
        $allergen_name = trim($_POST['allergen_name'] ?? '');
        $severity = $_POST['severity'] ?? 'moderate';
        $reaction_description = trim($_POST['reaction_description'] ?? '');
        
        if (empty($allergen_name)) {
            $error = 'Allergen name is required.';
        } else {
            if (add_user_allergy($user_id, $allergen_name, $severity, $reaction_description)) {
                $message = 'Allergy added successfully!';
            } else {
                $error = 'Failed to add allergy.';
            }
        }
    }
    
    elseif ($action === 'add_condition') {
        $condition_name = trim($_POST['condition_name'] ?? '');
        $diagnosis_date = $_POST['diagnosis_date'] ?? null;
        $status = $_POST['status'] ?? 'active';
        $notes = trim($_POST['notes'] ?? '');
        
        if (empty($condition_name)) {
            $error = 'Condition name is required.';
        } else {
            if (add_user_condition($user_id, $condition_name, $diagnosis_date, $status, $notes)) {
                $message = 'Medical condition added successfully!';
            } else {
                $error = 'Failed to add medical condition.';
            }
        }
    }
    
    elseif ($action === 'change_password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error = 'All password fields are required.';
        } elseif ($new_password !== $confirm_password) {
            $error = 'New passwords do not match.';
        } elseif (strlen($new_password) < 8) {
            $error = 'New password must be at least 8 characters long.';
        } elseif (!verify_password($current_password, $user_profile['password'])) {
            $error = 'Current password is incorrect.';
        } else {
            $new_hash = hash_password($new_password);
            $stmt = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
            if ($stmt->execute([$new_hash, $user_id])) {
                $message = 'Password changed successfully!';
                log_user_action('password_changed', []);
            } else {
                $error = 'Failed to change password.';
            }
        }
    }
}

// Get user's allergies and conditions
$allergies = get_user_allergies($user_id);
$conditions = get_user_conditions($user_id);

// Get user's recent activity
$stmt = $pdo->prepare('
    SELECT action, details, created_at 
    FROM system_logs 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 10
');
$stmt->execute([$user_id]);
$recent_activity = $stmt->fetchAll();

// Get user's medication adherence stats
$stmt = $pdo->prepare('
    SELECT 
        COUNT(*) as total_doses,
        SUM(CASE WHEN status = "taken" THEN 1 ELSE 0 END) as taken_doses,
        SUM(CASE WHEN status = "missed" THEN 1 ELSE 0 END) as missed_doses,
        ROUND((SUM(CASE WHEN status = "taken" THEN 1 ELSE 0 END) / COUNT(*)) * 100, 2) as adherence_percentage
    FROM schedule_logs 
    WHERE user_id = ? AND date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
');
$stmt->execute([$user_id]);
$adherence_stats = $stmt->fetch();

// Start building the content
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

<div class="row">
    <!-- Profile Information -->
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bi bi-person"></i> Profile Information
                </h5>
            </div>
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="action" value="update_profile">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Full Name *</label>
                                <input type="text" name="name" class="form-control" required 
                                       value="<?php echo htmlspecialchars($user_profile['name']); ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Email Address</label>
                                <input type="email" class="form-control" value="<?php echo htmlspecialchars($user_profile['email']); ?>" disabled>
                                <div class="form-text">Email cannot be changed. Contact support if needed.</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Phone Number</label>
                                <input type="tel" name="phone" class="form-control" 
                                       value="<?php echo htmlspecialchars($user_profile['phone'] ?? ''); ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Timezone</label>
                                <select name="timezone" class="form-select">
                                    <option value="UTC" <?php echo ($user_profile['timezone'] ?? 'UTC') === 'UTC' ? 'selected' : ''; ?>>UTC</option>
                                    <option value="America/New_York" <?php echo ($user_profile['timezone'] ?? '') === 'America/New_York' ? 'selected' : ''; ?>>Eastern Time</option>
                                    <option value="America/Chicago" <?php echo ($user_profile['timezone'] ?? '') === 'America/Chicago' ? 'selected' : ''; ?>>Central Time</option>
                                    <option value="America/Denver" <?php echo ($user_profile['timezone'] ?? '') === 'America/Denver' ? 'selected' : ''; ?>>Mountain Time</option>
                                    <option value="America/Los_Angeles" <?php echo ($user_profile['timezone'] ?? '') === 'America/Los_Angeles' ? 'selected' : ''; ?>>Pacific Time</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <?php if ($user_role === 'patient'): ?>
                        <!-- Patient-specific fields -->
                        <hr>
                        <h6 class="mb-3">Health Information</h6>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Date of Birth</label>
                                    <input type="date" name="date_of_birth" class="form-control" 
                                           value="<?php echo htmlspecialchars($user_profile['date_of_birth'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Gender</label>
                                    <select name="gender" class="form-select">
                                        <option value="">Select Gender</option>
                                        <option value="male" <?php echo ($user_profile['gender'] ?? '') === 'male' ? 'selected' : ''; ?>>Male</option>
                                        <option value="female" <?php echo ($user_profile['gender'] ?? '') === 'female' ? 'selected' : ''; ?>>Female</option>
                                        <option value="other" <?php echo ($user_profile['gender'] ?? '') === 'other' ? 'selected' : ''; ?>>Other</option>
                                        <option value="prefer_not_to_say" <?php echo ($user_profile['gender'] ?? '') === 'prefer_not_to_say' ? 'selected' : ''; ?>>Prefer not to say</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Blood Type</label>
                                    <select name="blood_type" class="form-select">
                                        <option value="">Select Blood Type</option>
                                        <option value="A+" <?php echo ($user_profile['blood_type'] ?? '') === 'A+' ? 'selected' : ''; ?>>A+</option>
                                        <option value="A-" <?php echo ($user_profile['blood_type'] ?? '') === 'A-' ? 'selected' : ''; ?>>A-</option>
                                        <option value="B+" <?php echo ($user_profile['blood_type'] ?? '') === 'B+' ? 'selected' : ''; ?>>B+</option>
                                        <option value="B-" <?php echo ($user_profile['blood_type'] ?? '') === 'B-' ? 'selected' : ''; ?>>B-</option>
                                        <option value="AB+" <?php echo ($user_profile['blood_type'] ?? '') === 'AB+' ? 'selected' : ''; ?>>AB+</option>
                                        <option value="AB-" <?php echo ($user_profile['blood_type'] ?? '') === 'AB-' ? 'selected' : ''; ?>>AB-</option>
                                        <option value="O+" <?php echo ($user_profile['blood_type'] ?? '') === 'O+' ? 'selected' : ''; ?>>O+</option>
                                        <option value="O-" <?php echo ($user_profile['blood_type'] ?? '') === 'O-' ? 'selected' : ''; ?>>O-</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Height (cm)</label>
                                    <input type="number" name="height_cm" class="form-control" 
                                           value="<?php echo htmlspecialchars($user_profile['height_cm'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Weight (kg)</label>
                                    <input type="number" name="weight_kg" class="form-control" step="0.1" 
                                           value="<?php echo htmlspecialchars($user_profile['weight_kg'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <h6 class="mb-3 mt-4">Emergency Contact</h6>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Contact Name</label>
                                    <input type="text" name="emergency_contact_name" class="form-control" 
                                           value="<?php echo htmlspecialchars($user_profile['emergency_contact_name'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Contact Phone</label>
                                    <input type="tel" name="emergency_contact_phone" class="form-control" 
                                           value="<?php echo htmlspecialchars($user_profile['emergency_contact_phone'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Relationship</label>
                                    <input type="text" name="emergency_contact_relation" class="form-control" 
                                           value="<?php echo htmlspecialchars($user_profile['emergency_contact_relation'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>

                    <?php elseif ($user_role === 'doctor'): ?>
                        <!-- Doctor-specific fields -->
                        <hr>
                        <h6 class="mb-3">Professional Information</h6>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">License Number *</label>
                                    <input type="text" name="license_number" class="form-control" 
                                           value="<?php echo htmlspecialchars($user_profile['license_number'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Specialization</label>
                                    <input type="text" name="specialization" class="form-control" 
                                           value="<?php echo htmlspecialchars($user_profile['specialization'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Hospital/Clinic</label>
                            <input type="text" name="hospital_clinic" class="form-control" 
                                   value="<?php echo htmlspecialchars($user_profile['hospital_clinic'] ?? ''); ?>">
                        </div>

                    <?php elseif ($user_role === 'pharmacist'): ?>
                        <!-- Pharmacist-specific fields -->
                        <hr>
                        <h6 class="mb-3">Professional Information</h6>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">License Number *</label>
                                    <input type="text" name="license_number" class="form-control" 
                                           value="<?php echo htmlspecialchars($user_profile['license_number'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Pharmacy/Hospital</label>
                                    <input type="text" name="hospital_clinic" class="form-control" 
                                           value="<?php echo htmlspecialchars($user_profile['hospital_clinic'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save"></i> Update Profile
                        </button>
                        <a href="/MediTrack/enhanced/public/dashboard_enhanced.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left"></i> Back to Dashboard
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <?php if ($user_role === 'patient'): ?>
            <!-- Allergies Section -->
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="bi bi-exclamation-triangle"></i> Allergies
                    </h5>
                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addAllergyModal">
                        <i class="bi bi-plus"></i> Add Allergy
                    </button>
                </div>
                <div class="card-body">
                    <?php if (empty($allergies)): ?>
                        <p class="text-muted">No allergies recorded.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Allergen</th>
                                        <th>Severity</th>
                                        <th>Reaction</th>
                                        <th>Added</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($allergies as $allergy): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($allergy['allergen_name']); ?></td>
                                            <td>
                                                <span class="badge bg-<?php echo $allergy['severity'] === 'severe' ? 'danger' : ($allergy['severity'] === 'moderate' ? 'warning' : 'info'); ?>">
                                                    <?php echo ucfirst($allergy['severity']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars($allergy['reaction_description']); ?></td>
                                            <td><?php echo date('M j, Y', strtotime($allergy['created_at'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Medical Conditions Section -->
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="bi bi-heart-pulse"></i> Medical Conditions
                    </h5>
                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addConditionModal">
                        <i class="bi bi-plus"></i> Add Condition
                    </button>
                </div>
                <div class="card-body">
                    <?php if (empty($conditions)): ?>
                        <p class="text-muted">No medical conditions recorded.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Condition</th>
                                        <th>Status</th>
                                        <th>Diagnosis Date</th>
                                        <th>Notes</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($conditions as $condition): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($condition['condition_name']); ?></td>
                                            <td>
                                                <span class="badge bg-<?php echo $condition['status'] === 'active' ? 'success' : ($condition['status'] === 'inactive' ? 'warning' : 'info'); ?>">
                                                    <?php echo ucfirst($condition['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo $condition['diagnosis_date'] ? date('M j, Y', strtotime($condition['diagnosis_date'])) : 'Not specified'; ?></td>
                                            <td><?php echo htmlspecialchars($condition['notes']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Sidebar -->
    <div class="col-md-4">
        <!-- Account Stats -->
        <div class="card mb-4">
            <div class="card-header">
                <h6 class="mb-0">
                    <i class="bi bi-graph-up"></i> Account Statistics
                </h6>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-6">
                        <h4 class="text-primary"><?php echo $adherence_stats['adherence_percentage'] ?? 0; ?>%</h4>
                        <small class="text-muted">Adherence (30 days)</small>
                    </div>
                    <div class="col-6">
                        <h4 class="text-success"><?php echo $adherence_stats['taken_doses'] ?? 0; ?></h4>
                        <small class="text-muted">Doses Taken</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="card mb-4">
            <div class="card-header">
                <h6 class="mb-0">
                    <i class="bi bi-clock-history"></i> Recent Activity
                </h6>
            </div>
            <div class="card-body">
                <?php if (empty($recent_activity)): ?>
                    <p class="text-muted small">No recent activity.</p>
                <?php else: ?>
                    <?php foreach ($recent_activity as $activity): ?>
                        <div class="d-flex mb-2">
                            <div class="flex-shrink-0">
                                <i class="bi bi-circle-fill text-primary" style="font-size: 0.5rem;"></i>
                            </div>
                            <div class="flex-grow-1 ms-2">
                                <div class="small"><?php echo ucfirst(str_replace('_', ' ', $activity['action'])); ?></div>
                                <div class="text-muted small"><?php echo date('M j, g:i A', strtotime($activity['created_at'])); ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Change Password -->
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0">
                    <i class="bi bi-shield-lock"></i> Security
                </h6>
            </div>
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="action" value="change_password">
                    
                    <div class="mb-3">
                        <label class="form-label">Current Password</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">New Password</label>
                        <input type="password" name="new_password" class="form-control" required minlength="8">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Confirm New Password</label>
                        <input type="password" name="confirm_password" class="form-control" required minlength="8">
                    </div>
                    
                    <button type="submit" class="btn btn-warning btn-sm w-100">
                        <i class="bi bi-key"></i> Change Password
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();

// Render the page using the layout system
renderEnhancedPage(
    'Enhanced Profile',
    $content,
    $user_role,
    'profile',
    'Manage your enhanced profile and health information'
);
?>
