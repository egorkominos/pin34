<?php
// index.php

// Запуск сессии для отслеживания авторизации пользователя
session_start();

// Подключение файла с настройками подключения к базе данных
require_once 'includes/db.php';

// --- Логика отображения ленты ---
$photos = []; // Инициализируем массив для хранения фотографий
try {
    // Получаем последние загруженные фотографии из базы данных
    // В этом запросе предполагается, что у вас есть таблица 'photos'
    // и в ней поля: id, user_id, caption, image_url, likes, comments_count, created_at
    // и что в таблице 'users' есть поля: id, username
    // Мы также делаем LEFT JOIN, чтобы получить имя пользователя для каждой фотографии.
    $stmt = $pdo->query("
        SELECT
            p.id, p.caption, p.image_url, p.likes, p.comments_count,
            u.username, u.avatar_url
        FROM photos p
        LEFT JOIN users u ON p.user_id = u.id
        ORDER BY p.created_at DESC
    ");
    $photos = $stmt->fetchAll(); // Получаем все строки результата

} catch (\PDOException $e) {
    // Обработка ошибки при запросе к базе данных
    // В реальном приложении лучше логировать эту ошибку
    echo "<p style='color: red;'>Ошибка получения данных: " . htmlspecialchars($e->getMessage()) . "</p>";
}

?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Мой Визуальный Сайт</title>
    <!-- Подключение файла стилей -->
    <link rel="stylesheet" href="css/style.css">
    <!-- Можно добавить иконки, например Font Awesome -->
    <!-- <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css"> -->
</head>
<body>
    <header>
        <div class="container">
            <div class="logo">Мой Сайт</div>
            <nav>
                <ul>
                    <li><a href="index.php" class="nav-link">Главная</a></li>
                    <li><a href="upload.php" class="nav-link">Загрузить</a></li>
                    <li>
                        <?php if (isset($_SESSION['user_id'])): // Проверяем, авторизован ли пользователь ?>
                            <a href="profile.php?user_id=<?= $_SESSION['user_id'] ?>" class="nav-link">Профиль</a>
                        <?php else: // Если не авторизован, показываем кнопку "Войти" ?>
                            <a href="login.php" class="btn-login">Войти</a>
                        <?php endif; ?>
                    </li>
                </ul>
            </nav>
        </div>
    </header>

    <main>
        <section class="gallery">
            <div class="container">
                <h2>Лента</h2>
                <div class="photo-grid">
                    <?php if (empty($photos)): // Если фотографий нет ?>
                        <p>Пока нет загруженных фотографий.</p>
                    <?php else: // Если фотографии есть, выводим их ?>
                        <?php foreach ($photos as $photo): // Перебираем каждую фотографию ?>
                            <div class="photo-item">
                                <!-- Изображение -->
                                <img src="" alt="Фото <?= htmlspecialchars($photo['id']) ?>">

                                <div class="photo-info">
                                    <!-- Подпись к фото -->
                                    <p class="photo-caption"><?= htmlspecialchars($photo['caption']) ?></p>
                                    <!-- Имя автора (получено через JOIN) -->
                                    <small>Автор: <?= htmlspecialchars($photo['username']) ?></small>
                                    <!-- Действия: комментарии и лайки -->
                                    <div class="actions">
                                        <button class="action-button comment-button" data-photo-id="<?= $photo['id'] ?>">
                                            <i class="icon-comment">💬</i> <span><?= $photo['comments_count'] ?? 0 ?></span>
                                        </button>
                                        <button class="action-button like-button" data-photo-id="<?= $photo['id'] ?>">
                                            <i class="icon-like">❤️</i> <span><?= $photo['likes'] ?? 0 ?></span>
                                        </button>
                                    </div>
                                </div>

                                <!-- Секция для комментариев (будет скрыта по умолчанию и показана по клику) -->
                                <div id="comments-for-photo-<?= $photo['id'] ?>" class="comments-section" style="display: none;">
                                    <!-- Комментарии будут загружаться сюда через JavaScript -->
                                </div>
                            </div>
                        <?php endforeach; // Конец цикла foreach ?>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    </main>

    <footer>
        <div class="container">
            <p>&copy; 2023 Мой Визуальный Сайт. Все права защищены.</p>
        </div>
    </footer>

    <!-- Подключение файла JavaScript -->
    <script src="js/script.js"></script>
</body>
</html>