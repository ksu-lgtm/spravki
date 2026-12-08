<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
requireLogin();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$newStatus = trim($_GET['status'] ?? '');
$pdo = getPdo();

$allowedTransitions = [
    'Новая' => ['В работе', 'Отклонена'],
    'В работе' => ['Готова']
];

if ($pdo === null || !$id || $id < 1 || !$newStatus) {
    header('Location: index.php');
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT status, student_id FROM requests WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();

    if (!$row) {
        header('Location: index.php');
        exit;
    }

    $currentStatus = $row['status'];

    // Проверка прав
    if (hasRole('staff')) {
        // Сотрудник может двигать по схеме
        if (!isset($allowedTransitions[$currentStatus]) || !in_array($newStatus, $allowedTransitions[$currentStatus], true)) {
            header("Location: request_view.php?id=$id&status_error=1");
            exit;
        }
    } elseif ($row['student_id'] === $_SESSION['user_id']) {
        // Студент может только отклонить свою новую заявку
        if ($currentStatus !== 'Новая' || $newStatus !== 'Отклонена') {
            header("Location: request_view.php?id=$id&status_error=1");
            exit;
        }
    } else {
        die('403 Доступ запрещён');
    }

    $pdo->beginTransaction();

    $upd = $pdo->prepare("UPDATE requests SET status = :status WHERE id = :id");
    $upd->execute([':status' => $newStatus, ':id' => $id]);

    $log = $pdo->prepare("
        INSERT INTO status_log (request_id, changed_by, old_status, new_status)
        VALUES (:request_id, :changed_by, :old_status, :new_status)
    ");
    $log->execute([
        ':request_id' => $id,
        ':changed_by' => $_SESSION['user_id'],
        ':old_status' => $currentStatus,
        ':new_status' => $newStatus,
    ]);

    $pdo->commit();
    header("Location: request_view.php?id=$id&status_updated=1");
    exit;

} catch (PDOException $e) {
    if ($pdo->inTransaction())
        $pdo->rollBack();
    error_log('Status change error: ' . $e->getMessage());
    header("Location: request_view.php?id=$id&status_error=1");
    exit;
}