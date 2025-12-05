<?php

require_once '../config/config.php';
require_once '../includes/session.php';
require_once '../includes/job_helper.php';

require_role('admin');

$current_page = 'jobs';
$page_title = 'Post New Job';

$errors = [];
$success = '';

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
        $posted_by = $_SESSION['user_id'];
        
        $stmt = mysqli_prepare($conn, "
            INSERT INTO job_posts 
            (posted_by, job_title, company_name, job_description, requirements, location, salary_range, employment_type, application_deadline, contact_info, is_active)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
        ");
        
        mysqli_stmt_bind_param($stmt, "isssssssss", 
            $posted_by, 
            $job_title, 
            $company_name, 
            $job_description, 
            $requirements, 
            $location, 
            $salary_range, 
            $employment_type, 
            $application_deadline, 
            $contact_info
        );
        
        if (mysqli_stmt_execute($stmt)) {
            $job_id = mysqli_insert_id($conn);

            log_activity($conn, $_SESSION['user_id'], 'Created Job Post', "Posted job: $job_title at $company_name", 'job_posts', $job_id);
            
            $_SESSION['success_message'] = 'Job posted successfully!';
            header('Location: jobs.php');
            exit();
        } else {
            $errors[] = 'Failed to post job. Please try again.';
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
</style>
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-white">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-plus-circle"></i> Post New Job</h5>
                    <a href="jobs.php" class="btn btn-sm btn-outline-info">
                        <i class="bi bi-arrow-left"></i> Back to Jobs
                    </a>
                </div>
            </div>
            <div class="card-body">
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
                                   value="<?php echo htmlspecialchars($_POST['job_title'] ?? ''); ?>" 
                                   placeholder="e.g., Web Developer" required maxlength="100">
                            <small class="char-count">
                                <span id="title_count">0</span>/100 characters
                            </small>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="company_name" class="form-label">Company Name <span class="required">*</span></label>
                            <input type="text" class="form-control" id="company_name" name="company_name" 
                                   value="<?php echo htmlspecialchars($_POST['company_name'] ?? ''); ?>" 
                                   placeholder="e.g., ABC Corporation" required maxlength="100">
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label for="employment_type" class="form-label">Employment Type <span class="required">*</span></label>
                            <select class="form-select" id="employment_type" name="employment_type" required>
                                <option value="">Select Type</option>
                                <option value="Full-time" <?php echo (($_POST['employment_type'] ?? '') == 'Full-time') ? 'selected' : ''; ?>>Full-time</option>
                                <option value="Part-time" <?php echo (($_POST['employment_type'] ?? '') == 'Part-time') ? 'selected' : ''; ?>>Part-time</option>
                                <option value="Contract" <?php echo (($_POST['employment_type'] ?? '') == 'Contract') ? 'selected' : ''; ?>>Contract</option>
                            </select>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label for="location" class="form-label">Location <span class="required">*</span></label>
                            <select class="form-select" id="location" name="location" required>
                                <option value="">Select Municipality</option>
                                <option value="Baler" <?php echo (($_POST['location'] ?? '') == 'Baler') ? 'selected' : ''; ?>>Baler</option>
                                <option value="Casiguran" <?php echo (($_POST['location'] ?? '') == 'Casiguran') ? 'selected' : ''; ?>>Casiguran</option>
                                <option value="Dilasag" <?php echo (($_POST['location'] ?? '') == 'Dilasag') ? 'selected' : ''; ?>>Dilasag</option>
                                <option value="Dinalungan" <?php echo (($_POST['location'] ?? '') == 'Dinalungan') ? 'selected' : ''; ?>>Dinalungan</option>
                                <option value="Dingalan" <?php echo (($_POST['location'] ?? '') == 'Dingalan') ? 'selected' : ''; ?>>Dingalan</option>
                                <option value="Dipaculao" <?php echo (($_POST['location'] ?? '') == 'Dipaculao') ? 'selected' : ''; ?>>Dipaculao</option>
                                <option value="Maria Aurora" <?php echo (($_POST['location'] ?? '') == 'Maria Aurora') ? 'selected' : ''; ?>>Maria Aurora</option>
                                <option value="San Luis" <?php echo (($_POST['location'] ?? '') == 'San Luis') ? 'selected' : ''; ?>>San Luis</option>
                            </select>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label for="salary_range" class="form-label">Salary Range <span class="required">*</span></label>
                            <select class="form-select" id="salary_range" name="salary_range" required>
                                <option value="">Select Salary Range</option>
                                <option value="5,000 - 10,000" <?php echo (($_POST['salary_range'] ?? '') == '5,000 - 10,000') ? 'selected' : ''; ?>>₱5,000 - ₱10,000</option>
                                <option value="10,001 - 15,000" <?php echo (($_POST['salary_range'] ?? '') == '10,001 - 15,000') ? 'selected' : ''; ?>>₱10,001 - ₱15,000</option>
                                <option value="15,001 - 20,000" <?php echo (($_POST['salary_range'] ?? '') == '15,001 - 20,000') ? 'selected' : ''; ?>>₱15,001 - ₱20,000</option>
                                <option value="20,001 - 25,000" <?php echo (($_POST['salary_range'] ?? '') == '20,001 - 25,000') ? 'selected' : ''; ?>>₱20,001 - ₱25,000</option>
                                <option value="25,001 - 30,000" <?php echo (($_POST['salary_range'] ?? '') == '25,001 - 30,000') ? 'selected' : ''; ?>>₱25,001 - ₱30,000</option>
                                <option value="30,001 - 40,000" <?php echo (($_POST['salary_range'] ?? '') == '30,001 - 40,000') ? 'selected' : ''; ?>>₱30,001 - ₱40,000</option>
                                <option value="40,001 - 50,000" <?php echo (($_POST['salary_range'] ?? '') == '40,001 - 50,000') ? 'selected' : ''; ?>>₱40,001 - ₱50,000</option>
                                <option value="Above 50,000" <?php echo (($_POST['salary_range'] ?? '') == 'Above 50,000') ? 'selected' : ''; ?>>Above ₱50,000</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-4">
                        <div class="col-12">
                            <h6 class="border-bottom pb-2 mb-3"><i class="bi bi-file-text"></i> Job Details</h6>
                        </div>
                        
                        <div class="col-12 mb-3">
                            <label for="job_description" class="form-label">Job Description <span class="required">*</span></label>
                            <textarea class="form-control" id="job_description" name="job_description" rows="6" 
                                      placeholder="Describe the job responsibilities, duties, and what the position entails..." required><?php echo htmlspecialchars($_POST['job_description'] ?? ''); ?></textarea>
                            <small class="text-muted">Provide a clear and detailed description of the job role.</small>
                        </div>
                        
                        <div class="col-12 mb-3">
                            <label for="requirements" class="form-label">Requirements & Qualifications <span class="required">*</span></label>
                            <textarea class="form-control" id="requirements" name="requirements" rows="6"
                                      placeholder="List the required qualifications, skills, experience, and education..." required><?php echo htmlspecialchars($_POST['requirements'] ?? ''); ?></textarea>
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
                                   value="<?php echo htmlspecialchars($_POST['application_deadline'] ?? ''); ?>"
                                   min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="contact_info" class="form-label">Contact Information <span class="required">*</span></label>
                            <textarea class="form-control" id="contact_info" name="contact_info" rows="3" 
                                      placeholder="Email, phone number, or application instructions..." required><?php echo htmlspecialchars($_POST['contact_info'] ?? ''); ?></textarea>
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
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="bi bi-check-circle"></i> Post Job
                                </button>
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
        <div class="card bg-light">
            <div class="card-body">
                <h6 class="mb-2"><i class="bi bi-eye"></i> Preview Tips</h6>
                <ul class="mb-0 small">
                    <li>Make the job title clear and specific</li>
                    <li>Include key responsibilities in the description</li>
                    <li>List must-have vs nice-to-have requirements separately</li>
                    <li>Be transparent about salary if possible</li>
                    <li>Provide clear application instructions</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- Alert Modal -->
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

//job title counter para di mahaba
document.getElementById('job_title').addEventListener('input', function() {
    document.getElementById('title_count').textContent = this.value.length;
});

document.getElementById('jobForm').addEventListener('submit', function(e) {
    const jobTitle = document.getElementById('job_title').value.trim();
    const companyName = document.getElementById('company_name').value.trim();
    const jobDescription = document.getElementById('job_description').value.trim();
    const requirements = document.getElementById('requirements').value.trim();
    const location = document.getElementById('location').value.trim();
    const salaryRange = document.getElementById('salary_range').value.trim();
    const employmentType = document.getElementById('employment_type').value;
    const applicationDeadline = document.getElementById('application_deadline').value;
    const contactInfo = document.getElementById('contact_info').value.trim();

    if (!jobTitle || !companyName || !jobDescription || !requirements || !location || !salaryRange || !employmentType || !applicationDeadline || !contactInfo) {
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

//deadline sa job
const today = new Date();
today.setDate(today.getDate() + 1);
const minDate = today.toISOString().split('T')[0];
document.getElementById('application_deadline').setAttribute('min', minDate);
</script>

<?php include 'includes/footer.php'; ?>