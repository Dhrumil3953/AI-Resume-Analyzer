
<?php

$db_host = getenv('DB_HOST');
$db_user = getenv('DB_USER');
$db_pass = getenv('DB_PASS');
$db_name = getenv('DB_NAME');
$port = (int) (getenv('DB_PORT') ?: 4000);

$ca_content = getenv('DB_CA_CERT');

if (!$db_host || !$db_user || !$db_pass || !$db_name || !$ca_content) {
    error_log("Missing database environment variables.");
    die("Database configuration is incomplete.");
}

// Save the CA certificate to a temporary file
$ca_file = sys_get_temp_dir() . '/tidb-ca-' . getmypid() . '.pem';

if (file_put_contents($ca_file, $ca_content, LOCK_EX) === false) {
    error_log("Unable to create TiDB CA certificate file.");
    die("Database security configuration failed.");
}

chmod($ca_file, 0600);

$conn = mysqli_init();

if (!$conn) {
    die("Database initialization failed.");
}

// Configure SSL certificate verification
mysqli_ssl_set($conn, null, null, $ca_file, null, null);

if (!mysqli_real_connect(
    $conn,
    $db_host,
    $db_user,
    $db_pass,
    $db_name,
    $port,
    null,
    MYSQLI_CLIENT_SSL
)) {
    error_log("TiDB connection failed: " . mysqli_connect_error());
    die("Database connection failed.");
}

mysqli_set_charset($conn, "utf8mb4");

?>
