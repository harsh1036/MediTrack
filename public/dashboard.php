<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$pdo = get_db();
$today = (new DateTime('today'))->format('Y-m-d');

// Fetch today's schedule
$stmt = $pdo->prepare('SELECT sl.id as log_id, m.medicine_name, m.dosage, sl.status
    FROM schedule_logs sl
    JOIN medications m ON m.id = sl.medicine_id
    WHERE sl.user_id = ? AND sl.date = ?
    ORDER BY m.medicine_name');
$stmt->execute([$_SESSION['user_id'], $today]);
$rows = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard - MediTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="/MediTrack/assets/style.css" rel="stylesheet">
    <script src="/MediTrack/assets/app.js" defer></script>
    <script src="/MediTrack/assets/notifications.js" defer></script>
</head>
<body class="bg-light">
    <?php include_once __DIR__ . '/nav.php'; ?>
    
    <div class="app-layout">
        <?php include_once __DIR__ . '/sidebar.php'; ?>
        
        <div class="main-wrapper">
            <div class="container-fluid px-4 py-4">
                <main class="content">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h3>Today's Schedule (<?php echo $today; ?>)</h3>
                        <div>
                            <a class="btn btn-sm btn-outline-secondary" href="/MediTrack/public/reports.php">
                                <i class="bi bi-calendar-week"></i> Weekly View
                            </a>
                        </div>
                    </div>

                    <?php if (!$rows): ?>
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i> No scheduled doses today. Add a medication.
                        </div>
                    <?php else: ?>
                        <div class="list-group schedule-list">
                            <?php foreach ($rows as $r): ?>
                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong><?php echo htmlspecialchars($r['medicine_name']); ?></strong>
                                        <div class="text-muted small"><?php echo htmlspecialchars($r['dosage']); ?></div>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge bg-<?php echo $r['status']==='taken'?'success':($r['status']==='missed'?'danger':'secondary'); ?> text-capitalize d-inline-flex align-items-center justify-content-center px-3">
                                            <?php echo htmlspecialchars($r['status']); ?>
                                        </span>
                                        <div class="btn-group">
                                            <a class="btn btn-outline-success btn-sm" href="/MediTrack/public/mark.php?id=<?php echo (int)$r['log_id']; ?>&s=taken">
                                                <i class="bi bi-check-lg"></i> Taken
                                            </a>
                                            <a class="btn btn-outline-danger btn-sm" href="/MediTrack/public/mark.php?id=<?php echo (int)$r['log_id']; ?>&s=missed">
                                                <i class="bi bi-x-lg"></i> Missed
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </main>
            </div>
        </div>
    </div>
</body>
</html>


