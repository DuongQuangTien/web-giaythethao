<?php
session_start();
include("db.php");

if(!empty($_POST['username']) &&
   !empty($_POST['password']) &&
   !empty($_POST['email'])){

    $u = $_POST['username'];
    $p = $_POST['password'];
    $e = $_POST['email'];

    $sql = "INSERT INTO users(username, password, email)
            VALUES('$u', '$p', '$e')";
    mysqli_query($conn, $sql);

    header("location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="site-header.css">
    <link rel="stylesheet" href="site-theme.css">
    <title>Đăng ký - Gundam Store HUMG</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-blue: #1f5fff;
            --primary-red: #e10600;
            --dark-bg: #0d0d0d;
            --card-bg: #111;
            --text-light: #f0f0f0;
            --text-gray: #aaa;
            --gradient-blue: linear-gradient(135deg, #1f5fff 0%, #0a3d9f 100%);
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

        .register-container {
            background: var(--card-bg);
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.7);
            width: 350px;
            text-align: center;
        }

        .register-container h1 {
            font-size: 2rem;
            margin-bottom: 20px;
            background: var(--gradient-blue);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .register-container input[type="text"],
        .register-container input[type="password"],
        .register-container input[type="email"] {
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

        .register-container input[type="text"]:focus,
        .register-container input[type="password"]:focus,
        .register-container input[type="email"]:focus {
            border-color: var(--primary-blue);
            outline: none;
            box-shadow: 0 0 10px rgba(31, 95, 255, 0.5);
        }

        .register-container input[type="submit"] {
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

        .register-container input[type="submit"]:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(31, 95, 255, 0.5);
        }

        .register-container p {
            margin-top: 15px;
            font-size: 0.9rem;
        }

        .register-container a {
            color: var(--primary-blue);
            text-decoration: none;
        }

        .register-container a:hover {
            text-decoration: underline;
        }

    </style>
</head>
<body class="site-layout site-auth-page">
<?php require __DIR__ . '/site_header.php'; ?>
    <main class="site-auth-content">
        <div class="register-container">
            <h1>Đăng ký tài khoản</h1>
            <form action="register.php" method="post">
                <input type="text" name="username" placeholder="Tên đăng nhập" required><br>
                <input type="text" name="password" placeholder="Mật khẩu" required><br>
                <input type="email" name="email" placeholder="Email" required><br>
                <input type="submit" value="Đăng ký">
            </form>
            <p><a href="login.php">Đã có tài khoản? Đăng nhập</a></p>
        </div>
    </main>
</body>
</html>