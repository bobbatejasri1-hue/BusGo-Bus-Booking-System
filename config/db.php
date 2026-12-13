<?php
// Local demo defaults only. Set environment variables for other environments.
$host = getenv('BUSGO_DB_HOST') ?: 'localhost';
$user = getenv('BUSGO_DB_USER') ?: 'root';
$password = getenv('BUSGO_DB_PASSWORD');
$password = $password === false ? '' : $password;
$database = getenv('BUSGO_DB_NAME') ?: 'bus_booking_db';
try {
    $conn = new mysqli($host, $user, $password, $database);
    if ($conn->connect_errno) {
        throw new RuntimeException('Database connection failed');
    }
    $conn->set_charset('utf8mb4');
} catch (Throwable $e) {
    http_response_code(500);
    exit('Database connection failed. Check your local configuration.');
}
