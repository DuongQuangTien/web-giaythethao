<?php
session_start();
include "db.php";
require_once __DIR__ . '/product_groups.php';
require_once __DIR__ . '/product_reviews.php';
require_once __DIR__ . '/shop_orders.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id == 0) {
    die("<h3 style='color:red; text-align:center;'>Sản phẩm không tồn tại!</h3>");
}

$conn->set_charset('utf8mb4');
$product = $conn->execute_query(PRODUCTS_WITH_REVIEW_SUMMARY . ' WHERE products.id = ?', [$id])->fetch_assoc();

if (!$product) {
    die("<h3 style='color:red; text-align:center;'>Sản phẩm không tồn tại!</h3>");
}

$reviewUserId = shop_customer_id($conn);
$ownReview = $reviewUserId
    ? $conn->execute_query('SELECT rating, comment FROM product_reviews WHERE product_id = ? AND user_id = ?', [$id, $reviewUserId])->fetch_assoc()
    : null;
$selectedRating = (int) ($ownReview['rating'] ?? 0);
$reviewComment = $ownReview['comment'] ?? '';
$reviewError = '';
$reviewSaved = ($_SESSION['product_review_saved'] ?? 0) === $id;
if ($reviewSaved) {
    unset($_SESSION['product_review_saved']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && filter_input(INPUT_POST, 'action') === 'save_review') {
    $selectedRating = (int) filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 5],
    ]);
    $reviewComment = trim((string) filter_input(INPUT_POST, 'comment'));
    $token = (string) filter_input(INPUT_POST, 'review_token');
    if (!$reviewUserId || !isset($_SESSION['product_review_token']) || !hash_equals($_SESSION['product_review_token'], $token)) {
        http_response_code(403);
        $reviewError = 'Vui lòng đăng nhập hoặc tải lại trang trước khi gửi đánh giá.';
    } elseif (!$selectedRating || !preg_match('/\A.{0,1200}\z/us', $reviewComment)) {
        http_response_code(422);
        $reviewError = 'Hãy chọn từ 1 đến 5 sao và nhập nhận xét tối đa 1.200 ký tự.';
    } else {
        try {
            $conn->execute_query(
                'INSERT INTO product_reviews (product_id, user_id, rating, comment) VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE rating = ?, comment = ?',
                [$id, $reviewUserId, $selectedRating, $reviewComment, $selectedRating, $reviewComment]
            );
            $_SESSION['product_review_saved'] = $id;
            header('Location: products_detail.php?id=' . $id . '#reviews', true, 303);
            exit;
        } catch (mysqli_sql_exception $exception) {
            error_log('Product review could not be saved: ' . $exception->getCode());
            $reviewError = 'Chưa lưu được đánh giá. Vui lòng thử lại.';
        }
    }
}

if ($reviewUserId) {
    $_SESSION['product_review_token'] ??= bin2hex(random_bytes(32));
}
$reviewCount = (int) $product['rating_count'];
$reviewPageSize = 8;
$reviewPageCount = max(1, (int) ceil($reviewCount / $reviewPageSize));
$reviewPage = min($reviewPageCount, max(1, (int) filter_input(INPUT_GET, 'review_page', FILTER_VALIDATE_INT)));
$reviews = $conn->execute_query(
    "SELECT r.rating, r.comment, r.updated_at, u.userName,
            EXISTS(
                SELECT 1 FROM shop_orders o JOIN shop_order_items i ON i.order_id = o.id
                WHERE o.user_id = r.user_id AND o.payment_status = 'paid' AND o.is_test = 0
                  AND i.product_id = r.product_id
            ) AS purchased
     FROM product_reviews r JOIN users u ON u.id = r.user_id
     WHERE r.product_id = ? ORDER BY r.updated_at DESC, r.user_id DESC LIMIT ? OFFSET ?",
    [$id, $reviewPageSize, ($reviewPage - 1) * $reviewPageSize]
);

$productGroup = isset(PRODUCT_GROUPS[$product['product_group']]) ? $product['product_group'] : 'shoes';
$groupName = PRODUCT_GROUPS[$productGroup]['name'];
$image = !empty($product['image']) && is_file(__DIR__ . '/images/' . $product['image'])
    ? $product['image'] : 'logo_shoop.png';
$relatedResult = $conn->execute_query(
    PRODUCTS_WITH_REVIEW_SUMMARY . ' WHERE product_group = ? AND products.id <> ? ORDER BY (type <=> ?) DESC, products.id DESC LIMIT 4',
    [$productGroup, $id, $product['type']]
);

$formatted_price = number_format($product['price'], 0, ',', '.') . ' ₫';
$formatted_old_price = $product['old_price'] ? number_format($product['old_price'], 0, ',', '.') . ' ₫' : '';
$discount = $product['old_price'] ? round(100 - ($product['price'] / $product['old_price'] * 100)) : 0;
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="site-header.css">
    <link rel="stylesheet" href="site-theme.css">
    <title><?php echo htmlspecialchars($product['name']); ?> -  Store</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="product-reviews.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ===== HEADER STYLES (giống index.php) ===== */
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
        }
        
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
            background: linear-gradient(135deg, #1f5fff 0%, #0a3d9f 100%);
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
        
        /* ===== PRODUCT DETAIL CONTAINER ===== */
        .product-detail-container {
            max-width: 1300px;
            margin: 5px auto 40px;
            padding: 0 20px;
        }
        
        /* ===== BREADCRUMB ===== */
        .breadcrumb {
            margin-bottom: 30px;
            padding: 15px;
            background: var(--card-bg);
            border-radius: 10px;
            border: 1px solid #333;
        }
        
        .breadcrumb a {
            color: var(--text-gray);
            text-decoration: none;
            transition: color 0.3s;
        }
        
        .breadcrumb a:hover {
            color: var(--primary-blue);
        }
        
        .breadcrumb span {
            color: var(--primary-blue);
            font-weight: bold;
        }
        
        .breadcrumb i {
            margin: 0 10px;
            color: #666;
        }
        
        /* ===== PRODUCT CONTENT ===== */
        .product-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin-bottom: 60px;
        }
        
        @media (max-width: 992px) {
            .product-content {
                grid-template-columns: 1fr;
            }
        }
        
        /* ===== PRODUCT IMAGES ===== */
        .product-images {
            background: var(--card-bg);
            border-radius: 15px;
            padding: 20px;
            border: 2px solid #222;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        }
        
        .main-image {
            width: 100%;
            height: 400px;
            object-fit: contain;
            border-radius: 10px;
            margin-bottom: 20px;
            border: 2px solid #333;
            background-color: #1a1a1a;
            padding: 20px;
        }
        
        .thumbnail-images {
            display: flex;
            gap: 15px;
            overflow-x: auto;
            padding: 10px 0;
        }
        
        .thumbnail {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid #333;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .thumbnail:hover,
        .thumbnail.active {
            border-color: var(--primary-blue);
            transform: scale(1.1);
        }
        
        /* ===== PRODUCT INFO ===== */
        .product-info {
            background: var(--card-bg);
            border-radius: 15px;
            padding: 30px;
            border: 2px solid #222;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        }
        
        .product-title {
            font-size: 2.2rem;
            font-weight: 800;
            color: white;
            margin-bottom: 15px;
            line-height: 1.3;
        }
        
        .product-code {
            color: var(--text-gray);
            font-size: 0.9rem;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .product-code i {
            color: var(--primary-blue);
        }
        
        /* ===== PRICE SECTION ===== */
        .price-section {
            background: rgba(0,0,0,0.3);
            padding: 20px;
            border-radius: 10px;
            margin: 25px 0;
            border: 1px solid #333;
        }
        
        .current-price {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--primary-blue);
            margin-bottom: 5px;
        }
        
        .old-price {
            font-size: 1.5rem;
            color: var(--text-gray);
            text-decoration: line-through;
            margin-bottom: 10px;
        }
        
        .discount-badge {
            display: inline-block;
            background: var(--gradient-red);
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: bold;
            margin-left: 15px;
        }
        
        /* ===== STATUS ===== */
        .status {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 15px;
            background: rgba(40, 167, 69, 0.2);
            color: #28a745;
            border-radius: 20px;
            font-weight: bold;
            margin-bottom: 20px;
        }
        
        .status i {
            font-size: 0.9rem;
        }
        
        /* ===== DESCRIPTION ===== */
        .description {
            background: rgba(255,255,255,0.05);
            padding: 20px;
            border-radius: 10px;
            margin: 25px 0;
            line-height: 1.6;
            color: var(--text-gray);
        }
        
        /* ===== QUANTITY ===== */
        .quantity-section {
            margin: 25px 0;
        }
        
        .quantity-label {
            display: block;
            margin-bottom: 10px;
            font-weight: bold;
            color: white;
        }
        
        .quantity-control {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .quantity-btn {
            width: 50px;
            height: 50px;
            background: #222;
            border: 2px solid #333;
            color: white;
            border-radius: 10px;
            font-size: 1.5rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
        }
        
        .quantity-btn:hover {
            background: #333;
            border-color: var(--primary-blue);
        }
        
        .quantity-input {
            width: 80px;
            height: 50px;
            text-align: center;
            background: #222;
            border: 2px solid #333;
            color: white;
            border-radius: 10px;
            font-size: 1.2rem;
            font-weight: bold;
        }
        
        /* ===== ACTION BUTTONS ===== */
        .action-buttons {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 15px;
            margin: 30px 0;
        }
        
        @media (max-width: 576px) {
            .action-buttons {
                grid-template-columns: 1fr;
            }
        }
        
        .btn-add-to-cart,
        .btn-buy-now {
            padding: 18px;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            text-decoration: none;
        }
        
        .btn-add-to-cart {
            background: var(--gradient-blue);
            color: white;
        }
        
        .btn-add-to-cart:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(31, 95, 255, 0.3);
        }
        
        .btn-buy-now {
            background: var(--gradient-red);
            color: white;
        }
        
        .btn-buy-now:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(225, 6, 0, 0.3);
        }
        
        /* ===== PRODUCT META ===== */
        .product-meta {
            background: rgba(255,255,255,0.05);
            padding: 20px;
            border-radius: 10px;
            margin-top: 30px;
        }
        
        .meta-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }
        
        .meta-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px;
            background: rgba(0,0,0,0.3);
            border-radius: 8px;
        }
        
        .meta-icon {
            color: var(--primary-blue);
            font-size: 1.2rem;
            width: 30px;
        }
        
        .meta-label {
            color: var(--text-gray);
            font-size: 0.9rem;
        }
        
        .meta-value {
            color: white;
            font-weight: bold;
            margin-left: auto;
        }
        
        /* ===== RELATED PRODUCTS ===== */
        .related-section {
            margin-top: 60px;
            padding-top: 40px;
            border-top: 2px solid #222;
        }
        
        .section-title {
            font-size: 2rem;
            font-weight: 800;
            color: white;
            margin-bottom: 30px;
            position: relative;
            padding-bottom: 15px;
        }
        
        .section-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100px;
            height: 4px;
            background: var(--gradient-blue);
            border-radius: 2px;
        }
        
        .related-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
        }
        
        @media (max-width: 1200px) {
            .related-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }
        
        @media (max-width: 768px) {
            .related-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 480px) {
            .related-grid {
                grid-template-columns: 1fr;
            }
        }
        
        /* ===== RELATED PRODUCT CARD ===== */
        .related-card {
            background: var(--card-bg);
            border-radius: 12px;
            overflow: hidden;
            transition: all 0.3s;
            border: 2px solid transparent;
            position: relative;
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        
        .related-card:hover {
            transform: translateY(-5px);
            border-color: var(--primary-blue);
            box-shadow: 0 10px 25px rgba(31, 95, 255, 0.2);
        }
        
        .related-card.sale {
            border-color: var(--primary-red);
        }
        
        .related-badge {
            position: absolute;
            top: 10px;
            left: 10px;
            background: var(--primary-red);
            color: white;
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 0.75rem;
            font-weight: bold;
            z-index: 2;
        }
        
        .related-image {
            width: 100%;
            height: 180px;
            object-fit: contain;
            transition: transform 0.3s;
            background: #151515;
            padding: 15px;
        }
        
        .related-card:hover .related-image {
            transform: scale(1.05);
        }
        
        .related-content {
            padding: 15px;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }
        
        .related-type {
            display: inline-block;
            background: rgba(31, 95, 255, 0.2);
            color: var(--primary-blue);
            padding: 3px 10px;
            border-radius: 15px;
            font-size: 0.75rem;
            font-weight: bold;
            margin-bottom: 8px;
        }
        
        .related-name {
            font-size: 1rem;
            font-weight: 600;
            color: white;
            margin-bottom: 10px;
            line-height: 1.4;
            height: 42px;
            overflow: hidden;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
        }
        
        .related-price {
            margin-top: auto;
        }
        
        .related-current-price {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--primary-blue);
            margin-bottom: 3px;
        }
        
        .related-sale-price {
            color: var(--primary-red);
        }
        
        .related-old-price {
            font-size: 0.9rem;
            color: var(--text-gray);
            text-decoration: line-through;
        }
        
        .related-actions {
            display: flex;
            gap: 8px;
            margin-top: 12px;
        }
        
        .related-btn-detail {
            flex: 2;
            background: var(--gradient-blue);
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            text-align: center;
            text-decoration: none;
            transition: all 0.3s;
            display: block;
        }
        
        .related-btn-detail:hover {
            background: #4f7bff;
            transform: translateY(-2px);
        }
        
        .related-btn-cart {
            flex: 1;
            background: var(--gradient-red);
            color: white;
            border: none;
            padding: 8px;
            border-radius: 6px;
            font-size: 0.85rem;
            cursor: pointer;
            text-align: center;
            text-decoration: none;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .related-btn-cart:hover {
            background: #ff3b1f;
            transform: translateY(-2px);
        }
        
        /* ===== BACK BUTTON ===== */
        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 12px 25px;
            background: #222;
            color: white;
            text-decoration: none;
            border-radius: 10px;
            font-weight: bold;
            margin-top: 30px;
            transition: all 0.3s;
            border: 2px solid #333;
        }
        
        .back-btn:hover {
            background: #333;
            border-color: var(--primary-blue);
            transform: translateX(-5px);
        }
        
        /* ===== FOOTER ===== */
        .footer {
            background: #111;
            padding: 30px 20px;
            text-align: center;
            border-top: 2px solid var(--primary-blue);
            margin-top: 60px;
        }
        
        .footer_text {
            color: var(--text-gray);
            font-size: 0.9rem;
        }
    </style>
    <!-- Favicon -->

</head>
<body class="site-layout">

    <?php require __DIR__ . '/site_header.php'; ?>

    <div class="product-detail-container">
        <!-- Breadcrumb -->
        <div class="breadcrumb">
            <a href="index.php"><i class="fas fa-home"></i> Trang chủ</a>
            <i class="fas fa-chevron-right"></i>
            <a href="products.php">Sản phẩm</a>
            <i class="fas fa-chevron-right"></i>
            <a href="products.php?group=<?= $productGroup ?>"><?= htmlspecialchars($groupName) ?></a>
            <i class="fas fa-chevron-right"></i>
            <span><?php echo htmlspecialchars($product['name']); ?></span>
        </div>
        
        <!-- Product Content -->
        <div class="product-content">
            <!-- Product Images -->
            <div class="product-images">
                <img src="images/<?= rawurlencode($image) ?>" alt="<?= htmlspecialchars($product['name']) ?>" class="main-image" id="mainImage">
                <div class="thumbnail-images">
                    <img src="images/<?= rawurlencode($image) ?>" alt="Ảnh 1" class="thumbnail active" onclick="changeImage(this.src)">
                    <!-- Có thể thêm nhiều ảnh thumbnail khác -->
                </div>
            </div>
            
            <!-- Product Info -->
            <div class="product-info">
                <h1 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h1>
                <div class="product-review-actions">
                    <a class="product-review-link" href="#reviews">
                        <?php render_product_rating($product['rating_average'], $reviewCount); ?>
                    </a>
                    <a class="product-review-button" href="#review-form">
                        <span aria-hidden="true">★</span> <?= $ownReview ? 'Sửa đánh giá' : 'Viết đánh giá' ?>
                    </a>
                </div>
                
                <div class="product-code">
                    <i class="fas fa-barcode"></i>
                    Mã sản phẩm: SP<?= str_pad($product['id'], 3, '0', STR_PAD_LEFT) ?>
                </div>
                
                <!-- Status -->
                <?php if ($productGroup === 'shoes'): ?>
                    <div class="status">
                        <i class="fas fa-check-circle"></i> Còn hàng - Giao hàng trong 24h
                    </div>
                <?php endif; ?>
                
                <!-- Price Section -->
                <div class="price-section">
                    <div class="current-price"><?php echo $formatted_price; ?></div>
                    <?php if($formatted_old_price): ?>
                    <div class="old-price"><?php echo $formatted_old_price; ?></div>
                    <span class="discount-badge">-<?php echo $discount; ?>%</span>
                    <?php endif; ?>
                </div>
                
                <!-- Description -->
                <div class="description">
                    <?= nl2br(htmlspecialchars($product['description'] ?: 'Liên hệ cửa hàng để biết thêm thông tin về sản phẩm.')) ?>
                </div>
                
                <!-- Quantity -->
                <div class="quantity-section">
                    <label class="quantity-label">Số lượng:</label>
                    <div class="quantity-control">
                        <button class="quantity-btn" onclick="decreaseQuantity()">-</button>
                        <input type="number" id="quantity" class="quantity-input" value="1" min="1" max="99">
                        <button class="quantity-btn" onclick="increaseQuantity()">+</button>
                    </div>
                </div>
                
                <!-- Action Buttons -->
                <div class="action-buttons">
                    <button type="button" class="btn-add-to-cart" 
                            onclick="addToCart(<?= $product['id'] ?>, <?= htmlspecialchars(json_encode($product['name'], JSON_INVALID_UTF8_SUBSTITUTE)) ?>, <?= $product['price'] ?>, getQuantity())">
                        <i class="fas fa-cart-plus"></i> THÊM VÀO GIỎ
                    </button>
                    <button type="button" class="btn-buy-now" 
                            onclick="buyNow(<?= $product['id'] ?>, <?= htmlspecialchars(json_encode($product['name'], JSON_INVALID_UTF8_SUBSTITUTE)) ?>, <?= $product['price'] ?>, getQuantity())">
                        <i class="fas fa-bolt"></i> MUA NGAY
                    </button>
                </div>
                
                <!-- Product Meta -->
                <div class="product-meta">
                    <div class="meta-grid">
                        <div class="meta-item">
                            <div class="meta-icon">
                                <i class="fas fa-tag"></i>
                            </div>
                            <div class="meta-label">Nhóm sản phẩm</div>
                            <div class="meta-value"><?= htmlspecialchars($groupName) ?></div>
                        </div>
                        <div class="meta-item">
                            <div class="meta-icon">
                                <i class="fas fa-layer-group"></i>
                            </div>
                            <div class="meta-label">Thương hiệu / phân loại</div>
                            <div class="meta-value"><?= htmlspecialchars($product['category'] ?? '') ?></div>
                        </div>
                        <div class="meta-item">
                            <div class="meta-icon">
                                <i class="fas fa-calendar-alt"></i>
                            </div>
                            <div class="meta-label">Ngày thêm:</div>
                            <div class="meta-value"><?php echo date('d/m/Y', strtotime($product['created_at'])); ?></div>
                        </div>
                        <div class="meta-item">
                            <div class="meta-icon">
                                <i class="fas fa-shield-alt"></i>
                            </div>
                            <div class="meta-label">Bảo hành:</div>
                            <div class="meta-value">
                                <?php if ($productGroup === 'shoes'): ?>
                                    12 tháng
                                <?php else: ?>
                                    <a href="contact.php">Hỏi cửa hàng</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <?php require __DIR__ . '/product_review_section.php'; ?>

        <!-- Related Products -->
        <?php if ($relatedResult->num_rows > 0): ?>
        <div class="related-section">
            <h2 class="section-title">SẢN PHẨM LIÊN QUAN</h2>
            <div class="related-grid">
                <?php
                while ($related = $relatedResult->fetch_assoc()):
                    $related_price = number_format($related['price'], 0, ',', '.') . ' ₫';
                    $related_old_price = $related['old_price'] ? number_format($related['old_price'], 0, ',', '.') . ' ₫' : '';
                    $is_sale = $related['is_sale'] && $related['old_price'];
                    $relatedImage = !empty($related['image']) && is_file(__DIR__ . '/images/' . $related['image'])
                        ? $related['image'] : 'logo_shoop.png';
                ?>
                <div class="related-card <?php echo $is_sale ? 'sale' : ''; ?>">
                    <?php if($is_sale): ?>
                        <span class="related-badge">-<?php echo round(100 - ($related['price'] / $related['old_price'] * 100)); ?>%</span>
                    <?php endif; ?>
                    <a href="products_detail.php?id=<?= $related['id'] ?>">
                        <img src="images/<?= rawurlencode($relatedImage) ?>" alt="<?= htmlspecialchars($related['name']) ?>" class="related-image" loading="lazy">
                    </a>
                    <div class="related-content">
                        <span class="related-type"><?= htmlspecialchars($groupName) ?></span>
                        <h3 class="related-name"><?= htmlspecialchars($related['name']) ?></h3>
                        <?php render_product_rating($related['rating_average'], (int) $related['rating_count']); ?>
                        <div class="related-price">
                            <?php if($is_sale): ?>
                                <div class="related-current-price related-sale-price"><?= $related_price ?></div>
                                <div class="related-old-price"><?= $related_old_price ?></div>
                            <?php else: ?>
                                <div class="related-current-price"><?= $related_price ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="related-actions">
                            <a href="products_detail.php?id=<?= $related['id'] ?>" class="related-btn-detail">Xem chi tiết</a>
                            <button onclick="addToCart(<?= $related['id'] ?>, <?= htmlspecialchars(json_encode($related['name'], JSON_INVALID_UTF8_SUBSTITUTE)) ?>, <?= $related['price'] ?>)"
                                    class="related-btn-cart">
                                <i class="fas fa-cart-plus"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Back Button -->
        <div style="text-align: center;">
            <a href="products.php?group=<?= $productGroup ?>" class="back-btn">
                <i class="fas fa-arrow-left"></i> Quay lại danh sách sản phẩm
            </a>
        </div>
    </div>
    
    <!-- FOOTER -->
    <footer class="footer">
        <div class="footer_text">
            <p>TD Sport  Store HUMG © 2025 - All Rights Reserved</p>
            <p style="margin-top: 10px; font-size: 12px; color: var(--site-footer-muted);">
                Địa chỉ: Trường Đại học Mỏ - Địa chất | Hotline: 0333312003 | Email:TD-Sport-store@humg.vn
            </p>
        </div>
    </footer>

    <script>
        // Biến toàn cục
        let quantity = 1;
        
        // Quản lý số lượng
        function getQuantity() {
            return parseInt(document.getElementById('quantity').value);
        }
        
        function increaseQuantity() {
            if (quantity < 99) {
                quantity++;
                updateQuantity();
            }
        }
        
        function decreaseQuantity() {
            if (quantity > 1) {
                quantity--;
                updateQuantity();
            }
        }
        
        function updateQuantity() {
            document.getElementById('quantity').value = quantity;
        }
        
        // Thay đổi ảnh chính
        function changeImage(src) {
            document.getElementById('mainImage').src = src;
            document.querySelectorAll('.thumbnail').forEach(thumb => {
                thumb.classList.remove('active');
            });
            event.target.classList.add('active');
        }
        
        // Các hàm giỏ hàng
        function addToCart(productId, productName, productPrice, quantity = 1, showNotification = true) {
            // Kiểm tra đăng nhập
            <?php if(!isset($_SESSION['username'])): ?>
                window.location.href = 'login.php';
                return false;
            <?php endif; ?>
            
            // Gửi yêu cầu AJAX
            fetch('them_hang.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=add&id=' + productId + '&quantity=' + quantity
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Cập nhật số lượng giỏ hàng
                    updateCartCount();
                    
                    // Hiển thị thông báo
                    if (showNotification) {
                        showCartNotification(productName, data.message);
                    }
                } else {
                    if (data.redirect) {
                        window.location.href = data.redirect;
                    } else {
                        alert(data.message);
                    }
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Có lỗi xảy ra. Vui lòng thử lại!');
            });
        }
        
        function buyNow(productId, productName, productPrice, quantity = 1) {
            <?php if(!isset($_SESSION['username'])): ?>
                window.location.href = 'login.php';
                return false;
            <?php endif; ?>
            
            // Thêm vào giỏ hàng và chuyển đến trang giỏ hàng
            fetch('them_hang.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=add&id=' + productId + '&quantity=' + quantity
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Cập nhật số lượng giỏ hàng
                    updateCartCount();
                    
                    // Chuyển đến trang giỏ hàng
                    window.location.href = 'gio_hang.php';
                } else {
                    if (data.redirect) {
                        window.location.href = data.redirect;
                    } else {
                        alert(data.message);
                    }
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Có lỗi xảy ra. Vui lòng thử lại!');
            });
        }
        
        function showCartNotification(productName, message) {
            // Xóa notification cũ nếu có
            const oldNotification = document.querySelector('.cart-notification');
            if (oldNotification) {
                oldNotification.remove();
            }
            
            // Tạo notification element
            const notification = document.createElement('div');
            notification.className = 'cart-notification';
            notification.innerHTML = `
                <div class="notification-content">
                    <i class="fas fa-check-circle"></i>
                    <div>
                        <strong>${message}</strong>
                        <p>${productName}</p>
                    </div>
                    <a href="gio_hang.php" class="view-cart-btn">XEM GIỎ HÀNG</a>
                    <button onclick="this.parentElement.parentElement.remove()" class="close-notification">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `;
            
            // Thêm vào body
            document.body.appendChild(notification);
            
            // Hiển thị animation
            setTimeout(() => {
                notification.classList.add('show');
            }, 10);
            
            // Tự động ẩn sau 3 giây
            setTimeout(() => {
                if (notification.parentElement) {
                    notification.classList.remove('show');
                    setTimeout(() => {
                        if (notification.parentElement) {
                            notification.remove();
                        }
                    }, 300);
                }
            }, 3000);
        }
        
        function updateCartCount() {
            fetch('lay_so_luong_hang.php')
                .then(response => response.json())
                .then(data => {
                    const cartCountElements = document.querySelectorAll('#cartCount, .cart-count');
                    cartCountElements.forEach(element => {
                        element.textContent = data.count || 0;
                    });
                })
                .catch(error => {
                    console.error('Error fetching cart count:', error);
                });
        }
        
        // Cập nhật ngay khi trang load
        document.addEventListener('DOMContentLoaded', function() {
            updateCartCount();
            
            // Cập nhật mỗi 10 giây
            setInterval(updateCartCount, 10000);
            
            // Cập nhật khi thay đổi số lượng thủ công
            document.getElementById('quantity').addEventListener('change', function() {
                let value = parseInt(this.value);
                if (isNaN(value) || value < 1) value = 1;
                if (value > 99) value = 99;
                quantity = value;
                updateQuantity();
            });
            
            // Add hover effect to related cards
            document.querySelectorAll('.related-card').forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });
        });
        
        // Style cho notification
        const style = document.createElement('style');
        style.textContent = `
            .cart-notification {
                position: fixed;
                top: 100px;
                right: 20px;
                background: var(--card-bg);
                border-radius: 10px;
                padding: 15px;
                box-shadow: 0 10px 30px rgba(0,0,0,0.5);
                border-left: 4px solid var(--primary-blue);
                z-index: 10000;
                max-width: 350px;
                transform: translateX(400px);
                transition: transform 0.3s ease-out;
                border: 1px solid rgba(255,255,255,0.1);
            }
            
            .cart-notification.show {
                transform: translateX(0);
            }
            
            .notification-content {
                display: flex;
                align-items: center;
                gap: 15px;
            }
            
            .notification-content i {
                color: var(--primary-blue);
                font-size: 1.5rem;
            }
            
            .notification-content > div {
                flex: 1;
            }
            
            .notification-content strong {
                color: white;
                font-size: 0.9rem;
                display: block;
            }
            
            .notification-content p {
                color: var(--text-gray);
                font-size: 0.85rem;
                margin: 5px 0 0 0;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
                max-width: 150px;
            }
            
            .view-cart-btn {
                background: var(--gradient-blue);
                color: white;
                padding: 8px 15px;
                border-radius: 6px;
                text-decoration: none;
                font-size: 0.85rem;
                font-weight: 600;
                white-space: nowrap;
            }
            
            .view-cart-btn:hover {
                background: #4f7bff;
            }
            
            .close-notification {
                background: none;
                border: none;
                color: var(--text-gray);
                cursor: pointer;
                padding: 5px;
                margin-left: 5px;
            }
            
            .close-notification:hover {
                color: white;
            }
            
            @media (max-width: 768px) {
                .cart-notification {
                    top: auto;
                    bottom: 20px;
                    left: 20px;
                    right: 20px;
                    max-width: none;
                    transform: translateY(100px);
                }
                
                .cart-notification.show {
                    transform: translateY(0);
                }
            }
        `;
        document.head.appendChild(style);
    </script>
    
    <?php mysqli_close($conn); ?>
</body>
</html>
