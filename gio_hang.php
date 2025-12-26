<?php
session_start();
include "db.php";

// Kiểm tra đăng nhập
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

$username = $_SESSION['username'];

// Lấy user_id từ username
$user_query = "SELECT id FROM users WHERE userName = '$username'";
$user_result = mysqli_query($conn, $user_query);
$user_row = mysqli_fetch_assoc($user_result);
$user_id = $user_row['id'];

// Xử lý thêm sản phẩm vào giỏ hàng
if (isset($_GET['action']) && $_GET['action'] == "add" && isset($_GET['id'])) {
    $product_id = $_GET['id'];
    $quantity = isset($_GET['quantity']) ? intval($_GET['quantity']) : 1;
    
    // Kiểm tra sản phẩm có tồn tại không
    $check_product = "SELECT * FROM products WHERE id = $product_id";
    $product_result = mysqli_query($conn, $check_product);
    
    if (mysqli_num_rows($product_result) > 0) {
        // Kiểm tra sản phẩm đã có trong giỏ hàng chưa
        $check_cart = "SELECT * FROM cart WHERE user_id = $user_id AND product_id = $product_id";
        $cart_result = mysqli_query($conn, $check_cart);
        
        if (mysqli_num_rows($cart_result) > 0) {
            // Tăng số lượng nếu đã có
            $update_sql = "UPDATE cart SET quantity = quantity + $quantity WHERE user_id = $user_id AND product_id = $product_id";
            mysqli_query($conn, $update_sql);
        } else {
            // Thêm mới vào giỏ hàng
            $insert_sql = "INSERT INTO cart (user_id, product_id, quantity) VALUES ($user_id, $product_id, $quantity)";
            mysqli_query($conn, $insert_sql);
        }
        
        // Thông báo thành công
        $_SESSION['cart_message'] = "Đã thêm sản phẩm vào giỏ hàng!";
    }
    
    header("Location: gio_hang.php");
    exit();
}

// Xử lý cập nhật số lượng
if (isset($_POST['update_quantity'])) {
    $cart_id = $_POST['cart_id'];
    $quantity = $_POST['quantity'];
    
    if ($quantity > 0) {
        $update_sql = "UPDATE cart SET quantity = $quantity WHERE id = $cart_id AND user_id = $user_id";
        mysqli_query($conn, $update_sql);
    } else {
        // Xóa nếu số lượng = 0
        $delete_sql = "DELETE FROM cart WHERE id = $cart_id AND user_id = $user_id";
        mysqli_query($conn, $delete_sql);
    }
    
    header("Location: gio_hang.php");
    exit();
}

// Xử lý xóa sản phẩm
if (isset($_GET['action']) && $_GET['action'] == "remove" && isset($_GET['id'])) {
    $cart_id = $_GET['id'];
    $delete_sql = "DELETE FROM cart WHERE id = $cart_id AND user_id = $user_id";
    mysqli_query($conn, $delete_sql);
    
    $_SESSION['cart_message'] = "Đã xóa sản phẩm khỏi giỏ hàng!";
    header("Location: gio_hang.php");
    exit();
}

// Xử lý xóa tất cả
if (isset($_GET['action']) && $_GET['action'] == "clear") {
    $clear_sql = "DELETE FROM cart WHERE user_id = $user_id";
    mysqli_query($conn, $clear_sql);
    
    $_SESSION['cart_message'] = "Đã xóa tất cả sản phẩm trong giỏ hàng!";
    header("Location: gio_hang.php");
    exit();
}

// Lấy thông tin giỏ hàng
$cart_sql = "SELECT c.*, p.name, p.price, p.image, p.old_price, p.is_sale 
             FROM cart c 
             JOIN products p ON c.product_id = p.id 
             WHERE c.user_id = $user_id 
             ORDER BY c.added_at DESC";
$cart_result = mysqli_query($conn, $cart_sql);
// Tính tổng tiền
$total = 0;
$total_items = 0;
$cart_items = [];

while ($row = mysqli_fetch_assoc($cart_result)) {
    $cart_items[] = $row;
    $price = $row['price'];
    $total += $price * $row['quantity'];
    $total_items += $row['quantity'];
}

// Lấy số lượng sản phẩm trong giỏ hàng để hiển thị trên header
$cart_count_sql = "SELECT SUM(quantity) as total_quantity FROM cart WHERE user_id = $user_id";
$cart_count_result = mysqli_query($conn, $cart_count_sql);
$cart_count_row = mysqli_fetch_assoc($cart_count_result);
$cart_count = $cart_count_row['total_quantity'] ?? 0;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giỏ Hàng - TD Sport Store HUMG</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Kế thừa style từ index.php */
        :root {
            --primary-blue: #1f5fff;
            --primary-red: #e10600;
            --dark-bg: #0d0d0d;
            --card-bg: #111;
            --text-light: #f0f0f0;
            --text-gray: #aaa;
            --gradient-blue: linear-gradient(135deg, #1f5fff 0%, #0a3d9f 100%);
            --gradient-red: linear-gradient(135deg, #e10600 0%, #a80000 100%);
        }
        
        body {
            background: #000;
            color: var(--text-light);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
        }
        
        /* HEADER STYLES - Giống index.php */
        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 20px;
            background: rgba(0, 0, 0, 0.9);
            border-bottom: 2px solid var(--primary-blue);
        }
        
        .danhmuc {
            display: flex;
            align-items: center;
            gap: 40px;
        }
        
        .danhmuc-danhsach {
            display: flex;
            gap: 30px;
            list-style: none;
            margin: 0;
            padding: 0;
        }
        
        .danhmuc-lienket a {
            color: white;
            text-decoration: none;
            font-weight: 600;
            font-size: 1.1rem;
            transition: color 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .danhmuc-lienket a:hover {
            color: var(--primary-blue);
        }
        
        .chucnang {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .chucnang-wrapper {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .giohang, .dangnhap {
            padding: 10px 20px;
            border-radius: 8px;
            border: none;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
            min-height: 45px;
            justify-content: center;
            white-space: nowrap;
            font-size: 1rem;
        }
        
        .giohang {
            background: var(--gradient-blue);
            color: white;
        }
        
        .dangnhap {
            background: var(--gradient-blue);
            color: white;
        }
        
        .giohang:hover, .dangnhap:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
        }
        
        .cart-count {
            background: var(--primary-red);
            color: white;
            padding: 2px 8px;
            border-radius: 50%;
            font-size: 0.8rem;
            margin-left: 5px;
        }
        
        .welcome-text {
            color: white;
            margin: 0;
            padding: 10px 0;
            min-height: 45px;
            display: flex;
            align-items: center;
            font-size: 1rem;
        }
        
        /* CART STYLES */
        .container {
            max-width: 1400px;
            margin: 40px auto;
            padding: 0 20px;
        }
        
        .cart-header {
            text-align: center;
            margin: 40px 0;
        }
        
        .cart-title {
            font-size: 2.5rem;
            font-weight: 800;
            color: white;
            margin-bottom: 15px;
            position: relative;
            display: inline-block;
        }
        
        .cart-title::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 4px;
            background: var(--primary-blue);
            border-radius: 2px;
        }
        
        .cart-subtitle {
            color: var(--text-gray);
            font-size: 1.1rem;
            margin-top: 20px;
        }
        
        .cart-content {
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 30px;
            margin-top: 40px;
        }
        
        @media (max-width: 1100px) {
            .cart-content {
                grid-template-columns: 1fr;
            }
            
            .cart-summary {
                max-width: 600px;
                margin: 0 auto;
            }
        }
        
        .cart-items {
            background: var(--card-bg);
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        }
        
        .cart-item {
            display: grid;
            grid-template-columns: 120px minmax(200px, 1fr) 160px 130px 50px;
            gap: 20px;
            padding: 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            align-items: center;
        }
        
        .cart-item:last-child {
            border-bottom: none;
        }
        
        @media (max-width: 1300px) {
            .cart-item {
                grid-template-columns: 100px minmax(150px, 1fr) 140px 110px 40px;
                gap: 15px;
            }
        }
        
        @media (max-width: 768px) {
            .cart-items {
                padding: 15px;
                overflow-x: auto;
            }
            
            .cart-item {
                grid-template-columns: 80px minmax(150px, 1fr) 120px 100px 40px;
                min-width: 700px;
                gap: 12px;
                padding: 15px;
            }
        }
        
        @media (max-width: 480px) {
            .cart-item {
                grid-template-columns: 70px 1fr;
                grid-template-rows: auto auto auto;
                min-width: 0;
                gap: 10px;
            }
            
            .item-info {
                grid-column: 2;
                grid-row: 1;
            }
            
            .quantity-control {
                grid-column: 1 / 3;
                grid-row: 2;
                justify-self: start;
                margin-top: 10px;
            }
            
            .item-total {
                grid-column: 1;
                grid-row: 3;
                text-align: left;
                margin-top: 10px;
                font-size: 1.1rem;
            }
            
            .item-remove {
                grid-column: 2;
                grid-row: 3;
                justify-self: end;
                margin-top: 10px;
            }
        }
        
        .item-image {
            width: 120px;
            height: 120px;
            object-fit: contain;
            border-radius: 10px;
            background: #1a1a1a;
            padding: 10px;
        }
        
        @media (max-width: 1300px) {
            .item-image {
                width: 100px;
                height: 100px;
            }
        }
        
        .item-info {
            min-width: 0;
        }
        
        .item-info h3 {
            margin: 0 0 10px 0;
            font-size: 1.2rem;
            color: white;
            line-height: 1.4;
            word-break: break-word;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .item-price {
            color: var(--primary-blue);
            font-size: 1.2rem;
            font-weight: bold;
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 5px;
        }
        
        .item-price.sale {
            color: var(--primary-red);
        }
        
        .item-old-price {
            color: var(--text-gray);
            text-decoration: line-through;
            font-size: 0.9rem;
        }
        
        .quantity-control {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 160px;
        }
        
        .quantity-btn {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: var(--primary-blue);
            color: white;
            border: none;
            cursor: pointer;
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
            flex-shrink: 0;
        }
        
        .quantity-btn:hover {
            transform: scale(1.1);
            box-shadow: 0 3px 10px rgba(31, 95, 255, 0.3);
        }
        
        .quantity-input {
            width: 60px;
            text-align: center;
            background: transparent;
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            padding: 8px;
            border-radius: 5px;
            font-size: 1rem;
            flex-shrink: 0;
        }
        
        .item-total {
            font-size: 1.3rem;
            font-weight: bold;
            color: white;
            text-align: right;
            white-space: nowrap;
        }
        
        .item-remove {
            color: var(--primary-red);
            background: none;
            border: none;
            cursor: pointer;
            font-size: 1.3rem;
            transition: all 0.3s;
            padding: 5px;
            flex-shrink: 0;
        }
        
        .item-remove:hover {
            transform: scale(1.2);
        }
        
        .cart-summary {
            background: var(--card-bg);
            border-radius: 15px;
            padding: 30px;
            height: fit-content;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
            position: sticky;
            top: 30px;
        }
        
        .summary-title {
            font-size: 1.5rem;
            font-weight: bold;
            margin-bottom: 25px;
            color: white;
            text-align: center;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--primary-blue);
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .summary-label {
            color: var(--text-gray);
        }
        
        .summary-value {
            color: white;
            font-weight: 600;
        }
        
        .summary-total {
            font-size: 1.8rem;
            font-weight: bold;
            color: var(--primary-blue);
            margin-top: 25px;
            padding-top: 15px;
            border-top: 2px solid var(--primary-blue);
        }
        
        .cart-actions {
            display: flex;
            flex-direction: column;
            gap: 15px;
            margin-top: 30px;
        }
        
        .btn {
            padding: 15px;
            border-radius: 8px;
            border: none;
            font-weight: bold;
            font-size: 1rem;
            cursor: pointer;
            text-align: center;
            text-decoration: none;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .btn-primary {
            background: var(--gradient-blue);
            color: white;
        }
        
        .btn-danger {
            background: var(--gradient-red);
            color: white;
        }
        
        .btn-secondary {
            background: rgba(255, 255, 255, 0.1);
            color: white;
        }
        
        .btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
        }
        
        .empty-cart {
            text-align: center;
            padding: 60px 20px;
            background: var(--card-bg);
            border-radius: 15px;
            margin-top: 40px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        }
        
        .empty-icon {
            font-size: 4rem;
            color: var(--text-gray);
            margin-bottom: 20px;
        }
        
        .empty-cart h3 {
            font-size: 1.8rem;
            margin-bottom: 15px;
            color: white;
        }
        
        .empty-cart p {
            color: var(--text-gray);
            margin-bottom: 30px;
            font-size: 1.1rem;
        }
        
        .message {
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
            text-align: center;
            font-weight: bold;
            animation: slideDown 0.3s ease-out;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .message.success {
            background: rgba(40, 167, 69, 0.2);
            color: #28a745;
            border: 1px solid #28a745;
        }
        
        .footer {
            background: var(--dark-bg);
            padding: 30px 20px;
            text-align: center;
            margin-top: 60px;
            border-top: 2px solid var(--primary-blue);
        }
        
        .footer_text {
            color: var(--text-gray);
            font-size: 0.9rem;
        }
        
        .footer_text p:first-child {
            color: white;
            font-weight: 600;
            margin-bottom: 10px;
        }
        
        @media (max-width: 768px) {
            .header-container {
                flex-direction: column;
                gap: 20px;
            }
            
            .danhmuc {
                flex-direction: column;
                gap: 20px;
            }
            
            .danhmuc-danhsach {
                flex-wrap: wrap;
                justify-content: center;
                gap: 15px;
            }
            
            .chucnang-wrapper {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .cart-title {
                font-size: 2rem;
            }
            
            .cart-summary {
                position: static;
            }
        }
    </style>
    <!-- Favicon -->

<body>
    
<!-- HEADER -->
<header>
    <div class="header-container">
        <!-- Logo + Menu -->
        <nav class="danhmuc">
            <img class="logo" src="images/logo_shoop.png" alt="TD logo" width="100px">
            <ul class="danhmuc-danhsach">
                <li class="danhmuc-lienket"><a href="index.php"><i class="fas fa-home"></i> Trang chủ</a></li>
                <li class="danhmuc-lienket"><a href="products.php"><i class="fas fa-box"></i> Sản Phẩm</a></li>
                <li class="danhmuc-lienket"><a href="index.php#sale"><i class="fas fa-tag"></i> Giảm giá</a></li>
                <li class="danhmuc-lienket"><a href="index.php#highlight"><i class="fas fa-star"></i> Nổi Bật</a></li>
            </ul>
        </nav>

        <!-- Nút chức năng -->
        <div class="chucnang">
            <?php if(isset($_SESSION["username"]) && $_SESSION["username"] == "admin"): ?>
                <!-- Ẩn giỏ hàng cho admin -->
                <div class="chucnang-wrapper">
                    <p class="welcome-text">
                        Xin chào, <strong><?php echo $_SESSION["username"]; ?></strong>
                    </p>
                    <!-- Hai nút quản lý riêng biệt -->
                    <button class="dangnhap" onclick="window.location='users.php'">
                        <i class="fas fa-users"></i> Quản lý User
                    </button>
                    <button class="dangnhap" onclick="window.location='mau_giay.php'">
                        <i class="fas fa-robot"></i> Quản lý Sản phẩm 
                    </button>
                    <button class="dangnhap" onclick="window.location='logout.php'">
                        <i class="fas fa-sign-out-alt"></i> Đăng xuất
                    </button>
                </div>
            <?php else: ?>
                <!-- Hiển thị giỏ hàng cho người dùng thường -->
                <div class="chucnang-wrapper">
                    <button class="giohang" onclick="window.location='gio_hang.php'">
                        <img src="images/cart.png" alt="" class="icon-cart" style="width: 20px; height: 20px;"> 
                        <span>Giỏ hàng</span>
                        <span class="cart-count" id="cartCount"><?php echo $cart_count; ?></span>
                    </button>
                    
                    <?php if(isset($_SESSION["username"])): ?>
                        <p class="welcome-text">
                            Xin chào, <strong><?php echo $_SESSION["username"]; ?></strong>
                        </p>
                        <button class="dangnhap" onclick="window.location='logout.php'">
                            <i class="fas fa-sign-out-alt"></i> Đăng xuất
                        </button>
                    <?php else: ?>
                        <button class="dangnhap" onclick="window.location='login.php'">
                            <i class="fas fa-sign-in-alt"></i> Đăng nhập
                        </button>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</header>

<div class="container">
    <!-- Thông báo -->
    <?php if(isset($_SESSION['cart_message'])): ?>
        <div class="message success">
            <?php echo $_SESSION['cart_message']; ?>
            <?php unset($_SESSION['cart_message']); ?>
        </div>
    <?php endif; ?>

    <div class="cart-header">
        <h1 class="cart-title">GIỎ HÀNG CỦA BẠN</h1>
        <p class="cart-subtitle">Kiểm tra và điều chỉnh số lượng sản phẩm trước khi thanh toán</p>
    </div>

    <?php if(empty($cart_items)): ?>
        <div class="empty-cart">
            <div class="empty-icon">
                <i class="fas fa-shopping-cart"></i>
            </div>
            <h3>Giỏ hàng của bạn đang trống</h3>
            <p>Hãy khám phá các sản phẩm TD Sport và thêm vào giỏ hàng!</p>
            <a href="products.php" class="btn btn-primary">
                <i class="fas fa-shopping-bag"></i> MUA SẮM NGAY
            </a>
        </div>
    <?php else: ?>
        <div class="cart-content">
            <!-- Danh sách sản phẩm -->
            <div class="cart-items">
                <?php foreach($cart_items as $item): 
                    $item_total = $item['price'] * $item['quantity'];
                    $formatted_price = number_format($item['price'], 0, ',', '.') . ' ₫';
                    $formatted_old_price = $item['old_price'] ? number_format($item['old_price'], 0, ',', '.') . ' ₫' : '';
                    $formatted_item_total = number_format($item_total, 0, ',', '.') . ' ₫';
                ?>
                <div class="cart-item">
                    <img src="images/<?php echo $item['image']; ?>" alt="<?php echo $item['name']; ?>" class="item-image">
                    <div class="item-info">
                        <h3><?php echo $item['name']; ?></h3>
                        <div class="item-price <?php echo $item['is_sale'] ? 'sale' : ''; ?>">
                            <?php echo $formatted_price; ?>
                            <?php if($item['is_sale'] && $item['old_price']): ?>
                            <span class="item-old-price"><?php echo $formatted_old_price; ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="quantity-control">
                        <button type="button" class="quantity-btn" onclick="updateQuantity(<?php echo $item['id']; ?>, <?php echo $item['quantity'] - 1; ?>)">-</button>
                        <input type="number" value="<?php echo $item['quantity']; ?>" min="1" max="99" class="quantity-input" id="quantity-<?php echo $item['id']; ?>" readonly>
                        <button type="button" class="quantity-btn" onclick="updateQuantity(<?php echo $item['id']; ?>, <?php echo $item['quantity'] + 1; ?>)">+</button>
                    </div>
                    <div class="item-total">
                        <?php echo $formatted_item_total; ?>
                    </div>
                    <a href="gio_hang.php?action=remove&id=<?php echo $item['id']; ?>" class="item-remove" onclick="return confirm('Bạn có chắc chắn muốn xóa sản phẩm này?')">
                        <i class="fas fa-trash"></i>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Tóm tắt đơn hàng -->
            <div class="cart-summary">
                <h2 class="summary-title">TÓM TẮT ĐƠN HÀNG</h2>
                
                <div class="summary-row">
                    <span class="summary-label">Tổng sản phẩm:</span>
                    <span class="summary-value"><?php echo $total_items; ?> sản phẩm</span>
                </div>
                
                <div class="summary-row">
                    <span class="summary-label">Tạm tính:</span>
                    <span class="summary-value"><?php echo number_format($total, 0, ',', '.'); ?> ₫</span>
                </div>
                
                <div class="summary-row">
                    <span class="summary-label">Phí vận chuyển:</span>
                    <span class="summary-value">0 ₫</span>
                </div>
                
                <div class="summary-row summary-total">
                    <span class="summary-label">Tổng cộng:</span>
                    <span class="summary-value"><?php echo number_format($total, 0, ',', '.'); ?> ₫</span>
                </div>

                <div class="cart-actions">
                    <a href="products.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> TIẾP TỤC MUA SẮM
                    </a>
                    
                    <button onclick="processCheckout()" class="btn btn-primary">
                        <i class="fas fa-credit-card"></i> THANH TOÁN NGAY
                    </button>
                    
                    <a href="gio_hang.php?action=clear" class="btn btn-danger" onclick="return confirm('Bạn có chắc chắn muốn xóa tất cả sản phẩm trong giỏ hàng?')">
                        <i class="fas fa-trash-alt"></i> XÓA TẤT CẢ
                    </a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Modal thông báo thành công -->
<div id="checkoutModal" class="modal" style="display: none; position: fixed; z-index: 9999; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.9); align-items: center; justify-content: center;">
    <div class="modal-content" style="background: var(--card-bg); padding: 40px; border-radius: 15px; max-width: 500px; text-align: center; border: 2px solid var(--primary-blue); box-shadow: 0 20px 50px rgba(0,0,0,0.5);">
        <div class="modal-icon" style="font-size: 4rem; color: #28a745; margin-bottom: 20px;">
            <i class="fas fa-check-circle"></i>
        </div>
        <h2 style="color: white; margin-bottom: 15px; font-size: 2rem;">ĐẶT HÀNG THÀNH CÔNG!</h2>
        <p style="color: var(--text-gray); margin-bottom: 25px; line-height: 1.6; font-size: 1.1rem;">
            Cảm ơn bạn đã đặt hàng tại TD Sport Store. Đơn hàng của bạn đã được xác nhận và sẽ được giao trong vòng 24h.
        </p>
        <p style="color: var(--text-light); font-weight: bold; margin-bottom: 25px; font-size: 1.2rem; background: rgba(31, 95, 255, 0.1); padding: 10px; border-radius: 8px;">
            Mã đơn hàng: #<?php echo rand(1000, 9999) . rand(1000, 9999); ?>
        </p>
        <div style="display: flex; gap: 15px; justify-content: center;">
            <button onclick="closeModal()" class="btn btn-secondary" style="padding: 12px 25px;">
                <i class="fas fa-home"></i> VỀ TRANG CHỦ
            </button>
            <button onclick="continueShopping()" class="btn btn-primary" style="padding: 12px 25px;">
                <i class="fas fa-shopping-bag"></i> TIẾP TỤC MUA SẮM
            </button>
        </div>
    </div>
</div>

<!-- FOOTER -->
<footer class="footer">
    <div class="footer_text">
        <p>TD Sport Store HUMG © 2025 - All Rights Reserved</p>
        <p style="margin-top: 10px; font-size: 12px; color: #888;">
            Địa chỉ: Trường Đại học Mỏ - Địa chất | Hotline: 0333312003 | Email: TD-Sport-store@humg.vn
        </p>
    </div>
</footer>

<script>
    // Hàm xử lý thanh toán
    function processCheckout() {
        if (<?php echo empty($cart_items) ? 'true' : 'false'; ?>) {
            alert('Giỏ hàng của bạn đang trống!');
            return;
        }
        
        // Hiển thị modal thông báo thành công
        document.getElementById('checkoutModal').style.display = 'flex';
        
        // Xóa giỏ hàng sau khi thanh toán
        fetch('xoa_hang.php')
            .then(response => response.json())
            .then(data => {
                console.log('Cart cleared after checkout');
                updateCartCount();
            })
            .catch(error => {
                console.error('Error:', error);
            });
    }
    
    function closeModal() {
        document.getElementById('checkoutModal').style.display = 'none';
        window.location.href = 'index.php';
    }
    
    function continueShopping() {
        document.getElementById('checkoutModal').style.display = 'none';
        window.location.href = 'products.php';
    }
    
    // Đóng modal khi click ra ngoài
    window.onclick = function(event) {
        var modal = document.getElementById('checkoutModal');
        if (event.target == modal) {
            closeModal();
        }
    }
    
    // Cập nhật số lượng sản phẩm
    function updateQuantity(cartId, newQuantity) {
        if (newQuantity < 1) {
            if (confirm('Bạn có muốn xóa sản phẩm này khỏi giỏ hàng?')) {
                window.location.href = 'gio_hang.php?action=remove&id=' + cartId;
            }
            return;
        }
        
        if (newQuantity > 99) {
            alert('Số lượng tối đa là 99 sản phẩm');
            return;
        }
        
        // Cập nhật số lượng hiển thị
        document.getElementById('quantity-' + cartId).value = newQuantity;
        
        // Gửi form cập nhật
        fetch('gio_hang.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'cart_id=' + cartId + '&quantity=' + newQuantity + '&update_quantity=1'
        })
        .then(response => {
            window.location.reload();
        })
        .catch(error => {
            console.error('Error:', error);
        });
    }
    
    // Cập nhật số lượng giỏ hàng trong header
    function updateCartCount() {
        fetch('get_cart_count.php')
            .then(response => response.json())
            .then(data => {
                if (document.getElementById('cartCount')) {
                    document.getElementById('cartCount').textContent = data.count || 0;
                }
            });
    }
    
    // Cập nhật mỗi 5 giây
    setInterval(updateCartCount, 5000);
</script>

<style>
    /* Thêm style cho modal */
    .modal-content {
        animation: modalAppear 0.3s ease-out;
    }
    
    @keyframes modalAppear {
        from {
            opacity: 0;
            transform: translateY(-30px) scale(0.9);
        }
        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }
    
    /* Thêm hiệu ứng cho nút thanh toán */
    .btn-primary {
        position: relative;
        overflow: hidden;
    }
    
    .btn-primary:hover {
        transform: translateY(-3px) scale(1.05);
        transition: all 0.3s;
    }
</style>

</body>
</html>