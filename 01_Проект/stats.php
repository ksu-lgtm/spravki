<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
requireLogin();
requireRole('staff'); // Доступ только для сотрудников

$pdo = getPdo();
if ($pdo === null) {
    die('Ошибка подключения к БД');
}

// Замеряем время начала выполнения скрипта
$startTime = microtime(true);

// 1. Собираем статистику по статусам заявок
$statsQuery = $pdo->query("
    SELECT status, COUNT(*) as count 
    FROM requests 
    GROUP BY status
")->fetchAll(PDO::FETCH_KEY_PAIR); // Вернет массив вида ['Новая' => 10, 'Готова' => 5]

// Общее количество заявок
$totalRequests = array_sum($statsQuery);

// 2. Статистика по видам справок
$typesStats = $pdo->query("
    SELECT ct.name, COUNT(r.id) as count 
    FROM certificate_types ct
    LEFT JOIN requests r ON r.type_id = ct.id
    GROUP BY ct.id
    ORDER BY count DESC
")->fetchAll();

// 3. Среднее время обработки (от создания до выдачи)
// Вычисляем разницу в днях между created_at и changed_at (когда статус стал 'Выдана')
$avgTimeQuery = $pdo->query("
    SELECT AVG(DATEDIFF(l.changed_at, r.created_at)) as avg_days
    FROM status_log l
    JOIN requests r ON r.id = l.request_id
    WHERE l.new_status = 'Выдана'
")->fetch();
$avgDays = round($avgTimeQuery['avg_days'] ?? 0, 1);

// Замеряем время окончания
$endTime = microtime(true);
$executionTime = round(($endTime - $startTime) * 1000, 2); // в миллисекундах
?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Статистика — Учёт справок</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }

        .stat-card {
            background: #fff;
            border: 1px solid #e3e0d7;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
        }

        .stat-card h3 {
            margin: 0 0 10px;
            font-size: 14px;
            color: #6b6a63;
            text-transform: uppercase;
        }

        .stat-card .value {
            font-size: 28px;
            font-weight: 700;
            color: #1f513f;
        }

        .perf-box {
            background: #f1f5f9;
            padding: 15px;
            border-radius: 8px;
            margin-top: 20px;
            font-size: 14px;
            color: #475569;
            border-left: 4px solid #1f513f;
        }
    </style>
</head>

<body>
    <header class="site-header">
        <div class="header-inner">
            <a class="brand" href="index.php">Учёт заявок на справки</a>
            <nav class="nav" aria-label="Основная навигация">
                <a href="index.php">Заявки</a>
                <a href="stats.php" aria-current="page">Статистика</a>
                <a href="logout.php">Выйти (<?= h($_SESSION['user_name'] ?? '') ?>)</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <h1>Статистика обращений</h1>

        <div class="stats-grid">
            <div class="stat-card">
                <h3>Всего заявок</h3>
                <div class="value"><?= $totalRequests ?></div>
            </div>
            <div class="stat-card">
                <h3>Новые</h3>
                <div class="value"><?= $statsQuery['Новая'] ?? 0 ?></div>
            </div>
            <div class="stat-card">
                <h3>В работе</h3>
                <div class="value"><?= $statsQuery['В работе'] ?? 0 ?></div>
            </div>
            <div class="stat-card">
                <h3>Готовы</h3>
                <div class="value"><?= $statsQuery['Готова'] ?? 0 ?></div>
            </div>
            <div class="stat-card">
                <h3>Выданы</h3>
                <div class="value"><?= $statsQuery['Выдана'] ?? 0 ?></div>
            </div>
            <div class="stat-card">
                <h3>Ср. время выдачи</h3>
                <div class="value"><?= $avgDays ?> <span style="font-size: 14px; font-weight: normal;">дн.</span></div>
            </div>
        </div>

        <div class="card" style="margin-bottom: 20px;">
            <h2>Популярные виды справок</h2>
            <table>
                <thead>
                    <tr>
                        <th>Вид справки</th>
                        <th>Количество заказов</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($typesStats as $ts): ?>
                        <tr>
                            <td><?= h($ts['name']) ?></td>
                            <td><strong><?= (int) $ts['count'] ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="perf-box">
            <strong>Замер производительности:</strong> Страница статистики и SQL-запросы выполнены за
            <strong><?= $executionTime ?> мс</strong>.
        </div>
    </main>
</body>

</html>