<?php
session_start();
include "db.php";

// Chỉ tài khoản admin mới có quyền truy cập
if (!isset($_SESSION["username"]) || $_SESSION["username"] != "admin") {
    die("<div style='text-align:center; margin-top:50px; font-family:sans-serif;'>
            <h2 style='color:red;'>Truy cập bị từ chối!</h2>
            <p>Bạn không có quyền truy cập trang này.</p>
            <a href='login.php'>Đăng nhập quản trị viên</a>
         </div>");
}

$error = "";
$success = "";

// Xử lý khi nhấn nút Thêm người dùng
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST["username"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = trim($_POST["password"] ?? "");
    $confirm_password = trim($_POST["confirm_password"] ?? "");

    // 1. Kiểm tra để trống
    if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = "Vui lòng nhập đầy đủ tất cả các trường thông tin!";
    } 
    // 2. Kiểm tra định dạng email
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Địa chỉ email không đúng định dạng!";
    }
    // 3. Kiểm tra mật khẩu khớp
    elseif ($password !== $confirm_password) {
        $error = "Mật khẩu xác nhận không khớp!";
    }
    // 4. Độ dài mật khẩu
    elseif (strlen($password) < 6) {
        $error = "Mật khẩu phải chứa ít nhất 6 ký tự!";
    }
    else {
        // 5. Kiểm tra tài khoản hoặc email đã tồn tại hay chưa
        $check_sql = "SELECT id, userName, email FROM users WHERE userName = ? OR email = ?";
        $stmt_check = mysqli_prepare($conn, $check_sql);
        mysqli_stmt_bind_param($stmt_check, "ss", $username, $email);
        mysqli_stmt_execute($stmt_check);
        $result_check = mysqli_stmt_get_result($stmt_check);

        if ($user_exist = mysqli_fetch_assoc($result_check)) {
            if (strcasecmp($user_exist['userName'], $username) === 0) {
                $error = "Tên đăng nhập '<strong>" . htmlspecialchars($username) . "</strong>' đã tồn tại!";
            } else {
                $error = "Email '<strong>" . htmlspecialchars($email) . "</strong>' đã được sử dụng!";
            }
        } else {
            // 6. Thêm tài khoản mới vào cơ sở dữ liệu
            $insert_sql = "INSERT INTO users (userName, password, email) VALUES (?, ?, ?)";
            $stmt_insert = mysqli_prepare($conn, $insert_sql);
            mysqli_stmt_bind_param($stmt_insert, "sss", $username, $password, $email);

            if (mysqli_stmt_execute($stmt_insert)) {
                $success = "Thêm người dùng mới thành công!";
                // Xóa dữ liệu form để tránh submit lại
                $username = "";
                $email = "";
            } else {
                $error = "Có lỗi xảy ra khi thêm người dùng: " . mysqli_error($conn);
            }
            mysqli_stmt_close($stmt_insert);
        }
        mysqli_stmt_close($stmt_check);
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="site-header.css">
    <link rel="stylesheet" href="site-theme.css">
    <title>Thêm Người Dùng Mới - TD Sport Store</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-blue: #f40920ff;
            --primary-red: #e10600;
            --dark-bg: #0d0d0d;
            --card-bg: #141414;
            --text-light: #f0f0f0;
            --text-gray: #aaa;
            --input-bg: #222;
            --border-color: #333;
        }
        
        body {
            background: #000;
            color: var(--text-light);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
        }

        /* ===== HEADER STYLES ===== */
        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 20px;
            background: rgba(49, 176, 117, 0.9);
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
            transition: color 0.3s;
        }

        .danhmuc-lienket a:hover {
            color: #ffe600;
        }

        .chucnang {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .dangnhap {
            background: #fff;
            color: #333;
            border: none;
            padding: 8px 15px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.3s;
        }

        .dangnhap:hover {
            background: #e0e0e0;
            transform: scale(1.03);
        }

        /* ===== FORM CONTAINER ===== */
        .admin-container {
            max-width: 900px;
            width: 100%;
            box-sizing: border-box;
            margin: 40px auto;
            padding: 0 20px;
        }
        
        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--primary-blue);
            gap: 20px;
            flex-wrap: wrap;
        }
        
        .admin-title {
            font-size: 1.8rem;
            font-weight: 800;
            color: white;
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 0;
        }

        .admin-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .btn-admin {
            padding: 10px 18px;
            border: none;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            white-space: nowrap;
            transition: all 0.3s;
        }

        .btn-secondary {
            background: #333;
            color: white;
        }

        .btn-secondary:hover {
            background: #444;
            transform: scale(1.05);
        }

        .card-form {
            background: var(--card-bg);
            border-radius: 12px;
            padding: 35px 30px;
            border: 1px solid var(--border-color);
            box-shadow: 0 10px 30px rgba(0,0,0,0.6);
            box-sizing: border-box;
        }

        .form-group {
            margin-bottom: 22px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #ddd;
            font-size: 0.95rem;
        }

        .form-label span.req {
            color: var(--primary-red);
        }

        .input-group {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon {
            position: absolute;
            left: 15px;
            color: var(--text-gray);
            font-size: 1.1rem;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px 12px 45px;
            background: var(--input-bg);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            color: white;
            font-size: 1rem;
            box-sizing: border-box;
            transition: border-color 0.3s, box-shadow 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-blue);
            box-shadow: 0 0 8px rgba(244, 9, 32, 0.4);
        }

        .toggle-password {
            position: absolute;
            right: 15px;
            cursor: pointer;
            color: var(--text-gray);
            user-select: none;
        }

        .toggle-password:hover {
            color: white;
        }

        /* Thông báo */
        .alert {
            padding: 14px 18px;
            border-radius: 8px;
            margin-bottom: 25px;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-error {
            background: rgba(225, 6, 0, 0.2);
            border: 1px solid #e10600;
            color: #ff8080;
        }

        .alert-success {
            background: rgba(40, 167, 69, 0.2);
            border: 1px solid #28a745;
            color: #6cf58a;
        }

        .alert-actions {
            margin-top: 10px;
            display: flex;
            gap: 15px;
        }

        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }

        .btn-submit {
            flex: 1;
            padding: 13px;
            background: linear-gradient(135deg, #e10600 0%, #a80000 100%);
            border: none;
            border-radius: 8px;
            color: white;
            font-size: 1.05rem;
            font-weight: bold;
            cursor: pointer;
            display: inline-flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            transition: all 0.3s;
        }

        .btn-submit:hover {
            background: linear-gradient(135deg, #ff1a1a 0%, #c40000 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(225, 6, 0, 0.4);
        }

        .footer {
            margin-top: 60px;
            background: #111;
            padding: 20px;
            text-align: center;
            border-top: 1px solid #222;
        }
    </style>
</head>
<body class="site-layout site-admin-page">

<?php require __DIR__ . '/site_header.php'; ?>

<div class="admin-container">
    <div class="admin-header">
        <h1 class="admin-title">
            <i class="fas fa-user-plus" style="color: var(--primary-blue);"></i> Thêm Người Dùng Mới
        </h1>
        <div class="admin-actions">
            <a href="users.php" class="btn-admin btn-secondary">
                <i class="fas fa-arrow-left"></i> Quay lại danh sách
            </a>
        </div>
    </div>

    <div class="card-form">
        <?php if(!empty($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle" style="font-size: 1.3rem;"></i>
                <div><?php echo $error; ?></div>
            </div>
        <?php endif; ?>

        <?php if(!empty($success)): ?>
            <div class="alert alert-success" style="flex-direction: column; align-items: flex-start;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-check-circle" style="font-size: 1.3rem;"></i>
                    <strong><?php echo $success; ?></strong>
                </div>
                <div class="alert-actions" style="margin-top: 12px;">
                    <a href="users.php" class="btn-admin btn-secondary" style="font-size: 0.85rem; padding: 6px 12px;">
                        <i class="fas fa-list"></i> Xem danh sách người dùng
                    </a>
                </div>
            </div>
        <?php endif; ?>

        <form method="POST" action="themuser.php" autocomplete="off">
            <!-- Tên đăng nhập -->
            <div class="form-group">
                <label class="form-label" for="username">Tên đăng nhập <span class="req">*</span></label>
                <div class="input-group">
                    <i class="fas fa-user input-icon"></i>
                    <input type="text" id="username" name="username" class="form-control" 
                           placeholder="Nhập tên đăng nhập (ví dụ: nguyenvan_a)" 
                           value="<?php echo htmlspecialchars($username ?? ''); ?>" required>
                </div>
            </div>

            <!-- Email -->
            <div class="form-group">
                <label class="form-label" for="email">Địa chỉ Email <span class="req">*</span></label>
                <div class="input-group">
                    <i class="fas fa-envelope input-icon"></i>
                    <input type="email" id="email" name="email" class="form-control" 
                           placeholder="Nhập email (ví dụ: user@gmail.com)" 
                           value="<?php echo htmlspecialchars($email ?? ''); ?>" required>
                </div>
            </div>

            <!-- Mật khẩu -->
            <div class="form-group">
                <label class="form-label" for="password">Mật khẩu <span class="req">*</span></label>
                <div class="input-group">
                    <i class="fas fa-lock input-icon"></i>
                    <input type="password" id="password" name="password" class="form-control" 
                           placeholder="Nhập mật khẩu (tối thiểu 6 ký tự)" required>
                    <i class="fas fa-eye toggle-password" onclick="togglePasswordVisibility('password', this)"></i>
                </div>
            </div>

            <!-- Xác nhận mật khẩu -->
            <div class="form-group">
                <label class="form-label" for="confirm_password">Xác nhận mật khẩu <span class="req">*</span></label>
                <div class="input-group">
                    <i class="fas fa-lock input-icon"></i>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" 
                           placeholder="Nhập lại mật khẩu để xác nhận" required>
                    <i class="fas fa-eye toggle-password" onclick="togglePasswordVisibility('confirm_password', this)"></i>
                </div>
            </div>

            <!-- Nút thao tác -->
            <div class="form-actions">
                <button type="submit" class="btn-submit">
                    <i class="fas fa-save"></i> Xác nhận thêm người dùng
                </button>
            </div>
        </form>
    </div>
</div>

<footer class="footer">
    <div class="footer_text">
        <p>TD Sport Store HUMG © 2025 - All Rights Reserved</p>
        <p style="margin-top: 10px; font-size: 12px; color: var(--site-footer-muted);">
            Địa chỉ: Trường Đại học Mỏ - Địa chất | Hotline: 0333312003 | Email: TD-Sport-store@humg.vn
        </p>
    </div>
</footer>

<script>
function togglePasswordVisibility(inputId, icon) {
    const input = document.getElementById(inputId);
    if (input.type === "password") {
        input.type = "text";
        icon.classList.remove("fa-eye");
        icon.classList.add("fa-eye-slash");
    } else {
        input.type = "password";
        icon.classList.remove("fa-eye-slash");
        icon.classList.add("fa-eye");
    }
}
</script>

</body>
</html>