<?php
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$profile_message = '';
$profile_error = '';
$profile_form = [];


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');

    try {
        $stmt = $pdo->prepare("UPDATE customers SET phone = ?, address = ? WHERE customer_id = ?");
        $stmt->execute([
            $phone === '' ? null : $phone,
            $address === '' ? null : $address,
            $user_id
        ]);
        $profile_message = 'Изменения сохранены.';
    } catch (PDOException $e) {
        $profile_error = 'Не удалось сохранить данные. Попробуйте ещё раз.';
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($new_password !== $confirm_password) {
        $profile_error = 'Пароли не совпадают.';
    } elseif (
        mb_strlen($new_password) < 8 ||
        !preg_match('/\d/', $new_password) ||
        !preg_match('/[a-zа-я]/ui', $new_password) ||
        !preg_match('/[A-ZА-Я]/u', $new_password)
    ) {
        $profile_error = 'Новый пароль должен содержать не менее 8 символов, цифру, а также заглавную и строчную буквы.';
    } else {
        $stmt = $pdo->prepare("SELECT password_hash FROM customers WHERE customer_id = ?");
        $stmt->execute([$user_id]);
        $current_user = $stmt->fetch();

        if (!$current_user || !password_verify($current_password, $current_user['password_hash'])) {
            $profile_error = 'Текущий пароль указан неверно.';
        } else {
            try {
                $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE customers SET password_hash = ? WHERE customer_id = ?");
                $stmt->execute([$new_hash, $user_id]);
                $profile_message = 'Пароль успешно изменён.';
            } catch (PDOException $e) {
                $profile_error = 'Не удалось изменить пароль. Попробуйте ещё раз.';
            }
        }
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_wishlist'])) {
    $spice_id = (int)($_POST['spice_id'] ?? 0);

    if ($spice_id > 0) {
        try {
            $stmt = $pdo->prepare("DELETE FROM wishlist WHERE customer_id = ? AND spice_id = ?");
            $stmt->execute([$user_id, $spice_id]);
            header('Location: profile.php#tab-wishlist');
            exit;
        } catch (PDOException $e) {
            $profile_error = 'Не удалось удалить товар из избранного. Попробуйте ещё раз.';
        }
    }
}

$stmt = $pdo->prepare("SELECT * FROM customers WHERE customer_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit;
}

$stmt_orders = $pdo->prepare("SELECT * FROM orders WHERE customer_id = ? ORDER BY order_date DESC");
$stmt_orders->execute([$user_id]);
$orders = $stmt_orders->fetchAll();

$stmt_wishlist = $pdo->prepare("SELECT s.spice_id, s.title, s.description, s.price FROM wishlist w JOIN spices s ON s.spice_id = w.spice_id WHERE w.customer_id = ? ORDER BY w.wishlist_id");
$stmt_wishlist->execute([$user_id]);
$wishlist = $stmt_wishlist->fetchAll();

function getStatusClass($status) {
    switch (mb_strtolower($status)) {
        case 'доставлен': return 'status-delivered';
        case 'в пути': return 'status-shipped';
        case 'в обработке': return 'status-processing';
        case 'отменён': return 'status-cancelled';
        default: return 'status-processing';
    }
}

function getWishlistImage($title) {
    $title = mb_strtolower($title);
    $images = [
        'паприк' => 'img/к1.jfif',
        'куркум' => 'img/куркума индийская.jfif',
        'трюфел' => 'img/соль.jfif',
        'розмарин' => 'img/розмарин.jfif',
        'сумах' => 'img/сумах.jfif',
        'зир' => 'img/зира.jfif',
        'перец' => 'img/соль и перец.jfif',
        'шафран' => 'img/к7.jfif',
        'имбир' => 'img/к12.jfif',
        'корица' => 'img/к5.jfif',
        'карри' => 'img/к4.jfif',
        'сванск' => 'img/к10.jfif',
        'гарам' => 'img/к11.jfif',
        'кардамон' => 'img/к13.jfif',
        'тимьян' => 'img/к15.jfif',
        'лемонграсс' => 'img/к17.jfif',
        'чеснок' => 'img/к18.jfif'
    ];

    foreach ($images as $key => $image) {
        if (mb_stripos($title, $key) !== false) {
            return $image;
        }
    }

    return 'img/соль и перец.jfif';
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Личный кабинет — Spice House</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="auth-profile.css">
</head>
<body class="profile-bg">

    <!-- Хедер -->
    <header>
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
                <span class="active">👤</span>
            </div>
        </div>
    </header>

    <!-- Личный кабинет -->
    <main class="container profile-layout">
        <aside class="profile-sidebar">
            <div class="user-profile-summary">
                <div class="user-avatar"><?= mb_strtoupper(mb_substr($user['first_name'], 0, 1) . mb_substr($user['last_name'], 0, 1)) ?></div>
                <div class="user-name"><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></div>
                <div class="user-email"><?= htmlspecialchars($user['email']) ?></div>
                <?php if(isset($user['is_admin']) && $user['is_admin']): ?>
                    <a href="admin.php" class="btn btn-sm" style="margin-top:10px;">Админ-панель</a>
                <?php endif; ?>
            </div>
            <hr class="sidebar-divider">
            <nav class="sidebar-nav">
                <button class="nav-item active" onclick="switchTab('tab-data', this)">
                    <span class="nav-icon">👤</span> Мои данные
                </button>
                <button class="nav-item" onclick="switchTab('tab-orders', this)">
                    <span class="nav-icon">📋</span> Мои заказы
                </button>
                <button class="nav-item" onclick="switchTab('tab-wishlist', this)">
                    <span class="nav-icon">🤍</span> Избранное
                </button>
                <a href="logout.php" class="nav-item logout-link" style="text-decoration: none;">
                    <span class="nav-icon">🚪</span> Выход из аккаунта
                </a>
            </nav>
        </aside>

        <section class="profile-content">
            <?php if ($profile_message): ?>
                <div class="auth-success-msg" style="display:block; margin-bottom:20px;"><?= htmlspecialchars($profile_message) ?></div>
            <?php endif; ?>
            <?php if ($profile_error): ?>
                <div class="auth-error-msg" style="display:block; margin-bottom:20px;"><?= htmlspecialchars($profile_error) ?></div>
            <?php endif; ?>

            <div id="tab-data" class="profile-tab-content active">
                <div class="profile-card-decor">
                    <h2>Личная информация</h2>
                    <p class="subtitle">Здесь вы можете изменить свои контактные данные и адрес доставки.</p>

                    <form class="spice-form" method="POST" action="profile.php">
                        <div class="form-group">
                            <label>Имя и фамилия</label>
                            <input type="text" value="<?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?>" required disabled class="input-disabled">
                        </div>
                        <div class="form-group">
                            <label>Email (для входа)</label>
                            <input type="email" value="<?= htmlspecialchars($user['email']) ?>" disabled class="input-disabled">
                        </div>
                        <div class="form-group">
                            <label>Телефон</label>
                            <input type="tel" name="phone" value="<?= htmlspecialchars($profile_form['phone'] ?? $user['phone'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label>Адрес доставки по умолчанию</label>
                            <textarea name="address" rows="3" placeholder="Укажите город, улицу, дом, квартиру"><?= htmlspecialchars($profile_form['address'] ?? $user['address'] ?? '') ?></textarea>
                        </div>

                        <div class="form-actions-row">
                            <button type="submit" name="update_profile" class="btn btn-terracotta">Сохранить изменения</button>
                            <button type="button" class="btn btn-outline" onclick="openModal('change-pwd-modal')">Изменить пароль</button>
                        </div>
                    </form>

                    <hr class="section-divider" style="margin: 25px 0; border: none; border-top: 1px solid var(--border-color);">

                    <div class="subscription-block">
                        <h3>Управление подпиской</h3>
                        <label class="checkbox-label" style="display: flex; gap: 10px; align-items: center; margin-top: 10px;">
                            <input type="checkbox" checked>
                            <span>Я хочу получать рассылку о новинках и акциях.</span>
                        </label>
                        <button class="btn btn-outline" style="margin-top: 15px;" onclick="alert('Настройки подписки сохранены')">Сохранить настройки</button>
                    </div>
                </div>
            </div>

            <div id="tab-orders" class="profile-tab-content">
                <h2>История заказов</h2>
                <p class="subtitle">Здесь собраны все ваши заказы, их статусы и детали.</p>

                <div class="orders-filter-bar">
                    <select id="order-status-filter" onchange="filterOrders()">
                        <option value="all">Все заказы</option>
                        <option value="в обработке">В обработке</option>
                        <option value="в пути">В пути</option>
                        <option value="доставлен">Доставлен</option>
                        <option value="отменён">Отменён</option>
                    </select>
                    <input type="text" id="order-search" placeholder="Поиск по номеру заказа..." onkeyup="filterOrders()">
                </div>

                <div class="table-responsive">
                    <table class="orders-table" id="orders-table">
                        <thead>
                            <tr>
                                <th>№ заказа</th>
                                <th>Дата</th>
                                <th>Статус</th>
                                <th>Сумма</th>
                                <th>Действие</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($orders)): ?>
                                <tr><td colspan="5" style="text-align:center;">У вас пока нет заказов.</td></tr>
                            <?php else: ?>
                                <?php foreach($orders as $order): ?>
                                <tr data-status="<?= htmlspecialchars(mb_strtolower($order['status'])) ?>" data-number="#<?= $order['order_id'] ?>">
                                    <td>#<?= $order['order_id'] ?></td>
                                    <td><?= date('d.m.Y', strtotime($order['order_date'])) ?></td>
                                    <td><span class="status-badge <?= getStatusClass($order['status']) ?>"><?= htmlspecialchars($order['status']) ?></span></td>
                                    <td><?= number_format($order['total_amount'], 0, '', ' ') ?> ₽</td>
                                    <td><button class="btn btn-sm" onclick="openOrderDetail('<?= htmlspecialchars('#' . $order['order_id'], ENT_QUOTES) ?>', '<?= htmlspecialchars(date('d.m.Y', strtotime($order['order_date'])), ENT_QUOTES) ?>', '<?= htmlspecialchars($order['status'], ENT_QUOTES) ?>', '<?= htmlspecialchars(number_format($order['total_amount'], 0, '', ' ') . ' ₽', ENT_QUOTES) ?>')">Подробнее</button></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div id="tab-wishlist" class="profile-tab-content">
                <h2>Ваши избранные товары</h2>
                <p class="subtitle">Сохраняйте специи, которые вам понравились, чтобы быстро вернуться к ним позже.</p>

                <div class="catalog-grid profile-wishlist-grid" id="wishlist-grid">
                    <?php foreach ($wishlist as $spice): ?>
                        <div class="product-card catalog-card" id="wish-card-<?= (int)$spice['spice_id'] ?>" style="border: 1px solid #E6DFD3; padding: 15px; border-radius: 8px; text-align: center; position: relative;">
                            <form method="POST" action="profile.php#tab-wishlist" style="margin:0;">
                                <input type="hidden" name="spice_id" value="<?= (int)$spice['spice_id'] ?>">
                                <button type="submit" name="remove_wishlist" class="heart-icon active" style="position: absolute; top: 10px; right: 10px; cursor: pointer; background:none; border:0; padding:0; font-size: inherit;">❤️</button>
                            </form>
                            <img src="<?= htmlspecialchars(getWishlistImage($spice['title'])) ?>" alt="<?= htmlspecialchars($spice['title']) ?>" style="width: 100%; height: 150px; object-fit: cover; border-radius: 6px;">
                            <h3 style="margin: 10px 0; font-size: 16px;"><?= htmlspecialchars($spice['title']) ?></h3>
                            <div class="price" style="font-weight: bold; margin-bottom: 10px;"><?= htmlspecialchars($spice['price']) ?> ₽</div>
                            <button class="btn btn-terracotta btn-full" onclick="addToCart('<?= htmlspecialchars($spice['title'], ENT_QUOTES) ?>', <?= (float)$spice['price'] ?>)">В корзину</button>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div id="wishlist-empty" class="empty-state-box" style="display: <?= empty($wishlist) ? 'block' : 'none' ?>; padding: 30px; text-align: center; background: #FFF; border: 1px solid #E6DFD3; border-radius: 8px; margin-top: 20px;">
                    <p>У вас пока нет избранных товаров. Отправляйтесь в каталог, чтобы найти свои любимые специи!</p>
                    <a href="catalog.php" class="btn btn-terracotta" style="margin-top: 15px; display: inline-block; text-decoration: none;">Перейти в каталог</a>
                </div>
            </div>

            <div class="quick-nav-block">
                <h4>Быстрая навигация</h4>
                <div class="quick-links-flex">
                    <a href="catalog.php">🛒 Оформить новый заказ</a>
                    <a href="catalog.php">🔥 Посмотреть акции</a>
                </div>
            </div>
        </section>
    </main>

    <!-- Модальные окна -->
    <div id="change-pwd-modal" class="modal-overlay" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center;">
        <div class="modal-content-box" style="background: #FFF; padding: 30px; border-radius: 12px; width: 100%; max-width: 400px; position: relative;">
            <span class="close-modal" onclick="closeModal('change-pwd-modal')" style="position: absolute; right: 20px; top: 20px; cursor: pointer; font-size: 20px;">✖</span>
            <h2 class="modal-title" style="margin-bottom: 20px;">Смена пароля</h2>
            <form id="pwd-change-form" method="POST" action="profile.php" onsubmit="return validatePasswordForm(event)">
                <div class="form-group">
                    <label>Текущий пароль</label>
                    <input type="password" name="current_password" id="curr-pwd" required>
                </div>
                <div class="form-group">
                    <label>Новый пароль</label>
                    <input type="password" name="new_password" id="new-pwd" required>
                </div>
                <div class="form-group">
                    <label>Подтверждение нового пароля</label>
                    <input type="password" name="confirm_password" id="new-pwd-confirm" required>
                </div>
                <div id="pwd-error" class="auth-error-msg" style="display:none; color: red; margin-bottom: 15px;"></div>
                <button type="submit" name="change_password" class="btn btn-terracotta btn-full" style="margin-top: 15px;">Сохранить новый пароль</button>
            </form>
        </div>
    </div>

    <div id="order-detail-modal" class="modal-overlay" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center;">
        <div class="modal-content-box wide" style="background: #FFF; padding: 30px; border-radius: 12px; width: 100%; max-width: 500px; position: relative;">
            <span class="close-modal" onclick="closeModal('order-detail-modal')" style="position: absolute; right: 20px; top: 20px; cursor: pointer; font-size: 20px;">✖</span>
            <h2 class="modal-title" id="od-title">Детали заказа</h2>
            <p id="od-meta" style="color: #666; margin-bottom: 15px;"></p>

            <div class="order-summary-details" style="background: #FDFBF7; padding: 15px; border-radius: 8px; margin-top: 20px;">
                <p class="total" style="font-size: 18px;"><strong>Итого:</strong> <span id="od-total"></span></p>
            </div>

            <button class="btn btn-terracotta btn-full" style="margin-top: 20px;" onclick="closeModal('order-detail-modal')">Закрыть</button>
        </div>
    </div>

    <div id="modal-overlay" class="modal-overlay" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center;">
        <div class="modal-content-box wide" style="background: #FFF; padding: 30px; border-radius: 12px; width: 100%; max-width: 500px; position: relative; max-height: 90vh; overflow-y: auto;">
            <span class="close-modal" onclick="closeModal('modal-overlay')" style="position: absolute; right: 20px; top: 20px; cursor: pointer; font-size: 20px;">✖</span>
            <div id="modal-body"></div>
        </div>
    </div>

    <!-- Футер -->
    <footer>
        <div class="container footer-bottom" style="text-align: center; padding: 20px 0; color: #666; margin-top: 40px; border-top: 1px solid #E6DFD3;">
            &copy; 2026 Spice House. Все права защищены.
        </div>
    </footer>

    <!-- Скрипты -->
    <script src="script.js"></script>
    <script>
        function switchTab(tabId, btn) {
            document.querySelectorAll('.profile-tab-content').forEach(tab => tab.classList.remove('active'));
            document.querySelectorAll('.sidebar-nav .nav-item').forEach(b => b.classList.remove('active'));
            document.getElementById(tabId).classList.add('active');
            btn.classList.add('active');
        }

        function filterOrders() {
            const status = document.getElementById('order-status-filter').value.toLowerCase();
            const search = document.getElementById('order-search').value.toLowerCase();
            const rows = document.querySelectorAll('#orders-table tbody tr');

            rows.forEach(row => {
                const rowStatus = row.getAttribute('data-status');
                if(!rowStatus) return;

                const rowNumber = row.getAttribute('data-number').toLowerCase();

                const matchStatus = (status === 'all' || rowStatus === status);
                const matchSearch = rowNumber.includes(search);

                if (matchStatus && matchSearch) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }

        function openOrderDetail(num, date, status, sum) {
            document.getElementById('od-title').textContent = 'Заказ ' + num;
            document.getElementById('od-meta').textContent = `от ${date} | Статус: ${status}`;
            document.getElementById('od-total').textContent = sum;
            openModal('order-detail-modal');
        }

        function validatePasswordForm(e) {
            const newP = document.getElementById('new-pwd').value;
            const conf = document.getElementById('new-pwd-confirm').value;
            const err = document.getElementById('pwd-error');

            if (newP !== conf) {
                e.preventDefault();
                err.textContent = 'Пароли не совпадают';
                err.style.display = 'block';
                return false;
            }

            if (newP.length < 8 || !/\d/.test(newP) || !/[a-zа-я]/i.test(newP) || !/[A-ZА-Я]/.test(newP)) {
                e.preventDefault();
                err.textContent = 'Новый пароль должен содержать не менее 8 символов, цифру, а также заглавную и строчную буквы.';
                err.style.display = 'block';
                return false;
            }

            err.style.display = 'none';
            return true;
        }

        function openModal(id) {
            const modal = document.getElementById(id);
            if(modal) {
                modal.style.display = 'flex';
                setTimeout(() => { modal.classList.add('active'); }, 10);
            }
        }

        function closeModal(id) {
            const modal = document.getElementById(id);
            if(modal) {
                modal.classList.remove('active');
                setTimeout(() => { modal.style.display = 'none'; }, 300);
            }
        }
    </script>
</body>
</html>
