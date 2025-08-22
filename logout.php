<?php
// logout.php

session_start(); // Начинаем сессию, чтобы иметь доступ к ее данным

// Уничтожаем все переменные сессии
$_SESSION = array();

// Если сессия управляется через cookie, удаляем cookie сессии.
// Обратите внимание: это уничтожит сессию, а не только данные сессии!
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Уничтожаем саму сессию
session_destroy();

// Перенаправляем пользователя на главную страницу после выхода
header('Location: index.php');
exit();
?>