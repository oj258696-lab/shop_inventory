<?php
/**
 * users_list.php – Administrator only: list system users.
 */
require_once __DIR__ . '/config.php';
requirePermission('users.manage');

$pageTitle = 'Users';
$pdo = getPDO();

$users = $pdo->query(
    'SELECT id, username, full_name, role, is_active, created_at
     FROM users
     ORDER BY role, full_name'
)->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h1>User Management</h1>
        <a href="user_create.php" class="btn btn-primary">+ Add User</a>
    </div>

    <?php if (empty($users)): ?>
        <div class="empty-state">No users found.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead>
                <tr>
                    <th>Username</th>
                    <th>Full Name</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th class="text-center">Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td><strong><?= e($u['username']) ?></strong></td>
                        <td><?= e($u['full_name']) ?></td>
                        <td>
                            <span class="badge badge-muted"><?= e(roleLabel($u['role'])) ?></span>
                        </td>
                        <td>
                            <?php if ($u['is_active']): ?>
                                <span class="badge badge-success">Active</span>
                            <?php else: ?>
                                <span class="badge badge-danger">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td><?= e(date('Y-m-d', strtotime($u['created_at']))) ?></td>
                        <td class="text-center">
                            <a href="user_edit.php?id=<?= (int)$u['id'] ?>" class="btn btn-sm btn-outline">Edit</a>
                            <?php if ((int)$u['id'] !== (int)$_SESSION['user_id']): ?>
                                <a href="user_toggle.php?id=<?= (int)$u['id'] ?>"
                                   class="btn btn-sm <?= $u['is_active'] ? 'btn-danger' : 'btn-success' ?>"
                                   onclick="return confirm('Toggle active status for this user?');">
                                    <?= $u['is_active'] ? 'Deactivate' : 'Activate' ?>
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <h2 class="mb-1">Role Permissions Summary</h2>
    <div class="table-responsive">
        <table>
            <thead>
            <tr>
                <th>Permission</th>
                <th>Administrator</th>
                <th>Shop Owner</th>
                <th>Stock Clerk</th>
                <th>Cashier</th>
            </tr>
            </thead>
            <tbody>
            <?php
            $permRows = [
                'Dashboard'            => ['dashboard'],
                'View Products'        => ['products.view'],
                'Create/Edit Products' => ['products.create', 'products.edit'],
                'Delete Products'      => ['products.delete'],
                'View / Record Sales'  => ['sales.view', 'sales.create'],
                'Stock History'        => ['stock.view'],
                'Reports'              => ['reports.view'],
                'Manage Users'         => ['users.manage'],
            ];
            $roles = [ROLE_ADMIN, ROLE_MANAGER, ROLE_STOCK_CLERK, ROLE_CASHIER];
            foreach ($permRows as $label => $keys):
            ?>
                <tr>
                    <td><?= e($label) ?></td>
                    <?php foreach ($roles as $role): ?>
                        <td class="text-center">
                            <?php
                            $ok = false;
                            foreach ($keys as $k) {
                                if (in_array($role, getPermissions()[$k] ?? [], true)) {
                                    $ok = true;
                                    break;
                                }
                            }
                            echo $ok ? '✓' : '—';
                            ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>