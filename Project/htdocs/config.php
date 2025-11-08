<?php
$servername = "sql100.infinityfree.com";
$username = "if0_40176248";
$password = "9MLAfWQVHqC";
$dbname = "if0_40176248_cafe";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Database Connection failed: Please check the credentials in config.php. Error: " . $conn->connect_error);
}
?>