<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../../includes/db.php'; // Include the base database connection

/**
 * Enhanced Database Connection
 * Extends the base database functionality with enhanced features
 */

class EnhancedDatabase {
    private $pdo;
    private $base_pdo;
    
    public function __construct() {
        $this->base_pdo = get_db(); // Use the base database connection
        $this->pdo = $this->base_pdo;
    }
    
    /**
     * Get the PDO instance
     */
    public function getConnection() {
        return $this->pdo;
    }
    
    /**
     * Enhanced query with logging
     */
    public function query($sql, $params = []) {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            error_log("Enhanced DB Query Error: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Get enhanced dashboard data
     */
    public function getEnhancedDashboardData($user_id, $user_role) {
        // This will use the existing get_dashboard_data function from auth_enhanced.php
        return get_dashboard_data($user_id, $user_role);
    }
    
    /**
     * Create enhanced tables if they don't exist
     */
    public function createEnhancedTables() {
        $tables = [
            'schedules' => "
                CREATE TABLE IF NOT EXISTS schedules (
                    schedule_id INT AUTO_INCREMENT PRIMARY KEY,
                    medication_id INT NOT NULL,
                    frequency_type ENUM('daily', 'multiple_daily', 'weekly', 'monthly') NOT NULL,
                    time TIME NOT NULL,
                    quantity INT DEFAULT 1,
                    timezone VARCHAR(50) DEFAULT 'UTC',
                    take_with_food ENUM('anytime', 'before', 'with', 'after') DEFAULT 'anytime',
                    ai_optimized BOOLEAN DEFAULT FALSE,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (medication_id) REFERENCES medications(id) ON DELETE CASCADE
                )
            ",
            'daily_doses' => "
                CREATE TABLE IF NOT EXISTS daily_doses (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    schedule_id INT NOT NULL,
                    dose_time TIME NOT NULL,
                    dose_quantity INT DEFAULT 1,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (schedule_id) REFERENCES schedules(schedule_id) ON DELETE CASCADE
                )
            ",
            'schedule_logs' => "
                CREATE TABLE IF NOT EXISTS schedule_logs (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    user_id INT NOT NULL,
                    medication_id INT NOT NULL,
                    schedule_id INT NOT NULL,
                    date DATE NOT NULL,
                    scheduled_time TIME NOT NULL,
                    actual_time TIME NULL,
                    status ENUM('pending', 'taken', 'missed', 'skipped') DEFAULT 'pending',
                    notes TEXT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                    FOREIGN KEY (medication_id) REFERENCES medications(id) ON DELETE CASCADE,
                    FOREIGN KEY (schedule_id) REFERENCES schedules(schedule_id) ON DELETE CASCADE
                )
            ",
            'notifications' => "
                CREATE TABLE IF NOT EXISTS notifications (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    user_id INT NOT NULL,
                    type VARCHAR(50) NOT NULL,
                    title VARCHAR(200) NOT NULL,
                    message TEXT NOT NULL,
                    channel ENUM('email', 'sms', 'push', 'browser') NOT NULL,
                    status ENUM('pending', 'sent', 'failed') DEFAULT 'pending',
                    scheduled_for TIMESTAMP NULL,
                    sent_at TIMESTAMP NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
                )
            ",
            'reminders' => "
                CREATE TABLE IF NOT EXISTS reminders (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    user_id INT NOT NULL,
                    type ENUM('email', 'sms', 'push', 'browser') NOT NULL,
                    time_before INT DEFAULT 15,
                    active BOOLEAN DEFAULT TRUE,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                    UNIQUE KEY unique_user_type (user_id, type)
                )
            ",
            'notification_preferences' => "
                CREATE TABLE IF NOT EXISTS notification_preferences (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    user_id INT NOT NULL,
                    channel ENUM('email', 'sms', 'push', 'browser') NOT NULL,
                    enabled BOOLEAN DEFAULT TRUE,
                    quiet_hours_start TIME DEFAULT '22:00',
                    quiet_hours_end TIME DEFAULT '08:00',
                    escalation_enabled BOOLEAN DEFAULT FALSE,
                    escalation_delay INT DEFAULT 60,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                    UNIQUE KEY unique_user_channel (user_id, channel)
                )
            ",
            'user_allergies' => "
                CREATE TABLE IF NOT EXISTS user_allergies (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    user_id INT NOT NULL,
                    allergen_name VARCHAR(100) NOT NULL,
                    severity ENUM('mild', 'moderate', 'severe') DEFAULT 'moderate',
                    reaction_description TEXT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
                )
            ",
            'user_conditions' => "
                CREATE TABLE IF NOT EXISTS user_conditions (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    user_id INT NOT NULL,
                    condition_name VARCHAR(100) NOT NULL,
                    diagnosis_date DATE NULL,
                    status ENUM('active', 'inactive', 'resolved') DEFAULT 'active',
                    notes TEXT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
                )
            ",
            'caregiver_relationships' => "
                CREATE TABLE IF NOT EXISTS caregiver_relationships (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    patient_id INT NOT NULL,
                    caregiver_id INT NOT NULL,
                    relationship_type ENUM('family', 'friend', 'professional') DEFAULT 'family',
                    permissions JSON NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (patient_id) REFERENCES users(id) ON DELETE CASCADE,
                    FOREIGN KEY (caregiver_id) REFERENCES users(id) ON DELETE CASCADE,
                    UNIQUE KEY unique_relationship (patient_id, caregiver_id)
                )
            ",
            'system_logs' => "
                CREATE TABLE IF NOT EXISTS system_logs (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    user_id INT NULL,
                    action VARCHAR(100) NOT NULL,
                    details JSON NULL,
                    ip_address VARCHAR(45) NULL,
                    user_agent TEXT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
                )
            "
        ];
        
        foreach ($tables as $table_name => $sql) {
            try {
                $this->pdo->exec($sql);
                error_log("Created enhanced table: {$table_name}");
            } catch (PDOException $e) {
                error_log("Error creating table {$table_name}: " . $e->getMessage());
            }
        }
    }
}

// Create a global instance
$enhanced_db = new EnhancedDatabase();

// Function to get enhanced database connection
function get_enhanced_db() {
    global $enhanced_db;
    return $enhanced_db->getConnection();
}

// Initialize enhanced tables
$enhanced_db->createEnhancedTables();
?>
