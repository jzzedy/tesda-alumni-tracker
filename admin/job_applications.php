<?php

require_once '../config/config.php';
require_once '../includes/session.php';
require_once '../includes/job_helper.php';

require_role('admin');

$current_page = 'jobs';
$page_title = 'Job Applications';

$job_id = isset($_GET['job_id']) ? intval($_GET['job_id']) : 0;
if ($job_id > 0) {
    $job = get_job_by_id($conn, $job_id);
    
    if (!$job) {
        $_SESSION['error_message'] = 'Job not found.';
        header('Location: jobs.php');
        exit();
    }
} else {
    $_SESSION['error_message'] = 'Invalid job ID.';
    header('Location: jobs.php');
    exit();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_status' && isset($_POST['application_id']) && isset($_POST['status'])) {
        $application_id = intval($_POST['application_id']);
        $status = clean_input($_POST['status']);
        $notes = isset($_POST['notes']) ? clean_input($_POST['notes']) : null;
        
        if (update_application_status($conn, $application_id, $status, $notes)) {
            log_activity($conn, $_SESSION['user_id'], 'Updated Application Status', "Changed application #$application_id to $status", 'job_applications', $application_id);
            
            $_SESSION['success_message'] = 'Application status updated successfully!';
        } else {
            $_SESSION['error_message'] = 'Failed to update application status.';
        }
        
        header("Location: job_applications.php?job_id=$job_id");
        exit();
    }
}
$applications = get_job_applications($conn, $job_id);

include 'includes/header.php';
?>

<style>
.application-card {
    transition: transform 0.2s, box-shadow 0.2s;
    border-left: 4px solid #0d6efd;
}

.application-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.status-badge {
    font-size: 0.875rem;
    padding: 0.35rem 0.75rem;
}

.applicant-info {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.applicant-avatar {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.5rem;
    font-weight: bold;
}

.application-details {
    font-size: 0.9rem;
}

.resume-link {
    display: inline-block;
    padding: 0.25rem 0.75rem;
    background: #f8f9fa;
    border-radius: 4px;
    text-decoration: none;
    color: #495057;
    transition: background 0.2s;
}

.resume-link:hover {
    background: #e9ecef;
    color: #0d6efd;
}

.cover-letter-box {
    background: #f8f9fa;
    border-left: 3px solid #0d6efd;
    padding: 1rem;
    border-radius: 4px;
    font-size: 0.9rem;
    white-space: pre-wrap;
}

.notes-box {
    background: #fff3cd;
    border-left: 3px solid #ffc107;
    padding: 0.75rem;
    border-radius: 4px;
    font-size: 0.875rem;
}
</style>

<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                    <div>
                        <h4 class="mb-1"><?php echo htmlspecialchars($job['job_title']); ?></h4>
                        <p class="text-muted mb-2">
                            <i class="bi bi-building"></i> <?php echo htmlspecialchars($job['company_name']); ?> • 
                            <i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($job['location']); ?> •
                            <span class="badge bg-info"><?php echo htmlspecialchars($job['employment_type']); ?></span>
                        </p>
                        <p class="mb-0">
                            <span class="badge bg-<?php echo $job['is_active'] ? 'success' : 'secondary'; ?>">
                                <?php echo $job['is_active'] ? 'Active' : 'Inactive'; ?>
                            </span>
                            <span class="badge bg-primary ms-2">
                                <?php echo $job['application_count']; ?> Applications
                            </span>
                        </p>
                    </div>
                    <div class="text-end">
                        <a href="edit_job.php?id=<?php echo $job_id; ?>" class="btn btn-outline-primary btn-sm mb-2">
                            <i class="bi bi-pencil"></i> Edit Job
                        </a>
                        <br>
                        <a href="jobs.php" class="btn btn-outline-info btn-sm">
                            <i class="bi bi-arrow-left"></i> Back to Jobs
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (isset($_SESSION['success_message'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="bi bi-check-circle"></i> <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($_SESSION['error_message'])): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="bi bi-exclamation-triangle"></i> <?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<div class="row">
    <div class="col-12">
        <?php if (mysqli_num_rows($applications) > 0): ?>
            <?php while ($app = mysqli_fetch_assoc($applications)): ?>
                <div class="card application-card mb-3">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8 mb-3 mb-md-0">
                                <div class="applicant-info mb-3">
                                    <div class="applicant-avatar">
                                        <?php 
                                        $initials = '';
                                        if ($app['first_name']) {
                                            $initials = strtoupper(substr($app['first_name'], 0, 1));
                                            if ($app['last_name']) {
                                                $initials .= strtoupper(substr($app['last_name'], 0, 1));
                                            }
                                        } else {
                                            $initials = '?';
                                        }
                                        echo $initials;
                                        ?>
                                    </div>
                                    <div>
                                        <h5 class="mb-1">
                                            <?php 
                                            if ($app['first_name'] && $app['last_name']) {
                                                echo htmlspecialchars($app['first_name'] . ' ' . $app['last_name']);
                                            } else {
                                                echo htmlspecialchars($app['email']);
                                            }
                                            ?>
                                        </h5>
                                        <div class="application-details text-muted">
                                            <div><i class="bi bi-envelope"></i> <?php echo htmlspecialchars($app['email']); ?></div>
                                            <?php if ($app['contact_number']): ?>
                                                <div><i class="bi bi-phone"></i> <?php echo htmlspecialchars($app['contact_number']); ?></div>
                                            <?php endif; ?>
                                            <?php if ($app['course_completed']): ?>
                                                <div><i class="bi bi-mortarboard"></i> <?php echo htmlspecialchars($app['course_completed']); ?></div>
                                            <?php endif; ?>
                                            <?php if ($app['employment_status']): ?>
                                                <div><i class="bi bi-briefcase"></i> <?php echo htmlspecialchars($app['employment_status']); ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <?php if ($app['cover_letter']): ?>
                                    <div class="mb-3">
                                        <strong class="d-block mb-2"><i class="bi bi-file-text"></i> Cover Letter:</strong>
                                        <div class="cover-letter-box">
                                            <?php echo nl2br(htmlspecialchars($app['cover_letter'])); ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <?php if ($app['resume_path']): ?>
                                    <div class="mb-2">
                                        <strong><i class="bi bi-paperclip"></i> Resume:</strong>
                                        <a href="../<?php echo htmlspecialchars($app['resume_path']); ?>" 
                                           target="_blank" 
                                           class="resume-link ms-2">
                                            <i class="bi bi-download"></i> Download Resume
                                        </a>
                                    </div>
                                <?php endif; ?>
                                <?php if ($app['notes']): ?>
                                    <div class="mt-3">
                                        <strong class="d-block mb-2"><i class="bi bi-sticky"></i> Admin Notes:</strong>
                                        <div class="notes-box">
                                            <?php echo nl2br(htmlspecialchars($app['notes'])); ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-4">
                                <div class="text-end mb-3">
                                    <small class="text-muted d-block mb-1">Applied:</small>
                                    <small class="text-muted"><?php echo date('M d, Y g:i A', strtotime($app['applied_at'])); ?></small>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label small"><strong>Current Status:</strong></label>
                                    <?php
                                    $status_colors = [
                                        'Pending' => 'warning',
                                        'Reviewed' => 'info',
                                        'Shortlisted' => 'primary',
                                        'Rejected' => 'danger',
                                        'Hired' => 'success'
                                    ];
                                    $color = $status_colors[$app['status']] ?? 'secondary';
                                    ?>
                                    <div class="mb-2">
                                        <span class="badge bg-<?php echo $color; ?> status-badge w-100">
                                            <?php echo $app['status']; ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <button type="button" 
                                        class="btn btn-primary btn-sm w-100" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#statusModal<?php echo $app['application_id']; ?>">
                                    <i class="bi bi-pencil-square"></i> Update Status
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal fade" id="statusModal<?php echo $app['application_id']; ?>" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <form method="POST" action="">
                                <div class="modal-header">
                                    <h5 class="modal-title">Update Application Status</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <input type="hidden" name="action" value="update_status">
                                    <input type="hidden" name="application_id" value="<?php echo $app['application_id']; ?>">
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Applicant</label>
                                        <input type="text" class="form-control" 
                                               value="<?php echo htmlspecialchars(($app['first_name'] ?? '') . ' ' . ($app['last_name'] ?? '')); ?>" 
                                               readonly>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">New Status <span class="text-danger">*</span></label>
                                        <select name="status" class="form-select" required>
                                            <option value="Pending" <?php echo ($app['status'] == 'Pending') ? 'selected' : ''; ?>>Pending</option>
                                            <option value="Reviewed" <?php echo ($app['status'] == 'Reviewed') ? 'selected' : ''; ?>>Reviewed</option>
                                            <option value="Shortlisted" <?php echo ($app['status'] == 'Shortlisted') ? 'selected' : ''; ?>>Shortlisted</option>
                                            <option value="Rejected" <?php echo ($app['status'] == 'Rejected') ? 'selected' : ''; ?>>Rejected</option>
                                            <option value="Hired" <?php echo ($app['status'] == 'Hired') ? 'selected' : ''; ?>>Hired</option>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Admin Notes (Optional)</label>
                                        <textarea name="notes" class="form-control" rows="3" 
                                                  placeholder="Add any notes about this application..."><?php echo htmlspecialchars($app['notes'] ?? ''); ?></textarea>
                                        <small class="text-muted">These notes are only visible to admins.</small>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-primary">Update Status</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="card">
                <div class="card-body text-center py-5">
                    <i class="bi bi-inbox" style="font-size: 4rem; color: #ccc;"></i>
                    <h5 class="mt-3 text-muted">No Applications Yet</h5>
                    <p class="text-muted">This job hasn't received any applications yet.</p>
                    <a href="jobs.php" class="btn btn-outline-info mt-2">
                        <i class="bi bi-arrow-left"></i> Back to Jobs
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
