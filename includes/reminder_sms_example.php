<?php
// Example script to send SMS reminders ~15 minutes before scheduled time.
// In production: install Twilio SDK via Composer and configure credentials securely.
// This script demonstrates the SQL and flow; now includes Twilio REST API via cURL.

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/config.php';

$pdo = get_db();

// Load preferences, defaulting to 15 minutes
$defaultMinutesBefore = 15;

$now = new DateTime('now');
$checkFrom = (clone $now)->modify('+'.$defaultMinutesBefore.' minutes');
$checkTo = (clone $checkFrom)->modify('+5 minutes'); // small window to catch upcoming doses

$sql = "
SELECT u.id as user_id, u.phone, r.time_before, m.medicine_name, m.dosage, s.time
FROM schedules s
JOIN medications m ON m.id = s.med_id
JOIN users u ON u.id = m.user_id
LEFT JOIN reminders r ON r.user_id = u.id AND r.type = 'sms' AND r.active = 1
WHERE TIME(s.time) BETWEEN TIME(?) AND TIME(?)
";

$params = [$checkFrom->format('H:i:s'), $checkTo->format('H:i:s')];
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$sent = 0;
foreach ($rows as $row) {
    $phone = trim((string)$row['phone']);
    if ($phone === '') { continue; }
    $minutesBefore = (int)($row['time_before'] ?? $defaultMinutesBefore);
    $doseTime = DateTime::createFromFormat('H:i:s', $row['time']);
    if (!$doseTime) { continue; }

    $msg = "Reminder: Take {$row['medicine_name']} ({$row['dosage']}) at {$doseTime->format('H:i')}";
    if (sendSms($phone, $msg)) { $sent++; }
}

echo "SMS reminders sent: {$sent}\n";

function sendSms(string $to, string $message): bool {
    global $TWILIO_ACCOUNT_SID, $TWILIO_AUTH_TOKEN, $TWILIO_FROM_NUMBER;
    if (!$TWILIO_ACCOUNT_SID || !$TWILIO_AUTH_TOKEN || !$TWILIO_FROM_NUMBER) {
        error_log('Twilio credentials not configured.');
        return false;
    }

    $url = 'https://api.twilio.com/2010-04-01/Accounts/' . rawurlencode($TWILIO_ACCOUNT_SID) . '/Messages.json';

    $data = http_build_query([
        'To' => $to,
        'From' => $TWILIO_FROM_NUMBER,
        'Body' => $message,
    ]);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERPWD, $TWILIO_ACCOUNT_SID . ':' . $TWILIO_AUTH_TOKEN);

    $response = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($response === false) {
        error_log('Twilio cURL error: ' . curl_error($ch));
        curl_close($ch);
        return false;
    }
    curl_close($ch);

    if ($httpCode >= 200 && $httpCode < 300) {
        return true;
    }

    error_log('Twilio send failed (HTTP ' . $httpCode . '): ' . $response);
    return false;
}

?>
