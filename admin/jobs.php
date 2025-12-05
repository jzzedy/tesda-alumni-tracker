<?php

require_once '../config/config.php';
require_once '../includes/session.php';
require_once '../includes/job_helper.php';

require_role('admin');

$current_page = 'jobs';
$page_title = 'Job Management';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'toggle_status' && isset($_POST['job_id'])) {
            if (toggle_job_status($conn, $_POST['job_id'])) {
                $_SESSION['success_message'] = 'Job status updated successfully!';
            } else {
                $_SESSION['error_message'] = 'Failed to update job status.';
            }
        } elseif ($_POST['action'] === 'delete' && isset($_POST['job_id'])) {
            if (delete_job_post($conn, $_POST['job_id'])) {
                $_SESSION['success_message'] = 'Job post deleted successfully!';
            } else {
                $_SESSION['error_message'] = 'Failed to delete job post.';
            }
        }
        header('Location: jobs.php');
        exit();
    }
}

$jobs = get_all_jobs($conn);
$job_stats = get_job_statistics($conn);

include 'includes/header.php';
?>

<style>
:root {
    --tesda-blue: #0038a8;
    --tesda-yellow: #fdb913;
    --tesda-green: #198754;
    --tesda-orange: #fd7e14;
}

.job-card {
    transition: transform 0.2s, box-shadow 0.2s;
}

.job-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 16px rgba(0,0,0,0.15);
}

.badge-employment {
    font-size: 0.875rem;
}

.job-management-card {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
}

.badge-fulltime {
    background-color: #198754 !important;
    color: white;
}

.badge-parttime {
    background-color: #0dcaf0 !important;
    color: white;
}

.badge-contract {
    background-color: #fd7e14 !important;
    color: white;
}

.job-stat-card {
    text-align: center;
    transition: transform 0.2s, box-shadow 0.2s;
}

.job-stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

.job-stat-card i {
    color: white !important;
}

.job-stat-card h3 {
    color: white;
}

.job-stat-card p {
    color: rgba(255, 255, 255, 0.9);
}

.job-stat-blue {
    background-color: var(--tesda-blue);
}

.job-stat-green {
    background-color: var(--tesda-green);
}

.job-stat-cyan {
    background-color: #0dcaf0;
}

.job-stat-yellow {
    background-color: var(--tesda-yellow);
}
</style>
<div class="row mb-4">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h4 class="mb-0"><i class="bi bi-briefcase"></i> Job Management</h4>
                <small class="text-muted">Manage job postings and applications</small>
            </div>
            <div>
                <a href="post_job.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i> Post New Job
                </a>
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
<div class="row mb-4">
    <div class="col-md-3 mb-3">
        <div class="card job-stat-card job-stat-blue">
            <div class="card-body">
                <i class="bi bi-briefcase" style="font-size: 2rem;"></i>
                <h3 class="mt-2 mb-0"><?php echo number_format($job_stats['total_jobs']); ?></h3>
                <p class="mb-0">Total Jobs</p>
            </div>
        </div>
    </div>

    <div class="col-md-3 mb-3">
        <div class="card job-stat-card job-stat-green">
            <div class="card-body">
                <i class="bi bi-check-circle" style="font-size: 2rem;"></i>
                <h3 class="mt-2 mb-0"><?php echo number_format($job_stats['active_jobs']); ?></h3>
                <p class="mb-0">Active Jobs</p>
            </div>
        </div>
    </div>

    <div class="col-md-3 mb-3">
        <div class="card job-stat-card job-stat-cyan">
            <div class="card-body">
                <i class="bi bi-file-earmark-text" style="font-size: 2rem;"></i>
                <h3 class="mt-2 mb-0"><?php echo number_format($job_stats['total_applications']); ?></h3>
                <p class="mb-0">Applications</p>
            </div>
        </div>
    </div>

    <div class="col-md-3 mb-3">
        <div class="card job-stat-card job-stat-yellow">
            <div class="card-body">
                <i class="bi bi-person-check" style="font-size: 2rem;"></i>
                <h3 class="mt-2 mb-0"><?php echo number_format($job_stats['hired']); ?></h3>
                <p class="mb-0">Hired</p>
            </div>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-12">
        <div class="card job-management-card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-list-ul"></i> All Job Posts</h5>
            </div>
            <div class="card-body p-0">
                <?php if (mysqli_num_rows($jobs) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Job Title</th>
                                    <th>Company</th>
                                    <th>Type</th>
                                    <th>Location</th>
                                    <th>Applications</th>
                                    <th>Deadline</th>
                                    <th>Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($job = mysqli_fetch_assoc($jobs)): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($job['job_title']); ?></strong>
                                        <br><small class="text-muted">Posted <?php echo date('M d, Y', strtotime($job['created_at'])); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($job['company_name']); ?></td>
                                    <td>
                                        <?php
                                        $badge_class = 'badge badge-employment ';
                                        switch($job['employment_type']) {
                                            case 'Full-time':
                                                $badge_class .= 'badge-fulltime';
                                                break;
                                            case 'Part-time':
                                                $badge_class .= 'badge-parttime';
                                                break;
                                            case 'Contract':
                                                $badge_class .= 'badge-contract';
                                                break;
                                            default:
                                                $badge_class .= 'bg-secondary';
                                        }
                                        ?>
                                        <span class="<?php echo $badge_class; ?>">
                                            <?php echo htmlspecialchars($job['employment_type']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($job['location']); ?></td>
                                    <td>
                                        <a href="job_applications.php?job_id=<?php echo $job['job_id']; ?>" class="btn btn-sm btn-outline-primary">
                                            <?php echo $job['application_count']; ?> 
                                            <i class="bi bi-file-earmark-text"></i>
                                        </a>
                                    </td>
                                    <td>
                                        <?php if ($job['application_deadline']): ?>
                                            <?php 
                                            $deadline = strtotime($job['application_deadline']);
                                            $is_expired = $deadline < time();
                                            ?>
                                            <span class="<?php echo $is_expired ? 'text-danger' : 'text-muted'; ?>">
                                                <?php echo date('M d, Y', $deadline); ?>
                                                <?php if ($is_expired): ?>
                                                    <br><small>(Expired)</small>
                                                <?php endif; ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted">No deadline</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="job_id" value="<?php echo $job['job_id']; ?>">
                                            <button type="submit" class="btn btn-sm <?php echo $job['is_active'] ? 'btn-success' : 'btn-secondary'; ?>">
                                                <?php echo $job['is_active'] ? 'Active' : 'Inactive'; ?>
                                            </button>
                                        </form>
                                    </td>
                                    <td class="text-end">
                                        <a href="edit_job.php?id=<?php echo $job['job_id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="job_applications.php?job_id=<?php echo $job['job_id']; ?>" class="btn btn-sm btn-outline-info" title="View Applications">
                                            <i class="bi bi-people"></i>
                                        </a>
                                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="confirmDelete(<?php echo $job['job_id']; ?>)" title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="bi bi-briefcase" style="font-size: 4rem; color: #ccc;"></i>
                        <h5 class="mt-3 text-muted">No job posts yet</h5>
                        <p class="text-muted">Click "Post New Job" to create your first job posting.</p>
                        <a href="post_job.php" class="btn btn-primary mt-2">
                            <i class="bi bi-plus-circle"></i> Post Your First Job
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- delete confirmation modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this job post?</p>
                <p class="text-danger"><strong>Warning:</strong> All applications for this job will also be deleted.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" id="deleteForm">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="job_id" id="deleteJobId">
                    <button type="submit" class="btn btn-danger">Delete</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function confirmDelete(jobId) {
    document.getElementById('deleteJobId').value = jobId;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}
</script>

<?php include 'includes/footer.php'; ?>