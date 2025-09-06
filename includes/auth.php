<?php
require_once __DIR__ . '/db.php';

function hash_password(string $password): string {
	return password_hash($password, PASSWORD_DEFAULT);
}

function verify_password(string $password, string $hash): bool {
	return password_verify($password, $hash);
}

function find_user_by_email(string $email): ?array {
	$pdo = get_db();
	$stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
	$stmt->execute([$email]);
	$user = $stmt->fetch();
	return $user ?: null;
}

function create_user(string $name, string $email, string $password): bool {
	$pdo = get_db();
	$hash = hash_password($password);
	$stmt = $pdo->prepare('INSERT INTO users (name, email, password) VALUES (?, ?, ?)');
	return $stmt->execute([$name, $email, $hash]);
}

function require_login(): void {
	if (empty($_SESSION['user_id'])) {
		redirect('/MediTrack/public/login.php');
	}
}

function login_user(array $user): void {
	$_SESSION['user_id'] = $user['id'];
	$_SESSION['user_name'] = $user['name'];
	$_SESSION['user_email'] = $user['email'];
}

function logout_user(): void {
	session_destroy();
}

?>


