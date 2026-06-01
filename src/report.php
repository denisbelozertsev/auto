<?php
session_start();
require_once 'auth.php';
require_once 'config/database.php';
requireLogin();

$database = new Database();
$db = $database->getConnection();

// Получение параметров фильтрации
$date_from = $_GET['date_from'] ?? date('Y-m-01');
$date_to = $_GET['date_to'] ?? date('Y-m-t');

// Запрос для отчёта по услугам (количество заказов и выручка)
$stmt = $db->prepare("
    SELECT 
        s.service_name,
        COUNT(DISTINCT o.order_id) as orders_count,
        SUM(s.service_cost) as total_revenue
    FROM Service s
    JOIN Includes i ON s.service_id = i.service_id
    JOIN `Order` o ON i.order_id = o.order_id
    WHERE o.order_issue_date BETWEEN :date_from AND :date_to
    GROUP BY s.service_id, s.service_name
    ORDER BY orders_count DESC
");
$stmt->execute([':date_from' => $date_from, ':date_to' => $date_to]);
$service_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Запрос для общей статистики
$stmt_total = $db->prepare("
    SELECT 
        COUNT(*) as total_orders,
        SUM(order_summ) as total_revenue,
        AVG(order_summ) as avg_sum
    FROM `Order`
    WHERE order_issue_date BETWEEN :date_from AND :date_to
");
$stmt_total->execute([':date_from' => $date_from, ':date_to' => $date_to]);
$total_stats = $stmt_total->fetch(PDO::FETCH_ASSOC);

$total_orders = $total_stats['total_orders'] ?? 0;
$total_revenue = $total_stats['total_revenue'] ?? 0;
$avg_sum = $total_stats['avg_sum'] ?? 0;

// Данные для графика
$services_names = array_column($service_stats, 'service_name');
$orders_counts = array_column($service_stats, 'orders_count');
$revenues = array_column($service_stats, 'total_revenue');

// ========== ЭКСПОРТ В CSV ==========
if (isset($_GET['export_csv'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="report_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Услуга', 'Количество заказов', 'Выручка (₽)']);
    
    foreach ($service_stats as $s) {
        fputcsv($output, [$s['service_name'], $s['orders_count'], $s['total_revenue']]);
    }
    fclose($output);
    exit;
}

// ========== ЭКСПОРТ В EXCEL ==========
if (isset($_GET['export_excel'])) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="report_' . date('Y-m-d') . '.xls"');
    
    echo '<html><head><meta charset="UTF-8"></head><body>';
    echo '<h2>Отчёт по услугам</h2>';
    echo '<p>Период: ' . $date_from . ' — ' . $date_to . '</p>';
    echo '<table border="1" cellpadding="5">';
    echo '<tr><th>Услуга</th><th>Количество заказов</th><th>Выручка (₽)</th></tr>';
    foreach ($service_stats as $s) {
        echo '<tr>';
        echo '<td>' . htmlspecialchars($s['service_name']) . '</td>';
        echo '<td>' . $s['orders_count'] . '</td>';
        echo '<td>' . number_format($s['total_revenue'], 2) . '</td>';
        echo '</tr>';
    }
    echo '<tr><td colspan="2"><b>ИТОГО:</b></td><td><b>' . number_format($total_revenue, 2) . ' ₽</b></td></tr>';
    echo '</table>';
    echo '</body></html>';
    exit;
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Отчёты - АИС Автосервис</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .card-glass { background: rgba(255,255,255,0.1); backdrop-filter: blur(10px); border-radius: 20px; }
        .stat-card { background: rgba(255,255,255,0.15); border-radius: 20px; padding: 20px; text-align: center; transition: 0.3s; }
        .stat-card:hover { transform: translateY(-5px); background: rgba(255,255,255,0.25); }
        .stat-card .number { font-size: 2rem; font-weight: bold; margin: 0; }
        .stat-card .label { font-size: 0.9rem; opacity: 0.9; margin: 0; }
        .table-custom { background: rgba(255,255,255,0.1); backdrop-filter: blur(5px); border-radius: 20px; overflow: hidden; }
        .table-custom thead { background: rgba(0,0,0,0.4); }
        .table-custom td, .table-custom th { padding: 12px 15px; color: white; }
        h2, h5 { color: white; }
        .btn-export { margin-left: 10px; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="index.php"><i class="fas fa-wrench"></i> АИС «Управление автосервисом»</a>
        <div class="collapse navbar-collapse">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link" href="index.php"><i class="fas fa-home"></i> Главная</a></li>
                <li class="nav-item"><a class="nav-link active" href="report.php"><i class="fas fa-chart-line"></i> Отчёты</a></li>
                <li class="nav-item"><a class="nav-link text-danger" href="logout.php"><i class="fas fa-sign-out-alt"></i> Выйти</a></li>
            </ul>
        </div>
    </div>
</nav>

<div class="container mt-4">
    <h2 class="mb-4"><i class="fas fa-chart-line"></i> Отчёт по услугам</h2>

    <!-- Фильтр -->
    <div class="card-glass p-4 mb-4">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="text-white"><i class="fas fa-calendar-alt"></i> Дата от</label>
                <input type="date" name="date_from" class="form-control" value="<?php echo $date_from; ?>">
            </div>
            <div class="col-md-4">
                <label class="text-white"><i class="fas fa-calendar-alt"></i> Дата до</label>
                <input type="date" name="date_to" class="form-control" value="<?php echo $date_to; ?>">
            </div>
            <div class="col-md-4">
                <div class="d-flex">
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search"></i> Сформировать</button>
                    <a href="?export_csv=1&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" class="btn btn-success btn-export"><i class="fas fa-file-csv"></i> CSV</a>
                    <a href="?export_excel=1&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" class="btn btn-success btn-export"><i class="fas fa-file-excel"></i> Excel</a>
                </div>
            </div>
        </form>
    </div>

    <!-- Статистика -->
    <div class="row mb-4">
        <div class="col-md-4 mb-3">
            <div class="stat-card text-white">
                <i class="fas fa-clipboard-list fa-2x mb-2"></i>
                <div class="number"><?php echo $total_orders; ?></div>
                <div class="label">Всего заказов</div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="stat-card text-white">
                <i class="fas fa-ruble-sign fa-2x mb-2"></i>
                <div class="number"><?php echo number_format($total_revenue, 0, ',', ' '); ?> ₽</div>
                <div class="label">Общая выручка</div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="stat-card text-white">
                <i class="fas fa-calculator fa-2x mb-2"></i>
                <div class="number"><?php echo number_format($avg_sum, 0, ',', ' '); ?> ₽</div>
                <div class="label">Средний чек</div>
            </div>
        </div>
    </div>

    <!-- График: столбцы + столбцы (количество и выручка рядом) -->
    <div class="card-glass p-4 mb-4">
        <h5 class="mb-3"><i class="fas fa-chart-simple"></i> Статистика по услугам</h5>
        <canvas id="servicesChart" height="120"></canvas>
        <div class="text-center text-white-50 mt-2">
            <small>📊 Синий столбец — количество заказов | Красный столбец — выручка (₽)</small>
        </div>
    </div>

    <!-- Таблица -->
    <div class="table-custom">
        <table class="table mb-0">
            <thead>
                <tr>
                    <th>Услуга</th>
                    <th>Количество заказов</th>
                    <th>Выручка (₽)</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($service_stats)): ?>
                    <tr><td colspan="3" class="text-center">Нет данных за выбранный период</td></tr>
                <?php else: ?>
                    <?php foreach ($service_stats as $s): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($s['service_name']); ?></td>
                            <td><span class="badge bg-primary"><?php echo $s['orders_count']; ?></span></td>
                            <td class="fw-bold text-success"><?php echo number_format($s['total_revenue'], 2); ?> ₽</td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    const services = <?php echo json_encode($services_names); ?>;
    const ordersCounts = <?php echo json_encode($orders_counts); ?>;
    const revenues = <?php echo json_encode($revenues); ?>;

    const ctx = document.getElementById('servicesChart').getContext('2d');
    
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: services,
            datasets: [
                {
                    label: 'Количество заказов',
                    data: ordersCounts,
                    backgroundColor: 'rgba(54, 162, 235, 0.7)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1,
                    yAxisID: 'y'
                },
                {
                    label: 'Выручка (₽)',
                    data: revenues,
                    backgroundColor: 'rgba(255, 99, 132, 0.7)',
                    borderColor: 'rgba(255, 99, 132, 1)',
                    borderWidth: 1,
                    yAxisID: 'y1'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    position: 'top',
                    labels: { color: 'white', font: { size: 12 } }
                },
                tooltip: {
                    mode: 'index',
                    intersect: false,
                    callbacks: {
                        label: function(context) {
                            let label = context.dataset.label || '';
                            let value = context.raw;
                            if (context.dataset.label.includes('Выручка')) {
                                return label + ': ' + value.toLocaleString() + ' ₽';
                            }
                            return label + ': ' + value;
                        }
                    }
                }
            },
            scales: {
                y: {
                    title: {
                        display: true,
                        text: 'Количество заказов',
                        color: '#36a2eb'
                    },
                    ticks: { 
                        color: '#36a2eb', 
                        stepSize: 1,
                        precision: 0
                    },
                    grid: { color: 'rgba(255,255,255,0.1)' }
                },
                y1: {
                    position: 'right',
                    title: {
                        display: true,
                        text: 'Выручка (₽)',
                        color: '#ff6384'
                    },
                    ticks: { 
                        color: '#ff6384',
                        callback: function(value) {
                            return value.toLocaleString() + ' ₽';
                        }
                    },
                    grid: { drawOnChartArea: false }
                },
                x: {
                    ticks: { 
                        color: 'white', 
                        rotate: 45, 
                        maxRotation: 45, 
                        minRotation: 45,
                        font: { size: 11 }
                    },
                    grid: { color: 'rgba(255,255,255,0.1)' }
                }
            }
        }
    });
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>