<?php
require_once __DIR__ . '/helpers.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli(
        getenv('ANWAR_DB_HOST') ?: 'localhost',
        getenv('ANWAR_DB_USER') ?: 'root',
        getenv('ANWAR_DB_PASSWORD') ?: '',
        getenv('ANWAR_DB_NAME') ?: 'anwarphones'
    );
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $exception) {
    http_response_code(500);
    exit('Database connection failed. Check MySQL and the database configuration.');
}

if (basename((string)($_SERVER['SCRIPT_NAME'] ?? '')) !== 'login.php') {
    require_login();
}
