<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = '127.0.0.1';
$db   = 'spice_shop';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);

    
    $customerColumns = $pdo->query("SHOW COLUMNS FROM customers LIKE 'address'")->fetch();
    if (!$customerColumns) {
        $pdo->exec("ALTER TABLE customers ADD COLUMN address TEXT NULL AFTER phone");
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS wishlist (
        wishlist_id INT NOT NULL AUTO_INCREMENT,
        customer_id INT NOT NULL,
        spice_id INT NOT NULL,
        PRIMARY KEY (wishlist_id),
        UNIQUE KEY unique_customer_spice (customer_id, spice_id),
        KEY customer_id (customer_id),
        KEY spice_id (spice_id),
        CONSTRAINT wishlist_ibfk_1 FOREIGN KEY (customer_id) REFERENCES customers (customer_id) ON DELETE CASCADE,
        CONSTRAINT wishlist_ibfk_2 FOREIGN KEY (spice_id) REFERENCES spices (spice_id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    
    
    $pdo->exec("INSERT IGNORE INTO wishlist (customer_id, spice_id)
                SELECT 11, spice_id FROM spices WHERE spice_id IN (3, 4, 15)");
} catch (\PDOException $e) {
    throw new \PDOException($e->getMessage(), (int)$e->getCode());
}
?>
