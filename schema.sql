-- Create database first (if not exists):
-- CREATE DATABASE meditrack CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE meditrack;

CREATE TABLE IF NOT EXISTS users (
	id INT AUTO_INCREMENT PRIMARY KEY,
	name VARCHAR(100) NOT NULL,
	email VARCHAR(191) NOT NULL UNIQUE,
	password VARCHAR(255) NOT NULL,
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS medications (
	id INT AUTO_INCREMENT PRIMARY KEY,
	user_id INT NOT NULL,
	medicine_name VARCHAR(191) NOT NULL,
	dosage VARCHAR(100) NOT NULL,
	frequency VARCHAR(50) NOT NULL DEFAULT 'daily',
	-- Extended fields for MediMind
	form VARCHAR(50) NULL,
	instructions TEXT NULL,
	prescribed_by VARCHAR(100) NULL,
	refill_reminder TINYINT(1) NOT NULL DEFAULT 0,
	refill_date DATE NULL,
	start_date DATE NOT NULL,
	end_date DATE NULL,
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
	FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS schedule_logs (
	id INT AUTO_INCREMENT PRIMARY KEY,
	user_id INT NOT NULL,
	medicine_id INT NOT NULL,
	date DATE NOT NULL,
	status ENUM('pending','taken','missed') NOT NULL DEFAULT 'pending',
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
	FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
	FOREIGN KEY (medicine_id) REFERENCES medications(id) ON DELETE CASCADE,
	INDEX (user_id, date)
);


-- New: Flexible schedules table (can coexist with schedule_logs)
CREATE TABLE IF NOT EXISTS schedules (
	schedule_id INT AUTO_INCREMENT PRIMARY KEY,
	med_id INT NOT NULL,
	frequency_type ENUM('daily','weekly','specific_days') NOT NULL DEFAULT 'daily',
	frequency_value VARCHAR(100) NULL,
	`time` TIME NOT NULL,
	quantity DECIMAL(10,2) NOT NULL DEFAULT 1,
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
	FOREIGN KEY (med_id) REFERENCES medications(id) ON DELETE CASCADE
);

-- New: Reminders preferences per user
CREATE TABLE IF NOT EXISTS reminders (
	reminder_id INT AUTO_INCREMENT PRIMARY KEY,
	user_id INT NOT NULL,
	`type` ENUM('email','browser') NOT NULL,
	time_before INT NOT NULL DEFAULT 15,
	active TINYINT(1) NOT NULL DEFAULT 1,
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
	UNIQUE KEY user_type_unique (user_id, `type`),
	FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);


