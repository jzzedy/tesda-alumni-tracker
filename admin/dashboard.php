<?php
require_once '../config/config.php';
require_once '../includes/session.php';

require_role('admin');

$current_page = 'dashboard';
$page_title = 'Dashboard';

$user_id = get_user_id();
$stats = [];
$alumni_query = mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role = 'alumni' AND deleted_at IS NULL");
$stats['total_alumni'] = mysqli_fetch_assoc($alumni_query)['count'];
$employed_query = mysqli_query($conn, "SELECT COUNT(*) as count FROM alumni_profiles WHERE employment_status = 'Employed'");
$stats['employed'] = mysqli_fetch_assoc($employed_query)['count'];
$cert_query = mysqli_query($conn, "SELECT COUNT(*) as count FROM certificates");
$stats['certificates'] = mysqli_fetch_assoc($cert_query)['count'];
$pending_query = mysqli_query($conn, "SELECT COUNT(*) as count FROM reminders WHERE is_read = 0");
$stats['pending_reminders'] = mysqli_fetch_assoc($pending_query)['count'];
$recent_query = mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role = 'alumni' AND deleted_at IS NULL AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
$stats['recent_registrations'] = mysqli_fetch_assoc($recent_query)['count'];
$stats['employment_rate'] = $stats['total_alumni'] > 0 ? round(($stats['employed'] / $stats['total_alumni']) * 100, 1) : 0;
$location_query = mysqli_query($conn, "
    SELECT
        employment_location,
        COUNT(*) as count
    FROM alumni_profiles
    WHERE employment_status IN ('Employed', 'Self-Employed', 'Freelancer')
    GROUP BY employment_location
");

$location_stats = [
    'local' => 0,
    'abroad' => 0,
    'not_specified' => 0
];

while ($row = mysqli_fetch_assoc($location_query)) {
    $location_stats[$row['employment_location']] = $row['count'];
}
$ofw_countries_query = mysqli_query($conn, "
    SELECT
        work_country,
        COUNT(*) as count
    FROM alumni_profiles
    WHERE employment_location = 'abroad' AND work_country IS NOT NULL AND work_country != ''
    GROUP BY work_country
    ORDER BY count DESC
    LIMIT 5
");

$ofw_countries = [];
while ($row = mysqli_fetch_assoc($ofw_countries_query)) {
    $ofw_countries[] = $row;
}
$recent_alumni = mysqli_query($conn, "
    SELECT u.user_id, u.email, u.created_at,
           ap.first_name, ap.last_name, ap.course_completed
    FROM users u
    LEFT JOIN alumni_profiles ap ON u.user_id = ap.user_id
    WHERE u.role = 'alumni'
    ORDER BY u.created_at DESC
    LIMIT 5
");
$employment_stats = mysqli_query($conn, "
    SELECT employment_status, COUNT(*) as count
    FROM alumni_profiles
    GROUP BY employment_status
");

include 'includes/header.php';
?>
<div class="row mb-4">
    <div class="col-md-3 col-sm-6 mb-4">
        <div class="card stat-card h-100 text-white" style="background-color: #0033A0;">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-2" style="color: rgba(255,255,255,0.9);">Total Alumni</h6>
                        <h2 class="mb-0"><?php echo $stats['total_alumni']; ?></h2>
                        <small style="color: rgba(255,255,255,0.8);">
                            <i class="bi bi-arrow-up"></i> <?php echo $stats['recent_registrations']; ?> this week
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
                        <h6 class="mb-2" style="color: rgba(255,255,255,0.9);">Employment Rate</h6>
                        <h2 class="mb-0"><?php echo $stats['employment_rate']; ?>%</h2>
                        <small style="color: rgba(255,255,255,0.8);">
                            <?php echo $stats['employed']; ?> employed
                        </small>
                    </div>
                    <div class="d-none d-md-block" style="font-size: 3rem; opacity: 0.8;">
                        <i class="bi bi-briefcase"></i>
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
                        <h6 class="mb-2" style="color: rgba(0,32,96,0.9);">Working Abroad (OFW)</h6>
                        <h2 class="mb-0"><?php echo $location_stats['abroad']; ?></h2>
                        <small style="color: rgba(0,32,96,0.8);">
                            Alumni overseas
                        </small>
                    </div>
                    <div class="d-none d-md-block" style="font-size: 3rem; opacity: 0.8;">
                        <i class="bi bi-globe-asia-australia"></i>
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
                        <h6 class="mb-2" style="color: rgba(255,255,255,0.9);">Working Locally</h6>
                        <h2 class="mb-0"><?php echo $location_stats['local']; ?></h2>
                        <small style="color: rgba(255,255,255,0.8);">
                            Alumni in PH
                        </small>
                    </div>
                    <div class="d-none d-md-block" style="font-size: 3rem; opacity: 0.8;">
                        <i class="bi bi-geo-alt"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!--employment status -->
    <div class="col-lg-4 mb-4">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-pie-chart"></i> Employment Status</h5>
            </div>
            <div class="card-body">
                <canvas id="employmentChart" style="max-height: 300px;"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-4 mb-4">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-globe"></i> Working Location</h5>
            </div>
            <div class="card-body">
                <canvas id="locationChart" style="max-height: 300px;"></canvas>
                <div class="mt-3 text-center">
                    <small class="text-muted">
                        <?php
                        $total_with_location = $location_stats['local'] + $location_stats['abroad'];
                        $abroad_percentage = $total_with_location > 0 ? round(($location_stats['abroad'] / $total_with_location) * 100, 1) : 0;
                        echo $abroad_percentage;
                        ?>% of employed alumni work abroad
                    </small>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4 mb-4">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-flag"></i> Top OFW Countries</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($ofw_countries)): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($ofw_countries as $country): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span>🌍 <?php echo htmlspecialchars($country['work_country']); ?></span>
                                <span class="badge bg-primary rounded-pill"><?php echo $country['count']; ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted text-center py-4">
                        <i class="bi bi-inbox" style="font-size: 2rem;"></i><br>
                        No OFW data available
                    </p>
                <?php endif; ?>
                <div class="mt-3">
                    <a href="analytics.php" class="btn btn-sm btn-outline-primary w-100">
                        <i class="bi bi-bar-chart"></i> View Detailed Analytics
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-lightning"></i> Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-6 col-md-3">
                        <a href="manage_alumni.php" class="btn w-100 py-3 text-white"
                           style="background-color: #0033A0; border: none;">
                            <i class="bi bi-people fs-3 d-block mb-2"></i>
                            <small>View All Alumni</small>
                        </a>
                    </div>
                    <div class="col-6 col-md-3">
                        <a href="send_reminders.php" class="btn w-100 py-3 text-white"
                           style="background-color: #ED1C24; border: none;">
                            <i class="bi bi-envelope fs-3 d-block mb-2"></i>
                            <small>Send Reminder</small>
                        </a>
                    </div>
                    <div class="col-6 col-md-3">
                        <a href="reports.php" class="btn w-100 py-3"
                           style="background-color: #FDB913; color: #002060; border: none;">
                            <i class="bi bi-download fs-3 d-block mb-2"></i>
                            <small>Export Report</small>
                        </a>
                    </div>
                    <div class="col-6 col-md-3">
                        <a href="analytics.php" class="btn w-100 py-3 text-white"
                           style="background-color: #0033A0; border: none;">
                            <i class="bi bi-graph-up fs-3 d-block mb-2"></i>
                            <small>View Analytics</small>
                        </a>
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
                <h5 class="mb-0"><i class="bi bi-person-plus"></i> Recent Alumni Registrations</h5>
                <a href="manage_alumni.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Course</th>
                                <th>Registered</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            mysqli_data_seek($recent_alumni, 0);
                            if (mysqli_num_rows($recent_alumni) > 0):
                            ?>
                                <?php while ($alumni = mysqli_fetch_assoc($recent_alumni)): ?>
                                    <tr>
                                        <td>
                                            <?php
                                            $name = trim($alumni['first_name'] . ' ' . $alumni['last_name']);
                                            echo htmlspecialchars($name ?: 'N/A');
                                            ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($alumni['email']); ?></td>
                                        <td><?php echo htmlspecialchars($alumni['course_completed'] ?: 'Not specified'); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($alumni['created_at'])); ?></td>
                                        <td>
                                            <a href="manage_alumni.php?view=<?php echo $alumni['user_id']; ?>"
                                               class="btn btn-sm btn-outline-primary">
                                                <i class="bi bi-eye"></i> View
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">
                                        No recent registrations
                                    </td>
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
                <h6 class="mb-0"><i class="bi bi-person-plus"></i> Recent Alumni</h6>
                <a href="manage_alumni.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
        </div>

        <?php
        mysqli_data_seek($recent_alumni, 0);
        if (mysqli_num_rows($recent_alumni) > 0):
            while ($alumni = mysqli_fetch_assoc($recent_alumni)):
                $name = trim($alumni['first_name'] . ' ' . $alumni['last_name']);
        ?>
            <div class="card mb-3">
                <div class="card-body">
                    <h6 class="mb-2">
                        <i class="bi bi-person-circle"></i>
                        <?php echo htmlspecialchars($name ?: 'N/A'); ?>
                    </h6>

                    <div class="mb-2">
                        <small class="text-muted d-block"><i class="bi bi-envelope"></i> Email:</small>
                        <strong><?php echo htmlspecialchars($alumni['email']); ?></strong>
                    </div>

                    <div class="mb-2">
                        <small class="text-muted d-block"><i class="bi bi-mortarboard"></i> Course:</small>
                        <strong><?php echo htmlspecialchars($alumni['course_completed'] ?: 'Not specified'); ?></strong>
                    </div>

                    <div class="mb-3">
                        <small class="text-muted d-block"><i class="bi bi-calendar"></i> Registered:</small>
                        <strong><?php echo date('M d, Y', strtotime($alumni['created_at'])); ?></strong>
                    </div>

                    <a href="manage_alumni.php?view=<?php echo $alumni['user_id']; ?>"
                       class="btn btn-outline-primary btn-sm w-100">
                        <i class="bi bi-eye"></i> View Profile
                    </a>
                </div>
            </div>
        <?php
            endwhile;
        else:
        ?>
            <div class="card">
                <div class="card-body text-center py-4">
                    <i class="bi bi-inbox" style="font-size: 3rem; color: #ccc;"></i>
                    <p class="text-muted mt-2">No recent registrations</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {

    const ctx = document.getElementById('employmentChart');

    <?php
    $emp_data = [];
    $emp_labels = [];
    mysqli_data_seek($employment_stats, 0);
    while ($row = mysqli_fetch_assoc($employment_stats)) {
        $emp_labels[] = $row['employment_status'];
        $emp_data[] = $row['count'];
    }
    ?>

    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode($emp_labels); ?>,
            datasets: [{
                data: <?php echo json_encode($emp_data); ?>,
                backgroundColor: [
                    '#198754',
                    '#0dcaf0',
                    '#ffc107',
                    '#dc3545',
                    '#6c757d'
                ],
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    position: 'bottom',
                }
            }
        }
    });
    const locationCtx = document.getElementById('locationChart');
    new Chart(locationCtx, {
        type: 'pie',
        data: {
            labels: ['Working Locally', 'Working Abroad (OFW)', 'Not Specified'],
            datasets: [{
                data: [
                    <?php echo $location_stats['local']; ?>,
                    <?php echo $location_stats['abroad']; ?>,
                    <?php echo $location_stats['not_specified']; ?>
                ],
                backgroundColor: [
                    '#0dcaf0',
                    '#ffc107',
                    '#6c757d'
                ],
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    position: 'bottom',
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            let label = context.label || '';
                            let value = context.parsed;
                            let total = <?php echo $location_stats['local'] + $location_stats['abroad'] + $location_stats['not_specified']; ?>;
                            let percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                            return label + ': ' + value + ' (' + percentage + '%)';
                        }
                    }
                }
            }
        }
    });
});
</script>

<?php include 'includes/footer.php'; ?>