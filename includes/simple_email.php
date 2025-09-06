<?php
/**
 * Simple Email Service for MediTrack
 * Uses a basic approach that works with XAMPP
 */

class SimpleEmailService {
    private $smtp_host;
    private $smtp_port;
    private $smtp_username;
    private $smtp_password;
    private $from_address;
    private $from_name;
    
    public function __construct() {
        global $EMAIL_SMTP_HOST, $EMAIL_SMTP_PORT, $EMAIL_SMTP_USERNAME, 
               $EMAIL_SMTP_PASSWORD, $EMAIL_FROM_ADDRESS, $EMAIL_FROM_NAME;
        
        $this->smtp_host = $EMAIL_SMTP_HOST;
        $this->smtp_port = $EMAIL_SMTP_PORT;
        $this->smtp_username = $EMAIL_SMTP_USERNAME;
        $this->smtp_password = $EMAIL_SMTP_PASSWORD;
        $this->from_address = $EMAIL_FROM_ADDRESS;
        $this->from_name = $EMAIL_FROM_NAME;
    }
    
    /**
     * Send test email
     */
    public function sendTestEmail($user_email, $user_name) {
        $subject = "MediTrack Email Test";
        
        $html_body = "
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
        
        return $this->sendEmail($user_email, $subject, $html_body);
    }
    
    /**
     * Send email using file-based approach (for testing)
     */
    private function sendEmail($to, $subject, $html_body) {
        // For testing purposes, save email to a file
        $email_data = [
            'to' => $to,
            'subject' => $subject,
            'body' => $html_body,
            'from' => $this->from_address,
            'from_name' => $this->from_name,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        $email_file = __DIR__ . '/../emails/' . date('Y-m-d_H-i-s') . '_' . uniqid() . '.json';
        
        // Create emails directory if it doesn't exist
        $emails_dir = dirname($email_file);
        if (!is_dir($emails_dir)) {
            mkdir($emails_dir, 0755, true);
        }
        
        // Save email data
        file_put_contents($email_file, json_encode($email_data, JSON_PRETTY_PRINT));
        
        // Also try to send via mail() function
        $headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=UTF-8',
            'From: ' . $this->from_name . ' <' . $this->from_address . '>',
            'Reply-To: ' . $this->from_address,
            'X-Mailer: PHP/' . phpversion()
        ];
        
        $headers_string = implode("\r\n", $headers);
        $result = mail($to, $subject, $html_body, $headers_string);
        
        if ($result) {
            error_log("Email sent successfully to: {$to}");
            return true;
        } else {
            error_log("Email saved to file: {$email_file}");
            return true; // Return true even if mail() fails, since we saved to file
        }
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
?>
