<?php
session_start();
include "db.php";

header('Content-Type: application/json');

if (!isset($_SESSION['username'])) {
    echo json_encode(['success' => false, 'message' => 'Vui lòng đăng nhập để thêm vào giỏ hàng', 'redirect' => 'login.php']);
    exit();
}

$username = $_SESSION['username'];
$user_query = "SELECT id FROM users WHERE userName = '$username'";
$user_result = mysqli_query($conn, $user_query);
$user_row = mysqli_fetch_assoc($user_result);
$user_id = $user_row['id'];

if (isset($_POST['action']) && $_POST['action'] == "add" && isset($_POST['id'])) {
    $product_id = intval($_POST['id']);
    $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;
    
    // Kiểm tra sản phẩm có tồn tại không
    $check_product = "SELECT * FROM products WHERE id = $product_id";
    $product_result = mysqli_query($conn, $check_product);
    
    if (mysqli_num_rows($product_result) == 0) {
        echo json_encode(['success' => false, 'message' => 'Sản phẩm không tồn tại']);
        exit();
    }
    
    // Kiểm tra sản phẩm đã có trong giỏ hàng chưa
    $check_cart = "SELECT * FROM cart WHERE user_id = $user_id AND product_id = $product_id";
    $cart_result = mysqli_query($conn, $check_cart);
    
    if (mysqli_num_rows($cart_result) > 0) {
        // Tăng số lượng nếu đã có
        $update_sql = "UPDATE cart SET quantity = quantity + $quantity WHERE user_id = $user_id AND product_id = $product_id";
        if (mysqli_query($conn, $update_sql)) {
            echo json_encode(['success' => true, 'message' => 'Đã cập nhật số lượng sản phẩm trong giỏ hàng']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Có lỗi xảy ra khi cập nhật giỏ hàng']);
        }
    } else {
        // Thêm mới vào giỏ hàng
        $insert_sql = "INSERT INTO cart (user_id, product_id, quantity) VALUES ($user_id, $product_id, $quantity)";
        if (mysqli_query($conn, $insert_sql)) {
            echo json_encode(['success' => true, 'message' => 'Đã thêm sản phẩm vào giỏ hàng']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Có lỗi xảy ra khi thêm vào giỏ hàng']);
        }
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Thiếu thông tin sản phẩm']);
}

mysqli_close($conn);
?>