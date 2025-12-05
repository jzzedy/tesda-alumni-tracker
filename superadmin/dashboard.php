<?php


require_once '../config/config.php';
require_once '../includes/session.php';

require_role('superadmin');

$current_page = 'dashboard';
$page_title = 'Dashboard';

$stats = [];

$alumni_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role = 'alumni' AND deleted_at IS NULL"))['count'];
$admin_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role = 'admin' AND deleted_at IS NULL"))['count'];
$superadmin_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role = 'superadmin' AND deleted_at IS NULL"))['count'];

$stats['total_users'] = $alumni_count + $admin_count + $superadmin_count;
$stats['alumni'] = $alumni_count;
$stats['admins'] = $admin_count;
$stats['superadmins'] = $superadmin_count;

$stats['total_logins'] = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM audit_logs WHERE action = 'Login'"))['count'];
$stats['total_certificates'] = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM certificates"))['count'];
$stats['total_reminders'] = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM reminders"))['count'];
$stats['total_employment'] = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM employment_records"))['count'];

$recent_activities = mysqli_query($conn, "
    SELECT al.*, u.email, u.role
    FROM audit_logs al
    JOIN users u ON al.user_id = u.user_id
    WHERE u.role IN ('admin', 'superadmin')
    ORDER BY al.created_at DESC
    LIMIT 10
");

$user_growth = mysqli_query($conn, "
    SELECT DATE(created_at) as date, COUNT(*) as count
    FROM users
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    AND deleted_at IS NULL
    GROUP BY DATE(created_at)
    ORDER BY date ASC
");

$growth_dates = [];
$growth_counts = [];
while ($row = mysqli_fetch_assoc($user_growth)) {
    $growth_dates[] = date('M d', strtotime($row['date']));
    $growth_counts[] = $row['count'];
}

$active_users = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE is_active = 1 AND deleted_at IS NULL"))['count'];
$inactive_users = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE is_active = 0 AND deleted_at IS NULL"))['count'];

include 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-3 col-sm-6 mb-4">
        <div class="card stat-card h-100 text-white" style="background-color: #0033A0;">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-2" style="color: rgba(255,255,255,0.9);">Total Users</h6>
                        <h2 class="mb-0"><?php echo $stats['total_users']; ?></h2>
                        <small style="color: rgba(255,255,255,0.8);">
                            <?php echo $active_users; ?> active
                        </small>
                    </div>
                    <div class="d-none d-md-block" style="font-size: 3rem; opacity: 0.8;">
                        <i class="bi bi-people"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3 col-sm-6 mb-4">
        <div class="card stat-card h-100 text-white" style="background-color: #ED1C24;">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-2" style="color: rgba(255,255,255,0.9);">Alumni</h6>
                        <h2 class="mb-0"><?php echo $stats['alumni']; ?></h2>
                        <small style="color: rgba(255,255,255,0.8);">
                            Registered graduates
                        </small>
                    </div>
                    <div class="d-none d-md-block" style="font-size: 3rem; opacity: 0.8;">
                        <i class="bi bi-mortarboard"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3 col-sm-6 mb-4">
        <div class="card stat-card h-100" style="background-color: #FDB913; color: #002060;">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-2" style="color: rgba(0,32,96,0.9);">Administrators</h6>
                        <h2 class="mb-0"><?php echo $stats['admins']; ?></h2>
                        <small style="color: rgba(0,32,96,0.8);">
                            Active staff
                        </small>
                    </div>
                    <div class="d-none d-md-block" style="font-size: 3rem; opacity: 0.8;">
                        <i class="bi bi-shield-check"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3 col-sm-6 mb-4">
        <div class="card stat-card h-100 text-white" style="background-color: #0033A0;">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-2" style="color: rgba(255,255,255,0.9);">Total Logins</h6>
                        <h2 class="mb-0"><?php echo $stats['total_logins']; ?></h2>
                        <small style="color: rgba(255,255,255,0.8);">
                            System access
                        </small>
                    </div>
                    <div class="d-none d-md-block" style="font-size: 3rem; opacity: 0.8;">
                        <i class="bi bi-box-arrow-in-right"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-8 mb-4">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-graph-up"></i> User Registration Trend (Last 7 Days)</h5>
            </div>
            <div class="card-body">
                <canvas id="growthChart" style="max-height: 300px;"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-4 mb-4">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-pie-chart"></i> User Status</h5>
            </div>
            <div class="card-body">
                <canvas id="statusChart" style="max-height: 300px;"></canvas>
            </div>
        </div>
    </div>
</div>
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-activity"></i> System Activity</h5>
            </div>
            <div class="card-body">
                <div class="row text-center g-3">
                    <div class="col-6 col-md-3">
                        <div class="p-3 border rounded">
                            <h3 class="text-primary mb-2"><?php echo $stats['total_certificates']; ?></h3>
                            <p class="text-muted mb-0 small">Certificates Uploaded</p>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-3 border rounded">
                            <h3 class="text-success mb-2"><?php echo $stats['total_employment']; ?></h3>
                            <p class="text-muted mb-0 small">Employment Records</p>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-3 border rounded">
                            <h3 class="text-info mb-2"><?php echo $stats['total_reminders']; ?></h3>
                            <p class="text-muted mb-0 small">Reminders Sent</p>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-3 border rounded">
                            <h3 class="text-warning mb-2"><?php echo $stats['total_logins']; ?></h3>
                            <p class="text-muted mb-0 small">Total Logins</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="row d-none d-md-block">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-clock-history"></i> Recent Admin Activities</h5>
                <a href="audit_logs.php" class="btn btn-sm btn-outline-primary">View All Logs</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>User</th>
                                <th>Role</th>
                                <th>Action</th>
                                <th>Description</th>
                                <th>Date & Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            mysqli_data_seek($recent_activities, 0);
                            if (mysqli_num_rows($recent_activities) > 0): 
                            ?>
                                <?php while ($activity = mysqli_fetch_assoc($recent_activities)): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($activity['email']); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $activity['role'] === 'superadmin' ? 'danger' : 'success'; ?>">
                                                <?php echo ucfirst($activity['role']); ?>
                                            </span>
                                        </td>
                                        <td><strong><?php echo htmlspecialchars($activity['action']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($activity['description'] ?? 'N/A'); ?></td>
                                        <td><?php echo date('M d, Y h:i A', strtotime($activity['created_at'])); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">No recent activities</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="row d-md-none">
    <div class="col-12">
        <div class="card mb-3">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><i class="bi bi-clock-history"></i> Recent Activities</h6>
                <a href="audit_logs.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
        </div>
        
        <?php
        mysqli_data_seek($recent_activities, 0);
        if (mysqli_num_rows($recent_activities) > 0):
            $count = 0;
            while ($activity = mysqli_fetch_assoc($recent_activities)):
                if ($count++ < 5): 
        ?>
            <div class="card mb-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h6 class="mb-0"><?php echo htmlspecialchars($activity['action']); ?></h6>
                        <span class="badge bg-<?php echo $activity['role'] === 'superadmin' ? 'danger' : 'success'; ?>">
                            <?php echo ucfirst($activity['role']); ?>
                        </span>
                    </div>
                    
                    <div class="mb-2">
                        <small class="text-muted d-block"><i class="bi bi-person"></i> User:</small>
                        <strong class="small"><?php echo htmlspecialchars($activity['email']); ?></strong>
                    </div>
                    
                    <div class="mb-2">
                        <small class="text-muted d-block"><i class="bi bi-info-circle"></i> Description:</small>
                        <p class="mb-0 small"><?php echo htmlspecialchars($activity['description'] ?? 'N/A'); ?></p>
                    </div>
                    
                    <div>
                        <small class="text-muted">
                            <i class="bi bi-clock"></i> <?php echo date('M d, Y h:i A', strtotime($activity['created_at'])); ?>
                        </small>
                    </div>
                </div>
            </div>
        <?php 
                endif;
            endwhile;
        else:
        ?>
            <div class="card">
                <div class="card-body text-center py-4">
                    <i class="bi bi-inbox" style="font-size: 3rem; color: #ccc;"></i>
                    <p class="text-muted mt-2">No recent activities</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const growthCtx = document.getElementById('growthChart');
    new Chart(growthCtx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($growth_dates); ?>,
            datasets: [{
                label: 'New Registrations',
                data: <?php echo json_encode($growth_counts); ?>,
                borderColor: '#6f42c1',
                backgroundColor: 'rgba(111, 66, 193, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                }
            }
        }
    });
    const statusCtx = document.getElementById('statusChart');
    new Chart(statusCtx, {
        type: 'doughnut',
        data: {
            labels: ['Active', 'Inactive'],
            datasets: [{
                data: [<?php echo $active_users; ?>, <?php echo $inactive_users; ?>],
                backgroundColor: ['#198754', '#dc3545'],
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
});
</script>

<?php include 'includes/footer.php'; ?>