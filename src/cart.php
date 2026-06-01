<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'auth.php';
requireLogin();
if (!isClient()) {
    header("Location: login.php");
    exit;
}

if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

require_once 'config/database.php';
$database = new Database();
$db = $database->getConnection();
if (!isClient()) {
    header("Location: index.php");
    exit;
}
if (isset($_GET['add'])) {
    $id = $_GET['add'];
    if (isset($_SESSION['cart'][$id])) $_SESSION['cart'][$id]++;
    else $_SESSION['cart'][$id] = 1;
    header("Location: services.php");
    exit;
}

if (isset($_GET['remove'])) {
    unset($_SESSION['cart'][$_GET['remove']]);
    header("Location: cart.php");
    exit;
}

if (isset($_GET['clear'])) {
    $_SESSION['cart'] = [];
    header("Location: cart.php");
    exit;
}

$cart_items = [];
$total = 0;
if (!empty($_SESSION['cart'])) {
    $ids = implode(',', array_keys($_SESSION['cart']));
    $stmt = $db->query("SELECT * FROM Service WHERE service_id IN ($ids)");
    $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($services as $s) {
        $qty = $_SESSION['cart'][$s['service_id']];
        $sum = $s['service_cost'] * $qty;
        $cart_items[] = ['service' => $s, 'qty' => $qty, 'sum' => $sum];
        $total += $sum;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Корзина - АИС Автосервис</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .card-glass { background: rgba(255,255,255,0.1); backdrop-filter: blur(10px); border-radius: 20px; }
        .btn-gradient { background: linear-gradient(135deg, #667eea, #764ba2); border: none; border-radius: 40px; padding: 10px 24px; color: white; }
        .btn-gradient:hover { transform: translateY(-2px); }
    </style>
</head>
<body>
<nav class="navbar navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="index.php"><i class="fas fa-wrench"></i> АИС Автосервис</a>
        <a href="services.php" class="btn btn-outline-light"><i class="fas fa-arrow-left"></i> Назад к услугам</a>
    </div>
</nav>

<div class="container mt-4">
    <h2><i class="fas fa-shopping-cart"></i> Корзина</h2>
    
    <?php if (empty($cart_items)): ?>
        <div class="alert alert-info">Корзина пуста</div>
        <a href="services.php" class="btn btn-primary">Перейти к услугам</a>
    <?php else: ?>
        <div class="card-glass p-3">
            <table class="table text-white">
                <thead>
                    <tr><th>Услуга</th><th>Цена</th><th>Кол-во</th><th>Сумма</th><th></th></tr>
                </thead>
                <tbody>
                    <?php foreach ($cart_items as $item): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($item['service']['service_name']); ?></td>
                        <td><?php echo number_format($item['service']['service_cost'], 2); ?> ₽</td>
                        <td><?php echo $item['qty']; ?></td>
                        <td class="text-success fw-bold"><?php echo number_format($item['sum'], 2); ?> ₽</td>
                        <td><a href="?remove=<?php echo $item['service']['service_id']; ?>" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></a></td>
                    </tr>
                    <?php endforeach; ?>
                    <tr class="table-active">
                        <td colspan="3" class="text-end fw-bold">Итого:</td>
                        <td class="fw-bold text-success"><?php echo number_format($total, 2); ?> ₽</td>
                        <td></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="mt-3 d-flex justify-content-between">
            <a href="?clear=1" class="btn btn-warning" onclick="return confirm('Очистить корзину?')"><i class="fas fa-trash-alt"></i> Очистить</a>
            <a href="checkout.php" class="btn btn-gradient"><i class="fas fa-check-circle"></i> Оформить заказ</a>
        </div>
    <?php endif; ?>
</div>
</body>
</html>