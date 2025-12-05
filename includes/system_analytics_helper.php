<?php

function get_system_user_stats($conn) {
    $stats = [];

    $role_query = mysqli_query($conn, "
        SELECT role, COUNT(*) as count
        FROM users
        GROUP BY role
    ");
    while ($row = mysqli_fetch_assoc($role_query)) {
        $stats['by_role'][$row['role']] = $row['count'];
    }

    $active_query = mysqli_query($conn, "
        SELECT
            SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active,
            SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive
        FROM users
    ");
    $active_data = mysqli_fetch_assoc($active_query);
    $stats['active'] = $active_data['active'];
    $stats['inactive'] = $active_data['inactive'];

    $growth_query = mysqli_query($conn, "
        SELECT
            DATE_FORMAT(created_at, '%Y-%m') as month,
            COUNT(*) as count
        FROM users
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
        GROUP BY month
        ORDER BY month ASC
    ");
    $stats['growth'] = [];
    while ($row = mysqli_fetch_assoc($growth_query)) {
        $stats['growth'][$row['month']] = $row['count'];
    }

    $stats['recent_registrations'] = mysqli_fetch_assoc(
        mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")
    )['count'];

    return $stats;
}
function get_login_activity_stats($conn) {
    $stats = [];

    $stats['today'] = mysqli_fetch_assoc(
        mysqli_query($conn, "SELECT COUNT(*) as count FROM audit_logs WHERE action = 'Login' AND DATE(created_at) = CURDATE()")
    )['count'];

    $stats['this_week'] = mysqli_fetch_assoc(
        mysqli_query($conn, "SELECT COUNT(*) as count FROM audit_logs WHERE action = 'Login' AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")
    )['count'];

    $stats['this_month'] = mysqli_fetch_assoc(
        mysqli_query($conn, "SELECT COUNT(*) as count FROM audit_logs WHERE action = 'Login' AND MONTH(created_at) = MONTH(NOW())")
    )['count'];

    $trend_query = mysqli_query($conn, "
        SELECT
            DATE(created_at) as date,
            COUNT(*) as count
        FROM audit_logs
        WHERE action = 'Login'
        AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY DATE(created_at)
        ORDER BY date ASC
    ");
    $stats['daily_trend'] = [];
    while ($row = mysqli_fetch_assoc($trend_query)) {
        $stats['daily_trend'][$row['date']] = $row['count'];
    }
    $active_users_query = mysqli_query($conn, "
        SELECT
            u.user_id,
            CONCAT(ap.first_name, ' ', ap.last_name) as name,
            u.email,
            COUNT(al.log_id) as login_count
        FROM users u
        LEFT JOIN alumni_profiles ap ON u.user_id = ap.user_id
        LEFT JOIN audit_logs al ON u.user_id = al.user_id AND al.action = 'Login'
        WHERE al.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY u.user_id
        ORDER BY login_count DESC
        LIMIT 10
    ");
    $stats['most_active'] = [];
    while ($row = mysqli_fetch_assoc($active_users_query)) {
        $stats['most_active'][] = $row;
    }

    return $stats;
}
function get_database_stats($conn) {
    $stats = [];
    $tables = [
        'users',
        'alumni_profiles',
        'certificates',
        'employment_records',
        'reminders',
        'audit_logs',
        'password_resets',
        'analytics_cache',
        'report_logs'
    ];

    $stats['tables'] = [];
    foreach ($tables as $table) {
        $result = mysqli_query($conn, "
            SELECT
                COUNT(*) as row_count,
                ROUND(((data_length + index_length) / 1024 / 1024), 2) as size_mb
            FROM information_schema.TABLES
            WHERE table_schema = DATABASE()
            AND table_name = '$table'
        ");

        if ($result && $row = mysqli_fetch_assoc($result)) {
            $stats['tables'][$table] = [
                'rows' => $row['row_count'] ?? 0,
                'size' => $row['size_mb'] ?? 0
            ];
        }
    }

    $size_result = mysqli_query($conn, "
        SELECT
            ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) as total_size_mb
        FROM information_schema.TABLES
        WHERE table_schema = DATABASE()
    ");
    $stats['total_size'] = mysqli_fetch_assoc($size_result)['total_size_mb'];

    $stats['total_records'] = 0;
    foreach ($stats['tables'] as $table_stats) {
        $stats['total_records'] += $table_stats['rows'];
    }

    return $stats;
}
function get_storage_stats($conn) {
    $stats = [];
    $cert_query = mysqli_query($conn, "
        SELECT COUNT(*) as count
        FROM certificates
    ");
    $stats['total_certificates'] = mysqli_fetch_assoc($cert_query)['count'];

    $pic_query = mysqli_query($conn, "
        SELECT COUNT(*) as count
        FROM alumni_profiles
        WHERE profile_picture IS NOT NULL AND profile_picture != ''
    ");
    $stats['total_profile_pictures'] = mysqli_fetch_assoc($pic_query)['count'];

    $uploads_dir = '../uploads';
    $stats['storage_used_mb'] = 0;

    if (is_dir($uploads_dir)) {
        $stats['storage_used_mb'] = round(get_directory_size($uploads_dir) / 1024 / 1024, 2);
    }

    $stats['estimated_files'] = $stats['total_certificates'] + $stats['total_profile_pictures'];

    return $stats;
}

function get_directory_size($directory) {
    $size = 0;

    if (!is_dir($directory)) {
        return 0;
    }

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)) as $file) {
        $size += $file->getSize();
    }

    return $size;
}
function get_performance_metrics($conn) {
    $stats = [];

    $stats['avg_response_time'] = 'N/A';

    $stats['db_status'] = mysqli_ping($conn) ? 'Connected' : 'Disconnected';

    $stats['php_version'] = phpversion();

    $version_result = mysqli_query($conn, "SELECT VERSION() as version");
    $stats['mysql_version'] = mysqli_fetch_assoc($version_result)['version'];

    $stats['server_software'] = $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown';

    $stats['memory_usage'] = round(memory_get_usage() / 1024 / 1024, 2) . ' MB';
    $stats['memory_peak'] = round(memory_get_peak_usage() / 1024 / 1024, 2) . ' MB';

    return $stats;
}
function get_activity_breakdown($conn) {
    $stats = [];

    $activity_query = mysqli_query($conn, "
        SELECT
            action,
            COUNT(*) as count
        FROM audit_logs
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY action
        ORDER BY count DESC
    ");

    $stats['by_type'] = [];
    while ($row = mysqli_fetch_assoc($activity_query)) {
        $stats['by_type'][$row['action']] = $row['count'];
    }

    $stats['total_activities'] = array_sum($stats['by_type']);

    return $stats;
}

function get_system_health($conn) {
    $health = [
        'overall' => 'Good',
        'issues' => [],
        'warnings' => [],
        'recommendations' => []
    ];

    $db_stats = get_database_stats($conn);
    if ($db_stats['total_size'] > 500) {
        $health['warnings'][] = 'Database size is large (' . $db_stats['total_size'] . ' MB). Consider archiving old data.';
    }

    $inactive_count = mysqli_fetch_assoc(
        mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE is_active = 0")
    )['count'];

    if ($inactive_count > 50) {
        $health['warnings'][] = $inactive_count . ' inactive users. Consider cleaning up old accounts.';
    }

    $old_logs = mysqli_fetch_assoc(
        mysqli_query($conn, "SELECT COUNT(*) as count FROM audit_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 6 MONTH)")
    )['count'];

    if ($old_logs > 10000) {
        $health['recommendations'][] = 'Archive activity logs older than 6 months (' . number_format($old_logs) . ' records).';
    }

    $no_profile = mysqli_fetch_assoc(
        mysqli_query($conn, "
            SELECT COUNT(*) as count
            FROM users u
            LEFT JOIN alumni_profiles ap ON u.user_id = ap.user_id
            WHERE u.role = 'alumni' AND ap.profile_id IS NULL
        ")
    )['count'];

    if ($no_profile > 0) {
        $health['warnings'][] = $no_profile . ' alumni users without complete profiles.';
    }

    if (count($health['issues']) > 0) {
        $health['overall'] = 'Critical';
    } elseif (count($health['warnings']) > 2) {
        $health['overall'] = 'Fair';
    } elseif (count($health['warnings']) > 0 || count($health['recommendations']) > 0) {
        $health['overall'] = 'Good';
    } else {
        $health['overall'] = 'Excellent';
    }

    return $health;
}
?>