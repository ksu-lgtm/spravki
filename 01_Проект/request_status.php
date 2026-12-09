<?php
require_once __DIR__ . '/auth.php';
requireLogin();

function failAction(int $code, string $message): void
{
    http_response_code($code);
    header('Content-Type: text/plain; charset=UTF-8');
    exit($message);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    failAction(405, 'Для изменения статуса используйте форму в карточке.');
}
if (!isset($_SESSION['action_token']) || !is_string($_POST['token'] ?? null)
    || !hash_equals($_SESSION['action_token'], $_POST['token'])) {
    failAction(403, 'Обновите карточку и повторите действие.');
}
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$target = $_POST['status'] ?? '';
$reason = is_string($_POST['reason'] ?? null) ? trim($_POST['reason']) : '';
$userId = (int) $_SESSION['user_id'];
$staff = hasRole('staff');
$pdo = getPdo();
if (!$pdo) {
    failAction(503, 'База данных недоступна.');
}
if (!$id || $id < 1) {
    failAction(404, 'Заявка не найдена.');
}
try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT status, student_id FROM requests WHERE id = ? FOR UPDATE');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row || (!$staff && (int) $row['student_id'] !== $userId)) {
        $pdo->rollBack();
        failAction(404, 'Заявка не найдена.');
    }
    $old = $row['status'];
    $transitions = $staff
        ? ['Новая' => ['В работе', 'Отклонена'], 'В работе' => ['Готова', 'Отклонена']]
        : ['Новая' => ['Отменена']];
    if (!in_array($target, $transitions[$old] ?? [], true)) {
        $pdo->rollBack();
        failAction(409, 'Переход недоступен. Обновите карточку заявки.');
    }
    if ($target === 'Отклонена' && ($reason === '' || mb_strlen($reason) > 255)) {
        $pdo->rollBack();
        failAction(422, 'Введите причину отклонения длиной до 255 символов.');
    }
    $stmt = $pdo->prepare('UPDATE requests SET status = ?,
        assigned_to = COALESCE(?, assigned_to), rejection_reason = ? WHERE id = ?');
    $stmt->execute([$target, $target === 'В работе' ? $userId : null,
        $target === 'Отклонена' ? $reason : null, $id]);
    $stmt = $pdo->prepare('INSERT INTO status_log (request_id, changed_by, old_status, new_status)
        VALUES (?, ?, ?, ?)');
    $stmt->execute([$id, $userId, $old, $target]);
    $pdo->commit();
    header('Location: request_view.php?id=' . $id, true, 303);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($e->getMessage());
    failAction(500, 'Не удалось сохранить изменение.');
}
