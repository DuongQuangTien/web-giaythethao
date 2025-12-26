<?php
session_start();
include "db.php";

if (!isset($_SESSION['username'])) {
    echo json_encode(['count' => 0]);
    exit();
}

$username = $_SESSION['username'];
$user_query = "SELECT id FROM users WHERE userName = '$username'";
$user_result = mysqli_query($conn, $user_query);
$user_row = mysqli_fetch_assoc($user_result);
$user_id = $user_row['id'];

$cart_count_sql = "SELECT SUM(quantity) as total_quantity FROM cart WHERE user_id = $user_id";
$cart_count_result = mysqli_query($conn, $cart_count_sql);
$cart_count_row = mysqli_fetch_assoc($cart_count_result);

echo json_encode(['count' => $cart_count_row['total_quantity'] ?? 0]);
?>