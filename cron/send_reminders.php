<?php
/**
 * Cron job script to send medication reminders
 * Run this script every minute via cron:
 * * * * * * /usr/bin/php /path/to/MediTrack/cron/send_reminders.php
 */

// Set the working directory to the project root
chdir(dirname(__DIR__));

// Include required files
require_once __DIR__ . '/../includes/email_service.php';

// Log the start of the process
error_log("MediTrack Reminder Cron: Starting at " . date('Y-m-d H:i:s'));

try {
    // Send email reminders
    $email_sent = sendTodaysReminders();
    
    if ($email_sent > 0) {
        error_log("MediTrack Reminder Cron: Sent {$email_sent} email reminders");
    } else {
        error_log("MediTrack Reminder Cron: No reminders to send");
    }
    
} catch (Exception $e) {
    error_log("MediTrack Reminder Cron Error: " . $e->getMessage());
}

error_log("MediTrack Reminder Cron: Completed at " . date('Y-m-d H:i:s'));

?>
