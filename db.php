<?php
$host = "host server";
$user = "username";
$pass = "pass";
$dbname = "database";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
