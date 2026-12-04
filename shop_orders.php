<?php
require_once __DIR__ . '/payment_config.php';

function shop_customer_id(mysqli $conn): int
{
    $username = $_SESSION['username'] ?? '';
    if ($username === '') {
        return 0;
    }
    return (int) $conn->execute_query('SELECT id FROM users WHERE userName = ? LIMIT 1', [$username])->fetch_column();
}

function shop_checkout_items(mysqli $conn, int $userId, bool $lock = false): array
{
    $sql = 'SELECT c.id AS cart_id, c.product_id, c.quantity, p.name, p.price
            FROM cart c JOIN products p ON p.id = c.product_id
            WHERE c.user_id = ? AND c.quantity > 0 ORDER BY c.id';
    return $conn->execute_query($sql . ($lock ? ' FOR UPDATE' : ''), [$userId])->fetch_all(MYSQLI_ASSOC);
}

function shop_checkout_subtotal(array $items): int
{
    return (int) round(array_sum(array_map(static fn ($item) => $item['quantity'] * $item['price'], $items)));
}

function shop_create_order(mysqli $conn, int $userId, string $token, array $recipient, string $method, string $quotedCart, bool $isTest): int
{
    $conn->begin_transaction();
    try {
        $existing = (int) $conn->execute_query(
            'SELECT id FROM shop_orders WHERE user_id = ? AND request_token = ?',
            [$userId, $token]
        )->fetch_column();
        if ($existing) {
            $conn->commit();
            return $existing;
        }

        $items = shop_checkout_items($conn, $userId, true);
        $subtotal = shop_checkout_subtotal($items);
        // Giỏ hàng hiện tính phí vận chuyển bằng 0.
        $shipping = 0;
        $total = $subtotal + $shipping;
        if (!$items || $total <= 0 || !hash_equals($quotedCart, hash('sha256', serialize($items)))) {
            throw new DomainException('Giỏ hàng đã thay đổi. Vui lòng kiểm tra tổng tiền và đặt lại.');
        }
        foreach ($items as $item) {
            if ((int) $item['quantity'] > 99) {
                throw new DomainException('Vui lòng giảm số lượng mỗi mặt hàng xuống tối đa 99.');
            }
        }
        if ($method === 'wallet' && ($total < 1000 || $total > 50000000)) {
            throw new DomainException('MoMo hỗ trợ số tiền từ 1.000 ₫ đến 50.000.000 ₫ cho mỗi đơn.');
        }

        $status = $method === 'cod' ? 'cod_pending' : 'pending_payment';
        $gatewayCode = random_int(100000000000, 999999999999);
        $conn->execute_query(
            'INSERT INTO shop_orders (user_id, request_token, gateway_code, customer_name, phone, shipping_address,
             payment_method, is_test, payment_status, subtotal, shipping_fee, total) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$userId, $token, $gatewayCode, $recipient['name'], $recipient['phone'], $recipient['address'],
             $method, (int) $isTest, $status, $subtotal, $shipping, $total]
        );
        $orderId = (int) $conn->insert_id;
        $addItem = $conn->prepare(
            'INSERT INTO shop_order_items (order_id, product_id, name, unit_price, quantity) VALUES (?, ?, ?, ?, ?)'
        );
        foreach ($items as $item) {
            $addItem->execute([$orderId, $item['product_id'], $item['name'], $item['price'], $item['quantity']]);
        }
        $cartIds = array_column($items, 'cart_id');
        $placeholders = implode(', ', array_fill(0, count($cartIds), '?'));
        $conn->execute_query(
            'DELETE FROM cart WHERE user_id = ? AND id IN (' . $placeholders . ')',
            [$userId, ...$cartIds]
        );
        $conn->commit();
        return $orderId;
    } catch (Throwable $exception) {
        $conn->rollback();
        throw $exception;
    }
}

function shop_mark_payment(mysqli $conn, array $order, string $status, ?string $transactionId = null): void
{
    if ($status === 'paid') {
        $conn->execute_query(
            "UPDATE shop_orders SET payment_status = 'paid', paid_at = CURRENT_TIMESTAMP, transaction_id = ?
             WHERE id = ? AND payment_status IN ('pending_payment', 'payment_closed')",
            [$transactionId, $order['id']]
        );
    } elseif ($status === 'payment_closed') {
        $conn->execute_query(
            "UPDATE shop_orders SET payment_status = 'payment_closed'
             WHERE id = ? AND payment_status = 'pending_payment'",
            [$order['id']]
        );
    }
}
