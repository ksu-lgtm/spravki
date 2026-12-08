<?php
$password = 'password123';
$hash = password_hash($password, PASSWORD_DEFAULT);
echo "Ваш новый хеш: <br><b>" . $hash . "</b>";
?>