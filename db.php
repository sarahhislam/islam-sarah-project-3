<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$host = getenv('RDS_HOSTNAME') ?: 'project3-database.crys6u2a2x0u.us-east-2.rds.amazonaws.com';
$user = getenv('RDS_USERNAME') ?: 'LewisGeorge';
$pass = getenv('RDS_PASSWORD') ?: 'LewisGeorge!';
$db   = getenv('RDS_DB_NAME')  ?: 'project3';
$port = getenv('RDS_PORT')     ?: 3306;

try {
    $conn = new mysqli($host, $user, $pass, $db, (int)$port);
    $conn->set_charset("utf8mb4");
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    die("<div style='font-family:sans-serif;padding:20px;color:#5B1E32;background:#BDD3E2;'>Database connection failed. Please verify RDS configuration.</div>");
}
?>