<?php
session_start();
require_once 'config/database.php';

// Проверка авторизации
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Получение статистики
$stmt = $db->query("SELECT COUNT(*) as count FROM Client");
$clients = $stmt->fetch(PDO::FETCH_ASSOC);

$stmt = $db->query("SELECT COUNT(*) as count FROM `Order`");
$orders = $stmt->fetch(PDO::FETCH_ASSOC);

$stmt = $db->query("SELECT SUM(order_summ) as total FROM `Order` WHERE order_status = 'Выполнен' OR order_status = 'Done'");
$revenue = $stmt->fetch(PDO::FETCH_ASSOC);
$totalRevenue = $revenue['total'] ?? 0;
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>АИС «Управление автосервисом» - Главная</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<!-- Анимированный фон -->
<div class="animated-bg">
    <div class="circle"></div>
    <div class="circle"></div>
    <div class="circle"></div>
</div>

<!-- Навигационная панель -->
<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container">
        <a class="navbar-brand" href="index.php">
            <i class="fas fa-wrench"></i> АИС «Управление автосервисом»
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <?php if ($_SESSION['role'] == 'admin'): ?>
                    <li class="nav-item"><a class="nav-link" href="clients.php"><i class="fas fa-users"></i> Клиенты</a></li>
                    <li class="nav-item"><a class="nav-link" href="orders.php"><i class="fas fa-clipboard-list"></i> Заказы</a></li>
                    <li class="nav-item"><a class="nav-link" href="services.php"><i class="fas fa-tools"></i> Услуги</a></li>
                    <li class="nav-item"><a class="nav-link" href="workers.php"><i class="fas fa-user-cog"></i> Сотрудники</a></li>
                    <li class="nav-item"><a class="nav-link" href="boxes.php"><i class="fas fa-warehouse"></i> Боксы</a></li>
                    <li class="nav-item"><a class="nav-link" href="report.php"><i class="fas fa-chart-line"></i> Отчёты</a></li>
                        <li class="nav-item"><a class="nav-link" href="admin_feedback.php"><i class="fas fa-star"></i> Отзывы</a></li>
                <?php elseif ($_SESSION['role'] == 'worker'): ?>
                    <li class="nav-item"><a class="nav-link" href="orders.php"><i class="fas fa-clipboard-list"></i> Мои заказы</a></li>
                    <li class="nav-item"><a class="nav-link" href="report.php"><i class="fas fa-chart-line"></i> Отчёты</a></li>
                <?php elseif ($_SESSION['role'] == 'client'): ?>
                    <li class="nav-item"><a class="nav-link" href="services.php"><i class="fas fa-tools"></i> Услуги</a></li>
                    <li class="nav-item"><a class="nav-link" href="cart.php"><i class="fas fa-shopping-cart"></i> Корзина</a></li>
                    <li class="nav-item"><a class="nav-link" href="my_orders.php"><i class="fas fa-history"></i> Мои заказы</a></li>
                    <li class="nav-item"><a class="nav-link" href="feedback.php"><i class="fas fa-star"></i> Отзыв</a></li>
                <?php endif; ?>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                        <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($_SESSION['email']); ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><span class="dropdown-item text-muted"><i class="fas fa-tag"></i> Роль: <?php echo $_SESSION['role']; ?></span></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="logout.php"><i class="fas fa-sign-out-alt"></i> Выйти</a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- Главный контент -->
<div class="container mt-5 fade-in-up">
    <div class="row text-center text-white mb-4">
        <div class="col-12">
            <h1 class="display-4">Добро пожаловать, <?php echo htmlspecialchars($_SESSION['email']); ?>!</h1>
            <p class="lead">Система автоматизации работы станции технического обслуживания</p>
            <p class="mt-2">Вы вошли как <strong><?php echo $_SESSION['role']; ?></strong></p>
        </div>
    </div>

    <!-- Статистика -->
    <div class="row mt-3">
        <div class="col-md-4 mb-4">
            <div class="stat-card text-center">
                <i class="fas fa-users"></i>
                <h2 class="number"><?php echo $clients['count']; ?></h2>
                <p class="label">Клиентов</p>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="stat-card text-center">
                <i class="fas fa-clipboard-list"></i>
                <h2 class="number"><?php echo $orders['count']; ?></h2>
                <p class="label">Заказов</p>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="stat-card text-center">
                <i class="fas fa-ruble-sign"></i>
                <h2 class="number"><?php echo number_format($totalRevenue, 0, ',', ' '); ?> ₽</h2>
                <p class="label">Выручка</p>
            </div>
        </div>
    </div>

    <!-- Быстрый доступ -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="glass-card p-4">
                <h4 class="text-center mb-4"><i class="fas fa-compass"></i> Быстрый доступ</h4>
                <div class="row text-center">
                    <?php if ($_SESSION['role'] == 'admin'): ?>
                        <div class="col-md-3 col-sm-6 mb-3"><a href="clients.php" class="btn-outline-glass d-block"><i class="fas fa-users fa-2x d-block mb-2"></i> Клиенты</a></div>
                        <div class="col-md-3 col-sm-6 mb-3"><a href="orders.php" class="btn-outline-glass d-block"><i class="fas fa-clipboard-list fa-2x d-block mb-2"></i> Заказы</a></div>
                        <li class="nav-item"><a class="nav-link" href="create_order.php"><i class="fas fa-plus-circle"></i> Создать заказ</a></li>
                        <div class="col-md-3 col-sm-6 mb-3"><a href="services.php" class="btn-outline-glass d-block"><i class="fas fa-tools fa-2x d-block mb-2"></i> Услуги</a></div>
                        <div class="col-md-3 col-sm-6 mb-3"><a href="report.php" class="btn-outline-glass d-block"><i class="fas fa-chart-line fa-2x d-block mb-2"></i> Отчёты</a></div>
                    <?php elseif ($_SESSION['role'] == 'worker'): ?>
                        <div class="col-md-6 col-sm-12 mb-3"><a href="orders.php" class="btn-outline-glass d-block"><i class="fas fa-clipboard-list fa-2x d-block mb-2"></i> Мои заказы</a></div>
                        <div class="col-md-6 col-sm-12 mb-3"><a href="report.php" class="btn-outline-glass d-block"><i class="fas fa-chart-line fa-2x d-block mb-2"></i> Отчёты</a></div>
                    <?php elseif ($_SESSION['role'] == 'client'): ?>
                        <div class="col-md-4 col-sm-12 mb-3"><a href="services.php" class="btn-outline-glass d-block"><i class="fas fa-tools fa-2x d-block mb-2"></i> Услуги</a></div>
                        <div class="col-md-4 col-sm-12 mb-3"><a href="cart.php" class="btn-outline-glass d-block"><i class="fas fa-shopping-cart fa-2x d-block mb-2"></i> Корзина</a></div>
                        <div class="col-md-4 col-sm-12 mb-3"><a href="my_orders.php" class="btn-outline-glass d-block"><i class="fas fa-history fa-2x d-block mb-2"></i> Мои заказы</a></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Футер -->
<footer class="footer">
    <p>&copy; 2026 АИС «Управление автосервисом». Липецкий государственный технический университет</p>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>