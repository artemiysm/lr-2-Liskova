<?php
// debug_register.php — Подробная отладка процесса регистрации
require 'db.php';

// Включаем отображение всех ошибок для отладки
error_reporting(E_ALL);
ini_set('display_errors', 1);

$debug = [
    'timestamp' => date('Y-m-d H:i:s'),
    'request_method' => $_SERVER['REQUEST_METHOD'],
    'post_data' => [],
    'validation' => [],
    'database_checks' => [],
    'errors' => [],
    'final_result' => null
];

// Логирование входящих данных
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $debug['post_data'] = [
        'login' => $_POST['login'] ?? null,
        'password' => $_POST['password'] ?? null,
        'password_length' => strlen($_POST['password'] ?? ''),
        'fullname' => $_POST['fullname'] ?? null,
        'phone' => $_POST['phone'] ?? null,
        'email' => $_POST['email'] ?? null,
        'raw_post' => $_POST
    ];

    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';
    $fullname = trim($_POST['fullname'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');

    // === ВАЛИДАЦИЯ ===
    $debug['validation']['login_pattern'] = [
        'value' => $login,
        'pattern' => '/^[а-яА-ЯёЁ\s]{6,}$/',
        'passed' => preg_match('/^[а-яА-ЯёЁ\s]{6,}$/', $login) === 1
    ];
    if (!$debug['validation']['login_pattern']['passed']) {
        $debug['errors'][] = "Логин: только кириллица (мин. 6 символов).";
    }

    $debug['validation']['password_length'] = [
        'value_length' => strlen($password),
        'min_required' => 6,
        'passed' => strlen($password) >= 6
    ];
    if (!$debug['validation']['password_length']['passed']) {
        $debug['errors'][] = "Пароль: мин. 6 символов.";
    }

    $debug['validation']['fullname_pattern'] = [
        'value' => $fullname,
        'pattern' => '/^[а-яА-ЯёЁ\s]+$/',
        'passed' => preg_match('/^[а-яА-ЯёЁ\s]+$/', $fullname) === 1
    ];
    if (!$debug['validation']['fullname_pattern']['passed']) {
        $debug['errors'][] = "ФИО: только кириллица и пробелы.";
    }

    $debug['validation']['phone_pattern'] = [
        'value' => $phone,
        'pattern' => '/^\+7\(\d{3}\)-\d{3}-\d{2}-\d{2}$/',
        'passed' => preg_match('/^\+7\(\d{3}\)-\d{3}-\d{2}-\d{2}$/', $phone) === 1
    ];
    if (!$debug['validation']['phone_pattern']['passed']) {
        $debug['errors'][] = "Телефон: формат +7(XXX)-XXX-XX-XX.";
    }

    $debug['validation']['email_valid'] = [
        'value' => $email,
        'passed' => filter_var($email, FILTER_VALIDATE_EMAIL) !== false
    ];
    if (!$debug['validation']['email_valid']['passed']) {
        $debug['errors'][] = "Некорректный email.";
    }

    // === ПРОВЕРКА УНИКАЛЬНОСТИ В БД ===
    if (empty($debug['errors'])) {
        try {
            $stmt = $mysqli->prepare("SELECT id, login FROM users WHERE login = ?");
            $stmt->bind_param("s", $login);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $debug['database_checks']['login_unique'] = [
                'query' => "SELECT id FROM users WHERE login = '$login'",
                'found' => $result->num_rows > 0,
                'existing_user' => $result->fetch_assoc()
            ];
            $stmt->close();

            if ($debug['database_checks']['login_unique']['found']) {
                $debug['errors'][] = "Такой логин уже занят.";
            }
        } catch (Exception $e) {
            $debug['database_checks']['error'] = $e->getMessage();
            $debug['errors'][] = "Ошибка БД при проверке логина: " . $e->getMessage();
        }
    }

    // === ПОПЫТКА ВСТАВКИ ===
    if (empty($debug['errors'])) {
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $debug['database_checks']['password_hash'] = [
                'generated' => true,
                'hash_preview' => substr($hash, 0, 20) . '...'
            ];

            $stmt = $mysqli->prepare("INSERT INTO users (login, password, fullname, phone, email) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $login, $hash, $fullname, $phone, $email);
            
            $debug['database_checks']['insert_attempt'] = [
                'query' => "INSERT INTO users (login, password, fullname, phone, email) VALUES (...)",
                'parameters' => [
                    'login' => $login,
                    'fullname' => $fullname,
                    'phone' => $phone,
                    'email' => $email
                ]
            ];

            if ($stmt->execute()) {
                $debug['final_result'] = 'SUCCESS';
                $debug['database_checks']['insert_result'] = [
                    'success' => true,
                    'inserted_id' => $mysqli->insert_id
                ];
                $stmt->close();
                
                // Не делаем редирект в debug-режиме
                // header("Location: index.php?reg=success");
                // exit;
            } else {
                $debug['final_result'] = 'DB_INSERT_ERROR';
                $debug['errors'][] = "Ошибка при регистрации: " . $mysqli->error;
                $debug['database_checks']['insert_result'] = [
                    'success' => false,
                    'error' => $mysqli->error,
                    'errno' => $mysqli->errno
                ];
            }
            $stmt->close();
        } catch (Exception $e) {
            $debug['final_result'] = 'EXCEPTION';
            $debug['errors'][] = "Исключение: " . $e->getMessage();
            $debug['database_checks']['exception'] = [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ];
        }
    } else {
        $debug['final_result'] = 'VALIDATION_FAILED';
    }
} else {
    $debug['final_result'] = 'NOT_POST_REQUEST';
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>🔍 DEBUG: Регистрация | Грузовозофф</title>
    <style>
        body { font-family: monospace; background: #1e1e1e; color: #d4d4d4; padding: 20px; }
        .section { background: #2d2d2d; border-left: 4px solid #007acc; margin: 15px 0; padding: 15px; }
        .error { color: #f48771; background: #3a1d1d; padding: 10px; border-radius: 4px; }
        .success { color: #89d185; background: #1d3a1d; padding: 10px; border-radius: 4px; }
        .warning { color: #dcdcaa; background: #3a3a1d; padding: 10px; border-radius: 4px; }
        pre { background: #111; padding: 10px; overflow-x: auto; border-radius: 4px; }
        .passed { color: #89d185; }
        .failed { color: #f48771; }
        h2 { border-bottom: 1px solid #444; padding-bottom: 8px; }
        .nav { margin-bottom: 20px; }
        .nav a { color: #569cd6; margin-right: 15px; text-decoration: none; }
        .nav a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="nav">
        <a href="debug_register.php">🔁 Регистрация</a>
        <a href="debug_auth.php">🔐 Авторизация</a>
        <a href="register.php">📝 Обычная регистрация</a>
        <a href="index.php">🏠 На главную</a>
    </div>

    <h1>🔍 Отладка регистрации</h1>
    <p><strong>Время:</strong> <?= $debug['timestamp'] ?></p>
    <p><strong>Метод запроса:</strong> <?= $debug['request_method'] ?></p>

    <?php if ($debug['final_result'] === 'SUCCESS'): ?>
        <div class="success">✅ Регистрация прошла успешно!</div>
    <?php elseif ($debug['final_result']): ?>
        <div class="warning">⚠️ Результат: <?= htmlspecialchars($debug['final_result']) ?></div>
    <?php endif; ?>

    <?php if (!empty($debug['errors'])): ?>
        <div class="section">
            <h2>❌ Ошибки (<?= count($debug['errors']) ?>)</h2>
            <?php foreach ($debug['errors'] as $err): ?>
                <div class="error">• <?= htmlspecialchars($err) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="section">
        <h2>📥 POST-данные</h2>
        <pre><?= htmlspecialchars(print_r($debug['post_data'], true)) ?></pre>
    </div>

    <div class="section">
        <h2>✅ Валидация</h2>
        <pre><?= htmlspecialchars(print_r($debug['validation'], true)) ?></pre>
    </div>

    <div class="section">
        <h2>🗄️ Проверки базы данных</h2>
        <pre><?= htmlspecialchars(print_r($debug['database_checks'], true)) ?></pre>
    </div>

    <div class="section">
        <h2>🎯 Итоговый статус</h2>
        <pre>
Финальный результат: <?= $debug['final_result'] ?>
Всего ошибок: <?= count($debug['errors']) ?>
Готов к вставке: <?= (empty($debug['errors']) && $debug['final_result'] !== 'SUCCESS') ? 'ДА' : 'НЕТ' ?>
        </pre>
    </div>

    <form method="POST" style="margin-top:20px;">
        <h3>🧪 Быстрый тест</h3>
        <input type="text" name="login" placeholder="Логин" value="тестпользователь"><br><br>
        <input type="password" name="password" placeholder="Пароль" value="123456"><br><br>
        <input type="text" name="fullname" placeholder="ФИО" value="Иванов Иван Иванович"><br><br>
        <input type="text" name="phone" placeholder="Телефон" value="+7(999)-123-45-67"><br><br>
        <input type="email" name="email" placeholder="Email" value="test@example.com"><br><br>
        <button type="submit">🚀 Отправить тестовые данные</button>
    </form>
</body>
</html>