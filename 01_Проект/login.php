<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

$error = '';
$login = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($login === '' || $password === '') {
        $error = 'Заполните логин и пароль.';
    } else {
        $pdo = getPdo();
        if ($pdo === null) {
            $error = 'Ошибка подключения к БД.';
        } else {
            // В таблице users предполагается поле login (если нет - используйте email)
            // Если поля login нет, замените на email
            $stmt = $pdo->prepare("SELECT id, full_name, role, password_hash FROM users WHERE login = :login");
            $stmt->execute([':login' => $login]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['user_name'] = $user['full_name'];
                header('Location: index.php');
                exit;
            } else {
                $error = 'Неверный логин или пароль.';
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
    <title>Вход — Учёт заявок</title>
    <link rel="stylesheet" href="style.css">
</head>

<body class="login-page">
    <header class="site-header">
        <div class="header-inner">
            <a class="brand" href="index.php">Учёт заявок на справки</a>
        </div>
    </header>

    <main class="container">
        <article class="card form-card">
            <h1>Вход в систему</h1>
            <?php if ($error): ?>
                <div class="alert alert-error" role="alert">
                    <?= h($error) ?>
                </div>
            <?php endif; ?>
            <form class="form-stack" method="post" action="login.php" novalidate>
                <div class="field">
                    <label for="login">Логин *</label>
                    <input id="login" name="login" type="text" value="<?= h($login) ?>" required>
                </div>
                <div class="field">
                    <label for="password">Пароль *</label>
                    <input id="password" name="password" type="password" required>
                </div>
                <div class="actions-row">
                    <button class="btn btn-primary" type="submit">Войти</button>
                    <a class="btn" href="index.php">Отмена</a>
                </div>
            </form>
        </article>
    </main>
</body>

</html>