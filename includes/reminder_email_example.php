<?php
// Example script to send email reminders for today's pending doses.
// For production, install PHPMailer via Composer and configure SMTP.
// This file is a stub showing the SQL you need.

require_once __DIR__ . '/db.php';

$pdo = get_db();
$today = (new DateTime('today'))->format('Y-m-d');
$sql = "SELECT u.email, u.name, m.medicine_name, m.dosage, sl.date
        FROM schedule_logs sl
        JOIN users u ON u.id = sl.user_id
        JOIN medications m ON m.id = sl.medicine_id
        WHERE sl.date = ? AND sl.status = 'pending'";

$stmt = $pdo->prepare($sql);
$stmt->execute([$today]);
$rows = $stmt->fetchAll();

foreach ($rows as $r) {
	// TODO: Use PHPMailer here. For now, we use mail() as a placeholder.
	$to = $r['email'];
	$subject = 'Medication Reminder';
	$message = "Hello {$r['name']},\nDon't forget to take {$r['medicine_name']} ({$r['dosage']}) today ({$r['date']}).";
	@mail($to, $subject, $message);
}

echo "Processed reminders: " . count($rows) . "\n";

?>


