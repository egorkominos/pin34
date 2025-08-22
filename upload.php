<?php
// upload.php

session_start(); // Начинаем сессию для проверки авторизации
require_once 'includes/db.php'; // Подключаем файл для работы с базой данных

// Проверяем, авторизован ли пользователь. Если нет, перенаправляем на страницу входа.
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$message = ''; // Переменная для вывода сообщений пользователю

// Проверяем, была ли отправлена форма методом POST и присутствует ли файл
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['photo'])) {

    $user_id = $_SESSION['user_id']; // ID текущего пользователя
    $caption = trim($_POST['caption']); // Подпись к фото

    // --- Обработка загрузки файла ---
    $file = $_FILES['photo']; // Получаем информацию о загруженном файле

    // Параметры для файла
    $fileName = $file['name'];       // Оригинальное имя файла
    $fileTmpName = $file['tmp_name']; // Временное имя файла на сервере
    $fileSize = $file['size'];       // Размер файла
    $fileError = $file['error'];     // Код ошибки загрузки
    $fileType = $file['type'];       // MIME-тип файла

    // --- Безопасная обработка имени файла ---
    // Получаем расширение файла
    $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    // Создаем новое уникальное имя файла, чтобы избежать перезаписи и проблем с именами
    // Используем user_id, текущее время и случайную строку
    $newFileName = $user_id . '_' . time() . '_' . uniqid() . '.' . $fileExt;
    // Указываем путь, куда будет сохранен файл
    $destination = 'uploads/' . $newFileName;

    // --- Валидация файла ---
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
    $maxFileSize = 5 * 1024 * 1024; // Максимальный размер файла 5MB

    // Проверяем, есть ли ошибки при загрузке
    if ($fileError === UPLOAD_ERR_OK) {
        // Проверяем допустимое расширение файла
        if (in_array($fileExt, $allowedExtensions)) {
            // Проверяем допустимый размер файла
            if ($fileSize <= $maxFileSize) {

                // --- Перемещаем файл из временного каталога в постоянное место ---
                if (move_uploaded_file($fileTmpName, $destination)) {
                    // Файл успешно загружен. Теперь сохраняем информацию о нем в БД.
                    try {
                        $stmt = $pdo->prepare("INSERT INTO photos (user_id, caption, image_url) VALUES (:user_id, :caption, :image_url)");
                        $stmt->execute([
                            'user_id' => $user_id,
                            'caption' => $caption,
                            'image_url' => $destination // Сохраняем путь к файлу
                        ]);
                        $message = '<p style="color: green;">Фотография успешно загружена!</p>';
                    } catch (\PDOException $e) {
                        // Обработка ошибки при сохранении в БД
                        // В реальном приложении лучше удалить загруженный файл, если он не был сохранен в БД
                        // unlink($destination);
                        $message = '<p style="color: red;">Ошибка сохранения данных о фотографии: ' . htmlspecialchars($e->getMessage()) . '</p>';
                    }
                } else {
                    // Ошибка при перемещении файла
                    $message = '<p style="color: red;">Ошибка при перемещении файла. Проверьте права доступа к папке ' . htmlspecialchars('uploads/') . '</p>';
                }
            } else {
                // Файл слишком большой
                $message = '<p style="color: red;">Размер файла превышает допустимый лимит (5MB).</p>';
            }
        } else {
            // Недопустимое расширение файла
            $message = '<p style="color: red;">Недопустимый формат файла. Разрешены только JPG, JPEG, PNG, GIF.</p>';
        }
    } else {
        // Другие ошибки при загрузке файла
        $message = '<p style="color: red;">Произошла ошибка при загрузке файла. Код ошибки: ' . $fileError . '</p>';
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Загрузить Фото</title>
    <link rel="stylesheet" href="css/style.css"> <!-- Подключаем общие стили -->
    <style>
        /* Стили для формы загрузки */
        .upload-form-container {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 70vh;
        }
        .upload-form {
            background-color: #fff;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 550px;
            text-align: center;
        }
        .upload-form h2 {
            margin-bottom: 30px;
            color: #3498db;
        }
        .upload-form div {
            margin-bottom: 20px;
            text-align: left;
        }
        .upload-form label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #555;
        }
        .upload-form input[type="text"],
        .upload-form textarea {
            width: calc(100% - 20px);
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 16px;
            box-sizing: border-box; /* Учитывает padding и border в общей ширине */
        }
        .upload-form textarea {
            resize: vertical; /* Разрешаем изменять размер только по вертикали */
            min-height: 100px;
        }
        .upload-form input[type="file"] {
            display: block; /* Чтобы работали стили */
            margin-top: 5px;
            margin-bottom: 10px;
            width: 100%;
            font-size: 16px;
        }
        /* Стиль для отображения имени выбранного файла */
        .upload-form input[type="file"]::file-selector-button {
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
        .upload-form input[type="file"]::file-selector-button:hover {
            background-color: #2980b9;
        }
        .upload-form button {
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
        .upload-form button:hover {
            background-color: #2980b9;
        }
        .upload-form .message {
            margin-bottom: 15px;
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
                        <!-- Добавим выход -->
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
        <div class="upload-form-container">
            <div class="upload-form">
                <h2>Загрузить новую фотографию</h2>
                <div class="message"><?= $message ?></div> <!-- Вывод сообщений -->
                <!-- Форма для загрузки файла. Важно: enctype="multipart/form-data" для работы с файлами! -->
                <form action="upload.php" method="POST" enctype="multipart/form-data">
                    <div>
                        <label for="photo">Выберите фотографию:</label>
                        <input type="file" id="photo" name="photo" accept=".jpg,.jpeg,.png,.gif" required>
                    </div>
                    <div>
                        <label for="caption">Подпись к фотографии:</label>
                        <textarea id="caption" name="caption"></textarea>
                    </div>
                    <button type="submit">Загрузить</button>
                </form>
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