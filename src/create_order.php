<?php
session_start();
require_once 'auth.php';
requireAdmin();
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

$error = '';
$success = '';

// Получение списков для выпадающих меню
$clients = $db->query("SELECT client_id, client_name FROM Client ORDER BY client_name")->fetchAll(PDO::FETCH_ASSOC);
$workers = $db->query("SELECT worker_snils, worker_name FROM Worker ORDER BY worker_name")->fetchAll(PDO::FETCH_ASSOC);
$services = $db->query("SELECT service_id, service_name, service_cost FROM Service ORDER BY service_name")->fetchAll(PDO::FETCH_ASSOC);
$boxes = $db->query("SELECT box_number FROM Box WHERE autoservice_id = 1 ORDER BY box_number")->fetchAll(PDO::FETCH_ASSOC);
$cars = $db->query("SELECT car_vin, car_brand, car_model, client_id FROM Car")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $client_id = $_POST['client_id'];
    $car_vin = $_POST['car_vin'];
    $worker_snils = $_POST['worker_snils'];
    $box_number = $_POST['box_number'];
    $service_ids = $_POST['service_ids'] ?? [];
    $order_summ = $_POST['order_summ'];
    
    try {
        $db->beginTransaction();
        
        // Создание заказа
        $stmt = $db->prepare("
            INSERT INTO `Order` (client_id, car_vin, worker_snils, autoservice_id, box_number, order_status, order_summ, order_issue_date) 
            VALUES (:client, :car, :worker, 1, :box, 'Принят', :sum, CURDATE())
        ");
        $stmt->execute([
            ':client' => $client_id,
            ':car' => $car_vin,
            ':worker' => $worker_snils,
            ':box' => $box_number,
            ':sum' => $order_summ
        ]);
        $order_id = $db->lastInsertId();
        
        // Добавление услуг в заказ
        foreach ($service_ids as $service_id) {
            $stmt = $db->prepare("INSERT INTO Includes (service_id, order_id) VALUES (:sid, :oid)");
            $stmt->execute([':sid' => $service_id, ':oid' => $order_id]);
        }
        
        $db->commit();
        $success = "Заказ #$order_id успешно создан и назначен на сотрудника!";
        
        // Очистка формы
        $_POST = [];
    } catch (PDOException $e) {
        $db->rollBack();
        $error = "Ошибка: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Создание заказа - АИС Автосервис</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .form-card { background: rgba(255,255,255,0.1); backdrop-filter: blur(10px); border-radius: 20px; padding: 30px; max-width: 800px; margin: 30px auto; }
        .form-control, .form-select { background: rgba(255,255,255,0.9); border: none; border-radius: 10px; padding: 10px 15px; }
        .btn-gradient { background: linear-gradient(135deg, #667eea, #764ba2); border: none; border-radius: 40px; padding: 10px 24px; color: white; }
        h2 { color: white; }
        label { color: white; font-weight: 500; margin-bottom: 5px; display: block; }
    </style>
</head>
<body>
<nav class="navbar navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="index.php"><i class="fas fa-wrench"></i> АИС Автосервис</a>
        <a href="orders.php" class="btn btn-outline-light"><i class="fas fa-arrow-left"></i> Назад к заказам</a>
    </div>
</nav>

<div class="container">
    <div class="form-card">
        <h2 class="text-center mb-4"><i class="fas fa-plus-circle"></i> Создание заказа</h2>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label><i class="fas fa-user"></i> Клиент *</label>
                    <select name="client_id" class="form-select" required onchange="loadCars(this.value)">
                        <option value="">-- Выберите клиента --</option>
                        <?php foreach ($clients as $c): ?>
                            <option value="<?php echo $c['client_id']; ?>"><?php echo htmlspecialchars($c['client_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label><i class="fas fa-car"></i> Автомобиль *</label>
                    <select name="car_vin" id="car_vin" class="form-select" required>
                        <option value="">-- Сначала выберите клиента --</option>
                    </select>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label><i class="fas fa-user-cog"></i> Сотрудник (назначить) *</label>
                    <select name="worker_snils" class="form-select" required>
                        <option value="">-- Выберите сотрудника --</option>
                        <?php foreach ($workers as $w): ?>
                            <option value="<?php echo $w['worker_snils']; ?>"><?php echo htmlspecialchars($w['worker_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label><i class="fas fa-warehouse"></i> Ремонтный бокс *</label>
                    <select name="box_number" class="form-select" required>
                        <option value="">-- Выберите бокс --</option>
                        <?php foreach ($boxes as $b): ?>
                            <option value="<?php echo $b['box_number']; ?>">Бокс №<?php echo $b['box_number']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="mb-3">
                <label><i class="fas fa-tools"></i> Услуги *</label>
                <select name="service_ids[]" class="form-select" multiple size="5" required>
                    <?php foreach ($services as $s): ?>
                        <option value="<?php echo $s['service_id']; ?>">
                            <?php echo htmlspecialchars($s['service_name']); ?> — <?php echo number_format($s['service_cost'], 2); ?> ₽
                        </option>
                    <?php endforeach; ?>
                </select>
                <small class="text-white-50">Удерживайте Ctrl (Cmd) для выбора нескольких услуг</small>
            </div>
            
            <div class="mb-3">
                <label><i class="fas fa-ruble-sign"></i> Общая сумма заказа *</label>
                <input type="number" step="0.01" name="order_summ" class="form-control" required>
            </div>
            
            <button type="submit" class="btn btn-gradient w-100"><i class="fas fa-save"></i> Создать заказ</button>
        </form>
    </div>
</div>

<script>
function loadCars(clientId) {
    if (!clientId) {
        document.getElementById('car_vin').innerHTML = '<option value="">-- Сначала выберите клиента --</option>';
        return;
    }
    
    fetch(`get_cars.php?client_id=${clientId}`)
        .then(response => response.json())
        .then(data => {
            let options = '<option value="">-- Выберите автомобиль --</option>';
            data.forEach(car => {
                options += `<option value="${car.car_vin}">${car.car_brand} ${car.car_model} (${car.car_vin})</option>`;
            });
            document.getElementById('car_vin').innerHTML = options;
        });
}
</script>
</body>
</html>