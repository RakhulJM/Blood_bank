<?php
$servername = "localhost";
$username = "root";
$password = "Rakhul@kongu"; // change if your MySQL root has password
$dbname = "bloodbank";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
