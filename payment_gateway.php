<?php
require_once __DIR__ . '/shop_orders.php';

function gateway_json(string $url, array $headers = [], ?array $body = null): array
{
    $curl = curl_init($url);
    $headers[] = 'Accept: application/json';
    if ($body !== null) {
        $headers[] = 'Content-Type: application/json';
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
    }
    curl_setopt_array($curl, [
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 35,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);
    $raw = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    if ($raw === false || $status < 200 || $status >= 300) {
        throw new RuntimeException('Cổng thanh toán chưa phản hồi thành công.');
    }
    $result = json_decode($raw, true, 64, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
    if (!is_array($result)) {
        throw new RuntimeException('Phản hồi từ cổng thanh toán không hợp lệ.');
    }
    return $result;
}

function gateway_signature(array $fields, string $secret): string
{
    ksort($fields, SORT_STRING);
    $parts = [];
    foreach ($fields as $key => $value) {
        if (is_array($value)) {
            foreach ($value as &$entry) {
                if (is_array($entry)) {
                    ksort($entry, SORT_STRING);
                }
            }
            unset($entry);
            $value = json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } elseif ($value === null || $value === 'null' || $value === 'undefined') {
            $value = '';
        } elseif (is_bool($value)) {
            $value = $value ? 'true' : 'false';
        }
        $parts[] = $key . '=' . $value;
    }
    return hash_hmac('sha256', implode('&', $parts), $secret);
}

function payos_headers(array $config): array
{
    return ['x-client-id: ' . $config['payos_client_id'], 'x-api-key: ' . $config['payos_api_key']];
}

function payos_response_data(array $response, array $config): array
{
    $data = $response['data'] ?? null;
    if (($response['code'] ?? '') !== '00' || !is_array($data)
        || !is_string($response['signature'] ?? null)
        || !hash_equals(gateway_signature($data, $config['payos_checksum_key']), $response['signature'])) {
        throw new RuntimeException('Không xác minh được phản hồi payOS.');
    }
    return $data;
}

function momo_endpoint(array $config): string
{
    return $config['momo_live'] ? 'https://payment.momo.vn/v2/gateway/api' : 'https://test-payment.momo.vn/v2/gateway/api';
}

function momo_order_reference(array $order): string
{
    return 'TD' . $order['gateway_code'];
}

function gateway_url_allowed(string $url, string $method, array $config): bool
{
    $parts = parse_url($url);
    $expectedHost = $method === 'bank_transfer'
        ? 'pay.payos.vn' : ($config['momo_live'] ? 'payment.momo.vn' : 'test-payment.momo.vn');
    return filter_var($url, FILTER_VALIDATE_URL) !== false
        && ($parts['scheme'] ?? '') === 'https'
        && ($parts['host'] ?? '') === $expectedHost
        && (!isset($parts['port']) || $parts['port'] === 443)
        && !isset($parts['user']) && !isset($parts['pass']);
}

function gateway_order_available(array $order, array $config): bool
{
    return $order['payment_method'] !== 'cod'
        && payment_available($order['payment_method'], $config)
        && ($order['payment_method'] !== 'wallet' || (bool) $order['is_test'] === !$config['momo_live']);
}

function gateway_create_link(mysqli $conn, array $order, array $config, ?callable $request = null): ?string
{
    $request ??= 'gateway_json';
    $method = $order['payment_method'];
    if ($order['payment_status'] !== 'pending_payment' || !gateway_order_available($order, $config)) {
        return null;
    }
    if ($order['payment_url'] && gateway_url_allowed($order['payment_url'], $method, $config)) {
        return $order['payment_url'];
    }
    $returnUrl = $config['base_url'] . '/orders.php?id=' . $order['id'] . '&returned=1';
    $amount = (int) $order['total'];
    $linkId = null;

    if ($method === 'bank_transfer') {
        $body = [
            'amount' => $amount,
            'cancelUrl' => $returnUrl,
            'description' => 'TD' . substr((string) $order['gateway_code'], -7),
            'orderCode' => (int) $order['gateway_code'],
            'returnUrl' => $returnUrl,
        ];
        $body['signature'] = gateway_signature($body, $config['payos_checksum_key']);
        try {
            $data = payos_response_data(
                $request('https://api-merchant.payos.vn/v2/payment-requests', payos_headers($config), $body),
                $config
            );
            $url = (string) ($data['checkoutUrl'] ?? '');
            $linkId = (string) ($data['paymentLinkId'] ?? '');
        } catch (RuntimeException | JsonException $exception) {
            // Look up the same provider reference after a timeout instead of creating another payment.
            $data = payos_get_order($order, $config, $request);
            payos_save_status($conn, $order, $data);
            if (($data['status'] ?? '') !== 'PENDING') {
                return null;
            }
            $linkId = (string) ($data['id'] ?? '');
            $url = preg_match('/\A[a-f0-9]{32}\z/i', $linkId) ? 'https://pay.payos.vn/web/' . $linkId : '';
        }
        if ((string) ($data['orderCode'] ?? '') !== (string) $order['gateway_code']
            || (string) ($data['amount'] ?? '') !== (string) $amount || $linkId === '') {
            throw new RuntimeException('Mã đơn hoặc số tiền từ payOS không khớp.');
        }
    } else {
        $reference = momo_order_reference($order);
        $body = [
            'amount' => $amount,
            'extraData' => '',
            'ipnUrl' => $config['base_url'] . '/payment_webhook.php?provider=momo',
            'orderId' => $reference,
            'orderInfo' => 'TD Sport Store - ' . $reference,
            'partnerCode' => $config['momo_partner_code'],
            'redirectUrl' => $returnUrl,
            'requestId' => $reference,
            'requestType' => 'captureWallet',
        ];
        $body['signature'] = gateway_signature(['accessKey' => $config['momo_access_key']] + $body, $config['momo_secret_key']);
        $body['lang'] = 'vi';
        $body['autoCapture'] = true;
        $data = $request(momo_endpoint($config) . '/create', [], $body);
        if ((string) ($data['resultCode'] ?? '') !== '0'
            || ($data['partnerCode'] ?? '') !== $config['momo_partner_code']
            || ($data['orderId'] ?? '') !== $reference || ($data['requestId'] ?? '') !== $reference
            || (string) ($data['amount'] ?? '') !== (string) $amount) {
            throw new RuntimeException('MoMo chưa tạo được liên kết cho đơn này.');
        }
        $url = (string) ($data['payUrl'] ?? '');
    }

    if (!gateway_url_allowed($url, $method, $config)) {
        throw new RuntimeException('Địa chỉ thanh toán không hợp lệ.');
    }
    $conn->execute_query(
        "UPDATE shop_orders SET payment_url = ?, gateway_link_id = COALESCE(gateway_link_id, ?)
         WHERE id = ? AND payment_status = 'pending_payment'",
        [$url, $linkId, $order['id']]
    );
    return $conn->affected_rows > 0 ? $url : null;
}

function payos_get_order(array $order, array $config, ?callable $request = null): array
{
    $request ??= 'gateway_json';
    return payos_response_data(
        $request('https://api-merchant.payos.vn/v2/payment-requests/' . (int) $order['gateway_code'], payos_headers($config)),
        $config
    );
}

function payos_save_status(mysqli $conn, array $order, array $data): void
{
    if ((string) ($data['orderCode'] ?? '') !== (string) $order['gateway_code']
        || (string) ($data['amount'] ?? '') !== (string) $order['total']
        || ($order['gateway_link_id'] && ($data['id'] ?? '') !== $order['gateway_link_id'])) {
        throw new RuntimeException('Số tiền hoặc mã giao dịch payOS không khớp.');
    }
    if (($data['status'] ?? '') === 'PAID' && (int) ($data['amountPaid'] ?? 0) >= (int) $order['total']
        && (string) ($data['amountRemaining'] ?? '') === '0') {
        shop_mark_payment($conn, $order, 'paid', (string) $data['id']);
    } elseif (in_array($data['status'] ?? '', ['CANCELLED', 'EXPIRED'], true) && (string) ($data['amountPaid'] ?? '') === '0') {
        shop_mark_payment($conn, $order, 'payment_closed');
    }
}

function gateway_reconcile(mysqli $conn, array $order, array $config): void
{
    if (!gateway_order_available($order, $config)) {
        throw new RuntimeException('Chưa có cấu hình phù hợp để kiểm tra thanh toán.');
    }
    if ($order['payment_method'] === 'bank_transfer') {
        payos_save_status($conn, $order, payos_get_order($order, $config));
        return;
    }

    $orderId = momo_order_reference($order);
    $requestId = 'query-' . bin2hex(random_bytes(10));
    $body = ['orderId' => $orderId, 'partnerCode' => $config['momo_partner_code']];
    $body['signature'] = gateway_signature(['accessKey' => $config['momo_access_key']] + $body, $config['momo_secret_key']);
    $body['requestId'] = $requestId;
    $body['lang'] = 'vi';
    $result = gateway_json(momo_endpoint($config) . '/query', [], $body);
    if (($result['partnerCode'] ?? '') !== $config['momo_partner_code']
        || ($result['orderId'] ?? '') !== $orderId || ($result['requestId'] ?? '') !== $requestId) {
        throw new RuntimeException('Phản hồi kiểm tra đơn hàng MoMo không khớp.');
    }
    if ((string) ($result['resultCode'] ?? '') === '0') {
        if ((string) ($result['amount'] ?? '') !== (string) $order['total'] || (int) ($result['transId'] ?? 0) <= 0) {
            throw new RuntimeException('Số tiền hoặc mã giao dịch MoMo không khớp.');
        }
        shop_mark_payment($conn, $order, 'paid', (string) $result['transId']);
    } elseif (in_array((string) ($result['resultCode'] ?? ''), ['1005', '1006'], true)
        && (string) ($result['amount'] ?? '') === (string) $order['total']) {
        shop_mark_payment($conn, $order, 'payment_closed');
    }
}
