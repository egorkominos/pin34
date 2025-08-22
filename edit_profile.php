<?php
// edit_profile.php

session_start(); // Начинаем сессию
require_once 'includes/db.php'; // Подключаем файл для работы с базой данных

// Проверяем, авторизован ли пользователь. Если нет, перенаправляем на страницу входа.
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id']; // ID текущего авторизованного пользователя
$user_data = null; // Информация о пользователе для заполнения формы
$message = '';     // Переменная для вывода сообщений

// --- Получаем текущие данные пользователя для заполнения формы ---
try {
    $stmt = $pdo->prepare("SELECT id, username, email, avatar_url FROM users WHERE id = :user_id");
    $stmt->execute(['user_id' => $user_id]);
    $user_data = $stmt->fetch();

    if (!$user_data) {
        // Пользователь не найден, что маловероятно, если он авторизован
        $message = '<p style="color: red;">Ошибка: Пользователь не найден.</p>';
    }
} catch (\PDOException $e) {
    $message = '<p style="color: red;">Ошибка при загрузке данных профиля: ' . htmlspecialchars($e->getMessage()) . '</p>';
}

// --- Обработка отправки формы ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Получаем данные из формы
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $avatar = $_FILES['avatar']; // Информация о загруженном аватаре

    // --- Валидация ---
    $errors = []; // Массив для хранения ошибок

    if (empty($username) || empty($email)) {
        $errors[] = 'Имя пользователя и Email обязательны.';
    }

    // Проверка пароля, если он был введен
    if (!empty($password)) {
        if ($password !== $confirm_password) {
            $errors[] = 'Пароли не совпадают.';
        }
        if (strlen($password) < 6) { // Минимальная длина пароля
            $errors[] = 'Пароль должен быть не менее 6 символов.';
        }
    }

    // --- Проверка уникальности (email, username), кроме текущего пользователя ---
    if ($user_data['email'] !== $email) { // Если email был изменен
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = :email AND id != :user_id");
            $stmt->execute(['email' => $email, 'user_id' => $user_id]);
            if ($stmt->fetchColumn() > 0) {
                $errors[] = 'Пользователь с таким Email уже существует.';
            }
        } catch (\PDOException $e) {
            $errors[] = 'Ошибка при проверке Email: ' . $e->getMessage();
        }
    }
    if ($user_data['username'] !== $username) { // Если имя пользователя было изменено
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = :username AND id != :user_id");
            $stmt->execute(['username' => $username, 'user_id' => $user_id]);
            if ($stmt->fetchColumn() > 0) {
                $errors[] = 'Пользователь с таким именем уже существует.';
            }
        } catch (\PDOException $e) {
            $errors[] = 'Ошибка при проверке имени пользователя: ' . $e->getMessage();
        }
    }

    // --- Если ошибок нет, обновляем данные ---
    if (empty($errors)) {
        try {
            $update_fields = []; // Массив для SQL-запроса UPDATE
            $params = ['user_id' => $user_id]; // Параметры для запроса

            // Обновляем имя пользователя, если оно было изменено
            if ($user_data['username'] !== $username) {
                $update_fields[] = 'username = :username';
                $params['username'] = $username;
            }

            // Обновляем email, если он был изменен
            if ($user_data['email'] !== $email) {
                $update_fields[] = 'email = :email';
                $params['email'] = $email;
            }

            // Обновляем пароль, если он был введен
            if (!empty($password)) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $update_fields[] = 'password = :password';
                $params['password'] = $hashed_password;
            }

            // --- Обработка загрузки нового аватара ---
            // Инициализируем $fileExt перед использованием
            $fileExt = '';
            if (!empty($avatar['name']) && $avatar['error'] === UPLOAD_ERR_OK) {
                $fileTmpName = $avatar['tmp_name'];
                $fileSize = $avatar['size'];
                // Определяем расширение файла
                $fileExt = strtolower(pathinfo($avatar['name'], PATHINFO_EXTENSION)); // <-- Исправлено: $fileExt определена здесь
                $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
                $maxFileSize = 2 * 1024 * 1024; // Макс. размер аватара 2MB

                if (in_array($fileExt, $allowedExtensions)) { // <-- Теперь $fileExt определена
                    if ($fileSize <= $maxFileSize) {
                        // Создаем уникальное имя файла для аватара
                        $newAvatarName = $user_id . '_avatar_' . time() . '.' . $fileExt;
                        $avatarDestination = 'images/avatars/' . $newAvatarName;

                        if (move_uploaded_file($fileTmpName, $avatarDestination)) {
                            // Удаляем старый аватар, если он был (опционально, для экономии места)
                            // if ($user_data['avatar_url'] && file_exists($user_data['avatar_url'])) {
                            //     unlink($user_data['avatar_url']); // Раскомментировать, если нужно удалять старые аватары
                            // }
                            $update_fields[] = 'avatar_url = :avatar_url';
                            $params['avatar_url'] = $avatarDestination;
                        } else {
                            $errors[] = 'Ошибка при загрузке аватара. Проверьте права доступа к папке images/avatars/.';
                        }
                    } else {
                        $errors[] = 'Размер аватара превышает допустимый лимит (2MB).';
                    }
                } else {
                    $errors[] = 'Недопустимый формат файла аватара. Разрешены только JPG, JPEG, PNG, GIF.';
                }
            }

            // --- Формируем и выполняем SQL-запрос UPDATE ---
            if (!empty($update_fields)) {
                $sql = "UPDATE users SET " . implode(', ', $update_fields) . " WHERE id = :user_id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);

                // Обновляем данные в сессии, если они изменились
                if (isset($params['username']) && $params['username'] !== $user_data['username']) {
                     $_SESSION['username'] = $params['username'];
                }
                // Аватар не обновляем в сессии, так как он не используется для навигации напрямую

                $message = '<p style="color: green;">Профиль успешно обновлен!</p>';
                // Обновляем $user_data, чтобы форма показала актуальные данные
                $user_data = array_merge($user_data, $params);
                if (isset($params['avatar_url'])) { // Добавляем новый аватар, если он был загружен
                     $user_data['avatar_url'] = $params['avatar_url'];
                }
                // Удаляем пароль из массива $user_data, чтобы он не отобразился в форме
                unset($user_data['password']);

            } else {
                $message = '<p style="color: orange;">Нет изменений для сохранения.</p>';
            }

        } catch (\PDOException $e) {
            $errors[] = 'Ошибка при обновлении профиля: ' . $e->getMessage();
        }
    }

    // Если были ошибки валидации, формируем сообщение из массива $errors
    if (!empty($errors)) {
        $message = '<p style="color: red;"><ul>';
        foreach ($errors as $error) {
            $message .= '<li>' . htmlspecialchars($error) . '</li>';
        }
        $message .= '</ul></p>';
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $user_data ? htmlspecialchars($user_data['username']) . ' - Редактировать профиль' : 'Редактировать профиль' ?></title>
    <link rel="stylesheet" href="css/style.css"> <!-- Подключаем общие стили -->
    <style>
        /* Стили для формы редактирования профиля */
        .edit-profile-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-top: 40px;
            background-color: #fff;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }
        .edit-profile-container h2 {
            margin-bottom: 30px;
            color: #3498db;
            text-align: center;
        }
        .edit-profile-container div {
            margin-bottom: 20px;
            text-align: left;
        }
        .edit-profile-container label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #555;
        }
        .edit-profile-container input[type="text"],
        .edit-profile-container input[type="email"],
        .edit-profile-container input[type="password"],
        .edit-profile-container textarea {
            width: calc(100% - 20px);
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 16px;
            box-sizing: border-box;
        }
        .edit-profile-container textarea {
            resize: vertical;
            min-height: 100px;
        }
        .edit-profile-container .avatar-section {
            text-align: center;
            margin-bottom: 20px;
        }
        .current-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            margin-bottom: 10px;
            border: 3px solid #ddd;
        }
        .edit-profile-container input[type="file"]::file-selector-button {
            background-color: #3498db;
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            margin-right: 10px;
            transition: background-color 0.3s ease;
        }
        .edit-profile-container input[type="file"]::file-selector-button:hover {
            background-color: #2980b9;
        }
        .edit-profile-container button[type="submit"] {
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
        .edit-profile-container button[type="submit"]:hover {
            background-color: #2980b9;
        }
        .edit-profile-container .message {
            margin-bottom: 15px;
        }
        .edit-profile-container .password-note {
            font-size: 12px;
            color: #888;
            margin-top: -15px;
            margin-bottom: 20px;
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
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li><a href="profile.php?user_id=<?= $_SESSION['user_id'] ?>" class="nav-link">Профиль</a></li>
                        <li><a href="logout.php" class="nav-link">Выйти</a></li>
                    <?php else: ?>
                        <li><a href="register.php" class="nav-link">Регистрация</a></li>
                        <li><a href="login.php" class="btn-login">Войти</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>

    <main>
        <div class="edit-profile-container">
            <h2>Редактировать профиль</h2>
            <div class="message"><?= $message ?></div>

            <?php if ($user_data): // Если данные пользователя загружены, выводим форму ?>
                <form action="edit_profile.php" method="POST" enctype="multipart/form-data">
                    <!-- Секция аватара -->
                    <div class="avatar-section">
                        <label>Текущий аватар:</label><br>
                        <img src="" alt="Текущий аватар" class="current-avatar"><br>
                        <label for="avatar">Новый аватар:</label>
                        <input type="file" id="avatar" name="avatar" accept=".jpg,.jpeg,.png,.gif">
                        <p class="password-note">Оставьте поле пустым, чтобы не менять аватар.</p>
                    </div>

                    <div>
                        <label for="username">Имя пользователя:</label>
                        <input type="text" id="username" name="username" value="<?= htmlspecialchars($user_data['username']) ?>" required>
                    </div>
                    <div>
                        <label for="email">Email:</label>
                        <input type="email" id="email" name="email" value="<?= htmlspecialchars($user_data['email']) ?>" required>
                    </div>
                    <div>
                        <label for="password">Новый пароль:</label>
                        <input type="password" id="password" name="password">
                        <p class="password-note">Оставьте поле пустым, чтобы не менять пароль.</p>
                    </div>
                    <div>
                        <label for="confirm_password">Подтвердите новый пароль:</label>
                        <input type="password" id="confirm_password" name="confirm_password">
                        <p class="password-note">Введите пароль еще раз, если меняете.</p>
                    </div>

                    <button type="submit">Сохранить изменения</button>
                </form>
            <?php else: // Если произошла ошибка при загрузке данных, выводим сообщение ?>
                <p><?= $message ?></p>
            <?php endif; ?>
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