<?php
require_once __DIR__ . '/payment_gateway.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}
header('Cache-Control: no-store');
$provider = (string) filter_input(INPUT_GET, 'provider');
$method = match ($provider) {
    'payos' => 'bank_transfer',
    'momo' => 'wallet',
    default => '',
};
if ($method === '') {
    http_response_code(404);
    exit;
}

$config = payment_config();
if (!payment_available($method, $config)) {
    http_response_code(503);
    exit;
}

$body = file_get_contents('php://input', false, null, 0, 65537);
if ($body === false || strlen($body) > 65536) {
    http_response_code(413);
    exit;
}
$payload = json_decode($body, true, 32, JSON_BIGINT_AS_STRING);
if (!is_array($payload)) {
    http_response_code(400);
    exit;
}

try {
    if ($provider === 'payos') {
        $data = $payload['data'] ?? null;
        if (!is_array($data) || !is_string($payload['signature'] ?? null)
            || !hash_equals(gateway_signature($data, $config['payos_checksum_key']), $payload['signature'])) {
            http_response_code(401);
            exit;
        }
        $reference = (string) ($data['orderCode'] ?? '');
        $success = ($data['code'] ?? '') === '00' && ($data['currency'] ?? '') === 'VND';
        $transactionId = (string) ($data['reference'] ?? '');
    } else {
        $data = $payload;
        $fields = ['amount', 'extraData', 'message', 'orderId', 'orderInfo', 'orderType', 'partnerCode',
            'payType', 'requestId', 'responseTime', 'resultCode', 'transId'];
        $signedFields = ['accessKey' => $config['momo_access_key']];
        foreach ($fields as $field) {
            if (!array_key_exists($field, $data) || (!is_string($data[$field]) && !is_int($data[$field]))) {
                http_response_code(400);
                exit;
            }
            $signedFields[$field] = $data[$field];
        }
        if (!is_string($data['signature'] ?? null)
            || !hash_equals(gateway_signature($signedFields, $config['momo_secret_key']), $data['signature'])
            || $data['partnerCode'] !== $config['momo_partner_code']) {
            http_response_code(401);
            exit;
        }
        $reference = str_starts_with((string) $data['orderId'], 'TD') ? substr($data['orderId'], 2) : '';
        $success = (string) $data['resultCode'] === '0' && $data['requestId'] === $data['orderId']
            && $data['orderType'] === 'momo_wallet' && (int) $data['transId'] > 0;
        $transactionId = (string) $data['transId'];
    }

    if ($success && $transactionId !== '' && strlen($transactionId) <= 100
        && preg_match('/\A[0-9]{12}\z/', $reference)) {
        require __DIR__ . '/db.php';
        $order = $conn->execute_query(
            'SELECT * FROM shop_orders WHERE gateway_code = ? AND payment_method = ?',
            [$reference, $method]
        )->fetch_assoc();
        if ($order && gateway_order_available($order, $config)
            && (string) ($data['amount'] ?? '') === (string) $order['total']
            && ($provider !== 'payos' || (!empty($data['paymentLinkId'])
                && (!$order['gateway_link_id'] || $data['paymentLinkId'] === $order['gateway_link_id'])))) {
            shop_mark_payment($conn, $order, 'paid', $transactionId);
        }
    }
} catch (Throwable $exception) {
    error_log('Payment notification could not be processed: ' . $provider);
    http_response_code(500);
    exit;
}

if ($provider === 'momo') {
    http_response_code(204);
    exit;
}
header('Content-Type: application/json; charset=UTF-8');
echo '{"success":true}';
