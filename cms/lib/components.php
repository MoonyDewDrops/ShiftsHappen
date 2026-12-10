<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

/** Vooraf ontworpen decoratieve divider (bestaat al in het project). */
const DIVIDER_IMAGE = 'assets/img/fotos/img_0d12d3b937b6b776.png';

/* =====================================================================
 *  REGISTRY: elk componenttype beschrijft zijn eigen invoervelden.
 *  De editor bouwt het formulier automatisch op basis van deze lijst.
 *  Nieuw type toevoegen = hier een entry + een case in render_component().
 * ===================================================================== */

function fld(string $name, string $label, string $type, array $extra = []): array
{
    return array_merge(['name' => $name, 'label' => $label, 'type' => $type], $extra);
}

function align_options(): array
{
    return ['left' => 'Links', 'center' => 'Gecentreerd', 'right' => 'Rechts'];
}

function font_options(): array
{
    return [
        '' => 'Standaard (Familjen Grotesk)',
        'Arial, Helvetica, sans-serif' => 'Arial',
        'Verdana, Geneva, sans-serif' => 'Verdana',
        '"Trebuchet MS", sans-serif' => 'Trebuchet MS',
        'Georgia, serif' => 'Georgia',
        '"Courier New", monospace' => 'Courier New',
    ];
}

function text_format_fields(bool $full = true): array
{
    $f = [fld('align', 'Uitlijning', 'select', ['options' => align_options(), 'default' => 'left'])];
    if ($full) {
        $f[] = fld('bold', 'Vet (bold)', 'checkbox', ['default' => 0]);
        $f[] = fld('italic', 'Cursief (italic)', 'checkbox', ['default' => 0]);
    }
    $f[] = fld('size', 'Tekstgrootte in px (0 = standaard)', 'number', ['min' => 0, 'max' => 96, 'default' => 0]);
    $f[] = fld('font', 'Lettertype', 'select', ['options' => font_options(), 'default' => '']);
    return $f;
}

function border_fields(): array
{
    return [
        fld('border_style', 'Rand', 'select', [
            'options' => ['none' => 'Geen rand', 'solid' => 'Doorlopend', 'dashed' => 'Gestreept', 'dotted' => 'Gestippeld'],
            'default' => 'none',
        ]),
        fld('border_color', 'Randkleur', 'color', ['default' => '#111827']),
        fld('border_width', 'Randdikte (px)', 'number', ['min' => 1, 'max' => 12, 'default' => 3]),
    ];
}

function component_types(): array
{
    static $types = null;
    if ($types !== null) {
        return $types;
    }

    $titleFormat = text_format_fields(true);
    foreach ($titleFormat as &$tf) {
        if ($tf['name'] === 'bold') {
            $tf['default'] = 1; // titels zijn standaard vet
        }
    }
    unset($tf);

    $types = [
        'title' => [
            'label' => 'Titel',
            'description' => 'Kop of titel met instelbare tekst.',
            'fields' => array_merge(
                [
                    fld('text', 'Tekst', 'text', ['default' => 'Nieuwe titel']),
                    fld('level', 'Kopniveau', 'select', ['options' => ['h1' => 'Kop 1 (groot)', 'h2' => 'Kop 2', 'h3' => 'Kop 3'], 'default' => 'h2']),
                ],
                $titleFormat,
                [fld('color', 'Tekstkleur', 'color', ['default' => '#111827'])]
            ),
        ],
        'text' => [
            'label' => 'Tekstblok',
            'description' => 'Gewone tekst met opmaak en links naar andere pagina\'s.',
            'fields' => array_merge(
                [
                    fld('content', 'Tekst', 'richtext', ['default' => 'Schrijf hier je tekst.']),
                    fld('style', 'Tekststijl', 'select', [
                        'options' => ['p' => 'Paragraaf', 'h2' => 'Kop 2', 'h3' => 'Kop 3', 'h4' => 'Kop 4'],
                        'default' => 'p',
                    ]),
                ],
                text_format_fields(true)
            ),
        ],
        'image' => [
            'label' => 'Afbeelding',
            'description' => 'Een afbeelding uploaden en beheren.',
            'fields' => [
                fld('image', 'Afbeelding', 'image'),
                fld('alt', 'Alternatieve tekst (voor screenreaders)', 'text'),
                fld('width', 'Breedte (% van de beschikbare ruimte)', 'number', ['min' => 5, 'max' => 100, 'default' => 100]),
                fld('align', 'Uitlijning', 'select', ['options' => align_options(), 'default' => 'center']),
            ],
        ],
        'yellow_block' => [
            'label' => 'Geel blok',
            'description' => 'Een geel gekleurd tekstblok, optioneel met rand.',
            'fields' => array_merge(
                [
                    fld('title', 'Titel (optioneel)', 'text'),
                    fld('content', 'Tekst', 'richtext', ['default' => 'Schrijf hier je tekst.']),
                ],
                text_format_fields(false),
                border_fields()
            ),
        ],
        'fun_fact' => [
            'label' => 'Fun fact blok',
            'description' => 'Opvallend blok met een interessant feitje ("Wist je dat-").',
            'fields' => array_merge(
                [
                    fld('title', 'Titel', 'text', ['default' => 'Wist je dat-']),
                    fld('content', 'Feitje', 'richtext', ['default' => 'Schrijf hier je fun fact.']),
                    fld('color', 'Kleur', 'select', [
                        'options' => ['red' => 'Rood', 'yellow' => 'Geel', 'green' => 'Groen', 'cream' => 'Wit/crème'],
                        'default' => 'red',
                    ]),
                ],
                text_format_fields(false),
                border_fields()
            ),
        ],
        'button' => [
            'label' => 'Knop',
            'description' => 'Knop met instelbare tekst en link.',
            'fields' => [
                fld('label', 'Knoptekst', 'text', ['default' => 'Klik hier']),
                fld('page_slug', 'Link naar pagina op deze website', 'pagelink'),
                fld('url', 'Of een eigen link (https://…, mailto:…)', 'url', ['help' => 'Wordt genegeerd als hierboven een pagina is gekozen.']),
                fld('style', 'Kleur', 'select', ['options' => ['green' => 'Groen', 'white' => 'Wit', 'yellow' => 'Geel'], 'default' => 'green']),
                fld('align', 'Uitlijning', 'select', ['options' => align_options(), 'default' => 'center']),
            ],
        ],
        'divider' => [
            'label' => 'Scheidingslijn (divider)',
            'description' => 'Horizontale of verticale divider tussen secties.',
            'fields' => [
                fld('orientation', 'Richting', 'select', ['options' => ['horizontal' => 'Horizontaal', 'vertical' => 'Verticaal'], 'default' => 'horizontal']),
                fld('style', 'Variant', 'select', ['options' => ['line' => 'Gewone lijn', 'decor' => 'Vooraf ontworpen (decoratief)'], 'default' => 'line']),
                fld('color', 'Kleur (alleen bij gewone lijn)', 'color', ['default' => '#111827']),
            ],
        ],
        'contact_form' => [
            'label' => 'Contactformulier',
            'description' => 'Vooraf ontworpen contactformulier. Berichten komen onder "Berichten".',
            'fields' => [
                fld('title', 'Titel boven het formulier', 'text', ['default' => 'Contact formulier']),
                fld('intro', 'Korte introductietekst (optioneel)', 'textarea'),
                fld('button_label', 'Tekst op de verstuurknop', 'text', ['default' => 'Verstuur bericht']),
                fld('show_updates', 'Toon checkbox "updates of inspiratie via e-mail"', 'checkbox', ['default' => 1]),
                fld('success_message', 'Bericht na succesvol versturen', 'textarea', ['default' => 'Bedankt voor je bericht! Ik neem zo snel mogelijk contact met je op.']),
            ],
        ],
    ];
    return $types;
}

function default_content(string $type): array
{
    $out = [];
    foreach (component_types()[$type]['fields'] as $f) {
        if ($f['type'] === 'image') {
            $out[$f['name']] = '';
        } else {
            $out[$f['name']] = $f['default'] ?? ($f['type'] === 'checkbox' ? 0 : '');
        }
    }
    return $out;
}

/* =====================================================================
 *  VALIDATIE
 * ===================================================================== */

function safe_color($value, string $default = '#111827'): string
{
    $value = (string)$value;
    return preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? $value : $default;
}

function clamp_int($value, int $min, int $max, int $default = 0): int
{
    if (!is_numeric($value)) {
        return $default;
    }
    return max($min, min($max, (int)$value));
}

function safe_url(string $url): string
{
    $url = trim($url);
    if ($url === '') {
        return '';
    }
    if (preg_match('~^(https?://|mailto:|tel:|/|#)~i', $url)) {
        return mb_substr($url, 0, 500);
    }
    return '';
}

/** Maakt van POST-invoer een veilige content-array voor dit type. Afbeeldingen worden in de editor afgehandeld. */
function sanitize_content(string $type, array $input, array $old = []): array
{
    $out = [];
    foreach (component_types()[$type]['fields'] as $f) {
        $name = $f['name'];
        $raw = $input[$name] ?? null;
        $def = $f['default'] ?? '';
        switch ($f['type']) {
            case 'text':
                $out[$name] = mb_substr(trim((string)($raw ?? '')), 0, 300);
                break;
            case 'url':
                $out[$name] = safe_url((string)($raw ?? ''));
                break;
            case 'textarea':
            case 'richtext':
                $text = str_replace("\r\n", "\n", (string)($raw ?? ''));
                $out[$name] = mb_substr(trim($text), 0, 10000);
                break;
            case 'select':
                $out[$name] = ($raw !== null && array_key_exists((string)$raw, $f['options'])) ? (string)$raw : $def;
                break;
            case 'pagelink':
                $out[$name] = preg_match('/^[a-z0-9-]*$/', (string)($raw ?? '')) ? (string)($raw ?? '') : '';
                break;
            case 'number':
                $out[$name] = clamp_int($raw, (int)($f['min'] ?? 0), (int)($f['max'] ?? 1000), (int)$def);
                break;
            case 'color':
                $out[$name] = safe_color($raw, (string)$def ?: '#111827');
                break;
            case 'checkbox':
                $out[$name] = !empty($raw) ? 1 : 0;
                break;
            case 'image':
                $out[$name] = basename((string)($old[$name] ?? ''));
                break;
        }
    }
    return $out;
}

/* =====================================================================
 *  TEKSTOPMAAK
 *  **vet**, *cursief*, [tekst](pagina:slug), [tekst](https://…)
 * ===================================================================== */

function resolve_link(string $target): ?string
{
    $target = trim($target);
    if (preg_match('/^pagina:([a-z0-9-]+)$/', $target, $m)) {
        return 'pagina.php?slug=' . $m[1];
    }
    $url = safe_url($target);
    return $url !== '' ? $url : null;
}

function rich_inline(string $text): string
{
    $text = e(str_replace("\r\n", "\n", $text));
    $text = preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)\)/u', function (array $m): string {
        $href = resolve_link(html_entity_decode($m[2], ENT_QUOTES, 'UTF-8'));
        return $href === null ? $m[1] : '<a href="' . e($href) . '">' . $m[1] . '</a>';
    }, $text) ?? $text;
    $text = preg_replace('/\*\*(.+?)\*\*/us', '<strong>$1</strong>', $text) ?? $text;
    $text = preg_replace('/(?<!\*)\*(?!\*)(.+?)(?<!\*)\*(?!\*)/us', '<em>$1</em>', $text) ?? $text;
    return nl2br($text, false);
}

function rich_blocks(string $text, string $tag = 'p'): string
{
    $text = trim(str_replace("\r\n", "\n", $text));
    if ($text === '') {
        return '';
    }
    if ($tag !== 'p') {
        return '<' . $tag . '>' . rich_inline($text) . '</' . $tag . '>';
    }
    $html = '';
    foreach (preg_split('/\n{2,}/', $text) ?: [] as $para) {
        $html .= '<p>' . rich_inline($para) . '</p>';
    }
    return $html;
}

function text_inline_style(array $c): string
{
    $s = [];
    $align = $c['align'] ?? 'left';
    if (isset(align_options()[$align])) {
        $s[] = 'text-align:' . $align;
    }
    if (array_key_exists('bold', $c)) {
        $s[] = 'font-weight:' . (!empty($c['bold']) ? '700' : '400');
    }
    if (array_key_exists('italic', $c)) {
        $s[] = 'font-style:' . (!empty($c['italic']) ? 'italic' : 'normal');
    }
    $size = (int)($c['size'] ?? 0);
    if ($size > 0 && $size <= 96) {
        $s[] = 'font-size:' . $size . 'px';
    }
    $font = (string)($c['font'] ?? '');
    if ($font !== '' && array_key_exists($font, font_options())) {
        $s[] = 'font-family:' . $font;
    }
    return implode(';', $s);
}

function border_inline_style(array $c): string
{
    $st = $c['border_style'] ?? 'none';
    if (!in_array($st, ['solid', 'dashed', 'dotted'], true)) {
        return '';
    }
    $w = clamp_int($c['border_width'] ?? 3, 1, 12, 3);
    return 'border:' . $w . 'px ' . $st . ' ' . safe_color($c['border_color'] ?? '#111827');
}

/* =====================================================================
 *  RENDERING (publieke site)
 *  $ctx: uploadUrl, pageSlug, pageId, form (resultaat van het formulier), sent (component-id)
 * ===================================================================== */

function render_divider(string $orientation, string $style, string $color = '#111827'): string
{
    if ($orientation === 'vertical') {
        return $style === 'decor'
            ? '<div class="cmsb-vdecor" role="separator"></div>'
            : '<div class="cmsb-vline" role="separator" style="background:' . e(safe_color($color)) . '"></div>';
    }
    return $style === 'decor'
        ? '<img class="cmsb-decor-img" src="' . e(DIVIDER_IMAGE) . '" alt="">'
        : '<hr class="cmsb-hr" style="border-color:' . e(safe_color($color)) . '">';
}

function render_component(string $type, array $c, array $ctx, int $id): string
{
    $html = render_component_inner($type, $c, $ctx, $id);
    if ($html === '') {
        return '';
    }
    return '<div class="cmsb-c cmsb-c--' . e($type) . '">' . $html . '</div>';
}

function render_component_inner(string $type, array $c, array $ctx, int $id): string
{
    switch ($type) {
        case 'title': {
            $level = in_array($c['level'] ?? '', ['h1', 'h2', 'h3'], true) ? $c['level'] : 'h2';
            $style = text_inline_style($c);
            $style .= ($style !== '' ? ';' : '') . 'color:' . safe_color($c['color'] ?? '#111827');
            return '<div class="cmsb-title cmsb-title--' . $level . '" style="' . e($style) . '"><' . $level . '>'
                . e($c['text'] ?? '') . '</' . $level . '></div>';
        }

        case 'text': {
            $tag = in_array($c['style'] ?? 'p', ['p', 'h2', 'h3', 'h4'], true) ? ($c['style'] ?? 'p') : 'p';
            $body = rich_blocks((string)($c['content'] ?? ''), $tag);
            if ($body === '') {
                return '';
            }
            return '<div class="cmsb-text cmsb-text--' . $tag . '" style="' . e(text_inline_style($c)) . '">' . $body . '</div>';
        }

        case 'image': {
            $file = basename((string)($c['image'] ?? ''));
            if ($file === '') {
                return '';
            }
            $align = $c['align'] ?? 'center';
            $align = isset(align_options()[$align]) ? $align : 'center';
            $width = clamp_int($c['width'] ?? 100, 5, 100, 100);
            return '<figure class="cmsb-image cmsb-justify-' . $align . '"><img src="'
                . e($ctx['uploadUrl'] . rawurlencode($file)) . '" alt="' . e($c['alt'] ?? '')
                . '" style="width:' . $width . '%"></figure>';
        }

        case 'yellow_block':
        case 'fun_fact': {
            $class = 'cmsb-box cmsb-box--';
            if ($type === 'yellow_block') {
                $class .= 'yellow';
            } else {
                $color = in_array($c['color'] ?? 'red', ['red', 'yellow', 'green', 'cream'], true) ? $c['color'] : 'red';
                $class .= $color . ' cmsb-box--funfact';
            }
            $style = trim(text_inline_style($c) . ';' . border_inline_style($c), ';');
            $title = trim((string)($c['title'] ?? ''));
            return '<div class="' . $class . '" style="' . e($style) . '">'
                . ($title !== '' ? '<div class="cmsb-box__title">' . e($title) . '</div>' : '')
                . '<div class="cmsb-box__text">' . rich_blocks((string)($c['content'] ?? '')) . '</div></div>';
        }

        case 'button': {
            $href = '';
            if (!empty($c['page_slug']) && preg_match('/^[a-z0-9-]+$/', (string)$c['page_slug'])) {
                $href = 'pagina.php?slug=' . $c['page_slug'];
            } else {
                $href = safe_url((string)($c['url'] ?? ''));
            }
            if ($href === '') {
                $href = '#';
            }
            $style = in_array($c['style'] ?? 'green', ['green', 'white', 'yellow'], true) ? $c['style'] : 'green';
            $align = isset(align_options()[$c['align'] ?? 'center']) ? ($c['align'] ?? 'center') : 'center';
            return '<div class="cmsb-button-wrap cmsb-justify-' . $align . '"><a class="cmsb-button cmsb-button--' . $style
                . '" href="' . e($href) . '">' . e($c['label'] ?? '') . '</a></div>';
        }

        case 'divider': {
            $orientation = ($c['orientation'] ?? 'horizontal') === 'vertical' ? 'vertical' : 'horizontal';
            $style = ($c['style'] ?? 'line') === 'decor' ? 'decor' : 'line';
            return render_divider($orientation, $style, (string)($c['color'] ?? '#111827'));
        }

        case 'contact_form':
            return render_contact_form($c, $ctx, $id);
    }
    return '';
}

function render_contact_form(array $c, array $ctx, int $id): string
{
    $form = $ctx['form'] ?? null;
    $mine = is_array($form) && (int)($form['component_id'] ?? 0) === $id;
    $old = $mine ? ($form['old'] ?? []) : [];
    $errors = $mine ? ($form['errors'] ?? []) : [];
    $sent = (int)($ctx['sent'] ?? 0) === $id;
    $v = function (string $k) use ($old): string {
        return e($old[$k] ?? '');
    };
    $anchor = 'contact-' . $id;

    $html = '<section class="cmsb-contact" id="' . $anchor . '">';
    if (trim((string)($c['title'] ?? '')) !== '') {
        $html .= '<h2>' . e($c['title']) . '</h2>';
    }
    if (trim((string)($c['intro'] ?? '')) !== '') {
        $html .= '<p class="cmsb-contact__intro">' . nl2br(e($c['intro']), false) . '</p>';
    }
    if ($sent) {
        $html .= '<div class="cmsb-popup cmsb-popup--success"><p>' . nl2br(e($c['success_message'] ?? 'Bedankt!'), false) . '</p></div>';
    }
    if ($errors) {
        $html .= '<div class="cmsb-popup cmsb-popup--error" role="alert">';
        foreach ($errors as $err) {
            $html .= '<p>' . e($err) . '</p>';
        }
        $html .= '</div>';
    }

    $action = 'pagina.php?slug=' . rawurlencode((string)($ctx['pageSlug'] ?? 'home')) . '#' . $anchor;
    $html .= '<form method="post" class="cmsb-form" action="' . e($action) . '">'
        . '<div class="cmsb-form__row">'
        . '<input type="text" name="naam" required maxlength="150" placeholder="Naam (verplicht)" aria-label="Naam" value="' . $v('naam') . '">'
        . '<input type="text" name="organisatie" maxlength="200" placeholder="Organisatie" aria-label="Organisatie" value="' . $v('organisatie') . '">'
        . '<input type="email" name="email" required maxlength="200" placeholder="E-mailadres (verplicht)" aria-label="E-mailadres" value="' . $v('email') . '">'
        . '<input type="tel" name="telefoon" maxlength="50" placeholder="Telefoonnummer" aria-label="Telefoonnummer" value="' . $v('telefoon') . '">'
        . '</div>'
        . '<textarea name="bericht" rows="5" required maxlength="5000" placeholder="Bericht/vraag (verplicht)" aria-label="Bericht">' . $v('bericht') . '</textarea>';
    if (!empty($c['show_updates'])) {
        $html .= '<div class="cmsb-form__check"><input type="checkbox" id="updates-' . $id . '" name="wil_updates" value="1"'
            . (!empty($old['wil_updates']) ? ' checked' : '') . '>'
            . '<label for="updates-' . $id . '">Ik ontvang graag updates of inspiratie via e-mail</label></div>';
    }
    $html .= '<div class="cmsb-hp" aria-hidden="true"><label>Laat dit veld leeg<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>'
        . '<input type="hidden" name="contact_submit" value="1">'
        . '<input type="hidden" name="component_id" value="' . $id . '">'
        . '<div class="cmsb-form__submit"><button type="submit">' . e($c['button_label'] ?? 'Verstuur bericht') . '</button></div>'
        . '</form></section>';
    return $html;
}

function render_group(array $g, array $ctx): string
{
    $layout = $g['layout'] === 'horizontal' ? 'horizontal' : 'vertical';
    $divider = in_array($g['divider'], ['line', 'decor'], true) ? $g['divider'] : 'none';

    $cells = [];
    foreach ($g['components'] as $comp) {
        $inner = render_component($comp['type'], $comp['content'], $ctx, $comp['id']);
        if ($inner !== '') {
            $cells[] = '<div class="cmsb-group__cell">' . $inner . '</div>';
        }
    }
    if (!$cells) {
        return '';
    }

    $sep = '';
    if ($divider !== 'none') {
        $sep = '<div class="cmsb-group__divider">'
            . render_divider($layout === 'horizontal' ? 'vertical' : 'horizontal', $divider) . '</div>';
    }
    return '<div class="cmsb-group cmsb-group--' . $layout . '">' . implode($sep, $cells) . '</div>';
}

function render_page_items(array $items, array $ctx): string
{
    $html = '<div class="cmsb-page">';
    foreach ($items as $it) {
        $html .= $it['kind'] === 'group'
            ? render_group($it, $ctx)
            : render_component($it['type'], $it['content'], $ctx, $it['id']);
    }
    return $html . '</div>';
}

/* =====================================================================
 *  CONTACTFORMULIER VERWERKEN
 * ===================================================================== */

function process_contact_submission(array $page, array $post): array
{
    $componentId = (int)($post['component_id'] ?? 0);
    $result = ['component_id' => $componentId, 'ok' => false, 'errors' => [], 'old' => []];

    // component moet een contactformulier zijn dat op déze pagina staat
    $s = db()->prepare('SELECT id FROM components WHERE id = ? AND page_id = ? AND type = ?');
    $s->execute([$componentId, $page['id'], 'contact_form']);
    if (!$s->fetch()) {
        $result['errors'][] = 'Dit formulier kon niet worden verwerkt.';
        return $result;
    }

    $old = [
        'naam' => mb_substr(trim((string)($post['naam'] ?? '')), 0, 150),
        'organisatie' => mb_substr(trim((string)($post['organisatie'] ?? '')), 0, 200),
        'email' => mb_substr(trim((string)($post['email'] ?? '')), 0, 200),
        'telefoon' => mb_substr(trim((string)($post['telefoon'] ?? '')), 0, 50),
        'bericht' => mb_substr(trim((string)($post['bericht'] ?? '')), 0, 5000),
        'wil_updates' => !empty($post['wil_updates']) ? 1 : 0,
    ];
    $result['old'] = $old;

    // honeypot: bots vullen dit veld in. Doe alsof het gelukt is.
    if (trim((string)($post['website'] ?? '')) !== '') {
        $result['ok'] = true;
        return $result;
    }

    if ($old['naam'] === '') {
        $result['errors'][] = 'Vul je naam in.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $result['errors'][] = 'Vul een geldig e-mailadres in.';
    }
    if ($old['bericht'] === '') {
        $result['errors'][] = 'Vul een bericht of vraag in.';
    }
    if ($result['errors']) {
        return $result;
    }

    $ins = db()->prepare(
        'INSERT INTO contact_messages (page_id, naam, organisatie, email, telefoon, bericht, wil_updates)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $ins->execute([$page['id'], $old['naam'], $old['organisatie'], $old['email'], $old['telefoon'], $old['bericht'], $old['wil_updates']]);
    $result['ok'] = true;
    return $result;
}
