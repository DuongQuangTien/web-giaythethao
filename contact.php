<?php
session_start();

$isContactAdmin = ($_SESSION['username'] ?? '') === 'admin';
$showInbox = filter_input(INPUT_GET, 'inbox') === '1';
if ($showInbox && !$isContactAdmin) {
    http_response_code(403);
    exit('Bạn không có quyền xem hộp thư liên hệ.');
}

$socialProfiles = [
    'Facebook' => ['fa-facebook-f', ''],
    'X (Twitter)' => ['fa-twitter', ''],
    'Instagram' => ['fa-instagram', ''],
    'LinkedIn' => ['fa-linkedin-in', ''],
];

$values = ['name' => '', 'email' => '', 'subject' => '', 'message' => ''];
$errors = [];
$contactSent = false;
$draft = $_SESSION['checkout_draft'] ?? [];
$ownsDraft = isset($draft['username'], $draft['id']) && $draft['username'] === ($_SESSION['username'] ?? null);
$showCheckoutDraft = $ownsDraft && (
    filter_input(INPUT_GET, 'checkout') === '1'
    || hash_equals($draft['id'], (string) filter_input(INPUT_POST, 'checkout_draft'))
);
$messages = [];
$page = max(1, (int) filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT));
$pageSize = 20;
$hasOlder = false;

if ($showInbox) {
    try {
        require_once __DIR__ . '/db.php';
        $conn->set_charset('utf8mb4');
        $offset = min($page - 1, intdiv(PHP_INT_MAX, $pageSize)) * $pageSize;
        $result = $conn->execute_query(
            'SELECT name, email, subject, message, created_at FROM contact_messages ORDER BY id DESC LIMIT ? OFFSET ?',
            [$pageSize + 1, $offset]
        );
        $messages = $result->fetch_all(MYSQLI_ASSOC);
        if (count($messages) > $pageSize) {
            array_pop($messages);
            $hasOlder = true;
        }
    } catch (mysqli_sql_exception $exception) {
        error_log('Contact inbox database error: ' . $exception->getCode());
        $errors[] = 'Chưa thể tải hộp thư. Vui lòng thử lại sau.';
    }
} else {
    $_SESSION['contact_token'] ??= bin2hex(random_bytes(32));

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        foreach ($values as $field => $value) {
            $values[$field] = trim((string) filter_input(INPUT_POST, $field));
        }
        $token = (string) filter_input(INPUT_POST, 'csrf_token');
        if (!hash_equals($_SESSION['contact_token'], $token)) {
            http_response_code(403);
            $errors[] = 'Phiên gửi đã hết hạn. Vui lòng kiểm tra thông tin và gửi lại.';
        } else {
            if (!preg_match('/\A.{2,100}\z/u', $values['name'])) {
                $errors[] = 'Họ và tên phải có từ 2 đến 100 ký tự.';
            }
            if (strlen($values['email']) > 254 || !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Vui lòng nhập địa chỉ email hợp lệ.';
            }
            if (!preg_match('/\A.{5,150}\z/u', $values['subject'])) {
                $errors[] = 'Tiêu đề phải có từ 5 đến 150 ký tự.';
            }
            if (!preg_match('/\A.{10,3000}\z/us', $values['message'])) {
                $errors[] = 'Nội dung phải có từ 10 đến 3.000 ký tự.';
            }

            if (!$errors) {
                try {
                    require_once __DIR__ . '/db.php';
                    $conn->set_charset('utf8mb4');
                    $conn->execute_query(
                        'INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)',
                        array_values($values)
                    );
                    $_SESSION['contact_sent'] = true;
                    unset($_SESSION['contact_token']);
                    if ($showCheckoutDraft) {
                        unset($_SESSION['checkout_draft']);
                    }
                    header('Location: contact.php#contact-form', true, 303);
                    exit;
                } catch (mysqli_sql_exception $exception) {
                    error_log('Contact form database error: ' . $exception->getCode());
                    $errors[] = 'Chưa gửi được tin nhắn. Vui lòng thử lại sau.';
                }
            }
        }
    } else {
        $contactSent = !empty($_SESSION['contact_sent']);
        unset($_SESSION['contact_sent']);
        if ($showCheckoutDraft) {
            $values['subject'] = $draft['subject'];
            $values['message'] = $draft['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $showInbox ? 'Hộp thư liên hệ' : 'Liên hệ' ?> - TD Sport Store</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="site-header.css">
    <link rel="stylesheet" href="site-theme.css">
    <link rel="stylesheet" href="contact.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="site-layout<?= $showInbox ? ' site-admin-page' : '' ?>">
    <?php require __DIR__ . '/site_header.php'; ?>
    <main class="contact-page">
        <?php if ($showInbox): ?>
            <section class="contact-card contact-inbox">
                <a class="contact-back" href="contact.php">← Trang liên hệ</a>
                <h1>Hộp thư liên hệ</h1>
                <?php if ($errors): ?>
                    <p class="contact-error" role="alert"><?= htmlspecialchars($errors[0]) ?></p>
                <?php elseif (!$messages): ?>
                    <p>Chưa có tin nhắn trên trang này.</p>
                <?php else: ?>
                    <?php foreach ($messages as $entry): ?>
                        <details class="contact-entry">
                            <summary>
                                <strong><?= htmlspecialchars($entry['subject']) ?></strong>
                                <span><?= htmlspecialchars($entry['name']) ?> · <?= htmlspecialchars($entry['created_at']) ?></span>
                            </summary>
                            <p>Email: <a href="mailto:<?= str_replace('%40', '@', rawurlencode($entry['email'])) ?>"><?= htmlspecialchars($entry['email']) ?></a></p>
                            <p class="contact-message"><?= htmlspecialchars($entry['message']) ?></p>
                        </details>
                    <?php endforeach; ?>
                <?php endif; ?>
                <?php if ($page > 1 || $hasOlder): ?>
                    <nav class="contact-pagination" aria-label="Phân trang hộp thư">
                        <?php if ($page > 1): ?>
                            <a href="contact.php?inbox=1&amp;page=<?= $page - 1 ?>">← Thư mới hơn</a>
                        <?php endif; ?>
                        <?php if ($hasOlder): ?>
                            <a href="contact.php?inbox=1&amp;page=<?= $page + 1 ?>">Thư cũ hơn →</a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            </section>
        <?php else: ?>
            <section class="contact-hero">
                <h1>Liên hệ</h1>
                <p>Gửi câu hỏi về sản phẩm, đơn hàng hoặc đổi trả cho TD Sport Store.</p>
            </section>
            <div class="contact-columns">
                <section class="contact-card" id="contact-form">
                    <h2>Gửi tin nhắn</h2>
                    <?php if ($showCheckoutDraft): ?>
                        <p>Kiểm tra thông tin và gửi tin nhắn để cửa hàng xác nhận đơn. <a href="gio_hang.php">Quay lại giỏ hàng</a></p>
                    <?php endif; ?>
                    <?php if ($contactSent): ?>
                        <p class="contact-success" role="status">Tin nhắn đã được gửi. Cảm ơn bạn đã liên hệ với TD Sport Store!</p>
                    <?php endif; ?>
                    <?php if ($errors): ?>
                        <ul class="contact-error" role="alert">
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                    <form class="contact-form" action="contact.php#contact-form" method="post">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['contact_token']) ?>">
                        <?php if ($showCheckoutDraft): ?>
                            <input type="hidden" name="checkout_draft" value="<?= htmlspecialchars($draft['id']) ?>">
                        <?php endif; ?>
                        <div class="contact-fields">
                            <label>
                                Họ và tên
                                <input name="name" type="text" autocomplete="name" required minlength="2" maxlength="100"
                                       value="<?= htmlspecialchars($values['name']) ?>">
                            </label>
                            <label>
                                Email
                                <input name="email" type="email" autocomplete="email" required maxlength="254"
                                       value="<?= htmlspecialchars($values['email']) ?>">
                            </label>
                        </div>
                        <label>
                            Tiêu đề
                            <input name="subject" type="text" required minlength="5" maxlength="150"
                                   value="<?= htmlspecialchars($values['subject']) ?>">
                        </label>
                        <label>
                            Nội dung
                            <textarea name="message" rows="5" required minlength="10" maxlength="3000"><?= htmlspecialchars($values['message']) ?></textarea>
                        </label>
                        <button class="contact-submit" type="submit"><i class="fas fa-paper-plane" aria-hidden="true"></i> Gửi tin nhắn</button>
                    </form>
                </section>
                <aside class="contact-sidebar" aria-label="Thông tin cửa hàng">
                    <section class="contact-card contact-info">
                        <h2>Thông tin liên hệ</h2>
                        <dl>
                            <dt><i class="fas fa-location-dot" aria-hidden="true"></i> Địa chỉ</dt>
                            <dd>Trường Đại học Mỏ - Địa chất</dd>
                            <dt><i class="fas fa-phone" aria-hidden="true"></i> Hotline</dt>
                            <dd><a href="tel:0333312003">0333 312 003</a></dd>
                            <dt><i class="fas fa-envelope" aria-hidden="true"></i> Email</dt>
                            <dd><a href="mailto:TD-Sport-Store@humg.vn">TD-Sport-Store@humg.vn</a></dd>
                            <dt><i class="fas fa-clock" aria-hidden="true"></i> Giờ mở cửa</dt>
                            <dd class="contact-hours">
                                <span>Thứ Hai – Thứ Bảy <time>09:00</time> – <time>20:00</time></span>
                                <span>Chủ nhật <time>10:00</time> – <time>18:00</time></span>
                            </dd>
                        </dl>
                        <?php if ($isContactAdmin): ?>
                            <a class="contact-inbox-link" href="contact.php?inbox=1">Mở hộp thư liên hệ →</a>
                        <?php endif; ?>
                    </section>
                    <section class="contact-card">
                        <h2>Theo dõi cửa hàng</h2>
                        <ul class="contact-social">
                            <?php foreach ($socialProfiles as $platform => [$icon, $url]): ?>
                                <li>
                                    <?php if ($url !== ''): ?>
                                        <a class="contact-social-item" href="<?= htmlspecialchars($url) ?>"
                                           aria-label="<?= htmlspecialchars($platform) ?>" title="<?= htmlspecialchars($platform) ?>">
                                            <i class="fab <?= $icon ?>" aria-hidden="true"></i>
                                        </a>
                                    <?php else: ?>
                                        <span class="contact-social-item" role="link" aria-disabled="true"
                                              aria-label="<?= htmlspecialchars($platform) ?>" title="<?= htmlspecialchars($platform) ?> · Chưa có liên kết">
                                            <i class="fab <?= $icon ?>" aria-hidden="true"></i>
                                        </span>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </section>
                </aside>
            </div>
        <?php endif; ?>
    </main>
    <?php require __DIR__ . '/site_footer.php'; ?>
</body>
</html>
