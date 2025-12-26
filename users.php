<?php
session_start();
include "db.php";

// Chỉ admin mới xem được
if (!isset($_SESSION["username"]) || $_SESSION["username"] != "admin") {
    die("Bạn không có quyền truy cập trang này.");
}

// Lấy danh sách người dùng
$sql = "SELECT * FROM users";
$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý User - TD Sport Store</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-blue: #1f5fff;
            --primary-red: #e10600;
            --dark-bg: #0d0d0d;
            --card-bg: #111;
            --text-light: #f0f0f0;
            --text-gray: #aaa;
        }
        
        body {
            background: black;
            color: var(--text-light);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
        }
        
        .admin-container {
            max-width: 1400px;
            margin: 40px auto;
            padding: 0 20px;
        }
        
        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--primary-blue);
        }
        
        .admin-title {
            font-size: 2rem;
            font-weight: 800;
            color: white;
        }
        
        .admin-actions {
            display: flex;
            gap: 15px;
        }
        
        .btn-admin {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: var(--primary-blue);
            color: white;
        }
        
        .btn-primary:hover {
            background: #4f7bff;
            transform: scale(1.05);
        }
        
        .btn-secondary {
            background: #333;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #444;
            transform: scale(1.05);
        }
        
        .users-table {
            width: 100%;
            background: var(--card-bg);
            border-radius: 10px;
            overflow: hidden;
            border: 1px solid #333;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        }
        
        .users-table th {
            background: #222;
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            border-bottom: 2px solid #333;
        }
        
        .users-table td {
            padding: 15px;
            border-bottom: 1px solid #333;
            color: var(--text-gray);
        }
        
        .users-table tr:hover {
            background: rgba(31, 95, 255, 0.1);
        }
        
        .users-table tr:last-child td {
            border-bottom: none;
        }
        
        .admin-badge {
            background: rgba(31, 95, 255, 0.2);
            color: var(--primary-blue);
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: bold;
        }
        
        .action-buttons {
            display: flex;
            gap: 8px;
        }
        
        .btn-action {
            padding: 6px 12px;
            border: none;
            border-radius: 5px;
            font-size: 0.9rem;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .btn-edit {
            background: #28a745;
            color: white;
        }
        
        .btn-edit:hover {
            background: #218838;
            transform: scale(1.05);
        }
        
        .btn-delete {
            background: #dc3545;
            color: white;
        }
        
        .btn-delete:hover {
            background: #c82333;
            transform: scale(1.05);
        }
        
        .no-users {
            text-align: center;
            padding: 40px;
            color: var(--text-gray);
            font-size: 1.1rem;
        }
        
        /* Thêm styles cho trang admin */
        .admin-content-header {
            background: linear-gradient(135deg, rgba(31, 95, 255, 0.1) 0%, rgba(0,0,0,0.8) 100%);
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 30px;
            border: 2px solid var(--primary-blue);
        }
        
        .admin-stats {
            display: flex;
            gap: 20px;
            margin-top: 20px;
        }
        
        .stat-card {
            background: var(--card-bg);
            padding: 15px 20px;
            border-radius: 10px;
            border: 1px solid #333;
            flex: 1;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 800;
            color: var(--primary-blue);
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: var(--text-gray);
            font-size: 0.9rem;
        }
        
        /* Điều chỉnh vị trí container để không bị navbar che */
        .main-content {
            padding-top: 120px; /* Tăng padding-top để tránh bị navbar che */
        }
    </style>
    <!-- Favicon -->


<body>

<!-- HEADER GIỐNG INDEX.PHP -->
<header>
    <div class="header-container">
        <!-- Logo + Menu -->
        <nav class="danhmuc">
            <img class="logo" src="images/logo_shoop.png" alt="TD logo" width="100px">
            <ul class="danhmuc-danhsach">
                <li class="danhmuc-lienket"><a href="index.php"><i class="fas fa-home"></i> Trang chủ</a></li>
                <li class="danhmuc-lienket"><a href="products.php"><i class="fas fa-box"></i> Sản Phẩm</a></li>
            </ul>
        </nav>

        <!-- Nút chức năng -->
        <div class="chucnang">
            <!-- <button class="giohang" onclick="window.location='cart.php'">
                <img src="images/cart.png" alt="" class="icon-cart"> Giỏ hàng
                <span class="cart-count" id="cartCount">0</span>
            </button> -->
            <div class="chucnang">
                <?php if(isset($_SESSION["username"])): ?>
                    <p style="color:white; margin-right:10px;">
                        Xin chào, <strong><?php echo $_SESSION["username"]; ?></strong>
                    </p>
                    <?php if($_SESSION["username"] == "admin"): ?>
                        <!-- Hai nút quản lý riêng biệt -->
                        <button class="dangnhap" onclick="window.location='users.php'">
                            <i class="fas fa-users"></i> Quản lý User
                        </button>
                        <button class="dangnhap" onclick="window.location='mau_giay.php'">
                            <i class="fas fa-robot"></i> Quản lý Models
                        </button>
                    <?php endif; ?>
                    <button class="dangnhap" onclick="window.location='logout.php'">
                        <i class="fas fa-sign-out-alt"></i> Đăng xuất
                    </button>
                <?php else: ?>
                    <button class="dangnhap" onclick="window.location='login.php'">
                        <i class="fas fa-sign-in-alt"></i> Đăng nhập
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</header>

<!-- MAIN CONTENT -->
<div class="main-content">
    <div class="admin-container">
        <!-- Content Header -->
        <div class="admin-content-header">
            <h1 class="admin-title">Quản lý Người dùng</h1>
            <p style="color: var(--text-gray); margin-top: 10px;">Quản lý và theo dõi tất cả người dùng trong hệ thống</p>
            
            <div class="admin-stats">
                <?php
                // Lấy thống kê
                $total_users = mysqli_num_rows($result);
                $admin_count_sql = "SELECT COUNT(*) as count FROM users WHERE userName = 'admin'";
                $admin_result = mysqli_query($conn, $admin_count_sql);
                $admin_count = mysqli_fetch_assoc($admin_result)['count'];
                $user_count = $total_users - $admin_count;
                ?>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $total_users; ?></div>
                    <div class="stat-label">Tổng người dùng</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $admin_count; ?></div>
                    <div class="stat-label">Quản trị viên</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $user_count; ?></div>
                    <div class="stat-label">Người dùng thường</div>
                </div>
            </div>
        </div>
        
        <!-- Header với nút hành động -->
        <div class="admin-header">
            <h2 style="color: white; font-size: 1.5rem;">Danh sách người dùng</h2>
            <div class="admin-actions">
                <a href="add_user.php" class="btn-admin btn-primary">
                    <i class="fas fa-user-plus"></i> Thêm User mới
                </a>
                <a href="index.php" class="btn-admin btn-secondary">
                    <i class="fas fa-home"></i> Về trang chủ
                </a>
            </div>
        </div>
        
        <!-- Users Table -->
        <?php if (mysqli_num_rows($result) > 0): ?>
            <table class="users-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tên đăng nhập</th>
                        <th>Mật khẩu</th>
                        <th>Email</th>
                        <th>Vai trò</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($result)) : ?>
                    <tr>
                        <td><?php echo $row["id"]; ?></td>
                        <td>
                            <strong style="color: white;"><?php echo $row["userName"]; ?></strong>
                            <?php if($row["userName"] == "admin"): ?>
                                <span class="admin-badge">ADMIN</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo substr($row["password"], 0, 10) . '...'; ?></td>
                        <td><?php echo $row["email"]; ?></td>
                        <td>
                            <?php if($row["userName"] == "admin"): ?>
                                <span style="color: #ffc107; font-weight: bold;">Quản trị viên</span>
                            <?php else: ?>
                                <span style="color: #28a745;">Người dùng</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <a href="edit_user.php?id=<?php echo $row['id']; ?>" class="btn-action btn-edit">
                                    <i class="fas fa-edit"></i> Sửa
                                </a>
                                <?php if($row["userName"] != "admin"): ?>
                                <a href="delete_user.php?id=<?php echo $row['id']; ?>" class="btn-action btn-delete" 
                                   onclick="return confirm('Xóa người dùng này?')">
                                    <i class="fas fa-trash"></i> Xóa
                                </a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="no-users">
                <i class="fas fa-users" style="font-size: 4rem; color: #333; margin-bottom: 20px;"></i>
                <h3>Không có người dùng nào</h3>
                <p>Hãy thêm người dùng mới</p>
                <a href="add_user.php" class="btn-admin btn-primary" style="margin-top: 20px;">
                    <i class="fas fa-plus"></i> Thêm User đầu tiên
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- FOOTER -->
<footer class="footer">
    <div class="footer_text">
        <p>TD Sport Store HUMG © 2025 - All Rights Reserved</p>
        <p style="margin-top: 10px; font-size: 12px; color: #888;">
            Địa chỉ: Trường Đại học Mỏ - Địa chất | Hotline:0333312003 | Email: TD-Sport-store@humg.vn
        </p>
    </div>
</footer>

</body>
</html>