<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
requireLogin();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$pdo = getPdo();
$errors = [];
$types = [];
$request = null;

if ($pdo === null) {
    $errors[] = 'Не удалось подключиться к базе данных.';
} elseif (!$id || $id < 1) {
    http_response_code(404);
    $errors[] = 'Заявка не найдена.';
} else {
    try {
        $stmt = $pdo->prepare("SELECT * FROM requests WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $request = $stmt->fetch();

        if (!$request) {
            http_response_code(404);
            $errors[] = 'Заявка не найдена.';
        } elseif ($request['student_id'] !== $_SESSION['user_id'] && !hasRole('staff')) {
            http_response_code(403);
            $errors[] = 'Доступ запрещён. Вы можете редактировать только свои заявки.';
            $request = null;
        } else {
            $types = $pdo->query("
                SELECT id, name, processing_days
                FROM certificate_types
                WHERE is_active = 1
                ORDER BY name
            ")->fetchAll();
        }
    } catch (PDOException $e) {
        error_log('Edit load error: ' . $e->getMessage());
        $errors[] = 'Ошибка загрузки данных заявки.';
    }
}

$typeId = $request['type_id'] ?? '';
$copies = $request['copies'] ?? '1';
$purpose = $request['purpose'] ?? '';
$groupName = $request['group_name'] ?? '';

if ($request && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $typeId = trim($_POST['type_id'] ?? '');
    $copies = trim($_POST['copies'] ?? '');
    $purpose = trim($_POST['purpose'] ?? '');
    $groupName = trim($_POST['group_name'] ?? '');

    if ($request['status'] !== 'Новая') {
        $errors[] = 'Редактирование запрещено: заявка уже находится в статусе «' . $request['status'] . '».';
    }

    if ($groupName === '') {
        $errors[] = 'Укажите вашу учебную группу.';
    } elseif (mb_strlen($groupName) > 50) {
        $errors[] = 'Название группы не должно превышать 50 символов.';
    }

    $validTypeId = filter_var($typeId, FILTER_VALIDATE_INT);
    if (!$validTypeId || $validTypeId < 1) {
        $errors[] = 'Выберите вид справки.';
    } else {
        $chk = $pdo->prepare("SELECT id FROM certificate_types WHERE id = :id AND is_active = 1");
        $chk->execute([':id' => $validTypeId]);
        if (!$chk->fetch()) {
            $errors[] = 'Выбранный вид справки не существует или деактивирован.';
        }
    }

    $validCopies = filter_var($copies, FILTER_VALIDATE_INT);
    if ($copies === '' || $validCopies === false) {
        $errors[] = 'Укажите количество экземпляров целым числом.';
    } elseif ($validCopies < 1 || $validCopies > 5) {
        $errors[] = 'Количество экземпляров должно быть от 1 до 5.';
    }

    if ($purpose === '') {
        $errors[] = 'Укажите цель получения справки.';
    } elseif (mb_strlen($purpose) > 255) {
        $errors[] = 'Цель получения не должна превышать 255 символов.';
    }

    if (empty($errors)) {
        try {
            $upd = $pdo->prepare("
                UPDATE requests 
                SET group_name = :group_name, type_id = :type_id, copies = :copies, purpose = :purpose 
                WHERE id = :id AND status = 'Новая'
            ");
            $upd->execute([
                ':group_name' => $groupName,
                ':type_id' => $validTypeId,
                ':copies' => $validCopies,
                ':purpose' => $purpose,
                ':id' => $id,
            ]);
            header('Location: request_view.php?id=' . $id . '&updated=1');
            exit;
        } catch (PDOException $e) {
            error_log('Update request error: ' . $e->getMessage());
            $errors[] = 'Не удалось сохранить изменения.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Редактирование заявки — Учёт заявок на справки</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header class="site-header">
        <div class="header-inner">
            <a class="brand" href="<?= $request ? 'request_view.php?id=' . (int) $request['id'] : 'index.php' ?>">&larr; Назад</a>
            <nav class="nav" aria-label="Основная навигация">
                <a href="index.php">Заявки</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <article class="card form-card">
            <h1><?= $request ? 'Редактирование заявки № ' . (int) $request['id'] : 'Ошибка' ?></h1>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error" role="alert">
                    <strong>Ошибка:</strong>
                    <ul>
                        <?php foreach ($errors as $err): ?>
                            <li><?= h($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if ($request): ?>
                <form class="form-stack" method="post" action="request_edit.php?id=<?= (int) $request['id'] ?>" novalidate>
                    <div class="field">
                        <label for="group_name">Учебная группа *</label>
                        <input id="group_name" name="group_name" type="text" value="<?= h($groupName) ?>" required>
                    </div>

                    <div class="field">
                        <label for="type_id">Вид справки *</label>
                        <select id="type_id" name="type_id" required>
                            <option value="">— Выберите вид справки —</option>
                            <?php foreach ($types as $t): ?>
                                <option value="<?= (int) $t['id'] ?>" <?= (string) $typeId === (string) $t['id'] ? 'selected' : '' ?>>
                                    <?= h($t['name']) ?> (<?= (int) $t['processing_days'] ?> дн.)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label for="copies">Количество экземпляров (от 1 до 5) *</label>
                        <input id="copies" name="copies" type="number" min="1" max="5" value="<?= h((string) $copies) ?>" required>
                    </div>

                    <div class="field">
                        <label for="purpose">Цель получения справки *</label>
                        <textarea id="purpose" name="purpose" rows="3" maxlength="255" required><?= h((string) $purpose) ?></textarea>
                    </div>

                    <div class="actions-row">
                        <button class="btn btn-primary" type="submit">Сохранить изменения</button>
                        <a class="btn" href="request_view.php?id=<?= (int) $request['id'] ?>">Отмена</a>
                    </div>
                </form>
            <?php else: ?>
                <a class="btn" href="index.php">Вернуться к списку</a>
            <?php endif; ?>
        </article>
    </main>
</body>
</html>