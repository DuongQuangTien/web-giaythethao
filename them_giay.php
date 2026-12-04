<?php
session_start();
include "db.php";
require_once __DIR__ . '/product_groups.php';
require_once __DIR__ . '/product_media.php';

// Chỉ admin mới xem được
if (!isset($_SESSION["username"]) || $_SESSION["username"] != "admin") {
    die("Bạn không có quyền truy cập trang này.");
}

// Xử lý form thêm sản phẩm
$message = "";
$success = false;
$selectedProductGroup = 'shoes';
$selectedShoeType = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim((string) filter_input(INPUT_POST, 'name'));
    $price = (string) filter_input(INPUT_POST, 'price');
    $category = trim((string) filter_input(INPUT_POST, 'category'));
    $description = trim((string) filter_input(INPUT_POST, 'description'));
    $selectedProductGroup = (string) ($_POST['product_group'] ?? 'shoes');
    $selectedShoeType = (string) ($_POST['type'] ?? '');
    $type = $selectedProductGroup === 'shoes' && isset(SHOE_TYPES[$selectedShoeType]) ? $selectedShoeType : null;
    if (!isset(PRODUCT_GROUPS[$selectedProductGroup])) {
        $message = 'Vui lòng chọn nhóm sản phẩm hợp lệ.';
    }
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $is_sale = isset($_POST['is_sale']) ? 1 : 0;
    $old_price = filter_input(INPUT_POST, 'old_price') ?: null;
    if ($is_sale && (!is_numeric($old_price) || $old_price <= $price)) {
        $message = 'Giá gốc phải lớn hơn giá bán khi giảm giá.';
    }
    
    $image_name = 'default_product.jpg';
    if ($message === '' && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        try {
            $image_name = save_product_upload($_FILES['image']);
        } catch (RuntimeException $exception) {
            $message = $exception->getMessage();
        }
    }
    
    // Nếu không có lỗi, thêm vào database
    if (empty($message)) {
        $sql = 'INSERT INTO products (name, price, category, image, description, old_price, type, is_featured, is_sale, product_group)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
        
        try {
            $conn->execute_query($sql, [$name, $price, $category, $image_name, $description, $old_price, $type, $is_featured, $is_sale, $selectedProductGroup]);
            $message = "Thêm sản phẩm thành công!";
            $success = true;
        } catch (mysqli_sql_exception $exception) {
            delete_unused_product_upload($conn, $image_name);
            $message = 'Chưa lưu được sản phẩm. Vui lòng thử lại.';
        }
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
    <title>Thêm Sản Phẩm Mới  - TD Sport Store</title>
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
            background: #000;
            color: var(--text-light);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
        }
        
        .admin-container {
            max-width: 1200px;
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
        
        /* Điều chỉnh vị trí container để không bị navbar che */
        .main-content {
            padding-top: 120px;
        }
        
        /* Form styles */
        .add-form-container {
            background: var(--card-bg);
            border-radius: 15px;
            padding: 30px;
            border: 2px solid #333;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-row {
            display: flex;
            gap: 20px;
            margin-bottom: 25px;
        }
        
        .form-col {
            flex: 1;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: white;
        }
        
        .required::after {
            content: " *";
            color: var(--primary-red);
        }
        
        .form-control {
            width: 95%;
            padding: 12px 15px;
            background: #222;
            border: 2px solid #333;
            border-radius: 8px;
            color: white;
            font-size: 1rem;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 3px rgba(31, 95, 255, 0.2);
        }
        
        textarea.form-control {
            min-height: 150px;
            resize: vertical;
        }
        
        .checkbox-group {
            display: flex;
            gap: 20px;
            margin-top: 10px;
        }
        
        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }
        
        .checkbox-label input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
        
        .price-group {
            display: flex;
            gap: 20px;
        }
        
        .price-input {
            flex: 1;
        }
        
        .price-hint {
            font-size: 0.9rem;
            color: var(--text-gray);
            margin-top: 5px;
        }
        
        /* File upload styles */
        .file-upload-container {
            background: #222;
            border: 2px dashed #444;
            border-radius: 8px;
            padding: 30px;
            text-align: center;
            transition: all 0.3s;
            cursor: pointer;
        }
        
        .file-upload-container:hover {
            border-color: var(--primary-blue);
            background: rgba(31, 95, 255, 0.1);
        }
        
        .file-upload-icon {
            font-size: 3rem;
            color: var(--primary-blue);
            margin-bottom: 15px;
        }
        
        .file-upload-text {
            margin-bottom: 10px;
            color: white;
        }
        
        .file-upload-hint {
            color: var(--text-gray);
            font-size: 0.9rem;
            margin-bottom: 15px;
        }
        
        .file-input {
            display: none;
        }
        
        .file-selected {
            margin-top: 15px;
            padding: 10px;
            background: #333;
            border-radius: 5px;
            text-align: left;
        }
        
        .file-selected-name {
            color: var(--primary-blue);
            font-weight: bold;
            word-break: break-all;
        }
        
        .file-preview {
            margin-top: 20px;
            max-width: 300px;
            margin: 20px auto 0;
        }
        
        .preview-image {
            max-width: 100%;
            max-height: 200px;
            border-radius: 8px;
            border: 2px solid #444;
            display: none;
        }
        
        /* Message styles */
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            font-weight: bold;
        }
        
        .alert-success {
            background: rgba(40, 167, 69, 0.2);
            border: 2px solid #28a745;
            color: #28a745;
        }
        
        .alert-error {
            background: rgba(220, 53, 69, 0.2);
            border: 2px solid #dc3545;
            color: #dc3545;
        }
        
        /* Form buttons */
        .form-buttons {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid #333;
        }
        
        .btn-submit {
            background: var(--primary-blue);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            font-weight: bold;
            font-size: 1rem;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }
        
        .btn-submit:hover {
            background: #4f7bff;
            transform: translateY(-2px);
        }
        
        .btn-reset {
            background: #666;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            font-weight: bold;
            font-size: 1rem;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }
        
        .btn-reset:hover {
            background: #777;
            transform: translateY(-2px);
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .form-row {
                flex-direction: column;
                gap: 0;
            }
            
            .form-col {
                margin-bottom: 20px;
            }
            
            .price-group {
                flex-direction: column;
                gap: 15px;
            }
            
            .checkbox-group {
                flex-direction: column;
                gap: 10px;
            }
        }
    </style>
    <!-- Favicon -->
</head>
<body class="site-layout site-admin-page">

<?php require __DIR__ . '/site_header.php'; ?>

<!-- MAIN CONTENT -->
<div class="main-content">
    <div class="admin-container">
        <!-- Content Header -->
        <div class="admin-header">
            <h1 class="admin-title">Thêm Sản phẩm Mới</h1>
            <div class="admin-actions">
                <a href="mau_giay.php" class="btn-admin btn-secondary">
                    <i class="fas fa-arrow-left"></i> Quay lại
                </a>
                <a href="index.php" class="btn-admin btn-secondary">
                    <i class="fas fa-home"></i> Về trang chủ
                </a>
            </div>
        </div>
        
        <?php if (!empty($message)): ?>
            <div class="alert <?php echo $success ? 'alert-success' : 'alert-error'; ?>">
                <?php echo $message; ?>
                <?php if ($success): ?>
                    <br><a href="mau_giay.php" style="color: #28a745; text-decoration: underline;">Xem danh sách sản phẩm</a> | 
                    <a href="them_giay.php" style="color: #28a745; text-decoration: underline;">Thêm sản phẩm khác</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <!-- Add Form -->
        <div class="add-form-container">
            <form method="POST" action="" enctype="multipart/form-data" id="addModelForm">
                <div class="form-row">
                    <div class="form-col">
                        <!-- Thông tin cơ bản -->
                        <div class="form-group">
                            <label for="name" class="required">Tên Sản Phẩm</label>
                            <input type="text" id="name" name="name" class="form-control" required 
                                   placeholder="VD: Kamito TA11....">
                        </div>
                        
                        <div class="form-group">
                            <label for="category" class="required">Thương hiệu hoặc phân loại</label>
                            <input type="text" id="category" name="category" class="form-control" required 
                                   placeholder="Ví dụ: Mizuno, áo tập, bóng đá">
                        </div>
                        
                        <?php require __DIR__ . '/product_group_fields.php'; ?>
                    </div>
                    
                    <div class="form-col">
                        <!-- Giá cả -->
                        <div class="form-group">
                            <label for="price" class="required">Giá bán (VNĐ)</label>
                            <input type="number" id="price" name="price" class="form-control" 
                                   min="0" step="1000" required placeholder="350000">
                        </div>
                        
                        <div class="form-group">
                            <label for="old_price">Giá gốc (VNĐ)</label>
                            <div class="price-group">
                                <div class="price-input">
                                    <input type="number" id="old_price" name="old_price" class="form-control" 
                                        min="0" step="1000" placeholder="520000">
                                    <div class="price-hint">Để trống nếu không có giảm giá</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Trạng thái</label>
                            <div class="checkbox-group">
                                <label class="checkbox-label">
                                    <input type="checkbox" id="is_featured" name="is_featured" value="1">
                                    <span>Sản phẩm nổi bật</span>
                                </label>
                                <label class="checkbox-label">
                                    <input type="checkbox" id="is_sale" name="is_sale" value="1">
                                    <span>Đang giảm giá</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Mô tả -->
                <div class="form-group">
                    <label for="description" class="required">Mô tả sản phẩm</label>
                    <textarea id="description" name="description" class="form-control" required 
                            placeholder="Mô tả chi tiết về sản phẩm..."></textarea>
                </div>
                
                <!-- Upload ảnh -->
                <div class="form-group">
                    <label for="image" class="required">Hình ảnh sản phẩm</label>
                    <div class="file-upload-container" onclick="document.getElementById('image').click()">
                        <div class="file-upload-icon">
                            <i class="fas fa-cloud-upload-alt"></i>
                        </div>
                        <div class="file-upload-text">
                            <strong>Click để chọn ảnh</strong>
                        </div>
                        <div class="file-upload-hint">
                            Chấp nhận: JPEG, JPG, PNG, GIF, WEBP (Tối đa 5MB)
                        </div>
                        <input type="file" id="image" name="image" class="file-input" accept="image/*">
                        
                        <div id="fileSelected" class="file-selected" style="display: none;">
                            <div>Đã chọn: <span class="file-selected-name" id="fileName"></span></div>
                        </div>
                        
                        <div class="file-preview">
                            <img id="previewImage" class="preview-image" src="" alt="Preview">
                        </div>
                    </div>
                </div>
                
                <!-- Form buttons -->
                <div class="form-buttons">
                    <button type="reset" class="btn-reset" onclick="resetForm()">
                        <i class="fas fa-redo"></i> Xóa form
                    </button>
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-plus"></i> Thêm Sản Phẩm 
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- FOOTER -->
<footer class="footer">
    <div class="footer_text">
        <p>TD Sport Store HUMG © 2025 - All Rights Reserved</p>
        <p style="margin-top: 10px; font-size: 12px; color: var(--site-footer-muted);">
            Địa chỉ: Trường Đại học Mỏ - Địa chất | Hotline: 0333312003 | Email: TD-sport-tore@humg.vn
        </p>
    </div>
</footer>

<script>
    // Xử lý hiển thị file đã chọn và preview ảnh
    document.getElementById('image').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            // Hiển thị tên file
            document.getElementById('fileName').textContent = file.name;
            document.getElementById('fileSelected').style.display = 'block';
            
            // Hiển thị preview ảnh
            const reader = new FileReader();
            reader.onload = function(e) {
                const preview = document.getElementById('previewImage');
                preview.src = e.target.result;
                preview.style.display = 'block';
            }
            reader.readAsDataURL(file);
            
            // Tự động check "Đang giảm giá" nếu có giá gốc
            if (document.getElementById('old_price').value) {
                document.getElementById('is_sale').checked = true;
            }
        }
    });
    
    // Tự động check "Đang giảm giá" khi nhập giá gốc
    document.getElementById('old_price').addEventListener('input', function() {
        if (this.value) {
            document.getElementById('is_sale').checked = true;
        } else {
            document.getElementById('is_sale').checked = false;
        }
    });
    
    // Tự động bỏ check "Đang giảm giá" nếu bỏ giá gốc
    document.getElementById('is_sale').addEventListener('change', function() {
        if (!this.checked) {
            document.getElementById('old_price').value = '';
        }
    });
    
    // Reset form
    function resetForm() {
        document.getElementById('addModelForm').reset();
        document.getElementById('fileSelected').style.display = 'none';
        document.getElementById('previewImage').style.display = 'none';
        document.getElementById('previewImage').src = '';
    }
    
    // Validation before submit
    document.getElementById('addModelForm').addEventListener('submit', function(e) {
        const price = parseFloat(document.getElementById('price').value);
        const oldPrice = document.getElementById('old_price').value ? parseFloat(document.getElementById('old_price').value) : null;
        
        // Kiểm tra giá sale phải nhỏ hơn giá gốc
        if (oldPrice && price >= oldPrice) {
            e.preventDefault();
            alert('Giá bán phải nhỏ hơn giá gốc khi có giảm giá!');
            return false;
        }
        
        // Kiểm tra file ảnh có được chọn không
        const fileInput = document.getElementById('image');
        if (fileInput.files.length === 0) {
            if (!confirm('Bạn chưa chọn ảnh sản phẩm. Sẽ sử dụng ảnh mặc định. Tiếp tục?')) {
                e.preventDefault();
                return false;
            }
        } else {
            // Kiểm tra kích thước file (5MB)
            const file = fileInput.files[0];
            if (file.size > 5 * 1024 * 1024) {
                e.preventDefault();
                alert('File ảnh quá lớn! Vui lòng chọn file nhỏ hơn 5MB.');
                return false;
            }
        }
        
        return true;
    });
</script>

</body>
</html>
