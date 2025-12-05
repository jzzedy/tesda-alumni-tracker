<?php

require_once '../config/config.php';
require_once '../includes/session.php';

require_role('superadmin');

$current_page = 'settings';
$page_title = 'System Settings';

$success = '';
$error = '';

if (isset($_GET['action']) && $_GET['action'] === 'backup') {
    $backup_dir = '../backups/';
    if (!is_dir($backup_dir)) {
        mkdir($backup_dir, 0755, true);
    }

    $filename = 'tesda_alumni_db_backup_' . date('Y-m-d_His') . '.sql';
    $filepath = $backup_dir . $filename;

    $tables = [];
    $result = mysqli_query($conn, "SHOW TABLES");
    while ($row = mysqli_fetch_row($result)) {
        $tables[] = $row[0];
    }

    $sql_dump = "-- TESDA Alumni Tracker Database Backup\n";
    $sql_dump .= "-- Generated: " . date('Y-m-d H:i:s') . "\n";
    $sql_dump .= "-- Database: " . DB_NAME . "\n\n";
    $sql_dump .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

    foreach ($tables as $table) {
        $create_result = mysqli_query($conn, "SHOW CREATE TABLE `$table`");
        $create_row = mysqli_fetch_row($create_result);

        $sql_dump .= "-- Table structure for table `$table`\n";
        $sql_dump .= "DROP TABLE IF EXISTS `$table`;\n";
        $sql_dump .= $create_row[1] . ";\n\n";

        $data_result = mysqli_query($conn, "SELECT * FROM `$table`");
        $num_fields = mysqli_num_fields($data_result);

        while ($row = mysqli_fetch_row($data_result)) {
            $sql_dump .= "INSERT INTO `$table` VALUES(";
            for ($i = 0; $i < $num_fields; $i++) {
                if (isset($row[$i])) {
                    $row[$i] = addslashes($row[$i]);
                    $row[$i] = str_replace("\n", "\\n", $row[$i]);
                    $sql_dump .= '"' . $row[$i] . '"';
                } else {
                    $sql_dump .= 'NULL';
                }
                if ($i < ($num_fields - 1)) {
                    $sql_dump .= ',';
                }
            }
            $sql_dump .= ");\n";
        }
        $sql_dump .= "\n";
    }

    $sql_dump .= "SET FOREIGN_KEY_CHECKS=1;\n";

    if (file_put_contents($filepath, $sql_dump)) {
        $admin_id = get_user_id();
        $log = mysqli_prepare($conn, "INSERT INTO audit_logs (user_id, action, description) VALUES (?, 'Database Backup', ?)");
        $log_desc = "Created database backup: $filename";
        mysqli_stmt_bind_param($log, "is", $admin_id, $log_desc);
        mysqli_stmt_execute($log);

        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($filepath));
        readfile($filepath);
        exit;
    } else {
        $error = 'Failed to create backup file.';
    }
}

// Handle restore
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'restore') {
    if (isset($_FILES['backup_file']) && $_FILES['backup_file']['error'] === UPLOAD_ERR_OK) {
        $file_ext = strtolower(pathinfo($_FILES['backup_file']['name'], PATHINFO_EXTENSION));

        if ($file_ext !== 'sql') {
            $error = 'Invalid file type. Only .sql files are allowed.';
        } else {
            $sql_content = file_get_contents($_FILES['backup_file']['tmp_name']);

            mysqli_query($conn, "SET FOREIGN_KEY_CHECKS=0");

            $statements = array_filter(array_map('trim', explode(';', $sql_content)));

            $success_count = 0;
            $error_count = 0;

            foreach ($statements as $statement) {
                if (!empty($statement) && strpos($statement, '--') !== 0) {
                    if (mysqli_query($conn, $statement)) {
                        $success_count++;
                    } else {
                        $error_count++;
                    }
                }
            }

            mysqli_query($conn, "SET FOREIGN_KEY_CHECKS=1");

            if ($error_count === 0) {
                $success = "Database restored successfully! $success_count statements executed.";

                $admin_id = get_user_id();
                $log = mysqli_prepare($conn, "INSERT INTO audit_logs (user_id, action, description) VALUES (?, 'Database Restore', ?)");
                $log_desc = "Restored database from backup: " . $_FILES['backup_file']['name'];
                mysqli_stmt_bind_param($log, "is", $admin_id, $log_desc);
                mysqli_stmt_execute($log);
            } else {
                $error = "Database restore completed with $error_count errors. $success_count statements succeeded.";
            }
        }
    } else {
        $error = 'Please select a backup file to restore.';
    }
}

include 'includes/header.php';
?>

<style>
.settings-info-card {
    background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
}

.settings-db-card {
    background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
}

.settings-about-card {
    background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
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

<!-- Backup and Restore Section -->
<div class="row mb-4">
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="bi bi-download"></i> Database Backup</h5>
            </div>
            <div class="card-body">
                <p class="text-muted">Create a backup of the entire database. This will download a .sql file containing all tables and data.</p>
                <div class="alert alert-info mb-3">
                    <i class="bi bi-info-circle"></i> <strong>Tip:</strong> Create regular backups before making major changes.
                </div>
                <button type="button" class="btn btn-primary w-100" data-bs-toggle="modal" data-bs-target="#backupModal">
                    <i class="bi bi-cloud-download"></i> Download Backup
                </button>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header bg-warning text-dark">
                <h5 class="mb-0"><i class="bi bi-upload"></i> Database Restore</h5>
            </div>
            <div class="card-body">
                <p class="text-muted">Restore the database from a backup file. <strong class="text-danger">Warning:</strong> This will overwrite existing data!</p>
                <form method="POST" enctype="multipart/form-data" id="restoreForm">
                    <input type="hidden" name="action" value="restore">
                    <div class="mb-3">
                        <input type="file" class="form-control" name="backup_file" id="backup_file" accept=".sql" required>
                        <small class="text-muted">Only .sql backup files are accepted</small>
                    </div>
                    <button type="button" class="btn btn-warning w-100" onclick="showRestoreModal()">
                        <i class="bi bi-cloud-upload"></i> Restore Database
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card settings-info-card mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-gear"></i> System Information</h5>
            </div>
            <div class="card-body">
                <table class="table">
                    <tr>
                        <th style="width: 200px;">System Name</th>
                        <td>TESDA Alumni Tracker</td>
                    </tr>
                    <tr>
                        <th>Version</th>
                        <td>1.0.0</td>
                    </tr>
                    <tr>
                        <th>Database</th>
                        <td><?php echo DB_NAME; ?></td>
                    </tr>
                    <tr>
                        <th>PHP Version</th>
                        <td><?php echo phpversion(); ?></td>
                    </tr>
                    <tr>
                        <th>Server</th>
                        <td><?php echo $_SERVER['SERVER_SOFTWARE']; ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="card settings-db-card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-database"></i> Database Statistics</h5>
            </div>
            <div class="card-body">
                <?php
                $tables = ['users', 'alumni_profiles', 'employment_records', 'certificates', 'reminders', 'job_posts', 'audit_logs'];
                ?>
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>Table</th>
                            <th class="text-end">Records</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tables as $table): ?>
                            <?php
                            $count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM $table"))['count'];
                            ?>
                            <tr>
                                <td><code><?php echo $table; ?></code></td>
                                <td class="text-end"><strong><?php echo number_format($count); ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card settings-about-card">
            <div class="card-header bg-white">
                <h6 class="mb-0"><i class="bi bi-info-circle"></i> About</h6>
            </div>
            <div class="card-body">
                <p><strong>TESDA Alumni Tracker</strong></p>
                <p class="text-muted">A comprehensive post-graduate tracing and progress monitoring system for TESDA Provincial Office - Baler, Aurora.</p>
                <hr>
                <p class="mb-1"><strong>Features:</strong></p>
                <ul class="small">
                    <li>Alumni Management</li>
                    <li>Employment Tracking</li>
                    <li>Certificate Management</li>
                    <li>Analytics & Reports</li>
                    <li>Reminder System</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="backupModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="bi bi-download"></i> Confirm Backup</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to create a database backup now?</p>
                <p class="text-muted mb-0"><i class="bi bi-info-circle"></i> This will download a .sql file containing all database tables and data.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <a href="?action=backup" class="btn btn-primary">
                    <i class="bi bi-cloud-download"></i> Create Backup
                </a>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="restoreModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="bi bi-exclamation-triangle"></i> Warning: Database Restore</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger">
                    <strong><i class="bi bi-exclamation-triangle-fill"></i> WARNING:</strong> This action will overwrite ALL existing data in the database!
                </div>
                <p>Are you absolutely sure you want to restore the database from the selected backup file?</p>
                <p class="text-muted mb-0"><i class="bi bi-info-circle"></i> This action cannot be undone. Make sure you have a current backup before proceeding.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" onclick="document.getElementById('restoreForm').submit();">
                    <i class="bi bi-cloud-upload"></i> Yes, Restore Database
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function showRestoreModal() {
    const fileInput = document.getElementById('backup_file');
    if (fileInput.files.length === 0) {
        fileInput.reportValidity();
        return;
    }
    const modal = new bootstrap.Modal(document.getElementById('restoreModal'));
    modal.show();
}
</script>

<?php include 'includes/footer.php'; ?>
