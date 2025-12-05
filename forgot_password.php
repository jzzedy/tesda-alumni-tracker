<?php

require_once 'config/config.php';
require_once 'includes/session.php';
redirect_if_logged_in();

$error = '';
$success = '';
$show_test_mode = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = clean_input($_POST['email']);
    
    if (empty($email)) {
        $error = 'Please enter your email address.';
    } elseif (!validate_email($email)) {
        $error = 'Please enter a valid email address.';
    } else {
        $stmt = mysqli_prepare($conn, "SELECT user_id, email FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($user = mysqli_fetch_assoc($result)) {
            $token = bin2hex(random_bytes(32));
            $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            $delete_stmt = mysqli_prepare($conn, "DELETE FROM password_resets WHERE user_id = ?");
            mysqli_stmt_bind_param($delete_stmt, "i", $user['user_id']);
            mysqli_stmt_execute($delete_stmt);
            
            $insert_stmt = mysqli_prepare($conn, "INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($insert_stmt, "iss", $user['user_id'], $token, $expires_at);
            
            if (mysqli_stmt_execute($insert_stmt)) {
                $reset_link = "http://" . $_SERVER['HTTP_HOST'] . "/tesda-alumni-tracker/reset_password.php?token=" . $token;
                
                $email_sent = false;
                if (file_exists('config/email_config.php')) {
                    require_once 'config/email_config.php';
                    
                    $name_query = mysqli_prepare($conn, "SELECT first_name, last_name FROM alumni_profiles WHERE user_id = ?");
                    mysqli_stmt_bind_param($name_query, "i", $user['user_id']);
                    mysqli_stmt_execute($name_query);
                    $name_result = mysqli_stmt_get_result($name_query);
                    $name_data = mysqli_fetch_assoc($name_result);
                    
                    $user_name = 'User';
                    if ($name_data && !empty($name_data['first_name'])) {
                        $user_name = $name_data['first_name'] . ' ' . $name_data['last_name'];
                    }
                    
                    $email_body = get_password_reset_email($user_name, $reset_link);
                    $email_sent = send_email($email, $user_name, 'Password Reset Request', $email_body);
                }
                
                if ($email_sent) {
                    $success = "Password reset instructions have been sent to your email address.";
                } else {
                    if ($show_test_mode) { 
                        $success = "Password reset link generated! (Email not configured - Test Mode)<br><br>
                                   <strong>Click here to reset your password:</strong><br> 
                                   <a href='$reset_link' class='btn btn-primary mt-2'>Reset Password</a><br><br>
                                   <small class='text-muted'>This link expires in 1 hour.</small>";
                    } else {
                        $success = "If an account exists with that email, you will receive password reset instructions.";
                    }
                }
                log_security_event($conn, $user['user_id'], 'Password Reset Request', 'User requested password reset');
            } else {
                $error = 'Failed to process password reset request. Please try again.';
            }
        } else {
            if ($show_test_mode) {
                $error = 'No account found with that email address.';
            } else {
                $success = "If an account exists with that email, you will receive password reset instructions.";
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
    <title>Forgot Password - TESDA Alumni Tracker</title>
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
    
    .forgot-password-card {
        border-radius: 20px;
        box-shadow: 0 15px 50px rgba(0,0,0,0.4);
        background: white;
        position: relative;
        z-index: 1;
        overflow: hidden;
    }
    
    .forgot-header {
        background: var(--tesda-blue);
        color: white;
        padding: 2rem;
        text-align: center;
    }
    
    .tesda-logo {
        max-width: 80px;
        margin-bottom: 1rem;
        padding: 12px;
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
    
    .btn-outline-secondary {
        font-weight: 500;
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
    
    .info-box {
        background: #e7f3ff;
        border-left: 4px solid var(--tesda-blue);
        padding: 15px;
        margin-bottom: 20px;
        border-radius: 4px;
    }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="card forgot-password-card">
                    <div class="forgot-header">
                        <img src="assets/images/tesda-logo.png" alt="TESDA Logo" class="tesda-logo">
                        <h4 class="mb-1">Forgot Password?</h4>
                        <p class="mb-0 small">No worries, we'll send you reset instructions</p>
                    </div>
                    <div class="tesda-accent"></div>
                    
                    <div class="card-body p-4">
                        <?php if ($error): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="bi bi-exclamation-triangle-fill"></i> <?php echo $error; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <i class="bi bi-check-circle-fill"></i> <?php echo $success; ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!$success): ?>
                            <div class="info-box">
                                <i class="bi bi-info-circle-fill text-primary"></i>
                                <small>Enter your email address and we'll send you instructions to reset your password.</small>
                            </div>
                            
                            <form method="POST" action="">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email Address</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               placeholder="Enter your registered email" required 
                                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                                    </div>
                                </div>
                                
                                <button type="submit" class="btn btn-primary w-100 py-2 mb-3">
                                    <i class="bi bi-key"></i> Send Reset Instructions
                                </button>
                            </form>
                        <?php endif; ?>
                        
                        <hr>
                        
                        <div class="text-center">
                            <a href="login.php" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left"></i> Back to Login
                            </a>
                        </div>
                        
                        <?php if ($show_test_mode && !$success): ?>
                            <div class="mt-3 p-3 rounded" style="background-color: #fff3cd; border: 1px solid #ffc107;">
                                <small class="text-dark">
                                    <strong><i class="bi bi-info-circle"></i> Test Mode:</strong><br>
                                    Email is not configured. Reset links will be shown directly on this page.
                                </small>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>