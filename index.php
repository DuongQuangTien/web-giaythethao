<?php
session_start();
include "db.php";
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TD Sport Store HUMG - Giay thể thao Chính Hãng</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ===== CUSTOM STYLES FOR INDEX ===== */
        :root {
            --primary-blue: #ee8e2dff;
            --primary-red: #e10600;
            --dark-bg: #ffffff;
            --card-bg: #ffffff;
            --text-light: #000;
            --text-gray: #472b2bff;
            --gradient-blue: linear-gradient(135deg, #d1a754ff 0%, #d96d32ff 100%);
            --gradient-red: linear-gradient(135deg, #e10600 0%, #a80000 100%);
        }
        
        body {
            background: white;
            color: var(--text-light);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            overflow-x: hidden;
        }
        
        /* ===== HEADER STYLES ===== */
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
            background: linear-gradient(135deg, #d5a71bff 0%, #e9a62aff 100%);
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
        
        /* ===== HERO BANNER ===== */
        .hero-banner {
            margin-top: 20px;
            position: relative;
            height: 500px;
            overflow: hidden;
            border-bottom: 5px solid var(--primary-blue);
        }
        
        .hero-slider {
            width: 100%;
            height: 100%;
            position: relative;
        }
        
        .hero-slide {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            transition: opacity 1s ease;
        }
        
        .hero-slide.active {
            opacity: 1;
        }
        
        .hero-slide img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .hero-content {
            position: absolute;
            bottom: 60px;
            left: 60px;
            max-width: 500px;
            background: rgba(0,0,0,0.7);
            padding: 30px;
            border-radius: 15px;
            backdrop-filter: blur(5px);
            border-left: 5px solid var(--primary-blue);
        }
        
        .hero-title {
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 15px;
            background: linear-gradient(90deg, #fff, var(--primary-blue));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .hero-subtitle {
            font-size: 1.2rem;
            margin-bottom: 20px;
            color: var(--text-gray);
        }
        
        .hero-btn {
            display: inline-block;
            background: var(--gradient-blue);
            color: white;
            padding: 12px 30px;
            border-radius: 30px;
            text-decoration: none;
            font-weight: bold;
            font-size: 1.1rem;
            transition: all 0.3s;
            border: 2px solid transparent;
        }
        
        .hero-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(31, 95, 255, 0.3);
            border-color: white;
        }
        
        /* ===== SECTION STYLES ===== */
        .section-header {
            text-align: center;
            margin: 0px 0 40px;
            position: relative;
        }
        
        .section-title {
            font-size: 2.5rem;
            font-weight: 800;
            display: inline-block;
            padding-bottom: 15px;
            position: relative;
        }
        
        .section-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 4px;
            background: var(--primary-blue);
            border-radius: 2px;
        }
        
        .section-title.red::after {
            background: var(--primary-red);
        }
        
        .section-subtitle {
            font-size: 1.1rem;
            color: var(--text-gray);
            max-width: 600px;
            margin: 15px auto 0;
            line-height: 1.6;
        }
        
        /* ===== CATEGORY STYLES ===== */
        .category-section {
            padding: 0px 20px;
        }
        
        .category-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr)   ;
            gap: 30px;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .category-card {
            background: var(--card-bg);
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
            transition: all 0.3s;
            border: 2px solid transparent;
            position: relative;
        }
        
        .category-card:hover {
            transform: translateY(-10px);
            border-color: var(--primary-blue);
            box-shadow: 0 15px 40px rgba(31, 95, 255, 0.3);
        }
        
        .category-img {
            width: 100%;
            height: 200px;
            object-fit: cover;
            transition: transform 0.5s;
        }
        
        .category-card:hover .category-img {
            transform: scale(1.1);
        }
        
        .category-info {
            padding: 20px;
            text-align: center;
        }
        
        .category-name {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 5px;
            color: white;
        }
        
        .category-desc {
            color: var(--text-gray);
            font-size: 0.9rem;
            margin-bottom: 15px;
        }
        
        .category-count {
            display: inline-block;
            background: var(--primary-blue);
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: bold;
        }
        
        /* ===== SALE PRODUCTS ===== */
        .sale-section {
            background: linear-gradient(135deg, rgba(225, 6, 0, 0.1) 0%, rgba(0,0,0,0.8) 100%);
            padding: 60px 20px;
            position: relative;
            overflow: hidden;
        }
        
        .sale-badge {
            position: absolute;
            top: -30px;
            right: -30px;
            background: var(--gradient-red);
            color: white;
            padding: 40px 40px 20px 20px;
            transform: rotate(45deg);
            font-weight: bold;
            font-size: 1.2rem;
            z-index: 2;
            box-shadow: 0 5px 15px rgba(225, 6, 0, 0.3);
        }
        
        /* ===== PRODUCT CARD ENHANCEMENT ===== */
        .list_product {
            max-width: 1300px;
            margin: 0 auto;
            padding: 0 20px;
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
        
        .product-card.sale:hover {
            box-shadow: 0 15px 40px rgba(225, 6, 0, 0.3);
        }
        
        .product-image {
            width: 100%;
            height: 250px;
            object-fit: cover;
            transition: transform 0.5s;
        }
        
        .product-card:hover .product-image {
            transform: scale(1.1);
        }
        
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
        
        .product-rating {
            color: #ffc107;
            margin-bottom: 15px;
            font-size: 0.9rem;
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
        
        /* ===== FEATURES SECTION ===== */
        .features-section {
            padding: 80px 20px;
            background: var(--dark-bg);
            margin-top: 60px;
        }
        
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .feature-card {
            text-align: center;
            padding: 30px;
            background: var(--card-bg);
            border-radius: 15px;
            transition: all 0.3s;
            border: 2px solid transparent;
        }
        
        .feature-card:hover {
            border-color: var(--primary-blue);
            transform: translateY(-5px);
        }
        
        .feature-icon {
            font-size: 3rem;
            color: var(--primary-blue);
            margin-bottom: 20px;
        }
        
        .feature-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 15px;
            color: white;
        }
        
        .feature-desc {
            color: var(--text-gray);
            line-height: 1.6;
        }
        
        /* ===== STATS SECTION ===== */
        .stats-section {
            padding: 60px 20px;
            background: var(--gradient-blue);
            text-align: center;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 30px;
            max-width: 1000px;
            margin: 0 auto;
        }
        
        .stat-item {
            padding: 20px;
        }
        
        .stat-number {
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 10px;
            color: white;
        }
        
        .stat-label {
            font-size: 1.2rem;
            color: rgba(255,255,255,0.9);
        }
        
        /* ===== RESPONSIVE ===== */
        @media (max-width: 1024px) {
            .list_product {
                grid-template-columns: repeat(3, 1fr);
            }
        }
        
        @media (max-width: 768px) {
            .list_product {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .hero-content {
                left: 20px;
                right: 20px;
                bottom: 20px;
                padding: 20px;
            }
            
            .hero-title {
                font-size: 1.8rem;
            }
            
            .section-title {
                font-size: 2rem;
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
            .list_product {
                grid-template-columns: 1fr;
            }
            
            .product-actions {
                flex-direction: column;
            }
            
            .giohang, .dangnhap {
                padding: 8px 15px;
                font-size: 0.9rem;
            }
        }
    </style>

</head>
<body>
    
<!-- HEADER -->
<header>
    <div class="header-container">
        <!-- Logo + Menu -->
        <nav class="danhmuc">
            <img class="logo" src="images/logo_shoop.png" alt="TD Sport Store" width="100px">
            <ul class="danhmuc-danhsach">
                <li class="danhmuc-lienket"><a href="#" onclick="goHome()"><i class="fas fa-home"></i> Trang chủ</a></li>
                <li class="danhmuc-lienket"><a href="products.php"><i class="fas fa-box"></i> Sản Phẩm</a></li>
                <li class="danhmuc-lienket"><a href="#" onclick="goSale()"><i class="fas fa-tag"></i> Giảm giá</a></li>
                <li class="danhmuc-lienket"><a href="#" onclick="goHighlight()"><i class="fas fa-star"></i> Nổi Bật</a></li>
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
                        <i class="fas fa-robot"></i> Quản lý Sản Phẩm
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

    <!-- HERO BANNER -->
    <section class="hero-banner">
        <div class="hero-slider">
            <div class="hero-slide active">
                <img src="images/banner-sale-1.jpg" alt="Gundam Banner">
                <div class="hero-content">
                    <h1 class="hero-title">TD Sport Store</h1>
                    <p class="hero-subtitle">Mẫu giày thể thao 100% chính hãng từ các nước!</p>
                    <a href="#category" class="hero-btn">KHÁM PHÁ NGAY</a>
                </div>
            </div>
            <div class="hero-slide">
                <img src="images/banner-sale-2.jpg" alt="Gundam Collection">
                <div class="hero-content">
                    <h1 class="hero-title">BỘ SƯU TẬP ĐỘC QUYỀN</h1>
                    <p class="hero-subtitle">Hơn 100+ mẫu từ dệt vải đến da Pu. Cập nhật mẫu mới hàng tuần!</p>
                    <a href="products.php" class="hero-btn">XEM TẤT CẢ</a>
                </div>
            </div>
        </div>
    </section>

    <!-- FEATURES SECTION -->
    <section class="features-section">
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <h3 class="feature-title">CHÍNH HÃNG 100%</h3>
                <p class="feature-desc">Sản phẩm TD sport  chính hãng với tem bảo hành, đảm bảo chất lượng</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-shipping-fast"></i>
                </div>
                <h3 class="feature-title">MIỄN PHÍ VẬN CHUYỂN</h3>
                <p class="feature-desc">Miễn phí vận chuyển cho đơn hàng từ 500k trong nội thành Hà Nội</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-headset"></i>
                </div>
                <h3 class="feature-title">HỖ TRỢ 24/7</h3>
                <p class="feature-desc">Đội ngũ tư vấn viên sẵn sàng hỗ trợ bạn mọi lúc, mọi nơi</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-exchange-alt"></i>
                </div>
                <h3 class="feature-title">ĐỔI TRẢ DỄ DÀNG</h3>
                <p class="feature-desc">Đổi trả trong vòng 7 ngày nếu sản phẩm có lỗi từ nhà sản xuất</p>
            </div>
        </div>
    </section>

<!-- CATEGORY SECTION -->
<section id="category" class="category-section">
    <div class="section-header">
        <h2 class="section-title">DANH MỤC SẢN PHẨM</h2>
        <p class="section-subtitle">Khám phá bộ sưu tập TD đa dạng với nhiều phân khúc từ cơ bản đến cao cấp</p>
    </div>

    <div class="category-grid">
        <?php
        // Định nghĩa tất cả danh mục dù có sản phẩm hay không
        $category_data = [
            'HG' => ['name' => 'High Grade', 'desc' => 'Mô hình cơ bản, dễ lắp ráp', 'color' => '#1f5fff', 'image' => 'images/0019953_kamito-ta11-pro-xanh-ngocvang.png'],
            'MG' => ['name' => 'Master Grade', 'desc' => 'Độ chi tiết cao, tỷ lệ 1/100', 'color' => '#e10600', 'image' => 'images/giay-da-bong-asics-calcetto-k-leather-wd-9-tf-1113a048-101-trang-den-1_e4d3f3816d3944968d2e55133b537980_grande.jpg'],
            'RG' => ['name' => 'Real Grade', 'desc' => 'Chi tiết thực tế, tỷ lệ 1/144', 'color' => '#28a745', 'image' => 'images/thanh-hung-futsal-giay-da-bong-kamito-artista-pro-tf-kmtf240314-do-1_bfd32ee742914fb9aa96a4bd637b0ce3_grande.jpg'],
            'PG' => ['name' => 'Perfect Grade', 'desc' => 'Cao cấp nhất, tỷ lệ 1/60', 'color' => '#ffc107', 'image' => 'images/0028343_mizuno-morelia-sala-elite-tf-mau-trangden-q1gb251209.png'],
            'SD' => ['name' => 'Super Deformed', 'desc' => 'Dễ thương, đầu to body nhỏ', 'color' => '#9c27b0', 'image' => 'images/0024627_nike-zoom-mercurial-vapor-16-academy-tf-do-fq8449-800.png']
        ];
        
        // Lấy số lượng sản phẩm từ database
        $counts = [];
        $sql_categories = "SELECT type, COUNT(*) as count FROM products GROUP BY type";
        $result_categories = mysqli_query($conn, $sql_categories);
        while($cat = mysqli_fetch_assoc($result_categories)) {
            $counts[$cat['type']] = $cat['count'];
        }
        
        // Hiển thị tất cả 5 danh mục
        foreach($category_data as $type => $category):
            $count = $counts[$type] ?? 0;
            $image = file_exists($category['image']) ? $category['image'] : "images/LOGO.jpg";
        ?>
        <div class="category-card" onclick="window.location.href='products.php?type=<?= $type ?>'">
            <img src="<?= $image ?>" alt="<?= $type ?>" class="category-img" 
                onerror="this.src='images/LOGO.jpg'">
            <div class="category-info">
                <h3 class="category-name"><?= $type ?> – <?= $category['name'] ?></h3>
                <p class="category-desc"><?= $category['desc'] ?></p>
                <span class="category-count"><?= $count ?> sản phẩm</span>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>

    <!-- SALE PRODUCTS -->
    <section id="sale" class="sale-section">
        <div class="sale-badge">SALE</div>
        <div class="section-header">
            <h2 class="section-title red">KHUYẾN MÃI - GIẢM GIÁ</h2>
            <p class="section-subtitle">Ưu đãi đặc biệt dành cho khách hàng. Đừng bỏ lỡ cơ hội sở hữu TD với giá tốt nhất!</p>
        </div>

        <div class="list_product">
            <?php
            // Lấy sản phẩm giảm giá từ database
            $sql_sale = "SELECT * FROM products WHERE is_sale = 1 AND old_price IS NOT NULL ORDER BY (old_price - price) DESC LIMIT 4";
            $result_sale = mysqli_query($conn, $sql_sale);
            
            if (mysqli_num_rows($result_sale) > 0) {
                while($row = mysqli_fetch_assoc($result_sale)) {
                    $formatted_price = number_format($row['price'], 0, ',', '.') . ' ₫';
                    $formatted_old_price = number_format($row['old_price'], 0, ',', '.') . ' ₫';
                    $discount = round(100 - ($row['price'] / $row['old_price'] * 100));
            ?>
            <div class="product-card sale">
                <span class="product-badge">-<?= $discount ?>%</span>
                <a href="products_detail.php?id=<?= $row['id'] ?>">
                    <img src="images/<?= $row['image'] ?>" alt="<?= $row['name'] ?>" class="product-image">
                </a>
                <div class="product-info">
                    <h3 class="product-name"><?= $row['name'] ?></h3>
                    <div class="product-rating">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star-half-alt"></i>
                        <span style="color: #aaa; margin-left: 5px;">(4.5)</span>
                    </div>
                    <div class="product-price">
                        <span class="current-price"><?= $formatted_price ?></span>
                        <span class="old-price"><?= $formatted_old_price ?></span>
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
            <?php
                }
            } else {
                echo "<p style='text-align:center; color:#aaa; width:100%; padding: 40px;'>Hiện chưa có sản phẩm giảm giá</p>";
            }
            ?>
        </div>
    </section>

    <!-- FEATURED PRODUCTS -->
    <section id="highlight" class="product-section">
        <div class="section-header">
            <h2 class="section-title">TD Sport Store NỔI BẬT, ƯA THÍCH </h2>
            <p class="section-subtitle">Những mẫu giày được yêu thích nhất. Chất lượng vượt trội, thiết kế ấn tượng</p>
        </div>

        <div class="list_product">
            <?php
            // Lấy sản phẩm nổi bật từ database
            $sql = "SELECT * FROM products WHERE is_featured = 1 ORDER BY RAND() LIMIT 8";
            $result = mysqli_query($conn, $sql);
            
            if (mysqli_num_rows($result) > 0) {
                while($row = mysqli_fetch_assoc($result)) {
                    $formatted_price = number_format($row['price'], 0, ',', '.') . ' ₫';
                    $is_sale = $row['is_sale'] && $row['old_price'];
                    $formatted_old_price = $is_sale ? number_format($row['old_price'], 0, ',', '.') . ' ₫' : '';
                    $discount = $is_sale ? round(100 - ($row['price'] / $row['old_price'] * 100)) : 0;
            ?>
            <div class="product-card <?= $is_sale ? 'sale' : '' ?>">
                <?php if($is_sale): ?>
                <span class="product-badge">-<?= $discount ?>%</span>
                <?php endif; ?>
                <a href="products_detail.php?id=<?= $row['id'] ?>">
                    <img src="images/<?= $row['image'] ?>" alt="<?= $row['name'] ?>" class="product-image">
                </a>
                <div class="product-info">
                    <h3 class="product-name"><?= $row['name'] ?></h3>
                    <div class="product-rating">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <span style="color: #aaa; margin-left: 5px;">(5.0)</span>
                    </div>
                    <div class="product-price">
                        <span class="current-price"><?= $formatted_price ?></span>
                        <?php if($is_sale): ?>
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
            <?php
                }
            } else {
                echo "<p style='text-align:center; color:#aaa; width:100%; padding: 40px;'>Không có sản phẩm nổi bật</p>";
            }
            ?>
        </div>
        
        <!-- View More Button -->
        <div style="text-align: center; margin-top: 40px;margin-bottom: 20px">
            <a href="products.php" class="hero-btn" style="display: inline-block;">
                <i class="fas fa-eye"></i> XEM TẤT CẢ SẢN PHẨM
            </a>
        </div>
    </section>

    <!-- STATS SECTION -->
    <section class="stats-section">
        <div class="stats-grid">
            <div class="stat-item">
                <div class="stat-number">500+</div>
                <div class="stat-label">Sản Phẩm</div>
            </div>
            <div class="stat-item">
                <div class="stat-number">10,000+</div>
                <div class="stat-label">Khách Hàng</div>
            </div>
            <div class="stat-item">
                <div class="stat-number">98%</div>
                <div class="stat-label">Hài Lòng</div>
            </div>
            <div class="stat-item">
                <div class="stat-number">24/7</div>
                <div class="stat-label">Hỗ Trợ</div>
            </div>
        </div>
    </section>

    <!-- FOOTER -->
    <footer class="footer">
        <div class="footer_text">
            <p>TD Sport Store HUMG © 2025 - All Rights Reserved</p>
            <p style="margin-top: 10px; font-size: 12px; color: #888;">
                Địa chỉ: Trường Đại học Mỏ - Địa chất | Hotline: 0333312003 | Email: TD-Sport-Store@humg.vn
            </p>
        </div>
    </footer>

    <script>
    // Banner Slider
    let currentSlide = 0;
    const slides = document.querySelectorAll('.hero-slide');
    
    function showSlide(index) {
        slides.forEach(slide => slide.classList.remove('active'));
        slides[index].classList.add('active');
    }
    
    function nextSlide() {
        currentSlide = (currentSlide + 1) % slides.length;
        showSlide(currentSlide);
    }
    
    // Auto slide every 5 seconds
    setInterval(nextSlide, 5000);
    
    // Initialize first slide
    showSlide(0);
    
    // Cập nhật số lượng giỏ hàng
    function updateCartCount() {
        if (document.getElementById('cartCount')) {
            fetch('lay_so_luong_hang.php')
                .then(response => response.json())
                .then(data => {
                    document.getElementById('cartCount').textContent = data.count || 0;
                })
                .catch(error => {
                    console.error('Error fetching cart count:', error);
                });
        }
    }

    // Hàm thêm vào giỏ hàng (giống products.php)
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
    
    // Hiển thị thông báo thêm vào giỏ hàng (giống products.php)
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
    
    // Cập nhật ngay khi trang load
    updateCartCount();
    
    // Cập nhật mỗi 10 giây
    setInterval(updateCartCount, 10000);
    
    // Add hover effect to product cards
    document.addEventListener('DOMContentLoaded', function() {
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
    
    // Smooth scroll for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            const href = this.getAttribute('href');
            if (href !== '#') {
                e.preventDefault();
                const target = document.querySelector(href);
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            }
        });
    });
    
    // Style cho notification (giống products.php)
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
    
    <script src="script.js"></script>

</body>
</html>