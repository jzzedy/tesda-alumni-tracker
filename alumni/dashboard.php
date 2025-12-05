<?php
require_once '../config/config.php';
require_once '../includes/session.php';

require_role('alumni');

$current_page = 'dashboard';
$page_title = 'Dashboard';

$user_id = get_user_id();
$stats = [];

$emp_query = mysqli_prepare($conn, "SELECT COUNT(*) as count FROM employment_records WHERE user_id = ?");
mysqli_stmt_bind_param($emp_query, "i", $user_id);
mysqli_stmt_execute($emp_query);
$stats['employment'] = mysqli_fetch_assoc(mysqli_stmt_get_result($emp_query))['count'];

$cert_query = mysqli_prepare($conn, "SELECT COUNT(*) as count FROM certificates WHERE user_id = ?");
mysqli_stmt_bind_param($cert_query, "i", $user_id);
mysqli_stmt_execute($cert_query);
$stats['certificates'] = mysqli_fetch_assoc(mysqli_stmt_get_result($cert_query))['count'];

$rem_query = mysqli_prepare($conn, "SELECT COUNT(*) as count FROM reminders WHERE user_id = ? AND is_read = 0");
mysqli_stmt_bind_param($rem_query, "i", $user_id);
mysqli_stmt_execute($rem_query);
$stats['reminders'] = mysqli_fetch_assoc(mysqli_stmt_get_result($rem_query))['count'];

$profile_query = mysqli_prepare($conn, "SELECT * FROM alumni_profiles WHERE user_id = ?");
mysqli_stmt_bind_param($profile_query, "i", $user_id);
mysqli_stmt_execute($profile_query);
$profile_data = mysqli_fetch_assoc(mysqli_stmt_get_result($profile_query));

$completed_fields = 0;
$total_fields = 11;
$fields_to_check = ['first_name', 'last_name', 'date_of_birth', 'gender', 'contact_number',
                    'address', 'city_municipality', 'course_completed', 'batch_year',
                    'graduation_date', 'employment_status'];

foreach ($fields_to_check as $field) {
    if (!empty($profile_data[$field])) {
        $completed_fields++;
    }
}

$profile_completion = round(($completed_fields / $total_fields) * 100);
$recent_rem = mysqli_prepare($conn, "SELECT * FROM reminders WHERE user_id = ? ORDER BY created_at DESC LIMIT 3");
mysqli_stmt_bind_param($recent_rem, "i", $user_id);
mysqli_stmt_execute($recent_rem);
$recent_reminders = mysqli_stmt_get_result($recent_rem);

include 'includes/header.php';
?>
<div class="row">
    <div class="col-md-4 mb-4">
        <div class="card stat-card h-100 text-white" style="background-color: #0033A0;">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-2" style="color: rgba(255,255,255,0.9);">Employment Records</h6>
                        <h2 class="mb-0"><?php echo $stats['employment']; ?></h2>
                    </div>
                    <div style="font-size: 3rem; opacity: 0.8;">
                        <i class="bi bi-briefcase"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4 mb-4">
        <div class="card stat-card h-100 text-white" style="background-color: #ED1C24;">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-2" style="color: rgba(255,255,255,0.9);">Certificates</h6>
                        <h2 class="mb-0"><?php echo $stats['certificates']; ?></h2>
                    </div>
                    <div style="font-size: 3rem; opacity: 0.8;">
                        <i class="bi bi-file-earmark-text"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4 mb-4">
        <div class="card stat-card h-100" style="background-color: #FDB913; color: #002060;">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-2" style="color: rgba(0,32,96,0.9);">Unread Reminders</h6>
                        <h2 class="mb-0"><?php echo $stats['reminders']; ?></h2>
                    </div>
                    <div style="font-size: 3rem; opacity: 0.8;">
                        <i class="bi bi-bell"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-8 mb-4">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-person-check"></i> Profile Completion</h5>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span>Complete your profile to help us serve you better</span>
                    <strong><?php echo $profile_completion; ?>%</strong>
                </div>
                <div class="progress" style="height: 25px;">
                    <div class="progress-bar <?php echo $profile_completion == 100 ? 'bg-success' : 'bg-primary'; ?>" 
                         role="progressbar" 
                         style="width: <?php echo $profile_completion; ?>%">
                        <?php echo $profile_completion; ?>%
                    </div>
                </div>
                <?php if ($profile_completion < 100): ?>
                    <div class="mt-3">
                        <a href="profile.php" class="btn btn-primary btn-sm">
                            <i class="bi bi-pencil"></i> Complete Profile
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="card mt-4">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-lightning"></i> Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <a href="employment.php" class="btn w-100 py-3 text-white"
                           style="background-color: #0033A0; border: none;">
                            <i class="bi bi-plus-circle" style="font-size: 1.5rem;"></i><br>
                            <small>Add Employment Record</small>
                        </a>
                    </div>
                    <div class="col-md-6">
                        <a href="certificates.php" class="btn w-100 py-3 text-white"
                           style="background-color: #ED1C24; border: none;">
                            <i class="bi bi-upload" style="font-size: 1.5rem;"></i><br>
                            <small>Upload Certificate</small>
                        </a>
                    </div>
                    <div class="col-md-6">
                        <a href="profile.php" class="btn w-100 py-3"
                           style="background-color: #FDB913; color: #002060; border: none;">
                            <i class="bi bi-pencil-square" style="font-size: 1.5rem;"></i><br>
                            <small>Update Profile</small>
                        </a>
                    </div>
                    <div class="col-md-6">
                        <a href="reminders.php" class="btn w-100 py-3 text-white"
                           style="background-color: #0033A0; border: none;">
                            <i class="bi bi-bell" style="font-size: 1.5rem;"></i><br>
                            <small>View Reminders</small>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4 mb-4">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-bell"></i> Recent Reminders</h5>
            </div>
            <div class="card-body">
                <?php if (mysqli_num_rows($recent_reminders) > 0): ?>
                    <div class="list-group list-group-flush">
                        <?php while ($reminder = mysqli_fetch_assoc($recent_reminders)): ?>
                            <div class="list-group-item px-0">
                                <div class="d-flex w-100 justify-content-between">
                                    <h6 class="mb-1"><?php echo htmlspecialchars($reminder['subject']); ?></h6>
                                </div>
                                <p class="mb-1 small text-muted">
                                    <?php echo substr(htmlspecialchars($reminder['message']), 0, 50); ?>...
                                </p>
                                <small class="text-muted">
                                    <?php echo date('M d, Y', strtotime($reminder['created_at'])); ?>
                                </small>
                            </div>
                        <?php endwhile; ?>
                    </div>
                    <div class="mt-3">
                        <a href="reminders.php" class="btn btn-sm btn-outline-primary w-100">
                            View All Reminders
                        </a>
                    </div>
                <?php else: ?>
                    <div class="text-center text-muted py-4">
                        <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                        <p class="mt-2">No reminders yet</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="card mt-4">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-info-circle"></i> Account Info</h5>
            </div>
            <div class="card-body">
                <p class="mb-2"><strong>Email:</strong><br><?php echo htmlspecialchars($profile['email']); ?></p>
                <p class="mb-2"><strong>Member Since:</strong><br>
                    <?php 
                    $created = mysqli_prepare($conn, "SELECT created_at FROM users WHERE user_id = ?");
                    mysqli_stmt_bind_param($created, "i", $user_id);
                    mysqli_stmt_execute($created);
                    $created_result = mysqli_fetch_assoc(mysqli_stmt_get_result($created));
                    echo date('F Y', strtotime($created_result['created_at'])); 
                    ?>
                </p>
                <p class="mb-0"><strong>Status:</strong><br>
                    <span class="badge bg-success">Active</span>
                </p>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>