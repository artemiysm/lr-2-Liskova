<?php
// debug_auth.php — Подробная отладка процесса авторизации
session_start();
require 'db.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

$debug = [
    'timestamp' => date('Y-m-d H:i:s'),
    'session_before' => $_SESSION ?? [],
    'request_method' => $_SERVER['REQUEST_METHOD'],
    'post_data' => [],
    'database_lookup' => [],
    'password_check' => [],
    'session_after' => [],
    'errors' => [],
    'final_result' => null
];

// Проверка: если уже авторизован
if (isset($_SESSION['user_id']) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $debug['final_result'] = 'ALREADY_AUTHENTICATED';
    $debug['redirect_target'] = ($_SESSION['role'] == 'admin') ? 'admin.php' : 'dashboard.php';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    $debug['post_data'] = [
        'login' => $login,
        'password_provided' => !empty($password),
        'password_length' => strlen($password),
        'raw_post' => $_POST
    ];

    // === ПОИСК ПОЛЬЗОВАТЕЛЯ В БД ===
    try {
        $stmt = $mysqli->prepare("SELECT id, login, password, fullname, role FROM users WHERE login = ?");
        $stmt->bind_param("s", $login);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $debug['database_lookup'] = [
            'query' => "SELECT ... FROM users WHERE login = '$login'",
            'found' => $result->num_rows > 0,
            'rows_count' => $result->num_rows
        ];

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            $debug['database_lookup']['user_data'] = [
                'id' => $user['id'],
                'login' => $user['login'],
                'fullname' => $user['fullname'],
                'role' => $user['role'],
                'password_hash_stored' => substr($user['password'], 0, 20) . '...'
            ];

            // === ПРОВЕРКА ПАРОЛЯ ===
            $passwordValid = password_verify($password, $user['password']);
            $debug['password_check'] = [
                'password_verify_result' => $passwordValid,
                'hash_algorithm' => password_get_info($user['password'])['algoName'] ?? 'unknown'
            ];

            if ($passwordValid) {
                // === УСПЕШНАЯ АВТОРИЗАЦИЯ ===
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['name'] = $user['fullname'];
                
                $debug['session_after'] = $_SESSION;
                $debug['final_result'] = 'AUTH_SUCCESS';
                $debug['redirect_target'] = ($user['role'] == 'admin') ? 'admin.php' : 'dashboard.php';
            } else {
                $debug['final_result'] = 'WRONG_PASSWORD';
                $debug['errors'][] = "Неверный пароль для пользователя '$login'";
            }
        } else {
            $debug['final_result'] = 'USER_NOT_FOUND';
            $debug['errors'][] = "Пользователь с логином '$login' не найден";
        }
        $stmt->close();
    } catch (Exception $e) {
        $debug['final_result'] = 'DATABASE_ERROR';
        $debug['errors'][] = "Ошибка БД: " . $e->getMessage();
        $debug['database_lookup']['exception'] = [
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine()
        ];
    }
} else {
    if (!isset($debug['final_result'])) {
        $debug['final_result'] = 'WAITING_FOR_POST';
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>🔍 DEBUG: Авторизация | Грузовозофф</title>
    <style>
        body { font-family: monospace; background: #1e1e1e; color: #d4d4d4; padding: 20px; }
        .section { background: #2d2d2d; border-left: 4px solid #569cd6; margin: 15px 0; padding: 15px; }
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
        .redirect { color: #4fc1ff; }
    </style>
</head>
<body>
    <div class="nav">
        <a href="debug_register.php">🔁 Регистрация</a>
        <a href="debug_auth.php">🔐 Авторизация</a>
        <a href="index.php">🚪 Обычный вход</a>
        <a href="register.php">📝 Регистрация</a>
    </div>

    <h1>🔐 Отладка авторизации</h1>
    <p><strong>Время:</strong> <?= $debug['timestamp'] ?></p>
    <p><strong>Метод запроса:</strong> <?= $debug['request_method'] ?></p>

    <?php if ($debug['final_result'] === 'AUTH_SUCCESS'): ?>
        <div class="success">✅ Авторизация успешна! Редирект: <span class="redirect"><?= $debug['redirect_target'] ?></span></div>
    <?php elseif ($debug['final_result'] === 'ALREADY_AUTHENTICATED'): ?>
        <div class="success">✅ Уже авторизован! Редирект: <span class="redirect"><?= $debug['redirect_target'] ?></span></div>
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
        <h2>🗂️ Сессия ДО обработки</h2>
        <pre><?= htmlspecialchars(print_r($debug['session_before'], true)) ?></pre>
    </div>

    <?php if ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
    <div class="section">
        <h2>📥 POST-данные</h2>
        <pre><?= htmlspecialchars(print_r($debug['post_data'], true)) ?></pre>
    </div>

    <div class="section">
        <h2>🗄️ Поиск в базе данных</h2>
        <pre><?= htmlspecialchars(print_r($debug['database_lookup'], true)) ?></pre>
    </div>

    <?php if (isset($debug['password_check'])): ?>
    <div class="section">
        <h2>🔑 Проверка пароля</h2>
        <pre><?= htmlspecialchars(print_r($debug['password_check'], true)) ?></pre>
        <p>
            <strong>Статус:</strong> 
            <span class="<?= $debug['password_check']['password_verify_result'] ? 'passed' : 'failed' ?>">
                <?= $debug['password_check']['password_verify_result'] ? '✅ Пароль верный' : '❌ Пароль неверный' ?>
            </span>
        </p>
    </div>
    <?php endif; ?>

    <?php if (!empty($debug['session_after'])): ?>
    <div class="section">
        <h2>🗂️ Сессия ПОСЛЕ авторизации</h2>
        <pre><?= htmlspecialchars(print_r($debug['session_after'], true)) ?></pre>
    </div>
    <?php endif; ?>
    <?php endif; ?>

    <div class="section">
        <h2>🎯 Итоговый статус</h2>
        <pre>
Финальный результат: <?= $debug['final_result'] ?>
<?= isset($debug['redirect_target']) ? 'Цель редиректа: ' . $debug['redirect_target'] : '' ?>
Всего ошибок: <?= count($debug['errors']) ?>
        </pre>
    </div>

    <form method="POST" style="margin-top:20px;">
        <h3>🧪 Быстрый тест входа</h3>
        <input type="text" name="login" placeholder="Логин" value="admin"><br><br>
        <input type="password" name="password" placeholder="Пароль" value="123456"><br><br>
        <button type="submit">🚀 Проверить вход</button>
    </form>

    <?php if (isset($_SESSION['user_id'])): ?>
    <div style="margin-top:20px;">
        <a href="logout.php" style="color:#f48771;">🚪 Выйти из системы (сброс сессии)</a>
    </div>
    <?php endif; ?>
</body>
</html>