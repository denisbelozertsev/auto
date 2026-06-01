<?php
session_start();
require_once 'auth.php';
require_once 'config/database.php';
requireAdmin();

$database = new Database();
$db = $database->getConnection();

$error = '';
$success = '';

// Обработка добавления сотрудника
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add'])) {
    $snils = $_POST['snils'];
    $name = $_POST['name'];
    $position = $_POST['position'];
    $specialization = $_POST['specialization'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    
    try {
        $db->beginTransaction();
        
        // Проверка, существует ли уже такой СНИЛС
        $check = $db->prepare("SELECT * FROM Worker WHERE worker_snils = :snils");
        $check->execute([':snils' => $snils]);
        if ($check->fetch()) {
            throw new Exception("Сотрудник с таким СНИЛС уже существует");
        }
        
        // Проверка, существует ли email в User
        $checkEmail = $db->prepare("SELECT * FROM User WHERE email = :email");
        $checkEmail->execute([':email' => $email]);
        if ($checkEmail->fetch()) {
            throw new Exception("Пользователь с таким email уже существует");
        }
        
        // 1. Добавляем сотрудника в таблицу Worker
        $stmt = $db->prepare("INSERT INTO Worker (worker_snils, worker_name, worker_position, worker_specialization) VALUES (:snils, :name, :pos, :spec)");
        $stmt->execute([
            ':snils' => $snils,
            ':name' => $name,
            ':pos' => $position,
            ':spec' => $specialization
        ]);
        
        // 2. Создаём учётную запись в таблице User для входа в систему
        $stmt = $db->prepare("INSERT INTO User (email, password, role, worker_snils) VALUES (:email, :pass, 'worker', :snils)");
        $stmt->execute([
            ':email' => $email,
            ':pass' => $password,
            ':snils' => $snils
        ]);
        
        $db->commit();
        $success = "Сотрудник успешно добавлен! Учётная запись для входа создана.";
        
        // Перенаправление через 2 секунды
        header("refresh:2;url=workers.php");
    } catch (Exception $e) {
        $db->rollBack();
        $error = "Ошибка: " . $e->getMessage();
    } catch (PDOException $e) {
        $db->rollBack();
        $error = "Ошибка БД: " . $e->getMessage();
    }
}

// Обработка удаления сотрудника
if (isset($_GET['delete'])) {
    try {
        $db->beginTransaction();
        
        $snils = $_GET['delete'];
        
        // Проверка, есть ли у сотрудника активные заказы
        $checkOrders = $db->prepare("SELECT COUNT(*) FROM `Order` WHERE worker_snils = :snils AND order_status IN ('Принят', 'В работе')");
        $checkOrders->execute([':snils' => $snils]);
        $activeOrders = $checkOrders->fetchColumn();
        
        if ($activeOrders > 0) {
            throw new Exception("Нельзя удалить сотрудника с активными заказами");
        }
        
        // Удаляем учётную запись из User
        $stmt = $db->prepare("DELETE FROM User WHERE worker_snils = :snils AND role = 'worker'");
        $stmt->execute([':snils' => $snils]);
        
        // Удаляем сотрудника из Worker
        $stmt = $db->prepare("DELETE FROM Worker WHERE worker_snils = :snils");
        $stmt->execute([':snils' => $snils]);
        
        $db->commit();
        header("Location: workers.php");
        exit;
    } catch (Exception $e) {
        $db->rollBack();
        $error = $e->getMessage();
    } catch (PDOException $e) {
        $db->rollBack();
        $error = "Ошибка при удалении: " . $e->getMessage();
    }
}

// Получение списка сотрудников с информацией об их учётных записях
$workers = $db->query("
    SELECT w.*, u.email, u.created_at 
    FROM Worker w
    LEFT JOIN User u ON w.worker_snils = u.worker_snils AND u.role = 'worker'
    ORDER BY w.worker_name
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Сотрудники - АИС Автосервис</title>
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
        <div class="collapse navbar-collapse">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link" href="clients.php"><i class="fas fa-users"></i> Клиенты</a></li>
                <li class="nav-item"><a class="nav-link" href="orders.php"><i class="fas fa-clipboard-list"></i> Заказы</a></li>
                <li class="nav-item"><a class="nav-link" href="services.php"><i class="fas fa-tools"></i> Услуги</a></li>
                <li class="nav-item"><a class="nav-link active" href="workers.php"><i class="fas fa-user-cog"></i> Сотрудники</a></li>
                <li class="nav-item"><a class="nav-link" href="boxes.php"><i class="fas fa-warehouse"></i> Боксы</a></li>
                <li class="nav-item"><a class="nav-link" href="report.php"><i class="fas fa-chart-line"></i> Отчёты</a></li>
                <li class="nav-item"><a class="nav-link text-danger" href="logout.php"><i class="fas fa-sign-out-alt"></i> Выйти</a></li>
            </ul>
        </div>
    </div>
</nav>

<div class="container mt-4 fade-in-up">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-user-cog"></i> Управление сотрудниками</h2>
        <button class="btn btn-gradient" data-bs-toggle="modal" data-bs-target="#addModal">
            <i class="fas fa-plus"></i> Добавить сотрудника
        </button>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <div class="modern-table">
        <table class="table mb-0">
            <thead>
                <tr>
                    <th>СНИЛС</th>
                    <th>ФИО</th>
                    <th>Должность</th>
                    <th>Специализация</th>
                    <th>Email для входа</th>
                    <th>Дата регистрации</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($workers as $w): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($w['worker_snils']); ?></strong></td>
                    <td><?php echo htmlspecialchars($w['worker_name']); ?></td>
                    <td><?php echo htmlspecialchars($w['worker_position']); ?></td>
                    <td><?php echo htmlspecialchars($w['worker_specialization']); ?></td>
                    <td><?php echo htmlspecialchars($w['email'] ?? '—'); ?></td>
                    <td><?php echo $w['created_at'] ? date('d.m.Y', strtotime($w['created_at'])) : '—'; ?></td>
                    <td>
                        <a href="?delete=<?php echo urlencode($w['worker_snils']); ?>" 
                           class="btn-delete" 
                           onclick="return confirm('Удалить сотрудника? Учётная запись для входа также будет удалена.')">
                            <i class="fas fa-trash"></i> Удалить
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($workers)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">
                            <i class="fas fa-info-circle"></i> Нет добавленных сотрудников
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Модальное окно добавления сотрудника -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-gradient text-white">
                <h5><i class="fas fa-user-plus"></i> Добавление сотрудника</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label><i class="fas fa-id-card"></i> СНИЛС *</label>
                        <input type="text" name="snils" class="form-control" placeholder="11 цифр" required>
                    </div>
                    <div class="mb-3">
                        <label><i class="fas fa-user"></i> ФИО *</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label><i class="fas fa-briefcase"></i> Должность *</label>
                        <input type="text" name="position" class="form-control" placeholder="Мастер, Механик..." required>
                    </div>
                    <div class="mb-3">
                        <label><i class="fas fa-tools"></i> Специализация *</label>
                        <input type="text" name="specialization" class="form-control" placeholder="Двигатель, Ходовая..." required>
                    </div>
                    <hr>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> Данные для входа в систему
                    </div>
                    <div class="mb-3">
                        <label><i class="fas fa-envelope"></i> Email для входа *</label>
                        <input type="email" name="email" class="form-control" placeholder="worker@autoservice.ru" required>
                    </div>
                    <div class="mb-3">
                        <label><i class="fas fa-lock"></i> Пароль *</label>
                        <input type="password" name="password" class="form-control" placeholder="••••••" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                    <button type="submit" name="add" class="btn btn-gradient">Добавить сотрудника</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>