<?php

$host = getenv('ECOM_DB_HOST') ?: '127.0.0.1';
$username = getenv('ECOM_DB_USER') ?: 'root';
$password = getenv('ECOM_DB_PASSWORD') ?: '';
$database = getenv('ECOM_DB_NAME') ?: 'ecommerce_course';
$port = (int) (getenv('ECOM_DB_PORT') ?: 3306);

try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn = mysqli_connect($host, $username, $password, $database, $port);
    mysqli_set_charset($conn, 'utf8mb4');
} catch (mysqli_sql_exception $e) {
    error_log('Ecommerce database connection failed: ' . $e->getMessage());
    http_response_code(503);
    exit('Database connection failed. Please try again later.');
}
