<?php

require_once '../config/config.php';
require_once '../includes/session.php';

require_role('alumni');

$current_page = 'reminders';
$page_title = 'Reminders';

$user_id = get_user_id();
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'mark_read') {
        $reminder_id = intval($_POST['reminder_id']);
        $stmt = mysqli_prepare($conn, "UPDATE reminders SET is_read = 1 WHERE reminder_id = ? AND user_id = ?");
        mysqli_stmt_bind_param($stmt, "ii", $reminder_id, $user_id);
        
        if (mysqli_stmt_execute($stmt)) {
            $success = 'Reminder marked as read!';
        }
    } elseif ($_POST['action'] === 'mark_all_read') {
        $stmt = mysqli_prepare($conn, "UPDATE reminders SET is_read = 1 WHERE user_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        
        if (mysqli_stmt_execute($stmt)) {
            $success = 'All reminders marked as read!';
        }
    } elseif ($_POST['action'] === 'delete') {
        $reminder_id = intval($_POST['reminder_id']);
        $stmt = mysqli_prepare($conn, "DELETE FROM reminders WHERE reminder_id = ? AND user_id = ?");
        mysqli_stmt_bind_param($stmt, "ii", $reminder_id, $user_id);
        
        if (mysqli_stmt_execute($stmt)) {
            $success = 'Reminder deleted!';
        }
    }
}

$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$query_str = "SELECT r.*, c.certificate_name 
              FROM reminders r 
              LEFT JOIN certificates c ON r.certificate_id = c.certificate_id 
              WHERE r.user_id = ?";

if ($filter === 'unread') {
    $query_str .= " AND r.is_read = 0";
} elseif ($filter === 'read') {
    $query_str .= " AND r.is_read = 1";
}

$query_str .= " ORDER BY r.is_read ASC, r.created_at DESC";

$query = mysqli_prepare($conn, $query_str);
mysqli_stmt_bind_param($query, "i", $user_id);
mysqli_stmt_execute($query);
$reminders = mysqli_stmt_get_result($query);
$count_query = mysqli_prepare($conn, "SELECT COUNT(*) as count FROM reminders WHERE user_id = ? AND is_read = 0");
mysqli_stmt_bind_param($count_query, "i", $user_id);
mysqli_stmt_execute($count_query);
$unread_count = mysqli_fetch_assoc(mysqli_stmt_get_result($count_query))['count'];

include 'includes/header.php';
?>
<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle-fill"></i> <?php echo $success; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row mb-4">
    <div class="col-md-8">
        <div class="btn-group" role="group">
            <a href="?filter=all" class="btn btn-outline-primary <?php echo $filter === 'all' ? 'active' : ''; ?>">
                All Reminders
            </a>
            <a href="?filter=unread" class="btn btn-outline-primary <?php echo $filter === 'unread' ? 'active' : ''; ?>">
                Unread <?php echo $unread_count > 0 ? "($unread_count)" : ''; ?>
            </a>
            <a href="?filter=read" class="btn btn-outline-primary <?php echo $filter === 'read' ? 'active' : ''; ?>">
                Read
            </a>
        </div>
    </div>
    
    <div class="col-md-4 text-end">
        <?php if ($unread_count > 0): ?>
            <form method="POST" class="d-inline">
                <input type="hidden" name="action" value="mark_all_read">
                <button type="submit" class="btn btn-outline-success">
                    <i class="bi bi-check-all"></i> Mark All as Read
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <?php if (mysqli_num_rows($reminders) > 0): ?>
            <div class="list-group">
                <?php while ($reminder = mysqli_fetch_assoc($reminders)): ?>
                    <div class="list-group-item <?php echo $reminder['is_read'] ? '' : 'list-group-item-warning'; ?>">
                        <div class="d-flex w-100 justify-content-between align-items-start">
                            <div class="flex-grow-1">
                                <div class="d-flex align-items-center mb-2">
                                    <?php if (!$reminder['is_read']): ?>
                                        <span class="badge bg-warning text-dark me-2">New</span>
                                    <?php endif; ?>
                                    
                                    <?php
                                    $icon_class = 'bi-bell';
                                    $badge_class = 'bg-info';
                                    
                                    switch ($reminder['reminder_type']) {
                                        case 'Certificate Renewal':
                                            $icon_class = 'bi-file-earmark-text';
                                            $badge_class = 'bg-danger';
                                            break;
                                        case 'Document Update':
                                            $icon_class = 'bi-file-earmark-arrow-up';
                                            $badge_class = 'bg-warning';
                                            break;
                                        case 'Employment Status':
                                            $icon_class = 'bi-briefcase';
                                            $badge_class = 'bg-primary';
                                            break;
                                    }
                                    ?>
                                    
                                    <span class="badge <?php echo $badge_class; ?>">
                                        <i class="<?php echo $icon_class; ?>"></i> 
                                        <?php echo htmlspecialchars($reminder['reminder_type']); ?>
                                    </span>
                                    
                                    <h6 class="mb-0 ms-2"><?php echo htmlspecialchars($reminder['subject']); ?></h6>
                                </div>
                                
                                <p class="mb-2"><?php echo nl2br(htmlspecialchars($reminder['message'])); ?></p>
                                
                                <?php if ($reminder['certificate_name']): ?>
                                    <p class="mb-2">
                                        <small class="text-muted">
                                            <i class="bi bi-link-45deg"></i> Related Certificate: 
                                            <strong><?php echo htmlspecialchars($reminder['certificate_name']); ?></strong>
                                        </small>
                                    </p>
                                <?php endif; ?>
                                
                                <div class="d-flex align-items-center text-muted small">
                                    <span>
                                        <i class="bi bi-calendar"></i> 
                                        <?php echo date('M d, Y - h:i A', strtotime($reminder['created_at'])); ?>
                                    </span>
                                    
                                    <?php if ($reminder['due_date']): ?>
                                        <span class="ms-3">
                                            <i class="bi bi-alarm"></i> Due: 
                                            <?php echo date('M d, Y', strtotime($reminder['due_date'])); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="ms-3">
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="reminder_id" value="<?php echo $reminder['reminder_id']; ?>">
                                    
                                    <?php if (!$reminder['is_read']): ?>
                                        <button type="submit" name="action" value="mark_read" 
                                                class="btn btn-sm btn-outline-success me-1" 
                                                title="Mark as Read">
                                            <i class="bi bi-check"></i>
                                        </button>
                                    <?php endif; ?>
                                    
                                    <button type="button" class="btn btn-sm btn-outline-danger"
                                            title="Delete"
                                            onclick="showDeleteReminderModal(<?php echo $reminder['reminder_id']; ?>)">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="card-body text-center py-5">
                    <i class="bi bi-bell-slash" style="font-size: 4rem; color: #ccc;"></i>
                    <h5 class="mt-3">No Reminders</h5>
                    <p class="text-muted">
                        <?php if ($filter === 'unread'): ?>
                            You have no unread reminders.
                        <?php elseif ($filter === 'read'): ?>
                            You have no read reminders.
                        <?php else: ?>
                            You don't have any reminders yet.
                        <?php endif; ?>
                    </p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
<div class="modal fade" id="deleteReminderModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="bi bi-trash"></i> Delete Reminder</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this reminder?</p>
                <p class="text-muted mb-0"><i class="bi bi-info-circle"></i> This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" id="deleteReminderForm" class="d-inline">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="reminder_id" id="deleteReminderId">
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-trash"></i> Yes, Delete
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function showDeleteReminderModal(reminderId) {
    document.getElementById('deleteReminderId').value = reminderId;
    const modal = new bootstrap.Modal(document.getElementById('deleteReminderModal'));
    modal.show();
}
</script>

<?php include 'includes/footer.php'; ?>