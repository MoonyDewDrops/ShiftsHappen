<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pagina's beheren | ShiftsHappen</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/cms.css">
</head>
<body>
    <?php include __DIR__ . '/includes/header-inlog.php'; ?>

    <div class="cms-workspace">
        <input class="page-toggle" type="radio" name="active-page" id="page-home" checked>
        <input class="page-toggle" type="radio" name="active-page" id="page-about">
        <input class="page-toggle" type="radio" name="active-page" id="page-portfolio">
        <input class="page-toggle" type="radio" name="active-page" id="page-contact">
        <input class="page-toggle" type="radio" name="active-page" id="include-header">
        <input class="page-toggle" type="radio" name="active-page" id="include-footer">

        <div class="cms-layout">
            <aside class="page-sidebar">
                <div class="sidebar-heading">
                    <h1>Pagina's</h1>
                    <button type="button" class="add-page">+ Nieuwe pagina</button>
                </div>
                <label class="page-choice" for="page-home">
                    <span>Home</span><small>/</small>
                </label>
                <label class="page-choice" for="page-about">
                    <span>Aanbod</span><small>/aanbod</small>
                </label>
                <label class="page-choice" for="page-portfolio">
                    <span>Portfolio</span><small>/portfolio</small>
                </label>
                <label class="page-choice" for="page-contact">
                    <span>Contact</span><small>/contact</small>
                </label>

                <h2 class="sidebar-section-title">Includes</h2>
                <label class="page-choice" for="include-header"><span>Header</span></label>
                <label class="page-choice" for="include-footer"><span>Footer</span></label>
            </aside>

            <main class="page-editor">
                <section class="editor-panel editor-home">
                    <div class="editor-heading">
                        <div><h2>Home</h2><p>Bewerk de inhoud van deze pagina.</p></div>
                        <span class="page-status">Gepubliceerd</span>
                    </div>
                    <label class="field-label" for="home-title">Paginatitel</label>
                    <input class="text-field" id="home-title" type="text" value="Home">
                    <label class="field-label" for="home-slug">Pagina-adres</label>
                    <input class="text-field" id="home-slug" type="text" value="/">
                    <h3 class="content-blocks-title">Inhoud uit de SQL-startdata</h3>
                    <div class="content-block">
                        <h4>Tekstblok 1</h4>
                        <label class="field-label" for="home-text-1">Tekst</label>
                        <textarea class="text-field content-field" id="home-text-1" rows="4">Welkom bij ShiftsHappen! Wij helpen je met shifts die echt gebeuren.</textarea>
                        <label class="field-label" for="home-image-1">Afbeelding</label>
                        <input class="text-field image-field" id="home-image-1" type="file" accept="image/*">
                        <p class="field-note">Geen afbeelding gekoppeld in de SQL-startdata.</p>
                    </div>
                    <div class="content-block">
                        <h4>Tekstblok 2</h4>
                        <label class="field-label" for="home-text-2">Tekst</label>
                        <textarea class="text-field content-field" id="home-text-2" rows="4">Onze missie is om planning simpel en overzichtelijk te maken voor iedereen.</textarea>
                        <label class="field-label" for="home-image-2">Afbeelding</label>
                        <input class="text-field image-field" id="home-image-2" type="file" accept="image/*">
                        <p class="field-note">Geen afbeelding gekoppeld in de SQL-startdata.</p>
                    </div>
                    <div class="content-block">
                        <h4>Tekstblok 3</h4>
                        <label class="field-label" for="home-text-3">Tekst</label>
                        <textarea class="text-field content-field" id="home-text-3" rows="4">Neem contact op via de contactpagina als je vragen hebt.</textarea>
                        <label class="field-label" for="home-image-3">Afbeelding</label>
                        <input class="text-field image-field" id="home-image-3" type="file" accept="image/*">
                        <p class="field-note">Geen afbeelding gekoppeld in de SQL-startdata.</p>
                    </div>
                    <div class="editor-actions"><button type="button" class="save-button">Opslaan</button></div>
                </section>

                <section class="editor-panel editor-about">
                    <div class="editor-heading">
                        <div><h2>Aanbod</h2><p>Bewerk de inhoud van deze pagina.</p></div>
                        <span class="page-status">Gepubliceerd</span>
                    </div>
                    <label class="field-label" for="about-title">Paginatitel</label>
                    <input class="text-field" id="about-title" type="text" value="Over ons">
                    <label class="field-label" for="about-slug">Pagina-adres</label>
                    <input class="text-field" id="about-slug" type="text" value="/over-ons">
                    <label class="field-label" for="about-content">Tekst</label>
                    <textarea class="text-field content-field" id="about-content" rows="10">Vertel hier iets over je organisatie.</textarea>
                    <label class="field-label" for="about-image">Afbeelding</label>
                    <input class="text-field image-field" id="about-image" type="file" accept="image/*">
                    <p class="field-note">Geen afbeelding gekoppeld in de SQL-startdata.</p>
                    <div class="editor-actions"><button type="button" class="save-button">Opslaan</button></div>
                </section>

                <section class="editor-panel editor-contact">
                    <div class="editor-heading">
                        <div><h2>Contact</h2><p>Bewerk de inhoud van deze pagina.</p></div>
                        <span class="page-status">Gepubliceerd</span>
                    </div>
                    <label class="field-label" for="contact-title">Paginatitel</label>
                    <input class="text-field" id="contact-title" type="text" value="Contact">
                    <label class="field-label" for="contact-slug">Pagina-adres</label>
                    <input class="text-field" id="contact-slug" type="text" value="/contact">
                    <label class="field-label" for="contact-content">Tekst</label>
                    <textarea class="text-field content-field" id="contact-content" rows="10">Heb je een vraag? Vul het formulier hieronder in.</textarea>
                    <label class="field-label" for="contact-image">Afbeelding</label>
                    <input class="text-field image-field" id="contact-image" type="file" accept="image/*">
                    <p class="field-note">Geen afbeelding gekoppeld in de SQL-startdata.</p>
                    <div class="editor-actions"><button type="button" class="save-button">Opslaan</button></div>
                </section>
                <section class="editor-panel editor-portfolio">
                    <div class="editor-heading">
                        <div><h2>Portfolio</h2><p>Bewerk de inhoud van deze pagina.</p></div>
                        <span class="page-status">Gepubliceerd</span>
                    </div>
                    <label class="field-label" for="portfolio-title">Paginatitel</label>
                    <input class="text-field" id="portfolio-title" type="text" value="Portfolio">
                    <label class="field-label" for="portfolio-slug">Pagina-adres</label>
                    <input class="text-field" id="portfolio-slug" type="text" value="/portfolio">
                    <label class="field-label" for="portfolio-content">Tekst</label>
                    <textarea class="text-field content-field" id="portfolio-content" rows="10">Hier kun je een overzicht van eerdere projecten tonen.</textarea>
                    <label class="field-label" for="portfolio-image">Afbeelding</label>
                    <input class="text-field image-field" id="portfolio-image" type="file" accept="image/*">
                    <p class="field-note">Geen afbeelding gekoppeld in de SQL-startdata.</p>
                    <div class="editor-actions"><button type="button" class="save-button">Opslaan</button></div>
                </section>
                <section class="editor-panel editor-header">
                    <div class="editor-heading">
                        <div><h2>Header</h2><p>Inhoud die bovenaan je website wordt getoond.</p></div>
                    </div>
                    <label class="field-label" for="header-content">Header inhoud</label>
                    <textarea class="text-field content-field" id="header-content" rows="8">ShiftsHappen
Site | Inloggen | Uitloggen</textarea>
                    <div class="editor-actions"><button type="button" class="save-button">Opslaan</button></div>
                </section>
                <section class="editor-panel editor-footer">
                    <div class="editor-heading">
                        <div><h2>Footer</h2><p>Inhoud die onderaan je website wordt getoond.</p></div>
                    </div>
                    <label class="field-label" for="footer-content">Footer inhoud</label>
                    <textarea class="text-field content-field" id="footer-content" rows="8">© ShiftsHappen</textarea>
                    <div class="editor-actions"><button type="button" class="save-button">Opslaan</button></div>
                </section>
                <p class="frontend-note">Frontend ontwerp — opslaan, afbeeldingen uploaden en pagina's toevoegen zijn nog niet gekoppeld.</p>
            </main>
        </div>
    </div>
</body>
</html>
