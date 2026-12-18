
<?php
/**
 * Example database configuration.
 * Copy this file to db.php and update credentials.
 */

$db_host = 'localhost';
$db_user = 'root';
$db_pass = 'YOUR_MYSQL_PASSWORD';
$db_name = 'ai_resume_analyzer';

// Create connection
$conn = mysqli_connect(
    $db_host,
    $db_user,
    $db_pass,
    $db_name
);

if (!$conn) {
    die("Database Connection Failed: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");
?>
