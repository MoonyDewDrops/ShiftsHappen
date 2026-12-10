<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/components.php';
require_once __DIR__ . '/content.php';

if (session_status() === PHP_SESSION_NONE) {
    session_name('shiftshappen_cms');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

set_exception_handler(function (Throwable $t): void {
    error_log((string)$t);
    http_response_code(500);
    echo '<!DOCTYPE html><meta charset="utf-8"><title>Fout</title>'
        . '<p style="font-family:sans-serif;padding:2rem">Er ging iets mis. Controleer de databaseverbinding en of <code>setup.php</code> is uitgevoerd.</p>';
});

/* ---------- Beveiliging ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    if (!hash_equals(csrf_token(), (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Ongeldig formulier (CSRF). Ga terug, ververs de pagina en probeer opnieuw.');
    }
}

function is_logged_in(): bool
{
    return !empty($_SESSION['cms_user_id']);
}

function require_login(): void
{
    if (!is_logged_in()) {
        redirect('login.php');
    }
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function flash_set(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/* ---------- Uploads ---------- */

/** Geeft de nieuwe bestandsnaam terug, of NULL als er geen bestand is gekozen. */
function handle_image_upload(array $file): ?string
{
    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($error === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($error !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Uploaden mislukt (foutcode ' . (int)$error . '). Is het bestand te groot?');
    }
    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        throw new RuntimeException('De afbeelding is groter dan 5 MB.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'][$mime] ?? null;
    if ($ext === null || @getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException('Alleen JPG-, PNG-, GIF- en WebP-afbeeldingen zijn toegestaan.');
    }
    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true)) {
        throw new RuntimeException('De uploadmap kon niet worden aangemaakt.');
    }
    $name = 'img_' . bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $name)) {
        throw new RuntimeException('Het bestand kon niet worden opgeslagen.');
    }
    return $name;
}

/** Verwijdert een geüploade afbeelding als geen enkel ander component hem nog gebruikt. */
function cleanup_image(string $file, int $exceptComponentId): void
{
    $file = basename($file);
    if ($file === '') {
        return;
    }
    $s = db()->prepare('SELECT COUNT(*) FROM components WHERE id <> ? AND content LIKE ?');
    $s->execute([$exceptComponentId, '%' . $file . '%']);
    if ((int)$s->fetchColumn() === 0 && is_file(UPLOAD_DIR . $file)) {
        @unlink(UPLOAD_DIR . $file);
    }
}

/* ---------- Formuliervelden (automatisch uit de registry) ---------- */

function pages_list(): array
{
    return db()->query('SELECT id, title, slug FROM pages ORDER BY title')->fetchAll();
}

function render_field_input(array $f, $value, string $id, array $pages): string
{
    $name = 'f[' . $f['name'] . ']';
    $v = $value ?? ($f['default'] ?? '');
    $label = '<label class="field-label" for="' . e($id) . '">' . e($f['label']) . '</label>';
    $help = !empty($f['help']) ? '<p class="field-note">' . e($f['help']) . '</p>' : '';

    switch ($f['type']) {
        case 'text':
        case 'url':
            return $label . '<input class="text-field" type="text" maxlength="300" id="' . e($id) . '" name="' . e($name)
                . '" value="' . e($v) . '">' . $help;

        case 'textarea':
            return $label . '<textarea class="text-field content-field" rows="3" id="' . e($id) . '" name="' . e($name) . '">'
                . e($v) . '</textarea>' . $help;

        case 'richtext':
            return $label . '<textarea class="text-field content-field" data-richtext rows="6" id="' . e($id) . '" name="' . e($name) . '">'
                . e($v) . '</textarea>'
                . '<p class="field-note">Lege regel = nieuwe alinea. <code>**vet**</code>, <code>*cursief*</code>, '
                . '<code>[tekst](pagina:slug)</code> voor een link naar een pagina.</p>';

        case 'select':
            $o = '';
            foreach ($f['options'] as $key => $text) {
                $o .= '<option value="' . e((string)$key) . '"' . ((string)$key === (string)$v ? ' selected' : '') . '>' . e($text) . '</option>';
            }
            return $label . '<select class="text-field" id="' . e($id) . '" name="' . e($name) . '">' . $o . '</select>' . $help;

        case 'pagelink':
            $o = '<option value="">— geen (gebruik eigen link) —</option>';
            foreach ($pages as $p) {
                $o .= '<option value="' . e($p['slug']) . '"' . ($p['slug'] === (string)$v ? ' selected' : '') . '>'
                    . e($p['title']) . ' (' . e($p['slug']) . ')</option>';
            }
            return $label . '<select class="text-field" id="' . e($id) . '" name="' . e($name) . '">' . $o . '</select>' . $help;

        case 'number':
            return $label . '<input class="text-field" type="number" id="' . e($id) . '" name="' . e($name) . '" value="' . e($v)
                . '" min="' . (int)($f['min'] ?? 0) . '" max="' . (int)($f['max'] ?? 1000) . '">' . $help;

        case 'color':
            return $label . '<input class="color-field" type="color" id="' . e($id) . '" name="' . e($name) . '" value="'
                . e(safe_color($v)) . '">' . $help;

        case 'checkbox':
            return '<label class="check-field"><input type="checkbox" name="' . e($name) . '" value="1"' . (!empty($v) ? ' checked' : '')
                . '> ' . e($f['label']) . '</label>';

        case 'image':
            $h = $label;
            if ($v !== '' && $v !== null) {
                $h .= '<div class="image-preview"><img src="uploads/' . e(rawurlencode(basename((string)$v))) . '" alt=""></div>'
                    . '<label class="check-field"><input type="checkbox" name="rm_' . e($f['name']) . '" value="1"> Afbeelding verwijderen</label>';
            }
            return $h . '<input class="text-field image-field" type="file" accept="image/jpeg,image/png,image/gif,image/webp" id="' . e($id)
                . '" name="img_' . e($f['name']) . '"><p class="field-note">JPG, PNG, GIF of WebP, maximaal 5 MB.'
                . ($v ? ' Kies een nieuw bestand om de afbeelding te vervangen.' : '') . '</p>';
    }
    return '';
}

/* ---------- Layout ---------- */

function admin_header(string $title, string $nav = 'pages', ?int $activePageId = null): void
{
    $pages = pages_list();
    ?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($title) ?> | ShiftsHappen CMS</title>
    <link rel="stylesheet" href="assets/css/cms.css">
</head>
<body class="cms-body">
<header class="cms-topbar">
    <a class="cms-brand" href="index.php">ShiftsHappen <span>CMS</span></a>
    <nav class="cms-topnav" aria-label="CMS navigatie">
        <a href="index.php"<?= $nav === 'pages' ? ' class="is-active"' : '' ?>>Pagina's</a>
        <a href="berichten.php"<?= $nav === 'messages' ? ' class="is-active"' : '' ?>>Berichten</a>
        <a href="../index.php" target="_blank" rel="noopener">Website bekijken</a>
        <form method="post" action="logout.php" class="inline-form">
            <?= csrf_field() ?>
            <button type="submit" class="link-button">Uitloggen</button>
        </form>
    </nav>
</header>
<div class="cms-layout">
    <aside class="page-sidebar">
        <div class="sidebar-heading">
            <h1>Pagina's</h1>
            <a class="add-page" href="index.php#nieuwe-pagina">+ Nieuw</a>
        </div>
        <?php foreach ($pages as $p): ?>
            <a class="page-choice<?= $activePageId === (int)$p['id'] ? ' is-active' : '' ?>" href="editor.php?id=<?= (int)$p['id'] ?>">
                <span><?= e($p['title']) ?></span><small>/<?= e($p['slug']) ?></small>
            </a>
        <?php endforeach; ?>
        <?php if (!$pages): ?><p class="field-note">Nog geen pagina's.</p><?php endif; ?>
    </aside>
    <main class="page-editor">
    <?php
    foreach ($_SESSION['flash'] ?? [] as $f) {
        echo '<div class="alert alert-' . e($f['type']) . '" role="status">' . e($f['message']) . '</div>';
    }
    unset($_SESSION['flash']);
}

function admin_footer(): void
{
    $pages = array_map(function (array $p): array {
        return ['slug' => $p['slug'], 'title' => $p['title']];
    }, pages_list());
    ?>
    </main>
</div>
<script type="application/json" id="cms-pages"><?= json_encode($pages, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
<script src="assets/js/editor.js"></script>
</body>
</html>
    <?php
}
