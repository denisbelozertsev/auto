<?php
require_once 'auth.php';
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $name = $_POST['name'];
    $phone = $_POST['phone'];
    $role = $_POST['role'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    
    try {
        $db->beginTransaction();
        
        if ($role == 'client') {
            $stmt = $db->prepare("INSERT INTO Client (client_name, client_phone, client_email) VALUES (:name, :phone, :email)");
            $stmt->execute([':name' => $name, ':phone' => $phone, ':email' => $email]);
            $client_id = $db->lastInsertId();
            $stmt = $db->prepare("INSERT INTO User (email, password, role, client_id) VALUES (:email, :pass, :role, :cid)");
            $stmt->execute([':email' => $email, ':pass' => $password, ':role' => $role, ':cid' => $client_id]);
        }
        elseif ($role == 'worker') {
            $snils = $_POST['snils'];
            $position = $_POST['position'];
            $specialization = $_POST['specialization'];
            $stmt = $db->prepare("INSERT INTO Worker (worker_snils, worker_name, worker_position, worker_specialization) VALUES (:snils, :name, :pos, :spec)");
            $stmt->execute([':snils' => $snils, ':name' => $name, ':pos' => $position, ':spec' => $specialization]);
            $stmt = $db->prepare("INSERT INTO User (email, password, role, worker_snils) VALUES (:email, :pass, :role, :snils)");
            $stmt->execute([':email' => $email, ':pass' => $password, ':role' => $role, ':snils' => $snils]);
        }
        elseif ($role == 'admin') {
            $stmt = $db->prepare("INSERT INTO User (email, password, role) VALUES (:email, :pass, :role)");
            $stmt->execute([':email' => $email, ':pass' => $password, ':role' => $role]);
        }
        
        $db->commit();
        $success = "✅ Регистрация успешна! Теперь вы можете войти.";
    } catch (PDOException $e) {
        $db->rollBack();
        if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
            $error = "❌ Этот email уже зарегистрирован";
        } else {
            $error = "❌ Ошибка: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация - АИС Автосервис</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        
        body {
            font-family: 'Inter', sans-serif;
            background: radial-gradient(circle at 20% 50%, #1a1a2e, #0f0f1a);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }
        
        .register-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border-radius: 32px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            width: 100%;
            max-width: 600px;
            margin: 20px;
        }
        
        .register-header {
            background: linear-gradient(135deg, #667eea, #764ba2);
            padding: 1.8rem;
            text-align: center;
            border-radius: 32px 32px 0 0;
        }
        
        .register-header i {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
        }
        
        .register-header h3 {
            margin-bottom: 0;
        }
        
        .register-body {
            padding: 2rem;
        }
        
        .form-control {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 16px;
            padding: 12px 16px;
            color: white;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            background: rgba(255, 255, 255, 0.12);
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.2);
            color: white;
            outline: none;
        }
        
        .form-control::placeholder {
            color: rgba(255, 255, 255, 0.4);
        }
        
        label {
            color: rgba(255, 255, 255, 0.9);
            font-weight: 500;
            margin-bottom: 8px;
            display: block;
        }
        
        label i {
            margin-right: 8px;
            color: #667eea;
        }
        
        .btn-gradient {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border: none;
            border-radius: 40px;
            padding: 12px;
            font-weight: 600;
            color: white;
            width: 100%;
            transition: all 0.3s;
        }
        
        .btn-gradient:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }
        
        .alert-custom {
            border-radius: 16px;
            padding: 12px 16px;
            margin-bottom: 1.5rem;
        }
        
        .text-white-50 {
            color: rgba(255, 255, 255, 0.6);
        }
        
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .register-card {
            animation: fadeInUp 0.6s ease-out;
        }
    </style>
    <script>
        function toggleFields() {
            var role = document.getElementById('role').value;
            document.getElementById('clientFields').style.display = role === 'client' ? 'block' : 'none';
            document.getElementById('workerFields').style.display = role === 'worker' ? 'block' : 'none';
            document.getElementById('adminFields').style.display = role === 'admin' ? 'block' : 'none';
        }
    </script>
</head>
<body>
<div class="register-card">
    <div class="register-header text-white">
        <i class="fas fa-user-plus"></i>
        <h3>Регистрация</h3>
        <p class="mb-0">Заполните форму для создания аккаунта</p>
    </div>
    <div class="register-body">
        <?php if ($error): ?>
            <div class="alert alert-danger alert-custom"><?php echo $error; ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success alert-custom"><?php echo $success; ?> <a href="login.php" style="color: #86efac;">Войти</a></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label><i class="fas fa-envelope"></i> Email *</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label><i class="fas fa-lock"></i> Пароль *</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                </div>
            </div>
            
            <div class="mb-3">
                <label><i class="fas fa-user"></i> ФИО *</label>
                <input type="text" name="name" class="form-control" required>
            </div>
            
            <div class="mb-3">
                <label><i class="fas fa-phone"></i> Телефон *</label>
                <input type="text" name="phone" class="form-control" required>
            </div>
            
            <div class="mb-3">
                <label><i class="fas fa-users"></i> Роль *</label>
                <select name="role" id="role" class="form-control" onchange="toggleFields()" required>
                    <option value="client">Клиент</option>
                </select>
            </div>
            
            <div id="clientFields" style="display: block;">
                <div class="alert alert-info alert-custom" style="background: rgba(6, 214, 160, 0.1); border-color: rgba(6, 214, 160, 0.2); color: #06d6a0;">
                    <i class="fas fa-info-circle"></i> Для клиента достаточно указанных выше данных
                </div>
            </div>
            
            <div id="workerFields" style="display: none;">
                <div class="mb-3">
                    <label><i class="fas fa-id-card"></i> СНИЛС *</label>
                    <input type="text" name="snils" class="form-control" placeholder="11 цифр">
                </div>
                <div class="mb-3">
                    <label><i class="fas fa-briefcase"></i> Должность *</label>
                    <input type="text" name="position" class="form-control" placeholder="Мастер, Механик...">
                </div>
                <div class="mb-3">
                    <label><i class="fas fa-tools"></i> Специализация *</label>
                    <input type="text" name="specialization" class="form-control" placeholder="Двигатель, Ходовая...">
                </div>
            </div>
            
            <div id="adminFields" style="display: none;">
                <div class="alert alert-warning alert-custom" style="background: rgba(249, 199, 79, 0.1); border-color: rgba(249, 199, 79, 0.2); color: #f9c74f;">
                    <i class="fas fa-shield-alt"></i> Администратор имеет полный доступ к системе
                </div>
            </div>
            
            <button type="submit" class="btn-gradient mt-3">
                <i class="fas fa-user-plus"></i> Зарегистрироваться
            </button>
        </form>
        
        <div class="text-center mt-4">
            <a href="login.php" class="text-white-50">Уже есть аккаунт? Войти</a>
        </div>
    </div>
</div>
<script>toggleFields();</script>
</body>
</html>