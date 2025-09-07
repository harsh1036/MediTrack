<?php
/**
 * Enhanced Navigation Component
 * Provides navigation menus for the enhanced MediTrack system
 */

function getEnhancedNavigation($user_role) {
    $nav_items = [];
    
    switch ($user_role) {
        case 'patient':
            $nav_items = [
                'dashboard' => [
                    'title' => 'Dashboard',
                    'url' => '/MediTrack/enhanced/public/dashboard_enhanced.php',
                    'icon' => 'bi-house'
                ],
                'medications' => [
                    'title' => 'My Medications',
                    'url' => '/MediTrack/enhanced/public/add_medication_enhanced.php',
                    'icon' => 'bi-pill'
                ],
                'prescriptions' => [
                    'title' => 'Prescriptions',
                    'url' => '/MediTrack/enhanced/public/prescriptions.php',
                    'icon' => 'bi-file-medical'
                ],
                'analytics' => [
                    'title' => 'Analytics',
                    'url' => '/MediTrack/enhanced/public/analytics.php',
                    'icon' => 'bi-graph-up'
                ],
                'notifications' => [
                    'title' => 'Notifications',
                    'url' => '/MediTrack/enhanced/public/notification_settings.php',
                    'icon' => 'bi-bell'
                ],
                'settings' => [
                    'title' => 'Settings',
                    'url' => '/MediTrack/public/settings.php',
                    'icon' => 'bi-gear'
                ]
            ];
            break;
            
        case 'doctor':
            $nav_items = [
                'dashboard' => [
                    'title' => 'Dashboard',
                    'url' => '/MediTrack/enhanced/public/dashboard_enhanced.php',
                    'icon' => 'bi-house'
                ],
                'patients' => [
                    'title' => 'My Patients',
                    'url' => '/MediTrack/public/patients.php',
                    'icon' => 'bi-people'
                ],
                'prescriptions' => [
                    'title' => 'Prescriptions',
                    'url' => '/MediTrack/enhanced/public/prescriptions.php',
                    'icon' => 'bi-file-medical'
                ],
                'analytics' => [
                    'title' => 'Analytics',
                    'url' => '/MediTrack/enhanced/public/analytics.php',
                    'icon' => 'bi-graph-up'
                ],
                'schedule' => [
                    'title' => 'Schedule',
                    'url' => '/MediTrack/public/schedule.php',
                    'icon' => 'bi-calendar'
                ],
                'settings' => [
                    'title' => 'Settings',
                    'url' => '/MediTrack/public/settings.php',
                    'icon' => 'bi-gear'
                ]
            ];
            break;
            
        case 'pharmacist':
            $nav_items = [
                'dashboard' => [
                    'title' => 'Dashboard',
                    'url' => '/MediTrack/enhanced/public/dashboard_enhanced.php',
                    'icon' => 'bi-house'
                ],
                'prescriptions' => [
                    'title' => 'Prescriptions',
                    'url' => '/MediTrack/enhanced/public/prescriptions.php',
                    'icon' => 'bi-file-medical'
                ],
                'inventory' => [
                    'title' => 'Inventory',
                    'url' => '/MediTrack/public/inventory.php',
                    'icon' => 'bi-box'
                ],
                'verification' => [
                    'title' => 'Verification',
                    'url' => '/MediTrack/public/verification.php',
                    'icon' => 'bi-check-circle'
                ],
                'analytics' => [
                    'title' => 'Analytics',
                    'url' => '/MediTrack/enhanced/public/analytics.php',
                    'icon' => 'bi-graph-up'
                ],
                'settings' => [
                    'title' => 'Settings',
                    'url' => '/MediTrack/public/settings.php',
                    'icon' => 'bi-gear'
                ]
            ];
            break;
            
        case 'admin':
            $nav_items = [
                'dashboard' => [
                    'title' => 'Dashboard',
                    'url' => '/MediTrack/enhanced/public/dashboard_enhanced.php',
                    'icon' => 'bi-house'
                ],
                'users' => [
                    'title' => 'User Management',
                    'url' => '/MediTrack/public/users.php',
                    'icon' => 'bi-people'
                ],
                'system' => [
                    'title' => 'System Settings',
                    'url' => '/MediTrack/public/system.php',
                    'icon' => 'bi-gear-fill'
                ],
                'analytics' => [
                    'title' => 'Analytics',
                    'url' => '/MediTrack/enhanced/public/analytics.php',
                    'icon' => 'bi-graph-up'
                ],
                'prescriptions' => [
                    'title' => 'All Prescriptions',
                    'url' => '/MediTrack/enhanced/public/prescriptions.php',
                    'icon' => 'bi-file-medical'
                ],
                'settings' => [
                    'title' => 'Settings',
                    'url' => '/MediTrack/public/settings.php',
                    'icon' => 'bi-gear'
                ]
            ];
            break;
    }
    
    return $nav_items;
}

function renderEnhancedTopNav($user_role, $current_page = '') {
    $nav_items = getEnhancedNavigation($user_role);
    $user_name = $_SESSION['user_name'] ?? '';
    $role_badge_class = [
        'patient' => 'primary',
        'doctor' => 'success', 
        'pharmacist' => 'info',
        'admin' => 'warning'
    ][$user_role] ?? 'secondary';
    
    echo '<nav class="navbar navbar-light bg-white border-bottom topbar">';
    echo '<div class="container d-flex align-items-center justify-content-between">';
    echo '<a class="navbar-brand" href="/MediTrack/enhanced/public/dashboard_enhanced.php">MediTrack Enhanced</a>';
    echo '<ul class="nav topbar-nav">';
    
    foreach ($nav_items as $key => $item) {
        $active_class = ($current_page === $key) ? 'active' : '';
        echo '<li class="nav-item">';
        echo '<a class="nav-link ' . $active_class . '" href="' . $item['url'] . '">';
        echo '<i class="' . $item['icon'] . '"></i> ' . $item['title'];
        echo '</a>';
        echo '</li>';
    }
    
    echo '</ul>';
    echo '<div class="d-flex align-items-center gap-2">';
    echo '<span class="badge bg-' . $role_badge_class . '">' . ucfirst($user_role) . '</span>';
    echo '<span class="muted d-none d-md-inline">Hello, ' . htmlspecialchars($user_name) . '</span>';
    echo '<a class="btn btn-outline-danger btn-sm" href="/MediTrack/public/logout.php">Logout</a>';
    echo '</div>';
    echo '</div>';
    echo '</nav>';
}

function renderEnhancedSidebar($user_role, $current_page = '') {
    $nav_items = getEnhancedNavigation($user_role);
    
    echo '<aside class="sidebar">';
    echo '<div class="list-group">';
    
    foreach ($nav_items as $key => $item) {
        $active_class = ($current_page === $key) ? 'active' : '';
        echo '<a class="list-group-item ' . $active_class . '" href="' . $item['url'] . '">';
        echo '<i class="' . $item['icon'] . '"></i> ' . $item['title'];
        echo '</a>';
    }
    
    echo '</div>';
    echo '</aside>';
}

function renderEnhancedPageHeader($title, $subtitle = '') {
    echo '<div class="d-flex justify-content-between align-items-center mb-4">';
    echo '<div>';
    echo '<h4>' . htmlspecialchars($title) . '</h4>';
    if ($subtitle) {
        echo '<p class="text-muted mb-0">' . htmlspecialchars($subtitle) . '</p>';
    }
    echo '</div>';
    echo '<div class="text-muted">';
    echo '<i class="bi bi-calendar3"></i> ' . date('l, F j, Y');
    echo '</div>';
    echo '</div>';
}
?>
