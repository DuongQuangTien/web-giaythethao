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
    <link rel="stylesheet" href="site-header.css">
    <link rel="stylesheet" href="site-theme.css">
    <title>Quản lý User - TD Sport Store</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-blue: #f40920ff;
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
            background: var(--primary-blue); /* Đã sửa lỗi chính tả ở đây */
            color: white;
        }
        
        .btn-primary:hover {
            background: #5bf465ff;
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
        
        .main-content {
            padding-top: 120px;
        }
    </style>
</head>
<body class="site-layout site-admin-page">

<?php require __DIR__ . '/site_header.php'; ?>

<div class="main-content">
    <div class="admin-container">
        <div class="admin-content-header">
            <h1 class="admin-title">Quản lý Người dùng</h1>
            <p style="color: var(--text-gray); margin-top: 10px;">Quản lý và theo dõi tất cả người dùng trong hệ thống</p>
            
            <div class="admin-stats">
                <?php
                // Lấy thống kê
                $total_users = mysqli_num_rows($result);
                // Lưu ý: Hãy đảm bảo cột trong DB là userName hay username nhé!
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
        
        <div class="admin-header">
            <h2 style="color: var(--site-ink); font-size: 1.5rem;">Danh sách người dùng</h2>
            <div class="admin-actions">
                <a href="themuser.php" class="btn-admin btn-primary">
                    <i class="fas fa-user-plus"></i> Thêm User mới
                </a>
                <a href="index.php" class="btn-admin btn-secondary">
                    <i class="fas fa-home"></i> Về trang chủ
                </a>
            </div>
        </div>
        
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
                            <strong style="color: var(--site-ink);"><?php echo htmlspecialchars($row["userName"]); ?></strong>
                            <?php if($row["userName"] == "admin"): ?>
                                <span class="admin-badge">ADMIN</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars(substr($row["password"], 0, 10)) . '...'; ?></td>
                        <td><?php echo htmlspecialchars($row["email"]); ?></td>
                        <td>
                            <?php if($row["userName"] == "admin"): ?>
                                <span style="color: #71470e; font-weight: bold;">Quản trị viên</span>
                            <?php else: ?>
                                <span style="color: var(--site-success);">Người dùng</span>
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
                <a href="themuser.php" class="btn-admin btn-primary" style="margin-top: 20px;">
                    <i class="fas fa-plus"></i> Thêm User đầu tiên
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<footer class="footer">
    <div class="footer_text">
        <p>TD Sport Store HUMG © 2025 - All Rights Reserved</p>
        <p style="margin-top: 10px; font-size: 12px; color: var(--site-footer-muted);">
            Địa chỉ: Trường Đại học Mỏ - Địa chất | Hotline:0333312003 | Email: TD-Sport-store@humg.vn
        </p>
    </div>
</footer>

</body>
</html>