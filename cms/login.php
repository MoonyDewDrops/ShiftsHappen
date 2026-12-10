<?php
require __DIR__ . '/lib/admin.php';

if (is_logged_in()) {
    redirect('index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    try {
        $s = db()->prepare('SELECT id, username, password_hash FROM cms_users WHERE username = ?');
        $s->execute([$username]);
        $user = $s->fetch();
    } catch (PDOException $ex) {
        if ($ex->getCode() === '42S02') { // tabel bestaat nog niet
            redirect('setup.php');
        }
        throw $ex;
    }

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['cms_user_id'] = (int)$user['id'];
        $_SESSION['cms_user'] = $user['username'];
        redirect('index.php');
    }
    usleep(500000);
    $error = 'Onjuiste gebruikersnaam of wachtwoord.';
}
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Inloggen | ShiftsHappen CMS</title>
    <link rel="stylesheet" href="assets/css/cms.css">
</head>
<body class="cms-body auth-page">
    <form method="post" class="auth-card">
        <h1>ShiftsHappen CMS</h1>
        <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
        <?= csrf_field() ?>
        <label class="field-label" for="username">Gebruikersnaam</label>
        <input class="text-field" type="text" id="username" name="username" required autocomplete="username" autofocus>
        <label class="field-label" for="password">Wachtwoord</label>
        <input class="text-field" type="password" id="password" name="password" required autocomplete="current-password">
        <button type="submit" class="save-button wide">Inloggen</button>
    </form>
</body>
</html>
