<?php
include 'functions.php';

if (!is_authenticated()) {
    session_start();
    $_SESSION['error'] = 'Для доступа к профилю необходимо авторизоваться';
    header('Location: index.php');
    exit;
}

$conn = get_db_connection();
$user = get_current_user_data($conn);
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name'] ?? $user['name']);
    $phone = trim($_POST['phone'] ?? $user['phone']);
    $email = trim($_POST['email'] ?? $user['email']);
    $pass  = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';

    if (!empty($pass) && $pass !== $pass2) {
        $errors[] = 'Пароли не совпадают';
    }

    if (empty($errors)) {
        $updateFields = [];
        $params = [];
        $types = '';

        $updateFields[] = "name = ?";
        $params[] = $name;
        $types .= 's';

        if ($phone !== $user['phone']) {
            $stmt = $conn->prepare("SELECT id FROM users WHERE phone = ? AND id != ?");
            $stmt->bind_param("si", $phone, $user['id']);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $errors[] = 'Этот телефон уже занят другим пользователем';
            } else {
                $updateFields[] = "phone = ?";
                $params[] = $phone;
                $types .= 's';
            }
        }

        if ($email !== $user['email']) {
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->bind_param("si", $email, $user['id']);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $errors[] = 'Эта почта уже занята другим пользователем';
            } else {
                $updateFields[] = "email = ?";
                $params[] = $email;
                $types .= 's';
            }
        }

        if (!empty($pass)) {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $updateFields[] = "password = ?";
            $params[] = $hash;
            $types .= 's';
        }

        if (empty($errors) && !empty($updateFields)) {
            $sql = "UPDATE users SET " . implode(', ', $updateFields) . " WHERE id = ?";
            $params[] = $user['id'];
            $types .= 'i';

            $stmt = $conn->prepare($sql);
            $stmt->bind_param($types, ...$params);

            if ($stmt->execute()) {
                $success = 'Данные успешно обновлены!';
                $_SESSION['name'] = $name;
                $user = get_current_user_data($conn);
            } else {
                $errors[] = 'Ошибка обновления: ' . $conn->error;
            }
        }
    }
    $conn->close();
} else {
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Профиль</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; }
        input { width: 100%; padding: 8px; box-sizing: border-box; }
        .btn { padding: 10px 20px; background: #007bff; color: white; border: none; cursor: pointer; }
        .readonly { background: #f4f4f4; }
        .alert { padding: 10px; margin: 10px 0; border-radius: 5px; }
        .alert-success { background: #d4edda; color: #155724; }
        .alert-error { background: #f8d7da; color: #721c24; }
    </style>
</head>
<body>
<div class="container">
    <h1>Личный профиль</h1>
    <a href="index.php">← На главную</a> |
    <a href="logout.php">Выйти</a>

    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <ul><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <form method="post">
        <div class="form-group">
            <label>Логин (нельзя изменить)</label>
            <input type="text" value="<?= htmlspecialchars($user['login']) ?>" class="readonly" readonly>
        </div>
        <div class="form-group">
            <label>Имя *</label>
            <input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>" required>
        </div>
        <div class="form-group">
            <label>Телефон *</label>
            <input type="tel" name="phone" value="<?= htmlspecialchars($user['phone']) ?>" required>
        </div>
        <div class="form-group">
            <label>Почта *</label>
            <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
        </div>

        <h3>Смена пароля (оставьте пустым, если не хотите менять)</h3>
        <div class="form-group">
            <label>Новый пароль</label>
            <input type="password" name="password">
        </div>
        <div class="form-group">
            <label>Повтор нового пароля</label>
            <input type="password" name="password2">
        </div>

        <button type="submit" class="btn">Сохранить изменения</button>
    </form>
</div>
</body>
</html>