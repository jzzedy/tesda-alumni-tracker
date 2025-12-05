<?php

require_once '../config/config.php';
require_once '../includes/session.php';

require_role('admin');

$current_page = 'alumni';
$page_title = 'Manage Alumni';

$success = '';
$error = '';
$three_years_ago = date('Y-m-d H:i:s', strtotime('-3 years'));
$auto_deactivate = mysqli_prepare($conn, "UPDATE users SET is_active = 0 WHERE role = 'alumni' AND is_active = 1 AND last_login IS NOT NULL AND last_login < ?");
mysqli_stmt_bind_param($auto_deactivate, "s", $three_years_ago);
mysqli_stmt_execute($auto_deactivate);
$deactivated_count = mysqli_affected_rows($conn);

if ($deactivated_count > 0) {
    $admin_id = get_user_id();
    $log = mysqli_prepare($conn, "INSERT INTO audit_logs (user_id, action, description) VALUES (?, 'Auto Deactivation', ?)");
    $log_desc = "Auto-deactivated $deactivated_count alumni account(s) due to 3 years of inactivity";
    mysqli_stmt_bind_param($log, "is", $admin_id, $log_desc);
    mysqli_stmt_execute($log);
}
$search = isset($_GET['search']) ? clean_input($_GET['search']) : '';
$filter_status = isset($_GET['status']) ? clean_input($_GET['status']) : 'all';
$filter_employment = isset($_GET['employment']) ? clean_input($_GET['employment']) : 'all';
$query = "SELECT u.user_id, u.email, u.is_active, u.created_at,
          ap.first_name, ap.last_name, ap.contact_number,
          ap.course_completed, ap.batch_year, ap.employment_status
          FROM users u
          LEFT JOIN alumni_profiles ap ON u.user_id = ap.user_id
          WHERE u.role = 'alumni'
          AND u.deleted_at IS NULL";

$params = [];
$types = '';

if (!empty($search)) {
    $query .= " AND (ap.first_name LIKE ? OR ap.last_name LIKE ? OR u.email LIKE ? OR ap.course_completed LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param]);
    $types .= 'ssss';
}

if ($filter_status !== 'all') {
    $status_val = $filter_status === 'active' ? 1 : 0;
    $query .= " AND u.is_active = ?";
    $params[] = $status_val;
    $types .= 'i';
}

if ($filter_employment !== 'all') {
    $query .= " AND ap.employment_status = ?";
    $params[] = $filter_employment;
    $types .= 's';
}

$query .= " ORDER BY u.created_at DESC";

$stmt = mysqli_prepare($conn, $query);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$alumni_list = mysqli_stmt_get_result($stmt);

include 'includes/header.php';
?>
<?php if ($deactivated_count > 0): ?>
    <div class="alert alert-warning alert-dismissible fade show" role="alert">
        <i class="bi bi-clock-history"></i> <strong>Auto-Deactivation:</strong> <?php echo $deactivated_count; ?> alumni account(s) were automatically deactivated due to 3 years of inactivity.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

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

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="">
            <div class="row g-3">
                <div class="col-12 col-md-4">
                    <label class="form-label">Search</label>
                    <input type="text" class="form-control" name="search"
                           placeholder="Name, email, or course..."
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>

                <div class="col-6 col-md-3">
                    <label class="form-label">Account Status</label>
                    <select class="form-select" name="status">
                        <option value="all" <?php echo $filter_status === 'all' ? 'selected' : ''; ?>>All Status</option>
                        <option value="active" <?php echo $filter_status === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo $filter_status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>

                <div class="col-6 col-md-3">
                    <label class="form-label">Employment</label>
                    <select class="form-select" name="employment">
                        <option value="all" <?php echo $filter_employment === 'all' ? 'selected' : ''; ?>>All</option>
                        <option value="Employed" <?php echo $filter_employment === 'Employed' ? 'selected' : ''; ?>>Employed</option>
                        <option value="Self-Employed" <?php echo $filter_employment === 'Self-Employed' ? 'selected' : ''; ?>>Self-Employed</option>
                        <option value="Unemployed" <?php echo $filter_employment === 'Unemployed' ? 'selected' : ''; ?>>Unemployed</option>
                        <option value="Student" <?php echo $filter_employment === 'Student' ? 'selected' : ''; ?>>Student</option>
                    </select>
                </div>

                <div class="col-12 col-md-2">
                    <label class="form-label d-none d-md-block">&nbsp;</label>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search"></i> Search
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
<div class="card mb-3">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0">
            <i class="bi bi-people"></i> Alumni List
            <span class="badge bg-primary"><?php echo mysqli_num_rows($alumni_list); ?></span>
        </h5>
        <a href="reports.php" class="btn btn-sm btn-success">
            <i class="bi bi-download"></i> <span class="d-none d-sm-inline">Export</span>
        </a>
    </div>
</div>
<div class="card d-none d-lg-block">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Contact</th>
                        <th>Course</th>
                        <th>Batch</th>
                        <th>Employment</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    mysqli_data_seek($alumni_list, 0);
                    if (mysqli_num_rows($alumni_list) > 0):
                    ?>
                        <?php while ($alumni = mysqli_fetch_assoc($alumni_list)): ?>
                            <tr>
                                <td>
                                    <strong>
                                        <?php
                                        $name = trim($alumni['first_name'] . ' ' . $alumni['last_name']);
                                        echo htmlspecialchars($name ?: 'N/A');
                                        ?>
                                    </strong>
                                </td>
                                <td><?php echo htmlspecialchars($alumni['email']); ?></td>
                                <td><?php echo htmlspecialchars($alumni['contact_number'] ?: 'N/A'); ?></td>
                                <td>
                                    <small><?php echo htmlspecialchars(substr($alumni['course_completed'] ?: 'Not specified', 0, 30)); ?></small>
                                </td>
                                <td><?php echo $alumni['batch_year'] ?: 'N/A'; ?></td>
                                <td>
                                    <?php
                                    $badge_class = 'secondary';
                                    switch ($alumni['employment_status']) {
                                        case 'Employed':
                                        case 'Self-Employed':
                                            $badge_class = 'success';
                                            break;
                                        case 'Unemployed':
                                            $badge_class = 'warning';
                                            break;
                                        case 'Student':
                                            $badge_class = 'info';
                                            break;
                                    }
                                    ?>
                                    <span class="badge bg-<?php echo $badge_class; ?>">
                                        <?php echo $alumni['employment_status'] ?: 'N/A'; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($alumni['is_active']): ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-outline-info"
                                            data-bs-toggle="modal"
                                            data-bs-target="#viewModal<?php echo $alumni['user_id']; ?>">
                                        <i class="bi bi-eye"></i> View
                                    </button>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                                <p class="mt-2">No alumni found</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<div class="d-lg-none">
    <?php
    mysqli_data_seek($alumni_list, 0);
    if (mysqli_num_rows($alumni_list) > 0):
        while ($alumni = mysqli_fetch_assoc($alumni_list)):
            $name = trim($alumni['first_name'] . ' ' . $alumni['last_name']);

            $badge_class = 'secondary';
            switch ($alumni['employment_status']) {
                case 'Employed':
                case 'Self-Employed':
                    $badge_class = 'success';
                    break;
                case 'Unemployed':
                    $badge_class = 'warning';
                    break;
                case 'Student':
                    $badge_class = 'info';
                    break;
            }
    ?>
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <h6 class="mb-0">
                        <i class="bi bi-person-circle"></i>
                        <?php echo htmlspecialchars($name ?: 'N/A'); ?>
                    </h6>
                    <?php if ($alumni['is_active']): ?>
                        <span class="badge bg-success">Active</span>
                    <?php else: ?>
                        <span class="badge bg-danger">Inactive</span>
                    <?php endif; ?>
                </div>

                <div class="mb-2">
                    <small class="text-muted d-block"><i class="bi bi-envelope"></i> Email:</small>
                    <strong class="small"><?php echo htmlspecialchars($alumni['email']); ?></strong>
                </div>

                <div class="mb-2">
                    <small class="text-muted d-block"><i class="bi bi-telephone"></i> Contact:</small>
                    <strong><?php echo htmlspecialchars($alumni['contact_number'] ?: 'N/A'); ?></strong>
                </div>

                <div class="mb-2">
                    <small class="text-muted d-block"><i class="bi bi-mortarboard"></i> Course:</small>
                    <strong class="small"><?php echo htmlspecialchars($alumni['course_completed'] ?: 'Not specified'); ?></strong>
                </div>

                <div class="mb-2">
                    <small class="text-muted d-block"><i class="bi bi-calendar"></i> Batch:</small>
                    <strong><?php echo $alumni['batch_year'] ?: 'N/A'; ?></strong>
                </div>

                <div class="mb-3">
                    <small class="text-muted d-block"><i class="bi bi-briefcase"></i> Employment:</small>
                    <span class="badge bg-<?php echo $badge_class; ?>">
                        <?php echo $alumni['employment_status'] ?: 'N/A'; ?>
                    </span>
                </div>

                <div class="d-grid gap-2">
                    <button type="button" class="btn btn-info btn-sm"
                            data-bs-toggle="modal"
                            data-bs-target="#viewModal<?php echo $alumni['user_id']; ?>">
                        <i class="bi bi-eye"></i> View Details
                    </button>
                </div>
            </div>
        </div>
    <?php
        endwhile;
    else:
    ?>
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="bi bi-inbox" style="font-size: 3rem; color: #ccc;"></i>
                <p class="text-muted mt-3">No alumni found</p>
                <p class="small text-muted">Try adjusting your search or filters</p>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php
mysqli_data_seek($alumni_list, 0);
while ($alumni = mysqli_fetch_assoc($alumni_list)):
    $name = trim($alumni['first_name'] . ' ' . $alumni['last_name']);
?>
<div class="modal fade" id="viewModal<?php echo $alumni['user_id']; ?>" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Alumni Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6 class="text-muted">Personal Information</h6>
                        <p><strong>Name:</strong> <?php echo htmlspecialchars($name); ?></p>
                        <p><strong>Email:</strong> <?php echo htmlspecialchars($alumni['email']); ?></p>
                        <p><strong>Contact:</strong> <?php echo htmlspecialchars($alumni['contact_number'] ?: 'N/A'); ?></p>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-muted">TESDA Information</h6>
                        <p><strong>Course:</strong> <?php echo htmlspecialchars($alumni['course_completed'] ?: 'Not specified'); ?></p>
                        <p><strong>Batch Year:</strong> <?php echo $alumni['batch_year'] ?: 'N/A'; ?></p>
                        <p><strong>Employment:</strong> <?php echo $alumni['employment_status'] ?: 'N/A'; ?></p>
                    </div>
                </div>
                <hr>
                <p><strong>Member Since:</strong> <?php echo date('F d, Y', strtotime($alumni['created_at'])); ?></p>
                <p><strong>Account Status:</strong>
                    <span class="badge bg-<?php echo $alumni['is_active'] ? 'success' : 'danger'; ?>">
                        <?php echo $alumni['is_active'] ? 'Active' : 'Inactive'; ?>
                    </span>
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<?php endwhile; ?>

<?php include 'includes/footer.php'; ?>