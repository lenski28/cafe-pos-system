<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

final class Auth
{
    public static function attempt(string $email, string $password): bool
    {
        $stmt = db()->prepare('SELECT * FROM users WHERE email = ? AND status = "Active" LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !self::verifyPassword($password, $user['password_hash'])) {
            return false;
        }

        unset($user['password_hash']);
        $_SESSION['user'] = $user;
        audit('LOGIN', $user['email'] . ' logged in');
        return true;
    }

    public static function logout(): void
    {
        audit('LOGOUT', (current_user()['email'] ?? 'Unknown') . ' logged out');
        $_SESSION = [];
        session_destroy();
    }

    private static function verifyPassword(string $password, string $storedHash): bool
    {
        if (str_starts_with($storedHash, 'sha256:')) {
            return hash_equals(substr($storedHash, 7), hash('sha256', $password));
        }

        return password_verify($password, $storedHash);
    }
}
