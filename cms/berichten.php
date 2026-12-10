<?php
require __DIR__ . '/lib/admin.php';
require_login();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    switch ((string)($_POST['action'] ?? '')) {
        case 'read':
            $pdo->prepare('UPDATE contact_messages SET gelezen = 1 WHERE id = ?')->execute([$id]);
            break;
        case 'unread':
            $pdo->prepare('UPDATE contact_messages SET gelezen = 0 WHERE id = ?')->execute([$id]);
            break;
        case 'delete':
            $pdo->prepare('DELETE FROM contact_messages WHERE id = ?')->execute([$id]);
            flash_set('success', 'Bericht verwijderd.');
            break;
    }
    redirect('berichten.php');
}

$messages = $pdo->query(
    'SELECT m.*, p.title AS page_title FROM contact_messages m
     LEFT JOIN pages p ON p.id = m.page_id ORDER BY m.created_at DESC, m.id DESC'
)->fetchAll();

admin_header('Berichten', 'messages');
?>
<section class="editor-panel is-visible">
    <div class="editor-heading"><div><h2>Berichten</h2><p>Ingezonden via het contactformulier.</p></div></div>
    <?php if (!$messages): ?><p class="field-note">Nog geen berichten.</p><?php endif; ?>
    <?php foreach ($messages as $m): ?>
        <article class="content-block message<?= $m['gelezen'] ? '' : ' is-unread' ?>">
            <div class="message-head">
                <strong><?= e($m['naam']) ?></strong>
                <span class="field-note"><?= e($m['created_at']) ?><?= $m['page_title'] ? ' · via ' . e($m['page_title']) : '' ?></span>
            </div>
            <p class="message-meta">
                <a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a>
                <?= $m['telefoon'] !== '' ? ' · ' . e($m['telefoon']) : '' ?>
                <?= $m['organisatie'] !== '' ? ' · ' . e($m['organisatie']) : '' ?>
                <?= $m['wil_updates'] ? ' · wil updates ontvangen' : '' ?>
            </p>
            <p class="message-body"><?= nl2br(e($m['bericht'])) ?></p>
            <div class="table-actions">
                <form method="post" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                    <input type="hidden" name="action" value="<?= $m['gelezen'] ? 'unread' : 'read' ?>">
                    <button type="submit" class="btn-secondary"><?= $m['gelezen'] ? 'Markeer als ongelezen' : 'Markeer als gelezen' ?></button>
                </form>
                <form method="post" class="inline-form" data-confirm="Dit bericht verwijderen?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                    <input type="hidden" name="action" value="delete">
                    <button type="submit" class="btn-danger">Verwijderen</button>
                </form>
            </div>
        </article>
    <?php endforeach; ?>
</section>
<?php admin_footer();
