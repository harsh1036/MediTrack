<?php
require_once __DIR__ . '/../includes/auth_enhanced.php';
require_once __DIR__ . '/../includes/db_enhanced.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/notification_service.php';
require_login();

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];
$pdo = get_enhanced_db();
$message = '';
$error = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'mark_read') {
        $notification_id = (int)($_POST['notification_id'] ?? 0);
        if ($notification_id) {
            $stmt = $pdo->prepare('UPDATE notifications SET status = "read" WHERE id = ? AND user_id = ?');
            $stmt->execute([$notification_id, $user_id]);
            $message = 'Notification marked as read.';
        }
    }
    
    elseif ($action === 'mark_all_read') {
        $stmt = $pdo->prepare('UPDATE notifications SET status = "read" WHERE user_id = ? AND status = "unread"');
        $stmt->execute([$user_id]);
        $message = 'All notifications marked as read.';
    }
    
    elseif ($action === 'delete_notification') {
        $notification_id = (int)($_POST['notification_id'] ?? 0);
        if ($notification_id) {
            $stmt = $pdo->prepare('DELETE FROM notifications WHERE id = ? AND user_id = ?');
            $stmt->execute([$notification_id, $user_id]);
            $message = 'Notification deleted.';
        }
    }
    
    elseif ($action === 'test_notification') {
        $channel = $_POST['channel'] ?? 'email';
        $notificationService = new NotificationService();
        
        $title = "Test Notification";
        $message_text = "This is a test notification to verify your {$channel} settings are working correctly.";
        
        $result = $notificationService->sendNotification($user_id, 'test', $title, $message_text, [$channel]);
        
        if ($result[$channel] ?? false) {
            $message = "Test {$channel} notification sent successfully!";
        } else {
            $error = "Failed to send test {$channel} notification.";
        }
    }
}

// Get notifications
$filter = $_GET['filter'] ?? 'all';
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 20;
$offset = ($page - 1) * $per_page;

$where_clause = 'WHERE user_id = ?';
$params = [$user_id];

if ($filter === 'unread') {
    $where_clause .= ' AND status = "unread"';
} elseif ($filter === 'read') {
    $where_clause .= ' AND status = "read"';
}

$stmt = $pdo->prepare("
    SELECT * FROM notifications 
    {$where_clause}
    ORDER BY created_at DESC 
    LIMIT {$per_page} OFFSET {$offset}
");
$stmt->execute($params);
$notifications = $stmt->fetchAll();

// Get total count for pagination
$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications {$where_clause}");
$count_stmt->execute($params);
$total_notifications = $count_stmt->fetchColumn();
$total_pages = ceil($total_notifications / $per_page);

// Get notification statistics
$stats_stmt = $pdo->prepare('
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = "unread" THEN 1 ELSE 0 END) as unread,
        SUM(CASE WHEN status = "read" THEN 1 ELSE 0 END) as read_count,
        SUM(CASE WHEN status = "failed" THEN 1 ELSE 0 END) as failed
    FROM notifications 
    WHERE user_id = ?
');
$stats_stmt->execute([$user_id]);
$stats = $stats_stmt->fetch();

// Get recent notification types
$types_stmt = $pdo->prepare('
    SELECT type, COUNT(*) as count 
    FROM notifications 
    WHERE user_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY type 
    ORDER BY count DESC
');
$types_stmt->execute([$user_id]);
$recent_types = $types_stmt->fetchAll();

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
                        <i class="bi bi-bell" style="font-size: 2rem;"></i>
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
                        <h6 class="card-title">Unread</h6>
                        <h3><?php echo $stats['unread']; ?></h3>
                    </div>
                    <div class="align-self-center">
                        <i class="bi bi-bell-fill" style="font-size: 2rem;"></i>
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
                        <h6 class="card-title">Read</h6>
                        <h3><?php echo $stats['read_count']; ?></h3>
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
                        <h6 class="card-title">Failed</h6>
                        <h3><?php echo $stats['failed']; ?></h3>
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
    <!-- Notifications List -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="bi bi-bell"></i> Notifications
                </h5>
                <div class="d-flex gap-2">
                    <!-- Filter Dropdown -->
                    <div class="dropdown">
                        <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            <i class="bi bi-funnel"></i> Filter
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item <?php echo $filter === 'all' ? 'active' : ''; ?>" href="?filter=all">All Notifications</a></li>
                            <li><a class="dropdown-item <?php echo $filter === 'unread' ? 'active' : ''; ?>" href="?filter=unread">Unread Only</a></li>
                            <li><a class="dropdown-item <?php echo $filter === 'read' ? 'active' : ''; ?>" href="?filter=read">Read Only</a></li>
                        </ul>
                    </div>
                    
                    <!-- Mark All Read -->
                    <form method="post" class="d-inline">
                        <input type="hidden" name="action" value="mark_all_read">
                        <button type="submit" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-check-all"></i> Mark All Read
                        </button>
                    </form>
                </div>
            </div>
            <div class="card-body p-0">
                <?php if (empty($notifications)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-bell-slash text-muted" style="font-size: 3rem;"></i>
                        <p class="text-muted mt-3">No notifications found.</p>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($notifications as $notification): ?>
                            <div class="list-group-item <?php echo $notification['status'] === 'unread' ? 'bg-light' : ''; ?>">
                                <div class="d-flex w-100 justify-content-between align-items-start">
                                    <div class="flex-grow-1">
                                        <div class="d-flex align-items-center mb-2">
                                            <h6 class="mb-0 me-2"><?php echo htmlspecialchars($notification['title']); ?></h6>
                                            <?php if ($notification['status'] === 'unread'): ?>
                                                <span class="badge bg-primary">New</span>
                                            <?php endif; ?>
                                            <span class="badge bg-<?php echo $notification['status'] === 'sent' ? 'success' : ($notification['status'] === 'failed' ? 'danger' : 'secondary'); ?> ms-2">
                                                <?php echo ucfirst($notification['status']); ?>
                                            </span>
                                        </div>
                                        <p class="mb-2"><?php echo htmlspecialchars($notification['message']); ?></p>
                                        <div class="d-flex align-items-center text-muted small">
                                            <i class="bi bi-<?php echo $notification['channel'] === 'email' ? 'envelope' : ($notification['channel'] === 'sms' ? 'phone' : ($notification['channel'] === 'push' ? 'phone' : 'browser')); ?> me-1"></i>
                                            <?php echo ucfirst($notification['channel']); ?>
                                            <span class="mx-2">•</span>
                                            <i class="bi bi-clock me-1"></i>
                                            <?php echo date('M j, Y g:i A', strtotime($notification['created_at'])); ?>
                                        </div>
                                    </div>
                                    <div class="flex-shrink-0">
                                        <div class="btn-group btn-group-sm">
                                            <?php if ($notification['status'] === 'unread'): ?>
                                                <form method="post" class="d-inline">
                                                    <input type="hidden" name="action" value="mark_read">
                                                    <input type="hidden" name="notification_id" value="<?php echo $notification['id']; ?>">
                                                    <button type="submit" class="btn btn-outline-primary btn-sm" title="Mark as Read">
                                                        <i class="bi bi-check"></i>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                            <form method="post" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this notification?')">
                                                <input type="hidden" name="action" value="delete_notification">
                                                <input type="hidden" name="notification_id" value="<?php echo $notification['id']; ?>">
                                                <button type="submit" class="btn btn-outline-danger btn-sm" title="Delete">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="card-footer">
                    <nav aria-label="Notifications pagination">
                        <ul class="pagination pagination-sm justify-content-center mb-0">
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?filter=<?php echo $filter; ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>
                        </ul>
                    </nav>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="col-md-4">
        <!-- Test Notifications -->
        <div class="card mb-4">
            <div class="card-header">
                <h6 class="mb-0">
                    <i class="bi bi-gear"></i> Test Notifications
                </h6>
            </div>
            <div class="card-body">
                <p class="small text-muted mb-3">Test your notification channels to ensure they're working properly.</p>
                
                <form method="post">
                    <input type="hidden" name="action" value="test_notification">
                    
                    <div class="mb-3">
                        <label class="form-label">Channel</label>
                        <select name="channel" class="form-select form-select-sm">
                            <option value="email">Email</option>
                            <option value="browser">Browser</option>
                            <option value="sms">SMS</option>
                            <option value="push">Push</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-outline-primary btn-sm w-100">
                        <i class="bi bi-send"></i> Send Test
                    </button>
                </form>
            </div>
        </div>

        <!-- Recent Types -->
        <div class="card mb-4">
            <div class="card-header">
                <h6 class="mb-0">
                    <i class="bi bi-pie-chart"></i> Recent Types (7 days)
                </h6>
            </div>
            <div class="card-body">
                <?php if (empty($recent_types)): ?>
                    <p class="text-muted small">No recent activity.</p>
                <?php else: ?>
                    <?php foreach ($recent_types as $type): ?>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="small"><?php echo ucfirst(str_replace('_', ' ', $type['type'])); ?></span>
                            <span class="badge bg-primary"><?php echo $type['count']; ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0">
                    <i class="bi bi-lightning"></i> Quick Actions
                </h6>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="/MediTrack/enhanced/public/notification_settings.php" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-gear"></i> Notification Settings
                    </a>
                    <a href="/MediTrack/enhanced/public/dashboard_enhanced.php" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-house"></i> Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();

// Render the page using the layout system
renderEnhancedPage(
    'Enhanced Notifications',
    $content,
    $user_role,
    'notifications',
    'Manage your enhanced notification preferences and history'
);
?>
