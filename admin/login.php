<?php
declare(strict_types=1);
require_once __DIR__ . '/../inc/admin_layout.php';

if (current_user()) {
    redirect(url('admin/index.php'));
}

$error = '';
// Alleen gewone tekst accepteren (geen lijsten of andere rare invoer)
$email = is_string($_POST['email'] ?? null) ? $_POST['email'] : '';
$wachtwoord = is_string($_POST['wachtwoord'] ?? null) ? $_POST['wachtwoord'] : '';
if (is_post()) {
    csrf_check();
    if (too_many_attempts()) {
        $error = 'Te veel mislukte pogingen. Wacht een kwartier en probeer het dan opnieuw.';
    } elseif (attempt_login($email, $wachtwoord)) {
        redirect(url('admin/index.php'));
    } else {
        $error = 'Dit e-mailadres en wachtwoord horen niet bij elkaar. Probeer het opnieuw.';
    }
}
header('X-Robots-Tag: noindex');
?><!doctype html>
<html lang="nl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Inloggen – Beheer Ukketukkers</title>
<link rel="icon" href="<?= e(url('assets/img/favicon.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(url('assets/css/admin.css')) ?>?v=1">
</head>
<body class="auth-page">
<main class="auth-card">
    <?= mascot_svg('auth-mascot') ?>
    <h1>Inloggen bij het beheer</h1>
    <?php if ($error): ?><p class="alert alert-error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <form method="post" class="form">
        <?= csrf_field() ?>
        <label>E-mailadres <input type="email" name="email" autocomplete="username" value="<?= e($email) ?>" required autofocus></label>
        <label>Wachtwoord <input type="password" name="wachtwoord" autocomplete="current-password" required></label>
        <button class="btn">Inloggen</button>
    </form>
    <p class="muted"><a href="<?= e(url('index.php')) ?>">Terug naar de website</a></p>
</main>
</body>
</html>
