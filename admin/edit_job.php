<?php

require_once '../config/config.php';
require_once '../includes/session.php';
require_once '../includes/job_helper.php';

require_role('admin');

$current_page = 'jobs';
$page_title = 'Edit Job';

$errors = [];
$job_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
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
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $job_title = clean_input($_POST['job_title']);
    $company_name = clean_input($_POST['company_name']);
    $job_description = clean_input($_POST['job_description']);
    $requirements = clean_input($_POST['requirements']);
    $location = clean_input($_POST['location']);
    $salary_range = clean_input($_POST['salary_range']);
    $employment_type = clean_input($_POST['employment_type']);
    $application_deadline = clean_input($_POST['application_deadline']);
    $contact_info = clean_input($_POST['contact_info']);

    if (empty($job_title)) {
        $errors[] = 'Job title is required.';
    }

    if (empty($company_name)) {
        $errors[] = 'Company name is required.';
    }

    if (empty($job_description)) {
        $errors[] = 'Job description is required.';
    }

    if (empty($requirements)) {
        $errors[] = 'Requirements and qualifications are required.';
    }

    if (empty($location)) {
        $errors[] = 'Location is required.';
    }

    if (empty($salary_range)) {
        $errors[] = 'Salary range is required.';
    }

    if (empty($employment_type)) {
        $errors[] = 'Employment type is required.';
    }

    if (empty($application_deadline)) {
        $errors[] = 'Application deadline is required.';
    }

    if (empty($contact_info)) {
        $errors[] = 'Contact information is required.';
    }
    if (!empty($application_deadline) && strtotime($application_deadline) < strtotime('today')) {
        $errors[] = 'Application deadline must be a future date.';
    }
    if (empty($errors)) {
        $stmt = mysqli_prepare($conn, "
            UPDATE job_posts 
            SET job_title = ?, 
                company_name = ?, 
                job_description = ?, 
                requirements = ?, 
                location = ?, 
                salary_range = ?, 
                employment_type = ?, 
                application_deadline = ?, 
                contact_info = ?
            WHERE job_id = ?
        ");
        
        mysqli_stmt_bind_param($stmt, "sssssssssi", 
            $job_title, 
            $company_name, 
            $job_description, 
            $requirements, 
            $location, 
            $salary_range, 
            $employment_type, 
            $application_deadline, 
            $contact_info,
            $job_id
        );
        
        if (mysqli_stmt_execute($stmt)) {
            log_activity($conn, $_SESSION['user_id'], 'Updated Job Post', "Updated job: $job_title at $company_name", 'job_posts', $job_id);
            
            $_SESSION['success_message'] = 'Job updated successfully!';
            header('Location: jobs.php');
            exit();
        } else {
            $errors[] = 'Failed to update job. Please try again.';
        }
    }
}

include 'includes/header.php';
?>

<style>
.form-label {
    font-weight: 600;
}

.required {
    color: #dc3545;
}

.char-count {
    font-size: 0.875rem;
    color: #6c757d;
}

textarea {
    resize: vertical;
}

.job-info-badge {
    font-size: 0.875rem;
    padding: 0.35rem 0.65rem;
}
</style>
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-white">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="mb-0"><i class="bi bi-pencil-square"></i> Edit Job Post</h5>
                        <small class="text-muted">Job ID: #<?php echo $job_id; ?></small>
                    </div>
                    <a href="jobs.php" class="btn btn-sm btn-outline-info">
                        <i class="bi bi-arrow-left"></i> Back to Jobs
                    </a>
                </div>
            </div>
            <div class="card-body">
                <div class="alert alert-info">
                    <div class="d-flex justify-content-between align-items-center flex-wrap">
                        <div>
                            <strong><i class="bi bi-info-circle"></i> Current Status:</strong>
                            <span class="badge bg-<?php echo $job['is_active'] ? 'success' : 'secondary'; ?> job-info-badge ms-2">
                                <?php echo $job['is_active'] ? 'Active' : 'Inactive'; ?>
                            </span>
                            <span class="badge bg-primary job-info-badge ms-1">
                                <?php echo $job['application_count']; ?> Applications
                            </span>
                        </div>
                        <small class="text-muted">Posted: <?php echo date('M d, Y', strtotime($job['created_at'])); ?></small>
                    </div>
                </div>
                
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <strong><i class="bi bi-exclamation-triangle"></i> Please fix the following errors:</strong>
                        <ul class="mb-0 mt-2">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo $error; ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" id="jobForm">
                    <div class="row mb-4">
                        <div class="col-12">
                            <h6 class="border-bottom pb-2 mb-3"><i class="bi bi-info-circle"></i> Basic Information</h6>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="job_title" class="form-label">Job Title <span class="required">*</span></label>
                            <input type="text" class="form-control" id="job_title" name="job_title" 
                                   value="<?php echo htmlspecialchars($_POST['job_title'] ?? $job['job_title']); ?>" 
                                   placeholder="e.g., Web Developer" required maxlength="100">
                            <small class="char-count">
                                <span id="title_count"><?php echo strlen($job['job_title']); ?></span>/100 characters
                            </small>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="company_name" class="form-label">Company Name <span class="required">*</span></label>
                            <input type="text" class="form-control" id="company_name" name="company_name" 
                                   value="<?php echo htmlspecialchars($_POST['company_name'] ?? $job['company_name']); ?>" 
                                   placeholder="e.g., ABC Corporation" required maxlength="100">
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label for="employment_type" class="form-label">Employment Type <span class="required">*</span></label>
                            <select class="form-select" id="employment_type" name="employment_type" required>
                                <option value="">Select Type</option>
                                <?php 
                                $current_type = $_POST['employment_type'] ?? $job['employment_type'];
                                $types = ['Full-time', 'Part-time', 'Contract'];
                                foreach ($types as $type): 
                                ?>
                                    <option value="<?php echo $type; ?>" <?php echo ($current_type == $type) ? 'selected' : ''; ?>>
                                        <?php echo $type; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label for="location" class="form-label">Location <span class="required">*</span></label>
                            <select class="form-select" id="location" name="location" required>
                                <option value="">Select Municipality</option>
                                <?php
                                $current_location = $_POST['location'] ?? $job['location'];
                                $municipalities = ['Baler', 'Casiguran', 'Dilasag', 'Dinalungan', 'Dingalan', 'Dipaculao', 'Maria Aurora', 'San Luis'];
                                foreach ($municipalities as $municipality):
                                ?>
                                    <option value="<?php echo $municipality; ?>" <?php echo ($current_location == $municipality) ? 'selected' : ''; ?>>
                                        <?php echo $municipality; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label for="salary_range" class="form-label">Salary Range <span class="required">*</span></label>
                            <select class="form-select" id="salary_range" name="salary_range" required>
                                <option value="">Select Salary Range</option>
                                <?php
                                $current_salary = $_POST['salary_range'] ?? $job['salary_range'];
                                $salary_ranges = [
                                    '5,000 - 10,000' => '₱5,000 - ₱10,000',
                                    '10,001 - 15,000' => '₱10,001 - ₱15,000',
                                    '15,001 - 20,000' => '₱15,001 - ₱20,000',
                                    '20,001 - 25,000' => '₱20,001 - ₱25,000',
                                    '25,001 - 30,000' => '₱25,001 - ₱30,000',
                                    '30,001 - 40,000' => '₱30,001 - ₱40,000',
                                    '40,001 - 50,000' => '₱40,001 - ₱50,000',
                                    'Above 50,000' => 'Above ₱50,000'
                                ];
                                foreach ($salary_ranges as $value => $display):
                                ?>
                                    <option value="<?php echo $value; ?>" <?php echo ($current_salary == $value) ? 'selected' : ''; ?>>
                                        <?php echo $display; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <!-- job details -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <h6 class="border-bottom pb-2 mb-3"><i class="bi bi-file-text"></i> Job Details</h6>
                        </div>
                        
                        <div class="col-12 mb-3">
                            <label for="job_description" class="form-label">Job Description <span class="required">*</span></label>
                            <textarea class="form-control" id="job_description" name="job_description" rows="6" 
                                      placeholder="Describe the job responsibilities, duties, and what the position entails..." required><?php echo htmlspecialchars($_POST['job_description'] ?? $job['job_description']); ?></textarea>
                            <small class="text-muted">Provide a clear and detailed description of the job role.</small>
                        </div>
                        
                        <div class="col-12 mb-3">
                            <label for="requirements" class="form-label">Requirements & Qualifications <span class="required">*</span></label>
                            <textarea class="form-control" id="requirements" name="requirements" rows="6"
                                      placeholder="List the required qualifications, skills, experience, and education..." required><?php echo htmlspecialchars($_POST['requirements'] ?? $job['requirements']); ?></textarea>
                            <small class="text-muted">
                                <i class="bi bi-lightbulb"></i> Tip: Use bullet points for better readability (e.g., - Bachelor's degree in IT)
                            </small>
                        </div>
                    </div>
                    
                    <div class="row mb-4">
                        <div class="col-12">
                            <h6 class="border-bottom pb-2 mb-3"><i class="bi bi-calendar-check"></i> Application Information</h6>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="application_deadline" class="form-label">Application Deadline <span class="required">*</span></label>
                            <input type="date" class="form-control" id="application_deadline" name="application_deadline"
                                   value="<?php echo htmlspecialchars($_POST['application_deadline'] ?? $job['application_deadline']); ?>"
                                   min="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="contact_info" class="form-label">Contact Information <span class="required">*</span></label>
                            <textarea class="form-control" id="contact_info" name="contact_info" rows="3" 
                                      placeholder="Email, phone number, or application instructions..." required><?php echo htmlspecialchars($_POST['contact_info'] ?? $job['contact_info']); ?></textarea>
                            <small class="text-muted">How should applicants contact you or where to send applications?</small>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-12">
                            <hr>
                            <div class="d-flex justify-content-between align-items-center">
                                <a href="jobs.php" class="btn btn-secondary">
                                    <i class="bi bi-x-circle"></i> Cancel
                                </a>
                                <div>
                                    <a href="job_applications.php?job_id=<?php echo $job_id; ?>" class="btn btn-info me-2">
                                        <i class="bi bi-people"></i> View Applications (<?php echo $job['application_count']; ?>)
                                    </a>
                                    <button type="submit" class="btn btn-primary btn-lg">
                                        <i class="bi bi-check-circle"></i> Update Job
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-white">
                <h6 class="mb-0"><i class="bi bi-clock-history"></i> Job History</h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <tbody>
                            <tr>
                                <td><strong>Created:</strong></td>
                                <td><?php echo date('F d, Y \a\t g:i A', strtotime($job['created_at'])); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Posted By:</strong></td>
                                <td><?php echo htmlspecialchars($job['posted_by_email']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Total Views:</strong></td>
                                <td><?php echo $job['application_count']; ?> applications received</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="alertModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header" id="alertModalHeader">
                <h5 class="modal-title" id="alertModalTitle"><i class="bi bi-exclamation-circle"></i> Validation Error</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p id="alertModalMessage"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal">OK</button>
            </div>
        </div>
    </div>
</div>

<script>
function showAlertModal(title, message, type) {
    document.getElementById('alertModalTitle').innerHTML = '<i class="bi bi-exclamation-circle"></i> ' + title;
    document.getElementById('alertModalMessage').textContent = message;
    document.getElementById('alertModalHeader').className = 'modal-header bg-' + type + ' text-white';
    const modal = new bootstrap.Modal(document.getElementById('alertModal'));
    modal.show();
}
const titleInput = document.getElementById('job_title');
const titleCount = document.getElementById('title_count');

titleInput.addEventListener('input', function() {
    titleCount.textContent = this.value.length;
});

document.getElementById('jobForm').addEventListener('submit', function(e) {
    const jobTitle = document.getElementById('job_title').value.trim();
    const companyName = document.getElementById('company_name').value.trim();
    const jobDescription = document.getElementById('job_description').value.trim();
    const location = document.getElementById('location').value.trim();
    const employmentType = document.getElementById('employment_type').value;
    const contactInfo = document.getElementById('contact_info').value.trim();

    if (!jobTitle || !companyName || !jobDescription || !location || !employmentType || !contactInfo) {
        e.preventDefault();
        showAlertModal('Required Fields', 'Please fill in all required fields marked with *', 'warning');
        return false;
    }

    if (jobDescription.length < 50) {
        e.preventDefault();
        showAlertModal('Description Too Short', 'Job description should be at least 50 characters long.', 'warning');
        return false;
    }

    return true;
});
document.getElementById('application_deadline').setAttribute('min', '<?php echo date('Y-m-d'); ?>');
</script>

<?php include 'includes/footer.php'; ?>