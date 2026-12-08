<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
requireLogin();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$request = null;
$logs = [];
$loadError = false;
$notFound = false;

$pdo = getPdo();
if ($pdo === null) {
    $loadError = true;
} elseif (!$id || $id < 1) {
    $notFound = true;
    http_response_code(404);
} else {
    try {
        $stmt = $pdo->prepare("
            SELECT
                r.id,
                r.student_id,
                r.group_name,
                r.copies,
                r.purpose,
                r.status,
                r.created_at,
                u.full_name AS student_name,
                ct.name AS type_name,
                ct.processing_days
            FROM requests r
            JOIN users u ON u.id = r.student_id
            JOIN certificate_types ct ON ct.id = r.type_id
            WHERE r.id = :id
        ");
        $stmt->execute([':id' => $id]);
        $request = $stmt->fetch();

        if (!$request) {
            $notFound = true;
            http_response_code(404);
        } else {
            $logStmt = $pdo->prepare("
                SELECT l.old_status, l.new_status, l.changed_at, u.full_name AS author_name
                FROM status_log l
                JOIN users u ON u.id = l.changed_by
                WHERE l.request_id = :id
                ORDER BY l.changed_at ASC
            ");
            $logStmt->execute([':id' => $id]);
            $logs = $logStmt->fetchAll();
        }
    } catch (PDOException $e) {
        error_log('Request view query error: ' . $e->getMessage());
        $loadError = true;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $request ? 'Заявка № ' . (int) $request['id'] : 'Заявка не найдена' ?> — Учёт заявок на справки</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <header class="site-header">
        <div class="header-inner">
            <a class="brand" href="index.php">&larr; Назад к списку заявок</a>
            <nav class="nav" aria-label="Основная навигация">
                <a href="index.php">Заявки</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <?php if (isset($_GET['issue_error'])): ?>
            <div class="alert alert-error">Ошибка: справка не готова или у вас нет прав на выдачу.</div>
        <?php endif; ?>
        <?php if (isset($_GET['issued'])): ?>
            <div class="alert alert-success">Справка успешно выдана!</div>
        <?php endif; ?>
        <?php if (isset($_GET['delete_error'])): ?>
            <div class="alert alert-error">Нельзя удалить заявку: она уже обрабатывается.</div>
        <?php endif; ?>

        <?php if ($loadError): ?>
            <section class="state-box error" role="alert">
                <h1>Ошибка загрузки данных</h1>
                <p>Не удалось получить сведения о заявке. Попробуйте обновить страницу позже.</p>
                <a class="btn btn-outline" href="index.php">Вернуться к списку заявок</a>
            </section>
        <?php elseif ($notFound): ?>
            <section class="state-box" role="status">
                <h1>Заявка не найдена (404)</h1>
                <p>Запрашиваемая запись отсутствует или была удалена.</p>
                <a class="btn btn-primary" href="index.php">Вернуться к списку заявок</a>
            </section>
        <?php else: ?>
            <article class="card">
                <div class="page-top">
                    <h1>Заявка № <?= (int) $request['id'] ?> от <?= h(date('d.m.Y', strtotime($request['created_at']))) ?></h1>
                    <span class="badge">Статус: <?= h($request['status']) ?></span>
                </div>

                <dl class="detail-grid">
                    <dt class="detail-label">Студент</dt>
                    <dd><?= h($request['student_name']) ?><?= $request['group_name'] ? ' (группа ' . h($request['group_name']) . ')' : '' ?></dd>

                    <dt class="detail-label">Вид справки</dt>
                    <dd><?= h($request['type_name']) ?> (срок изготовления: <?= (int) $request['processing_days'] ?> дн.)</dd>

                    <dt class="detail-label">Количество экземпляров</dt>
                    <dd><?= (int) $request['copies'] ?> шт.</dd>

                    <dt class="detail-label">Цель получения</dt>
                    <dd><?= h($request['purpose']) ?></dd>
                </dl>

                <div class="actions-row" aria-label="Доступные действия по заявке">
                    <?php if (hasRole('staff')): ?>
                        <?php if ($request['status'] === 'Новая'): ?>
                            <a href="request_status.php?id=<?= (int) $request['id'] ?>&status=В работе" class="btn btn-primary">Взять в работу</a>
                        <?php elseif ($request['status'] === 'В работе'): ?>
                            <a href="request_status.php?id=<?= (int) $request['id'] ?>&status=Готова" class="btn btn-primary">Отметить как Готова</a>
                        <?php elseif ($request['status'] === 'Готова'): ?>
                            <form method="post" action="request_issue.php" style="display:inline;">
                                <input type="hidden" name="id" value="<?= (int) $request['id'] ?>">
                                <button class="btn btn-primary" type="submit">Выдать справку</button>
                            </form>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php if ($request['status'] === 'Новая' && $request['student_id'] === $_SESSION['user_id']): ?>
                        <a href="request_edit.php?id=<?= (int) $request['id'] ?>" class="btn">Редактировать</a>

                        <form method="post" action="request_delete.php" style="display:inline;" onsubmit="return confirm('Вы уверены, что хотите удалить заявку?');">
                            <input type="hidden" name="id" value="<?= (int) $request['id'] ?>">
                            <button class="btn btn-danger" type="submit">Удалить</button>
                        </form>

                        <a href="request_status.php?id=<?= (int) $request['id'] ?>&status=Отклонена" class="btn btn-outline">Отменить заявку</a>
                    <?php endif; ?>
                </div>

                <hr>
                <h2>Журнал статусов</h2>
                <?php if (count($logs) === 0): ?>
                    <p><?= h(date('d.m.Y H:i', strtotime($request['created_at']))) ?> — Заявка создана (статус «Новая»).</p>
                <?php else: ?>
                    <ul class="log-list">
                        <?php foreach ($logs as $item): ?>
                            <li>
                                <?= h(date('d.m.Y H:i', strtotime($item['changed_at']))) ?> —
                                «<?= h($item['old_status']) ?>» &rarr; «<?= h($item['new_status']) ?>»
                                (<?= h($item['author_name']) ?>)
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </article>
        <?php endif; ?>
    </main>
</body>
</html>