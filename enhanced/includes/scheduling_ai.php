<?php
require_once __DIR__ . '/../../includes/db.php';

/**
 * Advanced Scheduling System with AI Features
 * Handles intelligent medication scheduling, time zone support, and meal timing
 */

class SchedulingAI {
    private $pdo;
    
    public function __construct() {
        $this->pdo = get_db();
    }
    
    /**
     * Generate intelligent schedule for a medication
     */
    public function generateSchedule($medication_id, $user_id, $preferences = []) {
        $medication = $this->getMedication($medication_id);
        if (!$medication) {
            return false;
        }
        
        $user_profile = $this->getUserProfile($user_id);
        $optimal_times = $this->calculateOptimalTimes($medication, $user_profile, $preferences);
        
        // Create schedule entries
        $schedule_id = $this->createSchedule($medication_id, $optimal_times, $preferences);
        
        // Generate daily schedule logs
        $this->generateScheduleLogs($user_id, $medication_id, $schedule_id, $optimal_times);
        
        return $schedule_id;
    }
    
    /**
     * Calculate optimal medication times based on AI analysis
     */
    private function calculateOptimalTimes($medication, $user_profile, $preferences) {
        $times = [];
        $frequency = $medication['frequency'];
        $take_with_food = $medication['take_with_food'] ?? 'anytime';
        $user_timezone = $user_profile['timezone'] ?? 'UTC';
        
        // Get user's historical adherence patterns
        $adherence_patterns = $this->getAdherencePatterns($user_profile['id']);
        
        // Base meal times (can be customized per user)
        $meal_times = $this->getUserMealTimes($user_profile['id']);
        
        switch ($frequency) {
            case 'once_daily':
                $times = $this->calculateOnceDaily($take_with_food, $meal_times, $adherence_patterns);
                break;
            case 'twice_daily':
                $times = $this->calculateTwiceDaily($take_with_food, $meal_times, $adherence_patterns);
                break;
            case 'three_times_daily':
                $times = $this->calculateThreeTimesDaily($take_with_food, $meal_times, $adherence_patterns);
                break;
            case 'four_times_daily':
                $times = $this->calculateFourTimesDaily($take_with_food, $meal_times, $adherence_patterns);
                break;
            case 'every_6_hours':
                $times = $this->calculateEvery6Hours($adherence_patterns);
                break;
            case 'every_8_hours':
                $times = $this->calculateEvery8Hours($adherence_patterns);
                break;
            case 'every_12_hours':
                $times = $this->calculateEvery12Hours($adherence_patterns);
                break;
            default:
                $times = $this->calculateDefaultSchedule($frequency, $adherence_patterns);
        }
        
        // Apply time zone conversion
        $times = $this->applyTimezoneConversion($times, $user_timezone);
        
        // Apply user preferences and constraints
        $times = $this->applyUserConstraints($times, $preferences, $user_profile);
        
        return $times;
    }
    
    /**
     * Calculate once daily optimal time
     */
    private function calculateOnceDaily($take_with_food, $meal_times, $adherence_patterns) {
        $times = [];
        
        if ($take_with_food === 'with' && isset($meal_times['breakfast'])) {
            // Take with breakfast
            $times[] = $this->adjustForAdherence($meal_times['breakfast'], $adherence_patterns);
        } elseif ($take_with_food === 'after' && isset($meal_times['breakfast'])) {
            // Take 30 minutes after breakfast
            $times[] = $this->addMinutes($meal_times['breakfast'], 30);
        } elseif ($take_with_food === 'before' && isset($meal_times['breakfast'])) {
            // Take 30 minutes before breakfast
            $times[] = $this->subtractMinutes($meal_times['breakfast'], 30);
        } else {
            // Default to morning (8 AM) or best adherence time
            $best_time = $this->getBestAdherenceTime($adherence_patterns, 'morning');
            $times[] = $best_time ?: '08:00:00';
        }
        
        return $times;
    }
    
    /**
     * Calculate twice daily optimal times
     */
    private function calculateTwiceDaily($take_with_food, $meal_times, $adherence_patterns) {
        $times = [];
        
        if ($take_with_food === 'with' && isset($meal_times['breakfast']) && isset($meal_times['dinner'])) {
            $times[] = $this->adjustForAdherence($meal_times['breakfast'], $adherence_patterns);
            $times[] = $this->adjustForAdherence($meal_times['dinner'], $adherence_patterns);
        } else {
            // Default to 8 AM and 8 PM, adjusted for adherence
            $morning_time = $this->getBestAdherenceTime($adherence_patterns, 'morning') ?: '08:00:00';
            $evening_time = $this->getBestAdherenceTime($adherence_patterns, 'evening') ?: '20:00:00';
            
            $times[] = $morning_time;
            $times[] = $evening_time;
        }
        
        return $times;
    }
    
    /**
     * Calculate three times daily optimal times
     */
    private function calculateThreeTimesDaily($take_with_food, $meal_times, $adherence_patterns) {
        $times = [];
        
        if ($take_with_food === 'with' && isset($meal_times['breakfast']) && isset($meal_times['lunch']) && isset($meal_times['dinner'])) {
            $times[] = $this->adjustForAdherence($meal_times['breakfast'], $adherence_patterns);
            $times[] = $this->adjustForAdherence($meal_times['lunch'], $adherence_patterns);
            $times[] = $this->adjustForAdherence($meal_times['dinner'], $adherence_patterns);
        } else {
            // Default to 8 AM, 2 PM, 8 PM
            $times[] = $this->getBestAdherenceTime($adherence_patterns, 'morning') ?: '08:00:00';
            $times[] = $this->getBestAdherenceTime($adherence_patterns, 'afternoon') ?: '14:00:00';
            $times[] = $this->getBestAdherenceTime($adherence_patterns, 'evening') ?: '20:00:00';
        }
        
        return $times;
    }
    
    /**
     * Calculate four times daily optimal times
     */
    private function calculateFourTimesDaily($take_with_food, $meal_times, $adherence_patterns) {
        $times = [];
        
        // Space doses 6 hours apart
        $base_time = $this->getBestAdherenceTime($adherence_patterns, 'morning') ?: '06:00:00';
        
        for ($i = 0; $i < 4; $i++) {
            $times[] = $this->addHours($base_time, $i * 6);
        }
        
        return $times;
    }
    
    /**
     * Calculate every 6 hours schedule
     */
    private function calculateEvery6Hours($adherence_patterns) {
        $times = [];
        $base_time = $this->getBestAdherenceTime($adherence_patterns, 'morning') ?: '06:00:00';
        
        for ($i = 0; $i < 4; $i++) {
            $times[] = $this->addHours($base_time, $i * 6);
        }
        
        return $times;
    }
    
    /**
     * Calculate every 8 hours schedule
     */
    private function calculateEvery8Hours($adherence_patterns) {
        $times = [];
        $base_time = $this->getBestAdherenceTime($adherence_patterns, 'morning') ?: '08:00:00';
        
        for ($i = 0; $i < 3; $i++) {
            $times[] = $this->addHours($base_time, $i * 8);
        }
        
        return $times;
    }
    
    /**
     * Calculate every 12 hours schedule
     */
    private function calculateEvery12Hours($adherence_patterns) {
        $times = [];
        $base_time = $this->getBestAdherenceTime($adherence_patterns, 'morning') ?: '08:00:00';
        
        $times[] = $base_time;
        $times[] = $this->addHours($base_time, 12);
        
        return $times;
    }
    
    /**
     * Get user's historical adherence patterns
     */
    private function getAdherencePatterns($user_id) {
        $stmt = $this->pdo->prepare('
            SELECT 
                HOUR(scheduled_time) as hour,
                COUNT(*) as total_doses,
                SUM(CASE WHEN status = "taken" THEN 1 ELSE 0 END) as taken_doses
            FROM schedule_logs 
            WHERE user_id = ? AND date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            GROUP BY HOUR(scheduled_time)
            ORDER BY hour
        ');
        $stmt->execute([$user_id]);
        $patterns = $stmt->fetchAll();
        
        $adherence_by_hour = [];
        foreach ($patterns as $pattern) {
            $adherence_by_hour[$pattern['hour']] = $pattern['total_doses'] > 0 ? 
                ($pattern['taken_doses'] / $pattern['total_doses']) : 0;
        }
        
        return $adherence_by_hour;
    }
    
    /**
     * Get user's meal times
     */
    private function getUserMealTimes($user_id) {
        // This could be stored in user preferences or learned from behavior
        // For now, return default meal times
        return [
            'breakfast' => '08:00:00',
            'lunch' => '12:30:00',
            'dinner' => '19:00:00'
        ];
    }
    
    /**
     * Get best adherence time for a given period
     */
    private function getBestAdherenceTime($adherence_patterns, $period) {
        $hour_ranges = [
            'morning' => [6, 11],
            'afternoon' => [12, 17],
            'evening' => [18, 22]
        ];
        
        if (!isset($hour_ranges[$period])) {
            return null;
        }
        
        $best_hour = null;
        $best_adherence = 0;
        
        for ($hour = $hour_ranges[$period][0]; $hour <= $hour_ranges[$period][1]; $hour++) {
            $adherence = $adherence_patterns[$hour] ?? 0;
            if ($adherence > $best_adherence) {
                $best_adherence = $adherence;
                $best_hour = $hour;
            }
        }
        
        return $best_hour ? sprintf('%02d:00:00', $best_hour) : null;
    }
    
    /**
     * Adjust time based on adherence patterns
     */
    private function adjustForAdherence($time, $adherence_patterns) {
        $hour = (int)date('H', strtotime($time));
        
        // Check if this hour has good adherence
        $adherence = $adherence_patterns[$hour] ?? 0;
        
        if ($adherence < 0.7) { // Less than 70% adherence
            // Try to find a nearby hour with better adherence
            for ($offset = 1; $offset <= 2; $offset++) {
                $earlier_hour = ($hour - $offset + 24) % 24;
                $later_hour = ($hour + $offset) % 24;
                
                if (($adherence_patterns[$earlier_hour] ?? 0) > $adherence) {
                    return sprintf('%02d:%02d:00', $earlier_hour, date('i', strtotime($time)));
                }
                if (($adherence_patterns[$later_hour] ?? 0) > $adherence) {
                    return sprintf('%02d:%02d:00', $later_hour, date('i', strtotime($time)));
                }
            }
        }
        
        return $time;
    }
    
    /**
     * Add hours to a time string
     */
    private function addHours($time, $hours) {
        return date('H:i:s', strtotime($time . ' +' . $hours . ' hours'));
    }
    
    /**
     * Add minutes to a time string
     */
    private function addMinutes($time, $minutes) {
        return date('H:i:s', strtotime($time . ' +' . $minutes . ' minutes'));
    }
    
    /**
     * Subtract minutes from a time string
     */
    private function subtractMinutes($time, $minutes) {
        return date('H:i:s', strtotime($time . ' -' . $minutes . ' minutes'));
    }
    
    /**
     * Apply timezone conversion
     */
    private function applyTimezoneConversion($times, $user_timezone) {
        // For now, return times as-is
        // In production, this would convert from UTC to user's timezone
        return $times;
    }
    
    /**
     * Apply user constraints and preferences
     */
    private function applyUserConstraints($times, $preferences, $user_profile) {
        // Apply quiet hours
        if (isset($preferences['quiet_hours_start']) && isset($preferences['quiet_hours_end'])) {
            $times = $this->adjustForQuietHours($times, $preferences['quiet_hours_start'], $preferences['quiet_hours_end']);
        }
        
        // Apply skip weekends
        if (isset($preferences['skip_weekends']) && $preferences['skip_weekends']) {
            // This would be handled in schedule generation
        }
        
        return $times;
    }
    
    /**
     * Adjust times to avoid quiet hours
     */
    private function adjustForQuietHours($times, $quiet_start, $quiet_end) {
        $adjusted_times = [];
        
        foreach ($times as $time) {
            $hour = (int)date('H', strtotime($time));
            $quiet_start_hour = (int)date('H', strtotime($quiet_start));
            $quiet_end_hour = (int)date('H', strtotime($quiet_end));
            
            if ($hour >= $quiet_start_hour && $hour <= $quiet_end_hour) {
                // Move to just before quiet hours
                $adjusted_times[] = $this->subtractMinutes($quiet_start, 30);
            } else {
                $adjusted_times[] = $time;
            }
        }
        
        return $adjusted_times;
    }
    
    /**
     * Create schedule record
     */
    private function createSchedule($medication_id, $times, $preferences) {
        $stmt = $this->pdo->prepare('
            INSERT INTO schedules (medication_id, frequency_type, time, quantity, timezone, take_with_food, ai_optimized) 
            VALUES (?, ?, ?, ?, ?, ?, 1)
        ');
        
        $frequency_type = count($times) === 1 ? 'daily' : 'multiple_daily';
        $primary_time = $times[0];
        $timezone = $preferences['timezone'] ?? 'UTC';
        $take_with_food = $preferences['take_with_food'] ?? 'anytime';
        
        $stmt->execute([$medication_id, $frequency_type, $primary_time, 1, $timezone, $take_with_food]);
        $schedule_id = $this->pdo->lastInsertId();
        
        // Add additional times if multiple daily
        if (count($times) > 1) {
            for ($i = 1; $i < count($times); $i++) {
                $stmt = $this->pdo->prepare('
                    INSERT INTO daily_doses (schedule_id, dose_time, dose_quantity) 
                    VALUES (?, ?, ?)
                ');
                $stmt->execute([$schedule_id, $times[$i], 1]);
            }
        }
        
        return $schedule_id;
    }
    
    /**
     * Generate schedule logs for the next 30 days
     */
    private function generateScheduleLogs($user_id, $medication_id, $schedule_id, $times) {
        $start_date = date('Y-m-d');
        $end_date = date('Y-m-d', strtotime('+30 days'));
        
        $current_date = $start_date;
        while ($current_date <= $end_date) {
            foreach ($times as $time) {
                $stmt = $this->pdo->prepare('
                    INSERT INTO schedule_logs (user_id, medication_id, schedule_id, date, scheduled_time, status) 
                    VALUES (?, ?, ?, ?, ?, "pending")
                ');
                $stmt->execute([$user_id, $medication_id, $schedule_id, $current_date, $time]);
            }
            $current_date = date('Y-m-d', strtotime($current_date . ' +1 day'));
        }
    }
    
    /**
     * Get medication details
     */
    private function getMedication($medication_id) {
        $stmt = $this->pdo->prepare('SELECT * FROM medications WHERE id = ?');
        $stmt->execute([$medication_id]);
        return $stmt->fetch();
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
     * Optimize existing schedule based on adherence data
     */
    public function optimizeSchedule($schedule_id) {
        $stmt = $this->pdo->prepare('
            SELECT s.*, m.user_id, m.frequency 
            FROM schedules s 
            JOIN medications m ON s.medication_id = m.id 
            WHERE s.schedule_id = ?
        ');
        $stmt->execute([$schedule_id]);
        $schedule = $stmt->fetch();
        
        if (!$schedule) {
            return false;
        }
        
        $user_profile = $this->getUserProfile($schedule['user_id']);
        $adherence_patterns = $this->getAdherencePatterns($schedule['user_id']);
        
        // Get current times
        $current_times = $this->getCurrentScheduleTimes($schedule_id);
        
        // Calculate new optimal times
        $new_times = $this->calculateOptimalTimes([
            'frequency' => $schedule['frequency'],
            'take_with_food' => $schedule['take_with_food']
        ], $user_profile, []);
        
        // Update schedule if times have changed significantly
        if ($this->timesHaveChangedSignificantly($current_times, $new_times)) {
            $this->updateScheduleTimes($schedule_id, $new_times);
            return true;
        }
        
        return false;
    }
    
    /**
     * Get current schedule times
     */
    private function getCurrentScheduleTimes($schedule_id) {
        $times = [];
        
        // Get primary time
        $stmt = $this->pdo->prepare('SELECT time FROM schedules WHERE schedule_id = ?');
        $stmt->execute([$schedule_id]);
        $schedule = $stmt->fetch();
        $times[] = $schedule['time'];
        
        // Get additional times
        $stmt = $this->pdo->prepare('SELECT dose_time FROM daily_doses WHERE schedule_id = ? ORDER BY dose_time');
        $stmt->execute([$schedule_id]);
        $additional_times = $stmt->fetchAll();
        
        foreach ($additional_times as $time) {
            $times[] = $time['dose_time'];
        }
        
        return $times;
    }
    
    /**
     * Check if times have changed significantly
     */
    private function timesHaveChangedSignificantly($old_times, $new_times) {
        if (count($old_times) !== count($new_times)) {
            return true;
        }
        
        foreach ($old_times as $i => $old_time) {
            $time_diff = abs(strtotime($old_time) - strtotime($new_times[$i]));
            if ($time_diff > 1800) { // More than 30 minutes difference
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Update schedule times
     */
    private function updateScheduleTimes($schedule_id, $new_times) {
        // Update primary time
        $stmt = $this->pdo->prepare('UPDATE schedules SET time = ? WHERE schedule_id = ?');
        $stmt->execute([$new_times[0], $schedule_id]);
        
        // Clear existing additional times
        $stmt = $this->pdo->prepare('DELETE FROM daily_doses WHERE schedule_id = ?');
        $stmt->execute([$schedule_id]);
        
        // Add new additional times
        for ($i = 1; $i < count($new_times); $i++) {
            $stmt = $this->pdo->prepare('
                INSERT INTO daily_doses (schedule_id, dose_time, dose_quantity) 
                VALUES (?, ?, ?)
            ');
            $stmt->execute([$schedule_id, $new_times[$i], 1]);
        }
    }
}

?>
