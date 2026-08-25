<?php
/**
 * user_create.php – Administrator only: create a new user.
 */
require_once __DIR__ . '/config.php';
requirePermission('users.manage');

$pageTitle = 'Add User';
$pdo = getPDO();
$errors = [];

$data = [
    'username'  => '',
    'full_name' => '',
    'role'      => ROLE_CASHIER,
    'password'  => '',
];

$validRoles = [ROLE_ADMIN, ROLE_MANAGER, ROLE_STOCK_CLERK, ROLE_CASHIER];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'username'  => trim($_POST['username'] ?? ''),
        'full_name' => trim($_POST['full_name'] ?? ''),
        'role'      => $_POST['role'] ?? ROLE_CASHIER,
        'password'  => $_POST['password'] ?? '',
    ];

    if ($data['username'] === '') $errors[] = 'Username is required.';
    if ($data['full_name'] === '') $errors[] = 'Full name is required.';
    if (!in_array($data['role'], $validRoles, true)) $errors[] = 'Invalid role.';
    if (strlen($data['password']) < 6) $errors[] = 'Password must be at least 6 characters.';

    if (empty($errors)) {
        $check = $pdo->prepare('SELECT id FROM users WHERE username = ?');
        $check->execute([$data['username']]);
        if ($check->fetch()) {
            $errors[] = 'Username already taken.';
        }
    }

    if (empty($errors)) {
        $hash = password_hash($data['password'], PASSWORD_DEFAULT);
        $stmt = $pdo->prepare(
            'INSERT INTO users (username, password_hash, full_name, role)
             VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['username'],
            $hash,
            $data['full_name'],
            $data['role'],
        ]);
        flash('success', 'User created successfully.');
        header('Location: users_list.php');
        exit;
    }
}

require __DIR__ . '/includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h1>Add User</h1>
        <a href="users_list.php" class="btn btn-outline">← Back</a>
    </div>

    <?php if ($errors): ?>
        <div class="alert alert-error">
            <ul style="margin-left:1.2rem;">
                <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="user_create.php">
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
                <select id="role" name="role" class="form-control" required>
                    <?php foreach ($validRoles as $r): ?>
                        <option value="<?= e($r) ?>" <?= $data['role'] === $r ? 'selected' : '' ?>>
                            <?= e(roleLabel($r)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="password">Password *</label>
                <input type="password" id="password" name="password" class="form-control" required minlength="6">
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Create User</button>
            <a href="users_list.php" class="btn btn-outline">Cancel</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>