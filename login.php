<?php
session_start();
require_once 'db.php';

$reviewProduct = filter_input(
    $_SERVER['REQUEST_METHOD'] === 'POST' ? INPUT_POST : INPUT_GET,
    'review_product',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if (isset($_POST['username'], $_POST['password'])) {
    $username = filter_input(INPUT_POST, 'username') ?? '';
    $password = filter_input(INPUT_POST, 'password') ?? '';
    $lookup = $conn->prepare(
        'SELECT password, password = ? AS legacy_password_matches FROM users WHERE userName = ?'
    );
    $lookup->bind_param('ss', $password, $username);
    $lookup->execute();
    $users = $lookup->get_result();

    while ($user = $users->fetch_assoc()) {
        $storedPassword = $user['password'];
        $matches = password_get_info($storedPassword)['algo'] === null
            ? (bool) $user['legacy_password_matches']
            : password_verify($password, $storedPassword);
        if ($matches) {
            session_regenerate_id(true);
            $_SESSION['username'] = $username;
            $returnUrl = $reviewProduct ? 'products_detail.php?id=' . $reviewProduct . '#review-form' : 'index.php';
            header('Location: ' . $returnUrl);
            exit;
        }
    }

    $error_msg = 'Sai tên đăng nhập hoặc mật khẩu!';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="site-header.css">
    <link rel="stylesheet" href="site-theme.css">
    <title>Đăng nhập - TD Sport Store HUMG</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-blue: #f5ed11d0;
            --primary-red: #e10600;
            --dark-bg: #f7f7f4dd;
            --card-bg: #111;
            --text-light: #f0f0f0;
            --text-gray: #aaa;
            --gradient-blue: linear-gradient(135deg, #f0f414ff 0%, #fcf807ee 100%);
            --gradient-red: linear-gradient(135deg, #e10600 0%, #a80000 100%);
        }

        body {
            background: var(--dark-bg);
            color: var(--text-light);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
        }

        .login-container {
            background: var(--card-bg);
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.7);
            width: 350px;
            text-align: center;
        }

        .login-container h1 {
            font-size: 2rem;
            margin-bottom: 20px;
            background: var(--gradient-blue);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .login-container input[type="text"],
        .login-container input[type="password"] {
            width: 100%;
            padding: 12px;
            margin: 10px 0;
            border-radius: 8px;
            border: 1px solid #333;
            background: #222;
            color: var(--text-light);
            font-size: 1rem;
            transition: all 0.3s;
        }

        .login-container input[type="text"]:focus,
        .login-container input[type="password"]:focus {
            border-color: var(--primary-blue);
            outline: none;
            box-shadow: 0 0 10px rgba(31, 95, 255, 0.5);
        }

        .login-container input[type="submit"] {
            width: 100%;
            padding: 12px;
            margin-top: 20px;
            border: none;
            border-radius: 30px;
            font-size: 1rem;
            font-weight: bold;
            background: var(--gradient-blue);
            color: white;
            cursor: pointer;
            transition: all 0.3s;
        }

        .login-container input[type="submit"]:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(31, 95, 255, 0.5);
        }

        .login-container p {
            margin-top: 15px;
            font-size: 0.9rem;
        }

        .login-container a {
            color: var(--primary-blue);
            text-decoration: none;
        }

        .login-container a:hover {
            text-decoration: underline;
        }

        .error-msg {
            color: var(--primary-red);
            margin-bottom: 15px;
        }
    </style>
</head>
<body class="site-layout site-auth-page">
<?php require __DIR__ . '/site_header.php'; ?>
    <main class="site-auth-content">
        <div class="login-container">
            <h1>Đăng nhập</h1>
            <?php if(isset($error_msg)) echo "<p class='error-msg'>$error_msg</p>"; ?>
            <form action="login.php" method="post">
                <?php if ($reviewProduct): ?>
                    <input type="hidden" name="review_product" value="<?= $reviewProduct ?>">
                <?php endif; ?>
                <input type="text" name="username" placeholder="Tên đăng nhập" required><br>
                <input type="password" name="password" placeholder="Mật khẩu" required><br>
                <input type="submit" value="Đăng nhập">
            </form>
            <p><a href="register.php">Chưa có tài khoản? Đăng ký</a></p>
        </div>
    </main>
</body>
</html>
