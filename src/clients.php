<?php
require_once 'auth.php';
require_once 'config/database.php';
requireAdmin();

$database = new Database();
$db = $database->getConnection();

// Добавление
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add'])) {
    $stmt = $db->prepare("INSERT INTO Client (client_name, client_phone, client_email) VALUES (:name, :phone, :email)");
    $stmt->execute([':name' => $_POST['name'], ':phone' => $_POST['phone'], ':email' => $_POST['email']]);
    header("Location: clients.php");
    exit;
}

// Удаление
if (isset($_GET['delete'])) {
    $stmt = $db->prepare("DELETE FROM Client WHERE client_id = :id");
    $stmt->execute([':id' => $_GET['delete']]);
    header("Location: clients.php");
    exit;
}

$stmt = $db->query("SELECT * FROM Client ORDER BY client_id DESC");
$clients = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Клиенты - АИС Автосервис</title>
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
                <li class="nav-item"><a class="nav-link active" href="clients.php"><i class="fas fa-users"></i> Клиенты</a></li>
                <li class="nav-item"><a class="nav-link" href="orders.php"><i class="fas fa-clipboard-list"></i> Заказы</a></li>
                <li class="nav-item"><a class="nav-link" href="services.php"><i class="fas fa-tools"></i> Услуги</a></li>
                <li class="nav-item"><a class="nav-link" href="workers.php"><i class="fas fa-user-cog"></i> Сотрудники</a></li>
                <li class="nav-item"><a class="nav-link" href="boxes.php"><i class="fas fa-warehouse"></i> Боксы</a></li>
                <li class="nav-item"><a class="nav-link" href="report.php"><i class="fas fa-chart-line"></i> Отчёты</a></li>
                <li class="nav-item"><a class="nav-link text-danger" href="logout.php"><i class="fas fa-sign-out-alt"></i> Выйти</a></li>
            </ul>
        </div>
    </div>
</nav>

<div class="container mt-4 fade-in-up">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-users"></i> Управление клиентами</h2>
        <button class="btn btn-gradient" data-bs-toggle="modal" data-bs-target="#addModal"><i class="fas fa-plus"></i> Добавить клиента</button>
    </div>

    <div class="table-custom">
        <table class="table mb-0">
            <thead><tr><th>ID</th><th>ФИО</th><th>Телефон</th><th>Email</th><th>Действия</th></tr></thead>
            <tbody>
                <?php foreach ($clients as $c): ?>
                <tr>
                    <td><?php echo $c['client_id']; ?></td>
                    <td><?php echo htmlspecialchars($c['client_name']); ?></td>
                    <td><?php echo $c['client_phone']; ?></td>
                    <td><?php echo htmlspecialchars($c['client_email']); ?></td>
                    <td><a href="?delete=<?php echo $c['client_id']; ?>" class="btn-delete btn-sm" onclick="return confirm('Удалить клиента?')"><i class="fas fa-trash"></i> Удалить</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-gradient text-white"><h5><i class="fas fa-user-plus"></i> Добавление клиента</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3"><label>ФИО</label><input type="text" name="name" class="form-control" required></div>
                    <div class="mb-3"><label>Телефон</label><input type="text" name="phone" class="form-control" required></div>
                    <div class="mb-3"><label>Email</label><input type="email" name="email" class="form-control"></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button><button type="submit" name="add" class="btn btn-gradient">Сохранить</button></div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>