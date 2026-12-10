<?php
require __DIR__ . '/lib/admin.php';
require_login();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'create_page') {
        $title = trim((string)($_POST['title'] ?? ''));
        $slug = slugify((string)($_POST['slug'] ?? '')) ?: slugify($title);
        if ($title === '' || $slug === '') {
            flash_set('error', 'Vul een titel in.');
            redirect('index.php');
        }
        try {
            $s = $pdo->prepare('INSERT INTO pages (title, slug) VALUES (?, ?)');
            $s->execute([mb_substr($title, 0, 200), mb_substr($slug, 0, 200)]);
            flash_set('success', 'Pagina aangemaakt. Voeg hieronder componenten toe.');
            redirect('editor.php?id=' . (int)$pdo->lastInsertId());
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') {
                throw $ex;
            }
            flash_set('error', 'Dit pagina-adres bestaat al. Kies een ander adres.');
            redirect('index.php');
        }
    }

    if ($action === 'delete_page') {
        $id = (int)($_POST['id'] ?? 0);
        $files = $pdo->prepare('SELECT content FROM components WHERE page_id = ?');
        $files->execute([$id]);
        $images = [];
        foreach ($files->fetchAll() as $row) {
            $c = json_decode((string)$row['content'], true) ?: [];
            if (!empty($c['image'])) {
                $images[] = (string)$c['image'];
            }
        }
        $pdo->prepare('DELETE FROM pages WHERE id = ?')->execute([$id]);
        foreach ($images as $img) {
            cleanup_image($img, 0);
        }
        flash_set('success', 'Pagina verwijderd.');
        redirect('index.php');
    }
}

$pages = $pdo->query(
    'SELECT p.*, (SELECT COUNT(*) FROM components c WHERE c.page_id = p.id) AS aantal
     FROM pages p ORDER BY p.title'
)->fetchAll();

admin_header("Pagina's", 'pages');
?>
<section class="editor-panel is-visible">
    <div class="editor-heading">
        <div><h2>Pagina's</h2><p>Maak pagina's aan, bewerk de inhoud of verwijder ze.</p></div>
    </div>

    <?php if (!$pages): ?>
        <p class="field-note">Er zijn nog geen pagina's. Maak hieronder je eerste pagina aan (bijvoorbeeld "Home" met adres <code>home</code>).</p>
    <?php else: ?>
        <table class="cms-table">
            <thead><tr><th>Titel</th><th>Adres</th><th>Onderdelen</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($pages as $p): ?>
                <tr>
                    <td><a href="editor.php?id=<?= (int)$p['id'] ?>"><?= e($p['title']) ?></a></td>
                    <td><code>pagina.php?slug=<?= e($p['slug']) ?></code></td>
                    <td><?= (int)$p['aantal'] ?></td>
                    <td class="table-actions">
                        <a class="btn-secondary" href="editor.php?id=<?= (int)$p['id'] ?>">Bewerken</a>
                        <a class="btn-secondary" href="../pagina.php?slug=<?= e(rawurlencode($p['slug'])) ?>" target="_blank" rel="noopener">Bekijken</a>
                        <form method="post" class="inline-form" data-confirm="Pagina '<?= e($p['title']) ?>' en alle componenten verwijderen?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete_page">
                            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                            <button type="submit" class="btn-danger">Verwijderen</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<section class="editor-panel is-visible" id="nieuwe-pagina">
    <div class="editor-heading"><div><h2>Nieuwe pagina</h2></div></div>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create_page">
        <label class="field-label" for="new-title">Paginatitel</label>
        <input class="text-field" type="text" id="new-title" name="title" required maxlength="200">
        <label class="field-label" for="new-slug">Pagina-adres (optioneel, wordt anders van de titel gemaakt)</label>
        <input class="text-field" type="text" id="new-slug" name="slug" maxlength="200" placeholder="bijv. over-ons">
        <div class="editor-actions"><button type="submit" class="save-button">Pagina aanmaken</button></div>
    </form>
</section>
<?php admin_footer();
