<?php
/**
 * config.php – Database connection, session bootstrap & RBAC
 * Shop Inventory System
 */

// -------------------------------------------------
// Database credentials – change these for your environment
// -------------------------------------------------
define('DB_HOST', 'localhost');
define('DB_NAME', 'shop_inventory');
define('DB_USER', 'root');
define('DB_PASS', '');          // set your MySQL password if you have one
define('DB_CHARSET', 'utf8mb4');

// -------------------------------------------------
// Application settings
// -------------------------------------------------
define('APP_NAME', 'Shop Inventory System');
define('BASE_URL', '');

// Currency – Uganda Shillings
define('CURRENCY_CODE', 'UGX');
define('CURRENCY_SYMBOL', 'UGX');
define('CURRENCY_DECIMALS', 0);

// -------------------------------------------------
// Roles (RBAC)
// -------------------------------------------------
define('ROLE_ADMIN',       'admin');
define('ROLE_MANAGER',     'manager');
define('ROLE_STOCK_CLERK', 'stock_clerk');
define('ROLE_CASHIER',     'cashier');

/**
 * Permission map
 */
function getPermissions(): array
{
    static $map = null;
    if ($map === null) {
        $map = [
            'dashboard'          => ['admin', 'manager', 'stock_clerk', 'cashier'],
            'products.view'      => ['admin', 'manager', 'stock_clerk', 'cashier'],
            'products.create'    => ['admin', 'manager', 'stock_clerk'],
            'products.edit'      => ['admin', 'manager', 'stock_clerk'],
            'products.delete'    => ['admin', 'manager'],
            'sales.view'         => ['admin', 'manager', 'cashier'],
            'sales.create'       => ['admin', 'manager', 'cashier'],
            'stock.view'         => ['admin', 'manager', 'stock_clerk'],
            'reports.view'       => ['admin', 'manager'],
            'users.manage'       => ['admin'],
        ];
    }
    return $map;
}

function getRoleLabels(): array
{
    return [
        'admin'       => 'Administrator',
        'manager'     => 'Shop Owner',
        'stock_clerk' => 'Stock Clerk',
        'cashier'     => 'Cashier',
    ];
}

// -------------------------------------------------
// Start secure session
// -------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'use_strict_mode'  => true,
    ]);
}

// -------------------------------------------------
// PDO connection
// -------------------------------------------------
function getPDO(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die('Database connection failed: ' . htmlspecialchars($e->getMessage()));
        }
    }
    return $pdo;
}

// -------------------------------------------------
// Authentication helpers
// -------------------------------------------------
function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function currentUser(): ?array
{
    if (!isLoggedIn()) {
        return null;
    }
    return [
        'id'        => $_SESSION['user_id'],
        'username'  => $_SESSION['username'] ?? '',
        'full_name' => $_SESSION['full_name'] ?? '',
        'role'      => $_SESSION['role'] ?? ROLE_CASHIER,
    ];
}

function currentRole(): string
{
    return $_SESSION['role'] ?? '';
}

function roleLabel(string $role): string
{
    $labels = getRoleLabels();
    return $labels[$role] ?? $role;
}

// -------------------------------------------------
// RBAC helpers
// -------------------------------------------------
function can(string $permission): bool
{
    if (!isLoggedIn()) {
        return false;
    }
    $allowed = getPermissions()[$permission] ?? [];
    return in_array(currentRole(), $allowed, true);
}

function requirePermission(string $permission): void
{
    requireLogin();
    if (!can($permission)) {
        flash('error', 'Access denied. You do not have permission to perform this action.');
        header('Location: dashboard.php');
        exit;
    }
}

function requireRole(string|array $roles): void
{
    requireLogin();
    $roles = (array)$roles;
    if (!in_array(currentRole(), $roles, true)) {
        flash('error', 'Access denied. Insufficient role privileges.');
        header('Location: dashboard.php');
        exit;
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array
{
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money(float|int|string|null $amount): string
{
    return CURRENCY_SYMBOL . ' ' . number_format((float)$amount, CURRENCY_DECIMALS);
}