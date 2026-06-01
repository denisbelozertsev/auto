<?php
session_start();
require_once 'auth.php';
require_once 'config/database.php';

if (!isClient()) {
    header("Location: login.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();

$error = '';
$success = '';

// Получаем выполненные заказы клиента, на которые ещё нет отзыва
$stmt = $db->prepare("
    SELECT o.order_id, o.order_issue_date 
    FROM `Order` o
    LEFT JOIN Feedback f ON o.order_id = f.order_id
    WHERE o.client_id = :client_id 
    AND o.order_status = 'Выполнен'
    AND f.feedback_id IS NULL
    ORDER BY o.order_issue_date DESC
");
$stmt->execute([':client_id' => $_SESSION['client_id']]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $order_id = $_POST['order_id'];
    $mark = $_POST['mark'];
    $characteristic = $_POST['characteristic'];
    
    $stmt = $db->prepare("INSERT INTO Feedback (order_id, feedback_issue_date, feedback_mark, feedback_characteristic) VALUES (:oid, CURDATE(), :mark, :char)");
    $stmt->execute([':oid' => $order_id, ':mark' => $mark, ':char' => $characteristic]);
    $success = "Спасибо за ваш отзыв!";
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Оставить отзыв - АИС Автосервис</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .form-card { background: rgba(255,255,255,0.1); backdrop-filter: blur(10px); border-radius: 20px; padding: 30px; max-width: 600px; margin: 30px auto; }
        .form-control, .form-select { background: rgba(255,255,255,0.9); border: none; border-radius: 10px; padding: 10px 15px; }
        .btn-gradient { background: linear-gradient(135deg, #667eea, #764ba2); border: none; border-radius: 40px; padding: 10px 24px; color: white; }
        h2, label { color: white; }
    </style>
</head>
<body>

<nav class="navbar navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="index.php"><i class="fas fa-wrench"></i> АИС Автосервис</a>
        <a href="my_orders.php" class="btn btn-outline-light">Мои заказы</a>
    </div>
</nav>

<div class="container">
    <div class="form-card">
        <h2 class="text-center mb-4"><i class="fas fa-star"></i> Оставить отзыв</h2>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?> <a href="index.php">На главную</a></div>
        <?php endif; ?>
        
        <?php if (empty($orders)): ?>
            <div class="alert alert-info">У вас нет выполненных заказов, на которые можно оставить отзыв.</div>
        <?php else: ?>
            <form method="POST">
                <div class="mb-3">
                    <label>Выберите заказ</label>
                    <select name="order_id" class="form-select" required>
                        <option value="">-- Выберите заказ --</option>
                        <?php foreach ($orders as $o): ?>
                            <option value="<?php echo $o['order_id']; ?>">Заказ №<?php echo $o['order_id']; ?> от <?php echo $o['order_issue_date']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label>Оценка</label>
                    <select name="mark" class="form-select" required>
                        <option value="5">5 - Отлично</option>
                        <option value="4">4 - Хорошо</option>
                        <option value="3">3 - Удовлетворительно</option>
                        <option value="2">2 - Плохо</option>
                        <option value="1">1 - Ужасно</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label>Ваш отзыв</label>
                    <textarea name="characteristic" class="form-control" rows="5" placeholder="Расскажите о качестве обслуживания..." required></textarea>
                </div>
                <button type="submit" class="btn-gradient w-100"><i class="fas fa-paper-plane"></i> Отправить отзыв</button>
            </form>
        <?php endif; ?>
    </div>
</div>

</body>
</html>