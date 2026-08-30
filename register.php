<?php
require 'db.php';

$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name_parts = explode(' ', trim($_POST['name']), 2);
    $first_name = $name_parts[0];
    $last_name = $name_parts[1] ?? '';
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];

    if ($password !== $confirm) {
        $error = 'Пароли не совпадают.';
    } elseif (
        mb_strlen($password) < 8 ||
        !preg_match('/\d/', $password) ||
        !preg_match('/[a-zа-я]/ui', $password) ||
        !preg_match('/[A-ZА-Я]/u', $password)
    ) {
        $error = 'Пароль должен содержать не менее 8 символов, цифру, а также заглавную и строчную буквы.';
    } else {
        $stmt = $pdo->prepare("SELECT customer_id FROM customers WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'Пользователь с таким email уже зарегистрирован. Восстановите пароль или войдите.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO customers (first_name, last_name, email, phone, password_hash) VALUES (?, ?, ?, ?, ?)");
            if ($stmt->execute([$first_name, $last_name, $email, $phone, $hash])) {
                $success = true;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация — Spice House</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="auth-profile.css">
</head>
<body class="register-bg">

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

    <!-- Регистрация -->
    <main class="auth-wrapper">
        <?php if ($success): ?>
            <div id="confirm-box" class="auth-container wide" style="text-align: center;">
                <h2>Почти готово!</h2>
                <p class="auth-subtitle">Вы успешно зарегистрированы. На вашу почту отправлено письмо с подтверждением.</p>
                <a href="login.php" class="btn btn-terracotta" style="margin-top: 20px;">Перейти к авторизации</a>
            </div>
        <?php else: ?>
            <div id="register-box" class="auth-container wide">
                <h2>Создайте аккаунт</h2>
                <p class="auth-subtitle">Всего пара шагов — и вы сможете делать заказы быстрее, отслеживать их и сохранять любимые специи.</p>

                <?php if ($error): ?>
                    <div class="auth-error-msg" style="display: block;"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form method="POST" class="auth-form" id="register-form">
                    <div class="form-group">
                        <label for="reg-name">Имя и фамилия</label>
                        <input type="text" id="reg-name" name="name" placeholder="Иван Петров" required value="<?= isset($_POST['name']) ? htmlspecialchars($_POST['name']) : '' ?>">
                    </div>

                    <div class="form-group">
                        <label for="reg-email">Email</label>
                        <input type="email" id="reg-email" name="email" placeholder="ivan@example.com" required value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
                    </div>

                    <div class="form-group">
                        <label for="reg-password">Пароль</label>
                        <input type="password" id="reg-password" name="password" placeholder="придумайте пароль" oninput="validatePasswordRequirements(this.value)" required>
                        <ul class="password-requirements">
                            <li id="req-length">⚪ Минимум 8 символов</li>
                            <li id="req-digit">⚪ Содержать цифру</li>
                            <li id="req-cases">⚪ Содержать заглавную и строчную букву</li>
                        </ul>
                    </div>

                    <div class="form-group">
                        <label for="reg-confirm">Повторите пароль</label>
                        <input type="password" id="reg-confirm" name="confirm_password" placeholder="повторите пароль" oninput="checkPasswordMatch()" required>
                        <span id="confirm-error" class="field-error-text" style="display:none;">Пароли не совпадают</span>
                    </div>

                    <div class="form-group">
                        <label for="reg-phone">Телефон (для уведомлений)</label>
                        <input type="tel" id="reg-phone" name="phone" placeholder="+7 (900) 000-00-00" value="<?= isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : '' ?>">
                    </div>

                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" id="reg-consent" required>
                            <span>Я принимаю условия пользовательского соглашения и даю согласие на обработку персональных данных.</span>
                        </label>
                    </div>

                    <button type="submit" class="btn btn-terracotta btn-full">Зарегистрироваться</button>
                </form>

                <div class="auth-alt-action" style="margin-top: 20px;">
                    <span>Уже есть аккаунт?</span> <a href="login.php">Войти</a>
                </div>
            </div>
            
            <div class="benefits-section">
                <h3 style="font-family: 'Playfair Display', Georgia, serif; color: var(--terracotta); margin-bottom: 20px; font-size: 20px;">Что вы получите, зарегистрировавшись?</h3>
                <div class="benefits-grid">
                    <div class="benefit-card">
                        <div class="benefit-icon">📦</div>
                        <h4 style="font-size: 15px; margin: 10px 0 5px;">История заказов</h4>
                        <p style="font-size: 13px; color: #666; margin: 0;">Все заказы в одном месте.</p>
                    </div>
                    <div class="benefit-card">
                        <div class="benefit-icon">🤍</div>
                        <h4 style="font-size: 15px; margin: 10px 0 5px;">Избранное</h4>
                        <p style="font-size: 13px; color: #666; margin: 0;">Сохраняйте любимые специи.</p>
                    </div>
                    <div class="benefit-card">
                        <div class="benefit-icon">⚡</div>
                        <h4 style="font-size: 15px; margin: 10px 0 5px;">Быстрый заказ</h4>
                        <p style="font-size: 13px; color: #666; margin: 0;">Не вводите данные каждый раз.</p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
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
        function validatePasswordRequirements(val) {
            const reqLength = document.getElementById('req-length');
            const reqDigit = document.getElementById('req-digit');
            const reqCases = document.getElementById('req-cases');

            const isLength = val.length >= 8;
            const isDigit = /\d/.test(val);
            const isCases = /[a-zа-я]/.test(val) && /[A-ZА-Я]/.test(val);

            updateReqStatus(reqLength, isLength, "Минимум 8 символов");
            updateReqStatus(reqDigit, isDigit, "Содержать цифру");
            updateReqStatus(reqCases, isCases, "Содержать заглавную и строчную букву");
            checkPasswordMatch();
        }

        function updateReqStatus(el, isValid, text) {
            if (isValid) {
                el.className = "valid";
                el.textContent = "🟢 " + text;
            } else {
                el.className = "";
                el.textContent = "⚪ " + text;
            }
        }

        function checkPasswordMatch() {
            const pwd = document.getElementById('reg-password').value;
            const confirm = document.getElementById('reg-confirm').value;
            const err = document.getElementById('confirm-error');

            if (confirm.length > 0 && pwd !== confirm) {
                err.style.display = "block";
            } else {
                err.style.display = "none";
            }
        }
    </script>
</body>
</html>