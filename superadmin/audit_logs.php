<?php
//audit logs
require_once '../config/config.php';
require_once '../includes/session.php';

require_role('superadmin');

$current_page = 'audit_logs';
$page_title = 'Audit Logs';

$filter_action = isset($_GET['action']) ? clean_input($_GET['action']) : 'all';
$filter_role = isset($_GET['role']) ? clean_input($_GET['role']) : 'all';
$search = isset($_GET['search']) ? clean_input($_GET['search']) : '';

$query = "SELECT al.*, u.email, u.role 
          FROM audit_logs al
          LEFT JOIN users u ON al.user_id = u.user_id
          WHERE 1=1";

$params = [];
$types = '';

if ($filter_action !== 'all') {
    $query .= " AND al.action = ?";
    $params[] = $filter_action;
    $types .= 's';
}

if ($filter_role !== 'all') {
    $query .= " AND u.role = ?";
    $params[] = $filter_role;
    $types .= 's';
}

if (!empty($search)) {
    $query .= " AND (u.email LIKE ? OR al.description LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param]);
    $types .= 'ss';
}

$query .= " ORDER BY al.created_at DESC LIMIT 100";

$stmt = mysqli_prepare($conn, $query);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$logs = mysqli_stmt_get_result($stmt);

$actions = mysqli_query($conn, "SELECT DISTINCT action FROM audit_logs ORDER BY action");

include 'includes/header.php';
?>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Search</label>
                    <input type="text" class="form-control" name="search" 
                           placeholder="Email or description..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                
                <div class="col-md-3">
                    <label class="form-label">Action</label>
                    <select class="form-select" name="action">
                        <option value="all" <?php echo $filter_action === 'all' ? 'selected' : ''; ?>>All Actions</option>
                        <?php while ($action = mysqli_fetch_assoc($actions)): ?>
                            <option value="<?php echo htmlspecialchars($action['action']); ?>" 
                                    <?php echo $filter_action === $action['action'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($action['action']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="col-md-3">
                    <label class="form-label">User Role</label>
                    <select class="form-select" name="role">
                        <option value="all" <?php echo $filter_role === 'all' ? 'selected' : ''; ?>>All Roles</option>
                        <option value="alumni" <?php echo $filter_role === 'alumni' ? 'selected' : ''; ?>>Alumni</option>
                        <option value="admin" <?php echo $filter_role === 'admin' ? 'selected' : ''; ?>>Admin</option>
                        <option value="superadmin" <?php echo $filter_role === 'superadmin' ? 'selected' : ''; ?>>Superadmin</option>
                    </select>
                </div>
                
                <div class="col-md-3">
                    <label class="form-label">&nbsp;</label>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search"></i> Filter
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white">
        <h5 class="mb-0">
            <i class="bi bi-journal-text"></i> Activity Logs 
            <span class="badge bg-primary"><?php echo mysqli_num_rows($logs); ?></span>
        </h5>
        <small class="text-muted">Showing last 100 entries</small>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 150px;">Date & Time</th>
                        <th>User</th>
                        <th>Role</th>
                        <th>Action</th>
                        <th>Description</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($logs) > 0): ?>
                        <?php while ($log = mysqli_fetch_assoc($logs)): ?>
                            <tr>
                                <td>
                                    <small><?php echo date('M d, Y', strtotime($log['created_at'])); ?></small><br>
                                    <small class="text-muted"><?php echo date('h:i:s A', strtotime($log['created_at'])); ?></small>
                                </td>
                                <td>
                                    <?php if ($log['email']): ?>
                                        <?php echo htmlspecialchars($log['email']); ?>
                                    <?php else: ?>
                                        <span class="text-muted">Unknown</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $badge_class = 'secondary';
                                    if ($log['role'] === 'superadmin') $badge_class = 'danger';
                                    elseif ($log['role'] === 'admin') $badge_class = 'success';
                                    elseif ($log['role'] === 'alumni') $badge_class = 'info';
                                    ?>
                                    <span class="badge bg-<?php echo $badge_class; ?>">
                                        <?php echo ucfirst($log['role'] ?? 'N/A'); ?>
                                    </span>
                                </td>
                                <td><strong><?php echo htmlspecialchars($log['action']); ?></strong></td>
                                <td><?php echo htmlspecialchars($log['description'] ?? 'N/A'); ?></td>
                                <td><small class="text-muted"><?php echo htmlspecialchars($log['ip_address'] ?? 'N/A'); ?></small></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                No logs found
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>