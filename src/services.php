<?php
session_start();
require_once 'auth.php';
require_once 'config/database.php';

requireLogin();

$database = new Database();
$db = $database->getConnection();

// Добавление услуги (только для админа)
if (isAdmin() && $_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add'])) {
    $stmt = $db->prepare("INSERT INTO Service (service_name, service_description, service_cost) VALUES (:name, :desc, :cost)");
    $stmt->execute([':name' => $_POST['name'], ':desc' => $_POST['desc'], ':cost' => $_POST['cost']]);
    header("Location: services.php");
    exit;
}

// Удаление услуги (только для админа) - ДОЛЖНО БЫТЬ ПЕРЕД ВЫВОДОМ ТАБЛИЦЫ
if (isAdmin() && isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $db->prepare("DELETE FROM Service WHERE service_id = :id");
    $stmt->execute([':id' => $id]);
    header("Location: services.php");
    exit;
}

$services = $db->query("SELECT * FROM Service ORDER BY service_name")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Услуги - АИС Автосервис</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .btn-delete {
            background: rgba(249,65,68,0.2);
            border: 1px solid rgba(249,65,68,0.3);
            color: #f94144;
            border-radius: 40px;
            padding: 5px 12px;
            text-decoration: none;
            display: inline-block;
            font-size: 0.75rem;
        }
        .btn-delete:hover {
            background: rgba(249,65,68,0.4);
            color: #f94144;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="index.php"><i class="fas fa-wrench"></i> АИС «Управление автосервисом»</a>
        <div class="collapse navbar-collapse">
            <ul class="navbar-nav ms-auto">
                <?php if (isAdmin()): ?>
                    <li class="nav-item"><a class="nav-link" href="clients.php"><i class="fas fa-users"></i> Клиенты</a></li>
                    <li class="nav-item"><a class="nav-link" href="orders.php"><i class="fas fa-clipboard-list"></i> Заказы</a></li>
                    <li class="nav-item"><a class="nav-link active" href="services.php"><i class="fas fa-tools"></i> Услуги</a></li>
                    <li class="nav-item"><a class="nav-link" href="workers.php"><i class="fas fa-user-cog"></i> Сотрудники</a></li>
                    <li class="nav-item"><a class="nav-link" href="boxes.php"><i class="fas fa-warehouse"></i> Боксы</a></li>
                    <li class="nav-item"><a class="nav-link" href="report.php"><i class="fas fa-chart-line"></i> Отчёты</a></li>
                <?php elseif (isClient()): ?>
                    <li class="nav-item"><a class="nav-link active" href="services.php"><i class="fas fa-tools"></i> Услуги</a></li>
                    <li class="nav-item"><a class="nav-link" href="cart.php"><i class="fas fa-shopping-cart"></i> Корзина</a></li>
                    <li class="nav-item"><a class="nav-link" href="my_orders.php"><i class="fas fa-history"></i> Мои заказы</a></li>
                <?php endif; ?>
                <li class="nav-item"><a class="nav-link text-danger" href="logout.php"><i class="fas fa-sign-out-alt"></i> Выйти</a></li>
            </ul>
        </div>
    </div>
</nav>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-white"><i class="fas fa-tools"></i> Каталог услуг</h2>
        <?php if (isAdmin()): ?>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal"><i class="fas fa-plus"></i> Добавить услугу</button>
        <?php endif; ?>
    </div>

    <div class="row">
        <?php foreach ($services as $s): ?>
        <div class="col-md-4 mb-4">
            <div class="card bg-dark text-white h-100">
                <div class="card-body">
                    <h5 class="card-title"><?php echo htmlspecialchars($s['service_name']); ?></h5>
                    <p class="card-text text-white-50"><?php echo htmlspecialchars($s['service_description']); ?></p>
                    <div class="d-flex justify-content-between align-items-center mt-3">
    <span class="service-price"><?php echo number_format($s['service_cost'], 2); ?> ₽</span>
    <div>
        <?php if (isClient()): ?>
            <a href="cart.php?add=<?php echo $s['service_id']; ?>" class="btn-add"><i class="fas fa-cart-plus"></i> В корзину</a>
        <?php endif; ?>
        <?php if (isAdmin()): ?>
            <a href="?delete=<?php echo $s['service_id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Удалить услугу?')">
                <i class="fas fa-trash"></i> Удалить
            </a>
        <?php endif; ?>
    </div>
</div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<?php if (isAdmin()): ?>
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content bg-dark text-white">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-plus"></i> Добавление услуги</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3"><label>Название</label><input type="text" name="name" class="form-control bg-secondary text-white" required></div>
                    <div class="mb-3"><label>Описание</label><textarea name="desc" class="form-control bg-secondary text-white" rows="3"></textarea></div>
                    <div class="mb-3"><label>Цена (₽)</label><input type="number" step="0.01" name="cost" class="form-control bg-secondary text-white" required></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                    <button type="submit" name="add" class="btn btn-primary">Сохранить</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>