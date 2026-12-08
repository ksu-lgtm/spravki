<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
requireLogin();

$pdo = getPdo();
$errors = [];
$types = [];

// Значения по умолчанию (сохраняются при ошибке)
$typeId = '';
$copies = '1';
$purpose = '';
$groupName = '';

$defaultStudentId = (int) $_SESSION['user_id'];

if ($pdo === null) {
    $errors[] = 'Не удалось подключиться к базе данных.';
} else {
    try {
        $types = $pdo->query("
            SELECT id, name, processing_days
            FROM certificate_types
            WHERE is_active = 1
            ORDER BY name
        ")->fetchAll();
    } catch (PDOException $e) {
        error_log('Load types error: ' . $e->getMessage());
        $errors[] = 'Ошибка загрузки справочника видов справок.';
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($errors)) {
        $typeId = trim($_POST['type_id'] ?? '');
        $copies = trim($_POST['copies'] ?? '');
        $purpose = trim($_POST['purpose'] ?? '');
        $groupName = trim($_POST['group_name'] ?? '');

        // Проверка группы
        if ($groupName === '') {
            $errors[] = 'Укажите вашу учебную группу.';
        } elseif (mb_strlen($groupName) > 50) {
            $errors[] = 'Название группы не должно превышать 50 символов.';
        }

        // 1. Проверка вида справки
        $validTypeId = filter_var($typeId, FILTER_VALIDATE_INT);
        if (!$validTypeId || $validTypeId < 1) {
            $errors[] = 'Выберите вид справки.';
        } else {
            $chk = $pdo->prepare("SELECT id FROM certificate_types WHERE id = :id AND is_active = 1");
            $chk->execute([':id' => $validTypeId]);
            if (!$chk->fetch()) {
                $errors[] = 'Выбранный вид справки не существует или недоступен для заказа.';
            }
        }

        // 2. Проверка количества экземпляров
        $validCopies = filter_var($copies, FILTER_VALIDATE_INT);
        if ($copies === '' || $validCopies === false) {
            $errors[] = 'Укажите количество экземпляров целым числом.';
        } elseif ($validCopies < 1 || $validCopies > 5) {
            $errors[] = 'Количество экземпляров должно быть от 1 до 5.';
        }

        // 3. Проверка цели получения
        if ($purpose === '') {
            $errors[] = 'Укажите цель получения справки.';
        } elseif (mb_strlen($purpose) > 255) {
            $errors[] = 'Цель получения не должна превышать 255 символов.';
        }

        // Если ошибок нет — сохраняем в транзакции
        if (empty($errors)) {
            try {
                $pdo->beginTransaction();

                $ins = $pdo->prepare("
                    INSERT INTO requests (student_id, group_name, type_id, copies, purpose, status)
                    VALUES (:student_id, :group_name, :type_id, :copies, :purpose, 'Новая')
                ");
                $ins->execute([
                    ':student_id' => $defaultStudentId,
                    ':group_name' => $groupName,
                    ':type_id' => $validTypeId,
                    ':copies' => $validCopies,
                    ':purpose' => $purpose,
                ]);
                $newId = (int) $pdo->lastInsertId();

                $log = $pdo->prepare("
                    INSERT INTO status_log (request_id, changed_by, old_status, new_status)
                    VALUES (:request_id, :changed_by, 'Новая', 'Новая')
                ");
                $log->execute([
                    ':request_id' => $newId,
                    ':changed_by' => $defaultStudentId,
                ]);

                $pdo->commit();
                header('Location: request_view.php?id=' . $newId . '&created=1');
                exit;
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Create request error: ' . $e->getMessage());
                $errors[] = 'Не удалось сохранить заявку. Попробуйте позже.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Новая заявка — Учёт заявок на справки</title>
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
        <article class="card form-card">
            <h1>Создание заявки на справку</h1>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error" role="alert">
                    <strong>Проверьте заполнение формы:</strong>
                    <ul>
                        <?php foreach ($errors as $err): ?>
                            <li><?= h($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form class="form-stack" method="post" action="request_create.php" novalidate>
                <div class="field">
                    <label for="group_name">Учебная группа *</label>
                    <input id="group_name" name="group_name" type="text" value="<?= h($groupName) ?>" placeholder="Например: 4ИСИП-1023" required>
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
                    <input id="copies" name="copies" type="number" min="1" max="5" value="<?= h($copies) ?>" required>
                </div>

                <div class="field">
                    <label for="purpose">Цель получения справки *</label>
                    <textarea id="purpose" name="purpose" rows="3" maxlength="255" required placeholder="Например: По месту требования"><?= h($purpose) ?></textarea>
                </div>

                <div class="actions-row">
                    <button class="btn btn-primary" type="submit">Отправить заявку</button>
                    <a class="btn" href="index.php">Отмена</a>
                </div>
            </form>
        </article>
    </main>
</body>
</html>