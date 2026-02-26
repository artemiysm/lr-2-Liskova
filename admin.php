<?php
require 'db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit;
}

// Удаление
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $mysqli->prepare("DELETE FROM requests WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    header("Location: admin.php");
    exit;
}

// Смена статуса
if (isset($_POST['change_status'])) {
    $status = $_POST['status'];
    $req_id = (int)$_POST['req_id'];
    $stmt = $mysqli->prepare("UPDATE requests SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $req_id);
    $stmt->execute();
    $stmt->close();
    header("Location: admin.php");
    exit;
}

// Получение всех заявок
$result = $mysqli->query("SELECT r.*, u.fullname, u.phone FROM requests r JOIN users u ON r.user_id = u.id ORDER BY r.id DESC");
$requests = $result->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Админ-панель</title>
    <link rel="stylesheet" href="style.css">
    <style>
        header { border-bottom-color: var(--danger); }
        .admin-btn { background-color: var(--danger); margin-top: 5px; display: block; text-align: center; text-decoration: none; color: white; padding: 5px; border-radius: 4px; }
    </style>
</head>
<body>
    <header>
        <h1>Админка</h1>
        <p>Управление заявками</p>
    </header>
    <div class="container">
        <?php foreach ($requests as $req): ?>
            <?php 
                $status_class = strtolower(str_replace(' ', '-', $req['status']));
                $badge_class = 'bg-' . $status_class;
            ?>
            <div class="request-card status-<?= $status_class ?>">
                <div style="display:flex; justify-content:space-between;">
                    <strong>ID: <?= $req['id'] ?></strong>
                    <span class="status-badge <?= $badge_class ?>"><?= $req['status'] ?></span>
                </div>
                <p><strong>Клиент:</strong> <?= htmlspecialchars($req['fullname']) ?> (<?= htmlspecialchars($req['phone']) ?>)</p>
                <p><strong>Груз:</strong> <?= htmlspecialchars($req['cargo_type']) ?> (<?= htmlspecialchars($req['weight']) ?>)</p>
                <p><strong>Маршрут:</strong> <?= htmlspecialchars($req['address_from']) ?> -> <?= htmlspecialchars($req['address_to']) ?></p>
                
                <form method="POST" style="margin-top:10px; border-top:1px solid #eee; padding-top:10px;">
                    <input type="hidden" name="req_id" value="<?= $req['id'] ?>">
                    <select name="status" style="width:70%; display:inline-block;">
                        <option value="Новая" <?= $req['status'] == 'Новая' ? 'selected' : '' ?>>Новая</option>
                        <option value="В работе" <?= $req['status'] == 'В работе' ? 'selected' : '' ?>>В работе</option>
                        <option value="Отменена" <?= $req['status'] == 'Отменена' ? 'selected' : '' ?>>Отменена</option>
                    </select>
                    <button type="submit" name="change_status" style="width:25%; padding:5px; display:inline-block;">OK</button>
                </form>
                
                <a href="?delete=<?= $req['id'] ?>" onclick="return confirm('Удалить заявку?')" class="admin-btn">Удалить</a>
            </div>
        <?php endforeach; ?>
        
        <div style="height: 60px;"></div>
    </div>
    <nav class="nav-links">
        <a href="admin.php">Все заявки</a>
        <a href="logout.php">Выход</a>
    </nav>
</body>
</html>