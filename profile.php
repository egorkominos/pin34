<?php
// profile.php

session_start(); // Начинаем сессию
require_once 'includes/db.php'; // Подключаем файл для работы с базой данных

$user_profile = null; // Информация о профиле пользователя
$user_photos = [];   // Фотографии пользователя
$is_owner = false;   // Флаг, показывающий, является ли текущий пользователь владельцем профиля

// Получаем ID пользователя из URL (GET-параметр user_id)
// Если user_id не передан, используем user_id из сессии (если пользователь авторизован)
$profile_user_id = null;
if (isset($_GET['user_id'])) {
    $profile_user_id = intval($_GET['user_id']); // Преобразуем в целое число для безопасности
} elseif (isset($_SESSION['user_id'])) {
    $profile_user_id = $_SESSION['user_id'];
    $is_owner = true; // Если user_id из сессии, значит это владелец профиля
}

// Если ID пользователя для профиля не определен, выводим ошибку или перенаправляем
if (!$profile_user_id) {
    $message = '<p style="color: red;">Не указан пользователь для отображения профиля.</p>';
} else {
    // --- Получаем информацию о пользователе ---
    try {
        $stmt = $pdo->prepare("SELECT id, username, email, avatar_url, created_at FROM users WHERE id = :user_id");
        $stmt->execute(['user_id' => $profile_user_id]);
        $user_profile = $stmt->fetch(); // Получаем данные пользователя

        // Если пользователь не найден
        if (!$user_profile) {
            $message = '<p style="color: red;">Пользователь с таким ID не найден.</p>';
        } else {
            // Если текущий пользователь (из сессии) является владельцем профиля, устанавливаем флаг
            if (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $user_profile['id']) {
                $is_owner = true;
            }

            // --- Получаем фотографии этого пользователя ---
            $stmt = $pdo->prepare("SELECT * FROM photos WHERE user_id = :user_id ORDER BY created_at DESC");
            $stmt->execute(['user_id' => $profile_user_id]);
            $user_photos = $stmt->fetchAll();
        }

    } catch (\PDOException $e) {
        // Обработка ошибок при работе с базой данных
        $message = '<p style="color: red;">Ошибка при загрузке профиля: ' . htmlspecialchars($e->getMessage()) . '</p>';
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $user_profile ? htmlspecialchars($user_profile['username']) . ' - Профиль' : 'Профиль' ?></title>
    <link rel="stylesheet" href="css/style.css"> <!-- Подключаем общие стили -->
    <style>
        /* Стили для страницы профиля */
        .profile-container {
            display: flex;
            flex-direction: column; /* Элементы профиля располагаются вертикально */
            align-items: center;
            margin-top: 40px;
            background-color: #fff;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 700px;
            margin-left: auto;
            margin-right: auto;
        }
        .profile-header {
            text-align: center;
            margin-bottom: 30px;
            width: 100%;
        }
        .profile-avatar {
            width: 150px;
            height: 150px;
            border-radius: 50%; /* Круглый аватар */
            object-fit: cover; /* Обрезка по форме */
            margin-bottom: 15px;
            border: 3px solid #3498db;
        }
        .profile-header h2 {
            margin: 0 0 10px 0;
            color: #3498db;
            font-size: 36px;
        }
        .profile-header p {
            margin: 0;
            color: #777;
            font-size: 18px;
        }
        .profile-edit-button {
            background-color: #f39c12; /* Оранжевый цвет */
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            transition: background-color 0.3s ease;
            margin-top: 15px;
        }
        .profile-edit-button:hover {
            background-color: #e67e22;
        }

        .user-photos-section {
            margin-top: 40px;
            width: 100%;
        }
        .user-photos-section h3 {
            text-align: center;
            margin-bottom: 25px;
            color: #3498db;
            font-size: 28px;
        }
        .user-photos-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); /* Сетка фото пользователя */
            gap: 25px;
        }
        .user-photo-item {
            background-color: #f9f9f9;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .user-photo-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .user-photo-item img {
            width: 100%;
            height: 180px; /* Фиксированная высота */
            object-fit: cover;
            display: block;
        }
        .user-photo-info {
            padding: 12px;
        }
        .user-photo-info p {
            margin: 0 0 8px 0;
            font-size: 15px;
            color: #444;
            overflow: hidden; /* Обрезаем длинные подписи */
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .user-photo-info .photo-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 13px;
            color: #888;
        }
        .user-photo-info .photo-actions .like-count,
        .user-photo-info .photo-actions .comment-count {
            display: flex;
            align-items: center;
        }
        .user-photo-info .photo-actions .like-count i,
        .user-photo-info .photo-actions .comment-count i {
            margin-right: 5px;
            font-size: 16px; /* Иконка */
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
        <?php if ($message): // Выводим сообщение, если оно есть ?>
            <div class="container">
                <?= $message ?>
            </div>
        <?php elseif ($user_profile): // Если информация о пользователе загружена ?>
            <div class="container profile-container">
                <div class="profile-header">
                    <!-- Отображаем аватар. Если нет, можно показать дефолтный -->
                    <img src="" alt="Аватар <?= htmlspecialchars($user_profile['username']) ?>" class="profile-avatar">
                    <h2><?= htmlspecialchars($user_profile['username']) ?></h2>
                    <p>Email: <?= htmlspecialchars($user_profile['email']) ?></p>
                    <p>Зарегистрирован: <?= date('d.m.Y H:i', strtotime($user_profile['created_at'])) ?></p>

                    <?php if ($is_owner): // Если это профиль текущего пользователя, показываем кнопку редактирования ?>
                        <a href="edit_profile.php" class="profile-edit-button">Редактировать профиль</a>
                    <?php endif; ?>
                </div>

                <!-- Блок с фотографиями пользователя -->
                <div class="user-photos-section">
                    <h3>Фотографии пользователя</h3>
                    <?php if (empty($user_photos)): ?>
                        <p>У этого пользователя пока нет фотографий.</p>
                    <?php else: ?>
                        <div class="user-photos-grid">
                            <?php foreach ($user_photos as $photo): ?>
                                <div class="user-photo-item">
                                    <img src="" alt="Фото <?= htmlspecialchars($photo['id']) ?>">
                                    <div class="user-photo-info">
                                        <p><?= htmlspecialchars($photo['caption'] ?? 'Без подписи') ?></p>
                                        <div class="photo-actions">
                                            <div class="like-count">
                                                <i class="icon-like">❤️</i>
                                                <span><?= $photo['likes'] ?? 0 ?></span>
                                            </div>
                                            <div class="comment-count">
                                                <i class="icon-comment">💬</i>
                                                <span><?= $photo['comments_count'] ?? 0 ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; // Конец блока if ($user_profile) ?>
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