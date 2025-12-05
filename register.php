<?php

require_once 'config/config.php';
require_once 'includes/session.php';

redirect_if_logged_in();

$error = '';
$success = '';
$show_verification_notice = false;
$registered_email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = clean_input($_POST['first_name']);
    $last_name = clean_input($_POST['last_name']);
    $email = clean_input($_POST['email']);
    $contact_number = clean_input($_POST['contact_number'] ?? '');
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $terms = isset($_POST['terms']);
    $privacy_consent = isset($_POST['privacy_consent']) ? 1 : 0;

    if (empty($first_name) || empty($last_name) || empty($email) || empty($password)) {
        $error = 'Please fill in all required fields.';
    } elseif (!$terms) {
        $error = 'You must accept the terms and conditions.';
    } elseif (!$privacy_consent) {
        $error = 'You must agree to the Data Privacy Policy.';
    } elseif (!validate_email($email)) {
        $error = 'Please enter a valid email address.';
    } elseif (!empty($contact_number) && !validate_phone_number($contact_number)) {
        $error = 'Please enter a valid Philippine phone number (e.g., 09XX-XXX-XXXX).';
    } else {
        //check password strength
        $password_errors = validate_password_strength($password);
        if (!empty($password_errors)) {
            $error = implode('<br>', $password_errors);
        } elseif ($password !== $confirm_password) {
            $error = 'Passwords do not match.';
        } else {
            //check if email already exists
            $check_stmt = mysqli_prepare($conn, "SELECT user_id FROM users WHERE email = ?");
            mysqli_stmt_bind_param($check_stmt, "s", $email);
            mysqli_stmt_execute($check_stmt);
            
            if (mysqli_num_rows(mysqli_stmt_get_result($check_stmt)) > 0) {
                $error = 'This email is already registered.';
            } else {
                //hash password
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                
                //generate verification token
                $verification_token = bin2hex(random_bytes(32));
                $token_expiry = date('Y-m-d H:i:s', strtotime('+24 hours'));

                $stmt = mysqli_prepare($conn, "INSERT INTO users (email, password_hash, role, is_active, email_verified, privacy_consent, privacy_consent_date, email_verification_token, token_expiry) VALUES (?, ?, 'alumni', 1, 0, 1, NOW(), ?, ?)");
                mysqli_stmt_bind_param($stmt, "ssss", $email, $password_hash, $verification_token, $token_expiry);
                
                if (mysqli_stmt_execute($stmt)) {
                    $user_id = mysqli_insert_id($conn);
                    
                    $profile_stmt = mysqli_prepare($conn, "INSERT INTO alumni_profiles (user_id, first_name, last_name, contact_number, profile_picture) VALUES (?, ?, ?, ?, 'default-avatar.png')");
                    mysqli_stmt_bind_param($profile_stmt, "isss", $user_id, $first_name, $last_name, $contact_number);
                    mysqli_stmt_execute($profile_stmt);
                
                    require_once 'config/email_config.php';
                    $full_name = $first_name . ' ' . $last_name;
                    $verification_link = 'http://' . $_SERVER['HTTP_HOST'] . '/tesda-alumni-tracker/verify_email.php?token=' . $verification_token;
                    $email_body = get_verification_email($full_name, $verification_link);
                    $email_sent = send_email($email, $full_name, 'Verify Your Email - TESDA Alumni Tracker', $email_body);
                    
                    log_security_event($conn, $user_id, 'Registration', 'New alumni account registered - pending email verification');
                    $show_verification_notice = true;
                    $registered_email = $email;
                    
                    if (!$email_sent) {
                        $error = 'Registration successful, but verification email could not be sent. Please contact support.';
                    }
                } else {
                    $error = 'Registration failed. Please try again.';
                }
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
    <title>Register - TESDA Alumni Tracker</title>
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
        padding: 50px 0;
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
    
    .register-card {
        border-radius: 20px;
        box-shadow: 0 15px 50px rgba(0,0,0,0.4);
        background: white;
        position: relative;
        z-index: 1;
        overflow: hidden;
    }
    
    .register-header {
        background: var(--tesda-blue);
        color: white;
        padding: 2.5rem 2rem;
        text-align: center;
    }
    
    .tesda-logo {
        max-width: 90px;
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
    
    .password-requirements {
        font-size: 0.875rem;
    }
    
    .password-strength {
        height: 5px;
        border-radius: 3px;
        margin-top: 8px;
        background: #e0e0e0;
        overflow: hidden;
    }
    
    .password-strength-bar {
        height: 100%;
        transition: all 0.3s;
        width: 0%;
    }
    
    .strength-weak { background: #dc3545; width: 33%; }
    .strength-medium { background: #fdb913; width: 66%; }
    .strength-strong { background: #198754; width: 100%; }
    
    .email-info {
        background: #e7f3ff;
        border-left: 4px solid var(--tesda-blue);
        padding: 10px 15px;
        margin-bottom: 20px;
        border-radius: 4px;
    }
    
    .verification-notice {
        background: #d1ecf1;
        border: 2px solid #0c5460;
        border-radius: 10px;
        padding: 30px;
        text-align: center;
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
            <div class="col-md-8">
                <div class="card register-card">
                    <div class="register-header">
                        <img src="assets/images/tesda-logo.png" alt="TESDA Logo" class="tesda-logo">
                        <h3 class="mb-2">TESDA Alumni Tracker</h3>
                        <p class="mb-0">Provincial Office - Baler, Aurora</p>
                    </div>
                    <div class="tesda-accent"></div>
                    
                    <div class="card-body p-4">
                        <?php if ($show_verification_notice): ?>
                            <div class="verification-notice">
                                <div class="mb-3">
                                    <i class="bi bi-envelope-check-fill" style="font-size: 4rem; color: var(--tesda-blue);"></i>
                                </div>
                                <h4 style="color: var(--tesda-navy);">Registration Successful!</h4>
                                <p class="lead">Please check your email to verify your account.</p>
                                
                                <div class="alert alert-info mt-3">
                                    <i class="bi bi-info-circle-fill"></i>
                                    A verification email has been sent to:<br>
                                    <strong><?php echo htmlspecialchars($registered_email); ?></strong>
                                </div>
                                
                                <p class="mt-3">
                                    <i class="bi bi-clock"></i> The verification link will expire in <strong>24 hours</strong>.
                                </p>
                                
                                <div class="mt-4">
                                    <p class="mb-2">Didn't receive the email?</p>
                                    <a href="resend_verification.php?email=<?php echo urlencode($registered_email); ?>" class="btn btn-outline-primary">
                                        <i class="bi bi-arrow-clockwise"></i> Resend Verification Email
                                    </a>
                                </div>
                                
                                <hr class="my-4">
                                
                                <p class="text-muted small">
                                    <i class="bi bi-shield-check"></i> 
                                    Check your spam/junk folder if you don't see the email in your inbox.
                                </p>
                            </div>
                        <?php else: ?>
                            <h4 class="text-center mb-4" style="color: var(--tesda-navy);">Alumni Registration</h4>
                            
                            <div class="email-info">
                                <i class="bi bi-info-circle-fill text-primary"></i>
                                <strong>Email Verification Required:</strong> You will need to verify your email address before you can login.
                            </div>
                            
                            <?php if ($error): ?>
                                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                    <i class="bi bi-exclamation-triangle-fill"></i> <?php echo $error; ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>
                            
                            <form method="POST" action="" id="registerForm">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="first_name" class="form-label">First Name <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                                            <input type="text" class="form-control" id="first_name" name="first_name" 
                                                   placeholder="Juan" required
                                                   value="<?php echo isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : ''; ?>">
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label for="last_name" class="form-label">Last Name <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                                            <input type="text" class="form-control" id="last_name" name="last_name" 
                                                   placeholder="Dela Cruz" required
                                                   value="<?php echo isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : ''; ?>">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               placeholder="juan.delacruz@example.com" required
                                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                                    </div>
                                    <small class="text-muted">A verification link will be sent to this email</small>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="contact_number" class="form-label">Contact Number</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-telephone"></i></span>
                                        <input type="tel" class="form-control" id="contact_number" name="contact_number" 
                                               placeholder="09XX-XXX-XXXX"
                                               value="<?php echo isset($_POST['contact_number']) ? htmlspecialchars($_POST['contact_number']) : ''; ?>">
                                    </div>
                                    <small class="text-muted">Format: 09XX-XXX-XXXX</small>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                                        <div class="password-wrapper">
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                                <input type="password" class="form-control" id="password" name="password" 
                                                       placeholder="Create a strong password" required>
                                            </div>
                                            <i class="bi bi-eye password-toggle" id="togglePassword"></i>
                                        </div>
                                        <div class="password-strength">
                                            <div class="password-strength-bar" id="strengthBar"></div>
                                        </div>
                                        <div class="password-requirements text-muted mt-1">
                                            <i class="bi bi-info-circle"></i> 
                                            <small>
                                                Requirements: 8+ characters, 1 uppercase, 1 lowercase, 1 number
                                            </small>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label for="confirm_password" class="form-label">Confirm Password <span class="text-danger">*</span></label>
                                        <div class="password-wrapper">
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                                       placeholder="Re-enter your password" required>
                                            </div>
                                            <i class="bi bi-eye password-toggle" id="toggleConfirmPassword"></i>
                                        </div>
                                        <div id="passwordMatchMessage" style="font-size: 0.85rem; margin-top: 5px;"></div>
                                    </div>
                                </div>
                                
                                <div class="mb-3 form-check">
                                    <input type="checkbox" class="form-check-input" id="terms" name="terms" required>
                                    <label class="form-check-label" for="terms">
                                        I agree to the <a href="#" data-bs-toggle="modal" data-bs-target="#termsModal" style="color: var(--tesda-blue);">Terms and Conditions</a> 
                                    </label>
                                </div>
                                
                                <div class="mb-3 form-check">
                                    <input type="checkbox" class="form-check-input" id="privacy_consent" name="privacy_consent" required>
                                    <label class="form-check-label" for="privacy_consent">
                                        I consent to the collection and processing of my personal data as described in the 
                                        <a href="#" data-bs-toggle="modal" data-bs-target="#privacyModal" style="color: var(--tesda-blue);">Data Privacy Policy</a>
                                    </label>
                                </div>
                                
                                <button type="submit" class="btn btn-primary w-100 py-2 mb-3">
                                    <i class="bi bi-person-plus"></i> Register
                                </button>
                            </form>
                            
                            <hr>
                            
                            <div class="text-center">
                                <p class="mb-2">Already have an account?</p>
                                <a href="login.php" class="btn btn-outline-primary">
                                    <i class="bi bi-box-arrow-in-right"></i> Login Here
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="modal fade" id="termsModal" tabindex="-1" aria-labelledby="termsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="termsModalLabel">Terms and Conditions</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <h6>1. Acceptance of Terms</h6>
                    <p>By registering and using the TESDA Alumni Tracker System, you agree to comply with and be bound by these Terms and Conditions.</p>
                    
                    <h6>2. User Account</h6>
                    <p>You are responsible for maintaining the confidentiality of your account credentials. You agree to accept responsibility for all activities that occur under your account.</p>
                    
                    <h6>3. Accurate Information</h6>
                    <p>You agree to provide accurate, current, and complete information during registration and to update such information to keep it accurate, current, and complete.</p>
                    
                    <h6>4. Acceptable Use</h6>
                    <p>You agree to use the system only for lawful purposes and in accordance with these Terms. You agree not to:</p>
                    <ul>
                        <li>Use the system in any way that violates any applicable laws or regulations</li>
                        <li>Transmit any malicious code or interfere with the system's operation</li>
                        <li>Attempt unauthorized access to any part of the system</li>
                        <li>Misrepresent your identity or affiliation</li>
                    </ul>
                    
                    <h6>5. Intellectual Property</h6>
                    <p>All content, features, and functionality of the TESDA Alumni Tracker System are owned by TESDA and are protected by copyright and other intellectual property laws.</p>
                    
                    <h6>6. Termination</h6>
                    <p>TESDA reserves the right to terminate or suspend your account at any time, without prior notice, for conduct that violates these Terms or is harmful to other users or the system.</p>
                    
                    <h6>7. Changes to Terms</h6>
                    <p>TESDA reserves the right to modify these Terms at any time. Continued use of the system after changes constitutes acceptance of the modified Terms.</p>
                    
                    <h6>8. Contact Information</h6>
                    <p>For questions about these Terms, please contact TESDA Aurora Provincial Office.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    <div class="modal fade" id="alertModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header" id="alertModalHeader">
                    <h5 class="modal-title" id="alertModalTitle"><i class="bi bi-exclamation-circle"></i> Validation Error</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p id="alertModalMessage"></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">OK</button>
                </div>
            </div>
        </div>
    </div>
    <div class="modal fade" id="privacyModal" tabindex="-1" aria-labelledby="privacyModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="privacyModalLabel">Data Privacy Policy</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>In compliance with <strong>Republic Act No. 10173 (Data Privacy Act of 2012)</strong>, TESDA Aurora Provincial Office is committed to protecting your personal data.</p>
                    
                    <h6>1. Information We Collect</h6>
                    <p>We collect the following personal information:</p>
                    <ul>
                        <li>Personal Information: Name, date of birth, gender, contact details</li>
                        <li>Address Information: Current and permanent address</li>
                        <li>Educational Background: TESDA courses completed, certificates earned</li>
                        <li>Employment Information: Current employment status and details (optional)</li>
                        <li>Account Information: Email address and encrypted password</li>
                    </ul>
                    
                    <h6>2. How We Use Your Information</h6>
                    <p>Your personal data is used for the following purposes:</p>
                    <ul>
                        <li>Alumni tracking and employment monitoring</li>
                        <li>Statistical analysis for program improvement</li>
                        <li>Communication regarding TESDA programs and opportunities</li>
                        <li>Verification of alumni status and credentials</li>
                        <li>Compliance with government reporting requirements</li>
                    </ul>
                    
                    <h6>3. Data Sharing and Disclosure</h6>
                    <p>Your personal information will only be shared with:</p>
                    <ul>
                        <li>TESDA Central Office and Regional Offices for official purposes</li>
                        <li>Government agencies when required by law</li>
                        <li>Authorized third parties with your explicit consent</li>
                    </ul>
                    <p>We will never sell your personal information to third parties.</p>
                    
                    <h6>4. Your Rights</h6>
                    <p>As a data subject, you have the right to:</p>
                    <ul>
                        <li>Access your personal data</li>
                        <li>Correct inaccurate or incomplete information</li>
                        <li>Object to the processing of your data</li>
                        <li>Request erasure or blocking of your data (subject to legal requirements)</li>
                        <li>Data portability</li>
                        <li>Lodge a complaint with the National Privacy Commission</li>
                    </ul>
                    
                    <h6>5. Data Security</h6>
                    <p>We implement appropriate technical and organizational measures to protect your personal data against unauthorized access, alteration, disclosure, or destruction.</p>
                    
                    <h6>6. Data Retention</h6>
                    <p>Your information will be retained as required by law and TESDA policies. When no longer needed, data will be securely deleted or anonymized.</p>
                    
                    <h6>7. Cookies and Tracking</h6>
                    <p>Our system uses session cookies to maintain your login state. We do not use tracking cookies for advertising purposes.</p>
                    
                    <h6>8. Changes to This Policy</h6>
                    <p>We may update this Privacy Policy from time to time. We will notify you of any changes by posting the new policy on this page.</p>
                    
                    <h6>9. Contact Us</h6>
                    <p>For questions about this Privacy Policy or to exercise your data rights, please contact:</p>
                    <p><strong>TESDA Aurora Provincial Office</strong><br>
                    Baler, Aurora<br>
                    Email: tesda.aurora@gmail.com<br>
                    
                    <p class="mt-3"><em>By registering, you consent to the collection and processing of your personal data as described in this Privacy Policy.</em></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const togglePassword = document.getElementById('togglePassword');
        const passwordField = document.getElementById('password');
        
        togglePassword.addEventListener('click', function() {
            const type = passwordField.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordField.setAttribute('type', type);
            this.classList.toggle('bi-eye');
            this.classList.toggle('bi-eye-slash');
        });
        const toggleConfirmPassword = document.getElementById('toggleConfirmPassword');
        const confirmPasswordField = document.getElementById('confirm_password');
        
        toggleConfirmPassword.addEventListener('click', function() {
            const type = confirmPasswordField.getAttribute('type') === 'password' ? 'text' : 'password';
            confirmPasswordField.setAttribute('type', type);
            this.classList.toggle('bi-eye');
            this.classList.toggle('bi-eye-slash');
        });

        passwordField.addEventListener('input', function() {
            const password = this.value;
            const strengthBar = document.getElementById('strengthBar');
            
            let strength = 0;
            if (password.length >= 8) strength++;
            if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength++;
            if (password.match(/[0-9]/)) strength++;
            if (password.match(/[^a-zA-Z0-9]/)) strength++;
            
            strengthBar.className = 'password-strength-bar';
            if (strength === 0 || strength === 1) {
                strengthBar.classList.add('strength-weak');
            } else if (strength === 2 || strength === 3) {
                strengthBar.classList.add('strength-medium');
            } else {
                strengthBar.classList.add('strength-strong');
            }
        });

        confirmPasswordField.addEventListener('input', function() {
            const password = passwordField.value;
            const confirmPassword = this.value;
            const messageDiv = document.getElementById('passwordMatchMessage');
            
            if (confirmPassword.length > 0) {
                if (password === confirmPassword) {
                    messageDiv.innerHTML = '<i class="bi bi-check-circle text-success"></i> <span class="text-success">Passwords match</span>';
                } else {
                    messageDiv.innerHTML = '<i class="bi bi-x-circle text-danger"></i> <span class="text-danger">Passwords do not match</span>';
                }
            } else {
                messageDiv.innerHTML = '';
            }
        });
        function showAlertModal(title, message, type) {
            document.getElementById('alertModalTitle').innerHTML = '<i class="bi bi-exclamation-circle"></i> ' + title;
            document.getElementById('alertModalMessage').textContent = message;
            document.getElementById('alertModalHeader').className = 'modal-header bg-' + type + ' text-white';
            const modal = new bootstrap.Modal(document.getElementById('alertModal'));
            modal.show();
        }

        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = passwordField.value;
            const confirmPassword = confirmPasswordField.value;

            if (password !== confirmPassword) {
                e.preventDefault();
                showAlertModal('Password Mismatch', 'Passwords do not match!', 'danger');
                return false;
            }

            if (password.length < 8) {
                e.preventDefault();
                showAlertModal('Password Too Short', 'Password must be at least 8 characters long!', 'warning');
                return false;
            }
        });
    </script>
</body>
</html>