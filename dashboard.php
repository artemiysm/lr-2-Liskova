<?php
require 'db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'user') {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$message = '';

// Создание заявки
if (isset($_POST['create_request'])) {
    $stmt = $mysqli->prepare("INSERT INTO requests (user_id, date_time, weight, dimensions, address_from, address_to, cargo_type) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("issssss", 
        $user_id, 
        $_POST['date_time'], 
        $_POST['weight'], 
        $_POST['dimensions'], 
        $_POST['address_from'], 
        $_POST['address_to'], 
        $_POST['cargo_type']
    );
    if ($stmt->execute()) {
        $message = "Заявка успешно отправлена!";
    }
    $stmt->close();
}

// Добавление отзыва
if (isset($_POST['add_review'])) {
    $req_id = (int)$_POST['req_id'];
    $review = $_POST['review_text'];
    $stmt = $mysqli->prepare("UPDATE requests SET review = ? WHERE id = ? AND user_id = ?");
    $stmt->bind_param("sii", $review, $req_id, $user_id);
    if ($stmt->execute()) {
        $message = "Отзыв добавлен!";
    }
    $stmt->close();
}

// Получение заявок
$stmt = $mysqli->prepare("SELECT * FROM requests WHERE user_id = ? ORDER BY id DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$requests = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Личный кабинет</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1>Кабинет</h1>
        <p><?= htmlspecialchars($_SESSION['name']) ?></p>
    </header>
    <div class="container">
        <?php if ($message): ?>
            <div class="success"><?= $message ?></div>
        <?php endif; ?>

        <div class="request-card" style="border-left-color: var(--primary);">
            <h3>Новая заявка</h3>
            <form method="POST">
                <div class="form-group">
                    <label>Дата и время</label>
                    <input type="datetime-local" name="date_time" required>
                </div>
                <div class="form-group">
                    <label>Вес (кг)</label>
                    <input type="text" name="weight" placeholder="Например: 500">
                </div>
                <div class="form-group">
                    <label>Габариты</label>
                    <input type="text" name="dimensions" placeholder="ДхШхВ">
                </div>
                <div class="form-group">
                    <label>Тип груза</label>
                    <select name="cargo_type" required>
                        <option value="Хрупкое">Хрупкое</option>
                        <option value="Скоропортящееся">Скоропортящееся</option>
                        <option value="Рефрижератор">Требуется рефрижератор</option>
                        <option value="Животные">Животные</option>
                        <option value="Жидкость">Жидкость</option>
                        <option value="Мебель">Мебель</option>
                        <option value="Мусор">Мусор</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Откуда</label>
                    <input type="text" name="address_from" required>
                </div>
                <div class="form-group">
                    <label>Куда</label>
                    <input type="text" name="address_to" required>
                </div>
                <button type="submit" name="create_request">Отправить заявку</button>
            </form>
        </div>

        <h3>Мои заявки</h3>
        <?php foreach ($requests as $req): ?>
            <?php 
                $status_class = strtolower(str_replace(' ', '-', $req['status']));
                $badge_class = 'bg-' . $status_class;
            ?>
            <div class="request-card status-<?= $status_class ?>">
                <span class="status-badge <?= $badge_class ?>"><?= $req['status'] ?></span>
                <p><strong>Груз:</strong> <?= htmlspecialchars($req['cargo_type']) ?></p>
                <p><strong>Маршрут:</strong> <?= htmlspecialchars($req['address_from']) ?> -> <?= htmlspecialchars($req['address_to']) ?></p>
                <p><strong>Дата:</strong> <?= $req['date_time'] ?></p>
                
                <?php if ($req['status'] == 'Отменена' || $req['status'] == 'В работе'): ?>
                    <?php if (empty($req['review'])): ?>
                        <details>
                            <summary style="cursor:pointer; color:var(--primary);">Оставить отзыв</summary>
                            <form method="POST" style="margin-top:10px;">
                                <input type="hidden" name="req_id" value="<?= $req['id'] ?>">
                                <textarea name="review_text" placeholder="Ваш отзыв..." style="width:100%"></textarea>
                                <button type="submit" name="add_review" style="font-size:0.8em; padding:5px;">Отправить</button>
                            </form>
                        </details>
                    <?php else: ?>
                        <p style="font-style:italic; color:#555;">Ваш отзыв: "<?= htmlspecialchars($req['review']) ?>"</p>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        
        <div style="height: 60px;"></div>
    </div>

    <nav class="nav-links">
        <a href="dashboard.php">Заявки</a>
        <a href="logout.php">Выход</a>
    </nav>
</body>
</html>