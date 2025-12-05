<?php
//security enhancement
function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}


 //validate password strength
 //requirements: At least 8 characters, 1 uppercase, 1 lowercase, 1 number

function validate_password_strength($password) {
    $errors = [];
    
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long';
    }
    
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = 'Password must contain at least one uppercase letter';
    }
    
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = 'Password must contain at least one lowercase letter';
    }
    
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = 'Password must contain at least one number';
    }
    
    return $errors;
}


function sanitize_filename($filename) {
    $filename = preg_replace('/[^A-Za-z0-9_\-\.]/', '_', $filename);
    $filename = preg_replace('/\.+/', '.', $filename);
    
    return $filename;
}

function validate_file_upload($file, $allowed_types = [], $max_size = 5242880) {
    $errors = [];
    
    if (!isset($file['error']) || is_array($file['error'])) {
        $errors[] = 'Invalid file upload';
        return $errors;
    }
    
    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_NO_FILE:
            $errors[] = 'No file was uploaded';
            return $errors;
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            $errors[] = 'File size exceeds limit';
            return $errors;
        default:
            $errors[] = 'Unknown upload error';
            return $errors;
    }
    
    if ($file['size'] > $max_size) {
        $errors[] = 'File size exceeds ' . ($max_size / 1024 / 1024) . 'MB limit';
    }
    
    if (!empty($allowed_types)) {
        $file_info = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($file_info, $file['tmp_name']);
        finfo_close($file_info);
        
        if (!in_array($mime_type, $allowed_types)) {
            $errors[] = 'Invalid file type. Allowed types: ' . implode(', ', $allowed_types);
        }
    }
    
    return $errors;
}
//csrf token
function generate_csrf_token() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}


function verify_csrf_token($token) {
    if (!isset($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

//rate limiting
function check_rate_limit($action, $max_attempts = 5, $time_window = 300) {
    $ip = $_SERVER['REMOTE_ADDR'];
    $key = $action . '_' . $ip;
    
    if (!isset($_SESSION['rate_limit'])) {
        $_SESSION['rate_limit'] = [];
    }
    
    $current_time = time();
    if (isset($_SESSION['rate_limit'][$key])) {
        $_SESSION['rate_limit'][$key] = array_filter(
            $_SESSION['rate_limit'][$key],
            function($timestamp) use ($current_time, $time_window) {
                return ($current_time - $timestamp) < $time_window;
            }
        );
    } else {
        $_SESSION['rate_limit'][$key] = [];
    }

    if (count($_SESSION['rate_limit'][$key]) >= $max_attempts) {
        return false;
    }

    $_SESSION['rate_limit'][$key][] = $current_time;
    
    return true;
}

function log_security_event($conn, $user_id, $event_type, $description) {
    $stmt = mysqli_prepare($conn, "INSERT INTO audit_logs (user_id, action, description, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)");
    $ip = $_SERVER['REMOTE_ADDR'];
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    mysqli_stmt_bind_param($stmt, "issss", $user_id, $event_type, $description, $ip, $user_agent);
    mysqli_stmt_execute($stmt);
}

//validate number ph format
function validate_phone_number($phone) {
    $phone = preg_replace('/[\s\-]/', '', $phone);
    if (preg_match('/^(09|\+639)\d{9}$/', $phone)) {
        return true;
    }
    
    return false;
}

function escape_html($text) {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function validate_date($date, $format = 'Y-m-d') {
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
}

function check_session_timeout($timeout = 1800) {
    if (isset($_SESSION['last_activity'])) {
        if ((time() - $_SESSION['last_activity']) > $timeout) {
            session_unset();
            session_destroy();
            header('Location: /tesda-alumni-tracker/login.php?timeout=1');
            exit();
        }
    }
    $_SESSION['last_activity'] = time();
}

//prevent clickjacking

function set_security_headers() {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}
?>