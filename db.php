<?php
$servername = "localhost";
$username = "root";
$password = "";
$database = "shop_the_thao";
 $host = 3307;
$conn = new mysqli($servername, $username, $password, $database, $host);

if ($conn->connect_error) {
    die("Kết nối thất bại: " . $conn->connect_error);
}
?>
