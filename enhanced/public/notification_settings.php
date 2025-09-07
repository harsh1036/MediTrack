<?php
require_once __DIR__ . '/../includes/auth_enhanced.php';
require_once __DIR__ . '/../includes/notification_service.php';
require_login();

$user_id = $_SESSION['user_id'];
$pdo = get_db();
$message = '';
$error = '';

// Create notification tables if they don't exist
createNotificationTables();

// Load existing notification preferences
$reminder_prefs = [];
$notification_prefs = [];

$stmt = $pdo->prepare('SELECT type, time_before, active FROM reminders WHERE user_id = ?');
$stmt->execute([$user_id]);
$reminder_prefs = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT channel, enabled, quiet_hours_start, quiet_hours_end FROM notification_preferences WHERE user_id = ?');
$stmt->execute([$user_id]);
$notification_prefs = $stmt->fetchAll();

// Convert to associative array
$prefs = [
    'email' => ['time_before' => 15, 'active' => 0],
    'browser' => ['time_before' => 15, 'active' => 0],
    'sms' => ['time_before' => 15, 'active' => 0],
    'push' => ['time_before' => 15, 'active' => 0]
];

foreach ($reminder_prefs as $pref) {
    $prefs[$pref['type']] = [
        'time_before' => (int)$pref['time_before'],
        'active' => (int)$pref['active']
    ];
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email_active = isset($_POST['email_active']) ? 1 : 0;
    $email_before = max(0, (int)($_POST['email_before'] ?? 15));
    $browser_active = isset($_POST['browser_active']) ? 1 : 0;
    $browser_before = max(0, (int)($_POST['browser_before'] ?? 15));
    $sms_active = isset($_POST['sms_active']) ? 1 : 0;
    $sms_before = max(0, (int)($_POST['sms_before'] ?? 15));
    $push_active = isset($_POST['push_active']) ? 1 : 0;
    $push_before = max(0, (int)($_POST['push_before'] ?? 15));
    
    // Advanced settings
    $quiet_hours_enabled = isset($_POST['quiet_hours_enabled']) ? 1 : 0;
    $quiet_hours_start = $_POST['quiet_hours_start'] ?? '22:00';
    $quiet_hours_end = $_POST['quiet_hours_end'] ?? '08:00';
    $escalation_enabled = isset($_POST['escalation_enabled']) ? 1 : 0;
    $escalation_delay = max(30, (int)($_POST['escalation_delay'] ?? 60));
    
    try {
        $pdo->beginTransaction();
        
        // Update reminder preferences
        $upsert = $pdo->prepare('
            INSERT INTO reminders (user_id, type, time_before, active) 
            VALUES (?, ?, ?, ?) 
            ON DUPLICATE KEY UPDATE time_before = VALUES(time_before), active = VALUES(active)
        ');
        
        $upsert->execute([$user_id, 'email', $email_before, $email_active]);
        $upsert->execute([$user_id, 'browser', $browser_before, $browser_active]);
        $upsert->execute([$user_id, 'sms', $sms_before, $sms_active]);
        $upsert->execute([$user_id, 'push', $push_before, $push_active]);
        
        // Update notification preferences
        $upsert_prefs = $pdo->prepare('
            INSERT INTO notification_preferences (user_id, channel, enabled, quiet_hours_start, quiet_hours_end, escalation_enabled, escalation_delay) 
            VALUES (?, ?, ?, ?, ?, ?, ?) 
            ON DUPLICATE KEY UPDATE enabled = VALUES(enabled), quiet_hours_start = VALUES(quiet_hours_start), 
            quiet_hours_end = VALUES(quiet_hours_end), escalation_enabled = VALUES(escalation_enabled), escalation_delay = VALUES(escalation_delay)
        ');
        
        $upsert_prefs->execute([$user_id, 'email', $email_active, $quiet_hours_start, $quiet_hours_end, $escalation_enabled, $escalation_delay]);
        $upsert_prefs->execute([$user_id, 'browser', $browser_active, $quiet_hours_start, $quiet_hours_end, $escalation_enabled, $escalation_delay]);
        $upsert_prefs->execute([$user_id, 'sms', $sms_active, $quiet_hours_start, $quiet_hours_end, $escalation_enabled, $escalation_delay]);
        $upsert_prefs->execute([$user_id, 'push', $push_active, $quiet_hours_start, $quiet_hours_end, $escalation_enabled, $escalation_delay]);
        
        $pdo->commit();
        $message = 'Notification preferences saved successfully!';
        
        // Update local preferences
        $prefs['email'] = ['time_before' => $email_before, 'active' => $email_active];
        $prefs['browser'] = ['time_before' => $browser_before, 'active' => $browser_active];
        $prefs['sms'] = ['time_before' => $sms_before, 'active' => $sms_active];
        $prefs['push'] = ['time_before' => $push_before, 'active' => $push_active];
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = 'Failed to save preferences: ' . $e->getMessage();
    }
}

// Test notification functionality
if (isset($_POST['test_notification'])) {
    $channel = $_POST['test_channel'] ?? 'email';
    $notificationService = new NotificationService();
    
    $title = "Test Notification";
    $message = "This is a test notification to verify your {$channel} settings are working correctly.";
    
    $result = $notificationService->sendNotification($user_id, 'test', $title, $message, [$channel]);
    
    if ($result[$channel] ?? false) {
        $message = "Test {$channel} notification sent successfully!";
    } else {
        $error = "Failed to send test {$channel} notification. Please check your settings.";
    }
}
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MediTrack - Notification Settings</title>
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
            <li class="nav-item"><a class="nav-link" href="/MediTrack/public/add_medication_enhanced.php">Medications</a></li>
            <li class="nav-item"><a class="nav-link" href="/MediTrack/public/prescriptions.php">Prescriptions</a></li>
            <li class="nav-item"><a class="nav-link" href="/MediTrack/public/analytics.php">Analytics</a></li>
            <li class="nav-item"><a class="nav-link active" href="/MediTrack/public/notification_settings.php">Notifications</a></li>
        </ul>
        <div class="d-flex align-items-center gap-2">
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
                <a class="list-group-item" href="/MediTrack/public/analytics.php">Analytics</a>
                <a class="list-group-item active" href="/MediTrack/public/notification_settings.php">Notifications</a>
                <a class="list-group-item" href="/MediTrack/public/settings.php">Settings</a>
                <a class="list-group-item" href="/MediTrack/public/logout.php">Logout</a>
            </div>
        </aside>
        
        <main class="content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4>Notification Settings</h4>
                <div class="text-muted">
                    <i class="bi bi-bell"></i> Manage your notification preferences
                </div>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="post" class="card shadow-sm p-4">
                <!-- Email Notifications -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h6 class="mb-0">📧 Email Notifications</h6>
                    </div>
                    <div class="card-body">
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" id="email_active" name="email_active" <?php echo $prefs['email']['active'] ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="email_active">
                                <strong>Enable Email Notifications</strong>
                            </label>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Remind me (minutes before)</label>
                                    <input type="number" class="form-control" name="email_before" min="0" max="1440" value="<?php echo $prefs['email']['time_before']; ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="d-flex align-items-end">
                                    <button type="submit" name="test_notification" value="1" class="btn btn-outline-primary btn-sm">
                                        <input type="hidden" name="test_channel" value="email">
                                        <i class="bi bi-send"></i> Test Email
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- SMS Notifications -->
                <div class="card mb-4">
                    <div class="card-header bg-success text-white">
                        <h6 class="mb-0">📱 SMS Notifications</h6>
                    </div>
                    <div class="card-body">
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" id="sms_active" name="sms_active" <?php echo $prefs['sms']['active'] ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="sms_active">
                                <strong>Enable SMS Notifications</strong>
                            </label>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Remind me (minutes before)</label>
                                    <input type="number" class="form-control" name="sms_before" min="0" max="1440" value="<?php echo $prefs['sms']['time_before']; ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="d-flex align-items-end">
                                    <button type="submit" name="test_notification" value="1" class="btn btn-outline-success btn-sm">
                                        <input type="hidden" name="test_channel" value="sms">
                                        <i class="bi bi-send"></i> Test SMS
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="alert alert-info">
                            <small><i class="bi bi-info-circle"></i> SMS notifications require a valid phone number in your profile.</small>
                        </div>
                    </div>
                </div>

                <!-- Browser Notifications -->
                <div class="card mb-4">
                    <div class="card-header bg-info text-white">
                        <h6 class="mb-0">🌐 Browser Notifications</h6>
                    </div>
                    <div class="card-body">
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" id="browser_active" name="browser_active" <?php echo $prefs['browser']['active'] ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="browser_active">
                                <strong>Enable Browser Notifications</strong>
                            </label>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Remind me (minutes before)</label>
                                    <input type="number" class="form-control" name="browser_before" min="0" max="1440" value="<?php echo $prefs['browser']['time_before']; ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="d-flex align-items-end">
                                    <button type="submit" name="test_notification" value="1" class="btn btn-outline-info btn-sm">
                                        <input type="hidden" name="test_channel" value="browser">
                                        <i class="bi bi-send"></i> Test Browser
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="alert alert-warning">
                            <small><i class="bi bi-exclamation-triangle"></i> You may need to allow notifications in your browser settings.</small>
                        </div>
                    </div>
                </div>

                <!-- Push Notifications -->
                <div class="card mb-4">
                    <div class="card-header bg-warning text-white">
                        <h6 class="mb-0">📲 Push Notifications</h6>
                    </div>
                    <div class="card-body">
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" id="push_active" name="push_active" <?php echo $prefs['push']['active'] ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="push_active">
                                <strong>Enable Push Notifications</strong>
                            </label>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Remind me (minutes before)</label>
                                    <input type="number" class="form-control" name="push_before" min="0" max="1440" value="<?php echo $prefs['push']['time_before']; ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="d-flex align-items-end">
                                    <button type="submit" name="test_notification" value="1" class="btn btn-outline-warning btn-sm">
                                        <input type="hidden" name="test_channel" value="push">
                                        <i class="bi bi-send"></i> Test Push
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="alert alert-info">
                            <small><i class="bi bi-info-circle"></i> Push notifications work with the MediTrack mobile app.</small>
                        </div>
                    </div>
                </div>

                <!-- Advanced Settings -->
                <div class="card mb-4">
                    <div class="card-header bg-secondary text-white">
                        <h6 class="mb-0">⚙️ Advanced Settings</h6>
                    </div>
                    <div class="card-body">
                        <!-- Quiet Hours -->
                        <div class="mb-4">
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" id="quiet_hours_enabled" name="quiet_hours_enabled" <?php echo isset($_POST['quiet_hours_enabled']) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="quiet_hours_enabled">
                                    <strong>Enable Quiet Hours</strong>
                                </label>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Quiet Hours Start</label>
                                        <input type="time" class="form-control" name="quiet_hours_start" value="<?php echo $_POST['quiet_hours_start'] ?? '22:00'; ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Quiet Hours End</label>
                                        <input type="time" class="form-control" name="quiet_hours_end" value="<?php echo $_POST['quiet_hours_end'] ?? '08:00'; ?>">
                                    </div>
                                </div>
                            </div>
                            <div class="alert alert-info">
                                <small><i class="bi bi-info-circle"></i> No notifications will be sent during quiet hours (except emergency alerts).</small>
                            </div>
                        </div>

                        <!-- Escalation Settings -->
                        <div class="mb-4">
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" id="escalation_enabled" name="escalation_enabled" <?php echo isset($_POST['escalation_enabled']) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="escalation_enabled">
                                    <strong>Enable Escalation Alerts</strong>
                                </label>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Escalation Delay (minutes)</label>
                                        <input type="number" class="form-control" name="escalation_delay" min="30" max="480" value="<?php echo $_POST['escalation_delay'] ?? '60'; ?>">
                                    </div>
                                </div>
                            </div>
                            <div class="alert alert-warning">
                                <small><i class="bi bi-exclamation-triangle"></i> If you miss a dose, your caregiver will be notified after the specified delay.</small>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Save Settings
                    </button>
                    <a href="/MediTrack/public/dashboard_enhanced.php" class="btn btn-secondary">
                        <i class="bi bi-arrow-left"></i> Back to Dashboard
                    </a>
                </div>
            </form>
        </main>
    </div>
</div>

<script>
// Request browser notification permission
if ('Notification' in window) {
    if (Notification.permission === 'default') {
        Notification.requestPermission();
    }
}

// Test browser notification
function testBrowserNotification() {
    if ('Notification' in window && Notification.permission === 'granted') {
        new Notification('MediTrack Test', {
            body: 'This is a test notification from MediTrack',
            icon: '/MediTrack/assets/icon.png'
        });
    } else {
        alert('Please enable notifications in your browser settings.');
    }
}
</script>

</body>
</html>
