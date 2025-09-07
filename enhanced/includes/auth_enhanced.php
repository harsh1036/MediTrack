<?php
require_once __DIR__ . '/../../includes/db.php';

/**
 * Enhanced Authentication System with Role-Based Access Control
 */

function hash_password(string $password): string {
    return password_hash($password, PASSWORD_DEFAULT);
}

function verify_password(string $password, string $hash): bool {
    return password_verify($password, $hash);
}

function find_user_by_email(string $email): ?array {
    $pdo = get_db();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    return $user ?: null;
}

function create_user(string $name, string $email, string $password, string $role = 'patient', array $additional_data = []): bool {
    $pdo = get_db();
    $hash = hash_password($password);
    
    $sql = 'INSERT INTO users (name, email, password, role';
    $values = 'VALUES (?, ?, ?, ?';
    $params = [$name, $email, $hash, $role];
    
    // Add additional fields if provided
    $allowed_fields = ['phone', 'date_of_birth', 'gender', 'blood_type', 'height_cm', 'weight_kg', 
                      'license_number', 'specialization', 'hospital_clinic', 'emergency_contact_name', 
                      'emergency_contact_phone', 'emergency_contact_relation'];
    
    foreach ($allowed_fields as $field) {
        if (isset($additional_data[$field])) {
            $sql .= ", {$field}";
            $values .= ", ?";
            $params[] = $additional_data[$field];
        }
    }
    
    $sql .= ") {$values})";
    
    $stmt = $pdo->prepare($sql);
    return $stmt->execute($params);
}

function require_login(): void {
    if (empty($_SESSION['user_id'])) {
        redirect('/MediTrack/public/login.php');
    }
}

function require_role(array $allowed_roles): void {
    require_login();
    if (!in_array($_SESSION['user_role'], $allowed_roles)) {
        redirect('/MediTrack/public/unauthorized.php');
    }
}

function require_patient(): void {
    require_role(['patient']);
}

function require_doctor(): void {
    require_role(['doctor']);
}

function require_pharmacist(): void {
    require_role(['pharmacist']);
}

function require_admin(): void {
    require_role(['admin']);
}

function login_user(array $user): void {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['is_verified'] = $user['email_verified'];
}

function logout_user(): void {
    session_destroy();
}

function get_user_role(): string {
    return $_SESSION['user_role'] ?? 'guest';
}

function is_patient(): bool {
    return get_user_role() === 'patient';
}

function is_doctor(): bool {
    return get_user_role() === 'doctor';
}

function is_pharmacist(): bool {
    return get_user_role() === 'pharmacist';
}

function is_admin(): bool {
    return get_user_role() === 'admin';
}

function can_access_patient_data(int $patient_id): bool {
    $user_id = $_SESSION['user_id'] ?? 0;
    $role = get_user_role();
    
    // Patients can only access their own data
    if ($role === 'patient' && $user_id === $patient_id) {
        return true;
    }
    
    // Doctors, pharmacists, and admins can access patient data
    if (in_array($role, ['doctor', 'pharmacist', 'admin'])) {
        return true;
    }
    
    // Check if user is a caregiver for this patient
    $pdo = get_db();
    $stmt = $pdo->prepare('SELECT id FROM caregiver_relationships WHERE patient_id = ? AND caregiver_id = ?');
    $stmt->execute([$patient_id, $user_id]);
    return $stmt->fetch() !== false;
}

function get_user_profile(int $user_id): ?array {
    $pdo = get_db();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? AND is_active = 1');
    $stmt->execute([$user_id]);
    return $stmt->fetch() ?: null;
}

function get_user_allergies(int $user_id): array {
    $pdo = get_db();
    $stmt = $pdo->prepare('SELECT * FROM user_allergies WHERE user_id = ? ORDER BY created_at DESC');
    $stmt->execute([$user_id]);
    return $stmt->fetchAll();
}

function get_user_conditions(int $user_id): array {
    $pdo = get_db();
    $stmt = $pdo->prepare('SELECT * FROM user_conditions WHERE user_id = ? ORDER BY created_at DESC');
    $stmt->execute([$user_id]);
    return $stmt->fetchAll();
}

function add_user_allergy(int $user_id, string $allergen_name, string $severity = 'moderate', string $reaction_description = ''): bool {
    $pdo = get_db();
    $stmt = $pdo->prepare('INSERT INTO user_allergies (user_id, allergen_name, severity, reaction_description) VALUES (?, ?, ?, ?)');
    return $stmt->execute([$user_id, $allergen_name, $severity, $reaction_description]);
}

function add_user_condition(int $user_id, string $condition_name, string $diagnosis_date = null, string $status = 'active', string $notes = ''): bool {
    $pdo = get_db();
    $stmt = $pdo->prepare('INSERT INTO user_conditions (user_id, condition_name, diagnosis_date, status, notes) VALUES (?, ?, ?, ?, ?)');
    return $stmt->execute([$user_id, $condition_name, $diagnosis_date, $status, $notes]);
}

function log_user_action(string $action, array $details = [], int $user_id = null): void {
    $pdo = get_db();
    $user_id = $user_id ?? ($_SESSION['user_id'] ?? null);
    
    $stmt = $pdo->prepare('INSERT INTO system_logs (user_id, action, details, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([
        $user_id,
        $action,
        json_encode($details),
        $_SERVER['REMOTE_ADDR'] ?? null,
        $_SERVER['HTTP_USER_AGENT'] ?? null
    ]);
}

function get_dashboard_data(int $user_id, string $role): array {
    $pdo = get_db();
    $data = [];
    
    switch ($role) {
        case 'patient':
            // Get today's medications
            $stmt = $pdo->prepare('
                SELECT m.*, sl.status, sl.scheduled_time, sl.actual_time
                FROM medications m
                LEFT JOIN schedule_logs sl ON m.id = sl.medication_id AND sl.date = CURDATE()
                WHERE m.user_id = ? AND (m.end_date IS NULL OR m.end_date >= CURDATE())
                ORDER BY sl.scheduled_time ASC
            ');
            $stmt->execute([$user_id]);
            $data['medications'] = $stmt->fetchAll();
            
            // Get adherence stats
            $stmt = $pdo->prepare('
                SELECT 
                    COUNT(*) as total_doses,
                    SUM(CASE WHEN status = "taken" THEN 1 ELSE 0 END) as taken_doses,
                    SUM(CASE WHEN status = "missed" THEN 1 ELSE 0 END) as missed_doses
                FROM schedule_logs 
                WHERE user_id = ? AND date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
            ');
            $stmt->execute([$user_id]);
            $data['adherence_stats'] = $stmt->fetch();
            break;
            
        case 'doctor':
            // Get patient count
            $stmt = $pdo->prepare('SELECT COUNT(DISTINCT patient_id) as patient_count FROM prescriptions WHERE doctor_id = ?');
            $stmt->execute([$user_id]);
            $data['patient_count'] = $stmt->fetch()['patient_count'];
            
            // Get recent prescriptions
            $stmt = $pdo->prepare('
                SELECT p.*, u.name as patient_name
                FROM prescriptions p
                JOIN users u ON p.patient_id = u.id
                WHERE p.doctor_id = ?
                ORDER BY p.created_at DESC
                LIMIT 10
            ');
            $stmt->execute([$user_id]);
            $data['recent_prescriptions'] = $stmt->fetchAll();
            break;
            
        case 'pharmacist':
            // Get pending prescriptions
            $stmt = $pdo->prepare('
                SELECT p.*, u.name as patient_name, d.name as doctor_name
                FROM prescriptions p
                JOIN users u ON p.patient_id = u.id
                JOIN users d ON p.doctor_id = d.id
                WHERE p.status = "active"
                ORDER BY p.created_at DESC
                LIMIT 10
            ');
            $stmt->execute();
            $data['pending_prescriptions'] = $stmt->fetchAll();
            break;
            
        case 'admin':
            // Get system stats
            $stmt = $pdo->prepare('SELECT COUNT(*) as total_users FROM users WHERE is_active = 1');
            $stmt->execute();
            $data['total_users'] = $stmt->fetch()['total_users'];
            
            $stmt = $pdo->prepare('SELECT COUNT(*) as total_medications FROM medications');
            $stmt->execute();
            $data['total_medications'] = $stmt->fetch()['total_medications'];
            
            $stmt = $pdo->prepare('SELECT COUNT(*) as total_prescriptions FROM prescriptions');
            $stmt->execute();
            $data['total_prescriptions'] = $stmt->fetch()['total_prescriptions'];
            break;
    }
    
    return $data;
}

?>
