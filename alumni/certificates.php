<?php

require_once '../config/config.php';
require_once '../includes/session.php';

require_role('alumni');

$current_page = 'certificates';
$page_title = 'My Certificates';

$user_id = get_user_id();
$success = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['certificate'])) {
    $certificate_name = clean_input($_POST['certificate_name']);
    $certificate_type = clean_input($_POST['certificate_type']);
    $issuing_authority = clean_input($_POST['issuing_authority'] ?? '');
    $issue_date = clean_input($_POST['issue_date']);
    $expiry_date = clean_input($_POST['expiry_date']);

    if (empty($certificate_name)) {
        $error = 'Certificate name is required.';
    } elseif (empty($certificate_type)) {
        $error = 'Certificate type is required.';
    } else {
        $allowed_types = ['application/pdf', 'image/jpeg', 'image/png'];
        $max_size = 5242880; 

        $file_errors = validate_file_upload($_FILES['certificate'], $allowed_types, $max_size);

        if (empty($file_errors)) {
            $file_extension = strtolower(pathinfo($_FILES['certificate']['name'], PATHINFO_EXTENSION));
            $new_filename = 'cert_' . $user_id . '_' . time() . '.' . $file_extension;
            $upload_path = '../uploads/certificates/' . $new_filename;
            $file_size = $_FILES['certificate']['size'];

            if (move_uploaded_file($_FILES['certificate']['tmp_name'], $upload_path)) {
                $stmt = mysqli_prepare($conn, "INSERT INTO certificates (user_id, certificate_type, certificate_name, issuing_authority, file_path, file_size, issue_date, expiry_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "isssssss", $user_id, $certificate_type, $certificate_name, $issuing_authority, $new_filename, $file_size, $issue_date, $expiry_date);

                if (mysqli_stmt_execute($stmt)) {
                    $success = 'Certificate uploaded successfully!';
                } else {
                    $error = 'Failed to save certificate information.';
                }
            } else {
                $error = 'Failed to upload certificate file.';
            }
        } else {
            $error = implode('<br>', $file_errors);
        }
    }
}
if (isset($_GET['delete'])) {
    $cert_id = (int)$_GET['delete'];
    $stmt = mysqli_prepare($conn, "SELECT file_path FROM certificates WHERE certificate_id = ? AND user_id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $cert_id, $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($cert = mysqli_fetch_assoc($result)) {
        $file_path = '../uploads/certificates/' . $cert['file_path'];
        if (file_exists($file_path)) {
            unlink($file_path);
        }
        $delete_stmt = mysqli_prepare($conn, "DELETE FROM certificates WHERE certificate_id = ? AND user_id = ?");
        mysqli_stmt_bind_param($delete_stmt, "ii", $cert_id, $user_id);
        mysqli_stmt_execute($delete_stmt);
        
        $success = 'Certificate deleted successfully!';
    }
}

//fetch certificates
$query = mysqli_prepare($conn, "SELECT * FROM certificates WHERE user_id = ? ORDER BY certificate_id DESC");
mysqli_stmt_bind_param($query, "i", $user_id);
mysqli_stmt_execute($query);
$certificates = mysqli_stmt_get_result($query);

include 'includes/header.php';
?>

<!-- certificates content -->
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

<div class="row mb-4">
    <div class="col-12">
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#uploadModal">
            <i class="bi bi-cloud-upload"></i> <span class="d-none d-sm-inline">Upload Certificate</span>
        </button>
    </div>
</div>
<div class="card d-none d-md-block">
    <div class="card-header bg-white">
        <h5 class="mb-0"><i class="bi bi-file-earmark-text"></i> My Certificates</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Certificate</th>
                        <th>Type</th>
                        <th>Issue Date</th>
                        <th>Expiry Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($certificates) > 0): ?>
                        <?php while ($cert = mysqli_fetch_assoc($certificates)): ?>
                            <?php
                            $is_expired = false;
                            $expires_soon = false;
                            if ($cert['expiry_date']) {
                                $expiry = strtotime($cert['expiry_date']);
                                $now = time();
                                $days_until_expiry = ($expiry - $now) / (60 * 60 * 24);
                                
                                if ($days_until_expiry < 0) {
                                    $is_expired = true;
                                } elseif ($days_until_expiry <= 30) {
                                    $expires_soon = true;
                                }
                            }
                            ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($cert['certificate_name']); ?></strong>
                                    <?php if (!empty($cert['issuing_authority'])): ?>
                                        <br><small class="text-muted"><?php echo htmlspecialchars($cert['issuing_authority']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge bg-secondary"><?php echo htmlspecialchars($cert['certificate_type'] ?? 'N/A'); ?></span></td>
                                <td><?php echo $cert['issue_date'] ? date('M d, Y', strtotime($cert['issue_date'])) : 'N/A'; ?></td>
                                <td><?php echo $cert['expiry_date'] ? date('M d, Y', strtotime($cert['expiry_date'])) : 'No Expiry'; ?></td>
                                <td>
                                    <?php if ($is_expired): ?>
                                        <span class="badge bg-danger">Expired</span>
                                    <?php elseif ($expires_soon): ?>
                                        <span class="badge bg-warning text-dark">Expires Soon</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">Valid</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                        $clean_path = str_replace('../uploads/certificates/', '', $cert['file_path']);
                                        $view_url = '../uploads/certificates/' . $clean_path;
                                        ?>
                                        <a href="<?php echo htmlspecialchars($view_url); ?>"
                                       class="btn btn-sm btn-info" target="_blank" title="View">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <button type="button" class="btn btn-sm btn-danger"
                                            onclick="showDeleteCertModal(<?php echo $cert['certificate_id']; ?>, '<?php echo htmlspecialchars(addslashes($cert['certificate_name'])); ?>')"
                                            title="Delete">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center py-4">
                                <i class="bi bi-inbox" style="font-size: 3rem; color: #ccc;"></i>
                                <p class="text-muted mt-2">No certificates uploaded yet.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<div class="d-md-none">
    <?php
    mysqli_data_seek($certificates, 0); 
    if (mysqli_num_rows($certificates) > 0):
        while ($cert = mysqli_fetch_assoc($certificates)):
            $is_expired = false;
            $expires_soon = false;
            if ($cert['expiry_date']) {
                $expiry = strtotime($cert['expiry_date']);
                $now = time();
                $days_until_expiry = ($expiry - $now) / (60 * 60 * 24);
                
                if ($days_until_expiry < 0) {
                    $is_expired = true;
                } elseif ($days_until_expiry <= 30) {
                    $expires_soon = true;
                }
            }
    ?>
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <h6 class="mb-0"><i class="bi bi-file-earmark-text"></i> <?php echo htmlspecialchars($cert['certificate_name']); ?></h6>
                    <?php if ($is_expired): ?>
                        <span class="badge bg-danger">Expired</span>
                    <?php elseif ($expires_soon): ?>
                        <span class="badge bg-warning text-dark">Expires Soon</span>
                    <?php else: ?>
                        <span class="badge bg-success">Valid</span>
                    <?php endif; ?>
                </div>

                <div class="mb-3">
                    <span class="badge bg-secondary"><?php echo htmlspecialchars($cert['certificate_type'] ?? 'N/A'); ?></span>
                    <?php if (!empty($cert['issuing_authority'])): ?>
                        <small class="text-muted ms-2"><?php echo htmlspecialchars($cert['issuing_authority']); ?></small>
                    <?php endif; ?>
                </div>

                <div class="mb-2">
                    <small class="text-muted d-block"><i class="bi bi-calendar-check"></i> Issue Date:</small>
                    <strong><?php echo $cert['issue_date'] ? date('M d, Y', strtotime($cert['issue_date'])) : 'N/A'; ?></strong>
                </div>

                <div class="mb-3">
                    <small class="text-muted d-block"><i class="bi bi-calendar-x"></i> Expiry Date:</small>
                    <strong><?php echo $cert['expiry_date'] ? date('M d, Y', strtotime($cert['expiry_date'])) : 'No Expiry'; ?></strong>
                </div>
                
                <div class="d-grid gap-2">
                    <?php
                        $clean_path = str_replace('../uploads/certificates/', '', $cert['file_path']);
                        $view_url = '../uploads/certificates/' . $clean_path;
                        ?>
                        <a href="<?php echo htmlspecialchars($view_url); ?>"
                       class="btn btn-info btn-sm" target="_blank">
                        <i class="bi bi-eye"></i> View Certificate
                    </a>
                    <button type="button" class="btn btn-danger btn-sm"
                            onclick="showDeleteCertModal(<?php echo $cert['certificate_id']; ?>, '<?php echo htmlspecialchars(addslashes($cert['certificate_name'])); ?>')">
                        <i class="bi bi-trash"></i> Delete
                    </button>
                </div>
            </div>
        </div>
    <?php 
        endwhile;
    else:
    ?>
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="bi bi-inbox" style="font-size: 3rem; color: #ccc;"></i>
                <p class="text-muted mt-3">No certificates uploaded yet.</p>
                <button type="button" class="btn btn-primary mt-2" data-bs-toggle="modal" data-bs-target="#uploadModal">
                    <i class="bi bi-cloud-upload"></i> Upload Your First Certificate
                </button>
            </div>
        </div>
    <?php endif; ?>
</div>
<div class="modal fade" id="uploadModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-cloud-upload"></i> Upload Certificate</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Certificate Type <span class="text-danger">*</span></label>
                        <select class="form-select" name="certificate_type" required>
                            <option value="">Select Type</option>
                            <option value="TESDA Certificate">TESDA Certificate</option>
                            <option value="National Certificate">National Certificate (NC)</option>
                            <option value="Certificate of Competency">Certificate of Competency (COC)</option>
                            <option value="Training Certificate">Training Certificate</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Certificate Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="certificate_name"
                               placeholder="e.g., Computer Systems Servicing NC II" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Issuing Authority</label>
                        <input type="text" class="form-control" name="issuing_authority"
                               placeholder="e.g., TESDA" value="TESDA">
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Issue Date</label>
                            <input type="date" class="form-control" name="issue_date">
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label">Expiry Date</label>
                            <input type="date" class="form-control" name="expiry_date">
                            <small class="text-muted">Leave blank if no expiry</small>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Upload File <span class="text-danger">*</span></label>
                        <input type="file" class="form-control" name="certificate"
                               accept=".pdf,.jpg,.jpeg,.png" required>
                        <small class="text-muted">Max size: 5MB. Formats: PDF, JPG, PNG</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-cloud-upload"></i> Upload
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<div class="modal fade" id="deleteCertModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="bi bi-trash"></i> Delete Certificate</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this certificate?</p>
                <p class="mb-0"><strong>Certificate:</strong> <span id="deleteCertName"></span></p>
                <hr>
                <p class="text-muted mb-0"><i class="bi bi-info-circle"></i> The certificate file will also be removed from the server.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <a href="#" id="deleteCertLink" class="btn btn-danger">
                    <i class="bi bi-trash"></i> Yes, Delete
                </a>
            </div>
        </div>
    </div>
</div>

<script>
function showDeleteCertModal(certId, certName) {
    document.getElementById('deleteCertName').textContent = certName;
    document.getElementById('deleteCertLink').href = '?delete=' + certId;
    const modal = new bootstrap.Modal(document.getElementById('deleteCertModal'));
    modal.show();
}
</script>

<?php include 'includes/footer.php'; ?>