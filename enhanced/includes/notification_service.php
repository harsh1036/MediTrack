<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/db.php';

/**
 * Multi-Channel Notification Service
 * Handles SMS, Email, Push, and Browser notifications
 */

class NotificationService {
    private $pdo;
    private $emailService;
    private $smsService;
    
    public function __construct() {
        $this->pdo = get_db();
        $this->emailService = new SimpleEmailService();
        $this->smsService = new SMSService();
    }
    
    /**
     * Send notification through multiple channels
     */
    public function sendNotification($user_id, $type, $title, $message, $channels = ['email', 'browser']) {
        $notification_id = $this->createNotificationRecord($user_id, $type, $title, $message, $channels);
        
        $results = [];
        foreach ($channels as $channel) {
            $results[$channel] = $this->sendViaChannel($user_id, $channel, $title, $message, $notification_id);
        }
        
        return $results;
    }
    
    /**
     * Send medication reminder
     */
    public function sendMedicationReminder($user_id, $medication_name, $dosage, $scheduled_time, $date) {
        $user = $this->getUserProfile($user_id);
        if (!$user) return false;
        
        $title = "Medication Reminder - {$medication_name}";
        $message = "Time to take {$dosage} of {$medication_name} at " . date('g:i A', strtotime($scheduled_time));
        
        // Get user's preferred notification channels
        $channels = $this->getUserNotificationChannels($user_id);
        
        return $this->sendNotification($user_id, 'medication_reminder', $title, $message, $channels);
    }
    
    /**
     * Send missed dose alert
     */
    public function sendMissedDoseAlert($user_id, $medication_name, $scheduled_time) {
        $user = $this->getUserProfile($user_id);
        if (!$user) return false;
        
        $title = "Missed Dose Alert - {$medication_name}";
        $message = "You missed your dose of {$medication_name} scheduled for " . date('g:i A', strtotime($scheduled_time)) . ". Please take it as soon as possible.";
        
        $channels = $this->getUserNotificationChannels($user_id);
        return $this->sendNotification($user_id, 'missed_dose', $title, $message, $channels);
    }
    
    /**
     * Send refill reminder
     */
    public function sendRefillReminder($user_id, $medication_name, $refill_date) {
        $user = $this->getUserProfile($user_id);
        if (!$user) return false;
        
        $title = "Refill Reminder - {$medication_name}";
        $message = "Your medication {$medication_name} needs to be refilled by " . date('M j, Y', strtotime($refill_date)) . ". Please contact your pharmacy.";
        
        $channels = $this->getUserNotificationChannels($user_id);
        return $this->sendNotification($user_id, 'refill_reminder', $title, $message, $channels);
    }
    
    /**
     * Send escalation alert to caregiver
     */
    public function sendEscalationAlert($patient_id, $medication_name, $missed_count) {
        $caregivers = $this->getPatientCaregivers($patient_id);
        $patient = $this->getUserProfile($patient_id);
        
        if (empty($caregivers) || !$patient) return false;
        
        $title = "Patient Alert - {$patient['name']}";
        $message = "{$patient['name']} has missed {$missed_count} doses of {$medication_name}. Please check on them.";
        
        $results = [];
        foreach ($caregivers as $caregiver) {
            $channels = $this->getUserNotificationChannels($caregiver['caregiver_id']);
            $results[] = $this->sendNotification($caregiver['caregiver_id'], 'escalation', $title, $message, $channels);
        }
        
        return $results;
    }
    
    /**
     * Send via specific channel
     */
    private function sendViaChannel($user_id, $channel, $title, $message, $notification_id) {
        switch ($channel) {
            case 'email':
                return $this->sendEmailNotification($user_id, $title, $message, $notification_id);
            case 'sms':
                return $this->sendSMSNotification($user_id, $title, $message, $notification_id);
            case 'push':
                return $this->sendPushNotification($user_id, $title, $message, $notification_id);
            case 'browser':
                return $this->sendBrowserNotification($user_id, $title, $message, $notification_id);
            default:
                return false;
        }
    }
    
    /**
     * Send email notification
     */
    private function sendEmailNotification($user_id, $title, $message, $notification_id) {
        $user = $this->getUserProfile($user_id);
        if (!$user || empty($user['email'])) return false;
        
        $html_message = $this->formatEmailMessage($title, $message);
        $result = $this->emailService->sendTestEmail($user['email'], $user['name']);
        
        $this->updateNotificationStatus($notification_id, 'email', $result ? 'sent' : 'failed');
        return $result;
    }
    
    /**
     * Send SMS notification
     */
    private function sendSMSNotification($user_id, $title, $message, $notification_id) {
        $user = $this->getUserProfile($user_id);
        if (!$user || empty($user['phone'])) return false;
        
        $result = $this->smsService->sendSMS($user['phone'], $message);
        $this->updateNotificationStatus($notification_id, 'sms', $result ? 'sent' : 'failed');
        return $result;
    }
    
    /**
     * Send push notification
     */
    private function sendPushNotification($user_id, $title, $message, $notification_id) {
        // This would integrate with Firebase Cloud Messaging or similar
        // For now, we'll store it for the mobile app to fetch
        $this->storePushNotification($user_id, $title, $message);
        $this->updateNotificationStatus($notification_id, 'push', 'sent');
        return true;
    }
    
    /**
     * Send browser notification
     */
    private function sendBrowserNotification($user_id, $title, $message, $notification_id) {
        // Store for JavaScript to display
        $this->storeBrowserNotification($user_id, $title, $message);
        $this->updateNotificationStatus($notification_id, 'browser', 'sent');
        return true;
    }
    
    /**
     * Create notification record
     */
    private function createNotificationRecord($user_id, $type, $title, $message, $channels) {
        $stmt = $this->pdo->prepare('
            INSERT INTO notifications (user_id, type, title, message, channel, status, scheduled_for) 
            VALUES (?, ?, ?, ?, ?, "pending", NOW())
        ');
        
        $notification_id = null;
        foreach ($channels as $channel) {
            $stmt->execute([$user_id, $type, $title, $message, $channel]);
            if (!$notification_id) {
                $notification_id = $this->pdo->lastInsertId();
            }
        }
        
        return $notification_id;
    }
    
    /**
     * Update notification status
     */
    private function updateNotificationStatus($notification_id, $channel, $status) {
        $stmt = $this->pdo->prepare('
            UPDATE notifications 
            SET status = ?, sent_at = NOW() 
            WHERE id = ? AND channel = ?
        ');
        $stmt->execute([$status, $notification_id, $channel]);
    }
    
    /**
     * Get user's preferred notification channels
     */
    private function getUserNotificationChannels($user_id) {
        $stmt = $this->pdo->prepare('
            SELECT type FROM reminders 
            WHERE user_id = ? AND active = 1
        ');
        $stmt->execute([$user_id]);
        $channels = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        return $channels ?: ['email'];
    }
    
    /**
     * Get user profile
     */
    private function getUserProfile($user_id) {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$user_id]);
        return $stmt->fetch();
    }
    
    /**
     * Get patient's caregivers
     */
    private function getPatientCaregivers($patient_id) {
        $stmt = $this->pdo->prepare('
            SELECT caregiver_id FROM caregiver_relationships 
            WHERE patient_id = ?
        ');
        $stmt->execute([$patient_id]);
        return $stmt->fetchAll();
    }
    
    /**
     * Format email message
     */
    private function formatEmailMessage($title, $message) {
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>{$title}</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 20px; background-color: #f4f4f4; }
                .container { max-width: 600px; margin: 0 auto; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
                .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center; }
                .header h1 { margin: 0; font-size: 24px; font-weight: 300; }
                .content { padding: 30px; }
                .footer { background: #f8f9fa; padding: 20px; text-align: center; color: #666; font-size: 14px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>🔔 MediTrack Notification</h1>
                </div>
                <div class='content'>
                    <h2>{$title}</h2>
                    <p>{$message}</p>
                </div>
                <div class='footer'>
                    <p>This is an automated notification from MediTrack.<br>Please do not reply to this email.</p>
                </div>
            </div>
        </body>
        </html>";
    }
    
    /**
     * Store push notification for mobile app
     */
    private function storePushNotification($user_id, $title, $message) {
        $stmt = $this->pdo->prepare('
            INSERT INTO push_notifications (user_id, title, message, status, created_at) 
            VALUES (?, ?, ?, "pending", NOW())
        ');
        $stmt->execute([$user_id, $title, $message]);
    }
    
    /**
     * Store browser notification
     */
    private function storeBrowserNotification($user_id, $title, $message) {
        $stmt = $this->pdo->prepare('
            INSERT INTO browser_notifications (user_id, title, message, status, created_at) 
            VALUES (?, ?, ?, "pending", NOW())
        ');
        $stmt->execute([$user_id, $title, $message]);
    }
    
    /**
     * Process scheduled notifications
     */
    public function processScheduledNotifications() {
        $stmt = $this->pdo->prepare('
            SELECT * FROM notifications 
            WHERE status = "pending" AND scheduled_for <= NOW()
            ORDER BY created_at ASC
            LIMIT 100
        ');
        $stmt->execute();
        $notifications = $stmt->fetchAll();
        
        $processed = 0;
        foreach ($notifications as $notification) {
            $this->sendViaChannel(
                $notification['user_id'],
                $notification['channel'],
                $notification['title'],
                $notification['message'],
                $notification['id']
            );
            $processed++;
        }
        
        return $processed;
    }
}

/**
 * SMS Service using Twilio
 */
class SMSService {
    private $account_sid;
    private $auth_token;
    private $from_number;
    
    public function __construct() {
        global $TWILIO_ACCOUNT_SID, $TWILIO_AUTH_TOKEN, $TWILIO_FROM_NUMBER;
        $this->account_sid = $TWILIO_ACCOUNT_SID;
        $this->auth_token = $TWILIO_AUTH_TOKEN;
        $this->from_number = $TWILIO_FROM_NUMBER;
    }
    
    /**
     * Send SMS via Twilio
     */
    public function sendSMS($to, $message) {
        if (empty($this->account_sid) || empty($this->auth_token)) {
            error_log("Twilio credentials not configured");
            return false;
        }
        
        $url = "https://api.twilio.com/2010-04-01/Accounts/{$this->account_sid}/Messages.json";
        
        $data = [
            'From' => $this->from_number,
            'To' => $to,
            'Body' => $message
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_USERPWD, "{$this->account_sid}:{$this->auth_token}");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($http_code === 200) {
            error_log("SMS sent successfully to: {$to}");
            return true;
        } else {
            error_log("SMS failed to send to: {$to}. Response: {$response}");
            return false;
        }
    }
}

// Create additional tables for notifications
function createNotificationTables() {
    $pdo = get_db();
    
    // Push notifications table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS push_notifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            title VARCHAR(200) NOT NULL,
            message TEXT NOT NULL,
            status ENUM('pending', 'sent', 'failed') NOT NULL DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            sent_at TIMESTAMP NULL,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )
    ");
    
    // Browser notifications table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS browser_notifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            title VARCHAR(200) NOT NULL,
            message TEXT NOT NULL,
            status ENUM('pending', 'sent', 'failed') NOT NULL DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            sent_at TIMESTAMP NULL,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )
    ");
}

?>
