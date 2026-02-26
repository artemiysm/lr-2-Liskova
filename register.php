<?php
require 'db.php';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $login = trim($_POST['login']);
    $password = $_POST['password'];
    $fullname = trim($_POST['fullname']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);

    // Валидация
    if (!preg_match('/^[а-яА-ЯёЁ\s]{6,}$/u', $login)) {
    $errors[] = "Логин: только кириллица (мин. 6 символов).";
    }
    if (strlen($password) < 6) {
        $errors[] = "Пароль: мин. 6 символов.";
    }
    if (!preg_match('/^[а-яА-ЯёЁ\s]+$/u', $fullname)) {
        $errors[] = "ФИО: только кириллица и пробелы.";
    }
    if (!preg_match('/^\+7\(\d{3}\)-\d{3}-\d{2}-\d{2}$/', $phone)) {
        $errors[] = "Телефон: формат +7(XXX)-XXX-XX-XX.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Некорректный email.";
    }

    // Проверка уникальности
    $stmt = $mysqli->prepare("SELECT id FROM users WHERE login = ?");
    $stmt->bind_param("s", $login);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $errors[] = "Такой логин уже занят.";
    }
    $stmt->close();

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $mysqli->prepare("INSERT INTO users (login, password, fullname, phone, email) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $login, $hash, $fullname, $phone, $email);
        
        if ($stmt->execute()) {
            header("Location: index.php?reg=success");
            exit;
        } else {
            $errors[] = "Ошибка при регистрации: " . $mysqli->error;
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация | Грузовозофф</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1>Грузовозофф</h1>
        <p>Регистрация</p>
    </header>
    <div class="container">
        <?php if(isset($_GET['reg']) && $_GET['reg'] == 'success'): ?>
            <div class="success">Успешно! Теперь войдите.</div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>Логин (Кириллица, >6 зн.)</label>
                <input type="text" name="login" required value="<?= htmlspecialchars($_POST['login'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Пароль (>6 зн.)</label>
                <input type="password" name="password" required>
            </div>
            <div class="form-group">
                <label>ФИО</label>
                <input type="text" name="fullname" required value="<?= htmlspecialchars($_POST['fullname'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Телефон (+7...)</label>
                <input type="text" name="phone" placeholder="+7(XXX)-XXX-XX-XX" required value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>

            <?php foreach($errors as $err): ?>
                <div class="error"><?= $err ?></div>
            <?php endforeach; ?>

            <button type="submit">Зарегистрироваться</button>
        </form>
        <p style="text-align:center; margin-top:15px;">
            <a href="index.php">Уже есть аккаунт? Войти</a>
        </p>
    </div>
</body>
</html>