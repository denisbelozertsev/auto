<?php
session_start();
require_once 'auth.php';
require_once 'config/database.php';

if (!isClient()) {
    header("Location: login.php");
    exit;
}

if (empty($_SESSION['cart'])) {
    header("Location: services.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();

$client_id = $_SESSION['client_id'];
$autoservice_id = 1;

$error = '';
$success = '';
$selected_date = '';
$selected_time = '';
$available_times = [];

// Получаем список всех боксов
$boxes = $db->query("SELECT box_number FROM Box WHERE autoservice_id = 1 ORDER BY box_number")->fetchAll(PDO::FETCH_ASSOC);

// При выборе даты — показываем доступное время
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['check_availability'])) {
    $selected_date = $_POST['appointment_date'];
    
    // Получаем все занятые временные слоты на выбранную дату
    $stmt = $db->prepare("
        SELECT DISTINCT appointment_time 
        FROM `Order` 
        WHERE appointment_date = :date
    ");
    $stmt->execute([':date' => $selected_date]);
    $booked_times = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Все возможные временные слоты
    $all_times = ['09:00:00', '10:00:00', '11:00:00', '12:00:00', '13:00:00', '14:00:00', '15:00:00', '16:00:00', '17:00:00'];
    
    // Формируем доступное время
    foreach ($all_times as $time) {
        if (!in_array($time, $booked_times)) {
            $available_times[] = $time;
        }
    }
}

// Оформление заказа
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_order'])) {
    $car_vin = trim($_POST['car_vin']);
    $car_brand = trim($_POST['car_brand']);
    $car_model = trim($_POST['car_model']);
    $car_year = intval($_POST['car_year']);
    $appointment_date = $_POST['appointment_date'];
    $appointment_time = $_POST['appointment_time'];
    $worker_snils = '12345678901';
    
    // Проверяем, свободен ли бокс на это время
    $stmt = $db->prepare("
        SELECT COUNT(*) FROM `Order` 
        WHERE appointment_date = :date AND appointment_time = :time
    ");
    $stmt->execute([':date' => $appointment_date, ':time' => $appointment_time]);
    if ($stmt->fetchColumn() > 0) {
        $error = "Это время уже занято. Выберите другое.";
    } else {
        // Проверяем/добавляем автомобиль
        $stmt = $db->prepare("SELECT COUNT(*) FROM Car WHERE car_vin = :vin");
        $stmt->execute([':vin' => $car_vin]);
        if ($stmt->fetchColumn() == 0) {
            $stmt = $db->prepare("INSERT INTO Car (car_vin, car_brand, car_model, car_year, client_id) VALUES (:vin, :brand, :model, :year, :client)");
            $stmt->execute([':vin' => $car_vin, ':brand' => $car_brand, ':model' => $car_model, ':year' => $car_year, ':client' => $client_id]);
        }
        
        // Находим свободный бокс
        $stmt = $db->prepare("
            SELECT b.box_number FROM Box b
            WHERE b.autoservice_id = 1
            AND b.box_number NOT IN (
                SELECT box_number FROM `Order` 
                WHERE appointment_date = :date AND appointment_time = :time
            )
            LIMIT 1
        ");
        $stmt->execute([':date' => $appointment_date, ':time' => $appointment_time]);
        $free_box = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$free_box) {
            $error = "Нет свободных боксов на выбранное время.";
        } else {
            $box_number = $free_box['box_number'];
            
            // Расчёт суммы
            $total = 0;
            $ids = implode(',', array_keys($_SESSION['cart']));
            $stmt = $db->query("SELECT * FROM Service WHERE service_id IN ($ids)");
            $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($services as $s) {
                $total += $s['service_cost'] * $_SESSION['cart'][$s['service_id']];
            }
            
            // Создание заказа
            $stmt = $db->prepare("
                INSERT INTO `Order` (client_id, car_vin, worker_snils, autoservice_id, box_number, order_status, order_summ, order_issue_date, appointment_date, appointment_time) 
                VALUES (:client, :car, :worker, 1, :box, 'Принят', :sum, CURDATE(), :app_date, :app_time)
            ");
            $stmt->execute([
                ':client' => $client_id,
                ':car' => $car_vin,
                ':worker' => $worker_snils,
                ':box' => $box_number,
                ':sum' => $total,
                ':app_date' => $appointment_date,
                ':app_time' => $appointment_time
            ]);
            $order_id = $db->lastInsertId();
            
            // Добавление услуг
            foreach ($services as $s) {
                $qty = $_SESSION['cart'][$s['service_id']];
                for ($i = 0; $i < $qty; $i++) {
                    $stmt = $db->prepare("INSERT INTO Includes (service_id, order_id) VALUES (:sid, :oid)");
                    $stmt->execute([':sid' => $s['service_id'], ':oid' => $order_id]);
                }
            }
            
            $_SESSION['cart'] = [];
            $success = "Заказ #$order_id успешно оформлен! Бокс №$box_number на $appointment_date в $appointment_time";
        }
    }
}

// Товары в корзине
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
    <title>Оформление заказа - АИС Автосервис</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .form-card { background: rgba(255,255,255,0.1); backdrop-filter: blur(10px); border-radius: 20px; padding: 30px; max-width: 900px; margin: 30px auto; }
        .form-control, .form-select { background: rgba(255,255,255,0.9); border: none; border-radius: 10px; padding: 10px 15px; }
        .btn-gradient { background: linear-gradient(135deg, #667eea, #764ba2); border: none; border-radius: 40px; padding: 10px 24px; color: white; }
        h2, label { color: white; }
        .time-slot { margin: 5px; }
        .btn-time { background: rgba(255,255,255,0.2); border: 1px solid rgba(255,255,255,0.3); color: white; border-radius: 10px; padding: 10px; width: 100%; }
        .btn-time:hover { background: #28a745; }
    </style>
</head>
<body>

<nav class="navbar navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="index.php"><i class="fas fa-wrench"></i> АИС Автосервис</a>
        <a href="cart.php" class="btn btn-outline-light"><i class="fas fa-arrow-left"></i> Назад к корзине</a>
    </div>
</nav>

<div class="container">
    <div class="form-card">
        <h2 class="text-center mb-4"><i class="fas fa-calendar-check"></i> Оформление заказа</h2>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?> <a href="my_orders.php">Перейти к моим заказам</a></div>
        <?php endif; ?>
        
        <?php if (empty($cart_items)): ?>
            <div class="alert alert-warning">Корзина пуста. <a href="services.php">Перейти к услугам</a></div>
        <?php else: ?>
            <form method="POST">
                <!-- Данные автомобиля -->
                <h5 class="mb-3"><i class="fas fa-car"></i> Данные автомобиля</h5>
                <div class="row mb-4">
                    <div class="col-md-6 mb-3">
                        <label>VIN *</label>
                        <input type="text" name="car_vin" class="form-control" placeholder="VIN123456" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label>Марка *</label>
                        <input type="text" name="car_brand" class="form-control" placeholder="Toyota" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label>Модель *</label>
                        <input type="text" name="car_model" class="form-control" placeholder="Camry" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label>Год выпуска *</label>
                        <input type="number" name="car_year" class="form-control" placeholder="2020" required>
                    </div>
                </div>
                
                <!-- Выбор даты -->
                <h5 class="mb-3"><i class="fas fa-calendar-alt"></i> Выберите дату</h5>
                <div class="row mb-4">
                    <div class="col-md-6">
                        <input type="date" name="appointment_date" class="form-control" min="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <button type="submit" name="check_availability" class="btn btn-primary w-100">Проверить доступность</button>
                    </div>
                </div>
                
                <!-- Выбор времени (если дата выбрана) -->
                <?php if ($selected_date && !empty($available_times)): ?>
                    <h5 class="mb-3"><i class="fas fa-clock"></i> Доступное время на <?php echo $selected_date; ?></h5>
                    <div class="row mb-4">
                        <?php foreach ($available_times as $time): ?>
                        <div class="col-md-3 mb-2 time-slot">
                            <button type="button" class="btn-time select-time" data-time="<?php echo $time; ?>">
                                <?php echo substr($time, 0, 5); ?>
                            </button>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <input type="hidden" name="appointment_time" id="selected_time" value="">
                <?php elseif ($selected_date && empty($available_times)): ?>
                    <div class="alert alert-warning">На выбранную дату нет свободных слотов. Выберите другую дату.</div>
                <?php endif; ?>
                
                <!-- Состав заказа -->
                <h5 class="mb-3 mt-3"><i class="fas fa-shopping-cart"></i> Ваш заказ</h5>
                <div class="table-responsive mb-4">
                    <table class="table text-white">
                        <thead><tr><th>Услуга</th><th>Цена</th><th>Кол-во</th><th>Сумма</th></tr></thead>
                        <tbody>
                            <?php foreach ($cart_items as $item): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['service']['service_name']); ?></td>
                                <td><?php echo number_format($item['service']['service_cost'], 2); ?> ₽</td>
                                <td><?php echo $item['qty']; ?></td>
                                <td class="text-success fw-bold"><?php echo number_format($item['sum'], 2); ?> ₽</td>
                            </tr>
                            <?php endforeach; ?>
                            <tr><td colspan="3" class="text-end fw-bold">Итого:</td><td class="fw-bold text-success"><?php echo number_format($total, 2); ?> ₽</td></tr>
                        </tbody>
                    </table>
                </div>
                
                <button type="submit" name="submit_order" class="btn btn-gradient w-100" id="submitBtn" disabled><i class="fas fa-check-circle"></i> Подтвердить заказ</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<script>
    // Устанавливаем минимальную дату на сегодня
    const dateInput = document.querySelector('input[name="appointment_date"]');
    const today = new Date().toISOString().split('T')[0];
    dateInput.min = today;
    
    // Выбор времени
    const timeButtons = document.querySelectorAll('.select-time');
    const selectedTimeInput = document.getElementById('selected_time');
    const submitBtn = document.getElementById('submitBtn');
    
    timeButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            // Убираем выделение у всех
            timeButtons.forEach(b => b.style.background = 'rgba(255,255,255,0.2)');
            // Выделяем выбранный
            this.style.background = '#28a745';
            selectedTimeInput.value = this.getAttribute('data-time');
            submitBtn.disabled = false;
        });
    });
</script>

</body>
</html>