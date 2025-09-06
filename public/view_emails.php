<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$emails_dir = __DIR__ . '/../emails/';
$emails = [];

if (is_dir($emails_dir)) {
    $files = glob($emails_dir . '*.json');
    rsort($files); // Sort by newest first
    
    foreach ($files as $file) {
        $email_data = json_decode(file_get_contents($file), true);
        if ($email_data) {
            $emails[] = $email_data;
        }
    }
}
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Email Log - MediTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/MediTrack/assets/style.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-light bg-white border-bottom topbar">
    <div class="container d-flex align-items-center justify-content-between">
        <a class="navbar-brand" href="/MediTrack/public/dashboard.php">MedReminder</a>
        <ul class="nav topbar-nav">
            <li class="nav-item"><a class="nav-link" href="/MediTrack/public/dashboard.php">Dashboard</a></li>
            <li class="nav-item"><a class="nav-link" href="/MediTrack/public/settings.php">Settings</a></li>
        </ul>
        <div class="d-flex align-items-center gap-2">
            <span class="muted d-none d-md-inline">Hello, <?php echo htmlspecialchars($_SESSION['user_name'] ?? ''); ?></span>
            <a class="btn btn-outline-danger btn-sm" href="/MediTrack/public/logout.php">Logout</a>
        </div>
    </div>
</nav>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4>Email Log</h4>
        <a href="/MediTrack/public/settings.php" class="btn btn-secondary">Back to Settings</a>
    </div>
    
    <?php if (empty($emails)): ?>
        <div class="alert alert-info">
            <h6>No emails sent yet</h6>
            <p class="mb-0">Go to Settings and click "Send Test Email" to test the email functionality.</p>
        </div>
    <?php else: ?>
        <div class="row">
            <?php foreach ($emails as $email): ?>
                <div class="col-md-6 mb-3">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h6 class="mb-0"><?php echo htmlspecialchars($email['subject']); ?></h6>
                            <small class="text-muted"><?php echo htmlspecialchars($email['timestamp']); ?></small>
                        </div>
                        <div class="card-body">
                            <p><strong>To:</strong> <?php echo htmlspecialchars($email['to']); ?></p>
                            <p><strong>From:</strong> <?php echo htmlspecialchars($email['from_name']); ?> &lt;<?php echo htmlspecialchars($email['from']); ?>&gt;</p>
                            <div class="mt-3">
                                <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#email-<?php echo md5($email['timestamp']); ?>">
                                    View Email Content
                                </button>
                            </div>
                            <div class="collapse mt-3" id="email-<?php echo md5($email['timestamp']); ?>">
                                <div class="border rounded p-3" style="max-height: 400px; overflow-y: auto;">
                                    <?php echo $email['body']; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
