<?php
require_once __DIR__ . '/../../includes/config.php';

/**
 * Enhanced Email Service
 * Advanced email functionality with templates, scheduling, and tracking
 */

class EnhancedEmailService {
    private $smtp_host;
    private $smtp_port;
    private $smtp_username;
    private $smtp_password;
    private $from_email;
    private $from_name;
    private $pdo;
    
    public function __construct() {
        global $SMTP_HOST, $SMTP_PORT, $SMTP_USERNAME, $SMTP_PASSWORD, $FROM_EMAIL, $FROM_NAME;
        
        $this->smtp_host = $SMTP_HOST ?? 'localhost';
        $this->smtp_port = $SMTP_PORT ?? 587;
        $this->smtp_username = $SMTP_USERNAME ?? '';
        $this->smtp_password = $SMTP_PASSWORD ?? '';
        $this->from_email = $FROM_EMAIL ?? 'noreply@meditrack.com';
        $this->from_name = $FROM_NAME ?? 'MediTrack Enhanced';
        $this->pdo = get_db();
    }
    
    /**
     * Send enhanced email with template
     */
    public function sendEmail($to, $subject, $template, $data = [], $attachments = []) {
        $html_content = $this->renderTemplate($template, $data);
        $text_content = $this->stripHtml($html_content);
        
        // Store email in database for tracking
        $email_id = $this->storeEmail($to, $subject, $html_content, $text_content);
        
        // Send via SMTP
        $result = $this->sendViaSMTP($to, $subject, $html_content, $text_content, $attachments);
        
        // Update status
        $this->updateEmailStatus($email_id, $result ? 'sent' : 'failed');
        
        return $result;
    }
    
    /**
     * Send medication reminder email
     */
    public function sendMedicationReminder($user, $medication, $scheduled_time) {
        $data = [
            'user_name' => $user['name'],
            'medication_name' => $medication['medicine_name'],
            'dosage' => $medication['dosage'],
            'scheduled_time' => date('g:i A', strtotime($scheduled_time)),
            'date' => date('l, F j, Y'),
            'instructions' => $medication['instructions'] ?? '',
            'unsubscribe_url' => $this->getUnsubscribeUrl($user['id'])
        ];
        
        return $this->sendEmail(
            $user['email'],
            "Medication Reminder - {$medication['medicine_name']}",
            'medication_reminder',
            $data
        );
    }
    
    /**
     * Send missed dose alert
     */
    public function sendMissedDoseAlert($user, $medication, $scheduled_time) {
        $data = [
            'user_name' => $user['name'],
            'medication_name' => $medication['medicine_name'],
            'dosage' => $medication['dosage'],
            'scheduled_time' => date('g:i A', strtotime($scheduled_time)),
            'date' => date('l, F j, Y'),
            'unsubscribe_url' => $this->getUnsubscribeUrl($user['id'])
        ];
        
        return $this->sendEmail(
            $user['email'],
            "Missed Dose Alert - {$medication['medicine_name']}",
            'missed_dose_alert',
            $data
        );
    }
    
    /**
     * Send refill reminder
     */
    public function sendRefillReminder($user, $medication, $refill_date) {
        $data = [
            'user_name' => $user['name'],
            'medication_name' => $medication['medicine_name'],
            'refill_date' => date('M j, Y', strtotime($refill_date)),
            'days_remaining' => max(0, (strtotime($refill_date) - time()) / (24 * 60 * 60)),
            'unsubscribe_url' => $this->getUnsubscribeUrl($user['id'])
        ];
        
        return $this->sendEmail(
            $user['email'],
            "Refill Reminder - {$medication['medicine_name']}",
            'refill_reminder',
            $data
        );
    }
    
    /**
     * Send welcome email for new users
     */
    public function sendWelcomeEmail($user) {
        $data = [
            'user_name' => $user['name'],
            'user_role' => ucfirst($user['role']),
            'login_url' => '/MediTrack/enhanced/public/login_enhanced.php',
            'dashboard_url' => '/MediTrack/enhanced/public/dashboard_enhanced.php',
            'unsubscribe_url' => $this->getUnsubscribeUrl($user['id'])
        ];
        
        return $this->sendEmail(
            $user['email'],
            "Welcome to MediTrack Enhanced!",
            'welcome',
            $data
        );
    }
    
    /**
     * Send escalation alert to caregiver
     */
    public function sendEscalationAlert($caregiver, $patient, $medication, $missed_count) {
        $data = [
            'caregiver_name' => $caregiver['name'],
            'patient_name' => $patient['name'],
            'medication_name' => $medication['medicine_name'],
            'missed_count' => $missed_count,
            'patient_phone' => $patient['phone'] ?? 'Not provided',
            'unsubscribe_url' => $this->getUnsubscribeUrl($caregiver['id'])
        ];
        
        return $this->sendEmail(
            $caregiver['email'],
            "Patient Alert - {$patient['name']}",
            'escalation_alert',
            $data
        );
    }
    
    /**
     * Render email template
     */
    private function renderTemplate($template, $data) {
        $template_path = __DIR__ . '/../templates/emails/' . $template . '.html';
        
        if (!file_exists($template_path)) {
            return $this->getDefaultTemplate($template, $data);
        }
        
        $content = file_get_contents($template_path);
        
        // Replace placeholders
        foreach ($data as $key => $value) {
            $content = str_replace('{{' . $key . '}}', htmlspecialchars($value), $content);
        }
        
        return $content;
    }
    
    /**
     * Get default template if custom template doesn't exist
     */
    private function getDefaultTemplate($template, $data) {
        $base_template = $this->getBaseEmailTemplate();
        
        $content = '';
        switch ($template) {
            case 'medication_reminder':
                $content = $this->getMedicationReminderContent($data);
                break;
            case 'missed_dose_alert':
                $content = $this->getMissedDoseAlertContent($data);
                break;
            case 'refill_reminder':
                $content = $this->getRefillReminderContent($data);
                break;
            case 'welcome':
                $content = $this->getWelcomeContent($data);
                break;
            case 'escalation_alert':
                $content = $this->getEscalationAlertContent($data);
                break;
            default:
                $content = '<p>Hello {{user_name}},</p><p>This is a notification from MediTrack Enhanced.</p>';
        }
        
        return str_replace('{{content}}', $content, $base_template);
    }
    
    /**
     * Base email template
     */
    private function getBaseEmailTemplate() {
        return '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>MediTrack Enhanced</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 20px; background-color: #f4f4f4; }
                .container { max-width: 600px; margin: 0 auto; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
                .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center; }
                .header h1 { margin: 0; font-size: 24px; font-weight: 300; }
                .content { padding: 30px; }
                .footer { background: #f8f9fa; padding: 20px; text-align: center; color: #666; font-size: 14px; }
                .btn { display: inline-block; padding: 12px 24px; background: #667eea; color: white; text-decoration: none; border-radius: 5px; margin: 10px 0; }
                .alert { padding: 15px; margin: 15px 0; border-radius: 5px; }
                .alert-info { background: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; }
                .alert-warning { background: #fff3cd; border: 1px solid #ffeaa7; color: #856404; }
                .alert-danger { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>🔔 MediTrack Enhanced</h1>
                </div>
                <div class="content">
                    {{content}}
                </div>
                <div class="footer">
                    <p>This is an automated notification from MediTrack Enhanced.<br>
                    <a href="{{unsubscribe_url}}">Unsubscribe</a> | <a href="/MediTrack/enhanced/entry.php">Visit Website</a></p>
                </div>
            </div>
        </body>
        </html>';
    }
    
    /**
     * Template content generators
     */
    private function getMedicationReminderContent($data) {
        return '
        <h2>💊 Medication Reminder</h2>
        <p>Hello {{user_name}},</p>
        <p>It\'s time to take your medication:</p>
        <div class="alert alert-info">
            <strong>{{medication_name}}</strong><br>
            Dosage: {{dosage}}<br>
            Time: {{scheduled_time}} on {{date}}
        </div>
        ' . ($data['instructions'] ? '<p><strong>Instructions:</strong> ' . htmlspecialchars($data['instructions']) . '</p>' : '') . '
        <p>Please take your medication as prescribed by your healthcare provider.</p>
        <a href="/MediTrack/enhanced/public/dashboard_enhanced.php" class="btn">View Dashboard</a>';
    }
    
    private function getMissedDoseAlertContent($data) {
        return '
        <h2>⚠️ Missed Dose Alert</h2>
        <p>Hello {{user_name}},</p>
        <p>You missed your scheduled dose of <strong>{{medication_name}}</strong> at {{scheduled_time}} on {{date}}.</p>
        <div class="alert alert-warning">
            <strong>Please take your medication as soon as possible.</strong><br>
            If you\'re unsure about taking a missed dose, consult your healthcare provider.
        </div>
        <a href="/MediTrack/enhanced/public/dashboard_enhanced.php" class="btn">View Dashboard</a>';
    }
    
    private function getRefillReminderContent($data) {
        $urgency = $data['days_remaining'] <= 3 ? 'alert-danger' : 'alert-warning';
        return '
        <h2>🔄 Refill Reminder</h2>
        <p>Hello {{user_name}},</p>
        <p>Your medication <strong>{{medication_name}}</strong> needs to be refilled by {{refill_date}}.</p>
        <div class="alert ' . $urgency . '">
            <strong>' . ($data['days_remaining'] <= 3 ? 'URGENT: ' : '') . 'Refill Due Soon</strong><br>
            ' . ($data['days_remaining'] > 0 ? 'Days remaining: ' . round($data['days_remaining']) : 'Refill is overdue!') . '
        </div>
        <p>Please contact your pharmacy or healthcare provider to arrange a refill.</p>
        <a href="/MediTrack/enhanced/public/dashboard_enhanced.php" class="btn">View Dashboard</a>';
    }
    
    private function getWelcomeContent($data) {
        return '
        <h2>🎉 Welcome to MediTrack Enhanced!</h2>
        <p>Hello {{user_name}},</p>
        <p>Welcome to MediTrack Enhanced! As a {{user_role}}, you now have access to advanced features:</p>
        <ul>
            <li>🤖 AI-powered medication scheduling</li>
            <li>📱 Multi-channel smart notifications</li>
            <li>📊 Advanced analytics and insights</li>
            <li>☁️ Secure cloud storage</li>
            <li>👥 Multi-role collaboration</li>
        </ul>
        <p>Get started by logging into your enhanced dashboard:</p>
        <a href="{{dashboard_url}}" class="btn">Access Enhanced Dashboard</a>';
    }
    
    private function getEscalationAlertContent($data) {
        return '
        <h2>🚨 Patient Alert</h2>
        <p>Hello {{caregiver_name}},</p>
        <p><strong>{{patient_name}}</strong> has missed {{missed_count}} dose(s) of <strong>{{medication_name}}</strong>.</p>
        <div class="alert alert-danger">
            <strong>Immediate Attention Required</strong><br>
            Please check on the patient and ensure they take their medication.
        </div>
        <p><strong>Patient Contact:</strong> {{patient_phone}}</p>
        <a href="/MediTrack/enhanced/public/dashboard_enhanced.php" class="btn">View Patient Dashboard</a>';
    }
    
    /**
     * Send email via SMTP
     */
    private function sendViaSMTP($to, $subject, $html_content, $text_content, $attachments = []) {
        // Use PHPMailer or similar for SMTP
        // For now, use the existing simple email service
        return $this->sendSimpleEmail($to, $subject, $html_content);
    }
    
    /**
     * Fallback to simple email
     */
    private function sendSimpleEmail($to, $subject, $html_content) {
        $headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=UTF-8',
            'From: ' . $this->from_name . ' <' . $this->from_email . '>',
            'Reply-To: ' . $this->from_email,
            'X-Mailer: MediTrack Enhanced'
        ];
        
        return mail($to, $subject, $html_content, implode("\r\n", $headers));
    }
    
    /**
     * Store email in database
     */
    private function storeEmail($to, $subject, $html_content, $text_content) {
        $stmt = $this->pdo->prepare('
            INSERT INTO email_logs (to_email, subject, html_content, text_content, status, created_at) 
            VALUES (?, ?, ?, ?, "pending", NOW())
        ');
        $stmt->execute([$to, $subject, $html_content, $text_content]);
        return $this->pdo->lastInsertId();
    }
    
    /**
     * Update email status
     */
    private function updateEmailStatus($email_id, $status) {
        $stmt = $this->pdo->prepare('
            UPDATE email_logs SET status = ?, sent_at = NOW() WHERE id = ?
        ');
        $stmt->execute([$status, $email_id]);
    }
    
    /**
     * Strip HTML tags for text version
     */
    private function stripHtml($html) {
        return strip_tags($html);
    }
    
    /**
     * Get unsubscribe URL
     */
    private function getUnsubscribeUrl($user_id) {
        return '/MediTrack/enhanced/public/unsubscribe.php?token=' . base64_encode($user_id);
    }
}

// Create email logs table
function createEmailLogsTable() {
    $pdo = get_db();
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS email_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            to_email VARCHAR(255) NOT NULL,
            subject VARCHAR(255) NOT NULL,
            html_content LONGTEXT,
            text_content LONGTEXT,
            status ENUM('pending', 'sent', 'failed') DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            sent_at TIMESTAMP NULL
        )
    ");
}

// Initialize email logs table
createEmailLogsTable();
?>
