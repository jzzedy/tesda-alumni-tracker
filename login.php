<?php

//unified login
require_once 'config/config.php';
require_once 'includes/session.php';

//redirect if naka login na
redirect_if_logged_in();

$error = '';
$success = '';

if (isset($_SESSION['registration_success'])) {
    $success = $_SESSION['registration_success'];
    unset($_SESSION['registration_success']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    //check rate limiting, basically pag 5 times mali yung login.
    if (!check_rate_limit('login', 5, 300)) {
        $error = 'Too many login attempts. Please try again in 5 minutes.'; // eto mangyayari
    } else {
        $email = clean_input($_POST['email']);
        $password = $_POST['password'];
        
        if (empty($email) || empty($password)) {
            $error = 'Please enter both email and password.';
        } elseif (!validate_email($email)) {
            $error = 'Invalid email format.';
        } else {
            $stmt = mysqli_prepare($conn, "SELECT user_id, email, password_hash, role, is_active, email_verified FROM users WHERE email = ?");
            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            //security addition, highlight this sa defense nyo.
            if ($user = mysqli_fetch_assoc($result)) {
                //verify password
                if (password_verify($password, $user['password_hash'])) {
                    if ($user['is_active'] == 1) {
                        //check email verification for alumni
                        if ($user['role'] === 'alumni' && $user['email_verified'] == 0) {
                            $error = 'Please verify your email address before logging in. <a href="resend_verification.php?email=' . urlencode($email) . '" class="alert-link">Resend verification email</a>';
                        } else {
                            //update last login time
                            $update_stmt = mysqli_prepare($conn, "UPDATE users SET last_login = NOW() WHERE user_id = ?");
                            mysqli_stmt_bind_param($update_stmt, "i", $user['user_id']);
                            mysqli_stmt_execute($update_stmt);
                            
                            set_user_session($user['user_id'], $user['email'], $user['role']);

                            //handle remember me functionality - only for alumni
                            if (isset($_POST['remember']) && $_POST['remember'] === 'on' && $user['role'] === 'alumni') {
                                //30 days limit
                                $token = bin2hex(random_bytes(32));
                                $token_hash = password_hash($token, PASSWORD_DEFAULT);
                                $expires = date('Y-m-d H:i:s', strtotime('+30 days'));

                                $stmt_token = mysqli_prepare($conn, "INSERT INTO remember_tokens (user_id, token_hash, expires_at) VALUES (?, ?, ?)");
                                mysqli_stmt_bind_param($stmt_token, "iss", $user['user_id'], $token_hash, $expires);
                                mysqli_stmt_execute($stmt_token);

                                $cookie_value = $user['user_id'] . ':' . $token;
                                setcookie('remember_me', $cookie_value, [
                                    'expires' => strtotime('+30 days'),
                                    'path' => '/',
                                    'domain' => '',
                                    'secure' => false, 
                                    'httponly' => true,
                                    'samesite' => 'Strict'
                                ]);
                            }

                            log_security_event($conn, $user['user_id'], 'Login', 'User logged in successfully');

                            //redirect based on role
                            switch ($user['role']) {
                                case 'alumni':
                                    header('Location: /tesda-alumni-tracker/alumni/dashboard.php');
                                    break;
                                case 'admin':
                                    header('Location: /tesda-alumni-tracker/admin/dashboard.php');
                                    break;
                                case 'superadmin':
                                    header('Location: /tesda-alumni-tracker/superadmin/dashboard.php');
                                    break;
                            }
                            exit();
                        }
                    } else {
                        $error = 'Your account has been deactivated. Please contact the administrator.';
                        log_security_event($conn, $user['user_id'], 'Login Failed', 'Attempted login to deactivated account');
                    }
                } else {
                    $error = 'Invalid email or password.';
                    //log failed login attempt
                    if (isset($user['user_id'])) {
                        log_security_event($conn, $user['user_id'], 'Login Failed', 'Invalid password attempt');
                    }
                }
            } else {
                $error = 'Invalid email or password.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - TESDA Alumni Tracker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
    :root {
        --tesda-red: #ED1C24;
        --tesda-blue: #0033A0;
        --tesda-yellow: #FDB913;
        --tesda-navy: #002060;
    }
    
    body {
        background-image: url('assets/images/login-bg.jpg');
        background-size: cover;
        background-position: center;
        background-attachment: fixed;
        background-repeat: no-repeat;
        min-height: 100vh;
        display: flex;
        align-items: center;
        position: relative;
    }

    body::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(14, 13, 13, 0.5);
        z-index: 0;
    }
    
    .login-card {
        border-radius: 20px;
        box-shadow: 0 15px 50px rgba(0,0,0,0.4);
        background: white;
        position: relative;
        z-index: 1;
        overflow: hidden;
    }
    
    .login-header {
        background: var(--tesda-blue);
        color: white;
        padding: 2.5rem 2rem;
        text-align: center;
    }
    
    .tesda-logo {
        max-width: 100px;
        margin-bottom: 1rem;
        padding: 15px;
        background: white;
        border-radius: 50%;
        box-shadow: 0 4px 12px rgba(0,0,0,0.2);
    }
    
    .tesda-accent {
        height: 4px;
        background: linear-gradient(90deg, var(--tesda-red) 0%, var(--tesda-yellow) 50%, var(--tesda-blue) 100%);
    }
    
    .btn-primary {
        background: var(--tesda-blue);
        border: none;
        font-weight: 600;
        letter-spacing: 0.5px;
        transition: all 0.3s ease;
    }

    .btn-primary:hover {
        background: var(--tesda-navy);
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0, 51, 160, 0.3);
    }
            
    .btn-outline-primary {
        border-color: var(--tesda-blue);
        color: var(--tesda-blue);
        font-weight: 500;
    }
    
    .btn-outline-primary:hover {
        background: var(--tesda-blue);
        border-color: var(--tesda-blue);
        color: white;
    }
    
    .form-control:focus {
        border-color: var(--tesda-blue);
        box-shadow: 0 0 0 0.2rem rgba(0, 51, 160, 0.25);
    }
    
    .input-group-text {
        background: var(--tesda-blue);
        color: white;
        border: none;
    }
    
    .password-wrapper {
        position: relative;
    }
    
    .password-toggle {
        position: absolute;
        right: 15px;
        top: 50%;
        transform: translateY(-50%);
        cursor: pointer;
        color: #6c757d;
        font-size: 1.2rem;
        transition: color 0.3s;
        z-index: 10;
    }
    
    .password-toggle:hover {
        color: var(--tesda-blue);
    }
    
    .forgot-password-link {
        color: var(--tesda-blue);
        text-decoration: none;
        font-size: 0.9rem;
    }
    
    .forgot-password-link:hover {
        text-decoration: underline;
        color: var(--tesda-navy);
    }
    
    .alert-link {
        color: inherit;
        font-weight: 600;
        text-decoration: underline;
    }

    .container {
        position: relative;
        z-index: 1;
    }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="card login-card">
                    <div class="login-header">
                        <img src="assets/images/tesda-logo.png" alt="TESDA Logo" class="tesda-logo">
                        <h3 class="mb-2">TESDA Alumni Tracker</h3>
                        <p class="mb-0">Provincial Office - Baler, Aurora</p>
                    </div>
                    <div class="tesda-accent"></div>
                    <div class="card-body p-4">
                        <h4 class="text-center mb-4" style="color: var(--tesda-navy);">Login to Your Account</h4>
                        
                        <?php if ($error): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="bi bi-exclamation-triangle-fill"></i> <?php echo $error; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <i class="bi bi-check-circle-fill"></i> <?php echo $success; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (isset($_GET['reset']) && $_GET['reset'] == 'success'): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <i class="bi bi-check-circle-fill"></i> Password reset successful! You can now login with your new password.
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (isset($_GET['timeout']) && $_GET['timeout'] == '1'): ?>
                            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                                <i class="bi bi-clock"></i> Your session has expired. Please login again.
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="email" class="form-label">Email Address</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                    <input type="email" class="form-control" id="email" name="email" 
                                           placeholder="Enter your email" required 
                                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <div class="password-wrapper">
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                        <input type="password" class="form-control" id="password" name="password" 
                                               placeholder="Enter your password" required>
                                    </div>
                                    <i class="bi bi-eye password-toggle" id="togglePassword"></i>
                                </div>
                            </div>
                            
                            <div class="mb-3 d-flex justify-content-between align-items-center">
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input" id="remember" name="remember">
                                    <label class="form-check-label" for="remember">Remember me</label>
                                </div>
                                <a href="forgot_password.php" class="forgot-password-link">
                                    <i class="bi bi-key"></i> Forgot Password?
                                </a>
                            </div>
                            
                            <button type="submit" class="btn btn-primary w-100 py-2 mb-3">
                                <i class="bi bi-box-arrow-in-right"></i> Login
                            </button>
                        </form>
                        
                        <hr>
                        
                        <div class="text-center">
                            <p class="mb-2">Don't have an account?</p>
                            <a href="register.php" class="btn btn-outline-primary">
                                <i class="bi bi-person-plus"></i> Register as Alumni
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        //view password
        const togglePassword = document.getElementById('togglePassword');
        const passwordField = document.getElementById('password');
        const emailField = document.getElementById('email');
        const rememberCheckbox = document.getElementById('remember');

        togglePassword.addEventListener('click', function() {
            const type = passwordField.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordField.setAttribute('type', type);

            this.classList.toggle('bi-eye');
            this.classList.toggle('bi-eye-slash');
        });

        // Remember Me functionality (Alumni only)
        function isAdminEmail(email) {
            // Check if email is admin or superadmin
            return email.includes('@tesda.gov.ph');
        }

        // Load saved credentials on page load
        window.addEventListener('DOMContentLoaded', function() {
            const savedEmail = localStorage.getItem('alumni_remember_email');
            const savedPassword = localStorage.getItem('alumni_remember_password');

            if (savedEmail && savedPassword) {
                // Only autofill if it's not an admin email
                if (!isAdminEmail(savedEmail)) {
                    emailField.value = savedEmail;
                    passwordField.value = savedPassword;
                    rememberCheckbox.checked = true;
                }
            }
        });

        // Save credentials when form is submitted with Remember Me checked
        document.querySelector('form').addEventListener('submit', function(e) {
            const email = emailField.value;
            const password = passwordField.value;

            // Only save for non-admin emails (alumni only)
            if (rememberCheckbox.checked && !isAdminEmail(email)) {
                localStorage.setItem('alumni_remember_email', email);
                localStorage.setItem('alumni_remember_password', password);
            } else {
                // Clear saved credentials if Remember Me is unchecked or it's an admin
                localStorage.removeItem('alumni_remember_email');
                localStorage.removeItem('alumni_remember_password');
            }
        });

        // Clear saved credentials when Remember Me is unchecked
        rememberCheckbox.addEventListener('change', function() {
            if (!this.checked) {
                localStorage.removeItem('alumni_remember_email');
                localStorage.removeItem('alumni_remember_password');
            }
        });

        // Clear saved credentials when email changes to admin email
        emailField.addEventListener('input', function() {
            if (isAdminEmail(this.value)) {
                localStorage.removeItem('alumni_remember_email');
                localStorage.removeItem('alumni_remember_password');
                rememberCheckbox.checked = false;
            }
        });
    </script>
</body>
</html>