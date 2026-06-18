<?php
// Database Configuration
define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'esti_cgms');
define('DB_PORT', 3306);

// Enable mysqli error reporting
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
    $conn->set_charset("utf8");
} catch (mysqli_sql_exception $e) {
    die(json_encode([
        'error' => 'Database connection failed.',
        'details' => $e->getMessage()  // Remove this line in production
    ]));
}

function sanitize($conn, $data) {
    return $conn->real_escape_string(trim($data));
}
?>