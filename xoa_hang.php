<?php
session_start();
include "db.php";

header('Content-Type: application/json');

if (!isset($_SESSION['username'])) {
    echo json_encode(['success' => false, 'message' => 'Chưa đăng nhập']);
    exit();
}

$username = $_SESSION['username'];
$user_query = "SELECT id FROM users WHERE userName = '$username'";
$user_result = mysqli_query($conn, $user_query);
$user_row = mysqli_fetch_assoc($user_result);
$user_id = $user_row['id'] ?? 0;

if ($user_id > 0) {
    $clear_sql = "DELETE FROM cart WHERE user_id = $user_id";
    if (mysqli_query($conn, $clear_sql)) {
        echo json_encode(['success' => true, 'message' => 'Giỏ hàng đã được xóa']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Lỗi khi xóa giỏ hàng']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Không tìm thấy user']);
}

mysqli_close($conn);
?>