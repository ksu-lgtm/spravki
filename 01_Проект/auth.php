<?php
require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Проверка, авторизован ли пользователь
 */
function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']);
}

/**
 * Получение текущего пользователя из БД (для свежих данных о роли)
 */
function getCurrentUser(PDO $pdo): ?array
{
    if (!isLoggedIn())
        return null;
    $stmt = $pdo->prepare("SELECT id, full_name, role FROM users WHERE id = :id");
    $stmt->execute([':id' => $_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

/**
 * Проверка роли
 */
function hasRole(string $role): bool
{
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === $role;
}

/**
 * Редирект на вход, если не авторизован
 */
function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Защита маршрута по роли
 */
function requireRole(string $role): void
{
    requireLogin();
    if (!hasRole($role)) {
        http_response_code(403);
        die('403 Доступ запрещён. Недостаточно прав.');
    }
}