# ShiftsHappen CMS

Component-gebaseerd CMS in PHP + MySQL. Alles staat in deze map; de website zelf wordt alleen
aangeraakt via `pagina.php` in de projectroot.

## Installeren
1. Zorg dat `docker/db_credentials.php` klopt (wordt hergebruikt).
2. Open `/cms/setup.php`: maakt de tabellen aan (`database/schema.sql`) en je beheerdersaccount.
3. Verwijder `cms/setup.php` daarna van de server.
4. Log in via `/cms/login.php`, maak een pagina met adres `home` en voeg componenten toe.
5. Bekijk de pagina op `/pagina.php?slug=home`.

## Structuur
- `lib/components.php`  registry van componenttypen (velden, validatie, rendering). Nieuw type = 1 entry + 1 case.
- `lib/content.php`     laden en ordenen (position / group_id).
- `lib/admin.php`       sessie, CSRF, uploads, formuliervelden, layout.
- `index.php`           pagina-overzicht (aanmaken/verwijderen)
- `editor.php`          pagina-editor, component-editor en groepen-editor
- `berichten.php`       ingezonden contactberichten
- `assets/`             CSS/JS van het CMS (`cms.css`) en van de componenten (`components.css`)
- `uploads/`            geüploade afbeeldingen
