<?php
//superadmin system analytics

require_once '../config/config.php';
require_once '../includes/session.php';
require_once '../includes/system_analytics_helper.php';

require_role('superadmin');

$current_page = 'system_analytics';
$page_title = 'System Analytics';

$system_health = get_system_health($conn);
$user_stats = get_system_user_stats($conn);
$login_stats = get_login_activity_stats($conn);
$db_stats = get_database_stats($conn);
$storage_stats = get_storage_stats($conn);
$performance = get_performance_metrics($conn);
$activity_breakdown = get_activity_breakdown($conn);

$role_stats = [];
$role_query = mysqli_query($conn, "SELECT role, COUNT(*) as count FROM users GROUP BY role");
while ($row = mysqli_fetch_assoc($role_query)) {
    $role_stats[$row['role']] = $row['count'];
}

$employment_stats = mysqli_query($conn, "
    SELECT employment_status, COUNT(*) as count
    FROM alumni_profiles
    GROUP BY employment_status
");
$emp_data = [];
while ($row = mysqli_fetch_assoc($employment_stats)) {
    $emp_data[$row['employment_status']] = $row['count'];
}

$cert_stats = mysqli_query($conn, "
    SELECT status, COUNT(*) as count
    FROM certificates
    GROUP BY status
");
$cert_data = [];
while ($row = mysqli_fetch_assoc($cert_stats)) {
    $cert_data[$row['status']] = $row['count'];
}

$action_stats = mysqli_query($conn, "
    SELECT action, COUNT(*) as count
    FROM audit_logs
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY action
    ORDER BY count DESC
    LIMIT 10
");
$action_data = [];
while ($row = mysqli_fetch_assoc($action_stats)) {
    $action_data[$row['action']] = $row['count'];
}

$top_courses = mysqli_query($conn, "
    SELECT course_completed, COUNT(*) as count
    FROM alumni_profiles
    WHERE course_completed IS NOT NULL AND course_completed != ''
    GROUP BY course_completed
    ORDER BY count DESC
    LIMIT 5
");

include 'includes/header.php';
?>

<style>
.stat-card {
    transition: transform 0.2s, box-shadow 0.2s;
    border-left: 4px solid #0d6efd;
    height: 100%;
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 16px rgba(0,0,0,0.15);
}

.health-badge {
    font-size: 1.1rem;
    padding: 0.5rem 1rem;
}

.metric-table {
    font-size: 0.9rem;
}

.metric-table td {
    padding: 0.5rem;
}

@media (max-width: 768px) {
    .chart-container {
        height: 250px;
    }
}
</style>

<div class="row mb-4">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h4 class="mb-0"><i class="bi bi-graph-up-arrow"></i> System Analytics Dashboard</h4>
                <small class="text-muted">Comprehensive system monitoring and statistics</small>
            </div>
            <div>
                <button class="btn btn-success btn-sm" onclick="location.reload()">
                    <i class="bi bi-arrow-clockwise"></i> Refresh Data
                </button>
            </div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="mb-1"><i class="bi bi-heart-pulse"></i> System Health Status</h5>
                        <small class="text-muted">Overall system condition</small>
                    </div>
                    <div>
                        <?php
                        $badge_class = [
                            'Excellent' => 'success',
                            'Good' => 'primary',
                            'Fair' => 'warning',
                            'Critical' => 'danger'
                        ];
                        $status = $system_health['overall'];
                        $class = $badge_class[$status] ?? 'secondary';
                        ?>
                        <span class="badge bg-<?php echo $class; ?> health-badge">
                            <?php echo $status; ?>
                        </span>
                    </div>
                </div>
                
                <?php if (!empty($system_health['issues'])): ?>
                <div class="alert alert-danger mt-3 mb-2">
                    <strong><i class="bi bi-exclamation-triangle"></i> Critical Issues:</strong>
                    <ul class="mb-0 mt-2">
                        <?php foreach ($system_health['issues'] as $issue): ?>
                            <li><?php echo $issue; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($system_health['warnings'])): ?>
                <div class="alert alert-warning mt-3 mb-2">
                    <strong><i class="bi bi-exclamation-circle"></i> Warnings:</strong>
                    <ul class="mb-0 mt-2">
                        <?php foreach ($system_health['warnings'] as $warning): ?>
                            <li><?php echo $warning; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($system_health['recommendations'])): ?>
                <div class="alert alert-info mt-3 mb-2">
                    <strong><i class="bi bi-lightbulb"></i> Recommendations:</strong>
                    <ul class="mb-0 mt-2">
                        <?php foreach ($system_health['recommendations'] as $rec): ?>
                            <li><?php echo $rec; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>
                
                <?php if (empty($system_health['issues']) && empty($system_health['warnings']) && empty($system_health['recommendations'])): ?>
                <div class="alert alert-success mt-3 mb-0">
                    <i class="bi bi-check-circle"></i> All systems operating normally. No issues detected.
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="card stat-card" style="border-left-color: #0d6efd;">
            <div class="card-body">
                <h6 class="text-muted mb-2">Database Size</h6>
                <h2 class="mb-0"><?php echo $db_stats['total_size']; ?> MB</h2>
                <small class="text-muted"><?php echo number_format($db_stats['total_records']); ?> records</small>
            </div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="card stat-card" style="border-left-color: #198754;">
            <div class="card-body">
                <h6 class="text-muted mb-2">Storage Used</h6>
                <h2 class="mb-0"><?php echo $storage_stats['storage_used_mb']; ?> MB</h2>
                <small class="text-muted"><?php echo number_format($storage_stats['estimated_files']); ?> files</small>
            </div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="card stat-card" style="border-left-color: #ffc107;">
            <div class="card-body">
                <h6 class="text-muted mb-2">Logins Today</h6>
                <h2 class="mb-0"><?php echo number_format($login_stats['today']); ?></h2>
                <small class="text-muted"><?php echo number_format($login_stats['this_week']); ?> this week</small>
            </div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="card stat-card" style="border-left-color: #dc3545;">
            <div class="card-body">
                <h6 class="text-muted mb-2">New Users</h6>
                <h2 class="mb-0"><?php echo $user_stats['recent_registrations']; ?></h2>
                <small class="text-muted">Last 7 days</small>
            </div>
        </div>
    </div>
</div>
<div class="row mb-4">
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header bg-white">
                <h6 class="mb-0"><i class="bi bi-people"></i> User Distribution by Role</h6>
            </div>
            <div class="card-body">
                <canvas id="roleChart" style="max-height: 300px;"></canvas>
            </div>
        </div>
    </div>
    
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header bg-white">
                <h6 class="mb-0"><i class="bi bi-briefcase"></i> Employment Status Distribution</h6>
            </div>
            <div class="card-body">
                <canvas id="employmentChart" style="max-height: 300px;"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header bg-white">
                <h6 class="mb-0"><i class="bi bi-activity"></i> System Activity (Last 30 Days)</h6>
            </div>
            <div class="card-body">
                <canvas id="activityChart" style="max-height: 300px;"></canvas>
            </div>
        </div>
    </div>
    
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header bg-white">
                <h6 class="mb-0"><i class="bi bi-file-earmark-check"></i> Certificate Status</h6>
            </div>
            <div class="card-body">
                <canvas id="certificateChart" style="max-height: 300px;"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header bg-white">
                <h6 class="mb-0"><i class="bi bi-graph-up"></i> User Growth (Last 12 Months)</h6>
            </div>
            <div class="card-body">
                <canvas id="userGrowthChart" style="max-height: 300px;"></canvas>
            </div>
        </div>
    </div>
    
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header bg-white">
                <h6 class="mb-0"><i class="bi bi-activity"></i> Login Activity (Last 30 Days)</h6>
            </div>
            <div class="card-body">
                <canvas id="loginTrendChart" style="max-height: 300px;"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-white">
                <h6 class="mb-0"><i class="bi bi-mortarboard"></i> Top 5 Courses by Alumni Count</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Course Name</th>
                                <th>Alumni Count</th>
                                <th>Percentage</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $total_alumni = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM alumni_profiles WHERE course_completed IS NOT NULL AND course_completed != ''"))['count'];
                            $rank = 1;
                            while ($course = mysqli_fetch_assoc($top_courses)): 
                                $percentage = $total_alumni > 0 ? round(($course['count'] / $total_alumni) * 100, 1) : 0;
                            ?>
                                <tr>
                                    <td><strong><?php echo $rank++; ?></strong></td>
                                    <td><?php echo htmlspecialchars($course['course_completed']); ?></td>
                                    <td><span class="badge bg-primary"><?php echo $course['count']; ?></span></td>
                                    <td>
                                        <div class="progress" style="height: 20px;">
                                            <div class="progress-bar" role="progressbar" 
                                                 style="width: <?php echo $percentage; ?>%">
                                                <?php echo $percentage; ?>%
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header bg-white">
                <h6 class="mb-0"><i class="bi bi-database"></i> Database Statistics</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover metric-table mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Table Name</th>
                                <th class="text-end">Records</th>
                                <th class="text-end">Size (MB)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($db_stats['tables'] as $table => $stats): ?>
                            <tr>
                                <td><code><?php echo $table; ?></code></td>
                                <td class="text-end"><?php echo number_format($stats['rows']); ?></td>
                                <td class="text-end"><?php echo $stats['size']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <th>Total</th>
                                <th class="text-end"><?php echo number_format($db_stats['total_records']); ?></th>
                                <th class="text-end"><?php echo $db_stats['total_size']; ?></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header bg-white">
                <h6 class="mb-0"><i class="bi bi-speedometer2"></i> Performance Metrics</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover metric-table mb-0">
                        <tbody>
                            <tr>
                                <td><strong>Database Status</strong></td>
                                <td class="text-end">
                                    <span class="badge bg-success"><?php echo $performance['db_status']; ?></span>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>PHP Version</strong></td>
                                <td class="text-end"><code><?php echo $performance['php_version']; ?></code></td>
                            </tr>
                            <tr>
                                <td><strong>MySQL Version</strong></td>
                                <td class="text-end"><code><?php echo $performance['mysql_version']; ?></code></td>
                            </tr>
                            <tr>
                                <td><strong>Server Software</strong></td>
                                <td class="text-end"><small><?php echo $performance['server_software']; ?></small></td>
                            </tr>
                            <tr>
                                <td><strong>Memory Usage</strong></td>
                                <td class="text-end"><?php echo $performance['memory_usage']; ?></td>
                            </tr>
                            <tr>
                                <td><strong>Peak Memory</strong></td>
                                <td class="text-end"><?php echo $performance['memory_peak']; ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-white">
                <h6 class="mb-0"><i class="bi bi-graph-up"></i> Key Performance Indicators</h6>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <?php
                    $total_users = array_sum($role_stats);
                    $active_users = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE is_active = 1"))['count'];
                    $employed = ($emp_data['Employed'] ?? 0) + ($emp_data['Self-Employed'] ?? 0);
                    $total_profiles = array_sum($emp_data);
                    $employment_rate = $total_profiles > 0 ? round(($employed / $total_profiles) * 100, 1) : 0;
                    $active_rate = $total_users > 0 ? round(($active_users / $total_users) * 100, 1) : 0;
                    ?>
                    <div class="col-md-3">
                        <h4 class="text-primary"><?php echo $total_users; ?></h4>
                        <p class="text-muted mb-0">Total System Users</p>
                    </div>
                    <div class="col-md-3">
                        <h4 class="text-success"><?php echo $active_rate; ?>%</h4>
                        <p class="text-muted mb-0">Active Account Rate</p>
                    </div>
                    <div class="col-md-3">
                        <h4 class="text-info"><?php echo $employment_rate; ?>%</h4>
                        <p class="text-muted mb-0">Employment Rate</p>
                    </div>
                    <div class="col-md-3">
                        <h4 class="text-warning"><?php echo array_sum($cert_data); ?></h4>
                        <p class="text-muted mb-0">Total Certificates</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const roleCtx = document.getElementById('roleChart');
    new Chart(roleCtx, {
        type: 'pie',
        data: {
            labels: <?php echo json_encode(array_keys($role_stats)); ?>,
            datasets: [{
                data: <?php echo json_encode(array_values($role_stats)); ?>,
                backgroundColor: ['#0d6efd', '#198754', '#6f42c1'],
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
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const label = context.label || '';
                            const value = context.parsed;
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                            return label + ': ' + value + ' (' + percentage + '%)';
                        }
                    }
                }
            }
        }
    });
    const empCtx = document.getElementById('employmentChart');
    new Chart(empCtx, {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode(array_keys($emp_data)); ?>,
            datasets: [{
                data: <?php echo json_encode(array_values($emp_data)); ?>,
                backgroundColor: ['#198754', '#0dcaf0', '#ffc107', '#dc3545'],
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
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const label = context.label || '';
                            const value = context.parsed;
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                            return label + ': ' + value + ' (' + percentage + '%)';
                        }
                    }
                }
            }
        }
    });
    const actCtx = document.getElementById('activityChart');
    new Chart(actCtx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode(array_keys($action_data)); ?>,
            datasets: [{
                label: 'Actions',
                data: <?php echo json_encode(array_values($action_data)); ?>,
                backgroundColor: '#6f42c1',
                borderWidth: 1
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                x: {
                    beginAtZero: true
                }
            }
        }
    });
    const certCtx = document.getElementById('certificateChart');
    new Chart(certCtx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode(array_keys($cert_data)); ?>,
            datasets: [{
                label: 'Count',
                data: <?php echo json_encode(array_values($cert_data)); ?>,
                backgroundColor: ['#198754', '#dc3545', '#ffc107'],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const value = context.parsed.y;
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                            return 'Count: ' + value + ' (' + percentage + '%)';
                        }
                    }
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

    const userGrowthCtx = document.getElementById('userGrowthChart');
    if (userGrowthCtx) {
        new Chart(userGrowthCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_keys($user_stats['growth'])); ?>,
                datasets: [{
                    label: 'New Users',
                    data: <?php echo json_encode(array_values($user_stats['growth'])); ?>,
                    borderColor: '#0d6efd',
                    backgroundColor: 'rgba(13, 110, 253, 0.1)',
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
    }

    const loginTrendCtx = document.getElementById('loginTrendChart');
    if (loginTrendCtx) {
        new Chart(loginTrendCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_keys($login_stats['daily_trend'])); ?>,
                datasets: [{
                    label: 'Logins',
                    data: <?php echo json_encode(array_values($login_stats['daily_trend'])); ?>,
                    backgroundColor: '#198754',
                    borderRadius: 5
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
    }
});
</script>

<?php include 'includes/footer.php'; ?>