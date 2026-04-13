<?php
include 'functions.php';
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $name  = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';

    if (empty($login)) $errors[] = 'Укажите логин';
    if (empty($name))  $errors[] = 'Укажите имя';
    if (empty($phone)) $errors[] = 'Укажите телефон';
    if (empty($email)) $errors[] = 'Укажите почту';
    if (empty($pass))  $errors[] = 'Укажите пароль';
    if ($pass !== $pass2) $errors[] = 'Пароли не совпадают';

    if (empty($errors)) {
        $conn = get_db_connection();
        $stmt = $conn->prepare("SELECT id FROM users WHERE login = ?");
        $stmt->bind_param("s", $login);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) $errors[] = 'Логин уже занят';

        $stmt = $conn->prepare("SELECT id FROM users WHERE phone = ?");
        $stmt->bind_param("s", $phone);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) $errors[] = 'Телефон уже зарегистрирован';

        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) $errors[] = 'Почта уже зарегистрирована';

        if (empty($errors)) {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (login, name, phone, email, password) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $login, $name, $phone, $email, $hash);

            if ($stmt->execute()) {
                $success = 'Регистрация прошла успешно! Теперь вы можете авторизоваться.';
                $login = $name = $phone = $email = '';
            } else {
                $errors[] = 'Ошибка при регистрации: ' . $conn->error;
            }
        }
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Регистрация</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; }
        input { width: 100%; padding: 8px; box-sizing: border-box; }
        .btn { padding: 10px 20px; background: #007bff; color: white; border: none; cursor: pointer; }
        .alert { padding: 10px; margin: 10px 0; border-radius: 5px; }
        .alert-error { background: #f8d7da; color: #721c24; }
        .alert-success { background: #d4edda; color: #155724; }
    </style>
</head>
<body>
<div class="container">
    <h1>Регистрация</h1>
    <a href="index.php">← На главную</a>

    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <p><a href="login.php">Перейти к авторизации</a></p>
    <?php endif; ?>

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
            <label>Логин *</label>
            <input type="text" name="login" value="<?= htmlspecialchars($login ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label>Имя *</label>
            <input type="text" name="name" value="<?= htmlspecialchars($name ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label>Телефон *</label>
            <input type="tel" name="phone" value="<?= htmlspecialchars($phone ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label>Почта (email) *</label>
            <input type="email" name="email" value="<?= htmlspecialchars($email ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label>Пароль *</label>
            <input type="password" name="password" required>
        </div>
        <div class="form-group">
            <label>Повтор пароля *</label>
            <input type="password" name="password2" required>
        </div>
        <button type="submit" class="btn">Зарегистрироваться</button>
    </form>
</div>
</body>
</html>