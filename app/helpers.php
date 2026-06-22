<?php
declare(strict_types=1);

require_once __DIR__ . '/Database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function db(): PDO
{
    return Database::connection();
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function money(float|int|string|null $value): string
{
    return 'PHP ' . number_format((float) $value, 2);
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): void
{
    if (!current_user()) {
        header('Location: login.php');
        exit;
    }
}

function require_admin(): void
{
    require_login();
    if ((current_user()['role'] ?? '') !== 'Admin') {
        http_response_code(403);
        exit('Access denied');
    }
}

function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($payload, JSON_THROW_ON_ERROR);
    exit;
}

function post(string $key, mixed $default = null): mixed
{
    return $_POST[$key] ?? $default;
}

function generate_transaction_number(PDO $pdo): string
{
    $prefix = 'TXN-' . date('Ymd') . '-';
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM sales WHERE transaction_number LIKE ?');
    $stmt->execute([$prefix . '%']);
    return $prefix . str_pad((string) ((int) $stmt->fetchColumn() + 1), 4, '0', STR_PAD_LEFT);
}

function audit(string $action, string $details = ''): void
{
    $user = current_user();
    $stmt = db()->prepare('INSERT INTO audit_logs (user_id, action, details, created_at) VALUES (?, ?, ?, NOW())');
    $stmt->execute([$user['user_id'] ?? null, $action, $details]);
}

function today_range(): array
{
    return [date('Y-m-d 00:00:00'), date('Y-m-d 23:59:59')];
}

function active_shift(): ?array
{
    $user = current_user();
    if (!$user) {
        return null;
    }

    $stmt = db()->prepare('SELECT * FROM cash_shifts WHERE user_id = ? AND shift_date = CURDATE() ORDER BY shift_id DESC LIMIT 1');
    $stmt->execute([$user['user_id']]);
    return $stmt->fetch() ?: null;
}
