<?php
/**
 * Publieke weergave van CMS-pagina's: pagina.php?slug=home
 * De CMS-logica staat in /cms; de opmaak van de site (header/footer/style.css) blijft ongewijzigd.
 */
require __DIR__ . '/cms/lib/content.php';
require __DIR__ . '/cms/lib/components.php';

$slug = (string)($_GET['slug'] ?? 'home');
if (!preg_match('/^[a-z0-9-]{1,200}$/', $slug)) {
    $slug = '';
}

$page = null;
$bodyHtml = '';
try {
    if ($slug !== '') {
        $s = db()->prepare('SELECT * FROM pages WHERE slug = ?');
        $s->execute([$slug]);
        $page = $s->fetch() ?: null;
    }

    if ($page) {
        $form = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['contact_submit'])) {
            $form = process_contact_submission($page, $_POST);
            if ($form['ok']) {
                header('Location: pagina.php?slug=' . rawurlencode($slug) . '&verzonden=' . (int)$form['component_id']
                    . '#contact-' . (int)$form['component_id']);
                exit;
            }
        }
        $ctx = [
            'uploadUrl' => 'cms/uploads/',
            'pageSlug' => $slug,
            'pageId' => (int)$page['id'],
            'form' => $form,
            'sent' => (int)($_GET['verzonden'] ?? 0),
        ];
        $bodyHtml = render_page_items(load_page_items((int)$page['id']), $ctx);
    }
} catch (Throwable $t) {
    error_log((string)$t);
    http_response_code(500);
    $page = null;
    $bodyHtml = '<div class="cmsb-page"><p>Er ging iets mis bij het laden van deze pagina.</p></div>';
}

if (!$page && $bodyHtml === '') {
    http_response_code(404);
    $bodyHtml = '<div class="cmsb-page"><div class="cmsb-title cmsb-title--h2"><h2>Pagina niet gevonden</h2></div>'
        . '<p><a href="index.php">Terug naar de homepage</a></p></div>';
}
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page ? $page['title'] : 'Pagina niet gevonden', ENT_QUOTES, 'UTF-8') ?> | Shifts Happen</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="cms/assets/css/components.css">
</head>
<body>
    <?php include __DIR__ . '/includes/header.php'; ?>
    <div class="content-container">
        <?= $bodyHtml ?>
    </div>
    <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
