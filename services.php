<?php session_start(); ?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dịch vụ - TD Sport Store</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="site-header.css">
    <link rel="stylesheet" href="site-theme.css">
    <link rel="stylesheet" href="services.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="site-layout services-layout">
    <?php require __DIR__ . '/site_header.php'; ?>
    <main class="services-page">
        <section class="services-hero">
            <h1>Dịch vụ cửa hàng</h1>
            <p>Thông tin giao hàng, đổi trả và hỗ trợ khi mua sắm tại TD Sport Store.</p>
        </section>

        <nav class="services-index" aria-label="Các mục dịch vụ">
            <a href="#van-chuyen">Vận chuyển</a>
            <a href="#doi-tra">Đổi trả</a>
            <a href="#thanh-toan">Thanh toán</a>
            <a href="#ho-tro">Hỗ trợ</a>
            <a href="#cau-hoi-thuong-gap">Câu hỏi thường gặp</a>
        </nav>

        <div class="services-grid">
            <section class="service-card" id="van-chuyen">
                <span class="service-icon"><i class="fas fa-truck-fast" aria-hidden="true"></i></span>
                <h2>Vận chuyển</h2>
                <h3>Miễn phí giao hàng nội thành Hà Nội</h3>
                <p>Áp dụng cho đơn hàng từ <strong>500.000 ₫</strong>.</p>
                <h3>Phí giao hàng và thời gian nhận</h3>
                <p>Gửi địa chỉ nhận hàng để cửa hàng xác nhận phí vận chuyển và thời gian giao dự kiến.</p>
                <a class="service-link" href="contact.php#contact-form">Hỏi về giao hàng <span aria-hidden="true">→</span></a>
            </section>

            <section class="service-card" id="doi-tra">
                <span class="service-icon"><i class="fas fa-right-left" aria-hidden="true"></i></span>
                <h2>Đổi trả sản phẩm</h2>
                <h3>Hỗ trợ đổi trả trong 7 ngày</h3>
                <p>Áp dụng khi sản phẩm có lỗi từ nhà sản xuất.</p>
                <h3>Cách gửi yêu cầu</h3>
                <p>Gửi mã đơn hàng, tên sản phẩm và mô tả lỗi qua trang Liên hệ. Cửa hàng sẽ hướng dẫn các bước tiếp theo.</p>
                <a class="service-link" href="contact.php#contact-form">Gửi yêu cầu đổi trả <span aria-hidden="true">→</span></a>
            </section>

            <section class="service-card service-card-wide" id="thanh-toan">
                <span class="service-icon"><i class="fas fa-credit-card" aria-hidden="true"></i></span>
                <div>
                    <h2>Thanh toán</h2>
                    <p>Trong giỏ hàng, bấm Thanh toán ngay và chọn phương thức bạn muốn. Bạn sẽ được chuyển đến trang đặt hàng hoặc form Liên hệ để cửa hàng hướng dẫn thanh toán.</p>
                </div>
                <a class="service-button" href="gio_hang.php">Xem giỏ hàng</a>
            </section>

            <section class="service-card service-support" id="ho-tro">
                <span class="service-icon"><i class="fas fa-headset" aria-hidden="true"></i></span>
                <h2>Hỗ trợ khách hàng</h2>
                <p>Cửa hàng hỗ trợ chọn sản phẩm, kiểm tra đơn hàng và tiếp nhận yêu cầu đổi trả.</p>
                <dl>
                    <dt>Hotline</dt>
                    <dd><a href="tel:0333312003">0333 312 003</a></dd>
                    <dt>Email</dt>
                    <dd><a href="mailto:TD-Sport-Store@humg.vn">TD-Sport-Store@humg.vn</a></dd>
                </dl>
                <a class="service-button" href="contact.php">Liên hệ cửa hàng</a>
            </section>

            <section class="service-card service-faq" id="cau-hoi-thuong-gap">
                <h2>Câu hỏi thường gặp</h2>
                <details>
                    <summary>Khi nào đơn hàng được miễn phí vận chuyển?</summary>
                    <p>Đơn từ 500.000 ₫ giao trong nội thành Hà Nội được miễn phí vận chuyển.</p>
                </details>
                <details>
                    <summary>Làm sao để hỏi tình trạng đơn hàng?</summary>
                    <p>Gọi hotline hoặc gửi tin nhắn qua trang Liên hệ, kèm mã đơn hàng nếu bạn có.</p>
                </details>
                <details>
                    <summary>Sản phẩm bị lỗi thì cần làm gì?</summary>
                    <p>Gửi yêu cầu trong vòng 7 ngày, kèm tên sản phẩm, thông tin đơn hàng và mô tả lỗi.</p>
                </details>
                <details>
                    <summary>Tôi có thể hỏi về kích cỡ trước khi mua không?</summary>
                    <p>Có. Bạn có thể gửi tên mẫu giày hoặc quần áo để cửa hàng tư vấn kích cỡ.</p>
                </details>
            </section>
        </div>
    </main>
    <?php require __DIR__ . '/site_footer.php'; ?>
</body>
</html>
