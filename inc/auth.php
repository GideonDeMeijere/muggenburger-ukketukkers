<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

const MAX_LOGIN_ATTEMPTS = 6;
const LOGIN_WINDOW_MINUTES = 15;

function current_user(): ?array
{
    start_session();
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    static $user = false;
    if ($user === false) {
        $stmt = db()->prepare('SELECT id, naam, email FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch() ?: null;
    }
    return $user;
}

function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        redirect(url('admin/login.php'));
    }
    header('X-Robots-Tag: noindex');
    return $user;
}

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'onbekend'), 0, 45);
}

function too_many_attempts(): bool
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND created_at > (NOW() - INTERVAL ' . LOGIN_WINDOW_MINUTES . ' MINUTE)');
    $stmt->execute([client_ip()]);
    return (int) $stmt->fetchColumn() >= MAX_LOGIN_ATTEMPTS;
}

function attempt_login(string $email, string $password): bool
{
    $stmt = db()->prepare('SELECT id, password_hash FROM users WHERE email = ?');
    $stmt->execute([mb_strtolower(trim($email))]);
    $row = $stmt->fetch();

    // Altijd een wachtwoord controleren, ook bij een onbekend e-mailadres, zodat de
    // reactietijd niet verraadt welke e-mailadressen een account hebben.
    $hash = $row['password_hash'] ?? '$2y$10$abcdefghijklmnopqrstuuK7oA3CzjE8x1yQEo3mQzm6Yf0r8b1Wq';
    $klopt = password_verify($password, $hash);
    if ($row && $klopt) {
        if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
            db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($password, PASSWORD_DEFAULT), $row['id']]);
        }
        db()->prepare('DELETE FROM login_attempts WHERE ip = ?')->execute([client_ip()]);
        start_session();
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $row['id'];
        return true;
    }

    db()->prepare('INSERT INTO login_attempts (ip) VALUES (?)')->execute([client_ip()]);
    db()->exec('DELETE FROM login_attempts WHERE created_at < (NOW() - INTERVAL 1 DAY)');
    return false;
}

function logout(): void
{
    start_session();
    $_SESSION = [];
    session_regenerate_id(true);
    session_destroy();
}
