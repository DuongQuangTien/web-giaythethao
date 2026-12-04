<?php
session_start();
include "db.php";

header('Content-Type: application/json');

if (!isset($_SESSION['username'])) {
    echo json_encode(['success' => false, 'message' => 'Vui lòng đăng nhập để thêm vào giỏ hàng', 'redirect' => 'login.php']);
    exit();
}

$user_id = (int) $conn->execute_query(
    'SELECT id FROM users WHERE userName = ? LIMIT 1',
    [$_SESSION['username']]
)->fetch_column();
if (!$user_id) {
    echo json_encode(['success' => false, 'message' => 'Vui lòng đăng nhập lại', 'redirect' => 'login.php']);
    exit;
}

if (isset($_POST['action']) && $_POST['action'] == "add" && isset($_POST['id'])) {
    $product_id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $quantity = max(1, min(99, (int) ($_POST['quantity'] ?? 1)));
    if (!$product_id) {
        echo json_encode(['success' => false, 'message' => 'Sản phẩm không hợp lệ']);
        exit;
    }
    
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
        $update_sql = "UPDATE cart SET quantity = LEAST(quantity + $quantity, 99) WHERE user_id = $user_id AND product_id = $product_id";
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
