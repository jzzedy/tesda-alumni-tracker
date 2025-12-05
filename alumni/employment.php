<?php

require_once '../config/config.php';
require_once '../includes/session.php';

require_role('alumni');

$current_page = 'employment';
$page_title = 'Employment Records';

$user_id = get_user_id();
$success = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add' || $_POST['action'] === 'edit') {
            $company_name = clean_input($_POST['company_name']);
            $job_position = clean_input($_POST['job_position']);
            $employment_type = clean_input($_POST['employment_type']);
            $industry = clean_input($_POST['industry']);
            $monthly_salary_range = clean_input($_POST['monthly_salary_range']);
            $start_date = clean_input($_POST['start_date']);
            $end_date = clean_input($_POST['end_date']);
            $is_current = isset($_POST['is_current']) ? 1 : 0;
            $job_description = clean_input($_POST['job_description']);
            $company_address = clean_input($_POST['company_address']);
            $related_to_training = clean_input($_POST['related_to_training']);
            
            if ($_POST['action'] === 'add') {
                if ($is_current) {
                    $update_stmt = mysqli_prepare($conn, "UPDATE employment_records SET is_current = 0 WHERE user_id = ?");
                    mysqli_stmt_bind_param($update_stmt, "i", $user_id);
                    mysqli_stmt_execute($update_stmt);
                }
                
                $stmt = mysqli_prepare($conn, "INSERT INTO employment_records 
                    (user_id, company_name, job_position, employment_type, industry, 
                     monthly_salary_range, start_date, end_date, is_current, 
                     job_description, company_address, related_to_training) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                
                mysqli_stmt_bind_param($stmt, "isssssssssss", 
                    $user_id, $company_name, $job_position, $employment_type, $industry,
                    $monthly_salary_range, $start_date, $end_date, $is_current,
                    $job_description, $company_address, $related_to_training);
                
                if (mysqli_stmt_execute($stmt)) {
                    $success = 'Employment record added successfully!';
                } else {
                    $error = 'Failed to add employment record.';
                }
            }
        } elseif ($_POST['action'] === 'delete') {
            $employment_id = intval($_POST['employment_id']);
            $stmt = mysqli_prepare($conn, "DELETE FROM employment_records WHERE employment_id = ? AND user_id = ?");
            mysqli_stmt_bind_param($stmt, "ii", $employment_id, $user_id);
            
            if (mysqli_stmt_execute($stmt)) {
                $success = 'Employment record deleted successfully!';
            } else {
                $error = 'Failed to delete employment record.';
            }
        }
    }
}
$query = mysqli_prepare($conn, "SELECT * FROM employment_records WHERE user_id = ? ORDER BY is_current DESC, start_date DESC");
mysqli_stmt_bind_param($query, "i", $user_id);
mysqli_stmt_execute($query);
$employment_records = mysqli_stmt_get_result($query);

include 'includes/header.php';
?>
<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle-fill"></i> <?php echo $success; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle-fill"></i> <?php echo $error; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-12 mb-4">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addEmploymentModal">
            <i class="bi bi-plus-circle"></i> Add Employment Record
        </button>
    </div>
</div>

<div class="row">
    <?php if (mysqli_num_rows($employment_records) > 0): ?>
        <?php while ($record = mysqli_fetch_assoc($employment_records)): ?>
            <div class="col-md-6 mb-4">
                <div class="card h-100">
                    <div class="card-body">
                        <?php if ($record['is_current']): ?>
                            <span class="badge bg-success mb-2">Current Position</span>
                        <?php endif; ?>
                        
                        <h5 class="card-title"><?php echo htmlspecialchars($record['job_position']); ?></h5>
                        <h6 class="card-subtitle mb-2 text-muted">
                            <i class="bi bi-building"></i> <?php echo htmlspecialchars($record['company_name']); ?>
                        </h6>
                        
                        <p class="mb-2">
                            <small class="text-muted">
                                <i class="bi bi-calendar"></i> 
                                <?php echo date('M Y', strtotime($record['start_date'])); ?> - 
                                <?php echo $record['end_date'] ? date('M Y', strtotime($record['end_date'])) : 'Present'; ?>
                            </small>
                        </p>
                        
                        <p class="mb-2">
                            <span class="badge bg-info"><?php echo htmlspecialchars($record['employment_type']); ?></span>
                            <?php if ($record['industry']): ?>
                                <span class="badge bg-secondary"><?php echo htmlspecialchars($record['industry']); ?></span>
                            <?php endif; ?>
                        </p>
                        
                        <?php if ($record['monthly_salary_range']): ?>
                            <p class="mb-2">
                                <i class="bi bi-cash"></i> ₱<?php echo htmlspecialchars($record['monthly_salary_range']); ?>
                            </p>
                        <?php endif; ?>
                        
                        <?php if ($record['related_to_training']): ?>
                            <p class="mb-2">
                                <small>
                                    <i class="bi bi-mortarboard"></i> Related to TESDA Training: 
                                    <strong><?php echo htmlspecialchars($record['related_to_training']); ?></strong>
                                </small>
                            </p>
                        <?php endif; ?>
                        
                        <?php if ($record['job_description']): ?>
                            <p class="text-muted small">
                                <?php echo nl2br(htmlspecialchars(substr($record['job_description'], 0, 150))); ?>
                                <?php echo strlen($record['job_description']) > 150 ? '...' : ''; ?>
                            </p>
                        <?php endif; ?>
                        
                        <button type="button" class="btn btn-sm btn-outline-danger"
                                onclick="showDeleteEmploymentModal(<?php echo $record['employment_id']; ?>, '<?php echo htmlspecialchars(addslashes($record['company_name'])); ?>')">
                            <i class="bi bi-trash"></i> Delete
                        </button>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="col-12">
            <div class="card">
                <div class="card-body text-center py-5">
                    <i class="bi bi-briefcase" style="font-size: 4rem; color: #ccc;"></i>
                    <h5 class="mt-3">No Employment Records Yet</h5>
                    <p class="text-muted">Start by adding your first employment record.</p>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addEmploymentModal">
                        <i class="bi bi-plus-circle"></i> Add Employment Record
                    </button>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
<div class="modal fade" id="addEmploymentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-plus-circle"></i> Add Employment Record</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Company Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="company_name" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Job Position <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="job_position" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Employment Type</label>
                            <select class="form-select" name="employment_type">
                                <option value="Full-time">Full-time</option>
                                <option value="Part-time">Part-time</option>
                                <option value="Contract">Contract</option>
                                <option value="Freelance">Freelance</option>
                                <option value="Self-Employed">Self-Employed</option>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Industry</label>
                            <select class="form-select" name="industry">
                                <option value="">Select Industry</option>
                                <option value="Agriculture & Natural Resources">Agriculture & Natural Resources</option>
                                <option value="Manufacturing & Production">Manufacturing & Production</option>
                                <option value="Construction & Real Estate">Construction & Real Estate</option>
                                <option value="Information Technology (IT) & Digital">Information Technology (IT) & Digital</option>
                                <option value="BPO / Call Center / Shared Services">BPO / Call Center / Shared Services</option>
                                <option value="Education & Training">Education & Training</option>
                                <option value="Healthcare & Social Services">Healthcare & Social Services</option>
                                <option value="Retail & Wholesale Trade">Retail & Wholesale Trade</option>
                                <option value="Tourism, Travel & Hospitality">Tourism, Travel & Hospitality</option>
                                <option value="Transportation & Logistics">Transportation & Logistics</option>
                                <option value="Banking, Finance & Insurance">Banking, Finance & Insurance</option>
                                <option value="Government & Public Administration">Government & Public Administration</option>
                                <option value="Legal Services">Legal Services</option>
                                <option value="Energy, Utilities & Environmental">Energy, Utilities & Environmental</option>
                                <option value="Media, Arts & Entertainment">Media, Arts & Entertainment</option>
                                <option value="Science, Research & Development">Science, Research & Development</option>
                                <option value="Human Resources & Corporate Services">Human Resources & Corporate Services</option>
                                <option value="Professional & Business Services">Professional & Business Services</option>
                                <option value="Non-profit & NGOs">Non-profit & NGOs</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Monthly Salary Range</label>
                            <select class="form-select" name="monthly_salary_range">
                                <option value="">Select Salary Range</option>
                                <option value="5,000 - 10,000">₱5,000 - ₱10,000</option>
                                <option value="10,001 - 15,000">₱10,001 - ₱15,000</option>
                                <option value="15,001 - 20,000">₱15,001 - ₱20,000</option>
                                <option value="20,001 - 25,000">₱20,001 - ₱25,000</option>
                                <option value="25,001 - 30,000">₱25,001 - ₱30,000</option>
                                <option value="30,001 - 40,000">₱30,001 - ₱40,000</option>
                                <option value="40,001 - 50,000">₱40,001 - ₱50,000</option>
                                <option value="50,001 - 75,000">₱50,001 - ₱75,000</option>
                                <option value="75,001 - 100,000">₱75,001 - ₱100,000</option>
                                <option value="100,001 and above">₱100,001 and above</option>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Related to TESDA Training?</label>
                            <select class="form-select" name="related_to_training">
                                <option value="No">No</option>
                                <option value="Yes">Yes</option>
                                <option value="Partially">Partially</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Start Date</label>
                            <input type="date" class="form-control" name="start_date">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">End Date</label>
                            <input type="date" class="form-control" name="end_date" id="end_date">
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="is_current" id="is_current">
                                <label class="form-check-label" for="is_current">
                                    I currently work here
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Company Address</label>
                        <input type="text" class="form-control" name="company_address">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Job Description</label>
                        <textarea class="form-control" name="job_description" rows="3" placeholder="Describe your responsibilities and achievements..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Save Employment Record
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<div class="modal fade" id="deleteEmploymentModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="bi bi-trash"></i> Delete Employment Record</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this employment record?</p>
                <p class="mb-0"><strong>Company:</strong> <span id="deleteCompanyName"></span></p>
                <hr>
                <p class="text-muted mb-0"><i class="bi bi-info-circle"></i> This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" id="deleteEmploymentForm" class="d-inline">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="employment_id" id="deleteEmploymentId">
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-trash"></i> Yes, Delete
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('is_current').addEventListener('change', function() {
    document.getElementById('end_date').disabled = this.checked;
    if (this.checked) {
        document.getElementById('end_date').value = '';
    }
});

function showDeleteEmploymentModal(employmentId, companyName) {
    document.getElementById('deleteEmploymentId').value = employmentId;
    document.getElementById('deleteCompanyName').textContent = companyName;
    const modal = new bootstrap.Modal(document.getElementById('deleteEmploymentModal'));
    modal.show();
}
</script>

<?php include 'includes/footer.php'; ?>