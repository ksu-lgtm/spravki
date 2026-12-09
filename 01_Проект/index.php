<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
requireLogin();

$statusFilter = trim(filter_input(INPUT_GET, 'status') ?? '');
$searchQuery = trim(filter_input(INPUT_GET, 'q') ?? '');
$typeFilter = filter_input(INPUT_GET, 'type_id', FILTER_VALIDATE_INT) ?: 0;
$isStaff = hasRole('staff');
$types = [];
$limit = 10;
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
if (!$page || $page < 1) {
    $page = 1;
}


$requests = [];
$loadError = false;
$totalPages = 1;
$allowedStatuses = ['Новая', 'В работе', 'Готова', 'Выдана', 'Отклонена', 'Отменена'];

$pdo = getPdo();
if ($pdo === null) {
    $loadError = true;
} else {
    try {
        $types = $pdo->query("SELECT id, name FROM certificate_types ORDER BY name")->fetchAll();
        $from = " FROM requests r
                  JOIN users u ON u.id = r.student_id
                  JOIN certificate_types ct ON ct.id = r.type_id";
        $conditions = [];
        $params = [];
        if (!$isStaff) {
            $conditions[] = 'r.student_id = :viewer';
            $params[':viewer'] = (int) $_SESSION['user_id'];
        }
        if (in_array($statusFilter, $allowedStatuses, true)) {
            $conditions[] = 'r.status = :status';
            $params[':status'] = $statusFilter;
        }
        if ($typeFilter) {
            $conditions[] = 'r.type_id = :type';
            $params[':type'] = $typeFilter;
        }
        if ($searchQuery !== '') {
            $search = 'u.full_name LIKE :name OR CAST(r.id AS CHAR) = :number';
            $params[':name'] = '%' . $searchQuery . '%';
            $params[':number'] = $searchQuery;
            if (!$isStaff) {
                $search .= ' OR r.purpose LIKE :purpose';
                $params[':purpose'] = '%' . $searchQuery . '%';
            }
            $conditions[] = '(' . $search . ')';
        }
        if ($conditions) {
            $from .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $countStmt = $pdo->prepare('SELECT COUNT(*)' . $from);
        $countStmt->execute($params);
        $totalItems = $countStmt->fetchColumn();
        $totalPages = max(1, (int) ceil($totalItems / $limit));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $limit;
        $sql = 'SELECT r.id, r.created_at, r.copies, r.status, r.purpose,
                       u.full_name AS student_name, ct.name AS type_name' . $from;

        // Добавляем LIMIT и OFFSET для пагинации (используем привязку INT)
        $sql .= " ORDER BY r.id DESC LIMIT :limit OFFSET :offset";

        $stmt = $pdo->prepare($sql);
        // Привязываем параметры
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

        $stmt->execute();
        $requests = $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log('Requests list query error: ' . $e->getMessage());
        $loadError = true;
    }
}

// Функция для генерации ссылок пагинации с сохранением фильтров
function getPageUrl($pageNum, $statusFilter, $searchQuery, $typeFilter)
{
    $params = ['page' => $pageNum];
    if ($statusFilter !== '')
        $params['status'] = $statusFilter;
    if ($searchQuery !== '')
        $params['q'] = $searchQuery;
    if ($typeFilter)
        $params['type_id'] = $typeFilter;
    return 'index.php?' . http_build_query($params);
}
?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description"
        content="Онлайн-система учёта заявок на справки колледжа. Заказ справок об обучении, стипендии и для военкомата.">
    <meta name="keywords" content="справки, колледж, заказ справок, учёт заявок, учебное заведение">
    <title><?= $isStaff ? 'Все заявки' : 'Личный кабинет' ?> — Учёт справок</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Стили для карточек личного кабинета */
        .cabinet-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 16px;
            margin-bottom: 20px;
        }

        .request-card {
            background: #fff;
            border: 1px solid #e3e0d7;
            border-radius: 10px;
            padding: 20px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
        }

        .request-card h3 {
            margin: 0 0 10px;
            font-size: 18px;
            color: #1f513f;
        }

        .request-card .meta {
            font-size: 13px;
            color: #6b6a63;
            margin-bottom: 12px;
        }

        .request-card .status-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 15px;
        }

        .status-Новая {
            background: #e0f2fe;
            color: #0369a1;
        }

        .status-В\ работе {
            background: #fef08a;
            color: #854d0e;
        }

        .status-Готова {
            background: #dcfce7;
            color: #166534;
        }

        .status-Выдана {
            background: #f1f5f9;
            color: #475569;
        }

        .status-Отклонена {
            background: #fee2e2;
            color: #991b1b;
        }

        /* Стили для пагинации */
        .pagination {
            display: flex;
            gap: 8px;
            justify-content: center;
            margin-top: 24px;
            flex-wrap: wrap;
        }

        .pagination .btn {
            padding: 6px 12px;
            font-size: 14px;
        }

        .pagination .btn-active {
            background-color: #1f513f;
            color: #fff;
            border-color: #1f513f;
            pointer-events: none;
        }
    </style>
</head>

<body>
    <header class="site-header">
        <div class="header-inner">
            <a class="brand" href="index.php">Учёт заявок на справки</a>
            <nav class="nav" aria-label="Основная навигация">
                <a href="index.php" aria-current="page"><?= $isStaff ? 'Все заявки' : 'Мои заявки' ?></a>

                <?php if ($isStaff): ?>
                    <a href="stats.php">Статистика</a>
                <?php endif; ?>

                <a href="logout.php">Выйти (<?= h($_SESSION['user_name'] ?? '') ?>)</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <div class="page-top">
            <h1><?= $isStaff ? 'Рабочая панель (Все заявки)' : 'Личный кабинет' ?></h1>
            <?php if (!$isStaff): ?>
                <a class="btn btn-primary" href="request_create.php">+ Заказать справку</a>
            <?php endif; ?>
        </div>

        <form class="filters" method="get" action="index.php" aria-label="Фильтрация заявок">
            <?php if ($isStaff): ?>
                <div class="field">
                    <label for="q">Поиск (№ заявки или ФИО студента)</label>
                    <input id="q" name="q" type="search" value="<?= h($searchQuery) ?>"
                        placeholder="Например: Иванов или 1">
                </div>
            <?php else: ?>
                <div class="field">
                    <label for="q">Поиск по номеру, ФИО или цели получения</label>
                    <input id="q" name="q" type="search" value="<?= h($searchQuery) ?>" placeholder="Например: банк">
                </div>
            <?php endif; ?>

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
            <div class="field">
                <label for="type_id">Вид справки</label>
                <select id="type_id" name="type_id">
                    <option value="">Все виды</option>
                    <?php foreach ($types as $type): ?>
                        <option value="<?= (int) $type['id'] ?>" <?= (int) $type['id'] === $typeFilter ? 'selected' : '' ?>>
                            <?= h($type['name']) ?>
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
            </section>
        <?php elseif (count($requests) === 0): ?>
            <section class="state-box" aria-live="polite">
                <h2>Заявок не найдено</h2>
                <?php if ($statusFilter !== '' || $typeFilter || $searchQuery !== ''): ?>
                    <p>Попробуйте изменить условия поиска или сбросить фильтры.</p>
                <?php elseif (!$isStaff): ?>
                    <p>Вы можете заказать справку кнопкой выше.</p>
                <?php endif; ?>
            </section>
        <?php else: ?>

            <!-- ВЫВОД ДЛЯ СТУДЕНТА (КАРТОЧКИ) -->
            <?php if (!$isStaff): ?>
                <div class="cabinet-grid">
                    <?php foreach ($requests as $row):
                        $statusClass = 'status-' . str_replace(' ', '\ ', $row['status']);
                        ?>
                        <div class="request-card">
                            <div>
                                <h3><?= h($row['type_name']) ?></h3>
                                <div class="meta">Заявка №<?= (int) $row['id'] ?> от
                                    <?= h(date('d.m.Y', strtotime($row['created_at']))) ?>
                                </div>
                                <span class="status-badge <?= $statusClass ?>"><?= h($row['status']) ?></span>
                                <p style="font-size: 14px; margin-bottom: 15px;"><strong>Цель:</strong> <?= h($row['purpose']) ?>
                                </p>
                            </div>
                            <a class="btn btn-outline" style="width: 100%;"
                                href="request_view.php?id=<?= (int) $row['id'] ?>">Подробнее</a>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- ВЫВОД ДЛЯ СОТРУДНИКА (ТАБЛИЦА) -->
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
                                    <td data-label="№"><?= (int) $row['id'] ?></td>
                                    <td data-label="Дата"><?= h(date('d.m.Y', strtotime($row['created_at']))) ?></td>
                                    <td data-label="Студент"><?= h($row['student_name']) ?></td>
                                    <td data-label="Вид справки"><?= h($row['type_name']) ?></td>
                                    <td data-label="Экз."><?= (int) $row['copies'] ?></td>
                                    <td data-label="Статус"><span class="badge"><?= h($row['status']) ?></span></td>
                                    <td data-label="Действие"><a href="request_view.php?id=<?= (int) $row['id'] ?>">Открыть</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <!-- БЛОК ПАГИНАЦИИ -->
            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="<?= getPageUrl($page - 1, $statusFilter, $searchQuery, $typeFilter) ?>" class="btn btn-outline">&larr; Назад</a>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a href="<?= getPageUrl($i, $statusFilter, $searchQuery, $typeFilter) ?>"
                            class="btn <?= $i === $page ? 'btn-active' : 'btn-outline' ?>">
                            <?= $i ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="<?= getPageUrl($page + 1, $statusFilter, $searchQuery, $typeFilter) ?>" class="btn btn-outline">Вперед
                            &rarr;</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

        <?php endif; ?>
    </main>
</body>

</html>