<?php
/**
 * Eenmalige installatie: maakt de tabellen aan en het eerste beheerdersaccount.
 * Zodra er een gebruiker bestaat, doet dit bestand niets meer.
 * Tip: verwijder setup.php van de server na installatie.
 */
require __DIR__ . '/lib/admin.php';

$pdo = db();

// 1. Tabellen aanmaken (schema.sql is idempotent)
$sql = (string)file_get_contents(__DIR__ . '/database/schema.sql');
$sql = preg_replace('/^\s*--.*$/m', '', $sql);
foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
    $pdo->exec($statement);
}

// 2. Alleen doorgaan als er nog geen gebruiker is
$exists = (int)$pdo->query('SELECT COUNT(*) FROM cms_users')->fetchColumn() > 0;
$error = '';
$done = false;

if (!$exists && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    if ($username === '' || mb_strlen($username) > 100) {
        $error = 'Kies een gebruikersnaam (maximaal 100 tekens).';
    } elseif (mb_strlen($password) < 10) {
        $error = 'Het wachtwoord moet minimaal 10 tekens lang zijn.';
    } elseif ($password !== (string)($_POST['password2'] ?? '')) {
        $error = 'De wachtwoorden komen niet overeen.';
    } else {
        $ins = $pdo->prepare('INSERT INTO cms_users (username, password_hash) VALUES (?, ?)');
        $ins->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
        $done = true;
        $exists = true;
    }
}
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Installatie | ShiftsHappen CMS</title>
    <link rel="stylesheet" href="assets/css/cms.css">
</head>
<body class="cms-body auth-page">
<?php if ($exists): ?>
    <div class="auth-card">
        <h1>Installatie</h1>
        <div class="alert alert-success"><?= $done ? 'Account aangemaakt. De database is klaar voor gebruik.' : 'De installatie is al uitgevoerd.' ?></div>
        <p class="field-note">Verwijder <code>cms/setup.php</code> van de server als je klaar bent.</p>
        <a class="save-button wide" href="login.php">Naar inloggen</a>
    </div>
<?php else: ?>
    <form method="post" class="auth-card">
        <h1>Installatie</h1>
        <p class="field-note">De tabellen zijn aangemaakt. Maak nu het eerste beheerdersaccount.</p>
        <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
        <?= csrf_field() ?>
        <label class="field-label" for="username">Gebruikersnaam</label>
        <input class="text-field" type="text" id="username" name="username" required autocomplete="username">
        <label class="field-label" for="password">Wachtwoord (min. 10 tekens)</label>
        <input class="text-field" type="password" id="password" name="password" required minlength="10" autocomplete="new-password">
        <label class="field-label" for="password2">Herhaal wachtwoord</label>
        <input class="text-field" type="password" id="password2" name="password2" required minlength="10" autocomplete="new-password">
        <button type="submit" class="save-button wide">Account aanmaken</button>
    </form>
<?php endif; ?>
</body>
</html>
