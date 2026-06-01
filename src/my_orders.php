<?php
session_start();
require_once 'auth.php';

if (!isClient()) {
    header("Location: login.php");
    exit;
}

require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

$stmt = $db->prepare("
    SELECT o.*, w.worker_name 
    FROM `Order` o
    JOIN Worker w ON o.worker_snils = w.worker_snils
    WHERE o.client_id = :client_id
    ORDER BY o.order_issue_date DESC
");
$stmt->execute([':client_id' => $_SESSION['client_id']]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Мои заказы - АИС Автосервис</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .card-glass { background: rgba(255,255,255,0.1); backdrop-filter: blur(10px); border-radius: 20px; }
    </style>
</head>
<body>
<nav class="navbar navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="index.php"><i class="fas fa-wrench"></i> АИС Автосервис</a>
        <a href="index.php" class="btn btn-outline-light">На главную</a>
    </div>
</nav>

<div class="container mt-4">
    <h2><i class="fas fa-history"></i> Мои заказы</h2>
    
    <div class="card-glass p-3 mt-3">
        <table class="table text-white">
            <thead>
                <tr><th>№ заказа</th><th>Дата</th><th>Сотрудник</th><th>Статус</th><th>Сумма</th></tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $o): ?>
                <tr>
                    <td><?php echo $o['order_id']; ?></td>
                    <td><?php echo $o['order_issue_date']; ?></td>
                    <td>
    <?php 
    if (empty($o['worker_name']) || $o['worker_name'] == 'Ð˜Ð²Ð°Ð½Ð¾Ð² Ð˜Ð²Ð°Ð½ Ð˜Ð²Ð°Ð½Ð¾Ð²Ð¸Ñ‡' || strpos($o['worker_name'], 'Ð') !== false) {
        echo '<span class="text-muted">    Не назначен </span>';
    } else {
        echo htmlspecialchars($o['worker_name']);
    }
    ?>
</td>
                    <td>
                        <span class="badge bg-<?php echo $o['order_status'] == 'Выполнен' ? 'success' : ($o['order_status'] == 'Принят' ? 'warning' : 'secondary'); ?>">
                            <?php echo $o['order_status']; ?>
                        </span>
                    </td>
                    <td class="text-success fw-bold"><?php echo number_format($o['order_summ'], 2); ?> ₽</td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($orders)): ?>
                    <tr><td colspan="5" class="text-center">У вас пока нет заказов</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>