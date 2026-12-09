<?php
require_once __DIR__ . '/auth.php';
requireLogin();
http_response_code(410);
header('Content-Type: text/plain; charset=UTF-8');
echo 'Для отмены новой заявки откройте её карточку и нажмите «Отменить заявку».';
