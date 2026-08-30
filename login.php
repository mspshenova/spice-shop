<?php
session_start();
require 'db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM customers WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['user_id'] = $user['customer_id'];
        $_SESSION['is_admin'] = $user['is_admin'];
        header("Location: profile.php");
        exit;
    } else {
        $error = 'Неверный email или пароль. Попробуйте ещё раз.';
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход в аккаунт — Spice House</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="auth-profile.css">
</head>
<body class="auth-bg">

    <!-- Хедер -->
    <header class="simplified-header">
        <div class="container header-inner">
            <a href="index.html" class="logo">
                <span class="logo-title">Spice House</span>
                <span class="logo-slogan">Дом, где рождается вкус</span>
            </a>
            <nav>
                <ul class="nav-menu">
                    <li><a href="index.html">Главная</a></li>
                    <li><a href="catalog.php">Каталог</a></li>
                    <li><a href="recipes.html">Рецепты</a></li>
                    <li><a href="delivery.html">Доставка</a></li>
                    <li><a href="reviews.html">Отзывы</a></li>
                    <li><a href="contacts.html">Контакты</a></li>
                </ul>
            </nav>
            <div class="header-icons">
                <span>🔍</span>
                <a href="profile.php#tab-wishlist" style="text-decoration: none; color: inherit;" title="Избранное"><span>🤍</span></a>
                <span onclick="openCartModal()" style="cursor: pointer;">🛒 (<span id="header-cart-count">0</span>)</span>
                <a href="profile.php" style="text-decoration: none; color: inherit;"><span class="active">👤</span></a>
            </div>
        </div>
    </header>

    <!-- Форма авторизации -->
    <main class="auth-wrapper">
        <div class="auth-container">
            <h2>Вход в аккаунт</h2>
            <p class="auth-subtitle">Войдите, чтобы управлять заказами, отслеживать доставку и сохранять избранное.</p>

            <?php if ($error): ?>
                <div class="auth-error-msg" style="display: block;"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" class="auth-form">
                <div class="form-group">
                    <label for="login-email">Email</label>
                    <div class="input-icon-wrapper">
                        <span class="input-icon-left"></span>
                        <input type="email" name="email" id="login-email" placeholder="example@mail.ru" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="login-password">Пароль</label>
                    <div class="input-icon-wrapper">
                        <span class="input-icon-left"></span>
                        <input type="password" name="password" id="login-password" placeholder="••••••••" required>
                        <span class="toggle-password" onclick="togglePassword('login-password', this)">👁️</span>
                    </div>
                </div>

                <div class="auth-options">
                    <label class="checkbox-label">
                        <input type="checkbox" name="remember">
                        <span>Запомнить меня на этом устройстве</span>
                    </label>
                </div>

                <button type="submit" class="btn btn-terracotta btn-full">Войти</button>
            </form>

            <div class="auth-divider">
                <span>или</span>
            </div>

            <div class="auth-alt-action">
                <span>Ещё нет аккаунта?</span> <a href="profile.php">Зарегистрируйтесь</a>
            </div>
        </div>
    </main>

    <!-- Футер -->
    <footer class="simplified-footer">
        <div class="container footer-simplified-inner">
            <p>&copy; 2026 Spice House. Все права защищены.</p>
            <div class="footer-links">
                <a href="#">Политика конфиденциальности</a>
                <a href="#">Пользовательское соглашение</a>
            </div>
        </div>
    </footer>

    <!-- Скрипты -->
    <script>
        function togglePassword(inputId, icon) {
            const input = document.getElementById(inputId);
            if (input.type === "password") {
                input.type = "text";
                icon.textContent = "🙈";
            } else {
                input.type = "password";
                icon.textContent = "👁️";
            }
        }
    </script>
</body>
</html>