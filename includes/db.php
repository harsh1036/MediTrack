<?php
require_once __DIR__ . '/config.php';

/**
 * Returns a PDO connection to the MySQL database.
 */
function get_db(): PDO {
	static $pdo = null;
	global $DB_HOST, $DB_NAME, $DB_USER, $DB_PASS;
	if ($pdo instanceof PDO) {
		return $pdo;
	}
	$dsn = "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4";
	$options = [
		PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
		PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
		PDO::ATTR_EMULATE_PREPARES => false,
	];
	$pdo = new PDO($dsn, $DB_USER, $DB_PASS, $options);
	return $pdo;
	
}

?>


