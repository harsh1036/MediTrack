<?php
/**
 * Enhanced Layout Component
 * Provides common layout structure for the enhanced MediTrack system
 */

function renderEnhancedHead($title = 'MediTrack Enhanced', $additional_css = [], $additional_js = []) {
    echo '<!doctype html>';
    echo '<html>';
    echo '<head>';
    echo '<meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . htmlspecialchars($title) . '</title>';
    
    // Bootstrap CSS
    echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">';
    
    // Bootstrap Icons
    echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">';
    
    // Main CSS
    echo '<link href="/MediTrack/assets/style.css" rel="stylesheet">';
    
    // Additional CSS
    foreach ($additional_css as $css) {
        echo '<link href="' . htmlspecialchars($css) . '" rel="stylesheet">';
    }
    
    // Chart.js for analytics
    if (strpos($title, 'Analytics') !== false) {
        echo '<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>';
    }
    
    // Main JS
    echo '<script src="/MediTrack/assets/app.js" defer></script>';
    echo '<script src="/MediTrack/assets/notifications.js" defer></script>';
    
    // Additional JS
    foreach ($additional_js as $js) {
        echo '<script src="' . htmlspecialchars($js) . '" defer></script>';
    }
    
    echo '</head>';
}

function renderEnhancedBodyStart() {
    echo '<body class="bg-light">';
}

function renderEnhancedBodyEnd() {
    // Bootstrap JS
    echo '<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>';
    echo '</body>';
    echo '</html>';
}

function renderEnhancedContainerStart() {
    echo '<div class="container py-4">';
    echo '<div class="layout">';
}

function renderEnhancedContainerEnd() {
    echo '</div>'; // layout
    echo '</div>'; // container
}

function renderEnhancedPage($title, $content, $user_role, $current_page = '', $subtitle = '') {
    // Include navigation
    require_once __DIR__ . '/navigation.php';
    
    // Start output buffering
    ob_start();
    
    // Render head
    renderEnhancedHead($title);
    renderEnhancedBodyStart();
    
    // Render top navigation
    renderEnhancedTopNav($user_role, $current_page);
    
    // Render container
    renderEnhancedContainerStart();
    
    // Render sidebar
    renderEnhancedSidebar($user_role, $current_page);
    
    // Render main content
    echo '<main class="content">';
    
    // Render page header
    renderEnhancedPageHeader($title, $subtitle);
    
    // Render content
    echo $content;
    
    echo '</main>';
    
    // Close container
    renderEnhancedContainerEnd();
    
    // Render body end
    renderEnhancedBodyEnd();
    
    // Output everything
    echo ob_get_clean();
}

function renderEnhancedAlert($message, $type = 'info') {
    $alert_class = [
        'success' => 'alert-success',
        'error' => 'alert-danger',
        'warning' => 'alert-warning',
        'info' => 'alert-info'
    ][$type] ?? 'alert-info';
    
    echo '<div class="alert ' . $alert_class . ' alert-dismissible fade show" role="alert">';
    echo htmlspecialchars($message);
    echo '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
    echo '</div>';
}

function renderEnhancedCard($title, $content, $class = '') {
    echo '<div class="card ' . $class . '">';
    if ($title) {
        echo '<div class="card-header">';
        echo '<h5 class="mb-0">' . htmlspecialchars($title) . '</h5>';
        echo '</div>';
    }
    echo '<div class="card-body">';
    echo $content;
    echo '</div>';
    echo '</div>';
}

function renderEnhancedModal($id, $title, $content, $footer = '') {
    echo '<div class="modal fade" id="' . htmlspecialchars($id) . '" tabindex="-1">';
    echo '<div class="modal-dialog">';
    echo '<div class="modal-content">';
    echo '<div class="modal-header">';
    echo '<h5 class="modal-title">' . htmlspecialchars($title) . '</h5>';
    echo '<button type="button" class="btn-close" data-bs-dismiss="modal"></button>';
    echo '</div>';
    echo '<div class="modal-body">';
    echo $content;
    echo '</div>';
    if ($footer) {
        echo '<div class="modal-footer">';
        echo $footer;
        echo '</div>';
    }
    echo '</div>';
    echo '</div>';
    echo '</div>';
}
?>
