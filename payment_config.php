<?php
function payment_config(): array
{
    $baseUrl = rtrim(trim((string) getenv('TD_PUBLIC_BASE_URL')), '/');
    $parts = parse_url($baseUrl);
    if (!filter_var($baseUrl, FILTER_VALIDATE_URL) || ($parts['scheme'] ?? '') !== 'https'
        || empty($parts['host']) || isset($parts['query']) || isset($parts['fragment'])
        || isset($parts['user']) || isset($parts['pass'])) {
        $baseUrl = '';
    }

    return [
        'base_url' => $baseUrl,
        'payos_client_id' => trim((string) getenv('TD_PAYOS_CLIENT_ID')),
        'payos_api_key' => trim((string) getenv('TD_PAYOS_API_KEY')),
        'payos_checksum_key' => trim((string) getenv('TD_PAYOS_CHECKSUM_KEY')),
        'momo_partner_code' => trim((string) getenv('TD_MOMO_PARTNER_CODE')),
        'momo_access_key' => trim((string) getenv('TD_MOMO_ACCESS_KEY')),
        'momo_secret_key' => trim((string) getenv('TD_MOMO_SECRET_KEY')),
        'momo_live' => getenv('TD_MOMO_ENV') === 'production',
    ];
}

function payment_available(string $method, array $config): bool
{
    if ($method === 'cod') {
        return true;
    }
    if (!$config['base_url'] || !function_exists('curl_init')) {
        return false;
    }

    return match ($method) {
        'bank_transfer' => $config['payos_client_id'] !== ''
            && $config['payos_api_key'] !== '' && $config['payos_checksum_key'] !== '',
        'wallet' => $config['momo_partner_code'] !== ''
            && $config['momo_access_key'] !== '' && $config['momo_secret_key'] !== '',
        default => false,
    };
}

const PAYMENT_METHODS = [
    'cod' => ['Thanh toán khi nhận hàng (COD)', 'fa-money-bill-wave', 'Trả tiền cho đơn hàng khi nhận hàng.'],
    'bank_transfer' => ['Chuyển khoản ngân hàng', 'fa-building-columns', 'Mở trang payOS để chuyển khoản bằng VietQR.'],
    'wallet' => ['Ví MoMo hoặc mã QR', 'fa-wallet', 'Mở trang MoMo để thanh toán bằng ví hoặc quét mã QR.'],
];

const ORDER_PAYMENT_STATUS = [
    'cod_pending' => 'Chờ cửa hàng xác nhận COD',
    'cod_confirmed' => 'Đã xác nhận COD',
    'pending_payment' => 'Chờ thanh toán',
    'payment_closed' => 'Liên kết đã hết hạn hoặc bị hủy',
    'paid' => 'Đã thanh toán',
];
