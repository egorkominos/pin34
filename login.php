<?php
// login.php

session_start(); // Начинаем сессию для хранения данных пользователя
require_once 'includes/db.php'; // Подключаем файл для работы с базой данных

$message = ''; // Переменная для вывода сообщений пользователю

// Проверяем, была ли отправлена форма методом POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']); // Получаем email и удаляем пробелы
    $password = $_POST['password']; // Получаем пароль

    // --- Валидация введенных данных ---
    if (empty($email) || empty($password)) {
        $message = '<p style="color: red;">Email и пароль обязательны для заполнения.</p>';
    } else {
        // --- Проверка пользователя в базе данных ---
        try {
            // Ищем пользователя по email
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email");
            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch(); // Получаем данные пользователя

            // Проверяем, найден ли пользователь и совпадает ли хешированный пароль
            if ($user && password_verify($password, $user['password'])) {
                // Если данные верны, устанавливаем переменные сессии
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                // Перенаправляем пользователя на главную страницу
                header('Location: index.php');
                exit(); // Прекращаем выполнение скрипта после перенаправления
            } else {
                // Если email или пароль неверны
                $message = '<p style="color: red;">Неверный email или пароль.</p>';
            }
        } catch (\PDOException $e) {
            // Обработка ошибок при работе с базой данных
            $message = '<p style="color: red;">Ошибка при входе: ' . htmlspecialchars($e->getMessage()) . '</p>';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход</title>
    <link rel="stylesheet" href="css/style.css"> <!-- Подключаем общие стили -->
    <style>
        /* Стили для формы входа (аналогичны register.php) */
        .auth-form-container {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 70vh;
        }
        .auth-form {
            background-color: #fff;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 450px;
            text-align: center;
        }
        .auth-form h2 {
            margin-bottom: 30px;
            color: #3498db;
        }
        .auth-form div {
            margin-bottom: 20px;
            text-align: left;
        }
        .auth-form label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #555;
        }
        .auth-form input[type="text"],
        .auth-form input[type="email"],
        .auth-form input[type="password"] {
            width: calc(100% - 20px);
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 16px;
        }
        .auth-form button {
            background-color: #3498db;
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
            transition: background-color 0.3s ease;
            width: 100%;
            font-size: 16px;
        }
        .auth-form button:hover {
            background-color: #2980b9;
        }
        .auth-form .message {
            margin-bottom: 15px;
        }
        .auth-form a {
            color: #3498db;
            text-decoration: none;
            transition: color 0.3s ease;
        }
        .auth-form a:hover {
            color: #2980b9;
        }
    </style>
</head>
<body>
    <!-- Шапка сайта -->
    <header>
        <div class="container">
            <div class="logo">Мой Сайт</div>
            <nav>
                <ul>
                    <li><a href="index.php" class="nav-link">Главная</a></li>
                    <li><a href="upload.php" class="nav-link">Загрузить</a></li>
                    <!-- Если пользователь не авторизован, показываем ссылку на регистрацию -->
                    <?php if (!isset($_SESSION['user_id'])): ?>
                        <li><a href="register.php" class="nav-link">Регистрация</a></li>
                    <?php else: ?>
                        <!-- Если авторизован, показываем профиль -->
                        <li><a href="profile.php?user_id=<?= $_SESSION['user_id'] ?>" class="nav-link">Профиль</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>

    <main>
        <div class="auth-form-container">
            <div class="auth-form">
                <h2>Вход</h2>
                <div class="message"><?= $message ?></div> <!-- Вывод сообщений -->
                <form action="login.php" method="POST">
                    <div>
                        <label for="email">Email:</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    <div>
                        <label for="password">Пароль:</label>
                        <input type="password" id="password" name="password" required>
                    </div>
                    <button type="submit">Войти</button>
                </form>
                <p style="margin-top: 15px;">Нет аккаунта? <a href="register.php">Зарегистрироваться</a></p>
            </div>
        </div>
    </main>

    <!-- Подвал -->
    <footer>
        <div class="container">
            <p>&copy; 2023 Мой Визуальный Сайт. Все права защищены.</p>
        </div>
    </footer>

    <script src="js/script.js"></script> <!-- Подключаем общие скрипты -->
</body>
</html>