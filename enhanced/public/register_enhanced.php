<?php
require_once __DIR__ . '/../includes/auth_enhanced.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role = $_POST['role'] ?? 'patient';
    $phone = trim($_POST['phone'] ?? '');
    
    // Additional fields based on role
    $additional_data = [];
    
    if ($role === 'patient') {
        $additional_data['date_of_birth'] = $_POST['date_of_birth'] ?? null;
        $additional_data['gender'] = $_POST['gender'] ?? null;
        $additional_data['blood_type'] = $_POST['blood_type'] ?? null;
        $additional_data['height_cm'] = !empty($_POST['height_cm']) ? (int)$_POST['height_cm'] : null;
        $additional_data['weight_kg'] = !empty($_POST['weight_kg']) ? (float)$_POST['weight_kg'] : null;
        $additional_data['emergency_contact_name'] = trim($_POST['emergency_contact_name'] ?? '');
        $additional_data['emergency_contact_phone'] = trim($_POST['emergency_contact_phone'] ?? '');
        $additional_data['emergency_contact_relation'] = trim($_POST['emergency_contact_relation'] ?? '');
    } elseif ($role === 'doctor') {
        $additional_data['license_number'] = trim($_POST['license_number'] ?? '');
        $additional_data['specialization'] = trim($_POST['specialization'] ?? '');
        $additional_data['hospital_clinic'] = trim($_POST['hospital_clinic'] ?? '');
    } elseif ($role === 'pharmacist') {
        $additional_data['license_number'] = trim($_POST['license_number'] ?? '');
        $additional_data['hospital_clinic'] = trim($_POST['hospital_clinic'] ?? '');
    }
    
    // Validation
    if (empty($name) || empty($email) || empty($password)) {
        $error = 'Name, email, and password are required.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (find_user_by_email($email)) {
        $error = 'Email already registered.';
    } else {
        // Role-specific validation
        if ($role === 'doctor' && empty($additional_data['license_number'])) {
            $error = 'License number is required for doctors.';
        } elseif ($role === 'pharmacist' && empty($additional_data['license_number'])) {
            $error = 'License number is required for pharmacists.';
        } else {
            if (create_user($name, $email, $password, $role, $additional_data)) {
                $user = find_user_by_email($email);
                if ($user) {
                    login_user($user);
                    log_user_action('user_registered', ['role' => $role]);
                    redirect('/MediTrack/public/dashboard.php');
                } else {
                    $error = 'Registration successful but login failed. Please try logging in.';
                }
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MediTrack - Register</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/MediTrack/assets/style.css" rel="stylesheet">
    <script src="/MediTrack/assets/app.js" defer></script>
</head>
<body class="bg-light">
<nav class="navbar navbar-light bg-white border-bottom">
    <div class="container">
        <a class="navbar-brand" href="/MediTrack/public/index.php">MediTrack</a>
        <div class="d-flex gap-2 align-items-center">
            <a class="btn btn-outline-secondary btn-sm" href="/MediTrack/public/login.php">Login</a>
            <a class="btn btn-primary btn-sm" href="/MediTrack/public/register_enhanced.php">Register</a>
        </div>
    </div>
</nav>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h4 class="mb-4 text-center">Create Your MediTrack Account</h4>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>
                    
                    <form method="post" id="registrationForm">
                        <!-- Role Selection -->
                        <div class="mb-4">
                            <label class="form-label fw-bold">I am a:</label>
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="role" id="role_patient" value="patient" checked>
                                        <label class="form-check-label" for="role_patient">
                                            <strong>Patient</strong><br>
                                            <small class="text-muted">Track medications and health</small>
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="role" id="role_doctor" value="doctor">
                                        <label class="form-check-label" for="role_doctor">
                                            <strong>Doctor</strong><br>
                                            <small class="text-muted">Prescribe and monitor</small>
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="role" id="role_pharmacist" value="pharmacist">
                                        <label class="form-check-label" for="role_pharmacist">
                                            <strong>Pharmacist</strong><br>
                                            <small class="text-muted">Verify prescriptions</small>
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="role" id="role_admin" value="admin">
                                        <label class="form-check-label" for="role_admin">
                                            <strong>Admin</strong><br>
                                            <small class="text-muted">Manage system</small>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <hr>

                        <!-- Basic Information -->
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Full Name *</label>
                                    <input type="text" name="name" class="form-control" required value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Email Address *</label>
                                    <input type="email" name="email" class="form-control" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Password *</label>
                                    <input type="password" name="password" class="form-control" required minlength="8">
                                    <div class="form-text">Minimum 8 characters</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Confirm Password *</label>
                                    <input type="password" name="confirm_password" class="form-control" required>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Phone Number</label>
                            <input type="tel" name="phone" class="form-control" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                        </div>

                        <!-- Patient-specific fields -->
                        <div id="patientFields" class="role-specific-fields">
                            <h6 class="mb-3">Health Information</h6>
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">Date of Birth</label>
                                        <input type="date" name="date_of_birth" class="form-control" value="<?php echo htmlspecialchars($_POST['date_of_birth'] ?? ''); ?>">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">Gender</label>
                                        <select name="gender" class="form-select">
                                            <option value="">Select Gender</option>
                                            <option value="male" <?php echo ($_POST['gender'] ?? '') === 'male' ? 'selected' : ''; ?>>Male</option>
                                            <option value="female" <?php echo ($_POST['gender'] ?? '') === 'female' ? 'selected' : ''; ?>>Female</option>
                                            <option value="other" <?php echo ($_POST['gender'] ?? '') === 'other' ? 'selected' : ''; ?>>Other</option>
                                            <option value="prefer_not_to_say" <?php echo ($_POST['gender'] ?? '') === 'prefer_not_to_say' ? 'selected' : ''; ?>>Prefer not to say</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">Blood Type</label>
                                        <select name="blood_type" class="form-select">
                                            <option value="">Select Blood Type</option>
                                            <option value="A+" <?php echo ($_POST['blood_type'] ?? '') === 'A+' ? 'selected' : ''; ?>>A+</option>
                                            <option value="A-" <?php echo ($_POST['blood_type'] ?? '') === 'A-' ? 'selected' : ''; ?>>A-</option>
                                            <option value="B+" <?php echo ($_POST['blood_type'] ?? '') === 'B+' ? 'selected' : ''; ?>>B+</option>
                                            <option value="B-" <?php echo ($_POST['blood_type'] ?? '') === 'B-' ? 'selected' : ''; ?>>B-</option>
                                            <option value="AB+" <?php echo ($_POST['blood_type'] ?? '') === 'AB+' ? 'selected' : ''; ?>>AB+</option>
                                            <option value="AB-" <?php echo ($_POST['blood_type'] ?? '') === 'AB-' ? 'selected' : ''; ?>>AB-</option>
                                            <option value="O+" <?php echo ($_POST['blood_type'] ?? '') === 'O+' ? 'selected' : ''; ?>>O+</option>
                                            <option value="O-" <?php echo ($_POST['blood_type'] ?? '') === 'O-' ? 'selected' : ''; ?>>O-</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Height (cm)</label>
                                        <input type="number" name="height_cm" class="form-control" value="<?php echo htmlspecialchars($_POST['height_cm'] ?? ''); ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Weight (kg)</label>
                                        <input type="number" name="weight_kg" class="form-control" step="0.1" value="<?php echo htmlspecialchars($_POST['weight_kg'] ?? ''); ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <h6 class="mb-3 mt-4">Emergency Contact</h6>
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">Contact Name</label>
                                        <input type="text" name="emergency_contact_name" class="form-control" value="<?php echo htmlspecialchars($_POST['emergency_contact_name'] ?? ''); ?>">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">Contact Phone</label>
                                        <input type="tel" name="emergency_contact_phone" class="form-control" value="<?php echo htmlspecialchars($_POST['emergency_contact_phone'] ?? ''); ?>">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">Relationship</label>
                                        <input type="text" name="emergency_contact_relation" class="form-control" value="<?php echo htmlspecialchars($_POST['emergency_contact_relation'] ?? ''); ?>">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Doctor-specific fields -->
                        <div id="doctorFields" class="role-specific-fields" style="display: none;">
                            <h6 class="mb-3">Professional Information</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">License Number *</label>
                                        <input type="text" name="license_number" class="form-control" value="<?php echo htmlspecialchars($_POST['license_number'] ?? ''); ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Specialization</label>
                                        <input type="text" name="specialization" class="form-control" value="<?php echo htmlspecialchars($_POST['specialization'] ?? ''); ?>">
                                    </div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Hospital/Clinic</label>
                                <input type="text" name="hospital_clinic" class="form-control" value="<?php echo htmlspecialchars($_POST['hospital_clinic'] ?? ''); ?>">
                            </div>
                        </div>

                        <!-- Pharmacist-specific fields -->
                        <div id="pharmacistFields" class="role-specific-fields" style="display: none;">
                            <h6 class="mb-3">Professional Information</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">License Number *</label>
                                        <input type="text" name="license_number" class="form-control" value="<?php echo htmlspecialchars($_POST['license_number'] ?? ''); ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Pharmacy/Hospital</label>
                                        <input type="text" name="hospital_clinic" class="form-control" value="<?php echo htmlspecialchars($_POST['hospital_clinic'] ?? ''); ?>">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="d-grid">
                            <button class="btn btn-primary btn-lg" type="submit">Create Account</button>
                        </div>
                    </form>
                    
                    <p class="mt-3 mb-0 text-center">Already have an account? <a href="/MediTrack/enhanced/public/login_enhanced.php">Login here</a></p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const roleInputs = document.querySelectorAll('input[name="role"]');
    const patientFields = document.getElementById('patientFields');
    const doctorFields = document.getElementById('doctorFields');
    const pharmacistFields = document.getElementById('pharmacistFields');
    
    function toggleFields() {
        const selectedRole = document.querySelector('input[name="role"]:checked').value;
        
        // Hide all fields
        document.querySelectorAll('.role-specific-fields').forEach(field => {
            field.style.display = 'none';
        });
        
        // Show relevant fields
        switch(selectedRole) {
            case 'patient':
                patientFields.style.display = 'block';
                break;
            case 'doctor':
                doctorFields.style.display = 'block';
                break;
            case 'pharmacist':
                pharmacistFields.style.display = 'block';
                break;
        }
    }
    
    roleInputs.forEach(input => {
        input.addEventListener('change', toggleFields);
    });
    
    // Initial call
    toggleFields();
});
</script>

</body>
</html>
