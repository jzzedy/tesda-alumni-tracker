<?php

require_once '../config/config.php';
require_once '../includes/session.php';
require_once '../includes/job_helper.php';

require_role('alumni');

$current_page = 'jobs';
$page_title = 'Job Details';

$job_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

//get job details
if ($job_id > 0) {
    $job = get_job_by_id($conn, $job_id);
    
    if (!$job) {
        $_SESSION['error_message'] = 'Job not found.';
        header('Location: jobs.php');
        exit();
    }
    
    if (!$job['is_active']) {
        $_SESSION['error_message'] = 'This job posting is no longer active.';
        header('Location: jobs.php');
        exit();
    }

    if ($job['application_deadline'] && strtotime($job['application_deadline']) < strtotime('today')) {
        $_SESSION['error_message'] = 'The application deadline for this job has passed.';
        header('Location: jobs.php');
        exit();
    }
} else {
    $_SESSION['error_message'] = 'Invalid job ID.';
    header('Location: jobs.php');
    exit();
}

$already_applied = has_user_applied($conn, $job_id, $_SESSION['user_id']);

//handle application submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply'])) {
    $errors = [];
    
    if ($already_applied) {
        $errors[] = 'You have already applied for this job.';
    }
    
    $cover_letter = clean_input($_POST['cover_letter']);
    $resume_path = null;

    if (empty($cover_letter)) {
        $errors[] = 'Cover letter is required.';
    } elseif (strlen($cover_letter) < 100) {
        $errors[] = 'Cover letter must be at least 100 characters long.';
    }

    // Resume is now required
    if (!isset($_FILES['resume']) || $_FILES['resume']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Resume is required. Please upload your resume.';
    } elseif (isset($_FILES['resume']) && $_FILES['resume']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../uploads/resumes/';
        
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file_ext = strtolower(pathinfo($_FILES['resume']['name'], PATHINFO_EXTENSION));
        $allowed_ext = ['pdf', 'doc', 'docx'];
        
        if (!in_array($file_ext, $allowed_ext)) {
            $errors[] = 'Resume must be a PDF, DOC, or DOCX file.';
        } elseif ($_FILES['resume']['size'] > 5242880) { // 5MB
            $errors[] = 'Resume file size must not exceed 5MB.';
        } else {
            $file_name = 'resume_' . $_SESSION['user_id'] . '_' . $job_id . '_' . time() . '.' . $file_ext;
            $file_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['resume']['tmp_name'], $file_path)) {
                $resume_path = 'uploads/resumes/' . $file_name;
            } else {
                $errors[] = 'Failed to upload resume. Please try again.';
            }
        }
    }
    
    if (empty($errors)) {
        if (create_job_application($conn, $job_id, $_SESSION['user_id'], $cover_letter, $resume_path)) {
            log_activity($conn, $_SESSION['user_id'], 'Applied for Job', "Applied for: {$job['job_title']} at {$job['company_name']}", 'job_applications', null);
            
            $_SESSION['success_message'] = 'Application submitted successfully!';
            header('Location: my_applications.php');
            exit();
        } else {
            $errors[] = 'Failed to submit application. Please try again.';
        }
    }
}

include 'includes/header.php';
?>

<style>
.job-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 2rem;
    border-radius: 8px;
    margin-bottom: 2rem;
}

.company-logo-large {
    width: 80px;
    height: 80px;
    border-radius: 12px;
    background: rgba(255, 255, 255, 0.2);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 2rem;
    font-weight: bold;
    backdrop-filter: blur(10px);
}

.job-meta-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 0;
}

.job-meta-item i {
    width: 20px;
    color: rgba(255, 255, 255, 0.8);
}

.info-card {
    background: #f8f9fa;
    border-left: 4px solid #0d6efd;
    padding: 1rem;
    border-radius: 4px;
    margin-bottom: 1rem;
}

.section-title {
    font-size: 1.25rem;
    font-weight: 600;
    margin-bottom: 1rem;
    padding-bottom: 0.5rem;
    border-bottom: 2px solid #e9ecef;
}

.requirement-list {
    list-style: none;
    padding-left: 0;
}

.requirement-list li {
    padding: 0.5rem 0;
    padding-left: 1.5rem;
    position: relative;
}

.requirement-list li:before {
    content: "✓";
    position: absolute;
    left: 0;
    color: #198754;
    font-weight: bold;
}

.apply-box {
    background: white;
    border: 2px solid #0d6efd;
    border-radius: 8px;
    padding: 1.5rem;
    position: sticky;
    top: 20px;
}

.char-counter {
    font-size: 0.875rem;
    color: #6c757d;
    text-align: right;
    margin-top: 0.25rem;
}

.file-upload-label {
    display: block;
    padding: 1rem;
    background: #f8f9fa;
    border: 2px dashed #dee2e6;
    border-radius: 4px;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s;
}

.file-upload-label:hover {
    background: #e9ecef;
    border-color: #0d6efd;
}

.file-upload-label i {
    font-size: 2rem;
    color: #6c757d;
    display: block;
    margin-bottom: 0.5rem;
}
</style>

<!-- job header -->
<div class="job-header">
    <div class="d-flex align-items-start gap-3">
        <div class="company-logo-large">
            <?php echo strtoupper(substr($job['company_name'], 0, 1)); ?>
        </div>
        <div class="flex-grow-1">
            <h2 class="mb-2"><?php echo htmlspecialchars($job['job_title']); ?></h2>
            <h5 class="mb-3"><?php echo htmlspecialchars($job['company_name']); ?></h5>
            <div class="row">
                <div class="col-md-6">
                    <div class="job-meta-item">
                        <i class="bi bi-geo-alt"></i>
                        <span><?php echo htmlspecialchars($job['location']); ?></span>
                    </div>
                    <div class="job-meta-item">
                        <i class="bi bi-briefcase"></i>
                        <span><?php echo htmlspecialchars($job['employment_type']); ?></span>
                    </div>
                </div>
                <div class="col-md-6">
                    <?php if ($job['salary_range']): ?>
                        <div class="job-meta-item">
                            <i class="bi bi-currency-dollar"></i>
                            <span><?php echo htmlspecialchars($job['salary_range']); ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="job-meta-item">
                        <i class="bi bi-clock"></i>
                        <span>Posted <?php echo date('M d, Y', strtotime($job['created_at'])); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- back button -->
<div class="mb-3">
    <a href="jobs.php" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left"></i> Back to Jobs
    </a>
</div>

<?php if (isset($errors) && !empty($errors)): ?>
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

<div class="row">
    <!-- job details (left column) -->
    <div class="col-lg-8 mb-4">
        <?php if ($job['application_deadline']): ?>
            <?php
            $deadline = strtotime($job['application_deadline']);
            $days_left = ceil(($deadline - time()) / (60 * 60 * 24));
            ?>
            <div class="alert alert-warning">
                <i class="bi bi-calendar-event"></i>
                <strong>Application Deadline:</strong> 
                <?php echo date('F d, Y', $deadline); ?>
                <?php if ($days_left > 0): ?>
                    (<?php echo $days_left; ?> day<?php echo ($days_left > 1) ? 's' : ''; ?> remaining)
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <div class="card mb-4">
            <div class="card-body">
                <h5 class="section-title"><i class="bi bi-file-text"></i> Job Description</h5>
                <div style="white-space: pre-wrap;">
                    <?php echo nl2br(htmlspecialchars($job['job_description'])); ?>
                </div>
            </div>
        </div>
        
        <?php if ($job['requirements']): ?>
            <div class="card mb-4">
                <div class="card-body">
                    <h5 class="section-title"><i class="bi bi-list-check"></i> Requirements & Qualifications</h5>
                    <div style="white-space: pre-wrap;">
                        <?php echo nl2br(htmlspecialchars($job['requirements'])); ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-body">
                <h5 class="section-title"><i class="bi bi-envelope"></i> Contact Information</h5>
                <div style="white-space: pre-wrap;">
                    <?php echo nl2br(htmlspecialchars($job['contact_info'])); ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- apply box (right column) -->
    <div class="col-lg-4">
        <div class="apply-box">
            <?php if ($already_applied): ?>
                <div class="text-center">
                    <i class="bi bi-check-circle-fill text-success" style="font-size: 3rem;"></i>
                    <h5 class="mt-3">Already Applied</h5>
                    <p class="text-muted">You have already submitted your application for this job.</p>
                    <a href="my_applications.php" class="btn btn-primary w-100">
                        <i class="bi bi-file-text"></i> View My Applications
                    </a>
                </div>
            <?php else: ?>
                <h5 class="mb-3"><i class="bi bi-send"></i> Apply for this Job</h5>
                
                <form method="POST" enctype="multipart/form-data" id="applyForm">
                    <input type="hidden" name="apply" value="1">
                    <div class="mb-3">
                        <label class="form-label">Cover Letter <span class="text-danger">*</span></label>
                        <textarea name="cover_letter" 
                                  id="cover_letter" 
                                  class="form-control" 
                                  rows="8" 
                                  required 
                                  placeholder="Tell us why you're a great fit for this position..."><?php echo htmlspecialchars($_POST['cover_letter'] ?? ''); ?></textarea>
                        <div class="char-counter">
                            <span id="char_count">0</span> / 100 minimum characters
                        </div>
                        <small class="text-muted">Introduce yourself and explain why you're interested in this position.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Resume <span class="text-danger">*</span></label>
                        <input type="file"
                               name="resume"
                               id="resume"
                               class="form-control d-none"
                               accept=".pdf,.doc,.docx"
                               required>
                        <label for="resume" class="file-upload-label">
                            <i class="bi bi-cloud-upload"></i>
                            <span id="file_name">Click to upload resume</span>
                            <small class="d-block text-muted mt-2">PDF, DOC, or DOCX (Max 5MB)</small>
                        </label>
                    </div>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-lg" id="submitBtn">
                            <i class="bi bi-send"></i> Submit Application
                        </button>
                    </div>
                    
                    <div class="alert alert-info mt-3 mb-0">
                        <small>
                            <i class="bi bi-info-circle"></i> 
                            By applying, you agree to share your profile information with the employer.
                        </small>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
const coverLetter = document.getElementById('cover_letter');
const charCount = document.getElementById('char_count');
const submitBtn = document.getElementById('submitBtn');

if (coverLetter) {
    charCount.textContent = coverLetter.value.length;
    
    coverLetter.addEventListener('input', function() {
        const count = this.value.length;
        charCount.textContent = count;
        
        if (count < 100) {
            submitBtn.disabled = true;
            charCount.style.color = '#dc3545';
        } else {
            submitBtn.disabled = false;
            charCount.style.color = '#198754';
        }
    });
    coverLetter.dispatchEvent(new Event('input'));
}
const resumeInput = document.getElementById('resume');
const fileName = document.getElementById('file_name');

if (resumeInput) {
    resumeInput.addEventListener('change', function() {
        if (this.files && this.files[0]) {
            fileName.textContent = this.files[0].name;
        } else {
            fileName.textContent = 'Click to upload resume';
        }
    });
}

const applyForm = document.getElementById('applyForm');
if (applyForm) {
    applyForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const coverLetterValue = coverLetter.value.trim();
        const resumeFile = document.getElementById('resume');
        if (coverLetterValue.length < 100) {
            showAlertModal('Cover Letter Too Short', 'Cover letter must be at least 100 characters long.', 'warning');
            coverLetter.focus();
            return false;
        }
        if (!resumeFile.files || resumeFile.files.length === 0) {
            showAlertModal('Resume Required', 'Please upload your resume before submitting.', 'danger');
            return false;
        }
        const allowedTypes = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        const fileName = resumeFile.files[0].name.toLowerCase();
        const fileExt = fileName.split('.').pop();

        if (!['pdf', 'doc', 'docx'].includes(fileExt)) {
            showAlertModal('Invalid File Type', 'Resume must be a PDF, DOC, or DOCX file.', 'danger');
            return false;
        }
        if (resumeFile.files[0].size > 5242880) {
            showAlertModal('File Too Large', 'Resume file size must not exceed 5MB.', 'danger');
            return false;
        }
        showSubmitConfirmModal();
    });
}

function showAlertModal(title, message, type) {
    document.getElementById('alertModalTitle').innerHTML = '<i class="bi bi-exclamation-circle"></i> ' + title;
    document.getElementById('alertModalMessage').textContent = message;
    document.getElementById('alertModalHeader').className = 'modal-header bg-' + type + ' text-white';
    const modal = new bootstrap.Modal(document.getElementById('alertModal'));
    modal.show();
}

function showSubmitConfirmModal() {
    const modal = new bootstrap.Modal(document.getElementById('submitConfirmModal'));
    modal.show();
}

function confirmSubmitApplication() {
    const submitBtn = document.getElementById('submitApplicationBtn');
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> Submitting...';
    document.getElementById('applyForm').submit();
}
</script>
<div class="modal fade" id="alertModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-warning text-white" id="alertModalHeader">
                <h5 class="modal-title" id="alertModalTitle"><i class="bi bi-exclamation-circle"></i> Alert</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p id="alertModalMessage"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">OK</button>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="submitConfirmModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="bi bi-send"></i> Submit Application</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to submit this application?</p>
                <p class="text-muted mb-0"><i class="bi bi-info-circle"></i> Make sure you have reviewed your cover letter before submitting.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="submitApplicationBtn" onclick="confirmSubmitApplication()">
                    <i class="bi bi-send"></i> Yes, Submit Application
                </button>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
