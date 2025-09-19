<?php
// db.php
$DB_HOST = 'localhost';
$DB_USER = 'root';   // default XAMPP user
$DB_PASS = '';       // default XAMPP has empty password for root
$DB_NAME = 'login_demo';

$mysqli = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($mysqli->connect_errno) {
    die('Failed to connect to MySQL: (' . $mysqli->connect_errno . ') ' . $mysqli->connect_error);
}
$mysqli->set_charset('utf8mb4');
?>
