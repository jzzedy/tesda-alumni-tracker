<?php

require_once 'config/config.php';
require_once 'includes/session.php';

$message = '';
$message_type = '';

if (isset($_GET['token'])) {
    $token = clean_input($_GET['token']);
    $stmt = mysqli_prepare($conn, "SELECT user_id, email FROM users WHERE email_verification_token = ? AND token_expiry > NOW() AND email_verified = 0");
    mysqli_stmt_bind_param($stmt, "s", $token);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) > 0) {
        $user = mysqli_fetch_assoc($result);
        $update_stmt = mysqli_prepare($conn, "UPDATE users SET email_verified = 1, email_verification_token = NULL, token_expiry = NULL WHERE user_id = ?");
        mysqli_stmt_bind_param($update_stmt, "i", $user['user_id']);

        if (mysqli_stmt_execute($update_stmt)) {
            log_security_event($conn, $user['user_id'], 'Email Verified', 'Email address verified successfully');

            $message = 'Email verified successfully! You can now login to your account.';
            $message_type = 'success';
        } else {
            $message = 'Verification failed. Please try again.';
            $message_type = 'danger';
        }
    } else {
        $message = 'Invalid or expired verification link. Please register again or request a new verification email.';
        $message_type = 'warning';
    }
} else {
    $message = 'No verification token provided.';
    $message_type = 'danger';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verification - TESDA Alumni Tracker</title>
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

    .verification-card {
        max-width: 500px;
        border-radius: 20px;
        box-shadow: 0 15px 50px rgba(0,0,0,0.4);
        background: white;
        overflow: hidden;
    }

    .verification-header {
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
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card verification-card">
                    <div class="verification-header">
                        <img src="assets/images/tesda-logo.png" alt="TESDA Logo" class="tesda-logo">
                        <h4 class="mb-0">Email Verification</h4>
                    </div>

                    <div class="card-body p-4 text-center">
                        <?php if ($message_type === 'success'): ?>
                            <div class="mb-4">
                                <i class="bi bi-check-circle-fill text-success" style="font-size: 4rem;"></i>
                            </div>
                        <?php elseif ($message_type === 'danger'): ?>
                            <div class="mb-4">
                                <i class="bi bi-x-circle-fill text-danger" style="font-size: 4rem;"></i>
                            </div>
                        <?php else: ?>
                            <div class="mb-4">
                                <i class="bi bi-exclamation-triangle-fill text-warning" style="font-size: 4rem;"></i>
                            </div>
                        <?php endif; ?>

                        <div class="alert alert-<?php echo $message_type; ?>">
                            <?php echo $message; ?>
                        </div>

                        <?php if ($message_type === 'success'): ?>
                            <a href="login.php" class="btn btn-primary btn-lg">
                                <i class="bi bi-box-arrow-in-right"></i> Login Now
                            </a>
                        <?php else: ?>
                            <div class="mt-3">
                                <a href="register.php" class="btn btn-outline-primary me-2">
                                    <i class="bi bi-person-plus"></i> Register Again
                                </a>
                                <a href="resend_verification.php" class="btn btn-outline-secondary">
                                    <i class="bi bi-envelope"></i> Resend Email
                                </a>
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