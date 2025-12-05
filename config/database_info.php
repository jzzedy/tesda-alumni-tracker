<?php

require_once 'config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TESDA Alumni Tracker - Database Info</title>
    <link href="https:
</head>
<body>
    <div class="container mt-4">
        <h2 class="mb-4">🗄️ TESDA Alumni Tracker - Database Structure</h2>
        
        <?php
        
        $result = mysqli_query($conn, "SHOW TABLES");
        
        if ($result) {
            echo '<div class="alert alert-success">Database: <strong>' . DB_NAME . '</strong></div>';
            echo '<div class="row">';
            
            while ($row = mysqli_fetch_array($result)) {
                $table_name = $row[0];
                
                
                $structure = mysqli_query($conn, "DESCRIBE $table_name");
                
                echo '<div class="col-md-6 mb-4">';
                echo '<div class="card">';
                echo '<div class="card-header bg-primary text-white">';
                echo '<h5 class="mb-0">📋 ' . $table_name . '</h5>';
                echo '</div>';
                echo '<div class="card-body p-0">';
                echo '<table class="table table-sm mb-0">';
                echo '<thead><tr><th>Field</th><th>Type</th><th>Key</th></tr></thead>';
                echo '<tbody>';
                
                while ($field = mysqli_fetch_assoc($structure)) {
                    echo '<tr>';
                    echo '<td><code>' . $field['Field'] . '</code></td>';
                    echo '<td>' . $field['Type'] . '</td>';
                    echo '<td>' . $field['Key'] . '</td>';
                    echo '</tr>';
                }
                
                echo '</tbody></table>';
                echo '</div></div></div>';
            }
            
            echo '</div>';
            
            
            $user_count = mysqli_query($conn, "SELECT COUNT(*) as count FROM users");
            $count = mysqli_fetch_assoc($user_count);
            
            echo '<div class="alert alert-info mt-3">';
            echo '<strong>Default Accounts Created:</strong> ' . $count['count'] . ' user(s)';
            echo '<ul class="mt-2 mb-0">';
            echo '<li>Superadmin: <code>superadmin@tesda.gov.ph</code> / Password: <code>Admin@123</code></li>';
            echo '<li>Admin: <code>admin@tesda.gov.ph</code> / Password: <code>Admin@123</code></li>';
            echo '</ul>';
            echo '<small class="text-danger">⚠️ Change the password!</small>';
            echo '</div>';
        }
        ?>
        
        <div class="mt-3">
            <a href="../test_connection.php" class="btn btn-secondary">← Back to Connection Test</a>
        </div>
    </div>
</body>
</html>