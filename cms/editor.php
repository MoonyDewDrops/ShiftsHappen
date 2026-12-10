<?php
require __DIR__ . '/lib/admin.php';
require_login();

$pdo = db();
$pageId = (int)($_GET['id'] ?? 0);
$s = $pdo->prepare('SELECT * FROM pages WHERE id = ?');
$s->execute([$pageId]);
$page = $s->fetch();
if (!$page) {
    flash_set('error', 'Pagina niet gevonden.');
    redirect('index.php');
}
$types = component_types();

/* =====================================================================
 *  ACTIES (POST)
 * ===================================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');
    $anchor = '';

    try {
        switch ($action) {
            case 'save_page':
                $title = trim((string)($_POST['title'] ?? ''));
                $slug = slugify((string)($_POST['slug'] ?? '')) ?: slugify($title);
                if ($title === '' || $slug === '') {
                    throw new RuntimeException('Titel en pagina-adres zijn verplicht.');
                }
                $pdo->prepare('UPDATE pages SET title = ?, slug = ? WHERE id = ?')
                    ->execute([mb_substr($title, 0, 200), mb_substr($slug, 0, 200), $pageId]);
                flash_set('success', 'Pagina-instellingen opgeslagen.');
                break;

            case 'add_component': {
                $type = (string)($_POST['type'] ?? '');
                if (!isset($types[$type])) {
                    throw new RuntimeException('Kies een componenttype.');
                }
                $gid = valid_group_id($pageId, $_POST['group_id'] ?? 0);
                $pdo->prepare('INSERT INTO components (page_id, type, content, position, group_id) VALUES (?, ?, ?, ?, ?)')
                    ->execute([
                        $pageId,
                        $type,
                        json_encode(default_content($type), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        next_position($pageId, $gid),
                        $gid,
                    ]);
                $newId = (int)$pdo->lastInsertId();
                $anchor = '&open=c' . $newId . '#c-' . $newId;
                flash_set('success', $types[$type]['label'] . ' toegevoegd.');
                break;
            }

            case 'save_component': {
                $id = (int)($_POST['id'] ?? 0);
                $comp = get_component($pageId, $id);
                $type = (string)$comp['type'];
                if (!isset($types[$type])) {
                    throw new RuntimeException('Onbekend componenttype.');
                }
                $old = json_decode((string)$comp['content'], true) ?: [];
                $input = is_array($_POST['f'] ?? null) ? $_POST['f'] : [];
                $content = sanitize_content($type, $input, $old);

                $removeFiles = [];
                foreach ($types[$type]['fields'] as $f) {
                    if ($f['type'] !== 'image') {
                        continue;
                    }
                    $name = $f['name'];
                    if (!empty($_POST['rm_' . $name])) {
                        $content[$name] = '';
                    }
                    $uploaded = handle_image_upload($_FILES['img_' . $name] ?? []);
                    if ($uploaded !== null) {
                        $content[$name] = $uploaded;
                    }
                    if (!empty($old[$name]) && $old[$name] !== $content[$name]) {
                        $removeFiles[] = (string)$old[$name];
                    }
                }

                $pdo->prepare('UPDATE components SET content = ? WHERE id = ?')
                    ->execute([json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $id]);
                foreach ($removeFiles as $file) {
                    cleanup_image($file, $id);
                }

                // naar een andere groep verplaatsen?
                $oldGroup = $comp['group_id'] !== null ? (int)$comp['group_id'] : null;
                $newGroup = valid_group_id($pageId, $_POST['group_id'] ?? 0);
                if ($newGroup !== $oldGroup) {
                    $pdo->prepare('UPDATE components SET group_id = ?, position = ? WHERE id = ?')
                        ->execute([$newGroup, next_position($pageId, $newGroup), $id]);
                    renumber_scope($pageId, $oldGroup);
                }
                $anchor = '&open=c' . $id . '#c-' . $id;
                flash_set('success', 'Opgeslagen.');
                break;
            }

            case 'delete_component': {
                $id = (int)($_POST['id'] ?? 0);
                $comp = get_component($pageId, $id);
                $c = json_decode((string)$comp['content'], true) ?: [];
                $pdo->prepare('DELETE FROM components WHERE id = ?')->execute([$id]);
                renumber_scope($pageId, $comp['group_id'] !== null ? (int)$comp['group_id'] : null);
                if (!empty($c['image'])) {
                    cleanup_image((string)$c['image'], $id);
                }
                flash_set('success', 'Component verwijderd.');
                break;
            }

            case 'move':
                move_item($pageId, (string)($_POST['kind'] ?? ''), (int)($_POST['id'] ?? 0), (string)($_POST['dir'] ?? ''));
                $anchor = '#' . ($_POST['kind'] === 'group' ? 'g' : 'c') . '-' . (int)$_POST['id'];
                break;

            case 'add_group': {
                $layout = in_array($_POST['layout'] ?? '', ['horizontal', 'vertical'], true) ? $_POST['layout'] : 'horizontal';
                $pdo->prepare('INSERT INTO component_groups (page_id, layout, divider, position) VALUES (?, ?, ?, ?)')
                    ->execute([$pageId, $layout, 'none', next_position($pageId, null)]);
                $anchor = '#g-' . (int)$pdo->lastInsertId();
                flash_set('success', 'Groep toegevoegd. Voeg er componenten aan toe.');
                break;
            }

            case 'save_group': {
                $id = (int)($_POST['id'] ?? 0);
                get_group($pageId, $id);
                $layout = in_array($_POST['layout'] ?? '', ['horizontal', 'vertical'], true) ? $_POST['layout'] : 'horizontal';
                $divider = in_array($_POST['divider'] ?? '', ['none', 'line', 'decor'], true) ? $_POST['divider'] : 'none';
                $pdo->prepare('UPDATE component_groups SET layout = ?, divider = ? WHERE id = ?')->execute([$layout, $divider, $id]);
                $anchor = '#g-' . $id;
                flash_set('success', 'Groep opgeslagen.');
                break;
            }

            case 'delete_group': {
                $id = (int)($_POST['id'] ?? 0);
                get_group($pageId, $id);
                // componenten blijven bestaan: ze worden los onderaan de pagina gezet
                $members = $pdo->prepare('SELECT id FROM components WHERE group_id = ? ORDER BY position, id');
                $members->execute([$id]);
                foreach ($members->fetchAll() as $m) {
                    $pdo->prepare('UPDATE components SET group_id = NULL, position = ? WHERE id = ?')
                        ->execute([next_position($pageId, null), (int)$m['id']]);
                }
                $pdo->prepare('DELETE FROM component_groups WHERE id = ?')->execute([$id]);
                renumber_scope($pageId, null);
                flash_set('success', 'Groep verwijderd. De componenten staan nu los op de pagina.');
                break;
            }

            default:
                throw new RuntimeException('Onbekende actie.');
        }
    } catch (RuntimeException $ex) {
        flash_set('error', $ex->getMessage());
    } catch (PDOException $ex) {
        if ($ex->getCode() !== '23000') {
            throw $ex;
        }
        flash_set('error', 'Dit pagina-adres bestaat al. Kies een ander adres.');
    }
    redirect('editor.php?id=' . $pageId . $anchor);
}

/* =====================================================================
 *  WEERGAVE
 * ===================================================================== */
$items = load_page_items($pageId);
$pages = pages_list();
$openKey = (string)($_GET['open'] ?? '');

$groups = [];
foreach ($items as $it) {
    if ($it['kind'] === 'group') {
        $groups[] = $it;
    }
}

function mini_form(int $pageId, string $action, array $params, string $label, string $title, ?string $confirm = null, string $class = ''): string
{
    $h = '<form method="post" class="inline-form" action="editor.php?id=' . $pageId . '"'
        . ($confirm ? ' data-confirm="' . e($confirm) . '"' : '') . '>' . csrf_field()
        . '<input type="hidden" name="action" value="' . e($action) . '">';
    foreach ($params as $k => $v) {
        $h .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    }
    return $h . '<button type="submit" class="icon-button ' . e($class) . '" title="' . e($title) . '" aria-label="' . e($title) . '">'
        . $label . '</button></form>';
}

function block_actions(int $pageId, string $kind, int $id, string $confirm): string
{
    return '<div class="block-actions">'
        . mini_form($pageId, 'move', ['kind' => $kind, 'id' => $id, 'dir' => 'up'], '▲', 'Omhoog')
        . mini_form($pageId, 'move', ['kind' => $kind, 'id' => $id, 'dir' => 'down'], '▼', 'Omlaag')
        . mini_form($pageId, 'delete_' . $kind, ['id' => $id], '✕', 'Verwijderen', $confirm, 'danger')
        . '</div>';
}

function component_summary(array $content): string
{
    foreach (['title', 'text', 'content', 'label', 'intro', 'alt'] as $k) {
        if (!empty($content[$k]) && is_string($content[$k])) {
            return mb_strimwidth(preg_replace('/\s+/', ' ', $content[$k]) ?? '', 0, 60, '…');
        }
    }
    return '';
}

function type_options(array $types, string $selected = ''): string
{
    $o = '';
    foreach ($types as $key => $t) {
        $o .= '<option value="' . e($key) . '"' . ($key === $selected ? ' selected' : '') . '>' . e($t['label']) . '</option>';
    }
    return $o;
}

function render_component_card(array $comp, array $types, array $groups, array $pages, int $pageId, string $openKey): string
{
    $type = $comp['type'];
    if (!isset($types[$type])) {
        return '';
    }
    $def = $types[$type];
    $id = $comp['id'];
    $content = $comp['content'] + default_content($type);
    $summary = component_summary($content);

    $groupOptions = '<option value="0">Zelfstandig (onder elkaar)</option>';
    foreach ($groups as $n => $g) {
        $groupOptions .= '<option value="' . (int)$g['id'] . '"' . ($comp['group_id'] === $g['id'] ? ' selected' : '') . '>Groep '
            . ($n + 1) . ' (' . ($g['layout'] === 'horizontal' ? 'naast elkaar' : 'onder elkaar') . ')</option>';
    }

    $h = '<div class="content-block" id="c-' . $id . '"><div class="block-bar">'
        . '<details class="block-details"' . ($openKey === 'c' . $id ? ' open' : '') . '>'
        . '<summary><span class="block-type">' . e($def['label']) . '</span>'
        . ($summary !== '' ? '<span class="block-preview">' . e($summary) . '</span>' : '') . '</summary>'
        . '<form method="post" enctype="multipart/form-data" action="editor.php?id=' . $pageId . '">'
        . csrf_field()
        . '<input type="hidden" name="action" value="save_component"><input type="hidden" name="id" value="' . $id . '">'
        . '<p class="field-note">' . e($def['description']) . '</p>';
    foreach ($def['fields'] as $f) {
        $h .= '<div class="field-row">' . render_field_input($f, $content[$f['name']] ?? null, 'c' . $id . '-' . $f['name'], $pages) . '</div>';
    }
    $h .= '<div class="field-row"><label class="field-label" for="c' . $id . '-group">Plaatsing</label>'
        . '<select class="text-field" id="c' . $id . '-group" name="group_id">' . $groupOptions . '</select></div>'
        . '<div class="editor-actions"><button type="submit" class="save-button">Opslaan</button></div>'
        . '</form></details>'
        . block_actions($pageId, 'component', $id, 'Dit component verwijderen?')
        . '</div></div>';
    return $h;
}

function add_component_form(int $pageId, array $types, ?int $groupId, string $label): string
{
    return '<form method="post" class="add-row" action="editor.php?id=' . $pageId . '">' . csrf_field()
        . '<input type="hidden" name="action" value="add_component">'
        . '<input type="hidden" name="group_id" value="' . (int)$groupId . '">'
        . '<select class="text-field" name="type" aria-label="Componenttype" required>'
        . '<option value="">Kies een component…</option>' . type_options($types) . '</select>'
        . '<button type="submit" class="save-button">' . e($label) . '</button></form>';
}

admin_header($page['title'], 'pages', $pageId);
?>
<section class="editor-panel is-visible">
    <div class="editor-heading">
        <div><h2><?= e($page['title']) ?></h2><p>Bewerk de inhoud van deze pagina.</p></div>
        <a class="btn-secondary" href="../pagina.php?slug=<?= e(rawurlencode($page['slug'])) ?>" target="_blank" rel="noopener">Pagina bekijken ↗</a>
    </div>
    <details class="block-details">
        <summary><span class="block-type">Pagina-instellingen</span><span class="block-preview"><?= e($page['slug']) ?></span></summary>
        <form method="post" action="editor.php?id=<?= $pageId ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_page">
            <label class="field-label" for="page-title">Paginatitel</label>
            <input class="text-field" type="text" id="page-title" name="title" required maxlength="200" value="<?= e($page['title']) ?>">
            <label class="field-label" for="page-slug">Pagina-adres</label>
            <input class="text-field" type="text" id="page-slug" name="slug" required maxlength="200" value="<?= e($page['slug']) ?>">
            <p class="field-note">Let op: een gewijzigd adres breekt bestaande links naar deze pagina.</p>
            <div class="editor-actions"><button type="submit" class="save-button">Opslaan</button></div>
        </form>
    </details>
</section>

<section class="editor-panel is-visible">
    <div class="editor-heading"><div><h2>Inhoud</h2><p>Componenten staan standaard onder elkaar. Gebruik een groep om componenten naast elkaar te zetten.</p></div></div>

    <?php if (!$items): ?>
        <p class="field-note">Deze pagina heeft nog geen inhoud. Voeg hieronder een component toe.</p>
    <?php endif; ?>

    <?php
    $groupNumber = 0;
    foreach ($items as $it):
        if ($it['kind'] === 'component') {
            echo render_component_card($it, $types, $groups, $pages, $pageId, $openKey);
            continue;
        }
        $groupNumber++;
        ?>
        <div class="content-block group-block" id="g-<?= (int)$it['id'] ?>">
            <div class="block-bar">
                <details class="block-details" <?= $openKey === 'g' . $it['id'] ? 'open' : '' ?>>
                    <summary>
                        <span class="block-type">Groep <?= $groupNumber ?></span>
                        <span class="block-preview"><?= $it['layout'] === 'horizontal' ? 'naast elkaar' : 'onder elkaar' ?> · <?= count($it['components']) ?> component(en)</span>
                    </summary>
                    <form method="post" action="editor.php?id=<?= $pageId ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="save_group">
                        <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
                        <label class="field-label" for="g<?= (int)$it['id'] ?>-layout">Indeling</label>
                        <select class="text-field" id="g<?= (int)$it['id'] ?>-layout" name="layout">
                            <option value="horizontal"<?= $it['layout'] === 'horizontal' ? ' selected' : '' ?>>Horizontaal (naast elkaar)</option>
                            <option value="vertical"<?= $it['layout'] === 'vertical' ? ' selected' : '' ?>>Verticaal (onder elkaar)</option>
                        </select>
                        <label class="field-label" for="g<?= (int)$it['id'] ?>-divider">Divider tussen de componenten</label>
                        <select class="text-field" id="g<?= (int)$it['id'] ?>-divider" name="divider">
                            <option value="none"<?= $it['divider'] === 'none' ? ' selected' : '' ?>>Geen divider</option>
                            <option value="line"<?= $it['divider'] === 'line' ? ' selected' : '' ?>>Gewone lijn</option>
                            <option value="decor"<?= $it['divider'] === 'decor' ? ' selected' : '' ?>>Vooraf ontworpen (decoratief)</option>
                        </select>
                        <div class="editor-actions"><button type="submit" class="save-button">Groep opslaan</button></div>
                    </form>
                </details>
                <?= block_actions($pageId, 'group', (int)$it['id'], 'Groep verwijderen? De componenten blijven bestaan en komen los op de pagina.') ?>
            </div>
            <div class="group-children">
                <?php foreach ($it['components'] as $child) {
                    echo render_component_card($child, $types, $groups, $pages, $pageId, $openKey);
                } ?>
                <?php if (!$it['components']): ?><p class="field-note">Deze groep is nog leeg.</p><?php endif; ?>
                <?= add_component_form($pageId, $types, (int)$it['id'], '+ In deze groep') ?>
            </div>
        </div>
    <?php endforeach; ?>

    <div class="add-panel">
        <h3 class="content-blocks-title">Toevoegen aan de pagina</h3>
        <?= add_component_form($pageId, $types, null, '+ Component') ?>
        <form method="post" class="add-row" action="editor.php?id=<?= $pageId ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_group">
            <select class="text-field" name="layout" aria-label="Indeling van de groep">
                <option value="horizontal">Groep: naast elkaar</option>
                <option value="vertical">Groep: onder elkaar</option>
            </select>
            <button type="submit" class="save-button">+ Groep</button>
        </form>
    </div>
</section>
<?php admin_footer();
