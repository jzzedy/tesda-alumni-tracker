<?php

require_once '../config/config.php';
require_once '../includes/session.php';

require_role('superadmin');

$current_page = 'admins';
$page_title = 'Manage Users';

$success = '';
$error = '';
$active_tab = isset($_GET['tab']) ? clean_input($_GET['tab']) : 'admins';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $superadmin_id = get_user_id();

        if ($_POST['action'] === 'create_alumni') {
            $email = clean_input($_POST['email']);
            $password = $_POST['password'];
            $confirm_password = $_POST['confirm_password'];
            $first_name = clean_input($_POST['first_name']);
            $last_name = clean_input($_POST['last_name']);

            if (empty($email) || empty($password) || empty($first_name) || empty($last_name)) {
                $error = 'All fields are required.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Invalid email format.';
            } elseif (strlen($password) < 8) {
                $error = 'Password must be at least 8 characters.';
            } elseif ($password !== $confirm_password) {
                $error = 'Passwords do not match.';
            } else {
                $check = mysqli_prepare($conn, "SELECT user_id FROM users WHERE email = ?");
                mysqli_stmt_bind_param($check, "s", $email);
                mysqli_stmt_execute($check);

                if (mysqli_num_rows(mysqli_stmt_get_result($check)) > 0) {
                    $error = 'This email is already registered.';
                } else {
                    $password_hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = mysqli_prepare($conn, "INSERT INTO users (email, password_hash, role, is_active, email_verified) VALUES (?, ?, 'alumni', 1, 1)");
                    mysqli_stmt_bind_param($stmt, "ss", $email, $password_hash);

                    if (mysqli_stmt_execute($stmt)) {
                        $new_user_id = mysqli_insert_id($conn);
                        $profile_stmt = mysqli_prepare($conn, "INSERT INTO alumni_profiles (user_id, first_name, last_name) VALUES (?, ?, ?)");
                        mysqli_stmt_bind_param($profile_stmt, "iss", $new_user_id, $first_name, $last_name);
                        mysqli_stmt_execute($profile_stmt);

                        $success = 'Alumni account created successfully!';
                        $log = mysqli_prepare($conn, "INSERT INTO audit_logs (user_id, action, description) VALUES (?, 'Create Alumni', ?)");
                        $log_desc = "Created alumni account: $email ($first_name $last_name)";
                        mysqli_stmt_bind_param($log, "is", $superadmin_id, $log_desc);
                        mysqli_stmt_execute($log);

                        $active_tab = 'alumni';
                    } else {
                        $error = 'Failed to create alumni account.';
                    }
                }
            }

        } elseif ($_POST['action'] === 'create_admin') {
            $email = clean_input($_POST['email']);
            $password = $_POST['password'];
            $confirm_password = $_POST['confirm_password'];
            
            if (empty($email) || empty($password)) {
                $error = 'Email and password are required.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Invalid email format.';
            } elseif (strlen($password) < 8) {
                $error = 'Password must be at least 8 characters.';
            } elseif ($password !== $confirm_password) {
                $error = 'Passwords do not match.';
            } else {
                $check = mysqli_prepare($conn, "SELECT user_id FROM users WHERE email = ?");
                mysqli_stmt_bind_param($check, "s", $email);
                mysqli_stmt_execute($check);
                
                if (mysqli_num_rows(mysqli_stmt_get_result($check)) > 0) {
                    $error = 'This email is already registered.';
                } else {
                    // Create admin account
                    $password_hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = mysqli_prepare($conn, "INSERT INTO users (email, password_hash, role, is_active, email_verified) VALUES (?, ?, 'admin', 1, 1)");
                    mysqli_stmt_bind_param($stmt, "ss", $email, $password_hash);
                    
                    if (mysqli_stmt_execute($stmt)) {
                        $success = 'Admin account created successfully!';
                        
                        // Log action
                        $log = mysqli_prepare($conn, "INSERT INTO audit_logs (user_id, action, description) VALUES (?, 'Create Admin', ?)");
                        $log_desc = "Created admin account: $email";
                        mysqli_stmt_bind_param($log, "is", $superadmin_id, $log_desc);
                        mysqli_stmt_execute($log);
                    } else {
                        $error = 'Failed to create admin account.';
                    }
                }
            }
            
        } elseif ($_POST['action'] === 'toggle_status') {
            $user_id = intval($_POST['user_id']);
            $new_status = intval($_POST['new_status']);
            
            if ($user_id == $superadmin_id) {
                $error = 'You cannot disable your own account.';
            } else {
                $stmt = mysqli_prepare($conn, "UPDATE users SET is_active = ? WHERE user_id = ? AND role IN ('admin', 'superadmin')");
                mysqli_stmt_bind_param($stmt, "ii", $new_status, $user_id);
                
                if (mysqli_stmt_execute($stmt)) {
                    $success = 'Account status updated successfully!';
                    
                    $action_desc = $new_status ? 'Activated admin account' : 'Deactivated admin account';
                    $log = mysqli_prepare($conn, "INSERT INTO audit_logs (user_id, action, description) VALUES (?, 'Account Status', ?)");
                    mysqli_stmt_bind_param($log, "is", $superadmin_id, $action_desc);
                    mysqli_stmt_execute($log);
                } else {
                    $error = 'Failed to update account status.';
                }
            }
            
        } elseif ($_POST['action'] === 'delete_admin') {
            $user_id = intval($_POST['user_id']);
            
            if ($user_id == $superadmin_id) {
                $error = 'You cannot delete your own account.';
            } else {
                $get_email = mysqli_prepare($conn, "SELECT email FROM users WHERE user_id = ?");
                mysqli_stmt_bind_param($get_email, "i", $user_id);
                mysqli_stmt_execute($get_email);
                $email_result = mysqli_fetch_assoc(mysqli_stmt_get_result($get_email));
                
                $stmt = mysqli_prepare($conn, "DELETE FROM users WHERE user_id = ? AND role = 'admin'");
                mysqli_stmt_bind_param($stmt, "i", $user_id);
                
                if (mysqli_stmt_execute($stmt)) {
                    $success = 'Admin account deleted successfully!';

                    $log = mysqli_prepare($conn, "INSERT INTO audit_logs (user_id, action, description) VALUES (?, 'Delete Admin', ?)");
                    $log_desc = "Deleted admin account: " . $email_result['email'];
                    mysqli_stmt_bind_param($log, "is", $superadmin_id, $log_desc);
                    mysqli_stmt_execute($log);
                } else {
                    $error = 'Failed to delete admin account.';
                }
            }

        } elseif ($_POST['action'] === 'delete_alumni') {
            $user_id = intval($_POST['user_id']);

            $get_email = mysqli_prepare($conn, "SELECT email FROM users WHERE user_id = ?");
            mysqli_stmt_bind_param($get_email, "i", $user_id);
            mysqli_stmt_execute($get_email);
            $email_result = mysqli_fetch_assoc(mysqli_stmt_get_result($get_email));
            $stmt = mysqli_prepare($conn, "UPDATE users SET deleted_at = NOW() WHERE user_id = ? AND role = 'alumni'");
            mysqli_stmt_bind_param($stmt, "i", $user_id);

            if (mysqli_stmt_execute($stmt)) {
                $success = 'Alumni account moved to recycle bin!';

                $log = mysqli_prepare($conn, "INSERT INTO audit_logs (user_id, action, description) VALUES (?, 'Delete Alumni', ?)");
                $log_desc = "Deleted alumni account: " . $email_result['email'];
                mysqli_stmt_bind_param($log, "is", $superadmin_id, $log_desc);
                mysqli_stmt_execute($log);
            } else {
                $error = 'Failed to delete alumni account.';
            }
        }
    }
}

$admins_query = mysqli_query($conn, "
    SELECT user_id, email, is_active, created_at, last_login, role
    FROM users
    WHERE role IN ('admin', 'superadmin')
    AND deleted_at IS NULL
    ORDER BY role DESC, created_at DESC
");

//get all alumni accounts (exclude deleted)
$alumni_query = mysqli_query($conn, "
    SELECT u.user_id, u.email, u.is_active, u.created_at, u.last_login,
           ap.first_name, ap.last_name, ap.course_completed
    FROM users u
    LEFT JOIN alumni_profiles ap ON u.user_id = ap.user_id
    WHERE u.role = 'alumni'
    AND u.deleted_at IS NULL
    ORDER BY u.created_at DESC
");

include 'includes/header.php';
?>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle-fill"></i> <?php echo $success; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle-fill"></i> <?php echo $error; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Tab Navigation -->
<ul class="nav nav-tabs mb-4" role="tablist">
    <li class="nav-item" role="presentation">
        <a class="nav-link <?php echo $active_tab === 'admins' ? 'active' : ''; ?>"
           href="?tab=admins" role="tab">
            <i class="bi bi-shield-check"></i> Administrators
        </a>
    </li>
    <li class="nav-item" role="presentation">
        <a class="nav-link <?php echo $active_tab === 'alumni' ? 'active' : ''; ?>"
           href="?tab=alumni" role="tab">
            <i class="bi bi-mortarboard"></i> Alumni
        </a>
    </li>
</ul>

<div class="row mb-4">
    <div class="col-12">
        <?php if ($active_tab === 'admins'): ?>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createAdminModal">
                <i class="bi bi-plus-circle"></i> <span class="d-none d-sm-inline">Create New Admin</span><span class="d-sm-none">Create</span>
            </button>
        <?php else: ?>
            <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#createAlumniModal">
                <i class="bi bi-person-plus"></i> <span class="d-none d-sm-inline">Create New Alumni</span><span class="d-sm-none">Create</span>
            </button>
        <?php endif; ?>
    </div>
</div>

<?php if ($active_tab === 'admins'): ?>
<div class="card d-none d-lg-block">
    <div class="card-header bg-white">
        <h5 class="mb-0">
            <i class="bi bi-shield-check"></i> Administrator Accounts
            <span class="badge bg-primary"><?php echo mysqli_num_rows($admins_query); ?></span>
        </h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Last Login</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    mysqli_data_seek($admins_query, 0);
                    while ($admin = mysqli_fetch_assoc($admins_query)): 
                    ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($admin['email']); ?></strong>
                                <?php if ($admin['user_id'] == get_user_id()): ?>
                                    <span class="badge bg-warning text-dark">You</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($admin['role'] === 'superadmin'): ?>
                                    <span class="badge bg-danger">Superadmin</span>
                                <?php else: ?>
                                    <span class="badge bg-success">Admin</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($admin['is_active']): ?>
                                    <span class="badge bg-success">Active</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($admin['created_at'])); ?></td>
                            <td>
                                <?php 
                                if ($admin['last_login']) {
                                    echo date('M d, Y h:i A', strtotime($admin['last_login']));
                                } else {
                                    echo '<span class="text-muted">Never</span>';
                                }
                                ?>
                            </td>
                            <td>
                                <?php if ($admin['role'] === 'admin'): ?>
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-<?php echo $admin['is_active'] ? 'warning' : 'success'; ?>"
                                                onclick="showAdminToggleModal(<?php echo $admin['user_id']; ?>, '<?php echo htmlspecialchars(addslashes($admin['email'])); ?>', <?php echo $admin['is_active'] ? 0 : 1; ?>, '<?php echo $admin['is_active'] ? 'Deactivate' : 'Activate'; ?>')">
                                            <i class="bi bi-<?php echo $admin['is_active'] ? 'x-circle' : 'check-circle'; ?>"></i>
                                        </button>

                                        <button type="button" class="btn btn-outline-danger"
                                                onclick="showAdminDeleteModal(<?php echo $admin['user_id']; ?>, '<?php echo htmlspecialchars(addslashes($admin['email'])); ?>')">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted small">Protected</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<div class="d-lg-none">
    <?php
    mysqli_data_seek($admins_query, 0);
    while ($admin = mysqli_fetch_assoc($admins_query)):
    ?>
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <h6 class="mb-1">
                            <i class="bi bi-person-circle"></i> 
                            <?php echo htmlspecialchars($admin['email']); ?>
                        </h6>
                        <?php if ($admin['user_id'] == get_user_id()): ?>
                            <span class="badge bg-warning text-dark">You</span>
                        <?php endif; ?>
                    </div>
                    <?php if ($admin['is_active']): ?>
                        <span class="badge bg-success">Active</span>
                    <?php else: ?>
                        <span class="badge bg-danger">Inactive</span>
                    <?php endif; ?>
                </div>
                
                <div class="mb-2">
                    <small class="text-muted d-block"><i class="bi bi-shield"></i> Role:</small>
                    <?php if ($admin['role'] === 'superadmin'): ?>
                        <span class="badge bg-danger">Superadmin</span>
                    <?php else: ?>
                        <span class="badge bg-success">Admin</span>
                    <?php endif; ?>
                </div>
                
                <div class="mb-2">
                    <small class="text-muted d-block"><i class="bi bi-calendar"></i> Created:</small>
                    <strong><?php echo date('M d, Y', strtotime($admin['created_at'])); ?></strong>
                </div>
                
                <div class="mb-3">
                    <small class="text-muted d-block"><i class="bi bi-clock"></i> Last Login:</small>
                    <strong>
                        <?php 
                        if ($admin['last_login']) {
                            echo date('M d, Y h:i A', strtotime($admin['last_login']));
                        } else {
                            echo '<span class="text-muted">Never</span>';
                        }
                        ?>
                    </strong>
                </div>
                
                <?php if ($admin['role'] === 'admin'): ?>
                    <div class="d-grid gap-2">
                        <button type="button" class="btn btn-<?php echo $admin['is_active'] ? 'warning' : 'success'; ?> btn-sm w-100"
                                onclick="showAdminToggleModal(<?php echo $admin['user_id']; ?>, '<?php echo htmlspecialchars(addslashes($admin['email'])); ?>', <?php echo $admin['is_active'] ? 0 : 1; ?>, '<?php echo $admin['is_active'] ? 'Deactivate' : 'Activate'; ?>')">
                            <i class="bi bi-<?php echo $admin['is_active'] ? 'x-circle' : 'check-circle'; ?>"></i>
                            <?php echo $admin['is_active'] ? 'Deactivate' : 'Activate'; ?> Account
                        </button>

                        <button type="button" class="btn btn-danger btn-sm w-100"
                                onclick="showAdminDeleteModal(<?php echo $admin['user_id']; ?>, '<?php echo htmlspecialchars(addslashes($admin['email'])); ?>')">
                            <i class="bi bi-trash"></i> Delete Account
                        </button>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info mb-0">
                        <i class="bi bi-shield-lock"></i> This account is protected
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endwhile; ?>
</div>

<?php else: ?>
<div class="card">
    <div class="card-header bg-white">
        <h5 class="mb-0">
            <i class="bi bi-mortarboard"></i> Alumni Accounts
            <span class="badge bg-success"><?php echo mysqli_num_rows($alumni_query); ?></span>
        </h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Course</th>
                        <th>Status</th>
                        <th>Registered</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($alumni = mysqli_fetch_assoc($alumni_query)): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars(trim($alumni['first_name'] . ' ' . $alumni['last_name'])); ?></strong>
                            </td>
                            <td><?php echo htmlspecialchars($alumni['email']); ?></td>
                            <td>
                                <?php echo htmlspecialchars($alumni['course_completed'] ?? 'Not set'); ?>
                            </td>
                            <td>
                                <?php if ($alumni['is_active']): ?>
                                    <span class="badge bg-success">Active</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($alumni['created_at'])); ?></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline-danger"
                                        onclick="showAlumniDeleteModal(<?php echo $alumni['user_id']; ?>, '<?php echo htmlspecialchars(addslashes($alumni['email'])); ?>')">
                                    <i class="bi bi-trash"></i> Delete
                                </button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>
<div class="modal fade" id="createAdminModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-plus-circle"></i> Create New Admin</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="create_admin">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Email Address <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" name="email"
                               placeholder="admin@tesda.gov.ph" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Password <span class="text-danger">*</span></label>
                        <div class="password-wrapper">
                            <input type="password" class="form-control" id="admin_password" name="password"
                                   placeholder="At least 8 characters" required style="padding-right: 40px;">
                            <i class="bi bi-eye password-toggle" data-target="admin_password"></i>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Confirm Password <span class="text-danger">*</span></label>
                        <div class="password-wrapper">
                            <input type="password" class="form-control" id="admin_confirm_password" name="confirm_password" required style="padding-right: 40px;">
                            <i class="bi bi-eye password-toggle" data-target="admin_confirm_password"></i>
                        </div>
                    </div>

                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i>
                        The new admin will be able to manage alumni accounts, send reminders, and generate reports.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-plus-circle"></i> Create Admin
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<div class="modal fade" id="createAlumniModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-person-plus"></i> Create New Alumni Account</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="create_alumni">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">First Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="first_name" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Last Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="last_name" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Email Address <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" name="email"
                               placeholder="alumni@email.com" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Password <span class="text-danger">*</span></label>
                        <div class="password-wrapper">
                            <input type="password" class="form-control" id="alumni_password" name="password"
                                   placeholder="At least 8 characters" required style="padding-right: 40px;">
                            <i class="bi bi-eye password-toggle" data-target="alumni_password"></i>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Confirm Password <span class="text-danger">*</span></label>
                        <div class="password-wrapper">
                            <input type="password" class="form-control" id="alumni_confirm_password" name="confirm_password" required style="padding-right: 40px;">
                            <i class="bi bi-eye password-toggle" data-target="alumni_confirm_password"></i>
                        </div>
                    </div>

                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i>
                        The alumni account will be created with email verification already confirmed. The alumni can login immediately and complete their profile.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-person-plus"></i> Create Alumni
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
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
    color: var(--superadmin-purple);
}
</style>
<div class="modal fade" id="adminToggleModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title"><i class="bi bi-toggle-on"></i> Change Account Status</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to <strong id="toggleAction"></strong> this admin account?</p>
                <p class="mb-0"><strong>Email:</strong> <span id="toggleAdminEmail"></span></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" id="toggleForm" class="d-inline">
                    <input type="hidden" name="action" value="toggle_status">
                    <input type="hidden" name="user_id" id="toggleUserId">
                    <input type="hidden" name="new_status" id="toggleNewStatus">
                    <button type="submit" class="btn btn-warning" id="toggleSubmitBtn">
                        <i class="bi bi-toggle-on"></i> <span id="toggleBtnText">Confirm</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="adminDeleteModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="bi bi-exclamation-triangle"></i> Delete Admin Account</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger">
                    <strong><i class="bi bi-exclamation-triangle-fill"></i> WARNING:</strong> This action cannot be undone!
                </div>
                <p>Are you sure you want to permanently delete this admin account?</p>
                <p class="mb-0"><strong>Email:</strong> <span id="deleteAdminEmail"></span></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" id="adminDeleteForm" class="d-inline">
                    <input type="hidden" name="action" value="delete_admin">
                    <input type="hidden" name="user_id" id="deleteAdminUserId">
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-trash"></i> Yes, Delete Account
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="alumniDeleteModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="bi bi-trash"></i> Delete Alumni Account</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to move this alumni account to the recycle bin?</p>
                <p class="mb-0"><strong>Email:</strong> <span id="deleteAlumniEmail"></span></p>
                <hr>
                <p class="text-muted mb-0"><i class="bi bi-info-circle"></i> You can restore this account later from the Recycle Bin.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" id="alumniDeleteForm" class="d-inline">
                    <input type="hidden" name="action" value="delete_alumni">
                    <input type="hidden" name="user_id" id="deleteAlumniUserId">
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-trash"></i> Yes, Move to Recycle Bin
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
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
});

function showAdminToggleModal(userId, email, newStatus, action) {
    document.getElementById('toggleUserId').value = userId;
    document.getElementById('toggleNewStatus').value = newStatus;
    document.getElementById('toggleAdminEmail').textContent = email;
    document.getElementById('toggleAction').textContent = action.toLowerCase();
    document.getElementById('toggleBtnText').textContent = action;
    const modal = new bootstrap.Modal(document.getElementById('adminToggleModal'));
    modal.show();
}

function showAdminDeleteModal(userId, email) {
    document.getElementById('deleteAdminUserId').value = userId;
    document.getElementById('deleteAdminEmail').textContent = email;
    const modal = new bootstrap.Modal(document.getElementById('adminDeleteModal'));
    modal.show();
}

function showAlumniDeleteModal(userId, email) {
    document.getElementById('deleteAlumniUserId').value = userId;
    document.getElementById('deleteAlumniEmail').textContent = email;
    const modal = new bootstrap.Modal(document.getElementById('alumniDeleteModal'));
    modal.show();
}
</script>

<?php include 'includes/footer.php'; ?>