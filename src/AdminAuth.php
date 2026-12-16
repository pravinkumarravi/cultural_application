<?php
declare(strict_types=1);

final class AdminAuth
{
    public static function check(): bool
    {
        start_secure_session();
        return !empty($_SESSION['admin_user']['id']);
    }

    public static function user(): ?array
    {
        start_secure_session();
        return $_SESSION['admin_user'] ?? null;
    }

    public static function role(): string
    {
        $u = self::user();
        return (string) ($u['role'] ?? 'admin');
    }

    public static function isSuperAdmin(): bool
    {
        return self::check() && self::role() === 'superadmin';
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            header('Location: login.php');
            exit;
        }
    }

    public static function requireSuperAdmin(): void
    {
        self::requireLogin();
        if (!self::isSuperAdmin()) {
            http_response_code(403);
            exit('Access denied. Super Admin privileges required.');
        }
    }

    public static function login(PDO $pdo, string $username, string $password): bool
    {
        start_secure_session();
        $stmt = $pdo->prepare('SELECT * FROM admin_users WHERE username = :u AND is_active = 1 LIMIT 1');
        $stmt->execute([':u' => trim($username)]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, (string) $user['password_hash'])) {
            return false;
        }

        session_regenerate_id(true);
        $_SESSION['admin_user'] = [
            'id' => (int) $user['id'],
            'username' => (string) $user['username'],
            'full_name' => (string) $user['full_name'],
            'role' => (string) ($user['role'] ?? 'admin'),
        ];
        return true;
    }

    public static function logout(): void
    {
        start_secure_session();
        unset($_SESSION['admin_user']);
        session_regenerate_id(true);
    }
}
