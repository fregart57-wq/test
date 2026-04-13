<?php
include 'functions.php';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['identifier'] ?? '');
    $password   = $_POST['password'] ?? '';
    $recaptcha  = $_POST['g-recaptcha-response'] ?? '';

    // Проверка reCAPTCHA
    if (empty($recaptcha)) {
        $errors[] = 'Пройдите проверку "Я не робот"';
    } else {
        $verify = file_get_contents('https://www.google.com/recaptcha/api/siteverify?secret=' . RECAPTCHA_SECRET_KEY . '&response=' . $recaptcha);
        $captcha_success = json_decode($verify);
        if (!$captcha_success->success) {
            $errors[] = 'Не удалось пройти проверку reCAPTCHA';
        }
    }

    if (empty($errors) && !empty($identifier) && !empty($password)) {
        $conn = get_db_connection();

        $stmt = $conn->prepare("SELECT id, name, password FROM users WHERE email = ? OR phone = ? LIMIT 1");
        $stmt->bind_param("ss", $identifier, $identifier);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                session_start();
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['name']    = $user['name'];
                $conn->close();
                header('Location: profile.php');
                exit;
            }
        }
        $errors[] = 'Неверный телефон/email или пароль';
        $conn->close();
    } elseif (empty($errors)) {
        $errors[] = 'Заполните все поля';
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Авторизация</title>
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; }
        input { width: 100%; padding: 8px; box-sizing: border-box; }
        .btn { padding: 10px 20px; background: #007bff; color: white; border: none; cursor: pointer; }
        .alert { padding: 10px; margin: 10px 0; border-radius: 5px; }
        .alert-error { background: #f8d7da; color: #721c24; }
    </style>
</head>
<body>
<div class="container">
    <h1>Авторизация</h1>
    <a href="index.php">← На главную</a>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <ul>
                <?php foreach ($errors as $e): ?>
                    <li><?= htmlspecialchars($e) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post">
        <div class="form-group">
            <label>Телефон или почта *</label>
            <input type="text" name="identifier" placeholder="+7 (999) 123-45-67 или example@mail.ru" required>
        </div>
        <div class="form-group">
            <label>Пароль *</label>
            <input type="password" name="password" required>
        </div>

        <!-- reCAPTCHA -->
        <div class="g-recaptcha" data-sitekey="<?= RECAPTCHA_SITE_KEY ?>"></div>
        <br>

        <button type="submit" class="btn">Войти</button>
    </form>

    <p>Нет аккаунта? <a href="register.php">Зарегистрироваться</a></p>
</div>
</body>
</html>