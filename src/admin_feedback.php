<?php
session_start();
require_once 'auth.php';
requireAdmin();
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

// Все отзывы с информацией о заказе и клиенте (без сотрудника)
$stmt = $db->query("
    SELECT f.*, o.order_id, o.order_issue_date, c.client_name
    FROM Feedback f
    JOIN `Order` o ON f.order_id = o.order_id
    JOIN Client c ON o.client_id = c.client_id
    ORDER BY f.feedback_issue_date DESC
");
$feedbacks = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Статистика по оценкам
$stats = $db->query("SELECT feedback_mark, COUNT(*) as count FROM Feedback GROUP BY feedback_mark ORDER BY feedback_mark DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Отзывы клиентов - АИС Автосервис</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .card-glass { background: rgba(255,255,255,0.1); backdrop-filter: blur(10px); border-radius: 20px; }
        .table-custom { background: rgba(255,255,255,0.1); border-radius: 20px; overflow: hidden; }
        .table-custom th, .table-custom td { padding: 12px 15px; color: white; }
        .rating-5 { color: #ffc107; }
        .rating-4 { color: #ffc107; }
        .rating-3 { color: #fd7e14; }
        .rating-2 { color: #dc3545; }
        .rating-1 { color: #dc3545; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="index.php"><i class="fas fa-wrench"></i> АИС Автосервис</a>
        <div class="collapse navbar-collapse">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link" href="index.php">Главная</a></li>
                <li class="nav-item"><a class="nav-link" href="clients.php">Клиенты</a></li>
                <li class="nav-item"><a class="nav-link" href="orders.php">Заказы</a></li>
                <li class="nav-item"><a class="nav-link" href="services.php">Услуги</a></li>
                <li class="nav-item"><a class="nav-link" href="workers.php">Сотрудники</a></li>
                <li class="nav-item"><a class="nav-link" href="boxes.php">Боксы</a></li>
                <li class="nav-item"><a class="nav-link" href="report.php">Отчёты</a></li>
                <li class="nav-item"><a class="nav-link active" href="admin_feedback.php">Отзывы</a></li>
                <li class="nav-item"><a class="nav-link text-danger" href="logout.php">Выйти</a></li>
            </ul>
        </div>
    </div>
</nav>

<div class="container mt-4">
    <h2 class="text-white"><i class="fas fa-star"></i> Отзывы клиентов</h2>
    
    <!-- Статистика оценок -->
    <div class="card-glass p-3 mb-4">
        <h5 class="text-white">Статистика оценок</h5>
        <div class="row">
            <?php if (empty($stats)): ?>
                <div class="col-12 text-center text-white-50">Нет отзывов</div>
            <?php else: ?>
                <?php foreach ($stats as $s): ?>
                <div class="col-md-2 text-center">
                    <div class="rating-<?php echo $s['feedback_mark']; ?>">
                        <i class="fas fa-star fa-2x"></i>
                        <h3><?php echo $s['feedback_mark']; ?></h3>
                        <p><?php echo $s['count']; ?> отзывов</p>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Таблица отзывов -->
    <div class="table-custom">
        <table class="table mb-0">
            <thead class="bg-dark">
                <tr>
                    <th>ID отзыва</th>
                    <th>Заказ №</th>
                    <th>Клиент</th>
                    <th>Дата</th>
                    <th>Оценка</th>
                    <th>Отзыв</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($feedbacks)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-white-50">Нет отзывов</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($feedbacks as $f): ?>
                    <tr>
                        <td><?php echo $f['feedback_id']; ?></td>
                        <td><?php echo $f['order_id']; ?></td>
                        <td><?php echo htmlspecialchars($f['client_name']); ?></td>
                        <td><?php echo $f['feedback_issue_date']; ?></td>
                        <td>
                            <span class="rating-<?php echo $f['feedback_mark']; ?>">
                                <?php echo str_repeat('★', $f['feedback_mark']); ?><?php echo str_repeat('☆', 5 - $f['feedback_mark']); ?>
                                (<?php echo $f['feedback_mark']; ?>)
                            </span>
                        </td>
                        <td class="text-white-50"><?php echo nl2br(htmlspecialchars($f['feedback_characteristic'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>