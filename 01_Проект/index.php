<?php
require_once __DIR__ . '/db.php';

$statusFilter = trim($_GET['status'] ?? '');
$searchQuery = trim($_GET['q'] ?? '');
$requests = [];
$loadError = false;

$allowedStatuses = ['Новая', 'В работе', 'Готова', 'Выдана', 'Отклонена'];

$pdo = getPdo();
if ($pdo === null) {
    $loadError = true;
} else {
    try {
        $sql = "
            SELECT
                r.id,
                r.created_at,
                r.copies,
                r.status,
                u.full_name AS student_name,
                ct.name AS type_name
            FROM requests r
            JOIN users u ON u.id = r.student_id
            JOIN certificate_types ct ON ct.id = r.type_id
            WHERE 1=1
        ";
        $params = [];

        if ($statusFilter !== '' && in_array($statusFilter, $allowedStatuses, true)) {
            $sql .= " AND r.status = :status";
            $params[':status'] = $statusFilter;
        }

        if ($searchQuery !== '') {
            $sql .= " AND (u.full_name LIKE :q OR CAST(r.id AS CHAR) = :exact_id)";
            $params[':q'] = '%' . $searchQuery . '%';
            $params[':exact_id'] = $searchQuery;
        }

        $sql .= " ORDER BY r.id DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $requests = $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log('Requests list query error: ' . $e->getMessage());
        $loadError = true;
    }
}

function statusClass(string $status): string
{
    return match ($status) {
        'Новая' => 'badge-new',
        'В работе' => 'badge-work',
        'Готова' => 'badge-ready',
        'Выдана' => 'badge-done',
        'Отклонена' => 'badge-rejected',
        default => '',
    };
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Список заявок — Учёт заявок на справки колледжа</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="site-header">
    <div class="header-inner">
        <a class="brand" href="index.php">Учёт заявок на справки</a>
        <nav class="nav" aria-label="Основная навигация">
            <a href="index.php" aria-current="page">Заявки</a>
            <a href="request_view.php?id=1">Пример карточки</a>
        </nav>
    </div>
</header>

<main class="container">
    <div class="page-top">
        <h1>Список заявок</h1>
        <a class="btn btn-primary" href="#create-placeholder" aria-disabled="true">+ Создать заявку</a>
    </div>

    <form class="filters" method="get" action="index.php" aria-label="Фильтрация заявок">
        <div class="field">
            <label for="q">Поиск (№ заявки или ФИО студента)</label>
            <input id="q" name="q" type="search" value="<?= h($searchQuery) ?>" placeholder="Например: Кочеткова или 1">
        </div>
        <div class="field">
            <label for="status">Статус заявки</label>
            <select id="status" name="status">
                <option value="">Все статусы</option>
                <?php foreach ($allowedStatuses as $st): ?>
                    <option value="<?= h($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>>
                        <?= h($st) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="btn btn-primary" type="submit">Найти</button>
        <a class="btn btn-outline" href="index.php">Сброс</a>
    </form>

    <?php if ($loadError): ?>
        <section class="state-box error" role="alert">
            <h2>Не удалось загрузить данные</h2>
            <p>Сервис временно недоступен. Попробуйте обновить страницу позже.</p>
            <a class="btn btn-outline" href="index.php">Повторить попытку</a>
        </section>
    <?php elseif (count($requests) === 0): ?>
        <section class="state-box" aria-live="polite">
            <h2>Заявок не найдено</h2>
            <p>По заданным условиям фильтра записи отсутствуют.</p>
            <a class="btn btn-outline" href="index.php">Сбросить фильтры</a>
        </section>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th scope="col">№</th>
                    <th scope="col">Дата</th>
                    <th scope="col">Студент</th>
                    <th scope="col">Вид справки</th>
                    <th scope="col">Экз.</th>
                    <th scope="col">Статус</th>
                    <th scope="col">Действие</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($requests as $row): ?>
                    <tr>
                        <td data-label="№"><?= (int)$row['id'] ?></td>
                        <td data-label="Дата"><?= h(date('d.m.Y', strtotime($row['created_at']))) ?></td>
                        <td data-label="Студент"><?= h($row['student_name']) ?></td>
                        <td data-label="Вид справки"><?= h($row['type_name']) ?></td>
                        <td data-label="Экз."><?= (int)$row['copies'] ?></td>
                        <td data-label="Статус">
                            <span class="badge <?= statusClass($row['status']) ?>">
                                <?= h($row['status']) ?>
                            </span>
                        </td>
                        <td data-label="Действие">
                            <a href="request_view.php?id=<?= (int)$row['id'] ?>">Открыть</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>
</body>
</html>
