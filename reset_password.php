<?php

require_once 'config/config.php';
require_once 'includes/session.php';
redirect_if_logged_in();

$error = '';
$success = '';
$valid_token = false;
$user_email = '';
if (!isset($_GET['token'])) {
    header('Location: forgot_password.php');
    exit();
}

$token = clean_input($_GET['token']);

$stmt = mysqli_prepare($conn, "
    SELECT pr.reset_id, pr.user_id, pr.expires_at, pr.used, u.email
    FROM password_resets pr
    JOIN users u ON pr.user_id = u.user_id
    WHERE pr.token = ? AND pr.used = 0
");
mysqli_stmt_bind_param($stmt, "s", $token);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if ($reset_data = mysqli_fetch_assoc($result)) {
    if (strtotime($reset_data['expires_at']) > time()) {
        $valid_token = true;
        $user_email = $reset_data['email'];
        $user_id = $reset_data['user_id'];
        $reset_id = $reset_data['reset_id'];
    } else {
        $error = 'This password reset link has expired. Please request a new one.';
    }
} else {
    $error = 'Invalid or already used password reset link.';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $valid_token) {
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($new_password) || empty($confirm_password)) {
        $error = 'Please fill in all fields.';
    } else {
        $password_errors = validate_password_strength($new_password);
        if (!empty($password_errors)) {
            $error = implode('<br>', $password_errors);
        } elseif ($new_password !== $confirm_password) {
            $error = 'Passwords do not match.';
        } else {

            $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $update_stmt = mysqli_prepare($conn, "UPDATE users SET password_hash = ? WHERE user_id = ?");
            mysqli_stmt_bind_param($update_stmt, "si", $password_hash, $user_id);

            if (mysqli_stmt_execute($update_stmt)) {
                $mark_used = mysqli_prepare($conn, "UPDATE password_resets SET used = 1 WHERE reset_id = ?");
                mysqli_stmt_bind_param($mark_used, "i", $reset_id);
                mysqli_stmt_execute($mark_used);

                log_security_event($conn, $user_id, 'Password Reset', 'User successfully reset password');

                header('Location: login.php?reset=success');
                exit();
            } else {
                $error = 'Failed to update password. Please try again.';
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
    <title>Reset Password - TESDA Alumni Tracker</title>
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

    .reset-password-card {
        border-radius: 20px;
        box-shadow: 0 15px 50px rgba(0,0,0,0.4);
        background: white;
        position: relative;
        z-index: 1;
        overflow: hidden;
    }

    .reset-header {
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

    .password-requirements {
        font-size: 0.875rem;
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
        z-index: 10;
    }

    .password-toggle:hover {
        color: var(--tesda-blue);
    }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="card reset-password-card">
                    <div class="reset-header">
                        <img src="assets/images/tesda-logo.png" alt="TESDA Logo" class="tesda-logo">
                        <h4 class="mb-1">Reset Password</h4>
                        <p class="mb-0 small">Create a new secure password</p>
                    </div>
                    <div class="tesda-accent"></div>

                    <div class="card-body p-4">
                        <?php if ($error): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="bi bi-exclamation-triangle-fill"></i> <?php echo $error; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>

                            <div class="text-center mt-3">
                                <a href="forgot_password.php" class="btn btn-primary">
                                    <i class="bi bi-arrow-counterclockwise"></i> Request New Reset Link
                                </a>
                            </div>
                        <?php elseif ($valid_token): ?>
                            <div class="mb-3 p-3 bg-light rounded">
                                <small class="text-muted">
                                    <i class="bi bi-person"></i> Resetting password for:<br>
                                    <strong><?php echo htmlspecialchars($user_email); ?></strong>
                                </small>
                            </div>

                            <form method="POST" action="">
                                <div class="mb-3">
                                    <label for="new_password" class="form-label">New Password <span class="text-danger">*</span></label>
                                    <div class="password-wrapper">
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                            <input type="password" class="form-control" id="new_password" name="new_password"
                                                   placeholder="Enter new password" required style="padding-right: 40px;">
                                        </div>
                                        <i class="bi bi-eye password-toggle" data-target="new_password"></i>
                                    </div>
                                    <div class="password-requirements text-muted mt-1">
                                        <i class="bi bi-info-circle"></i>
                                        <small>
                                            Requirements: 8+ characters, 1 uppercase, 1 lowercase, 1 number
                                        </small>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label">Confirm Password <span class="text-danger">*</span></label>
                                    <div class="password-wrapper">
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                                            <input type="password" class="form-control" id="confirm_password" name="confirm_password"
                                                   placeholder="Re-enter new password" required style="padding-right: 40px;">
                                        </div>
                                        <i class="bi bi-eye password-toggle" data-target="confirm_password"></i>
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-primary w-100 py-2 mb-3">
                                    <i class="bi bi-check-circle"></i> Reset Password
                                </button>
                            </form>
                        <?php endif; ?>

                        <hr>

                        <div class="text-center">
                            <a href="login.php" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left"></i> Back to Login
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>

        document.querySelectorAll('.password-toggle').forEach(toggle => {
            toggle.addEventListener('click', function() {
                const targetId = this.getAttribute('data-target');
                const input = document.getElementById(targetId);
                if (input.type === 'password') {
                    input.type = 'text';
                    this.classList.remove('bi-eye');
                    this.classList.add('bi-eye-slash');
                } else {
                    input.type = 'password';
                    this.classList.remove('bi-eye-slash');
                    this.classList.add('bi-eye');
                }
            });
        });
    </script>
</body>
</html>