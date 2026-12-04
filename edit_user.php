<?php
session_start();

if (($_SESSION['username'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Bạn không có quyền truy cập trang này.');
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    header('Location: users.php');
    exit;
}

require_once 'db.php';

$findUser = $conn->prepare('SELECT userName, email FROM users WHERE id = ?');
$findUser->bind_param('i', $id);
$findUser->execute();
$user = $findUser->get_result()->fetch_assoc();

if (!$user) {
    header('Location: users.php');
    exit;
}

$isAdmin = $user['userName'] === 'admin';
$username = $user['userName'];
$email = $user['email'];
$error = '';
$_SESSION['edit_user_token'] ??= bin2hex(random_bytes(32));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = filter_input(INPUT_POST, 'csrf_token') ?? '';
    if (!hash_equals($_SESSION['edit_user_token'], $token)) {
        http_response_code(403);
        exit('Yêu cầu không hợp lệ. Vui lòng mở lại trang chỉnh sửa.');
    }

    if (!$isAdmin) {
        $username = trim(filter_input(INPUT_POST, 'username') ?? '');
    }
    $email = trim(filter_input(INPUT_POST, 'email') ?? '');
    $password = filter_input(INPUT_POST, 'password') ?? '';
    $confirmPassword = filter_input(INPUT_POST, 'confirm_password') ?? '';

    if ($username !== $user['userName'] && !preg_match('/\A[\p{L}\p{N} ._-]{1,50}\z/u', $username)) {
        $error = 'Tên đăng nhập phải có từ 1 đến 50 ký tự, gồm chữ, số, khoảng trắng, dấu chấm, gạch ngang hoặc gạch dưới.';
    } elseif ($email !== $user['email'] && (strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
        $error = 'Vui lòng nhập email hợp lệ, tối đa 100 ký tự.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Mật khẩu xác nhận không khớp.';
    } elseif ($password !== '' && (strlen($password) < 6 || strlen($password) > 72 || str_contains($password, "\0"))) {
        $error = 'Mật khẩu mới cần có ít nhất 6 ký tự và tối đa 72 byte.';
    } else {
        $changedUsername = $username !== $user['userName'] ? $username : null;
        $changedEmail = $email !== $user['email'] ? $email : null;
        $duplicate = $conn->prepare('SELECT id FROM users WHERE id <> ? AND (userName = ? OR email = ?) LIMIT 1');
        $duplicate->bind_param('iss', $id, $changedUsername, $changedEmail);
        $duplicate->execute();

        if ($duplicate->get_result()->fetch_assoc()) {
            $error = 'Tên đăng nhập hoặc email đã được sử dụng.';
        } else {
            $passwordHash = $password === '' ? null : password_hash($password, PASSWORD_BCRYPT);
            $update = $conn->prepare(
                'UPDATE users SET userName = COALESCE(?, userName), email = COALESCE(?, email),
                 password = COALESCE(?, password) WHERE id = ?'
            );
            $update->bind_param('sssi', $changedUsername, $changedEmail, $passwordHash, $id);
            $update->execute();

            header('Location: users.php', true, 303);
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="site-header.css">
    <link rel="stylesheet" href="site-theme.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <title>Sửa người dùng - TD Sport Store</title>
    <style>
        body {
            margin: 0;
            background: #0d0d0d;
            color: #f0f0f0;
            font-family: "Segoe UI", sans-serif;
        }
        main {
            max-width: 540px;
            margin: 48px auto;
            padding: 0 20px;
        }
        form {
            display: grid;
            gap: 16px;
            padding: 24px;
            background: #141414;
            border: 1px solid #333;
            border-radius: 12px;
        }
        label {
            display: grid;
            gap: 6px;
        }
        input {
            min-width: 0;
            padding: 10px 12px;
            border: 1px solid #666;
            border-radius: 6px;
            background: #222;
            color: inherit;
            font: inherit;
        }
        small { color: #bbb; }
        .error { color: #ff9a9a; }
        .actions {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .actions a { color: inherit; }
        button {
            padding: 10px 16px;
            border: 0;
            border-radius: 6px;
            background: #c20400;
            color: white;
            font: inherit;
            cursor: pointer;
        }
    </style>
</head>
<body class="site-layout site-admin-page">
<?php require __DIR__ . '/site_header.php'; ?>
    <main>
        <h1>Sửa người dùng</h1>
        <form class="user-edit-form" method="post" action="edit_user.php?id=<?= $id ?>">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['edit_user_token'] ?>">
            <?php if ($error !== ''): ?>
                <p class="error" role="alert"><?= htmlspecialchars($error) ?></p>
            <?php endif; ?>
            <label>
                Tên đăng nhập
                <input type="text" name="username" maxlength="50" value="<?= htmlspecialchars($username) ?>"
                       <?= $isAdmin ? 'readonly' : 'required' ?>>
            </label>
            <label>
                Email
                <input type="email" name="email" maxlength="100" value="<?= htmlspecialchars($email) ?>" required>
            </label>
            <label>
                Mật khẩu mới
                <input type="password" name="password" autocomplete="new-password" minlength="6" maxlength="72">
                <small>Để trống nếu giữ mật khẩu hiện tại.</small>
            </label>
            <label>
                Xác nhận mật khẩu mới
                <input type="password" name="confirm_password" autocomplete="new-password" maxlength="72">
            </label>
            <div class="actions">
                <button type="submit">Lưu thay đổi</button>
                <a href="users.php">Quay lại</a>
            </div>
        </form>
    </main>
</body>
</html>
