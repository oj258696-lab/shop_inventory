<?php
/**
 * user_toggle.php – Administrator only: activate / deactivate a user.
 */
require_once __DIR__ . '/config.php';
requirePermission('users.manage');

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0 || $id === (int)$_SESSION['user_id']) {
    flash('error', 'Cannot change status for this user.');
    header('Location: users_list.php');
    exit;
}

$pdo = getPDO();
$stmt = $pdo->prepare('SELECT id, is_active, full_name FROM users WHERE id = ?');
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    flash('error', 'User not found.');
    header('Location: users_list.php');
    exit;
}

$newStatus = $user['is_active'] ? 0 : 1;
$upd = $pdo->prepare('UPDATE users SET is_active = ? WHERE id = ?');
$upd->execute([$newStatus, $id]);

$label = $newStatus ? 'activated' : 'deactivated';
flash('success', 'User "' . $user['full_name'] . '" has been ' . $label . '.');
header('Location: users_list.php');
exit;