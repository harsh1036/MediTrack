<?php
if (!isset($_SESSION)) {
    session_start();
}

// Get current page name for active state
$current_page = basename($_SERVER['PHP_SELF'], '.php');
?>
<aside class="sidebar">
    <div class="list-group">
        <a class="list-group-item <?php echo $current_page === 'dashboard' ? 'active' : ''; ?>" 
           href="/MediTrack/public/dashboard.php">Dashboard</a>
        <a class="list-group-item <?php echo $current_page === 'add_medication' ? 'active' : ''; ?>" 
           href="/MediTrack/public/add_medication.php">Medications</a>
        <a class="list-group-item <?php echo $current_page === 'reports' ? 'active' : ''; ?>" 
           href="/MediTrack/public/reports.php">Reports</a>
        <a class="list-group-item <?php echo $current_page === 'settings' ? 'active' : ''; ?>" 
           href="/MediTrack/public/settings.php">Settings</a>
        <a class="list-group-item" href="/MediTrack/public/logout.php">Logout</a>
    </div>
</aside>