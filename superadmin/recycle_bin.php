<?php
require_once '../config/config.php';
require_once '../includes/session.php';

require_role('superadmin');

$current_page = 'recycle_bin';
$page_title = 'Recycle Bin';

$success = '';
$error = '';

$superadmin_id = get_user_id();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'restore_user') {
            $user_id = intval($_POST['user_id']);
            $get_user = mysqli_prepare($conn, "SELECT email, role FROM users WHERE user_id = ? AND deleted_at IS NOT NULL");
            mysqli_stmt_bind_param($get_user, "i", $user_id);
            mysqli_stmt_execute($get_user);
            $user_result = mysqli_fetch_assoc(mysqli_stmt_get_result($get_user));

            if ($user_result) {
                $stmt = mysqli_prepare($conn, "UPDATE users SET deleted_at = NULL, is_active = 1 WHERE user_id = ?");
                mysqli_stmt_bind_param($stmt, "i", $user_id);

                if (mysqli_stmt_execute($stmt)) {
                    $success = 'User account restored successfully!';

                    $log = mysqli_prepare($conn, "INSERT INTO audit_logs (user_id, action, description) VALUES (?, 'Restore User', ?)");
                    $log_desc = "Restored " . $user_result['role'] . " account: " . $user_result['email'];
                    mysqli_stmt_bind_param($log, "is", $superadmin_id, $log_desc);
                    mysqli_stmt_execute($log);
                } else {
                    $error = 'Failed to restore user account.';
                }
            } else {
                $error = 'User not found in recycle bin.';
            }

        } elseif ($_POST['action'] === 'permanent_delete') {
            $user_id = intval($_POST['user_id']);
            $get_user = mysqli_prepare($conn, "SELECT email, role FROM users WHERE user_id = ? AND deleted_at IS NOT NULL");
            mysqli_stmt_bind_param($get_user, "i", $user_id);
            mysqli_stmt_execute($get_user);
            $user_result = mysqli_fetch_assoc(mysqli_stmt_get_result($get_user));

            if ($user_result) {
                if ($user_result['role'] === 'superadmin') {
                    $error = 'Cannot permanently delete superadmin accounts.';
                } else {
                    $stmt = mysqli_prepare($conn, "DELETE FROM users WHERE user_id = ? AND deleted_at IS NOT NULL");
                    mysqli_stmt_bind_param($stmt, "i", $user_id);

                    if (mysqli_stmt_execute($stmt)) {
                        $success = 'User permanently deleted from database!';

                        $log = mysqli_prepare($conn, "INSERT INTO audit_logs (user_id, action, description) VALUES (?, 'Permanent Delete', ?)");
                        $log_desc = "Permanently deleted " . $user_result['role'] . " account: " . $user_result['email'];
                        mysqli_stmt_bind_param($log, "is", $superadmin_id, $log_desc);
                        mysqli_stmt_execute($log);
                    } else {
                        $error = 'Failed to permanently delete user.';
                    }
                }
            } else {
                $error = 'User not found in recycle bin.';
            }
        }
    }
}
$deleted_users_query = mysqli_query($conn, "
    SELECT u.user_id, u.email, u.role, u.is_active, u.created_at, u.deleted_at,
           DATEDIFF(NOW(), u.deleted_at) as days_in_bin,
           COALESCE(ap.first_name, adp.first_name, sp.first_name) as first_name,
           COALESCE(ap.last_name, adp.last_name, sp.last_name) as last_name
    FROM users u
    LEFT JOIN alumni_profiles ap ON u.user_id = ap.user_id AND u.role = 'alumni'
    LEFT JOIN admin_profiles adp ON u.user_id = adp.user_id AND u.role = 'admin'
    LEFT JOIN superadmin_profiles sp ON u.user_id = sp.user_id AND u.role = 'superadmin'
    WHERE u.deleted_at IS NOT NULL
    ORDER BY u.deleted_at DESC
");

$total_deleted = mysqli_num_rows($deleted_users_query);

include 'includes/header.php';
?>

<style>
.recycle-bin-card {
    background: linear-gradient(135deg, #fff5f5 0%, #ffe6e6 100%);
}
</style>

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

<div class="row mb-4">
    <div class="col-md-12">
        <div class="card recycle-bin-card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="mb-0"><i class="bi bi-trash"></i> Recycle Bin</h5>
                        <small class="text-muted">Deleted users can be restored or permanently removed</small>
                    </div>
                    <div>
                        <span class="badge bg-secondary"><?php echo $total_deleted; ?> deleted user(s)</span>
                    </div>
                </div>

                <?php if ($total_deleted > 0): ?>
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <strong>Warning:</strong> Permanently deleted users cannot be recovered. Use the restore option to recover deleted accounts.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if ($total_deleted === 0): ?>
    <div class="card recycle-bin-card">
        <div class="card-body text-center py-5">
            <i class="bi bi-trash" style="font-size: 4rem; color: #ccc;"></i>
            <h5 class="mt-3 text-muted">Recycle Bin is Empty</h5>
            <p class="text-muted">No deleted users found</p>
        </div>
    </div>
<?php else: ?>
    <div class="card recycle-bin-card d-none d-lg-block">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Deleted Date</th>
                            <th>Days in Bin</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($user = mysqli_fetch_assoc($deleted_users_query)): ?>
                            <tr>
                                <td>
                                    <strong><?php
                                        $full_name = trim($user['first_name'] . ' ' . $user['last_name']);
                                        echo htmlspecialchars($full_name ?: 'Not set');
                                    ?></strong>
                                </td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td>
                                    <?php if ($user['role'] === 'superadmin'): ?>
                                        <span class="badge bg-danger">Superadmin</span>
                                    <?php elseif ($user['role'] === 'admin'): ?>
                                        <span class="badge bg-success">Admin</span>
                                    <?php else: ?>
                                        <span class="badge bg-primary">Alumni</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('M d, Y h:i A', strtotime($user['deleted_at'])); ?></td>
                                <td>
                                    <?php if ($user['days_in_bin'] == 0): ?>
                                        <span class="badge bg-info">Today</span>
                                    <?php elseif ($user['days_in_bin'] == 1): ?>
                                        <span class="badge bg-info">Yesterday</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary"><?php echo $user['days_in_bin']; ?> days ago</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-success"
                                                onclick="showRestoreModal(<?php echo $user['user_id']; ?>, '<?php echo htmlspecialchars(addslashes($user['email'])); ?>')">
                                            <i class="bi bi-arrow-counterclockwise"></i> Restore
                                        </button>

                                        <?php if ($user['role'] !== 'superadmin'): ?>
                                            <button type="button" class="btn btn-outline-danger"
                                                    onclick="showDeleteModal(<?php echo $user['user_id']; ?>, '<?php echo htmlspecialchars(addslashes($user['email'])); ?>')">
                                                <i class="bi bi-x-circle"></i> Delete Forever
                                            </button>
                                        <?php else: ?>
                                            <button class="btn btn-outline-secondary" disabled>
                                                <i class="bi bi-shield-lock"></i> Protected
                                            </button>
                                        <?php endif; ?>
                                    </div>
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
        mysqli_data_seek($deleted_users_query, 0);
        while ($user = mysqli_fetch_assoc($deleted_users_query)):
        ?>
            <div class="card recycle-bin-card mb-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h6 class="mb-1">
                                <strong><?php
                                    $full_name = trim($user['first_name'] . ' ' . $user['last_name']);
                                    echo htmlspecialchars($full_name ?: 'Not set');
                                ?></strong>
                            </h6>
                            <small class="text-muted"><?php echo htmlspecialchars($user['email']); ?></small>
                        </div>
                        <?php if ($user['role'] === 'superadmin'): ?>
                            <span class="badge bg-danger">Superadmin</span>
                        <?php elseif ($user['role'] === 'admin'): ?>
                            <span class="badge bg-success">Admin</span>
                        <?php else: ?>
                            <span class="badge bg-primary">Alumni</span>
                        <?php endif; ?>
                    </div>

                    <div class="mb-2">
                        <small class="text-muted d-block"><i class="bi bi-calendar-x"></i> Deleted:</small>
                        <strong><?php echo date('M d, Y h:i A', strtotime($user['deleted_at'])); ?></strong>
                        <?php if ($user['days_in_bin'] == 0): ?>
                            <span class="badge bg-info ms-2">Today</span>
                        <?php elseif ($user['days_in_bin'] == 1): ?>
                            <span class="badge bg-info ms-2">Yesterday</span>
                        <?php else: ?>
                            <span class="badge bg-secondary ms-2"><?php echo $user['days_in_bin']; ?> days ago</span>
                        <?php endif; ?>
                    </div>

                    <div class="mt-3">
                        <button type="button" class="btn btn-success btn-sm w-100 mb-2"
                                onclick="showRestoreModal(<?php echo $user['user_id']; ?>, '<?php echo htmlspecialchars(addslashes($user['email'])); ?>')">
                            <i class="bi bi-arrow-counterclockwise"></i> Restore Account
                        </button>

                        <?php if ($user['role'] !== 'superadmin'): ?>
                            <button type="button" class="btn btn-danger btn-sm w-100"
                                    onclick="showDeleteModal(<?php echo $user['user_id']; ?>, '<?php echo htmlspecialchars(addslashes($user['email'])); ?>')">
                                <i class="bi bi-x-circle"></i> Delete Forever
                            </button>
                        <?php else: ?>
                            <button class="btn btn-secondary btn-sm w-100" disabled>
                                <i class="bi bi-shield-lock"></i> Superadmin Protected
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
<?php endif; ?>
<div class="modal fade" id="restoreModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="bi bi-arrow-counterclockwise"></i> Restore User Account</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to restore this user account?</p>
                <p class="mb-0"><strong>Email:</strong> <span id="restoreUserEmail"></span></p>
                <hr>
                <p class="text-muted mb-0"><i class="bi bi-info-circle"></i> The account will be reactivated and the user will be able to log in again.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" id="restoreForm" class="d-inline">
                    <input type="hidden" name="action" value="restore_user">
                    <input type="hidden" name="user_id" id="restoreUserId">
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-arrow-counterclockwise"></i> Yes, Restore Account
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="bi bi-exclamation-triangle"></i> Permanent Delete</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger">
                    <strong><i class="bi bi-exclamation-triangle-fill"></i> WARNING:</strong> This action is PERMANENT and cannot be undone!
                </div>
                <p>Are you absolutely sure you want to permanently delete this user?</p>
                <p class="mb-0"><strong>Email:</strong> <span id="deleteUserEmail"></span></p>
                <hr>
                <p class="text-muted mb-0"><i class="bi bi-info-circle"></i> All user data including profiles, employment records, and certificates will be permanently removed.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" id="deleteForm" class="d-inline">
                    <input type="hidden" name="action" value="permanent_delete">
                    <input type="hidden" name="user_id" id="deleteUserId">
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-x-circle"></i> Yes, Delete Permanently
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function showRestoreModal(userId, userEmail) {
    document.getElementById('restoreUserId').value = userId;
    document.getElementById('restoreUserEmail').textContent = userEmail;
    const modal = new bootstrap.Modal(document.getElementById('restoreModal'));
    modal.show();
}

function showDeleteModal(userId, userEmail) {
    document.getElementById('deleteUserId').value = userId;
    document.getElementById('deleteUserEmail').textContent = userEmail;
    const modal = new bootstrap.Modal(document.getElementById('deleteModal'));
    modal.show();
}
</script>

<?php include 'includes/footer.php'; ?>
