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

$isAdmin = ($_SESSION['username'] ?? '') === 'admin';
$allOrders = filter_input(INPUT_GET, 'view') === 'all';
if ($allOrders && !$isAdmin) {
    http_response_code(403);
    exit('Bạn không có quyền xem danh sách này.');
}

$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$order = null;
$items = [];
$orders = [];
$nextBefore = null;
$notice = '';
$error = '';
$config = payment_config();
$_SESSION['order_action_token'] ??= bin2hex(random_bytes(32));
$listUrl = 'orders.php' . ($allOrders ? '?view=all' : '');

if ($orderId) {
    $order = $isAdmin
        ? $conn->execute_query('SELECT * FROM shop_orders WHERE id = ?', [$orderId])->fetch_assoc()
        : $conn->execute_query('SELECT * FROM shop_orders WHERE id = ? AND user_id = ?', [$orderId, $userId])->fetch_assoc();
    if (!$order) {
        http_response_code(404);
        exit('Không tìm thấy đơn hàng.');
    }
    $isOwner = (int) $order['user_id'] === $userId;
    $detailUrl = 'orders.php?id=' . $orderId . ($allOrders ? '&view=all' : '');

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = (string) filter_input(INPUT_POST, 'token');
        $action = (string) filter_input(INPUT_POST, 'action');
        if (!hash_equals($_SESSION['order_action_token'], $token)) {
            http_response_code(403);
            $error = 'Phiên đã hết hạn. Vui lòng tải lại trang.';
        } else {
            try {
                if ($action === 'pay' && $isOwner && $order['payment_method'] !== 'cod' && $order['payment_status'] === 'pending_payment') {
                    $url = gateway_create_link($conn, $order, $config);
                    if ($url) {
                        header('Location: ' . $url, true, 303);
                        exit;
                    }
                    $notice = 'Chưa có liên kết thanh toán khả dụng cho đơn này.';
                } elseif ($action === 'refresh' && $order['payment_method'] !== 'cod'
                    && in_array($order['payment_status'], ['pending_payment', 'payment_closed'], true)) {
                    gateway_reconcile($conn, $order, $config);
                    $notice = 'Đã kiểm tra trạng thái từ cổng thanh toán.';
                } elseif ($isAdmin && $order['payment_method'] === 'cod' && $action === 'confirm_cod') {
                    $conn->execute_query(
                        "UPDATE shop_orders SET payment_status = 'cod_confirmed' WHERE id = ? AND payment_status = 'cod_pending'",
                        [$orderId]
                    );
                    header('Location: ' . $detailUrl, true, 303);
                    exit;
                } elseif ($isAdmin && $order['payment_method'] === 'cod' && $action === 'collect_cod') {
                    $conn->execute_query(
                        "UPDATE shop_orders SET payment_status = 'paid', paid_at = CURRENT_TIMESTAMP
                         WHERE id = ? AND payment_status = 'cod_confirmed'",
                        [$orderId]
                    );
                    header('Location: ' . $detailUrl, true, 303);
                    exit;
                } else {
                    http_response_code(422);
                    $error = 'Thao tác này không áp dụng cho đơn hàng.';
                }
            } catch (Throwable $exception) {
                error_log('Payment action failed for shop order ' . $orderId);
                $error = 'Chưa thể hoàn tất thao tác. Đơn hàng đã được lưu để bạn thử lại.';
            }
            $order = $conn->execute_query('SELECT * FROM shop_orders WHERE id = ?', [$orderId])->fetch_assoc();
        }
    }

    $items = $conn->execute_query(
        'SELECT i.name, i.unit_price, i.quantity, p.id AS review_product_id
         FROM shop_order_items i LEFT JOIN products p ON p.id = i.product_id
         WHERE i.order_id = ? ORDER BY i.id',
        [$orderId]
    )->fetch_all(MYSQLI_ASSOC);
} else {
    $before = filter_input(INPUT_GET, 'before', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: PHP_INT_MAX;
    $result = $allOrders
        ? $conn->execute_query('SELECT * FROM shop_orders WHERE id < ? ORDER BY id DESC LIMIT 21', [$before])
        : $conn->execute_query('SELECT * FROM shop_orders WHERE user_id = ? AND id < ? ORDER BY id DESC LIMIT 21', [$userId, $before]);
    $orders = $result->fetch_all(MYSQLI_ASSOC);
    if (count($orders) > 20) {
        array_pop($orders);
        $nextBefore = end($orders)['id'];
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $allOrders ? 'Quản lý đơn hàng' : 'Đơn hàng của tôi' ?> - TD Sport Store</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="site-header.css">
    <link rel="stylesheet" href="site-theme.css">
    <link rel="stylesheet" href="checkout.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="site-layout checkout-layout">
    <?php require __DIR__ . '/site_header.php'; ?>
    <main class="checkout-page">
        <?php if ($order): ?>
            <a class="checkout-text-link" href="<?= htmlspecialchars($listUrl) ?>">← Danh sách đơn hàng</a>
            <h1>Đơn hàng #<?= $orderId ?></h1>
            <?php if ($notice): ?><p class="checkout-note" role="status"><?= htmlspecialchars($notice) ?></p><?php endif; ?>
            <?php if ($error): ?><p class="checkout-error" role="alert"><?= htmlspecialchars($error) ?></p><?php endif; ?>

            <div class="checkout-grid">
                <section class="checkout-card">
                    <h2>Giao hàng và thanh toán</h2>
                    <p><?= htmlspecialchars(PAYMENT_METHODS[$order['payment_method']][0]) ?></p>
                    <p class="checkout-status <?= $order['payment_status'] === 'paid' ? 'paid' : '' ?>">
                        <?= $order['is_test'] ? 'Thử nghiệm · ' : '' ?>
                        <?= htmlspecialchars(ORDER_PAYMENT_STATUS[$order['payment_status']]) ?>
                    </p>
                    <p><?= htmlspecialchars($order['customer_name']) ?> · <?= htmlspecialchars($order['phone']) ?></p>
                    <p class="checkout-address"><?= htmlspecialchars($order['shipping_address']) ?></p>
                    <?php if ($order['payment_method'] !== 'cod' && $order['payment_status'] === 'pending_payment' && !$order['payment_url']): ?>
                        <p class="checkout-note">Đơn hàng đã được lưu. Bạn có thể tạo lại liên kết thanh toán cho đơn này.</p>
                    <?php endif; ?>

                    <form method="post" action="<?= htmlspecialchars($detailUrl) ?>" class="checkout-actions">
                        <input type="hidden" name="token" value="<?= htmlspecialchars($_SESSION['order_action_token']) ?>">
                        <?php if ($isOwner && $order['payment_method'] !== 'cod' && $order['payment_status'] === 'pending_payment'
                            && gateway_order_available($order, $config)): ?>
                            <button class="checkout-button" name="action" value="pay">Mở trang thanh toán</button>
                        <?php endif; ?>
                        <?php if ($order['payment_method'] !== 'cod' && gateway_order_available($order, $config)
                            && in_array($order['payment_status'], ['pending_payment', 'payment_closed'], true)): ?>
                            <button class="checkout-button" name="action" value="refresh">Kiểm tra thanh toán</button>
                        <?php endif; ?>
                        <?php if ($isAdmin && $order['payment_method'] === 'cod' && $order['payment_status'] === 'cod_pending'): ?>
                            <button class="checkout-button" name="action" value="confirm_cod">Xác nhận đơn COD</button>
                        <?php elseif ($isAdmin && $order['payment_method'] === 'cod' && $order['payment_status'] === 'cod_confirmed'): ?>
                            <button class="checkout-button" name="action" value="collect_cod">Ghi nhận đã thu tiền</button>
                        <?php endif; ?>
                        <a class="checkout-text-link" href="contact.php">Liên hệ hỗ trợ</a>
                    </form>
                </section>
                <section class="checkout-card checkout-summary">
                    <h2>Sản phẩm</h2>
                    <ul class="checkout-items">
                        <?php foreach ($items as $item): ?>
                            <li>
                                <span>
                                    <?= htmlspecialchars($item['name']) ?> × <?= (int) $item['quantity'] ?>
                                    <?php if ($isOwner && $order['payment_status'] === 'paid' && !$order['is_test'] && $item['review_product_id']): ?>
                                        <a class="checkout-text-link order-review-link"
                                           href="products_detail.php?id=<?= (int) $item['review_product_id'] ?>#review-form">Đánh giá sản phẩm</a>
                                    <?php endif; ?>
                                </span>
                                <strong><?= number_format($item['unit_price'] * $item['quantity'], 0, ',', '.') ?> ₫</strong>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <p>Phí giao hàng <strong><?= number_format($order['shipping_fee'], 0, ',', '.') ?> ₫</strong></p>
                    <p class="checkout-total">Tổng cộng <strong><?= number_format($order['total'], 0, ',', '.') ?> ₫</strong></p>
                </section>
            </div>
        <?php else: ?>
            <a class="checkout-text-link" href="<?= $allOrders ? 'mau_giay.php' : 'gio_hang.php' ?>">← <?= $allOrders ? 'Quản lý cửa hàng' : 'Quay lại giỏ hàng' ?></a>
            <h1><?= $allOrders ? 'Quản lý đơn hàng' : 'Đơn hàng của tôi' ?></h1>
            <section class="checkout-card">
                <?php if (!$orders): ?>
                    <p>Chưa có đơn hàng trên trang này.</p>
                <?php else: ?>
                    <div class="checkout-table-wrap">
                        <table class="checkout-table">
                            <thead>
                                <tr><th>Mã đơn</th><th>Ngày đặt</th><th>Phương thức</th><th>Trạng thái</th><th>Tổng tiền</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orders as $entry): ?>
                                    <tr>
                                        <td><a href="orders.php?id=<?= (int) $entry['id'] ?><?= $allOrders ? '&amp;view=all' : '' ?>">#<?= (int) $entry['id'] ?></a></td>
                                        <td><?= htmlspecialchars($entry['created_at']) ?></td>
                                        <td><?= htmlspecialchars(PAYMENT_METHODS[$entry['payment_method']][0]) ?></td>
                                        <td>
                                            <span class="checkout-status <?= $entry['payment_status'] === 'paid' ? 'paid' : '' ?>">
                                                <?= $entry['is_test'] ? 'Thử nghiệm · ' : '' ?>
                                                <?= htmlspecialchars(ORDER_PAYMENT_STATUS[$entry['payment_status']]) ?>
                                            </span>
                                        </td>
                                        <td><?= number_format($entry['total'], 0, ',', '.') ?> ₫</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
                <?php if ($nextBefore || isset($_GET['before'])): ?>
                    <nav class="checkout-actions" aria-label="Phân trang đơn hàng">
                        <?php if (isset($_GET['before'])): ?>
                            <a class="checkout-text-link" href="<?= htmlspecialchars($listUrl) ?>">Đơn mới nhất</a>
                        <?php endif; ?>
                        <?php if ($nextBefore): ?>
                            <a class="checkout-text-link" href="orders.php?<?= htmlspecialchars(http_build_query(
                                ($allOrders ? ['view' => 'all'] : []) + ['before' => $nextBefore]
                            )) ?>">Đơn cũ hơn →</a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </main>
    <?php require __DIR__ . '/site_footer.php'; ?>
</body>
</html>
