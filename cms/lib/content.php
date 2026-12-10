<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

/* ---------- Laden ---------- */

/**
 * Geeft alle top-level items van een pagina in volgorde terug:
 * losse componenten (group_id NULL) en groepen (met hun componenten).
 */
function load_page_items(int $pageId): array
{
    $pdo = db();

    $s = $pdo->prepare('SELECT * FROM components WHERE page_id = ? ORDER BY position, id');
    $s->execute([$pageId]);
    $byGroup = [];
    $items = [];
    foreach ($s->fetchAll() as $row) {
        $comp = [
            'kind' => 'component',
            'id' => (int)$row['id'],
            'type' => (string)$row['type'],
            'content' => json_decode((string)$row['content'], true) ?: [],
            'position' => (int)$row['position'],
            'group_id' => $row['group_id'] !== null ? (int)$row['group_id'] : null,
        ];
        if ($comp['group_id'] === null) {
            $items[] = $comp;
        } else {
            $byGroup[$comp['group_id']][] = $comp;
        }
    }

    $s = $pdo->prepare('SELECT * FROM component_groups WHERE page_id = ? ORDER BY position, id');
    $s->execute([$pageId]);
    foreach ($s->fetchAll() as $row) {
        $gid = (int)$row['id'];
        $items[] = [
            'kind' => 'group',
            'id' => $gid,
            'layout' => (string)$row['layout'],
            'divider' => (string)$row['divider'],
            'position' => (int)$row['position'],
            'components' => $byGroup[$gid] ?? [],
        ];
    }

    usort($items, function (array $a, array $b): int {
        return [$a['position'], $a['kind'] === 'group' ? 1 : 0, $a['id']]
           <=> [$b['position'], $b['kind'] === 'group' ? 1 : 0, $b['id']];
    });
    return $items;
}

function get_component(int $pageId, int $id): array
{
    $s = db()->prepare('SELECT * FROM components WHERE id = ? AND page_id = ?');
    $s->execute([$id, $pageId]);
    $row = $s->fetch();
    if (!$row) {
        throw new RuntimeException('Component niet gevonden.');
    }
    return $row;
}

function get_group(int $pageId, int $id): array
{
    $s = db()->prepare('SELECT * FROM component_groups WHERE id = ? AND page_id = ?');
    $s->execute([$id, $pageId]);
    $row = $s->fetch();
    if (!$row) {
        throw new RuntimeException('Groep niet gevonden.');
    }
    return $row;
}

/** Geeft het group-id terug als de groep bij deze pagina hoort, anders NULL. */
function valid_group_id(int $pageId, $value): ?int
{
    $gid = (int)$value;
    if ($gid <= 0) {
        return null;
    }
    get_group($pageId, $gid); // gooit een fout als hij niet bij de pagina hoort
    return $gid;
}

/* ---------- Volgorde ---------- */

function next_position(int $pageId, ?int $groupId): int
{
    $pdo = db();
    if ($groupId === null) {
        $a = $pdo->prepare('SELECT COALESCE(MAX(position), 0) FROM components WHERE page_id = ? AND group_id IS NULL');
        $a->execute([$pageId]);
        $b = $pdo->prepare('SELECT COALESCE(MAX(position), 0) FROM component_groups WHERE page_id = ?');
        $b->execute([$pageId]);
        return max((int)$a->fetchColumn(), (int)$b->fetchColumn()) + 1;
    }
    $a = $pdo->prepare('SELECT COALESCE(MAX(position), 0) FROM components WHERE group_id = ?');
    $a->execute([$groupId]);
    return (int)$a->fetchColumn() + 1;
}

/** Items in één "scope": top-level (componenten + groepen) of de inhoud van één groep. */
function scope_items(int $pageId, ?int $groupId): array
{
    $pdo = db();
    $items = [];
    if ($groupId === null) {
        $s = $pdo->prepare('SELECT id, position FROM components WHERE page_id = ? AND group_id IS NULL');
        $s->execute([$pageId]);
        foreach ($s->fetchAll() as $r) {
            $items[] = ['kind' => 'component', 'id' => (int)$r['id'], 'position' => (int)$r['position']];
        }
        $s = $pdo->prepare('SELECT id, position FROM component_groups WHERE page_id = ?');
        $s->execute([$pageId]);
        foreach ($s->fetchAll() as $r) {
            $items[] = ['kind' => 'group', 'id' => (int)$r['id'], 'position' => (int)$r['position']];
        }
    } else {
        $s = $pdo->prepare('SELECT id, position FROM components WHERE page_id = ? AND group_id = ?');
        $s->execute([$pageId, $groupId]);
        foreach ($s->fetchAll() as $r) {
            $items[] = ['kind' => 'component', 'id' => (int)$r['id'], 'position' => (int)$r['position']];
        }
    }
    usort($items, function (array $a, array $b): int {
        return [$a['position'], $a['kind'] === 'group' ? 1 : 0, $a['id']]
           <=> [$b['position'], $b['kind'] === 'group' ? 1 : 0, $b['id']];
    });
    return $items;
}

function save_scope_order(array $items): void
{
    $pdo = db();
    $comp = $pdo->prepare('UPDATE components SET position = ? WHERE id = ?');
    $grp = $pdo->prepare('UPDATE component_groups SET position = ? WHERE id = ?');
    foreach (array_values($items) as $i => $it) {
        ($it['kind'] === 'group' ? $grp : $comp)->execute([$i + 1, $it['id']]);
    }
}

function renumber_scope(int $pageId, ?int $groupId): void
{
    save_scope_order(scope_items($pageId, $groupId));
}

function move_item(int $pageId, string $kind, int $id, string $dir): void
{
    if ($kind === 'component') {
        $row = get_component($pageId, $id);
        $groupId = $row['group_id'] !== null ? (int)$row['group_id'] : null;
    } elseif ($kind === 'group') {
        get_group($pageId, $id);
        $groupId = null;
    } else {
        throw new RuntimeException('Onbekend onderdeel.');
    }

    $items = scope_items($pageId, $groupId);
    $idx = null;
    foreach ($items as $i => $it) {
        if ($it['kind'] === $kind && $it['id'] === $id) {
            $idx = $i;
            break;
        }
    }
    if ($idx === null) {
        return;
    }
    $swap = $dir === 'up' ? $idx - 1 : $idx + 1;
    if (!isset($items[$swap])) {
        return;
    }
    [$items[$idx], $items[$swap]] = [$items[$swap], $items[$idx]];
    save_scope_order($items);
}
