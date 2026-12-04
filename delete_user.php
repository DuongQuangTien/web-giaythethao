<?php
session_start();
include "db.php";

// Chỉ admin mới có quyền xóa
if (!isset($_SESSION["username"]) || $_SESSION["username"] != "admin") {
    die("Bạn không có quyền truy cập chức năng này.");
}

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);

    // Kiểm tra không được xóa tài khoản admin
    $check_sql = "SELECT userName FROM users WHERE id = $id";
    $result = mysqli_query($conn, $check_sql);
    
    if ($row = mysqli_fetch_assoc($result)) {
        if ($row['userName'] === 'admin') {
            echo "<script>alert('Không thể xóa tài khoản Quản trị viên (Admin)!'); window.location='users.php';</script>";
            exit;
        }

        // Xóa giỏ hàng của user trước (nếu có)
        mysqli_query($conn, "DELETE FROM cart WHERE user_id = $id");

        // Xóa user
        $sql = "DELETE FROM users WHERE id = $id";
        if (mysqli_query($conn, $sql)) {
            header("Location: users.php");
            exit;
        } else {
            echo "Lỗi khi xóa người dùng: " . mysqli_error($conn);
        }
    } else {
        header("Location: users.php");
        exit;
    }
} else {
    header("Location: users.php");
    exit;
}
