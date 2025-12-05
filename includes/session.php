<?php
//handles session usage
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); 
ini_set('session.cookie_samesite', 'Strict');
ini_set('session.cookie_lifetime', 0); //auto log out pag nag close
ini_set('session.gc_maxlifetime', 1800); 

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_lifetime' => 0, 
        'gc_maxlifetime' => 1800, //30 mins limit auto logout pag walang activity
        'cookie_httponly' => true,
        'cookie_samesite' => 'Strict'
    ]);
}

require_once __DIR__ . '/security.php';

check_session_timeout();

set_security_headers();

// Check if user is logged in

function is_logged_in() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}


function has_role($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

function require_login() {
    if (!is_logged_in()) {
        header('Location: /tesda-alumni-tracker/login.php');
        exit();
    }
}

function require_role($required_role) {
    require_login();
    
    if (!has_role($required_role)) {
        header('Location: /tesda-alumni-tracker/unauthorized.php');
        exit();
    }
}

function redirect_if_logged_in() {
    if (is_logged_in()) {
        switch ($_SESSION['role']) {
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
}

function logout_user() {
    global $conn;
    if (isset($_SESSION['user_id'])) {
        $user_id = $_SESSION['user_id'];
        $stmt = mysqli_prepare($conn, "DELETE FROM remember_tokens WHERE user_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);
    }

    if (isset($_COOKIE['remember_me'])) {
        setcookie('remember_me', '', time() - 3600, '/');
    }

    session_unset();
    session_destroy();
    header('Location: /tesda-alumni-tracker/login.php');
    exit();
}


function set_user_session($user_id, $email, $role) {
    session_regenerate_id(true);
    
    $_SESSION['user_id'] = $user_id;
    $_SESSION['email'] = $email;
    $_SESSION['role'] = $role;
    $_SESSION['login_time'] = time();
    $_SESSION['last_activity'] = time();
    $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'];
}


function get_user_id() {
    return $_SESSION['user_id'] ?? null;
}

function get_user_role() {
    return $_SESSION['role'] ?? null;
}

function clean_input($data) {
    if (is_array($data)) {
        return array_map('clean_input', $data);
    }
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

function verify_session_integrity() {
    if (isset($_SESSION['ip_address'])) {
        if ($_SESSION['ip_address'] !== $_SERVER['REMOTE_ADDR']) {
            logout_user();
        }
    }
}
if (is_logged_in()) {
    verify_session_integrity();
} else {
    check_remember_me_cookie();
}

function check_remember_me_cookie() {
    if (isset($_COOKIE['remember_me'])) {
        global $conn;

        $cookie_parts = explode(':', $_COOKIE['remember_me'], 2);
        if (count($cookie_parts) !== 2) {
            setcookie('remember_me', '', time() - 3600, '/');
            return;
        }

        list($user_id, $token) = $cookie_parts;

        $stmt = mysqli_prepare($conn, "SELECT user_id, email, role, is_active FROM users WHERE user_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);

        if ($user && $user['is_active'] == 1) {
            $stmt_tokens = mysqli_prepare($conn, "SELECT token_hash FROM remember_tokens WHERE user_id = ? AND expires_at > NOW()");
            mysqli_stmt_bind_param($stmt_tokens, "i", $user_id);
            mysqli_stmt_execute($stmt_tokens);
            $tokens_result = mysqli_stmt_get_result($stmt_tokens);

            $token_valid = false;
            while ($token_row = mysqli_fetch_assoc($tokens_result)) {
                if (password_verify($token, $token_row['token_hash'])) {
                    $token_valid = true;
                    break;
                }
            }

            if ($token_valid) {
                if ($user['role'] === 'alumni') {

                    set_user_session($user['user_id'], $user['email'], $user['role']);

                    //clean up expired tokens
                    $cleanup_stmt = mysqli_prepare($conn, "DELETE FROM remember_tokens WHERE user_id = ? AND expires_at <= NOW()");
                    mysqli_stmt_bind_param($cleanup_stmt, "i", $user_id);
                    mysqli_stmt_execute($cleanup_stmt);
                } else {
                    //admin or superadmin - remember me di gagana
                    setcookie('remember_me', '', time() - 3600, '/');
                    $delete_stmt = mysqli_prepare($conn, "DELETE FROM remember_tokens WHERE user_id = ?");
                    mysqli_stmt_bind_param($delete_stmt, "i", $user_id);
                    mysqli_stmt_execute($delete_stmt);
                }
            } else {
                //delete cookies every logout
                setcookie('remember_me', '', time() - 3600, '/');
                $delete_stmt = mysqli_prepare($conn, "DELETE FROM remember_tokens WHERE user_id = ?");
                mysqli_stmt_bind_param($delete_stmt, "i", $user_id);
                mysqli_stmt_execute($delete_stmt);
            }
        } else {
            setcookie('remember_me', '', time() - 3600, '/');
        }
    }
}
?>