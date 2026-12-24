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
        $stmt = db()->prepare('SELECT id, naam, email, password_hash FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch() ?: null;
        // Hoort de sessie nog bij het huidige wachtwoord? Na een wijziging valt elk ander apparaat eruit.
        if ($user !== null && !hash_equals(wachtwoord_merk($user['password_hash']), (string) ($_SESSION['wachtwoord_merk'] ?? ''))) {
            $user = null;
        }
        if ($user === null) {
            unset($_SESSION['user_id'], $_SESSION['wachtwoord_merk']);
        } else {
            unset($user['password_hash']);
        }
    }
    return $user;
}

/** Kenmerk van een wachtwoord dat in de sessie mag staan, zonder de hash zelf te bewaren. */
function wachtwoord_merk(string $hash): string
{
    return hash('sha256', $hash);
}

/** Koppel de huidige sessie aan een beheerder, met een vers sessienummer. */
function log_sessie_in(int $id, string $hash): void
{
    start_session();
    session_regenerate_id(true);
    $_SESSION['user_id'] = $id;
    $_SESSION['wachtwoord_merk'] = wachtwoord_merk($hash);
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

/** Hoe vaak is er de laatste tijd fout ingelogd op dit account, ongeacht het IP-adres? */
function account_recent_failures(string $email): int
{
    if ($email === '') {
        return 0;
    }
    $stmt = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE email = ? AND created_at > (NOW() - INTERVAL ' . LOGIN_WINDOW_MINUTES . ' MINUTE)');
    $stmt->execute([$email]);
    return (int) $stmt->fetchColumn();
}

function attempt_login(string $email, string $password): bool
{
    $email = mb_strtolower(trim($email));
    $stmt = db()->prepare('SELECT id, password_hash FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $row = $stmt->fetch();

    // Is dit account recent vaak geprobeerd (ook vanaf andere IP-adressen)? Rem dan af:
    // elk antwoord wordt trager, tot 3 seconden. Zo blijft raden vanaf veel IP-adressen
    // onhaalbaar, zonder dat de echte beheerder ooit wordt buitengesloten.
    $recent = account_recent_failures($email);
    if ($recent > 3) {
        usleep((int) min($recent * 300000, 3000000));
    }

    // Altijd een wachtwoord controleren, ook bij een onbekend e-mailadres, zodat de
    // reactietijd niet verraadt welke e-mailadressen een account hebben.
    // De nephash moet even zwaar zijn als een echte: PHP 8.4 rekent standaard met 12 in plaats van 10.
    $zwaarte = PHP_VERSION_ID >= 80400 ? '12' : '10';
    $hash = $row['password_hash'] ?? '$2y$' . $zwaarte . '$abcdefghijklmnopqrstuuK7oA3CzjE8x1yQEo3mQzm6Yf0r8b1Wq';
    $klopt = password_verify($password, $hash);
    if ($row && $klopt) {
        if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
            $row['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
            db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$row['password_hash'], $row['id']]);
        }
        // Alleen de pogingen op dit account wissen. Anders kan iemand met een eigen account
        // de teller voor zijn IP-adres steeds op nul zetten en andermans wachtwoord blijven raden.
        db()->prepare('DELETE FROM login_attempts WHERE email = ?')->execute([$email]);
        log_sessie_in((int) $row['id'], $row['password_hash']);
        return true;
    }

    db()->prepare('INSERT INTO login_attempts (ip, email) VALUES (?, ?)')->execute([client_ip(), $email]);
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
