<?php
require_once __DIR__ . '/config.php';
requireLogin();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    flash('error', 'Invalid product ID.');
    header('Location: product_list.php');
    exit;
}

$pdo = getPDO();
$stmt = $pdo->prepare('SELECT id, name, is_active FROM products WHERE id = ?');
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    flash('error', 'Product not found.');
    header('Location: product_list.php');
    exit;
}

$upd = $pdo->prepare('UPDATE products SET is_active = 0 WHERE id = ?');
$upd->execute([$id]);

flash('success', 'Product "' . $product['name'] . '" has been marked inactive.');
header('Location: product_list.php');
exit;