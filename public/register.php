<?php
require_once __DIR__ . '/../includes/auth.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$name = trim($_POST['name'] ?? '');
	$email = trim($_POST['email'] ?? '');
	$password = $_POST['password'] ?? '';
	if ($name && $email && $password) {
		if (find_user_by_email($email)) {
			$error = 'Email already registered';
		} else {
			if (create_user($name, $email, $password)) {
				$user = find_user_by_email($email);
				login_user($user);
				redirect('/MediTrack/public/dashboard.php');
			} else {
				$error = 'Registration failed';
			}
		}
	} else {
		$error = 'All fields are required';
	}
}
?>
<!doctype html>
<html>
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>MedReminder - Register</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
	<link href="/MediTrack/assets/style.css" rel="stylesheet">
	<script src="/MediTrack/assets/app.js" defer></script>
</head>
<body class="bg-light">
<nav class="navbar navbar-light bg-white border-bottom"><div class="container"><a class="navbar-brand" href="/MediTrack/public/index.php">MedReminder</a><div class="d-flex gap-2 align-items-center"><a class="btn btn-outline-secondary btn-sm" href="/MediTrack/public/login.php">Login</a><a class="btn btn-primary btn-sm" href="/MediTrack/public/register.php">Register</a></div></div></nav>
<div class="container py-5">
	<div class="row justify-content-center">
		<div class="col-md-5">
			<div class="card shadow-sm">
				<div class="card-body">
					<h4 class="mb-3">Create Account</h4>
					<?php if ($error): ?>
						<div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
					<?php endif; ?>
					<form method="post">
						<div class="mb-3">
							<label class="form-label">Name</label>
							<input type="text" name="name" class="form-control" required>
						</div>
						<div class="mb-3">
							<label class="form-label">Email</label>
							<input type="email" name="email" class="form-control" required>
						</div>
						<div class="mb-3">
							<label class="form-label">Password</label>
							<input type="password" name="password" class="form-control" required>
						</div>
						<button class="btn btn-primary w-100" type="submit">Register</button>
					</form>
					<p class="mt-3 mb-0">Have an account? <a href="/MediTrack/public/login.php">Login</a></p>
				</div>
			</div>
		</div>
	</div>
</div>
</body>
</html>


