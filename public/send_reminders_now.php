<?php
/**
 * Manual script to send reminders immediately
 * Access via: http://localhost/MediTrack/public/send_reminders_now.php
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/email_service.php';
require_login();

// Only allow admin or specific users to access this
// You can modify this check based on your needs
if (!isset($_SESSION['user_id'])) {
    die('Access denied');
}

$emailService = new EmailService();
$pdo = get_db();

// Get today's pending medications for the current user
$today = (new DateTime('today'))->format('Y-m-d');
$current_time = (new DateTime('now'))->format('H:i:s');

$sql = "SELECT sl.id, m.medicine_name, m.dosage, s.time as scheduled_time, u.email, u.name
        FROM schedule_logs sl
        JOIN medications m ON m.id = sl.medicine_id
        JOIN users u ON u.id = sl.user_id
        LEFT JOIN schedules s ON s.med_id = m.id
        WHERE sl.user_id = ? AND sl.date = ? AND sl.status = 'pending'
        AND TIME(s.time) <= ?";

$stmt = $pdo->prepare($sql);
$stmt->execute([$_SESSION['user_id'], $today, $current_time]);
$medications = $stmt->fetchAll();

$sent_count = 0;
$errors = [];

foreach ($medications as $med) {
    if ($emailService->isConfigured() && !empty($med['email'])) {
        $success = $emailService->sendMedicationReminder(
            $med['email'],
            $med['name'],
            $med['medicine_name'],
            $med['dosage'],
            $med['scheduled_time'] ?: '12:00:00',
            $today
        );
        
        if ($success) {
            $sent_count++;
        } else {
            $errors[] = "Failed to send reminder for {$med['medicine_name']}";
        }
    }
}

?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Send Reminders - MediTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">📧 Send Reminders Now</h4>
                    </div>
                    <div class="card-body">
                        <?php if ($sent_count > 0): ?>
                            <div class="alert alert-success">
                                <h5>✅ Success!</h5>
                                <p>Sent <?php echo $sent_count; ?> reminder(s) successfully.</p>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger">
                                <h5>❌ Errors:</h5>
                                <ul class="mb-0">
                                    <?php foreach ($errors as $error): ?>
                                        <li><?php echo htmlspecialchars($error); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (empty($medications)): ?>
                            <div class="alert alert-info">
                                <h5>ℹ️ No Reminders</h5>
                                <p>No pending medications found for today.</p>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!$emailService->isConfigured()): ?>
                            <div class="alert alert-warning">
                                <h5>⚠️ Email Not Configured</h5>
                                <p>Email service is not properly configured. Please check your SMTP settings.</p>
                            </div>
                        <?php endif; ?>
                        
                        <div class="mt-4">
                            <h6>Today's Pending Medications:</h6>
                            <?php if (!empty($medications)): ?>
                                <div class="list-group">
                                    <?php foreach ($medications as $med): ?>
                                        <div class="list-group-item">
                                            <div class="d-flex w-100 justify-content-between">
                                                <h6 class="mb-1"><?php echo htmlspecialchars($med['medicine_name']); ?></h6>
                                                <small><?php echo htmlspecialchars($med['scheduled_time'] ?: 'No time set'); ?></small>
                                            </div>
                                            <p class="mb-1"><?php echo htmlspecialchars($med['dosage']); ?></p>
                                            <small>Email: <?php echo htmlspecialchars($med['email'] ?: 'Not set'); ?></small>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p class="text-muted">No pending medications for today.</p>
                            <?php endif; ?>
                        </div>
                        
                        <div class="mt-4 d-flex gap-2">
                            <a href="/MediTrack/public/settings.php" class="btn btn-primary">
                                <svg width="16" height="16" fill="currentColor" class="me-1">
                                    <path d="M8 3.5a.5.5 0 0 0-1 0V9a.5.5 0 0 0 .252.434l3.5 2a.5.5 0 0 0 .496-.868L8 8.71V3.5z"/>
                                    <path d="M8 16A8 8 0 1 0 8 0a8 8 0 0 0 0 16zm7-8A7 7 0 1 1 1 8a7 7 0 0 1 14 0z"/>
                                </svg>
                                Settings
                            </a>
                            <a href="/MediTrack/public/dashboard.php" class="btn btn-secondary">
                                <svg width="16" height="16" fill="currentColor" class="me-1">
                                    <path d="M8 0a8 8 0 1 0 0 16A8 8 0 0 0 8 0zM4.5 7.5a.5.5 0 0 1 0-1h5.793L8.146 5.354a.5.5 0 1 1 .708-.708l3 3a.5.5 0 0 1 0 .708l-3 3a.5.5 0 0 1-.708-.708L10.293 8.5H4.5z"/>
                                </svg>
                                Dashboard
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
