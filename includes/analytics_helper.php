<?php

function get_employment_stats($conn) {
    $stats = [];
    $query = "SELECT
                employment_status,
                COUNT(*) as count
              FROM alumni_profiles
              WHERE employment_status IS NOT NULL
              GROUP BY employment_status";

    $result = mysqli_query($conn, $query);
    while ($row = mysqli_fetch_assoc($result)) {
        $stats['by_status'][$row['employment_status']] = $row['count'];
    }
    $query = "SELECT
                COALESCE(course, course_completed) as course_name,
                employment_status,
                COUNT(*) as count
              FROM alumni_profiles
              WHERE COALESCE(course, course_completed) IS NOT NULL
              AND employment_status IS NOT NULL
              GROUP BY course_name, employment_status
              ORDER BY course_name";

    $result = mysqli_query($conn, $query);
    while ($row = mysqli_fetch_assoc($result)) {
        $stats['by_course'][$row['course_name']][$row['employment_status']] = $row['count'];
    }
    $total = array_sum($stats['by_status'] ?? []);
    $employed = ($stats['by_status']['Employed'] ?? 0) + ($stats['by_status']['Self-Employed'] ?? 0);
    $stats['employment_rate'] = $total > 0 ? round(($employed / $total) * 100, 2) : 0;

    return $stats;
}

function get_course_stats($conn) {
    $stats = [];

    $query = "SELECT
                COALESCE(course, course_completed) as course_name,
                COUNT(*) as count,
                AVG(CASE WHEN employment_status IN ('Employed', 'Self-Employed') THEN 1 ELSE 0 END) * 100 as employment_rate
              FROM alumni_profiles
              WHERE COALESCE(course, course_completed) IS NOT NULL
              GROUP BY course_name
              ORDER BY count DESC";

    $result = mysqli_query($conn, $query);
    while ($row = mysqli_fetch_assoc($result)) {
        $stats['by_course'][$row['course_name']] = [
            'count' => $row['count'],
            'employment_rate' => round($row['employment_rate'], 2)
        ];
    }

    $query = "SELECT
                COALESCE(graduation_year, batch_year) as year,
                COUNT(*) as count
              FROM alumni_profiles
              WHERE COALESCE(graduation_year, batch_year) IS NOT NULL
              GROUP BY year
              ORDER BY year DESC
              LIMIT 10";

    $result = mysqli_query($conn, $query);
    while ($row = mysqli_fetch_assoc($result)) {
        $stats['by_year'][$row['year']] = $row['count'];
    }

    return $stats;
}

function get_demographic_stats($conn) {
    $stats = [];
    $query = "SELECT
                gender,
                COUNT(*) as count
              FROM alumni_profiles
              WHERE gender IS NOT NULL
              GROUP BY gender";

    $result = mysqli_query($conn, $query);
    while ($row = mysqli_fetch_assoc($result)) {
        $stats['by_gender'][$row['gender']] = $row['count'];
    }
    $query = "SELECT
                CASE
                    WHEN TIMESTAMPDIFF(YEAR, date_of_birth, CURDATE()) < 20 THEN 'Under 20'
                    WHEN TIMESTAMPDIFF(YEAR, date_of_birth, CURDATE()) BETWEEN 20 AND 25 THEN '20-25'
                    WHEN TIMESTAMPDIFF(YEAR, date_of_birth, CURDATE()) BETWEEN 26 AND 30 THEN '26-30'
                    WHEN TIMESTAMPDIFF(YEAR, date_of_birth, CURDATE()) BETWEEN 31 AND 35 THEN '31-35'
                    WHEN TIMESTAMPDIFF(YEAR, date_of_birth, CURDATE()) BETWEEN 36 AND 40 THEN '36-40'
                    ELSE 'Over 40'
                END as age_group,
                COUNT(*) as count
              FROM alumni_profiles
              WHERE date_of_birth IS NOT NULL
              GROUP BY age_group
              ORDER BY age_group";

    $result = mysqli_query($conn, $query);
    while ($row = mysqli_fetch_assoc($result)) {
        $stats['by_age'][$row['age_group']] = $row['count'];
    }
    $query = "SELECT
                city,
                COUNT(*) as count
              FROM alumni_profiles
              WHERE city IS NOT NULL AND city != ''
              GROUP BY city
              ORDER BY count DESC
              LIMIT 10";

    $result = mysqli_query($conn, $query);
    while ($row = mysqli_fetch_assoc($result)) {
        $stats['by_location'][$row['city']] = $row['count'];
    }

    return $stats;
}

function get_trend_stats($conn, $months = 12) {
    $stats = [];

    $query = "SELECT
                DATE_FORMAT(created_at, '%Y-%m') as month,
                COUNT(*) as count
              FROM users
              WHERE role = 'alumni'
              AND created_at >= DATE_SUB(NOW(), INTERVAL ? MONTH)
              GROUP BY month
              ORDER BY month";

    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $months);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    while ($row = mysqli_fetch_assoc($result)) {
        $stats['registrations'][$row['month']] = $row['count'];
    }

    return $stats;
}

function get_summary_stats($conn) {
    $stats = [];

    $stats['total_alumni'] = mysqli_fetch_assoc(
        mysqli_query($conn, "SELECT COUNT(*) as count FROM alumni_profiles")
    )['count'];

    $stats['active_users'] = mysqli_fetch_assoc(
        mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE is_active = 1 AND role = 'alumni'")
    )['count'];

    $stats['employed'] = mysqli_fetch_assoc(
        mysqli_query($conn, "SELECT COUNT(*) as count FROM alumni_profiles WHERE employment_status IN ('Employed', 'Self-Employed')")
    )['count'];

    $stats['unemployed'] = mysqli_fetch_assoc(
        mysqli_query($conn, "SELECT COUNT(*) as count FROM alumni_profiles WHERE employment_status = 'Unemployed'")
    )['count'];

    $stats['total_certificates'] = mysqli_fetch_assoc(
        mysqli_query($conn, "SELECT COUNT(*) as count FROM certificates")
    )['count'];

    $total_with_status = $stats['employed'] + $stats['unemployed'];
    $stats['employment_rate'] = $total_with_status > 0
        ? round(($stats['employed'] / $total_with_status) * 100, 2)
        : 0;

    return $stats;
}
function cache_analytics_data($conn, $key, $data, $expires_minutes = 60) {
    $expires_at = date('Y-m-d H:i:s', strtotime("+$expires_minutes minutes"));
    $data_json = json_encode($data);

    $stmt = mysqli_prepare($conn, "
        INSERT INTO analytics_cache (cache_key, cache_data, expires_at)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE
            cache_data = VALUES(cache_data),
            expires_at = VALUES(expires_at),
            updated_at = CURRENT_TIMESTAMP
    ");

    mysqli_stmt_bind_param($stmt, "sss", $key, $data_json, $expires_at);
    return mysqli_stmt_execute($stmt);
}

function get_cached_analytics($conn, $key) {
    $stmt = mysqli_prepare($conn, "
        SELECT cache_data
        FROM analytics_cache
        WHERE cache_key = ?
        AND expires_at > NOW()
    ");

    mysqli_stmt_bind_param($stmt, "s", $key);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($row = mysqli_fetch_assoc($result)) {
        return json_decode($row['cache_data'], true);
    }

    return null;
}
?>