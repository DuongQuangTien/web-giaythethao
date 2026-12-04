<?php
function save_product_upload(array $upload): string
{
    if ($upload['error'] !== UPLOAD_ERR_OK || $upload['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('Ảnh tải lên phải có dung lượng tối đa 5 MB.');
    }

    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    $mime = @getimagesize($upload['tmp_name'])['mime'] ?? '';
    if (!isset($extensions[$mime])) {
        throw new RuntimeException('Vui lòng chọn ảnh JPEG, PNG, GIF hoặc WebP.');
    }

    $image = uniqid() . '_' . time() . '.' . $extensions[$mime];
    if (!move_uploaded_file($upload['tmp_name'], __DIR__ . '/images/' . $image)) {
        throw new RuntimeException('Không lưu được ảnh tải lên. Vui lòng thử lại.');
    }
    return $image;
}

function delete_unused_product_upload(mysqli $conn, ?string $image): void
{
    if (!$image || !preg_match('/\A[a-f0-9]{13}_\d+\.(?:jpe?g|png|gif|webp)\z/i', $image)) {
        return;
    }

    $file = __DIR__ . '/images/' . $image;
    if (is_file($file) && !$conn->execute_query('SELECT 1 FROM products WHERE image = ? LIMIT 1', [$image])->num_rows) {
        unlink($file);
    }
}
