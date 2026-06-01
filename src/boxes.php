<?php
require_once 'auth.php';
require_once 'config/database.php';
requireAdmin();

$database = new Database();
$db = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add'])) {
    $stmt = $db->prepare("INSERT INTO Box (autoservice_id, box_number, box_coefficient) VALUES (1, :num, :coef)");
    $stmt->execute([':num' => $_POST['box_number'], ':coef' => $_POST['box_coefficient']]);
    header("Location: boxes.php");
    exit;
}

if (isset($_GET['delete'])) {
    $stmt = $db->prepare("DELETE FROM Box WHERE autoservice_id = 1 AND box_number = :num");
    $stmt->execute([':num' => $_GET['delete']]);
    header("Location: boxes.php");
    exit;
}

$boxes = $db->query("SELECT * FROM Box WHERE autoservice_id = 1")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Боксы - АИС Автосервис</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container">
        <a class="navbar-brand" href="index.php"><i class="fas fa-wrench"></i> АИС «Управление автосервисом»</a>
        <div class="collapse navbar-collapse">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link" href="clients.php"><i class="fas fa-users"></i> Клиенты</a></li>
                <li class="nav-item"><a class="nav-link" href="orders.php"><i class="fas fa-clipboard-list"></i> Заказы</a></li>
                <li class="nav-item"><a class="nav-link" href="services.php"><i class="fas fa-tools"></i> Услуги</a></li>
                <li class="nav-item"><a class="nav-link" href="workers.php"><i class="fas fa-user-cog"></i> Сотрудники</a></li>
                <li class="nav-item"><a class="nav-link active" href="boxes.php"><i class="fas fa-warehouse"></i> Боксы</a></li>
                <li class="nav-item"><a class="nav-link" href="report.php"><i class="fas fa-chart-line"></i> Отчёты</a></li>
                <li class="nav-item"><a class="nav-link text-danger" href="logout.php"><i class="fas fa-sign-out-alt"></i> Выйти</a></li>
            </ul>
        </div>
    </div>
</nav>

<div class="container mt-4 fade-in-up">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-warehouse"></i> Управление боксами</h2>
        <button class="btn btn-gradient" data-bs-toggle="modal" data-bs-target="#addModal"><i class="fas fa-plus"></i> Добавить бокс</button>
    </div>

    <div class="table-custom">
        <table class="table mb-0">
            <thead><tr><th>№ бокса</th><th>Коэффициент загрузки</th><th>Действия</th></tr></thead>
            <tbody>
                <?php foreach ($boxes as $b): ?>
                <tr>
                    <td><?php echo $b['box_number']; ?></td>
                    <td><?php echo $b['box_coefficient']; ?></td>
                    <td><a href="?delete=<?php echo $b['box_number']; ?>" class="btn-delete btn-sm" onclick="return confirm('Удалить бокс?')"><i class="fas fa-trash"></i> Удалить</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-gradient text-white"><h5><i class="fas fa-plus"></i> Добавление бокса</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3"><label>Номер бокса</label><input type="number" name="box_number" class="form-control" required></div>
                    <div class="mb-3"><label>Коэффициент загрузки</label><input type="text" step="0.01" name="box_coefficient" class="form-control" required></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button><button type="submit" name="add" class="btn btn-gradient">Сохранить</button></div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>