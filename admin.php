<?php
require 'db.php';

if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
    die('Доступ запрещен. Вы не являетесь администратором.');
}

$tables = ['spices', 'categories', 'countries', 'cuisines', 'customers', 'orders'];
$views = [
    'v_spices_in_stock' => 'Специи в наличии',
    'v_spices_spicy_category' => 'Острые специи',
    'v_spices_from_georgia' => 'Специи из Грузии',
    'v_spices_georgian_cuisine' => 'Для грузинской кухни',
    'v_orders_last_week' => 'Заказы за последнюю неделю'
];

$current_view = $_GET['view'] ?? 'spices';
$action = $_GET['action'] ?? 'list';


if (!in_array($current_view, $tables, true) && !array_key_exists($current_view, $views)) {
    $current_view = 'spices';
    $action = 'list';
}

$is_view = array_key_exists($current_view, $views);


$pk = 'id';
$editable_fields = [];
$required_fields = [];
$columns_info = [];

if (!$is_view) {
    $cols_stmt = $pdo->query("DESCRIBE `$current_view`");
    $columns_info = $cols_stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($columns_info as $col) {
        if ($col['Key'] === 'PRI') {
            $pk = $col['Field'];
        }

        
        if (strpos($col['Extra'], 'auto_increment') === false) {
            $editable_fields[] = $col['Field'];
        }

        
        
        $isAutoIncrement = strpos($col['Extra'], 'auto_increment') !== false;
        $isRequired = $col['Null'] === 'NO' && $col['Default'] === null && !$isAutoIncrement;
        if ($isRequired) {
            $required_fields[] = $col['Field'];
        }
    }
}

$form_error = '';
$form_values = [];
$edit_values = [];


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_delete']) && !$is_view) {
    $id = $_POST['primary_id'] ?? '';

    if ($id === '') {
        $form_error = 'Не удалось определить запись для удаления.';
    } else {
        try {
            $stmt = $pdo->prepare("DELETE FROM `$current_view` WHERE `$pk` = ?");
            $stmt->execute([$id]);
            header('Location: admin.php?view=' . urlencode($current_view));
            exit;
        } catch (PDOException $e) {
            $form_error = 'Не удалось удалить запись. Попробуйте ещё раз.';
        }
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_add']) && !$is_view) {
    foreach ($editable_fields as $field) {
        $form_values[$field] = $_POST[$field] ?? '';
    }

    $missing_fields = [];
    foreach ($required_fields as $field) {
        if (trim((string)($form_values[$field] ?? '')) === '') {
            $missing_fields[] = $field;
        }
    }

    if (!empty($missing_fields)) {
        $form_error = 'Заполните обязательные поля: ' . implode(', ', $missing_fields) . '.';
        $action = 'add';
    } else {
        $fields = [];
        $placeholders = [];
        $params = [];

        foreach ($editable_fields as $field) {
            if (array_key_exists($field, $form_values)) {
                $fields[] = "`$field`";
                $placeholders[] = '?';
                
                $params[] = $form_values[$field] === '' ? null : $form_values[$field];
            }
        }

        try {
            $sql = "INSERT INTO `$current_view` (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $placeholders) . ")";
            $pdo->prepare($sql)->execute($params);
            header('Location: admin.php?view=' . urlencode($current_view));
            exit;
        } catch (PDOException $e) {
            $form_error = 'Не удалось сохранить запись. Проверьте заполнение полей и попробуйте ещё раз.';
            $action = 'add';
        }
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_edit']) && !$is_view) {
    $id = $_POST['primary_id'] ?? '';
    $set_parts = [];
    $params = [];
    $edit_values = [];

    foreach ($editable_fields as $field) {
        if (isset($_POST[$field])) {
            $edit_values[$field] = $_POST[$field];
            $set_parts[] = "`$field` = ?";
            $params[] = $_POST[$field] === '' ? null : $_POST[$field];
        }
    }

    $missing_fields = [];
    foreach ($required_fields as $field) {
        if (trim((string)($edit_values[$field] ?? '')) === '') {
            $missing_fields[] = $field;
        }
    }

    if ($id === '') {
        $form_error = 'Не удалось определить редактируемую запись.';
        $action = 'edit';
    } elseif (!empty($missing_fields)) {
        $form_error = 'Заполните обязательные поля: ' . implode(', ', $missing_fields) . '.';
        $action = 'edit';
    } else {
        $params[] = $id;

        try {
            $sql = "UPDATE `$current_view` SET " . implode(', ', $set_parts) . " WHERE `$pk` = ?";
            $pdo->prepare($sql)->execute($params);
            header('Location: admin.php?view=' . urlencode($current_view));
            exit;
        } catch (PDOException $e) {
            $form_error = 'Не удалось сохранить изменения. Проверьте заполнение полей и попробуйте ещё раз.';
            $action = 'edit';
        }
    }
}


$edit_row = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM `$current_view` WHERE `$pk` = ?");
    $stmt->execute([$_GET['id']]);
    $edit_row = $stmt->fetch(PDO::FETCH_ASSOC);
}


$stmt = $pdo->query("SELECT * FROM `$current_view`");
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);
$columns = $data ? array_keys($data[0]) : array_column($columns_info, 'Field');
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Админ-панель</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="profile-bg">

    <header class="admin-header">
        <h2>Панель Администратора | <a href="profile.php">В личный кабинет</a></h2>
    </header>

    <div class="admin-layout">
        <div class="admin-nav">
            <h3>Управление (CRUD)</h3>
            <?php foreach($tables as $table): ?>
                <a href="?view=<?= htmlspecialchars($table) ?>">🗄 Таблица: <?= htmlspecialchars($table) ?></a>
            <?php endforeach; ?>

            <h3 class="section-title">Отчеты (Views)</h3>
            <?php foreach($views as $view_name => $view_title): ?>
                <a href="?view=<?= htmlspecialchars($view_name) ?>">📊 <?= htmlspecialchars($view_title) ?></a>
            <?php endforeach; ?>
        </div>

        <div class="admin-content">
            <h3>Управление: <?= htmlspecialchars($current_view) ?></h3>

            <?php if ($form_error): ?>
                <div class="auth-error-msg" style="display: block; margin-bottom: 20px;">
                    <?= htmlspecialchars($form_error) ?>
                </div>
            <?php endif; ?>

            <!-- Форма добавления/редактирования -->
            <?php if (!$is_view && ($action === 'add' || $action === 'edit')): ?>
                <div class="admin-form-container">
                    <h4><?= $action === 'add' ? 'Добавление новой записи' : 'Редактирование записи' ?></h4>
                    <form method="POST" action="admin.php?view=<?= urlencode($current_view) ?>&action=<?= urlencode($action) ?><?= $action === 'edit' && isset($_GET['id']) ? '&id=' . urlencode($_GET['id']) : '' ?>">
                        <?php if ($action === 'edit'): ?>
                            <input type="hidden" name="primary_id" value="<?= htmlspecialchars($edit_row[$pk] ?? $_GET['id'] ?? '') ?>">
                        <?php endif; ?>

                        <?php foreach ($editable_fields as $field): ?>
                            <?php
                                $currentValue = $action === 'add'
                                    ? ($form_values[$field] ?? '')
                                    : ($edit_row[$field] ?? ($edit_values[$field] ?? ''));
                                $isRequired = in_array($field, $required_fields, true);
                            ?>
                            <div class="form-group">
                                <label><?= htmlspecialchars($field) ?><?= $isRequired ? ' *' : '' ?>:</label>
                                <input type="text" name="<?= htmlspecialchars($field) ?>"
                                       value="<?= htmlspecialchars((string)$currentValue) ?>"
                                       class="admin-input" <?= $isRequired ? 'required' : '' ?>>
                            </div>
                        <?php endforeach; ?>

                        <div class="form-actions">
                            <button type="submit" name="<?= $action === 'add' ? 'submit_add' : 'submit_edit' ?>" class="btn btn-sm">Сохранить</button>
                            <a href="admin.php?view=<?= urlencode($current_view) ?>" class="btn-cancel">Отмена</a>
                        </div>
                    </form>
                </div>
            <?php endif; ?>

            <!-- Кнопка добавления -->
            <?php if(!$is_view && $action === 'list'): ?>
                <a href="?view=<?= urlencode($current_view) ?>&action=add" class="btn btn-sm btn-add-rec">+ Добавить запись</a>
            <?php endif; ?>

            <!-- Таблица данных -->
            <?php if(count($data) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <?php foreach($columns as $col): ?>
                                <th><?= htmlspecialchars($col) ?></th>
                            <?php endforeach; ?>
                            <?php if(!$is_view): ?><th>Действия</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($data as $row): ?>
                            <tr>
                                <?php foreach($row as $cell): ?>
                                    <td><?= htmlspecialchars((string)$cell) ?></td>
                                <?php endforeach; ?>
                                <?php if(!$is_view): ?>
                                    <td>
                                        <a href="?view=<?= urlencode($current_view) ?>&action=edit&id=<?= urlencode($row[$pk]) ?>" class="action-link-edit">Изменить</a> |
                                        <form method="POST" action="admin.php?view=<?= urlencode($current_view) ?>" style="display:inline;">
                                            <input type="hidden" name="primary_id" value="<?= htmlspecialchars($row[$pk]) ?>">
                                            <button type="submit" name="submit_delete" class="action-link-delete" style="background:none;border:0;padding:0;cursor:pointer;font:inherit;" onclick="return confirm('Удалить?')">Удалить</button>
                                        </form>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>Нет данных для отображения.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
