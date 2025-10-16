<?php
// config.php - DB connection
$host = 'localhost';
$user = 'root';
$pass = ''; // default XAMPP blank
$db   = 'exammaster';

$conn = mysqli_connect($host, $user, $pass, $db);
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}
?>
