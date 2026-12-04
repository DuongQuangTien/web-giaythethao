<?php
session_start();
header('Cache-Control: no-store');
require __DIR__ . '/db.php';
require_once __DIR__ . '/payment_gateway.php';

$conn->set_charset('utf8mb4');
$userId = shop_customer_id($conn);
if (!$userId) {
    header('Location: login.php');
    exit;
}

$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$method = (string) filter_input($isPost ? INPUT_POST : INPUT_GET, 'payment');
$config = payment_config();
$enabled = isset(PAYMENT_METHODS[$method]) && payment_available($method, $config);
$isTest = $method === 'wallet' && !$config['momo_live'];
$recipient = ['name' => '', 'phone' => '', 'address' => ''];
$errors = [];

if ($isPost) {
    foreach (array_keys($recipient) as $field) {
        $recipient[$field] = trim((string) filter_input(INPUT_POST, $field));
    }
    $token = (string) filter_input(INPUT_POST, 'checkout_token');
    if (preg_match('/\A[a-f0-9]{64}\z/', $token)) {
        $existing = $conn->execute_query(
            'SELECT id FROM shop_orders WHERE user_id = ? AND request_token = ?',
            [$userId, $token]
        )->fetch_column();
        if ($existing) {
            header('Location: orders.php?id=' . (int) $existing, true, 303);
            exit;
        }
    }

    $quote = $_SESSION['shop_checkout'] ?? [];
    if (!isset($quote['token']) || !hash_equals($quote['token'], $token)
        || $quote['user_id'] !== $userId || $quote['method'] !== $method) {
        http_response_code(403);
        $errors[] = 'Phiên đặt hàng đã hết hạn. Hãy kiểm tra lại giỏ hàng.';
    } elseif (!$enabled) {
        $errors[] = 'Phương thức này chưa được cửa hàng kích hoạt.';
    } else {
        if (!preg_match('/\A.{2,100}\z/u', $recipient['name'])) {
            $errors[] = 'Vui lòng nhập tên người nhận từ 2 đến 100 ký tự.';
        }
        $digits = preg_replace('/\D/', '', $recipient['phone']);
        if (!preg_match('/\A\+?[0-9][0-9 .()-]{6,23}\z/', $recipient['phone']) || strlen($digits) < 8 || strlen($digits) > 15) {
            $errors[] = 'Vui lòng nhập số điện thoại nhận hàng hợp lệ.';
        }
        if (!preg_match('/\A.{8,500}\z/us', $recipient['address'])) {
            $errors[] = 'Vui lòng nhập địa chỉ giao hàng từ 8 đến 500 ký tự.';
        }
    }

    if (!$errors) {
        try {
            $orderId = shop_create_order($conn, $userId, $token, $recipient, $method, $quote['cart'], $isTest);
            unset($_SESSION['shop_checkout']);
            session_write_close();
            if ($method !== 'cod') {
                $order = $conn->execute_query('SELECT * FROM shop_orders WHERE id = ?', [$orderId])->fetch_assoc();
                try {
                    $url = gateway_create_link($conn, $order, $config);
                    if ($url !== null) {
                        header('Location: ' . $url, true, 303);
                        exit;
                    }
                } catch (Throwable $exception) {
                    error_log('Could not create payment link for shop order ' . $orderId);
                }
            }
            header('Location: orders.php?id=' . $orderId, true, 303);
            exit;
        } catch (DomainException $exception) {
            $errors[] = $exception->getMessage();
        } catch (mysqli_sql_exception $exception) {
            error_log('Checkout database error: ' . $exception->getCode());
            $errors[] = 'Chưa thể lưu đơn hàng. Vui lòng thử lại.';
        }
    }
}

$items = shop_checkout_items($conn, $userId);
$total = shop_checkout_subtotal($items);
if ($enabled && $items) {
    $_SESSION['shop_checkout'] = [
        'token' => bin2hex(random_bytes(32)),
        'user_id' => $userId,
        'method' => $method,
        'cart' => hash('sha256', serialize($items)),
    ];
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đặt hàng - TD Sport Store</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="site-header.css">
    <link rel="stylesheet" href="site-theme.css">
    <link rel="stylesheet" href="checkout.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="site-layout checkout-layout">
    <?php require __DIR__ . '/site_header.php'; ?>
    <main class="checkout-page">
        <a class="checkout-text-link" href="gio_hang.php">← Quay lại giỏ hàng</a>
        <h1>Đặt hàng</h1>

        <?php if ($errors): ?>
            <ul class="checkout-error" role="alert">
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php if (!$items || !$enabled): ?>
            <div class="checkout-card">
                <p><?= !$items ? 'Giỏ hàng của bạn đang trống.' : 'Phương thức này chưa được cửa hàng kích hoạt. Vui lòng chọn lại trong giỏ hàng.' ?></p>
            </div>
        <?php else: ?>
            <div class="checkout-grid">
                <section class="checkout-card" aria-labelledby="shipping-title">
                    <h2 id="shipping-title">Thông tin giao hàng</h2>
                    <form class="checkout-form" method="post" action="checkout.php">
                        <input type="hidden" name="checkout_token" value="<?= htmlspecialchars($_SESSION['shop_checkout']['token']) ?>">
                        <input type="hidden" name="payment" value="<?= htmlspecialchars($method) ?>">
                        <label>
                            Tên người nhận
                            <input name="name" autocomplete="name" required minlength="2" maxlength="100"
                                   value="<?= htmlspecialchars($recipient['name']) ?>">
                        </label>
                        <label>
                            Số điện thoại
                            <input name="phone" type="tel" autocomplete="tel" required maxlength="25"
                                   value="<?= htmlspecialchars($recipient['phone']) ?>">
                        </label>
                        <label>
                            Địa chỉ giao hàng
                            <textarea name="address" autocomplete="street-address" rows="3" required minlength="8"
                                      maxlength="500"><?= htmlspecialchars($recipient['address']) ?></textarea>
                        </label>
                        <button type="submit" class="checkout-button">
                            <?= $method === 'cod' ? 'Đặt hàng COD' : 'Đặt hàng và mở trang thanh toán' ?>
                        </button>
                    </form>
                </section>

                <aside class="checkout-card checkout-summary">
                    <h2>Tóm tắt đơn hàng</h2>
                    <ul class="checkout-items">
                        <?php foreach ($items as $item): ?>
                            <li>
                                <span><?= htmlspecialchars($item['name']) ?> × <?= (int) $item['quantity'] ?></span>
                                <strong><?= number_format($item['price'] * $item['quantity'], 0, ',', '.') ?> ₫</strong>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <p><strong>Phương thức</strong> <?= htmlspecialchars(PAYMENT_METHODS[$method][0]) ?></p>
                    <?php if ($isTest): ?>
                        <p class="checkout-note">MoMo đang chạy ở chế độ thử nghiệm.</p>
                    <?php endif; ?>
                    <p>Phí giao hàng <strong>0 ₫</strong></p>
                    <p class="checkout-total">Tổng cộng <strong><?= number_format($total, 0, ',', '.') ?> ₫</strong></p>
                </aside>
            </div>
        <?php endif; ?>
    </main>
    <?php require __DIR__ . '/site_footer.php'; ?>
</body>
</html>
