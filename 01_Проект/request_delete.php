<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$pdo = getPdo();

if ($pdo === null || !$id || $id < 1) {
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

    // Проверка прав: удалять может только автор (если заявка Новая) или сотрудник
    if ($row['student_id'] !== $_SESSION['user_id'] && !hasRole('staff')) {
        header('Location: index.php?access_denied=1');
        exit;
    }

    if ($row['status'] !== 'Новая') {
        header('Location: request_view.php?id=' . $id . '&delete_error=1');
        exit;
    }

    $del = $pdo->prepare("DELETE FROM requests WHERE id = :id AND status = 'Новая'");
    $del->execute([':id' => $id]);

    header('Location: index.php?deleted=1');
    exit;
} catch (PDOException $e) {
    error_log('Delete request error: ' . $e->getMessage());
    header('Location: request_view.php?id=' . $id . '&delete_error=1');
    exit;
}