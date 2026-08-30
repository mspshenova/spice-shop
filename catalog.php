<?php
require 'db.php';


$where = [];
$params = [];

if (!empty($_GET['category'])) {
    $where[] = "s.category_id = ?";
    $params[] = $_GET['category'];
}

if (!empty($_GET['country'])) {
    $where[] = "s.country_id = ?";
    $params[] = $_GET['country'];
}

$sql = "SELECT s.*, c.category_name, co.country_name 
        FROM spices s
        LEFT JOIN categories c ON s.category_id = c.category_id
        LEFT JOIN countries co ON s.country_id = co.country_id";

if (count($where) > 0) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$spices = $stmt->fetchAll();

$categories = $pdo->query("SELECT * FROM categories")->fetchAll();
$countries = $pdo->query("SELECT * FROM countries")->fetchAll();


$legacy_images = [
    'паприка' => 'img/к1.jfif',
    'куркума' => 'img/куркума индийская.jfif',
    'розмарин' => 'img/розмарин.jfif',
    'зира' => 'img/к9.jfif', 
    'кумин' => 'img/зира.jfif',
    'сумах' => 'img/сумах.jfif',
    'трюфель' => 'img/соль.jfif',
    'глинтвейн' => 'img/глинтвейн.jfif',
    'прованские' => 'img/к2.jfif',
    'перец черный' => 'img/к3.jfif',
    'карри' => 'img/к4.jfif',
    'корица' => 'img/к5.jfif',
    'розовая' => 'img/к6.jfif',
    'шафран' => 'img/к7.jfif',
    'орегано' => 'img/к8.jfif',
    'бадьян' => 'img/к9.jfif',
    'анис' => 'img/к9.jfif',
    'сванская' => 'img/к10.jfif',
    'гарам' => 'img/к11.jfif',
    'имбирь' => 'img/к12.jfif',
    'кардамон' => 'img/к13.jfif',
    'хмели' => 'img/к14.jfif',
    'тимьян' => 'img/к15.jfif',
    'чабрец' => 'img/к15.jfif',
    'перец чили' => 'img/к16.jfif',
    'лемонграсс' => 'img/к17.jfif',
    'чеснок' => 'img/к18.jfif',
    '5 перцев' => 'img/к19.jfif',
    'пять перцев' => 'img/к19.jfif'
];

$category_placeholders = [
    'трав' => 'img/травы.jfif', 
    'экзот' => 'img/экзотика.jfif',
    'соль' => 'img/соль и перец.jfif',
    'перец' => 'img/соль и перец.jfif',
    'смес' => 'img/смеси специй.jfif',
    'молот' => 'img/копченая паприка.jfif',
    'целы' => 'img/соль и перец.jfif'
];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Каталог — Spice House</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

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
                    <li><a href="catalog.php" class="active">Каталог</a></li>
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
                <a href="profile.php" style="text-decoration: none; color: inherit;"><span>👤</span></a>
            </div>
        </div>
    </header>

    <!-- Баннер каталога -->
    <section class="catalog-banner">
        <div class="container catalog-banner-content">
            <h1>Найдите свой аромат</h1>
            <p>Более 150 натуральных специй, трав и смесей со всего света.</p>
            <a href="#catalog-content" class="btn">Перейти к новинкам</a>
        </div>
    </section>

    <!-- Основной контент каталога -->
    <section class="catalog-section container" id="catalog-content">
        
        <!-- Сайдбар с фильтрами -->
        <aside class="sidebar-filters">
            <form method="GET" action="catalog.php">
                <div class="filter-group">
                    <h3>Категории</h3>
                    <label>
                        <input type="radio" name="category" value="" <?= empty($_GET['category']) ? 'checked' : '' ?>> 
                        Все категории
                    </label>
                    <?php foreach($categories as $cat): ?>
                        <label>
                            <input type="radio" name="category" value="<?= $cat['category_id'] ?>" <?= (isset($_GET['category']) && $_GET['category'] == $cat['category_id']) ? 'checked' : '' ?>> 
                            <?= htmlspecialchars($cat['category_name']) ?>
                        </label>
                    <?php endforeach; ?>
                </div>

                <div class="filter-group">
                    <h3>Страна происхождения</h3>
                    <label>
                        <input type="radio" name="country" value="" <?= empty($_GET['country']) ? 'checked' : '' ?>> 
                        Все страны
                    </label>
                    <?php foreach($countries as $cnt): ?>
                        <label>
                            <input type="radio" name="country" value="<?= $cnt['country_id'] ?>" <?= (isset($_GET['country']) && $_GET['country'] == $cnt['country_id']) ? 'checked' : '' ?>> 
                            <?= htmlspecialchars($cnt['country_name']) ?>
                        </label>
                    <?php endforeach; ?>
                </div>

                <div class="filter-buttons">
                    <button type="submit" class="btn btn-apply">Применить фильтр</button>
                    <?php if (!empty($_GET['category']) || !empty($_GET['country'])): ?>
                        <a href="catalog.php" class="btn btn-reset">Сбросить</a>
                    <?php endif; ?>
                </div>
            </form>
        </aside>

        <!-- Сетка товаров -->
        <div class="catalog-grid" id="products-grid">
            <?php if (count($spices) > 0): ?>
                <?php foreach($spices as $spice): ?>
                    <?php 
                        
                        $category_name = $spice['category_name'] ?? '';
                        $fallback_img = 'img/placeholder.jpg';
                        
                        foreach ($category_placeholders as $cat_key => $cat_img) {
                            if (mb_stripos($category_name, $cat_key) !== false) {
                                $fallback_img = $cat_img;
                                break;
                            }
                        }

                        
                        $img_src = $fallback_img;
                        
                        if (!empty($spice['image_url'])) {
                            
                            $img_src = $spice['image_url'];
                        } else {
                            
                            foreach ($legacy_images as $key => $img) {
                                if (mb_stripos($spice['title'], $key) !== false) {
                                    $img_src = $img;
                                    break;
                                }
                            }
                        }
                    ?>
                    <div class="product-card catalog-card">
                        <img src="<?= htmlspecialchars($img_src) ?>" alt="<?= htmlspecialchars($spice['title']) ?>">
                        <h3><?= htmlspecialchars($spice['title']) ?></h3>
                        <p class="desc"><?= htmlspecialchars($spice['category_name'] ?? 'Не указана') ?> | <?= htmlspecialchars($spice['country_name'] ?? 'Не указана') ?></p>
                        <p class="weight" style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 100%;"><?= htmlspecialchars($spice['description']) ?></p>
                        <div class="price"><?= htmlspecialchars($spice['price']) ?> ₽</div>
                        <button class="btn" onclick="addToCart('<?= htmlspecialchars($spice['title']) ?>', <?= $spice['price'] ?>)">В корзину</button>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="grid-column: 1 / -1; text-align: center; font-size: 18px; color: #666; padding: 40px;">По вашему запросу ничего не найдено.</p>
            <?php endif; ?>
        </div>
    </section>

    <!-- Футер -->
    <footer>
        <div class="container">
            <div class="footer-grid">
                <div>
                    <div class="logo-title" style="color: var(--turmeric-gold); margin-bottom: 10px;">Spice House</div>
                    <p style="font-size: 14px; margin-bottom: 15px;">Дом, где рождается вкус</p>
                    <p>Подпишитесь на рассылку и получите скидку 10% на первый заказ:</p>
                    <form class="subscribe-form">
                        <input type="email" placeholder="Ваш Email">
                        <button type="submit" class="btn">Подписаться</button>
                    </form>
                </div>
                <div>
                    <h4>Информация</h4>
                    <ul>
                        <li><a href="#">О компании</a></li>
                        <li><a href="#">Оплата и доставка</a></li>
                        <li><a href="#">Возврат</a></li>
                        <li><a href="#">Контакты</a></li>
                    </ul>
                </div>
                <div>
                    <h4>Помощь</h4>
                    <ul>
                        <li><a href="#">Как сделать заказ</a></li>
                        <li><a href="#">FAQ</a></li>
                        <li><a href="#">Политика конфиденциальности</a></li>
                    </ul>
                </div>
                <div>
                    <h4>Контакты</h4>
                    <ul>
                        <li>📞 +7 (495) 123-45-67</li>
                        <li>✉️ info@spicehouse.ru</li>
                        <li>📍 г. Москва, ул. Ароматная, д. 1</li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                &copy; 2026 Spice House. Все права защищены.
            </div>
        </div>
    </footer>

    <!-- Плавающая кнопка корзины и Модалка -->
    <div class="floating-cart" onclick="openCartModal()">
        🛒 <span id="floating-cart-count" class="cart-badge">0</span>
    </div>
    
    <div id="modal-overlay" class="modal-overlay">
        <div class="modal-content-box">
            <span class="close-modal" onclick="closeModal('modal-overlay')">✖</span>
            <div id="modal-body"></div>
        </div>
    </div>

    <!-- Скрипт корзины -->
    <script src="script.js"></script>
</body>
</html>