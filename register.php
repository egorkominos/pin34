<?php
// register.php

session_start(); // Начинаем сессию, чтобы можно было сохранять данные пользователя после входа
require_once 'includes/db.php'; // Подключаем файл для работы с базой данных

$message = ''; // Переменная для вывода сообщений пользователю (например, об ошибках)

// Проверяем, была ли отправлена форма методом POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Получаем данные из формы, очищаем их от лишних пробелов
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // --- Валидация введенных данных ---
    if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
        $message = '<p style="color: red;">Все поля обязательны для заполнения.</p>';
    } elseif ($password !== $confirm_password) {
        // Проверяем, совпадают ли пароли
        $message = '<p style="color: red;">Пароли не совпадают.</p>';
    } else {
        // Проверяем, существует ли уже такой email или username в базе данных
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email OR username = :username");
            $stmt->execute(['email' => $email, 'username' => $username]);
            $existingUser = $stmt->fetch(); // Получаем данные, если пользователь найден

            if ($existingUser) {
                // Если пользователь существует, выводим ошибку
                $message = '<p style="color: red;">Пользователь с таким email или именем уже существует.</p>';
            } else {
                // --- Регистрация нового пользователя ---
                // Хешируем пароль для безопасности
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                // Готовим SQL-запрос для вставки нового пользователя в таблицу 'users'
                $stmt = $pdo->prepare("INSERT INTO users (username, email, password) VALUES (:username, :email, :password)");
                $stmt->execute([
                    'username' => $username,
                    'email' => $email,
                    'password' => $hashed_password
                ]);

                // Сообщение об успешной регистрации
                $message = '<p style="color: green;">Регистрация прошла успешно! Теперь вы можете <a href="login.php">войти</a>.</p>';
                // Очищаем поля формы для нового ввода (если нужно)
                // $username = $email = ''; // В данном случае просто выводим сообщение об успехе
            }
        } catch (\PDOException $e) {
            // Обработка ошибок при работе с базой данных
            $message = '<p style="color: red;">Ошибка при регистрации: ' . htmlspecialchars($e->getMessage()) . '</p>';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация</title>
    <link rel="stylesheet" href="css/style.css"> <!-- Подключаем общие стили -->
    <style>
        /* Дополнительные стили для формы регистрации/входа */
        .auth-form-container {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 70vh; /* Занимаем почти всю высоту окна */
        }
        .auth-form {
            background-color: #fff;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1); /* Легкая тень */
            width: 100%;
            max-width: 450px; /* Максимальная ширина формы */
            text-align: center; /* Центрируем текст внутри формы */
        }
        .auth-form h2 {
            margin-bottom: 30px;
            color: #3498db; /* Синий цвет заголовка */
        }
        .auth-form div {
            margin-bottom: 20px;
            text-align: left; /* Выравниваем метки по левому краю */
        }
        .auth-form label {
            display: block; /* Метка на отдельной строке */
            margin-bottom: 8px;
            font-weight: bold;
            color: #555;
        }
        .auth-form input[type="text"],
        .auth-form input[type="email"],
        .auth-form input[type="password"] {
            width: calc(100% - 20px); /* Ширина поля ввода */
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
            transition: background-color 0.3s ease; /* Плавное изменение цвета */
            width: 100%; /* Кнопка на всю ширину */
            font-size: 16px;
        }
        .auth-form button:hover {
            background-color: #2980b9; /* Цвет кнопки при наведении */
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
    <!-- Шапка сайта (такая же, как в index.php) -->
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
                <h2>Регистрация</h2>
                <div class="message"><?= $message ?></div> <!-- Вывод сообщений -->
                <form action="register.php" method="POST">
                    <div>
                        <label for="username">Имя пользователя:</label>
                        <input type="text" id="username" name="username" required>
                    </div>
                    <div>
                        <label for="email">Email:</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    <div>
                        <label for="password">Пароль:</label>
                        <input type="password" id="password" name="password" required>
                    </div>
                    <div>
                        <label for="confirm_password">Подтвердите пароль:</label>
                        <input type="password" id="confirm_password" name="confirm_password" required>
                    </div>
                    <button type="submit">Зарегистрироваться</button>
                </form>
                <p style="margin-top: 15px;">Уже есть аккаунт? <a href="login.php">Войти</a></p>
            </div>
        </div>
    </main>

    <!-- Подвал (такой же, как в index.php) -->
    <footer>
        <div class="container">
            <p>&copy; 2023 Мой Визуальный Сайт. Все права защищены.</p>
        </div>
    </footer>

    <script src="js/script.js"></script> <!-- Подключаем общие скрипты -->
</body>
</html>