<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

requireRole('staff'); // Только сотрудник может выдавать

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$pdo = getPdo();

if ($pdo === null || !$id || $id < 1) {
    header('Location: index.php');
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT status FROM requests WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();

    if (!$row || $row['status'] !== 'Готова') {
        header('Location: request_view.php?id=' . $id . '&issue_error=1');
        exit;
    }

    $pdo->beginTransaction();

    $upd = $pdo->prepare("UPDATE requests SET status = 'Выдана' WHERE id = :id AND status = 'Готова'");
    $upd->execute([':id' => $id]);

    $log = $pdo->prepare("
        INSERT INTO status_log (request_id, changed_by, old_status, new_status)
        VALUES (:request_id, :changed_by, 'Готова', 'Выдана')
    ");
    $log->execute([
        ':request_id' => $id,
        ':changed_by' => $_SESSION['user_id'],
    ]);

    $pdo->commit();
    header('Location: request_view.php?id=' . $id . '&issued=1');
    exit;
} catch (PDOException $e) {
    if ($pdo->inTransaction())
        $pdo->rollBack();
    error_log('Issue request error: ' . $e->getMessage());
    header('Location: request_view.php?id=' . $id . '&issue_error=1');
    exit;
}