<?php
require_once 'config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$success = $_SESSION['success'] ?? '';
$error   = $_SESSION['error']   ?? '';
unset($_SESSION['success'], $_SESSION['error']);
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Главная страница</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; line-height: 1.6; }
        .container { max-width: 800px; margin: 0 auto; }
        a { color: #007bff; text-decoration: none; }
        a:hover { text-decoration: underline; }
        .alert { padding: 12px; margin: 15px 0; border-radius: 5px; }
        .alert-success { background: #d4edda; color: #155724; }
        .alert-error   { background: #f8d7da; color: #721c24; }
    </style>
</head>
<body>
<div class="container">
    <h1>Главная страница</h1>

    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="nav">
        <?php if (isset($_SESSION['user_id'])): ?>
            <p>Добро пожаловать, <strong><?= htmlspecialchars($_SESSION['name'] ?? 'Пользователь') ?></strong>!</p>
            <a href="profile.php">Перейти в профиль</a> |
            <a href="logout.php">Выйти</a>
        <?php else: ?>
            <a href="register.php">Регистрация</a> |
            <a href="login.php">Авторизация</a>
        <?php endif; ?>
    </div>

    <p>Это главная страница сайта. Для доступа к профилю необходимо авторизоваться.</p>
</div>
</body>
</html>