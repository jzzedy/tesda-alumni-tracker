<?php

require_once '../config/config.php';
require_once '../includes/session.php';

require_role('admin');

$current_page = 'reminders';
$page_title = 'Send Reminders';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'send_reminder') {
        $recipient_type = clean_input($_POST['recipient_type']);
        $reminder_type = clean_input($_POST['reminder_type']);
        $subject = clean_input($_POST['subject']);
        $message = clean_input($_POST['message']);
        $priority = 'Medium';
        $due_date = !empty($_POST['due_date']) ? clean_input($_POST['due_date']) : null;
        $send_email = isset($_POST['send_email']) && $_POST['send_email'] == '1';
        $admin_id = get_user_id();
    
        $recipients = [];
        
        if ($recipient_type === 'all') {
            $query = mysqli_query($conn, "
                SELECT u.user_id, u.email, ap.first_name, ap.last_name 
                FROM users u
                LEFT JOIN alumni_profiles ap ON u.user_id = ap.user_id
                WHERE u.role = 'alumni' AND u.is_active = 1
            ");
            while ($row = mysqli_fetch_assoc($query)) {
                $recipients[] = $row;
            }
        } elseif ($recipient_type === 'employed') {
            $query = mysqli_query($conn, "
                SELECT u.user_id, u.email, ap.first_name, ap.last_name 
                FROM users u
                JOIN alumni_profiles ap ON u.user_id = ap.user_id
                WHERE u.role = 'alumni' AND u.is_active = 1 
                AND ap.employment_status IN ('Employed', 'Self-Employed')
            ");
            while ($row = mysqli_fetch_assoc($query)) {
                $recipients[] = $row;
            }
        } elseif ($recipient_type === 'unemployed') {
            $query = mysqli_query($conn, "
                SELECT u.user_id, u.email, ap.first_name, ap.last_name
                FROM users u
                JOIN alumni_profiles ap ON u.user_id = ap.user_id
                WHERE u.role = 'alumni' AND u.is_active = 1
                AND ap.employment_status = 'Unemployed'
            ");
            while ($row = mysqli_fetch_assoc($query)) {
                $recipients[] = $row;
            }
        } elseif ($recipient_type === 'nc1') {
            $query = mysqli_query($conn, "
                SELECT u.user_id, u.email, ap.first_name, ap.last_name, ap.nc_level
                FROM users u
                JOIN alumni_profiles ap ON u.user_id = ap.user_id
                WHERE u.role = 'alumni' AND u.is_active = 1
                AND ap.nc_level = 'NC I'
            ");
            while ($row = mysqli_fetch_assoc($query)) {
                $recipients[] = $row;
            }
        } elseif ($recipient_type === 'specific') {
            $user_id = intval($_POST['specific_user_id']);
            $query = mysqli_query($conn, "
                SELECT u.user_id, u.email, ap.first_name, ap.last_name 
                FROM users u
                LEFT JOIN alumni_profiles ap ON u.user_id = ap.user_id
                WHERE u.user_id = $user_id
            ");
            if ($row = mysqli_fetch_assoc($query)) {
                $recipients[] = $row;
            }
        }
        
        if (empty($recipients)) {
            $error = 'No recipients found for the selected criteria.';
        } else {
            $count = 0;
            $email_count = 0;
            $stmt = mysqli_prepare($conn, "INSERT INTO reminders (user_id, reminder_type, subject, message, priority, due_date, sent_by, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            
            if ($send_email) {
                require_once '../config/email_config.php';
            }
            
            foreach ($recipients as $recipient) {
                mysqli_stmt_bind_param($stmt, "isssssii", 
                    $recipient['user_id'], 
                    $reminder_type, 
                    $subject, 
                    $message, 
                    $priority,
                    $due_date, 
                    $admin_id,
                    $admin_id
                );
                
                if (mysqli_stmt_execute($stmt)) {
                    $count++;

                    if ($send_email && !empty($recipient['email'])) {
                        $recipient_name = trim($recipient['first_name'] . ' ' . $recipient['last_name']);
                        if (empty($recipient_name)) {
                            $recipient_name = 'Alumni';
                        }
                        
                        $email_body = get_reminder_email($recipient_name, $subject, $message, $due_date);
                        
                        if (send_email($recipient['email'], $recipient_name, $subject, $email_body)) {
                            $email_count++;
                        }
                    }
                }
            }
            
            if ($count > 0) {
                $success_msg = "Successfully sent $count reminder(s) to the system!";
                if ($send_email) {
                    $success_msg .= " Email notifications sent to $email_count recipient(s).";
                }
                $success = $success_msg;
                
                $log_desc = "Sent $count reminder(s) - Type: $reminder_type" . ($send_email ? " (with email)" : "");
                $log = mysqli_prepare($conn, "INSERT INTO audit_logs (user_id, action, description) VALUES (?, 'Send Reminder', ?)");
                mysqli_stmt_bind_param($log, "is", $admin_id, $log_desc);
                mysqli_stmt_execute($log);
            } else {
                $error = 'Failed to send reminders.';
            }
        }
    }
}

$alumni_list = mysqli_query($conn, "
    SELECT u.user_id, ap.first_name, ap.last_name, u.email
    FROM users u
    LEFT JOIN alumni_profiles ap ON u.user_id = ap.user_id
    WHERE u.role = 'alumni' AND u.is_active = 1
    ORDER BY ap.last_name, ap.first_name
");

$recent_reminders = mysqli_query($conn, "
    SELECT r.*, u.email, ap.first_name, ap.last_name
    FROM reminders r
    JOIN users u ON r.user_id = u.user_id
    LEFT JOIN alumni_profiles ap ON r.user_id = ap.user_id
    WHERE r.sent_by = " . get_user_id() . "
    ORDER BY r.created_at DESC
    LIMIT 10
");

include 'includes/header.php';
?>

<style>
.reminder-card {
    background: linear-gradient(135deg, #f0f8ff 0%, #e6f2ff 100%);
}
</style>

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
    <div class="col-lg-7 mb-4">
        <div class="card reminder-card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-envelope"></i> Compose Reminder</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <input type="hidden" name="action" value="send_reminder">
                    
                    <div class="mb-3">
                        <label class="form-label">Recipients <span class="text-danger">*</span></label>
                        <select class="form-select" name="recipient_type" id="recipient_type" required>
                            <option value="">Select Recipients</option>
                            <option value="all">All Active Alumni</option>
                            <option value="employed">Employed Alumni Only</option>
                            <option value="unemployed">Unemployed Alumni Only</option>
                            <option value="nc1">Alumni with NC I (for upgrade reminders)</option>
                            <option value="specific">Specific Alumni</option>
                        </select>
                    </div>
                    
                    <div class="mb-3" id="specific_user_div" style="display: none;">
                        <label class="form-label">Select Alumni</label>
                        <select class="form-select" name="specific_user_id" id="specific_user_id">
                            <option value="">Choose...</option>
                            <?php while ($alumni = mysqli_fetch_assoc($alumni_list)): ?>
                                <option value="<?php echo $alumni['user_id']; ?>">
                                    <?php echo htmlspecialchars(trim($alumni['first_name'] . ' ' . $alumni['last_name'])) . ' (' . htmlspecialchars($alumni['email']) . ')'; ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Reminder Type <span class="text-danger">*</span></label>
                        <select class="form-select" name="reminder_type" required id="reminderType">
                            <option value="Certificate Renewal">Certificate Renewal</option>
                            <option value="Document Update">Document Update</option>
                            <option value="Employment Status">Employment Status Update</option>
                            <option value="NC Upgrade">NC Upgrade (NC I to NC II)</option>
                            <option value="General">General Notification</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Subject <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="subject" 
                               placeholder="Enter reminder subject" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Message <span class="text-danger">*</span></label>
                        <textarea class="form-control" name="message" rows="5" 
                                  placeholder="Enter your message..." required></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Due Date</label>
                        <input type="date" class="form-control" name="due_date">
                        <small class="text-muted">Optional - Leave blank if no specific due date</small>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="send_email" name="send_email" value="1" checked>
                            <label class="form-check-label" for="send_email">
                                <i class="bi bi-envelope-at"></i> <strong>Send Email Notifications</strong>
                                <br>
                                <small class="text-muted">Alumni will receive this reminder via email in addition to in-app notification</small>
                            </label>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-success w-100">
                        <i class="bi bi-send"></i> Send Reminder
                    </button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-5 mb-4">
        <div class="card reminder-card mb-3">
            <div class="card-header bg-white">
                <h6 class="mb-0"><i class="bi bi-lightning"></i> Quick Templates</h6>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <button type="button" class="list-group-item list-group-item-action" onclick="useTemplate('cert')">
                        <div class="d-flex align-items-start">
                            <i class="bi bi-file-earmark-text text-primary me-3 fs-4"></i>
                            <div>
                                <strong class="d-block">Certificate Renewal</strong>
                                <small class="text-muted">Remind about expiring certificates</small>
                            </div>
                        </div>
                    </button>
                    <button type="button" class="list-group-item list-group-item-action" onclick="useTemplate('update')">
                        <div class="d-flex align-items-start">
                            <i class="bi bi-person-check text-success me-3 fs-4"></i>
                            <div>
                                <strong class="d-block">Profile Update</strong>
                                <small class="text-muted">Request profile information update</small>
                            </div>
                        </div>
                    </button>
                    <button type="button" class="list-group-item list-group-item-action" onclick="useTemplate('employment')">
                        <div class="d-flex align-items-start">
                            <i class="bi bi-briefcase text-info me-3 fs-4"></i>
                            <div>
                                <strong class="d-block">Employment Survey</strong>
                                <small class="text-muted">Update employment status</small>
                            </div>
                        </div>
                    </button>
                </div>
            </div>
        </div>
        <div class="card mb-3 border-primary">
            <div class="card-body">
                <h6 class="card-title">
                    <i class="bi bi-info-circle-fill text-primary"></i> Email Notifications
                </h6>
                <p class="card-text small mb-0">
                    When email notifications are enabled, recipients will receive:
                </p>
                <ul class="small mb-0 mt-2">
                    <li>In-app notification (always sent)</li>
                    <li>Email notification to their registered email</li>
                    <li>Professional HTML-formatted message</li>
                </ul>
            </div>
        </div>
        <div class="card d-none d-lg-block">
            <div class="card-header bg-white">
                <h6 class="mb-0"><i class="bi bi-clock-history"></i> Recently Sent</h6>
            </div>
            <div class="card-body">
                <?php if (mysqli_num_rows($recent_reminders) > 0): ?>
                    <div class="list-group list-group-flush">
                        <?php while ($reminder = mysqli_fetch_assoc($recent_reminders)): ?>
                            <div class="list-group-item px-0">
                                <div class="d-flex w-100 justify-content-between">
                                    <h6 class="mb-1"><?php echo htmlspecialchars($reminder['subject']); ?></h6>
                                </div>
                                <p class="mb-1 small">
                                    To: <?php echo htmlspecialchars(trim($reminder['first_name'] . ' ' . $reminder['last_name'])); ?>
                                </p>
                                <small class="text-muted">
                                    <?php echo date('M d, Y', strtotime($reminder['created_at'])); ?>
                                </small>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted text-center mb-0">No reminders sent yet</p>
                <?php endif; ?>
            </div>
        </div>
        <div class="card d-lg-none">
            <div class="card-header bg-white">
                <h6 class="mb-0"><i class="bi bi-clock-history"></i> Recently Sent</h6>
            </div>
            <div class="card-body">
                <?php 
                mysqli_data_seek($recent_reminders, 0);
                if (mysqli_num_rows($recent_reminders) > 0): 
                ?>
                    <?php $count = 0; ?>
                    <?php while ($reminder = mysqli_fetch_assoc($recent_reminders)): ?>
                        <?php if ($count++ < 5): ?>
                            <div class="mb-3 pb-3 border-bottom">
                                <h6 class="mb-1"><?php echo htmlspecialchars($reminder['subject']); ?></h6>
                                <p class="mb-1 small text-muted">
                                    <i class="bi bi-person"></i> <?php echo htmlspecialchars(trim($reminder['first_name'] . ' ' . $reminder['last_name'])); ?>
                                </p>
                                <small class="text-muted">
                                    <i class="bi bi-calendar"></i> <?php echo date('M d, Y', strtotime($reminder['created_at'])); ?>
                                </small>
                            </div>
                        <?php endif; ?>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="text-muted text-center mb-0">No reminders sent yet</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('recipient_type').addEventListener('change', function() {
    const specificDiv = document.getElementById('specific_user_div');
    const specificSelect = document.getElementById('specific_user_id');
    
    if (this.value === 'specific') {
        specificDiv.style.display = 'block';
        specificSelect.required = true;
    } else {
        specificDiv.style.display = 'none';
        specificSelect.required = false;
    }
});

function useTemplate(type) {
    const subjectField = document.querySelector('input[name="subject"]');
    const messageField = document.querySelector('textarea[name="message"]');
    if (type === 'cert') {
        subjectField.value = 'Certificate Renewal Reminder';
        messageField.value = 'Dear Alumni,\n\nThis is a friendly reminder that your TESDA certificate will be expiring soon. Please prepare the necessary documents for renewal.\n\nFor inquiries, please contact the TESDA Provincial Office.\n\nThank you.';
    } else if (type === 'update') {
        subjectField.value = 'Profile Update Request';
        messageField.value = 'Dear Alumni,\n\nWe kindly request you to update your profile information in our alumni tracking system. This helps us serve you better.\n\nPlease login to your account and update your details.\n\nThank you for your cooperation.';
    } else if (type === 'employment') {
        subjectField.value = 'Employment Status Update';
        messageField.value = 'Dear Alumni,\n\nWe are conducting our regular employment survey. Please take a moment to update your current employment status in the system.\n\nYour response is valuable for our records and reporting.\n\nThank you.';
    }
    if (window.innerWidth <= 768) {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
}
</script>

<?php include 'includes/footer.php'; ?>
