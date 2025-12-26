<?php
session_start();
include "db.php";

$type_filter = isset($_GET['type']) ? $_GET['type'] : '';

// Xây dựng câu truy vấn
if (!empty($type_filter)) {
    if ($type_filter == 'SALE') {
        // Lọc sản phẩm đang giảm giá
        $sql = "SELECT * FROM products WHERE is_sale = 1 AND old_price IS NOT NULL ORDER BY (old_price - price) DESC";
        $page_title = "Sản phẩm đang giảm giá";
    } else {
        $sql = "SELECT * FROM products WHERE type = '$type_filter' ORDER BY id DESC";
        $page_title = "Sản phẩm " . $type_filter;
    }
} else {
    $sql = "SELECT * FROM products ORDER BY id DESC";
    $page_title = "Tất cả sản phẩm";
}

$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> TD Sport Store</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ===== CUSTOM STYLES FOR PRODUCTS PAGE ===== */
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
        
        /* ===== HEADER STYLES (giống index.php) ===== */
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
        
        /* ===== PRODUCTS CONTAINER ===== */
        .products-container {
            max-width: 1300px;
            margin: 5px auto 40px;
            padding: 0 20px;
        }
        
        /* ===== PAGE HEADER ===== */
        .page-header {
            margin-bottom: 30px;
            position: relative;
        }
        
        .back-to-home {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--primary-blue);
            text-decoration: none;
            font-weight: bold;
            margin-bottom: 20px;
            transition: all 0.3s;
            padding: 8px 16px;
            border-radius: 8px;
            background: rgba(31, 95, 255, 0.1);
        }
        
        .back-to-home:hover {
            background: rgba(31, 95, 255, 0.2);
            transform: translateX(-5px);
        }
        
        .page-title {
            font-size: 2.8rem;
            font-weight: 800;
            color: white;
            margin-bottom: 10px;
            position: relative;
            display: inline-block;
        }
        
        .page-title::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 0;
            width: 100px;
            height: 4px;
            background: var(--gradient-blue);
            border-radius: 2px;
        }
        
        .page-subtitle {
            color: var(--text-gray);
            font-size: 1.1rem;
            margin-top: 20px;
            max-width: 600px;
            line-height: 1.6;
        }
        
        /* ===== FILTER SECTION ===== */
        .filter-section {
            background: var(--card-bg);
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 40px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
            border: 2px solid #222;
        }
        
        .filter-title {
            font-size: 1.3rem;
            font-weight: 700;
            margin-bottom: 20px;
            color: white;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .filter-title i {
            color: var(--primary-blue);
        }
        
        .filter-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }
        
        .filter-btn {
            padding: 12px 24px;
            background: #222;
            color: var(--text-gray);
            border: 2px solid #333;
            border-radius: 10px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .filter-btn:hover {
            background: #333;
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
        }
        
        .filter-btn.active {
            background: var(--gradient-blue);
            color: white;
            border-color: var(--primary-blue);
            box-shadow: 0 5px 15px rgba(31, 95, 255, 0.3);
        }
        
        .filter-btn.sale {
            background: var(--gradient-red);
            color: white;
            border-color: var(--primary-red);
        }
        
        .filter-count {
            background: rgba(255,255,255,0.2);
            padding: 2px 8px;
            border-radius: 20px;
            font-size: 0.8rem;
            margin-left: 5px;
        }
        
        /* ===== PRODUCTS GRID ===== */
        .products-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 30px;
        }
        
        .product-card {
            background: var(--card-bg);
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
            transition: all 0.3s;
            border: 2px solid transparent;
            position: relative;
        }
        
        .product-card:hover {
            transform: translateY(-10px);
            border-color: var(--primary-blue);
            box-shadow: 0 15px 40px rgba(31, 95, 255, 0.3);
        }
        
        .product-card.sale {
            border-color: var(--primary-red);
        }
        
        /* ===== FIXED IMAGE STYLING ===== */
        .product-image-container {
            width: 100%;
            height: 250px;
            overflow: hidden;
            position: relative;
            background-color: #1a1a1a;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .product-image {
            width: 100%;
            height: 100%;
            object-fit: contain;
            transition: transform 0.5s;
            max-width: 80%;
            max-height: 80%;
        }
        
        .product-image-placeholder {
            width: 80%;
            height: 80%;
            object-fit: contain;
            opacity: 0.7;
        }
        
        .product-card:hover .product-image {
            transform: scale(1.1);
        }
        
        /* ===== REST OF THE STYLES ===== */
        .product-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            background: var(--primary-red);
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: bold;
            z-index: 3;
        }
        
        .product-info {
            padding: 20px;
        }
        
        .product-name {
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 10px;
            color: white;
            line-height: 1.4;
            height: 60px;
            overflow: hidden;
        }
        
        .product-price {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .current-price {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--primary-blue);
        }
        
        .product-card.sale .current-price {
            color: var(--primary-red);
        }
        
        .old-price {
            font-size: 1rem;
            color: var(--text-gray);
            text-decoration: line-through;
        }
        
        .discount-badge {
            background: var(--primary-red);
            color: white;
            padding: 3px 10px;
            border-radius: 5px;
            font-size: 0.8rem;
            font-weight: bold;
        }
        
        .product-type {
            display: inline-block;
            background: rgba(31, 95, 255, 0.2);
            color: var(--primary-blue);
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            margin-bottom: 15px;
        }
        
        .product-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn-detail {
            flex: 2;
            background: var(--gradient-blue);
            color: white;
            border: none;
            padding: 10px;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
            text-align: center;
            text-decoration: none;
            display: block;
        }
        
        .btn-cart {
            flex: 1;
            background: var(--gradient-red);
            color: white;
            border: none;
            padding: 10px;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
            text-align: center;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .btn-detail:hover, .btn-cart:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
        }
        
        /* ===== NO PRODUCTS ===== */
        .no-products {
            grid-column: 1 / -1;
            text-align: center;
            padding: 60px 20px;
            background: var(--card-bg);
            border-radius: 15px;
            border: 2px dashed #333;
        }
        
        .no-products-icon {
            font-size: 4rem;
            color: var(--text-gray);
            margin-bottom: 20px;
        }
        
        .no-products h3 {
            font-size: 1.8rem;
            color: white;
            margin-bottom: 10px;
        }
        
        .no-products p {
            color: var(--text-gray);
            margin-bottom: 20px;
        }
        
        /* ===== PAGINATION ===== */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 50px;
        }
        
        .pagination-btn {
            padding: 12px 20px;
            background: var(--card-bg);
            color: white;
            border: 2px solid #333;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .pagination-btn:hover {
            background: #333;
            transform: translateY(-2px);
        }
        
        .pagination-btn.active {
            background: var(--gradient-blue);
            border-color: var(--primary-blue);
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
        
        /* ===== RESPONSIVE ===== */
        @media (max-width: 1200px) {
            .products-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }
        
        @media (max-width: 768px) {
            .products-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .filter-buttons {
                justify-content: center;
            }
            
            .page-title {
                font-size: 2.2rem;
            }
            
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
        }
        
        @media (max-width: 480px) {
            .products-grid {
                grid-template-columns: 1fr;
            }
            
            .product-actions {
                flex-direction: column;
            }
            
            .products-container {
                margin-top: 100px;
            }
        }
    </style>

</head>
<body>

    <!-- HEADER (giống hệt index.php) -->
    <header>
        <div class="header-container">
            <!-- Logo + Menu -->
            <nav class="danhmuc">
                <img class="logo" src="images/logo_shoop.png" alt="TD logo" width="100px">
                <ul class="danhmuc-danhsach">
                    <li class="danhmuc-lienket"><a href="index.php"><i class="fas fa-home"></i> Trang chủ</a></li>
                    <li class="danhmuc-lienket"><a href="products.php" style="color:#1f5fff;"><i class="fas fa-box"></i> Sản Phẩm</a></li>
                    <li class="danhmuc-lienket"><a href="index.php#highlight"><i class="fas fa-star"></i> Nổi Bật</a></li>
                    <li class="danhmuc-lienket"><a href="index.php#sale"><i class="fas fa-tag"></i> Giảm giá</a></li>
                </ul>
            </nav>
            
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
                            <i class="fas fa-robot"></i> Quản lý Models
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
                            <span class="cart-count" id="cartCount">0</span>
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

    <div class="products-container">
        <!-- Page Header -->
        <div class="page-header">
            <a href="index.php" class="back-to-home">
                <i class="fas fa-arrow-left"></i> Quay lại trang chủ
            </a>
            <h1 class="page-title"><?php echo $page_title; ?></h1>
            <p class="page-subtitle">
                <?php if(!empty($type_filter)): ?>
                    Khám phá bộ sưu tập <?php echo $type_filter; ?> chính hãng từ Bandai. Chất lượng vượt trội, thiết kế đỉnh cao.
                <?php else: ?>
                    Toàn bộ giày chính hãng từ các phân khúc Mizuno, Kamito, Nike, Vapor. Sản phẩm đa dạng, giá cả hợp lý.
                <?php endif; ?>
            </p>
        </div>
        
        <!-- Bộ lọc -->
        <div class="filter-section">
            <div class="filter-title">
                <i class="fas fa-filter"></i> Lọc theo danh mục
            </div>
            <div class="filter-buttons">
                <?php
                // Lấy số lượng sản phẩm theo từng loại
                $count_sql = "SELECT type, COUNT(*) as count FROM products GROUP BY type";
                $count_result = mysqli_query($conn, $count_sql);
                $counts = [];
                while($row = mysqli_fetch_assoc($count_result)) {
                    $counts[$row['type']] = $row['count'];
                }
                
                // Lấy số lượng sản phẩm đang giảm giá
                $sale_sql = "SELECT COUNT(*) as sale_count FROM products WHERE is_sale = 1 AND old_price IS NOT NULL";
                $sale_result = mysqli_query($conn, $sale_sql);
                $sale_count = 0;
                if ($sale_result && $row = mysqli_fetch_assoc($sale_result)) {
                    $sale_count = $row['sale_count'];
                }
                
                $total_sql = "SELECT COUNT(*) as total FROM products";
                $total_result = mysqli_query($conn, $total_sql);
                $total = mysqli_fetch_assoc($total_result)['total'];
                ?>
                
                <a href="products.php" class="filter-btn <?php echo empty($type_filter) ? 'active' : ''; ?>">
                    <i class="fas fa-boxes"></i> Tất cả
                    <span class="filter-count"><?php echo $total; ?></span>
                </a>
                <a href="products.php?type=HG" class="filter-btn <?php echo $type_filter == 'HG' ? 'active' : ''; ?>">
                    <i class="fas fa-robot"></i> Kamito
                    <span class="filter-count"><?php echo $counts['HG'] ?? 0; ?></span>
                </a>
                <a href="products.php?type=MG" class="filter-btn <?php echo $type_filter == 'MG' ? 'active' : ''; ?>">
                    <i class="fas fa-star"></i> Mizuno
                    <span class="filter-count"><?php echo $counts['MG'] ?? 0; ?></span>
                </a>
                <a href="products.php?type=RG" class="filter-btn <?php echo $type_filter == 'RG' ? 'active' : ''; ?>">
                    <i class="fas fa-cogs"></i> Vapor
                    <span class="filter-count"><?php echo $counts['RG'] ?? 0; ?></span>
                </a>
                <a href="products.php?type=PG" class="filter-btn <?php echo $type_filter == 'PG' ? 'active' : ''; ?>">
                    <i class="fas fa-crown"></i> soccer
                    <span class="filter-count"><?php echo $counts['PG'] ?? 0; ?></span>
                </a>
                <a href="products.php?type=SD" class="filter-btn <?php echo $type_filter == 'SD' ? 'active' : ''; ?>">
                    <i class="fas fa-smile"></i> Nike
                    <span class="filter-count"><?php echo $counts['SD'] ?? 0; ?></span>
                </a>
                <a href="products.php?type=SALE" class="filter-btn sale <?php echo $type_filter == 'SALE' ? 'active' : ''; ?>">
                    <i class="fas fa-fire"></i> Đang giảm giá
                    <span class="filter-count"><?php echo $sale_count; ?></span>
                </a>
            </div>
        </div>
        
        <!-- Danh sách sản phẩm -->
        <?php if (mysqli_num_rows($result) > 0): ?>
            <div class="products-grid">
                <?php while($row = mysqli_fetch_assoc($result)): 
                    $formatted_price = number_format($row['price'], 0, ',', '.') . ' ₫';
                    $formatted_old_price = $row['old_price'] ? number_format($row['old_price'], 0, ',', '.') . ' ₫' : '';
                    $is_sale = $row['is_sale'] && $row['old_price'];
                    $discount = $is_sale ? round(100 - ($row['price'] / $row['old_price'] * 100)) : 0;
                    
                    // Xử lý ảnh sản phẩm
                    $image_path = "images/" . $row['image'];
                    $default_image = "models_default_img.jpeg";
                    
                    // Kiểm tra xem file ảnh có tồn tại không
                    $use_image = (!empty($row['image']) && file_exists($image_path)) ? $row['image'] : $default_image;
                ?>
                <div class="product-card <?php echo $is_sale ? 'sale' : ''; ?>">
                    <?php if($is_sale): ?>
                        <span class="product-badge">-<?php echo $discount; ?>%</span>
                    <?php endif; ?>
                    
                    <a href="products_detail.php?id=<?= $row['id'] ?>">
                        <div class="product-image-container">
                            <?php if ($use_image === $default_image): ?>
                                <img src="images/<?= $default_image ?>" alt="Hình ảnh mặc định" class="product-image-placeholder">
                            <?php else: ?>
                                <img src="images/<?= $use_image ?>" alt="<?= htmlspecialchars($row['name']) ?>" class="product-image">
                            <?php endif; ?>
                        </div>
                    </a>
                    
                    <div class="product-info">
                        <span class="product-type"><?= $row['type'] ?></span>
                        <h3 class="product-name"><?= $row['name'] ?></h3>
                        
                        <div class="product-rating">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star-half-alt"></i>
                            <span style="color: #aaa; margin-left: 5px; font-size: 0.9rem;">(4.5)</span>
                        </div>
                        
                        <div class="product-price">
                            <span class="current-price"><?= $formatted_price ?></span>
                            <?php if($formatted_old_price): ?>
                                <span class="old-price"><?= $formatted_old_price ?></span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="product-actions">
                            <a href="products_detail.php?id=<?= $row['id'] ?>" class="btn-detail">Xem chi tiết</a>
                            <button onclick="addToCart(<?= $row['id'] ?>, '<?= addslashes($row['name']) ?>', <?= $row['price'] ?>)" 
                                    class="btn-cart"
                                    title="Thêm vào giỏ hàng">
                                <i class="fas fa-cart-plus"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            
            <!-- Pagination -->
            <div class="pagination">
                <a href="#" class="pagination-btn active">1</a>
                <a href="#" class="pagination-btn">2</a>
                <a href="#" class="pagination-btn">3</a>
                <a href="#" class="pagination-btn">→</a>
            </div>
        <?php else: ?>
            <div class="no-products">
                <div class="no-products-icon">
                    <i class="fas fa-box-open"></i>
                </div>
                <h3>Không tìm thấy sản phẩm</h3>
                <p><?php echo !empty($type_filter) ? "Hiện chưa có sản phẩm nào trong danh mục $type_filter." : "Hiện chưa có sản phẩm nào trong cửa hàng."; ?></p>
                <a href="products.php" class="btn-detail" style="display: inline-block; width: auto; padding: 12px 30px;">
                    <i class="fas fa-redo"></i> Xem tất cả sản phẩm
                </a>
            </div>
        <?php endif; ?>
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
        // Hàm thêm vào giỏ hàng bằng AJAX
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
        
        // Hàm mua ngay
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
        
        // Hiển thị thông báo thêm vào giỏ hàng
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
        
        // Cập nhật số lượng giỏ hàng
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
            
            // Add hover effect to product cards
            document.querySelectorAll('.product-card').forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-10px)';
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