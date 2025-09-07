<?php
require_once __DIR__ . '/../includes/auth_enhanced.php';
require_once __DIR__ . '/../includes/scheduling_ai.php';
require_login();

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];
$pdo = get_db();
$message = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $medicine_name = trim($_POST['medicine_name'] ?? '');
    $generic_name = trim($_POST['generic_name'] ?? '');
    $dosage = trim($_POST['dosage'] ?? '');
    $strength = trim($_POST['strength'] ?? '');
    $form = $_POST['form'] ?? '';
    $frequency = $_POST['frequency'] ?? 'daily';
    $instructions = trim($_POST['instructions'] ?? '');
    $start_date = $_POST['start_date'] ?? '';
    $end_date = $_POST['end_date'] ?? '';
    $refill_reminder = isset($_POST['refill_reminder']) ? 1 : 0;
    $refill_date = $_POST['refill_date'] ?? null;
    
    // AI Scheduling preferences
    $take_with_food = $_POST['take_with_food'] ?? 'anytime';
    $timezone = $_POST['timezone'] ?? 'UTC';
    $use_ai_scheduling = isset($_POST['use_ai_scheduling']) ? 1 : 0;
    $skip_weekends = isset($_POST['skip_weekends']) ? 1 : 0;
    $skip_holidays = isset($_POST['skip_holidays']) ? 1 : 0;
    
    // Validation
    if (empty($medicine_name) || empty($dosage) || empty($start_date)) {
        $error = 'Medicine name, dosage, and start date are required.';
    } else {
        try {
            $pdo->beginTransaction();
            
            // Insert medication
            $stmt = $pdo->prepare('
                INSERT INTO medications (user_id, medicine_name, generic_name, dosage, strength, form, frequency, instructions, 
                                       refill_reminder, refill_date, start_date, end_date, take_with_food) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            
            $stmt->execute([
                $user_id, $medicine_name, $generic_name, $dosage, $strength, $form, $frequency, $instructions,
                $refill_reminder, $refill_date, $start_date, $end_date, $take_with_food
            ]);
            
            $medication_id = $pdo->lastInsertId();
            
            // Generate schedule using AI if enabled
            if ($use_ai_scheduling) {
                $scheduling_ai = new SchedulingAI();
                $preferences = [
                    'timezone' => $timezone,
                    'take_with_food' => $take_with_food,
                    'skip_weekends' => $skip_weekends,
                    'skip_holidays' => $skip_holidays
                ];
                
                $schedule_id = $scheduling_ai->generateSchedule($medication_id, $user_id, $preferences);
                
                if ($schedule_id) {
                    $message = 'Medication added successfully with AI-optimized schedule!';
                } else {
                    $message = 'Medication added, but AI scheduling failed. Using default schedule.';
                }
            } else {
                // Generate basic schedule
                $this->generateBasicSchedule($medication_id, $user_id, $frequency, $start_date, $end_date);
                $message = 'Medication added successfully!';
            }
            
            $pdo->commit();
            log_user_action('medication_added', [
                'medication_name' => $medicine_name,
                'frequency' => $frequency,
                'ai_scheduling' => $use_ai_scheduling
            ]);
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Failed to add medication: ' . $e->getMessage();
        }
    }
}

// Get user's timezone and preferences
$user_profile = get_user_profile($user_id);
$timezone = $user_profile['timezone'] ?? 'UTC';

// Get user's meal times for AI suggestions
$meal_times = getUserMealTimes($user_id);

function generateBasicSchedule($medication_id, $user_id, $frequency, $start_date, $end_date) {
    global $pdo;
    
    $times = [];
    switch ($frequency) {
        case 'once_daily':
            $times = ['08:00:00'];
            break;
        case 'twice_daily':
            $times = ['08:00:00', '20:00:00'];
            break;
        case 'three_times_daily':
            $times = ['08:00:00', '14:00:00', '20:00:00'];
            break;
        case 'four_times_daily':
            $times = ['08:00:00', '12:00:00', '16:00:00', '20:00:00'];
            break;
        case 'every_6_hours':
            $times = ['06:00:00', '12:00:00', '18:00:00', '00:00:00'];
            break;
        case 'every_8_hours':
            $times = ['08:00:00', '16:00:00', '00:00:00'];
            break;
        case 'every_12_hours':
            $times = ['08:00:00', '20:00:00'];
            break;
        default:
            $times = ['08:00:00'];
    }
    
    // Create schedule record
    $stmt = $pdo->prepare('
        INSERT INTO schedules (medication_id, frequency_type, time, quantity, timezone, take_with_food) 
        VALUES (?, ?, ?, ?, ?, ?)
    ');
    $stmt->execute([$medication_id, 'daily', $times[0], 1, 'UTC', 'anytime']);
    $schedule_id = $pdo->lastInsertId();
    
    // Add additional times if multiple daily
    if (count($times) > 1) {
        for ($i = 1; $i < count($times); $i++) {
            $stmt = $pdo->prepare('
                INSERT INTO daily_doses (schedule_id, dose_time, dose_quantity) 
                VALUES (?, ?, ?)
            ');
            $stmt->execute([$schedule_id, $times[$i], 1]);
        }
    }
    
    // Generate schedule logs
    $current_date = $start_date;
    $end_date_obj = new DateTime($end_date ?: date('Y-m-d', strtotime('+1 year')));
    
    while ($current_date <= $end_date_obj->format('Y-m-d')) {
        foreach ($times as $time) {
            $stmt = $pdo->prepare('
                INSERT INTO schedule_logs (user_id, medication_id, schedule_id, date, scheduled_time, status) 
                VALUES (?, ?, ?, ?, ?, "pending")
            ');
            $stmt->execute([$user_id, $medication_id, $schedule_id, $current_date, $time]);
        }
        $current_date = date('Y-m-d', strtotime($current_date . ' +1 day'));
    }
}

function getUserMealTimes($user_id) {
    // This would typically come from user preferences
    // For now, return default meal times
    return [
        'breakfast' => '08:00:00',
        'lunch' => '12:30:00',
        'dinner' => '19:00:00'
    ];
}
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MediTrack - Add Medication</title>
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
            <li class="nav-item"><a class="nav-link active" href="/MediTrack/public/add_medication_enhanced.php">Medications</a></li>
            <li class="nav-item"><a class="nav-link" href="/MediTrack/public/prescriptions.php">Prescriptions</a></li>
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
                <a class="list-group-item active" href="/MediTrack/public/add_medication_enhanced.php">My Medications</a>
                <a class="list-group-item" href="/MediTrack/public/prescriptions.php">Prescriptions</a>
                <a class="list-group-item" href="/MediTrack/public/profile.php">Health Profile</a>
                <a class="list-group-item" href="/MediTrack/public/reports.php">Reports</a>
                <a class="list-group-item" href="/MediTrack/public/settings.php">Settings</a>
                <a class="list-group-item" href="/MediTrack/public/logout.php">Logout</a>
            </div>
        </aside>
        
        <main class="content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4>Add New Medication</h4>
                <a href="/MediTrack/public/dashboard_enhanced.php" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Back to Dashboard
                </a>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="post" class="card shadow-sm p-4">
                <!-- Basic Information -->
                <div class="row mb-4">
                    <div class="col-12">
                        <h5 class="mb-3">Medication Information</h5>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Medicine Name *</label>
                            <input type="text" name="medicine_name" class="form-control" required value="<?php echo htmlspecialchars($_POST['medicine_name'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Generic Name</label>
                            <input type="text" name="generic_name" class="form-control" value="<?php echo htmlspecialchars($_POST['generic_name'] ?? ''); ?>">
                        </div>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label class="form-label">Dosage *</label>
                            <input type="text" name="dosage" class="form-control" required placeholder="e.g., 1 tablet, 5ml" value="<?php echo htmlspecialchars($_POST['dosage'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label class="form-label">Strength</label>
                            <input type="text" name="strength" class="form-control" placeholder="e.g., 500mg, 10mg/ml" value="<?php echo htmlspecialchars($_POST['strength'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label class="form-label">Form</label>
                            <select name="form" class="form-select">
                                <option value="">Select Form</option>
                                <option value="tablet" <?php echo ($_POST['form'] ?? '') === 'tablet' ? 'selected' : ''; ?>>Tablet</option>
                                <option value="capsule" <?php echo ($_POST['form'] ?? '') === 'capsule' ? 'selected' : ''; ?>>Capsule</option>
                                <option value="liquid" <?php echo ($_POST['form'] ?? '') === 'liquid' ? 'selected' : ''; ?>>Liquid</option>
                                <option value="injection" <?php echo ($_POST['form'] ?? '') === 'injection' ? 'selected' : ''; ?>>Injection</option>
                                <option value="cream" <?php echo ($_POST['form'] ?? '') === 'cream' ? 'selected' : ''; ?>>Cream</option>
                                <option value="patch" <?php echo ($_POST['form'] ?? '') === 'patch' ? 'selected' : ''; ?>>Patch</option>
                                <option value="inhaler" <?php echo ($_POST['form'] ?? '') === 'inhaler' ? 'selected' : ''; ?>>Inhaler</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Scheduling Information -->
                <div class="row mb-4">
                    <div class="col-12">
                        <h5 class="mb-3">Scheduling & Timing</h5>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Frequency *</label>
                            <select name="frequency" class="form-select" id="frequencySelect" required>
                                <option value="once_daily" <?php echo ($_POST['frequency'] ?? '') === 'once_daily' ? 'selected' : ''; ?>>Once Daily</option>
                                <option value="twice_daily" <?php echo ($_POST['frequency'] ?? '') === 'twice_daily' ? 'selected' : ''; ?>>Twice Daily</option>
                                <option value="three_times_daily" <?php echo ($_POST['frequency'] ?? '') === 'three_times_daily' ? 'selected' : ''; ?>>Three Times Daily</option>
                                <option value="four_times_daily" <?php echo ($_POST['frequency'] ?? '') === 'four_times_daily' ? 'selected' : ''; ?>>Four Times Daily</option>
                                <option value="every_6_hours" <?php echo ($_POST['frequency'] ?? '') === 'every_6_hours' ? 'selected' : ''; ?>>Every 6 Hours</option>
                                <option value="every_8_hours" <?php echo ($_POST['frequency'] ?? '') === 'every_8_hours' ? 'selected' : ''; ?>>Every 8 Hours</option>
                                <option value="every_12_hours" <?php echo ($_POST['frequency'] ?? '') === 'every_12_hours' ? 'selected' : ''; ?>>Every 12 Hours</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Take With Food</label>
                            <select name="take_with_food" class="form-select">
                                <option value="anytime" <?php echo ($_POST['take_with_food'] ?? '') === 'anytime' ? 'selected' : ''; ?>>Anytime</option>
                                <option value="before" <?php echo ($_POST['take_with_food'] ?? '') === 'before' ? 'selected' : ''; ?>>Before Meals</option>
                                <option value="with" <?php echo ($_POST['take_with_food'] ?? '') === 'with' ? 'selected' : ''; ?>>With Meals</option>
                                <option value="after" <?php echo ($_POST['take_with_food'] ?? '') === 'after' ? 'selected' : ''; ?>>After Meals</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- AI Scheduling Options -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card bg-light">
                            <div class="card-body">
                                <h6 class="card-title">
                                    <i class="bi bi-robot"></i> AI-Powered Smart Scheduling
                                    <span class="badge bg-primary ms-2">New</span>
                                </h6>
                                <p class="card-text text-muted mb-3">
                                    Let our AI analyze your medication history and lifestyle to create the optimal schedule for better adherence.
                                </p>
                                
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" id="use_ai_scheduling" name="use_ai_scheduling" <?php echo isset($_POST['use_ai_scheduling']) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="use_ai_scheduling">
                                        <strong>Enable AI Smart Scheduling</strong>
                                    </label>
                                </div>
                                
                                <div id="aiOptions" style="display: none;">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Time Zone</label>
                                                <select name="timezone" class="form-select">
                                                    <option value="UTC" <?php echo ($_POST['timezone'] ?? '') === 'UTC' ? 'selected' : ''; ?>>UTC</option>
                                                    <option value="America/New_York" <?php echo ($_POST['timezone'] ?? '') === 'America/New_York' ? 'selected' : ''; ?>>Eastern Time</option>
                                                    <option value="America/Chicago" <?php echo ($_POST['timezone'] ?? '') === 'America/Chicago' ? 'selected' : ''; ?>>Central Time</option>
                                                    <option value="America/Denver" <?php echo ($_POST['timezone'] ?? '') === 'America/Denver' ? 'selected' : ''; ?>>Mountain Time</option>
                                                    <option value="America/Los_Angeles" <?php echo ($_POST['timezone'] ?? '') === 'America/Los_Angeles' ? 'selected' : ''; ?>>Pacific Time</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Schedule Preferences</label>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" id="skip_weekends" name="skip_weekends" <?php echo isset($_POST['skip_weekends']) ? 'checked' : ''; ?>>
                                                    <label class="form-check-label" for="skip_weekends">Skip Weekends</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" id="skip_holidays" name="skip_holidays" <?php echo isset($_POST['skip_holidays']) ? 'checked' : ''; ?>>
                                                    <label class="form-check-label" for="skip_holidays">Skip Holidays</label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="alert alert-info">
                                        <h6 class="alert-heading">AI Analysis Includes:</h6>
                                        <ul class="mb-0">
                                            <li>Your historical medication adherence patterns</li>
                                            <li>Optimal timing based on your lifestyle</li>
                                            <li>Meal timing integration for better absorption</li>
                                            <li>Continuous optimization based on your behavior</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Dates and Instructions -->
                <div class="row mb-4">
                    <div class="col-12">
                        <h5 class="mb-3">Duration & Instructions</h5>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label class="form-label">Start Date *</label>
                            <input type="date" name="start_date" class="form-control" required value="<?php echo $_POST['start_date'] ?? date('Y-m-d'); ?>">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label class="form-label">End Date</label>
                            <input type="date" name="end_date" class="form-control" value="<?php echo $_POST['end_date'] ?? ''; ?>">
                            <div class="form-text">Leave empty for ongoing medication</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label class="form-label">Refill Date</label>
                            <input type="date" name="refill_date" class="form-control" value="<?php echo $_POST['refill_date'] ?? ''; ?>">
                        </div>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-12">
                        <div class="mb-3">
                            <label class="form-label">Special Instructions</label>
                            <textarea name="instructions" class="form-control" rows="3" placeholder="Any special instructions for taking this medication..."><?php echo htmlspecialchars($_POST['instructions'] ?? ''); ?></textarea>
                        </div>
                    </div>
                </div>

                <!-- Refill Reminder -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="refill_reminder" name="refill_reminder" <?php echo isset($_POST['refill_reminder']) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="refill_reminder">
                                <strong>Enable Refill Reminders</strong>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-plus-circle"></i> Add Medication
                    </button>
                    <a href="/MediTrack/public/dashboard_enhanced.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </main>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const aiCheckbox = document.getElementById('use_ai_scheduling');
    const aiOptions = document.getElementById('aiOptions');
    
    aiCheckbox.addEventListener('change', function() {
        aiOptions.style.display = this.checked ? 'block' : 'none';
    });
    
    // Trigger change event on page load
    aiCheckbox.dispatchEvent(new Event('change'));
});
</script>

</body>
</html>
