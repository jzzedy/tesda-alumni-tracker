<?php

require_once 'config/config.php';
require_once 'includes/session.php';

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['email'])) {
    $email = clean_input($_POST['email'] ?? $_GET['email'] ?? '');
    
    if (empty($email)) {
        $message = 'Please enter your email address.';
        $message_type = 'danger';
    } else {
        $stmt = mysqli_prepare($conn, "SELECT user_id, email_verified FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if (mysqli_num_rows($result) > 0) {
            $user = mysqli_fetch_assoc($result);
            
            if ($user['email_verified'] == 1) {
                $message = 'This email is already verified. You can login now.';
                $message_type = 'success';
            } else {
                $verification_token = bin2hex(random_bytes(32));
                $token_expiry = date('Y-m-d H:i:s', strtotime('+24 hours'));

                $update_stmt = mysqli_prepare($conn, "UPDATE users SET email_verification_token = ?, token_expiry = ? WHERE user_id = ?");
                mysqli_stmt_bind_param($update_stmt, "ssi", $verification_token, $token_expiry, $user['user_id']);
                mysqli_stmt_execute($update_stmt);

                $profile_stmt = mysqli_prepare($conn, "SELECT first_name, last_name FROM alumni_profiles WHERE user_id = ?");
                mysqli_stmt_bind_param($profile_stmt, "i", $user['user_id']);
                mysqli_stmt_execute($profile_stmt);
                $profile = mysqli_fetch_assoc(mysqli_stmt_get_result($profile_stmt));
                
                // send verification email
                require_once 'config/email_config.php';
                $full_name = $profile['first_name'] . ' ' . $profile['last_name'];
                $verification_link = 'http://' . $_SERVER['HTTP_HOST'] . '/tesda-alumni-tracker/verify_email.php?token=' . $verification_token;
                $email_body = get_verification_email($full_name, $verification_link);
                $email_sent = send_email($email, $full_name, 'Verify Your Email - TESDA Alumni Tracker', $email_body);
                
                if ($email_sent) {
                    $message = 'Verification email has been resent! Please check your inbox.';
                    $message_type = 'success';
                } else {
                    $message = 'Failed to send verification email. Please try again later.';
                    $message_type = 'danger';
                }
            }
        } else {
            $message = 'No account found with this email address.';
            $message_type = 'danger';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resend Verification - TESDA Alumni Tracker</title>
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
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .resend-card {
        max-width: 500px;
        border-radius: 20px;
        box-shadow: 0 15px 50px rgba(0,0,0,0.4);
        background: white;
        overflow: hidden;
    }
    
    .resend-header {
        background: var(--tesda-blue);
        color: white;
        padding: 2rem;
        text-align: center;
    }
    
    .tesda-logo {
        max-width: 80px;
        margin-bottom: 1rem;
        padding: 15px;
        background: white;
        border-radius: 50%;
        box-shadow: 0 4px 12px rgba(0,0,0,0.2);
    }
    
    .btn-primary {
        background: var(--tesda-blue);
        border: none;
    }
    
    .btn-primary:hover {
        background: var(--tesda-navy);
    }
    
    .form-control:focus {
        border-color: var(--tesda-blue);
        box-shadow: 0 0 0 0.2rem rgba(0, 51, 160, 0.25);
    }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card resend-card">
                    <div class="resend-header">
                        <img src="assets/images/tesda-logo.png" alt="TESDA Logo" class="tesda-logo">
                        <h4 class="mb-0">Resend Verification Email</h4>
                    </div>
                    
                    <div class="card-body p-4">
                        <?php if ($message): ?>
                            <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show">
                                <?php echo $message; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                            
                            <?php if ($message_type === 'success'): ?>
                                <div class="text-center mt-3">
                                    <a href="login.php" class="btn btn-primary">
                                        <i class="bi bi-box-arrow-in-right"></i> Go to Login
                                    </a>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                        
                        <p class="text-center mb-4">Enter your email address to receive a new verification link.</p>
                        
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="email" class="form-label">Email Address</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       placeholder="your.email@example.com" required
                                       value="<?php echo isset($_GET['email']) ? htmlspecialchars($_GET['email']) : ''; ?>">
                            </div>
                            
                            <button type="submit" class="btn btn-primary w-100 mb-3">
                                <i class="bi bi-arrow-clockwise"></i> Resend Verification Email
                            </button>
                        </form>
                        
                        <hr>
                        
                        <div class="text-center">
                            <a href="register.php" class="btn btn-outline-secondary btn-sm me-2">
                                <i class="bi bi-person-plus"></i> Register
                            </a>
                            <a href="login.php" class="btn btn-outline-primary btn-sm">
                                <i class="bi bi-box-arrow-in-right"></i> Login
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>