<?php
session_start();
require_once 'auth.php';
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();
// Изменение статуса заказа (только для сотрудника)
if (!isAdmin() && isset($_GET['update_status']) && isset($_GET['id'])) {
    $status = $_GET['update_status'];
    $id = $_GET['id'];
    
    $map = [
        'to_work' => 'В работе',
        'to_done' => 'Выполнен'
    ];
    
    $new_status = $map[$status] ?? $status;
    
    $stmt = $db->prepare("UPDATE `Order` SET order_status = :status WHERE order_id = :id");
    $stmt->execute([':status' => $new_status, ':id' => $id]);
    
    header("Location: orders.php");
    exit;
}
// Получаем заказы
if (isAdmin()) {
    $orders = $db->query("SELECT o.*, c.client_name, w.worker_name FROM `Order` o JOIN Client c ON o.client_id = c.client_id LEFT JOIN Worker w ON o.worker_snils = w.worker_snils ORDER BY o.order_issue_date DESC")->fetchAll(PDO::FETCH_ASSOC);
} else {
    $stmt = $db->prepare("SELECT o.*, c.client_name, w.worker_name FROM `Order` o JOIN Client c ON o.client_id = c.client_id LEFT JOIN Worker w ON o.worker_snils = w.worker_snils WHERE o.worker_snils = :snils ORDER BY o.order_issue_date DESC");
    $stmt->execute([':snils' => $_SESSION['worker_snils']]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$workers = $db->query("SELECT worker_snils, worker_name FROM Worker ORDER BY worker_name")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Заказы - АИС Автосервис</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .card-glass {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            overflow: hidden;
        }
        .table-custom {
            margin-bottom: 0;
            color: white;
        }
        .table-custom thead {
            background: rgba(0,0,0,0.4);
        }
        .table-custom th, .table-custom td {
            padding: 15px;
            vertical-align: middle;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .badge-status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            border-radius: 40px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .badge-accepted { background: rgba(249, 199, 79, 0.2); color: #f9c74f; border: 1px solid rgba(249, 199, 79, 0.3); }
        .badge-work { background: rgba(79, 154, 249, 0.2); color: #4f9af9; border: 1px solid rgba(79, 154, 249, 0.3); }
        .badge-done { background: rgba(6, 214, 160, 0.2); color: #06d6a0; border: 1px solid rgba(6, 214, 160, 0.3); }
        
        /* Модальное окно */
        .custom-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.7);
            backdrop-filter: blur(5px);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        .custom-modal-content {
            background: #1a1a2e;
            border-radius: 20px;
            width: 450px;
            max-width: 90%;
            box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5);
            border: 1px solid rgba(255,255,255,0.1);
        }
        .custom-modal-header {
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 20px 20px 0 0;
            color: white;
        }
        .custom-modal-body {
            padding: 20px;
        }
        .custom-modal-footer {
            padding: 15px 20px;
            border-top: 1px solid rgba(255,255,255,0.1);
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }
        .btn-close-custom {
            background: none;
            border: none;
            color: white;
            font-size: 24px;
            cursor: pointer;
        }
        .form-select-custom {
            width: 100%;
            padding: 10px;
            border-radius: 10px;
            background: #2d2d44;
            border: 1px solid #444;
            color: white;
        }
        .btn-assign {
            background: rgba(79, 154, 249, 0.2);
            border: 1px solid rgba(79, 154, 249, 0.3);
            color: #4f9af9;
            border-radius: 40px;
            padding: 5px 12px;
            font-size: 0.75rem;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-assign:hover {
            background: rgba(79, 154, 249, 0.4);
        }
        h2 { color: white; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="index.php"><i class="fas fa-wrench"></i> АИС «Управление автосервисом»</a>
        <div class="collapse navbar-collapse">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link" href="index.php"><i class="fas fa-home"></i> Главная</a></li>
                <li class="nav-item"><a class="nav-link active" href="orders.php"><i class="fas fa-clipboard-list"></i> Заказы</a></li>
                <li class="nav-item"><a class="nav-link" href="report.php"><i class="fas fa-chart-line"></i> Отчёты</a></li>
                <li class="nav-item"><a class="nav-link text-danger" href="logout.php"><i class="fas fa-sign-out-alt"></i> Выйти</a></li>
            </ul>
        </div>
    </div>
</nav>

<div class="container mt-4">
    <h2 class="mb-4"><i class="fas fa-clipboard-list"></i> <?php echo isAdmin() ? 'Все заказы' : 'Мои заказы'; ?></h2>
    
    <div class="card-glass">
        <table class="table table-custom">
            <thead>
                <tr>
                    <th>№</th>
                    <th>Дата</th>
                    <th>Клиент</th>
                    <th>Сотрудник</th>
                    <th>Статус</th>
                    <th>Сумма</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $o): ?>
                <tr>
                    <td><strong><?php echo $o['order_id']; ?></strong></td>
                    <td><?php echo $o['order_issue_date']; ?></td>
                    <td><?php echo htmlspecialchars($o['client_name']); ?></td>
                    <td>
    <?php 
    if (empty($o['worker_name']) || $o['worker_name'] == 'Ð˜Ð²Ð°Ð½Ð¾Ð² Ð˜Ð²Ð°Ð½ Ð˜Ð²Ð°Ð½Ð¾Ð²Ð¸Ñ‡' || strpos($o['worker_name'], 'Ð') !== false) {
        echo '<span class="text-muted">— не назначен —</span>';
    } else {
        echo htmlspecialchars($o['worker_name']);
    }
    ?>
</td>
                    <td>
                        <?php
                        $badgeClass = '';
                        if ($o['order_status'] == 'Принят') $badgeClass = 'badge-accepted';
                        elseif ($o['order_status'] == 'В работе') $badgeClass = 'badge-work';
                        elseif ($o['order_status'] == 'Выполнен') $badgeClass = 'badge-done';
                        ?>
                        <span class="badge-status <?php echo $badgeClass; ?>">
                            <i class="fas <?php echo $o['order_status'] == 'Принят' ? 'fa-clock' : ($o['order_status'] == 'В работе' ? 'fa-spinner fa-pulse' : 'fa-check-circle'); ?>"></i>
                            <?php echo $o['order_status']; ?>
                        </span>
                    </td>
                    <td class="text-success fw-bold"><?php echo number_format($o['order_summ'], 2); ?> ₽</td>
                    <td>
                        <?php if (!isAdmin() && $o['order_status'] == 'Принят'): ?>
                            <a href="?update_status=to_work&id=<?php echo $o['order_id']; ?>" class="btn-assign">
                                <i class="fas fa-play"></i> В работу
                            </a>
                        <?php elseif (!isAdmin() && $o['order_status'] == 'В работе'): ?>
                            <a href="?update_status=to_done&id=<?php echo $o['order_id']; ?>" class="btn-assign">
                                <i class="fas fa-check"></i> Выполнить
                            </a>
                        <?php elseif (isAdmin() && $o['order_status'] == 'Принят'): ?>
                            <button class="btn-assign assign-btn" data-id="<?php echo $o['order_id']; ?>">
                                <i class="fas fa-user-check"></i> <?php echo $o['worker_snils'] ? 'Сменить' : 'Назначить'; ?>
                            </button>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Кастомное модальное окно -->
<div id="assignModal" class="custom-modal">
    <div class="custom-modal-content">
        <div class="custom-modal-header">
            <h5 class="mb-0"><i class="fas fa-user-check"></i> Назначить сотрудника</h5>
            <button class="btn-close-custom" id="closeModalBtn">&times;</button>
        </div>
        <form method="POST" action="assign_worker.php">
            <div class="custom-modal-body">
                <input type="hidden" name="order_id" id="modal_order_id">
                <label class="mb-2">Выберите сотрудника</label>
                <select name="worker_snils" class="form-select-custom" required>
                    <option value="">-- Выберите сотрудника --</option>
                    <?php foreach ($workers as $w): ?>
                        <option value="<?php echo $w['worker_snils']; ?>"><?php echo htmlspecialchars($w['worker_name']); ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="alert alert-info mt-3" style="background: rgba(79,154,249,0.1); border-color: rgba(79,154,249,0.2); color: #4f9af9;">
                    <i class="fas fa-info-circle"></i> После назначения сотрудник увидит заказ в разделе «Мои заказы»
                </div>
            </div>
            <div class="custom-modal-footer">
                <button type="button" class="btn btn-secondary" id="cancelBtn">Отмена</button>
                <button type="submit" class="btn btn-primary">Назначить</button>
            </div>
        </form>
    </div>
</div>

<script>
    const modal = document.getElementById('assignModal');
    const closeBtn = document.getElementById('closeModalBtn');
    const cancelBtn = document.getElementById('cancelBtn');
    const assignBtns = document.querySelectorAll('.assign-btn');

    function openModal(orderId) {
        document.getElementById('modal_order_id').value = orderId;
        modal.style.display = 'flex';
    }

    function closeModal() {
        modal.style.display = 'none';
    }

    assignBtns.forEach(btn => {
        btn.onclick = () => openModal(btn.getAttribute('data-id'));
    });

    closeBtn.onclick = closeModal;
    cancelBtn.onclick = closeModal;
    window.onclick = (event) => { if (event.target == modal) closeModal(); };
</script>

</body>
</html>