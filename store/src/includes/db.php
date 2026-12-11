<?php
function db() {
    static $conn = null;
    if ($conn instanceof mysqli) {
        return $conn;
    }
    mysqli_report(MYSQLI_REPORT_OFF);
    $conn = new mysqli(
        getenv('DB_HOST') ?: '127.0.0.1',
        getenv('DB_USER') ?: 'vuln',
        getenv('DB_PASS') ?: 'vulnpass',
        getenv('DB_NAME') ?: 'vulnstore',
        (int)(getenv('DB_PORT') ?: 3306)
    );
    $conn->set_charset('utf8mb4');
    return $conn;
}
