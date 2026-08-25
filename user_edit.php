<?php
/**
 * user_edit.php – Administrator only: edit user details / role / password.
 */
require_once __DIR__ . '/config.php';
requirePermission('users.manage');

$pageTitle = 'Edit User';
$pdo = getPDO();
$errors = [];

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
if ($id <= 0) {
    flash('error', 'Invalid user ID.');
    header('Location: users_list.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    flash('error', 'User not found.');
    header('Location: users_list.php');
    exit;
}

$data = $user;
$validRoles = [ROLE_ADMIN, ROLE_MANAGER, ROLE_STOCK_CLERK, ROLE_CASHIER];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'id'        => $id,
        'username'  => trim($_POST['username'] ?? ''),
        'full_name' => trim($_POST['full_name'] ?? ''),
        'role'      => $_POST['role'] ?? ROLE_CASHIER,
        'is_active' => isset($_POST['is_active']) ? 1 : 0,
        'password'  => $_POST['password'] ?? '',
    ];

    // Prevent locking yourself out
    if ($id === (int)$_SESSION['user_id']) {
        $data['role'] = ROLE_ADMIN;
        $data['is_active'] = 1;
    }

    if ($data['username'] === '') $errors[] = 'Username is required.';
    if ($data['full_name'] === '') $errors[] = 'Full name is required.';
    if (!in_array($data['role'], $validRoles, true)) $errors[] = 'Invalid role.';
    if ($data['password'] !== '' && strlen($data['password']) < 6) {
        $errors[] = 'New password must be at least 6 characters.';
    }

    if (empty($errors)) {
        $check = $pdo->prepare('SELECT id FROM users WHERE username = ? AND id != ?');
        $check->execute([$data['username'], $id]);
        if ($check->fetch()) {
            $errors[] = 'Username already taken.';
        }
    }

    if (empty($errors)) {
        if ($data['password'] !== '') {
            $hash = password_hash($data['password'], PASSWORD_DEFAULT);
            $upd = $pdo->prepare(
                'UPDATE users SET username = ?, full_name = ?, role = ?, is_active = ?, password_hash = ?
                 WHERE id = ?'
            );
            $upd->execute([
                $data['username'], $data['full_name'], $data['role'],
                $data['is_active'], $hash, $id,
            ]);
        } else {
            $upd = $pdo->prepare(
                'UPDATE users SET username = ?, full_name = ?, role = ?, is_active = ?
                 WHERE id = ?'
            );
            $upd->execute([
                $data['username'], $data['full_name'], $data['role'],
                $data['is_active'], $id,
            ]);
        }

        // If editing self, refresh session
        if ($id === (int)$_SESSION['user_id']) {
            $_SESSION['username']  = $data['username'];
            $_SESSION['full_name'] = $data['full_name'];
            $_SESSION['role']      = $data['role'];
        }

        flash('success', 'User updated successfully.');
        header('Location: users_list.php');
        exit;
    }
}

require __DIR__ . '/includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h1>Edit User</h1>
        <a href="users_list.php" class="btn btn-outline">← Back</a>
    </div>

    <?php if ($errors): ?>
        <div class="alert alert-error">
            <ul style="margin-left:1.2rem;">
                <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="user_edit.php">
        <input type="hidden" name="id" value="<?= (int)$id ?>">
        <div class="form-row">
            <div class="form-group">
                <label for="username">Username *</label>
                <input type="text" id="username" name="username" class="form-control" required
                       value="<?= e($data['username']) ?>">
            </div>
            <div class="form-group">
                <label for="full_name">Full Name *</label>
                <input type="text" id="full_name" name="full_name" class="form-control" required
                       value="<?= e($data['full_name']) ?>">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="role">Role *</label>
                <select id="role" name="role" class="form-control" required
                    <?= $id === (int)$_SESSION['user_id'] ? 'disabled' : '' ?>>
                    <?php foreach ($validRoles as $r): ?>
                        <option value="<?= e($r) ?>" <?= ($data['role'] ?? '') === $r ? 'selected' : '' ?>>
                            <?= e(roleLabel($r)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if ($id === (int)$_SESSION['user_id']): ?>
                    <input type="hidden" name="role" value="<?= e(ROLE_ADMIN) ?>">
                    <small class="text-muted">You cannot change your own role.</small>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label for="password">New Password</label>
                <input type="password" id="password" name="password" class="form-control" minlength="6"
                       placeholder="Leave blank to keep current">
            </div>
        </div>
        <?php if ($id !== (int)$_SESSION['user_id']): ?>
        <div class="form-group">
            <label style="display:flex; align-items:center; gap:0.5rem;">
                <input type="checkbox" name="is_active" value="1"
                    <?= !empty($data['is_active']) ? 'checked' : '' ?>>
                Active account
            </label>
        </div>
        <?php else: ?>
            <input type="hidden" name="is_active" value="1">
        <?php endif; ?>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Update User</button>
            <a href="users_list.php" class="btn btn-outline">Cancel</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>