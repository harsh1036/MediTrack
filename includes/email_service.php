<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

/**
 * Email Service for MediTrack
 * Handles sending medication reminders via email
 */
class EmailService {
    private $smtp_host;
    private $smtp_port;
    private $smtp_username;
    private $smtp_password;
    private $from_address;
    private $from_name;
    private $smtp_secure;
    
    public function __construct() {
        global $EMAIL_SMTP_HOST, $EMAIL_SMTP_PORT, $EMAIL_SMTP_USERNAME, 
               $EMAIL_SMTP_PASSWORD, $EMAIL_FROM_ADDRESS, $EMAIL_FROM_NAME, $EMAIL_SMTP_SECURE;
        
        $this->smtp_host = $EMAIL_SMTP_HOST;
        $this->smtp_port = $EMAIL_SMTP_PORT;
        $this->smtp_username = "crmprojectintern@gmail.com";
        $this->smtp_password = "xfmu pmfz obzc lssb";
        $this->from_address = "crmprojectintern@gmail.com";
        $this->from_name = "MediTrack";
        $this->smtp_secure = "tls";
    }
    
    /**
     * Send medication reminder email
     */
    public function sendMedicationReminder($user_email, $user_name, $medication_name, $dosage, $scheduled_time, $date) {
        $subject = "Medication Reminder - {$medication_name}";
        
        $html_body = $this->getReminderEmailTemplate($user_name, $medication_name, $dosage, $scheduled_time, $date);
        $text_body = $this->getReminderTextTemplate($user_name, $medication_name, $dosage, $scheduled_time, $date);
        
        return $this->sendEmail($user_email, $subject, $html_body, $text_body);
    }
    
    /**
     * Send test email
     */
    public function sendTestEmail($user_email, $user_name) {
        $subject = "MediTrack Email Test";
        
        $html_body = $this->getTestEmailTemplate($user_name);
        $text_body = "Hello {$user_name},\n\nThis is a test email from MediTrack to verify your email settings are working correctly.\n\nIf you received this email, your notification system is properly configured!\n\nBest regards,\nMediTrack Team";
        
        return $this->sendEmail($user_email, $subject, $html_body, $text_body);
    }
    
    /**
     * Send email using PHP mail() function with proper headers
     */
    private function sendEmail($to, $subject, $html_body, $text_body) {
        // Configure PHP mail settings for Gmail
        ini_set('SMTP', $this->smtp_host);
        ini_set('smtp_port', $this->smtp_port);
        ini_set('sendmail_from', $this->from_address);
        
        // Headers for HTML email
        $headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=UTF-8',
            'From: ' . $this->from_name . ' <' . $this->from_address . '>',
            'Reply-To: ' . $this->from_address,
            'X-Mailer: PHP/' . phpversion()
        ];
        
        $headers_string = implode("\r\n", $headers);
        
        // Send email
        $result = mail($to, $subject, $html_body, $headers_string);
        
        if ($result) {
            error_log("Email sent successfully to: {$to}");
            return true;
        } else {
            error_log("Failed to send email to: {$to}");
            return false;
        }
    }
    
    /**
     * Build email message with proper headers
     */
    private function buildEmailMessage($to, $subject, $html_body, $text_body, $boundary) {
        $message = "To: {$to}\r\n";
        $message .= "From: {$this->from_name} <{$this->from_address}>\r\n";
        $message .= "Reply-To: {$this->from_address}\r\n";
        $message .= "Subject: {$subject}\r\n";
        $message .= "MIME-Version: 1.0\r\n";
        $message .= "Content-Type: multipart/alternative; boundary=\"{$boundary}\"\r\n";
        $message .= "\r\n";
        
        // Plain text version
        $message .= "--{$boundary}\r\n";
        $message .= "Content-Type: text/plain; charset=UTF-8\r\n";
        $message .= "Content-Transfer-Encoding: 7bit\r\n";
        $message .= "\r\n";
        $message .= $text_body . "\r\n";
        
        // HTML version
        $message .= "--{$boundary}\r\n";
        $message .= "Content-Type: text/html; charset=UTF-8\r\n";
        $message .= "Content-Transfer-Encoding: 7bit\r\n";
        $message .= "\r\n";
        $message .= $html_body . "\r\n";
        
        $message .= "--{$boundary}--\r\n";
        
        return $message;
    }
    
    /**
     * Get HTML email template for medication reminder
     */
    private function getReminderEmailTemplate($user_name, $medication_name, $dosage, $scheduled_time, $date) {
        $formatted_date = date('l, F j, Y', strtotime($date));
        $formatted_time = date('g:i A', strtotime($scheduled_time));
        
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>Medication Reminder</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 20px; background-color: #f4f4f4; }
                .container { max-width: 600px; margin: 0 auto; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
                .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center; }
                .header h1 { margin: 0; font-size: 28px; font-weight: 300; }
                .content { padding: 30px; }
                .medication-card { background: #f8f9fa; border-left: 4px solid #667eea; padding: 20px; margin: 20px 0; border-radius: 5px; }
                .medication-name { font-size: 24px; font-weight: bold; color: #667eea; margin-bottom: 10px; }
                .medication-details { font-size: 16px; color: #666; margin-bottom: 5px; }
                .time-highlight { background: #667eea; color: white; padding: 10px 20px; border-radius: 25px; display: inline-block; font-weight: bold; margin: 15px 0; }
                .footer { background: #f8f9fa; padding: 20px; text-align: center; color: #666; font-size: 14px; }
                .button { background: #667eea; color: white; padding: 12px 30px; text-decoration: none; border-radius: 25px; display: inline-block; margin: 20px 0; font-weight: bold; }
                .button:hover { background: #5a6fd8; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>💊 Medication Reminder</h1>
                </div>
                <div class='content'>
                    <h2>Hello {$user_name}!</h2>
                    <p>It's time for your medication reminder:</p>
                    
                    <div class='medication-card'>
                        <div class='medication-name'>{$medication_name}</div>
                        <div class='medication-details'><strong>Dosage:</strong> {$dosage}</div>
                        <div class='medication-details'><strong>Date:</strong> {$formatted_date}</div>
                        <div class='time-highlight'>⏰ Scheduled for: {$formatted_time}</div>
                    </div>
                    
                    <p>Please take your medication as prescribed. If you have any questions about your medication, consult with your healthcare provider.</p>
                    
                    <div style='text-align: center;'>
                        <a href='http://localhost/MediTrack/public/dashboard.php' class='button'>View Dashboard</a>
                    </div>
                </div>
                <div class='footer'>
                    <p>This is an automated reminder from MediTrack.<br>
                    Please do not reply to this email.</p>
                </div>
            </div>
        </body>
        </html>";
    }
    
    /**
     * Get plain text email template for medication reminder
     */
    private function getReminderTextTemplate($user_name, $medication_name, $dosage, $scheduled_time, $date) {
        $formatted_date = date('l, F j, Y', strtotime($date));
        $formatted_time = date('g:i A', strtotime($scheduled_time));
        
        return "Hello {$user_name}!

It's time for your medication reminder:

Medication: {$medication_name}
Dosage: {$dosage}
Date: {$formatted_date}
Scheduled Time: {$formatted_time}

Please take your medication as prescribed. If you have any questions about your medication, consult with your healthcare provider.

Visit your dashboard: http://localhost/MediTrack/public/dashboard.php

This is an automated reminder from MediTrack.
Please do not reply to this email.";
    }
    
    /**
     * Get HTML email template for test email
     */
    private function getTestEmailTemplate($user_name) {
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>Email Test</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 20px; background-color: #f4f4f4; }
                .container { max-width: 600px; margin: 0 auto; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
                .header { background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; padding: 30px; text-align: center; }
                .header h1 { margin: 0; font-size: 28px; font-weight: 300; }
                .content { padding: 30px; text-align: center; }
                .success-icon { font-size: 48px; color: #28a745; margin-bottom: 20px; }
                .footer { background: #f8f9fa; padding: 20px; text-align: center; color: #666; font-size: 14px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>✅ Email Test Successful</h1>
                </div>
                <div class='content'>
                    <div class='success-icon'>📧</div>
                    <h2>Hello {$user_name}!</h2>
                    <p>This is a test email from MediTrack to verify your email settings are working correctly.</p>
                    <p><strong>If you received this email, your notification system is properly configured!</strong></p>
                    <p>You will now receive medication reminders at your specified times.</p>
                </div>
                <div class='footer'>
                    <p>Best regards,<br>MediTrack Team</p>
                </div>
            </div>
        </body>
        </html>";
    }
    
    /**
     * Check if email configuration is valid
     */
    public function isConfigured() {
        return !empty($this->smtp_username) && !empty($this->smtp_password) && !empty($this->from_address);
    }
    
    /**
     * Get configuration status
     */
    public function getConfigStatus() {
        return [
            'smtp_host' => $this->smtp_host,
            'smtp_port' => $this->smtp_port,
            'smtp_username' => !empty($this->smtp_username) ? 'Configured' : 'Not configured',
            'from_address' => $this->from_address,
            'from_name' => $this->from_name,
            'is_configured' => $this->isConfigured()
        ];
    }
}

/**
 * Send medication reminders for today
 */
function sendTodaysReminders() {
    $pdo = get_db();
    $emailService = new EmailService();
    
    if (!$emailService->isConfigured()) {
        error_log("Email service not configured - skipping reminders");
        return false;
    }
    
    $today = (new DateTime('today'))->format('Y-m-d');
    $current_time = (new DateTime('now'))->format('H:i:s');
    
    // Get users with email reminders enabled
    $sql = "SELECT DISTINCT u.id, u.email, u.name, r.time_before
            FROM users u
            JOIN reminders r ON r.user_id = u.id
            WHERE r.type = 'email' AND r.active = 1
            AND u.email IS NOT NULL AND u.email != ''";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $users = $stmt->fetchAll();
    
    $total_sent = 0;
    
    foreach ($users as $user) {
        // Get pending medications for this user
        $medication_sql = "SELECT sl.id, m.medicine_name, m.dosage, s.time as scheduled_time
                          FROM schedule_logs sl
                          JOIN medications m ON m.id = sl.medicine_id
                          LEFT JOIN schedules s ON s.med_id = m.id
                          WHERE sl.user_id = ? AND sl.date = ? AND sl.status = 'pending'
                          AND TIME(s.time) <= ADDTIME(?, CONCAT('00:', ?, ':00'))";
        
        $medication_stmt = $pdo->prepare($medication_sql);
        $medication_stmt->execute([$user['id'], $today, $current_time, $user['time_before']]);
        $medications = $medication_stmt->fetchAll();
        
        foreach ($medications as $med) {
            $success = $emailService->sendMedicationReminder(
                $user['email'],
                $user['name'],
                $med['medicine_name'],
                $med['dosage'],
                $med['scheduled_time'] ?: '12:00:00',
                $today
            );
            
            if ($success) {
                $total_sent++;
            }
        }
    }
    
    return $total_sent;
}

?>
