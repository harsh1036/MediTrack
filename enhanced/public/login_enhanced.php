<?php
require_once __DIR__ . '/../includes/auth_enhanced.php';

$error = '';
$success = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember_me = isset($_POST['remember_me']);
    
    if (empty($email) || empty($password)) {
        $error = 'Email and password are required.';
    } else {
        $user = find_user_by_email($email);
        
        if ($user && verify_password($password, $user['password'])) {
            // Check if user account is active
            if (!$user['is_active']) {
                $error = 'Your account has been deactivated. Please contact support.';
            } else {
                // Login successful
                login_user($user);
                
                // Log the login action
                log_user_action('user_login', [
                    'email' => $email,
                    'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                    'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null
                ]);
                
                // Set remember me cookie if requested
                if ($remember_me) {
                    $token = bin2hex(random_bytes(32));
                    setcookie('remember_token', $token, time() + (30 * 24 * 60 * 60), '/'); // 30 days
                    // Store token in database (you'd need to create a remember_tokens table)
                }
                
                // Redirect to enhanced dashboard
                header('Location: /MediTrack/enhanced/public/dashboard_enhanced.php');
                exit;
            }
        } else {
            $error = 'Invalid email or password.';
            
            // Log failed login attempt
            log_user_action('login_failed', [
                'email' => $email,
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null
            ]);
        }
    }
}

// Handle remember me token
if (empty($_SESSION['user_id']) && isset($_COOKIE['remember_token'])) {
    // Check remember token and auto-login (implement this if needed)
}
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MediTrack Enhanced - Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="/MediTrack/assets/style.css" rel="stylesheet">
    <style>
        .login-container {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .login-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .login-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px 15px 0 0;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .btn-login {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 25px;
            padding: 12px 30px;
            font-weight: 600;
            transition: transform 0.3s ease;
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        .feature-list {
            list-style: none;
            padding: 0;
        }
        .feature-list li {
            padding: 8px 0;
            color: #6c757d;
        }
        .feature-list li i {
            color: #28a745;
            margin-right: 10px;
        }
    </style>
</head>
<body>
    <div class="login-container d-flex align-items-center">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-10 col-lg-8">
                    <div class="card login-card">
                        <div class="row g-0">
                            <!-- Left Side - Login Form -->
                            <div class="col-md-6">
                                <div class="card-body p-5">
                                    <div class="text-center mb-4">
                                        <h2 class="fw-bold text-primary">
                                            <i class="bi bi-heart-pulse"></i> MediTrack Enhanced
                                        </h2>
                                        <p class="text-muted">Sign in to your enhanced account</p>
                                    </div>

                                    <?php if ($error): ?>
                                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                            <i class="bi bi-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($success): ?>
                                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                                            <i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                        </div>
                                    <?php endif; ?>

                                    <form method="post" id="loginForm">
                                        <div class="mb-3">
                                            <label for="email" class="form-label">Email Address</label>
                                            <div class="input-group">
                                                <span class="input-group-text">
                                                    <i class="bi bi-envelope"></i>
                                                </span>
                                                <input type="email" class="form-control" id="email" name="email" 
                                                       value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" 
                                                       required autofocus>
                                            </div>
                                        </div>

                                        <div class="mb-3">
                                            <label for="password" class="form-label">Password</label>
                                            <div class="input-group">
                                                <span class="input-group-text">
                                                    <i class="bi bi-lock"></i>
                                                </span>
                                                <input type="password" class="form-control" id="password" name="password" required>
                                                <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                                    <i class="bi bi-eye" id="toggleIcon"></i>
                                                </button>
                                            </div>
                                        </div>

                                        <div class="mb-3 form-check">
                                            <input type="checkbox" class="form-check-input" id="remember_me" name="remember_me">
                                            <label class="form-check-label" for="remember_me">
                                                Remember me for 30 days
                                            </label>
                                        </div>

                                        <div class="d-grid mb-3">
                                            <button type="submit" class="btn btn-primary btn-login">
                                                <i class="bi bi-box-arrow-in-right"></i> Sign In to Enhanced
                                            </button>
                                        </div>

                                        <div class="text-center">
                                            <a href="/MediTrack/public/forgot_password.php" class="text-decoration-none">
                                                <i class="bi bi-key"></i> Forgot your password?
                                            </a>
                                        </div>
                                    </form>
                                </div>
                            </div>

                            <!-- Right Side - Features -->
                            <div class="col-md-6 bg-light">
                                <div class="card-body p-5 d-flex flex-column justify-content-center">
                                    <h4 class="fw-bold mb-4 text-center">Enhanced Features</h4>
                                    <ul class="feature-list">
                                        <li>
                                            <i class="bi bi-robot"></i>
                                            <strong>AI-Powered Scheduling</strong><br>
                                            <small>Intelligent medication timing based on your patterns</small>
                                        </li>
                                        <li>
                                            <i class="bi bi-bell"></i>
                                            <strong>Smart Notifications</strong><br>
                                            <small>Multi-channel reminders via email, SMS, and push</small>
                                        </li>
                                        <li>
                                            <i class="bi bi-graph-up"></i>
                                            <strong>Advanced Analytics</strong><br>
                                            <small>Comprehensive adherence tracking and insights</small>
                                        </li>
                                        <li>
                                            <i class="bi bi-cloud"></i>
                                            <strong>Cloud Storage</strong><br>
                                            <small>Secure document and prescription management</small>
                                        </li>
                                        <li>
                                            <i class="bi bi-people"></i>
                                            <strong>Multi-Role Support</strong><br>
                                            <small>Patients, doctors, pharmacists, and admins</small>
                                        </li>
                                    </ul>

                                    <div class="text-center mt-4">
                                        <p class="text-muted mb-3">Don't have an enhanced account?</p>
                                        <a href="/MediTrack/enhanced/public/register_enhanced.php" class="btn btn-outline-primary">
                                            <i class="bi bi-person-plus"></i> Create Enhanced Account
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Additional Options -->
                    <div class="text-center mt-4">
                        <p class="text-white-50">
                            <a href="/MediTrack/public/login.php" class="text-white text-decoration-none">
                                <i class="bi bi-arrow-left"></i> Back to Standard Login
                            </a>
                            <span class="mx-2">|</span>
                            <a href="/MediTrack/enhanced/entry.php" class="text-white text-decoration-none">
                                <i class="bi bi-house"></i> Enhanced Home
                            </a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle password visibility
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordField = document.getElementById('password');
            const toggleIcon = document.getElementById('toggleIcon');
            
            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                toggleIcon.className = 'bi bi-eye-slash';
            } else {
                passwordField.type = 'password';
                toggleIcon.className = 'bi bi-eye';
            }
        });

        // Form validation
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value;
            
            if (!email || !password) {
                e.preventDefault();
                alert('Please fill in all required fields.');
                return;
            }
            
            if (!isValidEmail(email)) {
                e.preventDefault();
                alert('Please enter a valid email address.');
                return;
            }
        });

        function isValidEmail(email) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return emailRegex.test(email);
        }

        // Auto-focus on email field
        document.getElementById('email').focus();
    </script>
</body>
</html>
