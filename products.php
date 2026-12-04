<?php
include "db.php";
require_once __DIR__ . '/product_groups.php';
require_once __DIR__ . '/product_reviews.php';

$type_filter = (string) filter_input(INPUT_GET, 'type');
$groupFilter = (string) filter_input(INPUT_GET, 'group');
$groupFilter = isset(PRODUCT_GROUPS[$groupFilter]) ? $groupFilter : '';
if ($type_filter !== 'SALE' && !isset(SHOE_TYPES[$type_filter])) {
    $type_filter = '';
}
if ($groupFilter === '' && isset(SHOE_TYPES[$type_filter])) {
    $groupFilter = 'shoes';
}
if ($groupFilter !== 'shoes' && $type_filter !== 'SALE') {
    $type_filter = '';
}
$term = trim((string) filter_input(INPUT_GET, 'q'));
$catalogSearchTerm = preg_match('/\A.{1,120}/us', $term, $match) ? $match[0] : '';
$conditions = [];
$params = [];
$orderBy = 'id DESC';
$page_title = PRODUCT_GROUPS[$groupFilter]['name'] ?? 'Tất cả sản phẩm';

if ($groupFilter !== '') {
    $conditions[] = 'product_group = ?';
    $params[] = $groupFilter;
}

if ($type_filter === 'SALE') {
    $conditions[] = 'is_sale = 1 AND old_price IS NOT NULL';
    $orderBy = '(old_price - price) DESC';
    $page_title = 'Sản phẩm đang giảm giá';
} elseif ($type_filter !== '') {
    $conditions[] = 'type = ?';
    $params[] = $type_filter;
    $page_title = 'Sản phẩm ' . $type_filter;
}

$searchCondition = '';
$searchParams = [];
if ($catalogSearchTerm !== '') {
    $words = preg_split('/\s+/u', $catalogSearchTerm, -1, PREG_SPLIT_NO_EMPTY);
    $searchConditions = [];
    foreach ($words as $word) {
        $searchConditions[] = '(LOCATE(?, name) > 0 OR LOCATE(?, category) > 0)';
        $searchParams[] = $word;
        $searchParams[] = $word;
    }
    $searchCondition = implode(' AND ', $searchConditions);
}
if ($searchCondition !== '') {
    $conditions[] = $searchCondition;
    $page_title = 'Kết quả tìm kiếm';
}

$where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
$queryParams = array_merge($params, $searchParams);

if (filter_input(INPUT_GET, 'format') === 'suggestions') {
    $result = $conn->execute_query(
        'SELECT id, name, image, price FROM products' . $where . ' ORDER BY ' . $orderBy . ' LIMIT 6',
        $queryParams
    );
    $suggestions = [];
    while ($product = $result->fetch_assoc()) {
        $image = basename($product['image'] ?? '');
        $suggestions[] = [
            'id' => (int) $product['id'],
            'name' => $product['name'],
            'image' => $image !== '' && is_file(__DIR__ . '/images/' . $image)
                ? 'images/' . rawurlencode($image)
                : null,
            'price' => number_format($product['price'], 0, ',', '.') . ' ₫',
        ];
    }
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($suggestions, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

session_start();
$result = $conn->execute_query(PRODUCTS_WITH_REVIEW_SUMMARY . $where . ' ORDER BY ' . $orderBy, $queryParams);

$filterUrl = static function (string $group, string $type, string $searchTerm): string {
    $query = http_build_query(array_filter(
        ['group' => $group, 'type' => $type, 'q' => $searchTerm],
        static fn ($value) => $value !== ''
    ));
    return htmlspecialchars($query === '' ? 'products.php' : 'products.php?' . $query);
};
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="site-header.css">
    <link rel="stylesheet" href="site-theme.css">
    <title><?= htmlspecialchars($page_title) ?> TD Sport Store</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ===== CUSTOM STYLES FOR PRODUCTS PAGE ===== */
        :root {
            --primary-blue: #1df56cff;
            --primary-red: #e10600;
            --dark-bg: #0d0d0d;
            --card-bg: #111;
            --text-light: #f0f0f0;
            --text-gray: #aaa;
            --gradient-blue: linear-gradient(135deg, #f5212fff 0%, #f21321ff 100%);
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
            background: linear-gradient(135deg, #e81115ff 0%, #e82727ff 100%);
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

        .shoe-filters {
            margin-top: 14px;
            padding-top: 14px;
            border-top: 1px solid var(--site-line);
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

        .catalog-review-link {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 4px 8px;
            margin: 5px 0 12px;
            color: var(--site-accent);
            font: 650 0.82rem "Segoe UI", system-ui, sans-serif;
        }

        .catalog-review-link .review-rating {
            margin: 0;
        }

        .catalog-review-link:hover .catalog-review-label {
            color: var(--site-accent);
            text-decoration: underline;
        }

        .catalog-review-link:focus-visible {
            outline: 2px solid var(--site-accent);
            outline-offset: 2px;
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
<body class="site-layout">

    <?php require __DIR__ . '/site_header.php'; ?>

    <div class="products-container">
        <!-- Page Header -->
        <div class="page-header">
            <a href="index.php" class="back-to-home">
                <i class="fas fa-arrow-left"></i> Quay lại trang chủ
            </a>
            <h1 class="page-title"><?= htmlspecialchars($page_title) ?></h1>
            <p class="page-subtitle">
                <?php if ($catalogSearchTerm !== ''): ?>
                    <?= $result->num_rows ?> sản phẩm cho “<?= htmlspecialchars($catalogSearchTerm) ?>”
                    <a href="<?= $filterUrl($groupFilter, $type_filter, '') ?>">Xóa tìm kiếm</a>
                <?php elseif ($groupFilter !== ''): ?>
                    <?= htmlspecialchars(PRODUCT_GROUPS[$groupFilter]['description']) ?>
                <?php else: ?>
                    Giày đá bóng, quần áo và dụng cụ cho buổi tập và trận đấu.
                <?php endif; ?>
            </p>
        </div>
        
        <!-- Bộ lọc -->
        <div class="filter-section">
            <div class="filter-title">
                <i class="fas fa-filter" aria-hidden="true"></i> Danh mục sản phẩm
            </div>
            <div class="filter-buttons">
                <?php
                $countSql = 'SELECT product_group, type, COUNT(*) AS count,
                             SUM(CASE WHEN is_sale = 1 AND old_price IS NOT NULL THEN 1 ELSE 0 END) AS sale_count
                             FROM products';
                if ($searchCondition !== '') {
                    $countSql .= ' WHERE ' . $searchCondition;
                }
                $countResult = $conn->execute_query($countSql . ' GROUP BY product_group, type', $searchParams);
                $shoeCounts = [];
                $groupCounts = [];
                $saleCounts = [];
                while ($row = $countResult->fetch_assoc()) {
                    $group = $row['product_group'];
                    $groupCounts[$group] = ($groupCounts[$group] ?? 0) + $row['count'];
                    $saleCounts[$group] = ($saleCounts[$group] ?? 0) + $row['sale_count'];
                    if ($group === 'shoes') {
                        $shoeCounts[$row['type']] = $row['count'];
                    }
                }
                $saleFilter = $type_filter === 'SALE' ? 'SALE' : '';
                $tabCounts = $saleFilter ? $saleCounts : $groupCounts;
                $saleCount = $groupFilter === '' ? array_sum($saleCounts) : ($saleCounts[$groupFilter] ?? 0);
                ?>
                <a href="<?= $filterUrl('', $saleFilter, $catalogSearchTerm) ?>" class="filter-btn <?= $groupFilter === '' ? 'active' : '' ?>">
                    Tất cả
                    <span class="filter-count"><?= array_sum($tabCounts) ?></span>
                </a>
                <?php foreach (PRODUCT_GROUPS as $groupKey => $group): ?>
                    <a href="<?= $filterUrl($groupKey, $saleFilter, $catalogSearchTerm) ?>"
                       class="filter-btn <?= $groupFilter === $groupKey ? 'active' : '' ?>">
                        <?= htmlspecialchars($group['name']) ?>
                        <span class="filter-count"><?= $tabCounts[$groupKey] ?? 0 ?></span>
                    </a>
                <?php endforeach; ?>
                <a href="<?= $filterUrl($groupFilter, $saleFilter ? '' : 'SALE', $catalogSearchTerm) ?>"
                   class="filter-btn sale <?= $saleFilter ? 'active' : '' ?>">
                    <i class="fas fa-fire" aria-hidden="true"></i> <?= $saleFilter ? 'Bỏ lọc giảm giá' : 'Đang giảm giá' ?>
                    <span class="filter-count"><?= $saleCount ?></span>
                </a>
            </div>
            <?php if ($groupFilter === 'shoes' && !$saleFilter): ?>
                <div class="filter-buttons shoe-filters">
                    <a href="<?= $filterUrl('shoes', '', $catalogSearchTerm) ?>"
                       class="filter-btn <?= $type_filter === '' ? 'active' : '' ?>">Tất cả giày</a>
                    <?php foreach (SHOE_TYPES as $type => $label): ?>
                        <a href="<?= $filterUrl('shoes', $type, $catalogSearchTerm) ?>"
                           class="filter-btn <?= $type_filter === $type ? 'active' : '' ?>">
                            <?= htmlspecialchars($label) ?>
                            <span class="filter-count"><?= $shoeCounts[$type] ?? 0 ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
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
                    $default_image = "logo_shoop.png";
                    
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
                                <img src="images/<?= rawurlencode($use_image) ?>" alt="<?= htmlspecialchars($row['name']) ?>" class="product-image" loading="lazy">
                            <?php endif; ?>
                        </div>
                    </a>
                    
                    <div class="product-info">
                        <span class="product-type"><?= htmlspecialchars(PRODUCT_GROUPS[$row['product_group']]['name'] ?? 'Sản phẩm') ?></span>
                        <h3 class="product-name"><?= htmlspecialchars($row['name']) ?></h3>
                        
                        <a class="catalog-review-link" href="products_detail.php?id=<?= (int) $row['id'] ?>#reviews">
                            <?php render_product_rating($row['rating_average'], (int) $row['rating_count']); ?>
                            <span class="catalog-review-label">Xem đánh giá <span aria-hidden="true">→</span></span>
                        </a>
                        
                        <div class="product-price">
                            <span class="current-price"><?= $formatted_price ?></span>
                            <?php if($formatted_old_price): ?>
                                <span class="old-price"><?= $formatted_old_price ?></span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="product-actions">
                            <a href="products_detail.php?id=<?= $row['id'] ?>" class="btn-detail">Xem chi tiết</a>
                            <button onclick="addToCart(<?= $row['id'] ?>, <?= htmlspecialchars(json_encode($row['name'], JSON_INVALID_UTF8_SUBSTITUTE)) ?>, <?= $row['price'] ?>)"
                                    class="btn-cart"
                                    title="Thêm vào giỏ hàng">
                                <i class="fas fa-cart-plus"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            
            <?php if ($catalogSearchTerm === ''): ?>
            <!-- Pagination -->
            <div class="pagination">
                <a href="#" class="pagination-btn active">1</a>
                <a href="#" class="pagination-btn">2</a>
                <a href="#" class="pagination-btn">3</a>
                <a href="#" class="pagination-btn">→</a>
            </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="no-products">
                <div class="no-products-icon">
                    <i class="fas fa-box-open"></i>
                </div>
                <h3>Không tìm thấy sản phẩm</h3>
                <p>
                    <?php if ($catalogSearchTerm !== ''): ?>
                        Thử tên mẫu giày hoặc thương hiệu khác.
                    <?php elseif ($groupFilter !== '' || $type_filter !== ''): ?>
                        Hiện chưa có sản phẩm phù hợp với bộ lọc đã chọn.
                    <?php else: ?>
                        Hiện chưa có sản phẩm nào trong cửa hàng.
                    <?php endif; ?>
                </p>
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
            <p style="margin-top: 10px; font-size: 12px; color: var(--site-footer-muted);">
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
