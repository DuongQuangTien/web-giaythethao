<?php
// Test đơn giản để kiểm tra link
echo "<h1>Test Links</h1>";
echo "<a href='products_detail.php?id=1'>Test sản phẩm ID 1</a><br>";
echo "<a href='products_detail.php?id=2'>Test sản phẩm ID 2</a><br>";
echo "<a href='products_detail.php?id=3'>Test sản phẩm ID 3</a>";

// Test kiểm tra file tồn tại
echo "<h2>Kiểm tra file</h2>";
if (file_exists('products_detail.php')) {
    echo "products_detail.php tồn tại<br>";
} else {
    echo "products_detail.php KHÔNG tồn tại<br>";
}

if (file_exists('images/RX-78-2 Gundam.avif')) {
    echo "Ảnh RX-78-2 tồn tại<br>";
} else {
    echo "Ảnh RX-78-2 KHÔNG tồn tại<br>";
}
 ?>