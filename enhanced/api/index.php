<?php
/**
 * MediTrack Mobile API
 * RESTful API endpoints for mobile app integration
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../includes/auth_enhanced.php';
require_once __DIR__ . '/../includes/notification_service.php';
require_once __DIR__ . '/../includes/scheduling_ai.php';

// Get request method and path
$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = str_replace('/MediTrack/api', '', $path);

// Remove leading slash
$path = ltrim($path, '/');

// Get request data
$input = json_decode(file_get_contents('php://input'), true);
$query_params = $_GET;

// Route the request
try {
    switch ($path) {
        case 'auth/login':
            handleLogin($input);
            break;
        case 'auth/register':
            handleRegister($input);
            break;
        case 'auth/logout':
            handleLogout();
            break;
        case 'user/profile':
            handleUserProfile($method, $input);
            break;
        case 'medications':
            handleMedications($method, $input, $query_params);
            break;
        case 'medications/schedule':
            handleMedicationSchedule($method, $input, $query_params);
            break;
        case 'medications/mark':
            handleMarkMedication($method, $input);
            break;
        case 'prescriptions':
            handlePrescriptions($method, $input, $query_params);
            break;
        case 'notifications':
            handleNotifications($method, $input, $query_params);
            break;
        case 'analytics':
            handleAnalytics($method, $query_params);
            break;
        case 'sync':
            handleSync($method, $input);
            break;
        default:
            sendError('Endpoint not found', 404);
    }
} catch (Exception $e) {
    sendError('Internal server error: ' . $e->getMessage(), 500);
}

/**
 * Handle user login
 */
function handleLogin($input) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sendError('Method not allowed', 405);
    }
    
    $email = $input['email'] ?? '';
    $password = $input['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        sendError('Email and password are required', 400);
    }
    
    $user = find_user_by_email($email);
    if (!$user || !verify_password($password, $user['password'])) {
        sendError('Invalid credentials', 401);
    }
    
    login_user($user);
    
    sendSuccess([
        'user' => [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role']
        ],
        'token' => generateAPIToken($user['id'])
    ]);
}

/**
 * Handle user registration
 */
function handleRegister($input) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sendError('Method not allowed', 405);
    }
    
    $name = $input['name'] ?? '';
    $email = $input['email'] ?? '';
    $password = $input['password'] ?? '';
    $role = $input['role'] ?? 'patient';
    
    if (empty($name) || empty($email) || empty($password)) {
        sendError('Name, email, and password are required', 400);
    }
    
    if (find_user_by_email($email)) {
        sendError('Email already registered', 409);
    }
    
    $additional_data = [];
    if ($role === 'patient') {
        $additional_data['phone'] = $input['phone'] ?? '';
        $additional_data['date_of_birth'] = $input['date_of_birth'] ?? null;
    }
    
    if (create_user($name, $email, $password, $role, $additional_data)) {
        $user = find_user_by_email($email);
        login_user($user);
        
        sendSuccess([
            'user' => [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role']
            ],
            'token' => generateAPIToken($user['id'])
        ]);
    } else {
        sendError('Registration failed', 500);
    }
}

/**
 * Handle user profile
 */
function handleUserProfile($method, $input) {
    requireAuth();
    
    if ($method === 'GET') {
        $user_id = $_SESSION['user_id'];
        $profile = get_user_profile($user_id);
        $allergies = get_user_allergies($user_id);
        $conditions = get_user_conditions($user_id);
        
        sendSuccess([
            'profile' => $profile,
            'allergies' => $allergies,
            'conditions' => $conditions
        ]);
    } elseif ($method === 'PUT') {
        // Update profile
        $user_id = $_SESSION['user_id'];
        $pdo = get_db();
        
        $allowed_fields = ['name', 'phone', 'date_of_birth', 'gender', 'blood_type', 'height_cm', 'weight_kg'];
        $update_fields = [];
        $values = [];
        
        foreach ($allowed_fields as $field) {
            if (isset($input[$field])) {
                $update_fields[] = "{$field} = ?";
                $values[] = $input[$field];
            }
        }
        
        if (!empty($update_fields)) {
            $values[] = $user_id;
            $sql = "UPDATE users SET " . implode(', ', $update_fields) . " WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($values);
        }
        
        sendSuccess(['message' => 'Profile updated successfully']);
    }
}

/**
 * Handle medications
 */
function handleMedications($method, $input, $query_params) {
    requireAuth();
    $user_id = $_SESSION['user_id'];
    $pdo = get_db();
    
    if ($method === 'GET') {
        $stmt = $pdo->prepare('
            SELECT m.*, s.time as next_dose_time
            FROM medications m
            LEFT JOIN schedules s ON m.id = s.medication_id
            WHERE m.user_id = ?
            ORDER BY m.created_at DESC
        ');
        $stmt->execute([$user_id]);
        $medications = $stmt->fetchAll();
        
        sendSuccess(['medications' => $medications]);
    } elseif ($method === 'POST') {
        // Add new medication
        $medicine_name = $input['medicine_name'] ?? '';
        $dosage = $input['dosage'] ?? '';
        $frequency = $input['frequency'] ?? 'daily';
        $start_date = $input['start_date'] ?? date('Y-m-d');
        
        if (empty($medicine_name) || empty($dosage)) {
            sendError('Medicine name and dosage are required', 400);
        }
        
        $stmt = $pdo->prepare('
            INSERT INTO medications (user_id, medicine_name, dosage, frequency, start_date) 
            VALUES (?, ?, ?, ?, ?)
        ');
        
        if ($stmt->execute([$user_id, $medicine_name, $dosage, $frequency, $start_date])) {
            $medication_id = $pdo->lastInsertId();
            
            // Generate schedule
            $scheduling_ai = new SchedulingAI();
            $scheduling_ai->generateSchedule($medication_id, $user_id);
            
            sendSuccess(['medication_id' => $medication_id]);
        } else {
            sendError('Failed to add medication', 500);
        }
    }
}

/**
 * Handle medication schedule
 */
function handleMedicationSchedule($method, $input, $query_params) {
    requireAuth();
    $user_id = $_SESSION['user_id'];
    $pdo = get_db();
    
    $date = $query_params['date'] ?? date('Y-m-d');
    
    $stmt = $pdo->prepare('
        SELECT sl.*, m.medicine_name, m.dosage, s.time as scheduled_time
        FROM schedule_logs sl
        JOIN medications m ON sl.medication_id = m.id
        LEFT JOIN schedules s ON sl.schedule_id = s.schedule_id
        WHERE sl.user_id = ? AND sl.date = ?
        ORDER BY sl.scheduled_time ASC
    ');
    $stmt->execute([$user_id, $date]);
    $schedule = $stmt->fetchAll();
    
    sendSuccess(['schedule' => $schedule]);
}

/**
 * Handle mark medication
 */
function handleMarkMedication($method, $input) {
    requireAuth();
    
    if ($method !== 'POST') {
        sendError('Method not allowed', 405);
    }
    
    $schedule_id = $input['schedule_id'] ?? 0;
    $status = $input['status'] ?? 'taken';
    $notes = $input['notes'] ?? '';
    
    if (empty($schedule_id)) {
        sendError('Schedule ID is required', 400);
    }
    
    $pdo = get_db();
    $stmt = $pdo->prepare('
        UPDATE schedule_logs 
        SET status = ?, actual_time = NOW(), notes = ?
        WHERE id = ? AND user_id = ?
    ');
    
    if ($stmt->execute([$status, $notes, $schedule_id, $_SESSION['user_id']])) {
        sendSuccess(['message' => 'Medication marked as ' . $status]);
    } else {
        sendError('Failed to update medication status', 500);
    }
}

/**
 * Handle prescriptions
 */
function handlePrescriptions($method, $input, $query_params) {
    requireAuth();
    $user_id = $_SESSION['user_id'];
    $pdo = get_db();
    
    if ($method === 'GET') {
        $stmt = $pdo->prepare('
            SELECT p.*, d.name as doctor_name
            FROM prescriptions p
            LEFT JOIN users d ON p.doctor_id = d.id
            WHERE p.patient_id = ?
            ORDER BY p.created_at DESC
        ');
        $stmt->execute([$user_id]);
        $prescriptions = $stmt->fetchAll();
        
        sendSuccess(['prescriptions' => $prescriptions]);
    }
}

/**
 * Handle notifications
 */
function handleNotifications($method, $input, $query_params) {
    requireAuth();
    $user_id = $_SESSION['user_id'];
    $pdo = get_db();
    
    if ($method === 'GET') {
        $limit = $query_params['limit'] ?? 50;
        $offset = $query_params['offset'] ?? 0;
        
        $stmt = $pdo->prepare('
            SELECT * FROM notifications 
            WHERE user_id = ?
            ORDER BY created_at DESC
            LIMIT ? OFFSET ?
        ');
        $stmt->execute([$user_id, $limit, $offset]);
        $notifications = $stmt->fetchAll();
        
        sendSuccess(['notifications' => $notifications]);
    } elseif ($method === 'POST') {
        // Mark notification as read
        $notification_id = $input['notification_id'] ?? 0;
        
        if (empty($notification_id)) {
            sendError('Notification ID is required', 400);
        }
        
        $stmt = $pdo->prepare('
            UPDATE notifications 
            SET status = "read" 
            WHERE id = ? AND user_id = ?
        ');
        
        if ($stmt->execute([$notification_id, $user_id])) {
            sendSuccess(['message' => 'Notification marked as read']);
        } else {
            sendError('Failed to update notification', 500);
        }
    }
}

/**
 * Handle analytics
 */
function handleAnalytics($method, $query_params) {
    requireAuth();
    $user_id = $_SESSION['user_id'];
    
    if ($method !== 'GET') {
        sendError('Method not allowed', 405);
    }
    
    $start_date = $query_params['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
    $end_date = $query_params['end_date'] ?? date('Y-m-d');
    
    $analytics_data = getAnalyticsData($user_id, 'patient', $start_date, $end_date, '');
    
    sendSuccess(['analytics' => $analytics_data]);
}

/**
 * Handle sync
 */
function handleSync($method, $input) {
    requireAuth();
    
    if ($method !== 'POST') {
        sendError('Method not allowed', 405);
    }
    
    $last_sync = $input['last_sync'] ?? date('Y-m-d H:i:s', strtotime('-1 day'));
    $user_id = $_SESSION['user_id'];
    $pdo = get_db();
    
    // Get updated data since last sync
    $updates = [];
    
    // Medications
    $stmt = $pdo->prepare('
        SELECT * FROM medications 
        WHERE user_id = ? AND updated_at > ?
    ');
    $stmt->execute([$user_id, $last_sync]);
    $updates['medications'] = $stmt->fetchAll();
    
    // Schedule logs
    $stmt = $pdo->prepare('
        SELECT * FROM schedule_logs 
        WHERE user_id = ? AND created_at > ?
    ');
    $stmt->execute([$user_id, $last_sync]);
    $updates['schedule_logs'] = $stmt->fetchAll();
    
    // Notifications
    $stmt = $pdo->prepare('
        SELECT * FROM notifications 
        WHERE user_id = ? AND created_at > ?
    ');
    $stmt->execute([$user_id, $last_sync]);
    $updates['notifications'] = $stmt->fetchAll();
    
    sendSuccess([
        'updates' => $updates,
        'sync_time' => date('Y-m-d H:i:s')
    ]);
}

/**
 * Require authentication
 */
function requireAuth() {
    if (empty($_SESSION['user_id'])) {
        sendError('Authentication required', 401);
    }
}

/**
 * Generate API token
 */
function generateAPIToken($user_id) {
    return base64_encode($user_id . ':' . time() . ':' . bin2hex(random_bytes(16)));
}

/**
 * Send success response
 */
function sendSuccess($data) {
    http_response_code(200);
    echo json_encode(['success' => true, 'data' => $data]);
    exit();
}

/**
 * Send error response
 */
function sendError($message, $code = 400) {
    http_response_code($code);
    echo json_encode(['success' => false, 'error' => $message]);
    exit();
}

?>
