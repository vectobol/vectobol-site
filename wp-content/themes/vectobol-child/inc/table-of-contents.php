<?php
/**
 * VECTOBOL — Génération automatique du sommaire.
 *
 * Shortcode disponible : [toc]
 * Le sommaire est inséré à l'emplacement du shortcode ou, à défaut,
 * immédiatement après le premier H1.
 */

/**
 * Point d'ancrage utilisé par le shortcode [toc].
 */
add_shortcode('toc', function () {
    return '<span class="vectobol-toc-anchor"></span>';
});

/**
 * Génère le sommaire à partir des titres H2 et H3 du contenu.
 *
 * @param string $content Contenu de la page.
 * @return string
 */
function vectobol_generate_toc($content) {

    // Exclusions générales.
    if (is_admin() || !is_singular() || is_front_page()) {
        return $content;
    }

    // Les fiches espèces disposent de leur propre organisation.
    if (function_exists('vectobol_is_species_page') && vectobol_is_species_page()) {
        return $content;
    }

    // Pages exclues, avec prise en compte des traductions Polylang.
    if (function_exists('pll_get_post')) {

        $current_id = get_queried_object_id();

        $excluded_pages = [
            14248, // À propos (FR)
            7743,  // Collaborateurs (FR)
            6938,  // Ressources
            15338, // Contact (nouvelle version)
        ];

        foreach ($excluded_pages as $page_id) {
            if ($current_id == pll_get_post($page_id)) {
                return $content;
            }
        }
    }

    // Exécute le shortcode [toc] avant l'analyse du contenu.
    $content = do_shortcode($content);

    $use_shortcode = strpos(
        $content,
        '<span class="vectobol-toc-anchor"></span>'
    ) !== false;

    // Évite une seconde injection si un sommaire existe déjà.
    if (!$use_shortcode && strpos($content, 'class="toc"') !== false) {
        return $content;
    }

    // Analyse DOM compatible UTF-8.
    $previous_libxml_state = libxml_use_internal_errors(true);

    $dom = new DOMDocument('1.0', 'UTF-8');

    $html = '
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
        <div id="vectobol-toc-wrapper">' . $content . '</div>';

    $dom->loadHTML(
        $html,
        LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
    );

    $xpath = new DOMXPath($dom);
    $headings = $xpath->query('//h2 | //h3');

    if (!$headings || $headings->length === 0) {
        libxml_clear_errors();
        libxml_use_internal_errors($previous_libxml_state);
        return $content;
    }

    $items = [];
    $i = 0;

    foreach ($headings as $heading) {

        $title = trim($heading->textContent);

        if ($title === '') {
            continue;
        }

        $id = 'section-' . $i++;
        $heading->setAttribute('id', $id);

        $class = ($heading->tagName === 'h3')
            ? ' class="toc-sub"'
            : '';

        $items[] = sprintf(
            '<li%s><a href="#%s">%s</a></li>',
            $class,
            esc_attr($id),
            esc_html($title)
        );
    }

    if (empty($items)) {
        libxml_clear_errors();
        libxml_use_internal_errors($previous_libxml_state);
        return $content;
    }

    // Titre du sommaire selon la langue Polylang.
    $lang = function_exists('pll_current_language')
        ? pll_current_language()
        : 'fr';

    switch ($lang) {
        case 'en':
            $toc_title = 'Contents';
            break;
        case 'es':
            $toc_title = 'Contenido';
            break;
        default:
            $toc_title = 'Sommaire';
            break;
    }

    // Construction du sommaire.
    $toc = '
        <div class="toc">
            <div class="toc-title">' . esc_html($toc_title) . '</div>
            <ul>' . implode('', $items) . '</ul>
        </div>';

    // Reconstruction du contenu sans le conteneur temporaire.
    $wrapper = $dom->getElementById('vectobol-toc-wrapper');

    if (!$wrapper) {
        libxml_clear_errors();
        libxml_use_internal_errors($previous_libxml_state);
        return $content;
    }

    $new_content = '';

    foreach ($wrapper->childNodes as $child) {
        $new_content .= $dom->saveHTML($child);
    }

    libxml_clear_errors();
    libxml_use_internal_errors($previous_libxml_state);

    // Insertion à l'emplacement du shortcode [toc].
    if ($use_shortcode) {

        $new_content = str_replace(
            '<span class="vectobol-toc-anchor"></span>',
            $toc,
            $new_content
        );

    } else {

        // Sinon, insertion après le premier H1.
        if (preg_match('/<h1[^>]*>.*?<\/h1>/is', $new_content)) {

            $new_content = preg_replace(
                '/(<h1[^>]*>.*?<\/h1>)/is',
                '$1' . $toc,
                $new_content,
                1
            );

        } else {
            $new_content = $toc . $new_content;
        }
    }

    return $new_content;
}

add_filter('the_content', 'vectobol_generate_toc', 20);
