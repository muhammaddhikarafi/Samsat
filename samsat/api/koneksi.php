<?php
$host = getenv('DB_HOST') ?: 'localhost';
$conn = mysqli_init();
mysqli_real_connect(
    $conn, $host,
    getenv('DB_USER') ?: 'root',
    getenv('DB_PASS') ?: '',
    getenv('DB_NAME') ?: 'db_samsat',
    (int) (getenv('DB_PORT') ?: 3306),
    null,
    $host === 'localhost' ? 0 : MYSQLI_CLIENT_SSL
);
$conn->set_charset('utf8mb4');
