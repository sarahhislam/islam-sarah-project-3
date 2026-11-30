<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$host = 'sql306.infinityfree.com';
$user = 'if0_43570110';
$pass = 'ElaP3Qh6iXI';
$db   = 'if0_43570110_project3';
$port = 3306;

try {
    $conn = new mysqli($host, $user, $pass, $db, (int)$port);
    $conn->set_charset("utf8mb4");
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    die("<div style='font-family:sans-serif;padding:20px;color:#5B1E32;background:#BDD3E2;'>Database connection failed.</div>");
}
?>
