<?php

function get_active_jobs($conn, $limit = null) {
    $sql = "SELECT jp.*, u.email as posted_by_email,
            (SELECT COUNT(*) FROM job_applications WHERE job_id = jp.job_id) as application_count
            FROM job_posts jp
            LEFT JOIN users u ON jp.posted_by = u.user_id
            WHERE jp.is_active = 1
            AND (jp.application_deadline IS NULL OR jp.application_deadline >= CURDATE())
            ORDER BY jp.created_at DESC";

    if ($limit) {
        $sql .= " LIMIT " . intval($limit);
    }

    return mysqli_query($conn, $sql);
}
function get_all_jobs($conn) {
    $sql = "SELECT jp.*, u.email as posted_by_email,
            (SELECT COUNT(*) FROM job_applications WHERE job_id = jp.job_id) as application_count
            FROM job_posts jp
            LEFT JOIN users u ON jp.posted_by = u.user_id
            ORDER BY jp.created_at DESC";

    return mysqli_query($conn, $sql);
}

function get_job_by_id($conn, $job_id) {
    $stmt = mysqli_prepare($conn, "
        SELECT jp.*, u.email as posted_by_email,
        (SELECT COUNT(*) FROM job_applications WHERE job_id = jp.job_id) as application_count
        FROM job_posts jp
        LEFT JOIN users u ON jp.posted_by = u.user_id
        WHERE jp.job_id = ?
    ");
    mysqli_stmt_bind_param($stmt, "i", $job_id);
    mysqli_stmt_execute($stmt);
    return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}
function has_user_applied($conn, $job_id, $user_id) {
    $stmt = mysqli_prepare($conn, "SELECT application_id FROM job_applications WHERE job_id = ? AND user_id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $job_id, $user_id);
    mysqli_stmt_execute($stmt);
    return mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0;
}
function get_job_applications($conn, $job_id) {
    $stmt = mysqli_prepare($conn, "
        SELECT ja.*,
               u.email,
               ap.first_name,
               ap.last_name,
               ap.contact_number,
               ap.employment_status,
               ap.course_completed
        FROM job_applications ja
        JOIN users u ON ja.user_id = u.user_id
        LEFT JOIN alumni_profiles ap ON ja.user_id = ap.user_id
        WHERE ja.job_id = ?
        ORDER BY ja.applied_at DESC
    ");
    mysqli_stmt_bind_param($stmt, "i", $job_id);
    mysqli_stmt_execute($stmt);
    return mysqli_stmt_get_result($stmt);
}

function get_user_applications($conn, $user_id) {
    $stmt = mysqli_prepare($conn, "
        SELECT ja.*, jp.job_title, jp.company_name, jp.location, jp.employment_type
        FROM job_applications ja
        JOIN job_posts jp ON ja.job_id = jp.job_id
        WHERE ja.user_id = ?
        ORDER BY ja.applied_at DESC
    ");
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    return mysqli_stmt_get_result($stmt);
}
function create_job_application($conn, $job_id, $user_id, $cover_letter, $resume_path = null) {
    $stmt = mysqli_prepare($conn, "
        INSERT INTO job_applications (job_id, user_id, cover_letter, resume_path)
        VALUES (?, ?, ?, ?)
    ");
    mysqli_stmt_bind_param($stmt, "iiss", $job_id, $user_id, $cover_letter, $resume_path);
    return mysqli_stmt_execute($stmt);
}
function update_application_status($conn, $application_id, $status, $notes = null) {
    if ($notes) {
        $stmt = mysqli_prepare($conn, "UPDATE job_applications SET status = ?, notes = ? WHERE application_id = ?");
        mysqli_stmt_bind_param($stmt, "ssi", $status, $notes, $application_id);
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE job_applications SET status = ? WHERE application_id = ?");
        mysqli_stmt_bind_param($stmt, "si", $status, $application_id);
    }
    return mysqli_stmt_execute($stmt);
}
function get_job_statistics($conn) {
    $stats = [];

    $stats['total_jobs'] = mysqli_fetch_assoc(
        mysqli_query($conn, "SELECT COUNT(*) as count FROM job_posts")
    )['count'];

    $stats['active_jobs'] = mysqli_fetch_assoc(
        mysqli_query($conn, "SELECT COUNT(*) as count FROM job_posts WHERE is_active = 1 AND (application_deadline IS NULL OR application_deadline >= CURDATE())")
    )['count'];

    $stats['total_applications'] = mysqli_fetch_assoc(
        mysqli_query($conn, "SELECT COUNT(*) as count FROM job_applications")
    )['count'];

    $status_query = mysqli_query($conn, "SELECT status, COUNT(*) as count FROM job_applications GROUP BY status");
    $stats['by_status'] = [];
    while ($row = mysqli_fetch_assoc($status_query)) {
        $stats['by_status'][$row['status']] = $row['count'];
    }

    $stats['hired'] = $stats['by_status']['Hired'] ?? 0;

    return $stats;
}
function delete_job_post($conn, $job_id) {
    $stmt = mysqli_prepare($conn, "DELETE FROM job_posts WHERE job_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $job_id);
    return mysqli_stmt_execute($stmt);
}

function toggle_job_status($conn, $job_id) {
    $stmt = mysqli_prepare($conn, "UPDATE job_posts SET is_active = NOT is_active WHERE job_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $job_id);
    return mysqli_stmt_execute($stmt);
}

function search_jobs($conn, $search_term, $employment_type = null, $location = null) {
    $sql = "SELECT jp.*,
            (SELECT COUNT(*) FROM job_applications WHERE job_id = jp.job_id) as application_count
            FROM job_posts jp
            WHERE jp.is_active = 1
            AND (jp.application_deadline IS NULL OR jp.application_deadline >= CURDATE())";

    $params = [];
    $types = "";

    if (!empty($search_term)) {
        $sql .= " AND (jp.job_title LIKE ? OR jp.company_name LIKE ? OR jp.job_description LIKE ?)";
        $search_param = "%$search_term%";
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
        $types .= "sss";
    }

    if (!empty($employment_type)) {
        $sql .= " AND jp.employment_type = ?";
        $params[] = $employment_type;
        $types .= "s";
    }

    if (!empty($location)) {
        $sql .= " AND jp.location LIKE ?";
        $location_param = "%$location%";
        $params[] = $location_param;
        $types .= "s";
    }

    $sql .= " ORDER BY jp.created_at DESC";

    if (!empty($params)) {
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        return mysqli_stmt_get_result($stmt);
    } else {
        return mysqli_query($conn, $sql);
    }
}

function log_activity($conn, $user_id, $action, $description, $table_affected = null, $record_id = null) {
    $stmt = mysqli_prepare($conn, "
        INSERT INTO audit_logs (user_id, action, table_affected, record_id, description, ip_address, user_agent)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';

    mysqli_stmt_bind_param($stmt, "issssss",
        $user_id,
        $action,
        $table_affected,
        $record_id,
        $description,
        $ip_address,
        $user_agent
    );

    return mysqli_stmt_execute($stmt);
}
?>