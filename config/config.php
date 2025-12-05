<?php

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_NAME', getenv('DB_NAME') ?: 'tesda_alumni_db');

$railway_url = getenv('RAILWAY_PUBLIC_DOMAIN');
if ($railway_url) {
    define('BASE_URL', 'https://' . $railway_url . '/');
} else {
    define('BASE_URL', 'http://localhost/tesda-alumni-tracker/');
}

$is_railway = getenv('RAILWAY_ENVIRONMENT') !== false;

if ($is_railway) {
    $conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    if (!$conn) {
        die("Connection failed: " . mysqli_connect_error());
    }
} else {
    $conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS);

    if (!$conn) {
        die("Connection failed: " . mysqli_connect_error());
    }

    $sql = "CREATE DATABASE IF NOT EXISTS " . DB_NAME;
    if (mysqli_query($conn, $sql)) {
        mysqli_select_db($conn, DB_NAME);
    } else {
        die("Error creating database: " . mysqli_error($conn));
    }
}

mysqli_set_charset($conn, "utf8mb4");

$upload_dirs = [
    'uploads/certificates',
    'uploads/resumes',
    'uploads/profile_pictures'
];

foreach ($upload_dirs as $dir) {
    if (!file_exists($dir)) {
        mkdir($dir, 0755, true);
    }
}

?>