CREATE TABLE IF NOT EXISTS shop_orders (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT NOT NULL,
    request_token CHAR(64) NOT NULL,
    gateway_code BIGINT UNSIGNED NOT NULL,
    customer_name VARCHAR(100) NOT NULL,
    phone VARCHAR(25) NOT NULL,
    shipping_address VARCHAR(500) NOT NULL,
    payment_method ENUM('cod', 'bank_transfer', 'wallet') NOT NULL,
    is_test TINYINT(1) NOT NULL DEFAULT 0,
    payment_status ENUM('cod_pending', 'cod_confirmed', 'pending_payment', 'payment_closed', 'paid') NOT NULL,
    subtotal BIGINT UNSIGNED NOT NULL,
    shipping_fee BIGINT UNSIGNED NOT NULL DEFAULT 0,
    total BIGINT UNSIGNED NOT NULL,
    payment_url VARCHAR(2048) DEFAULT NULL,
    gateway_link_id VARCHAR(100) DEFAULT NULL,
    transaction_id VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    paid_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY shop_orders_gateway_code (gateway_code),
    UNIQUE KEY shop_orders_request (user_id, request_token),
    KEY shop_orders_user (user_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS shop_order_items (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id BIGINT UNSIGNED NOT NULL,
    product_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    unit_price DECIMAL(12,2) UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    CONSTRAINT shop_order_items_order FOREIGN KEY (order_id) REFERENCES shop_orders (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
