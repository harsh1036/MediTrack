-- Enhanced MediTrack Database Schema
-- Supports multi-role system and advanced features

-- Create database first (if not exists):
-- CREATE DATABASE meditrack CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE meditrack;

-- Enhanced Users table with roles and health information
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(191) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(30) NULL,
    role ENUM('patient', 'doctor', 'pharmacist', 'admin') NOT NULL DEFAULT 'patient',
    -- Health Information
    date_of_birth DATE NULL,
    gender ENUM('male', 'female', 'other', 'prefer_not_to_say') NULL,
    blood_type VARCHAR(5) NULL,
    height_cm INT NULL,
    weight_kg DECIMAL(5,2) NULL,
    -- Professional Information (for doctors/pharmacists)
    license_number VARCHAR(50) NULL,
    specialization VARCHAR(100) NULL,
    hospital_clinic VARCHAR(100) NULL,
    -- Emergency Contacts
    emergency_contact_name VARCHAR(100) NULL,
    emergency_contact_phone VARCHAR(30) NULL,
    emergency_contact_relation VARCHAR(50) NULL,
    -- System fields
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    email_verified TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- User Allergies table
CREATE TABLE IF NOT EXISTS user_allergies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    allergen_name VARCHAR(100) NOT NULL,
    severity ENUM('mild', 'moderate', 'severe') NOT NULL DEFAULT 'moderate',
    reaction_description TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Medical Conditions table
CREATE TABLE IF NOT EXISTS user_conditions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    condition_name VARCHAR(100) NOT NULL,
    diagnosis_date DATE NULL,
    status ENUM('active', 'inactive', 'resolved') NOT NULL DEFAULT 'active',
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Enhanced Medications table
CREATE TABLE IF NOT EXISTS medications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    medicine_name VARCHAR(191) NOT NULL,
    generic_name VARCHAR(191) NULL,
    dosage VARCHAR(100) NOT NULL,
    frequency VARCHAR(50) NOT NULL DEFAULT 'daily',
    -- Extended fields
    form VARCHAR(50) NULL,
    strength VARCHAR(50) NULL,
    instructions TEXT NULL,
    prescribed_by INT NULL, -- References users.id (doctor)
    prescribed_date DATE NULL,
    refill_reminder TINYINT(1) NOT NULL DEFAULT 0,
    refill_date DATE NULL,
    start_date DATE NOT NULL,
    end_date DATE NULL,
    -- Barcode/QR Code
    barcode VARCHAR(50) NULL,
    ndc_number VARCHAR(20) NULL,
    -- Side effects and interactions
    side_effects TEXT NULL,
    drug_interactions TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (prescribed_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Prescriptions table
CREATE TABLE IF NOT EXISTS prescriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    prescription_number VARCHAR(50) NOT NULL,
    issue_date DATE NOT NULL,
    expiry_date DATE NULL,
    status ENUM('active', 'expired', 'cancelled') NOT NULL DEFAULT 'active',
    notes TEXT NULL,
    file_path VARCHAR(500) NULL, -- For uploaded prescription images
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Prescription Details table
CREATE TABLE IF NOT EXISTS prescription_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    prescription_id INT NOT NULL,
    medication_id INT NOT NULL,
    quantity_prescribed INT NOT NULL,
    refills_remaining INT NOT NULL DEFAULT 0,
    instructions TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (prescription_id) REFERENCES prescriptions(id) ON DELETE CASCADE,
    FOREIGN KEY (medication_id) REFERENCES medications(id) ON DELETE CASCADE
);

-- Enhanced Schedules table
CREATE TABLE IF NOT EXISTS schedules (
    schedule_id INT AUTO_INCREMENT PRIMARY KEY,
    medication_id INT NOT NULL,
    frequency_type ENUM('daily', 'multiple_daily', 'weekly', 'specific_days', 'custom_interval') NOT NULL DEFAULT 'daily',
    frequency_value VARCHAR(100) NULL,
    time TIME NOT NULL,
    quantity DECIMAL(10,2) NOT NULL DEFAULT 1,
    -- Advanced scheduling options
    skip_weekends TINYINT(1) NOT NULL DEFAULT 0,
    skip_holidays TINYINT(1) NOT NULL DEFAULT 0,
    interval_days INT NULL,
    timezone VARCHAR(50) NOT NULL DEFAULT 'UTC',
    -- Meal timing
    take_with_food ENUM('before', 'with', 'after', 'anytime') NOT NULL DEFAULT 'anytime',
    -- AI-driven features
    ai_optimized TINYINT(1) NOT NULL DEFAULT 0,
    optimal_timing TIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (medication_id) REFERENCES medications(id) ON DELETE CASCADE
);

-- Multiple daily doses table
CREATE TABLE IF NOT EXISTS daily_doses (
    dose_id INT AUTO_INCREMENT PRIMARY KEY,
    schedule_id INT NOT NULL,
    dose_time TIME NOT NULL,
    dose_quantity DECIMAL(10,2) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (schedule_id) REFERENCES schedules(schedule_id) ON DELETE CASCADE
);

-- Weekly schedule days table
CREATE TABLE IF NOT EXISTS weekly_schedule_days (
    day_id INT AUTO_INCREMENT PRIMARY KEY,
    schedule_id INT NOT NULL,
    day_of_week TINYINT NOT NULL COMMENT '0=Sunday, 1=Monday, etc.',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (schedule_id) REFERENCES schedules(schedule_id) ON DELETE CASCADE,
    UNIQUE KEY unique_schedule_day (schedule_id, day_of_week)
);

-- Enhanced Schedule Logs table
CREATE TABLE IF NOT EXISTS schedule_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    medication_id INT NOT NULL,
    schedule_id INT NULL,
    date DATE NOT NULL,
    scheduled_time TIME NOT NULL,
    actual_time TIME NULL,
    status ENUM('pending', 'taken', 'missed', 'skipped') NOT NULL DEFAULT 'pending',
    -- Additional tracking
    side_effects_noted TEXT NULL,
    notes TEXT NULL,
    -- Location tracking (optional)
    latitude DECIMAL(10, 8) NULL,
    longitude DECIMAL(11, 8) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (medication_id) REFERENCES medications(id) ON DELETE CASCADE,
    FOREIGN KEY (schedule_id) REFERENCES schedules(schedule_id) ON DELETE SET NULL,
    INDEX (user_id, date),
    INDEX (status, date)
);

-- Notifications table
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type ENUM('medication_reminder', 'missed_dose', 'refill_reminder', 'appointment', 'system') NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    channel ENUM('email', 'sms', 'push', 'browser') NOT NULL,
    status ENUM('pending', 'sent', 'delivered', 'failed') NOT NULL DEFAULT 'pending',
    scheduled_for TIMESTAMP NULL,
    sent_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX (user_id, status),
    INDEX (scheduled_for, status)
);

-- Enhanced Reminders preferences table
CREATE TABLE IF NOT EXISTS reminders (
    reminder_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type ENUM('email', 'browser', 'sms', 'push') NOT NULL,
    time_before INT NOT NULL DEFAULT 15,
    active TINYINT(1) NOT NULL DEFAULT 1,
    -- Advanced reminder settings
    quiet_hours_start TIME NULL,
    quiet_hours_end TIME NULL,
    max_reminders_per_day INT NOT NULL DEFAULT 5,
    escalation_enabled TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY user_type_unique (user_id, type),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Holidays table for skip holidays feature
CREATE TABLE IF NOT EXISTS holidays (
    holiday_id INT AUTO_INCREMENT PRIMARY KEY,
    holiday_name VARCHAR(100) NOT NULL,
    holiday_date DATE NOT NULL,
    is_recurring TINYINT(1) NOT NULL DEFAULT 0,
    country_code VARCHAR(2) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_holiday_date (holiday_date)
);

-- Adherence Analytics table
CREATE TABLE IF NOT EXISTS adherence_analytics (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    medication_id INT NULL,
    date DATE NOT NULL,
    adherence_percentage DECIMAL(5,2) NOT NULL DEFAULT 0,
    doses_scheduled INT NOT NULL DEFAULT 0,
    doses_taken INT NOT NULL DEFAULT 0,
    doses_missed INT NOT NULL DEFAULT 0,
    -- Time-based analytics
    average_delay_minutes INT NULL,
    consistency_score DECIMAL(5,2) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (medication_id) REFERENCES medications(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_med_date (user_id, medication_id, date),
    INDEX (user_id, date)
);

-- Caregiver Relationships table
CREATE TABLE IF NOT EXISTS caregiver_relationships (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    caregiver_id INT NOT NULL,
    relationship_type ENUM('family', 'friend', 'professional', 'other') NOT NULL,
    permissions JSON NULL, -- Store what the caregiver can do
    is_primary TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (caregiver_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_caregiver_patient (patient_id, caregiver_id)
);

-- System Logs table
CREATE TABLE IF NOT EXISTS system_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    action VARCHAR(100) NOT NULL,
    details JSON NULL,
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX (user_id, created_at),
    INDEX (action, created_at)
);

-- Insert default admin user
INSERT INTO users (name, email, password, role, is_active, email_verified) 
VALUES ('System Admin', 'admin@meditrack.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1, 1)
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- Insert some default holidays
INSERT INTO holidays (holiday_name, holiday_date, is_recurring) VALUES
('New Year\'s Day', '2024-01-01', 1),
('Independence Day', '2024-07-04', 1),
('Christmas Day', '2024-12-25', 1)
ON DUPLICATE KEY UPDATE holiday_name = VALUES(holiday_name);
