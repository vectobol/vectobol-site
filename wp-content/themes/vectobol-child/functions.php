<?php

define('VECTOBOL_CACHE_VERSION', 'v1');

/* Fil d’Ariane natif pour les pages Gutenberg VECTOBOL. */
require_once get_stylesheet_directory() . '/inc/breadcrumbs.php';
require_once get_stylesheet_directory() . '/inc/recent-posts.php';
require_once get_stylesheet_directory() . '/inc/blog-archive.php';
require_once get_stylesheet_directory() . '/inc/taxonomy-navigation.php';


/* =========================================================
   1. CONTEXT DETECTION
========================================================= */
function vb_is_species_template() {
    return (
        !empty($_GET['species']) &&
        is_page_template('page-templates/template-species-sheet.php')
    );
}

function vb_is_list_page() {

    // adapte ici si tu as d'autres pages liste
    return is_page([
        'especes-fr',
        'especes-es',
        'especes-en',
    
        'reduviidae-fr',
        'reduviidae-es',
        'reduviidae-en',

        'anophelinae-fr',
        'anophelinae-es',
        'anophelinae-en',

        'aedes-fr',
        'aedes-es',
        'aedes-en'

    ]);
}

/* pour letheme enfant */
add_action('wp_enqueue_scripts', function () {

    wp_enqueue_style(
        'vectobol-child-style',
        get_stylesheet_uri(),
        array('oceanwp-style'),
        wp_get_theme()->get('Version')
    );

});





/* =========================================================
   2. LIST PIPELINE (TABLE TAXO)
========================================================= */
/* =========================================================
   1 bis. SIDEBAR + NEWSLETTER CSS
   Chargement sur toutes les pages publiques.
========================================================= */
add_action('wp_enqueue_scripts', function () {

    if (is_admin()) return;

    // CSS du formulaire de la page Contact (classe vb-contact-form).
    $contact_css_path = get_stylesheet_directory() . '/css/contact.css';

    if (file_exists($contact_css_path)) {
        wp_enqueue_style(
            'vectobol-contact',
            get_stylesheet_directory_uri() . '/css/contact.css',
            ['vectobol-child-style'],
            filemtime($contact_css_path)
        );
    }

    $sidebar_css_path = get_stylesheet_directory() . '/css/sidebar.css';

    if (file_exists($sidebar_css_path)) {
        wp_enqueue_style(
            'vectobol-sidebar',
            get_stylesheet_directory_uri() . '/css/sidebar.css',
            ['vectobol-child-style'],
            filemtime($sidebar_css_path)
        );
    }

});


/* =========================================================
   CSS — ARCHIVES DU BLOG
   Grille des articles (page Blog et archives de catégories).
========================================================= */
add_action('wp_enqueue_scripts', function () {

    if (is_admin() || !(is_home() || is_archive())) {
        return;
    }

    $blog_css_path = get_stylesheet_directory() . '/css/blog.css';

    if (file_exists($blog_css_path)) {
        wp_enqueue_style(
            'vectobol-blog',
            get_stylesheet_directory_uri() . '/css/blog.css',
            ['vectobol-child-style'],
            filemtime($blog_css_path)
        );
    }

});


/* =========================================================
   CSS — ARTICLES INDIVIDUELS
   Mise en page dédiée aux articles du blog uniquement.
========================================================= */
add_action('wp_enqueue_scripts', function () {

    if (is_admin() || !is_singular('post')) {
        return;
    }

    $single_post_css_path = get_stylesheet_directory() . '/css/single-post.css';

    if (file_exists($single_post_css_path)) {
        wp_enqueue_style(
            'vectobol-single-post',
            get_stylesheet_directory_uri() . '/css/single-post.css',
            ['vectobol-child-style'],
            filemtime($single_post_css_path)
        );
    }

});


/* =========================================================
   CSS — PAGE PARTENAIRES
   Chargement uniquement si le contenu de la page utilise .vb-partners-page.
========================================================= */
add_action('wp_enqueue_scripts', function () {

    if (is_admin() || !is_singular('page')) return;

    $post = get_post(get_queried_object_id());

    if (!$post || strpos($post->post_content, 'vb-partners-page') === false) {
        return;
    }

    $partners_css_path = get_stylesheet_directory() . '/css/partners.css';

    if (file_exists($partners_css_path)) {
        wp_enqueue_style(
            'vectobol-partners',
            get_stylesheet_directory_uri() . '/css/partners.css',
            ['vectobol-child-style'],
            filemtime($partners_css_path)
        );
    }

});


/* =========================================================
   CSS — PAGE EXPLORER
   Chargement uniquement sur les pages contenant .vb-explorer-page.
========================================================= */
add_action('wp_enqueue_scripts', function () {

    if (is_admin() || !is_singular('page')) {
        return;
    }

    $post = get_post(get_queried_object_id());

    if (!$post || strpos($post->post_content, 'vb-explorer-page') === false) {
        return;
    }

    $explorer_css_path = get_stylesheet_directory() . '/css/explorer-page.css';

    if (file_exists($explorer_css_path)) {
        wp_enqueue_style(
            'vectobol-explorer-page',
            get_stylesheet_directory_uri() . '/css/explorer-page.css',
            ['vectobol-child-style'],
            filemtime($explorer_css_path)
        );
    }

});


/* =========================================================
   CSS — PAGE RESSOURCES
   Chargement uniquement sur les pages contenant .vb-resources-page.
========================================================= */
add_action('wp_enqueue_scripts', function () {

    if (is_admin() || !is_singular('page')) {
        return;
    }

    $post = get_post(get_queried_object_id());

    if (!$post || strpos($post->post_content, 'vb-resources-page') === false) {
        return;
    }

    $resources_css_path = get_stylesheet_directory() . '/css/resources.css';

    if (file_exists($resources_css_path)) {
        wp_enqueue_style(
            'vectobol-resources',
            get_stylesheet_directory_uri() . '/css/resources.css',
            ['vectobol-child-style'],
            filemtime($resources_css_path)
        );
    }

});


/* =========================================================
   CSS — RESSOURCES SCIENTIFIQUES EXTERNES
   Chargement uniquement sur les pages contenant .vb-external-resources.
========================================================= */
add_action('wp_enqueue_scripts', function () {

    if (is_admin() || !is_singular('page')) {
        return;
    }

    $post = get_post(get_queried_object_id());

    if (!$post || strpos($post->post_content, 'vb-external-resources') === false) {
        return;
    }

    $external_resources_css_path = get_stylesheet_directory() . '/css/external-resources.css';

    if (file_exists($external_resources_css_path)) {
        wp_enqueue_style(
            'vectobol-external-resources',
            get_stylesheet_directory_uri() . '/css/external-resources.css',
            ['vectobol-child-style'],
            filemtime($external_resources_css_path)
        );
    }

});


/* =========================================================
   CSS — PAGE D'ACCUEIL
   Les sélecteurs de home.css sont limités à .vb-home-page.
========================================================= */
add_action('wp_enqueue_scripts', function () {

    if (is_admin()) return;

    $home_css_path = get_stylesheet_directory() . '/css/home.css';

    if (file_exists($home_css_path)) {
        wp_enqueue_style(
            'vectobol-home',
            get_stylesheet_directory_uri() . '/css/home.css',
            ['vectobol-child-style'],
            filemtime($home_css_path)
        );
    }

});


/* =========================================================
   CSS COMMUN — PAGES GUTENBERG
   Titres de page et sommaires manuels.
========================================================= */
add_action('wp_enqueue_scripts', function () {

    if (is_admin()) return;

    $pages_css_path = get_stylesheet_directory() . '/css/pages.css';

    if (file_exists($pages_css_path)) {
        wp_enqueue_style(
            'vectobol-pages',
            get_stylesheet_directory_uri() . '/css/pages.css',
            ['vectobol-child-style'],
            filemtime($pages_css_path)
        );
    }

});


add_action('wp_enqueue_scripts', function () {

    if (!vb_is_list_page()) return;

    /* =========================
       CSS — LISTE DES ESPÈCES
    ========================= */

    $css_path = get_stylesheet_directory() . '/css/taxonomy-list.css';

    if (file_exists($css_path)) {

        wp_enqueue_style(
            'vectobol-list',
            get_stylesheet_directory_uri() . '/css/taxonomy-list.css',
            ['vectobol-child-style'],
            filemtime($css_path)
        );

    }


    /* =========================
       JS — LISTE DES ESPÈCES
    ========================= */

    $js_path = get_stylesheet_directory() . '/js/list/index.js';

    wp_enqueue_script(
        'vectobol-list',
        get_stylesheet_directory_uri() . '/js/list/index.js',
        [],
        file_exists($js_path) ? filemtime($js_path) : null,
        true
    );

});


/* =========================================================
   3. SPECIES PIPELINE (?species=xxx)
========================================================= */
add_action('wp_enqueue_scripts', function () {

    if (!vb_is_species_template()) return;

    $species_css_path =
        get_stylesheet_directory() . '/css/species-sheet.css';

    if (file_exists($species_css_path)) {
        wp_enqueue_style(
            'vectobol-species-sheet',
            get_stylesheet_directory_uri() . '/css/species-sheet.css',
            ['vectobol-child-style'],
            filemtime($species_css_path)
        );
    }

    $js_path = get_stylesheet_directory() . '/js/species/index.js';

    wp_enqueue_script(
        'vectobol-species',
        get_stylesheet_directory_uri() . '/js/species/index.js',
        ['leaflet', 'vectobol-i18n'],
        file_exists($js_path) ? filemtime($js_path) : null,
        true
    );
});


/* =========================================================
   4. OCCURRENCES PIPELINE
========================================================= */

function vb_is_occurrences_page() {

    $slug = get_post_field(
        'post_name',
        get_queried_object_id()
    );

    if (!$slug) return false;

    return in_array(
        $slug,
        [
            'carte-interactive',
            'mapa-interactiva',
            'map-vectobol'
        ],
        true
    );
}


/* =========================================================
   LEAFLET — CHARGEMENT COMMUN
   Fiches espèces, carte des occurrences et pages Contact.
========================================================= */

function vb_is_contact_map_page() {
    if (!is_singular('page')) {
        return false;
    }

    $post = get_post(get_queried_object_id());

    return $post &&
        strpos($post->post_content, 'vb-contact-details') !== false;
}

function vb_needs_leaflet() {
    return (
        vb_is_species_template() ||
        vb_is_occurrences_page() ||
        vb_is_contact_map_page()
    );
}

add_action('wp_enqueue_scripts', function () {

    if (!vb_needs_leaflet()) {
        return;
    }

    wp_enqueue_style(
        'leaflet',
        'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css',
        [],
        '1.9.4'
    );

    wp_enqueue_script(
        'leaflet',
        'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js',
        [],
        '1.9.4',
        true
    );

});


/* =========================================================
   CONTACT — VALIDATION VISUELLE DES FORMULAIRES FORMINATOR
   Chargement uniquement sur les pages contenant un formulaire.
========================================================= */

add_action('wp_enqueue_scripts', function () {

    if (is_admin() || !is_singular('page')) {
        return;
    }

    $post = get_post(get_queried_object_id());

    if (!$post) {
        return;
    }

    $has_contact_form =
        stripos($post->post_content, 'forminator') !== false ||
        strpos($post->post_content, '6973') !== false ||
        strpos($post->post_content, '7013') !== false ||
        strpos($post->post_content, '7018') !== false;

    if (!$has_contact_form) {
        return;
    }

    $js_path = get_stylesheet_directory() . '/js/contact-form-validation.js';

    if (file_exists($js_path)) {
        wp_enqueue_script(
            'vectobol-contact-form-validation',
            get_stylesheet_directory_uri() . '/js/contact-form-validation.js',
            [],
            filemtime($js_path),
            true
        );
    }

});


/* =========================================================
   CONTACT — INITIALISATION DE LA CARTE LEMUMSS
========================================================= */

add_action('wp_enqueue_scripts', function () {

    if (!vb_is_contact_map_page()) {
        return;
    }

    $js_path = get_stylesheet_directory() . '/js/contact-map.js';

    if (file_exists($js_path)) {
        wp_enqueue_script(
            'vectobol-contact-map',
            get_stylesheet_directory_uri() . '/js/contact-map.js',
            ['leaflet'],
            filemtime($js_path),
            true
        );
    }

});


add_action('wp_enqueue_scripts', function () {

    if (!vb_is_occurrences_page()) return;

    /* =========================
       CSS — OCCURRENCES
    ========================= */

    $css_path =
        get_stylesheet_directory() .
        '/css/occurrences.css';

    if (file_exists($css_path)) {

        wp_enqueue_style(
            'vectobol-occurrences',
            get_stylesheet_directory_uri() .
            '/css/occurrences.css',
            ['vectobol-child-style'],
            filemtime($css_path)
        );

    }


    /* =========================
       LEAFLET
    ========================= */

    wp_enqueue_style(
        'leaflet-markercluster-default',
        'https://unpkg.com/leaflet.markercluster@2.0.0-beta.2/dist/MarkerCluster.Default.css',
        ['leaflet'],
        null
    );


    wp_enqueue_script(
        'leaflet-markercluster',
        'https://unpkg.com/leaflet.markercluster@2.0.0-beta.2/dist/leaflet.markercluster-global.js',
        ['leaflet'],
        null,
        true
    );


    /* =========================
       JS — OCCURRENCES
    ========================= */

    $js_path =
        get_stylesheet_directory() .
        '/js/occurrences/index.js';

    wp_enqueue_script(
        'vectobol-occurrences',
        get_stylesheet_directory_uri() .
        '/js/occurrences/index.js',
        ['leaflet-markercluster'],
        file_exists($js_path) ? filemtime($js_path) : null,
        true
    );

});



/* =========================================================
   5. MODULE SUPPORT (ES MODULES)
========================================================= */
add_filter('script_loader_tag', function ($tag, $handle, $src) {

    $modules = [
        'vectobol-list',
        'vectobol-species',
        'vectobol-collaborators',
        'vectobol-occurrences'
    ];

    if (in_array($handle, $modules)) {
        return '<script type="module" src="' . esc_url($src) . '"></script>';
    }

    return $tag;

}, 10, 3);


/* =========================================================
   6. REST API (UNCHANGED)
========================================================= */
add_action('rest_api_init', function () {

    register_rest_route('vectobol/v1', '/taxa', [
        'methods' => 'GET',
        'permission_callback' => '__return_true',

        'callback' => function () {

            global $wpdb;

            $taxa_table = $wpdb->prefix . 'vb_taxa';
            $content_table = $wpdb->prefix . 'vb_species_content';

            $rows = $wpdb->get_results(

                "
                SELECT
                    t.taxon_key,
                    t.slug,

                    t.phylum,
                    t.class,
                    t.order_name,
                    t.family,
                    t.subfamily,
                    t.tribe,
                    t.genus,
                    t.subgenus,
                    t.species,

                    t.author,
                    t.year,
                    t.author_parentheses,

                    sc.id AS content_id,
                    sc.status_fr,
                    sc.status_en,
                    sc.status_es

                FROM $taxa_table AS t

                LEFT JOIN $content_table AS sc
                    ON t.id = sc.taxon_id

                WHERE t.is_active = 1

                ORDER BY
                    t.family ASC,
                    t.subfamily ASC,
                    t.genus ASC,
                    t.species ASC
                ",

                ARRAY_A

            );

            $taxa = [];

            foreach ($rows as $row) {

                $taxa[] = [

                    'key' =>
                        $row['taxon_key'],

                    'slug' =>
                        $row['slug'],

                    /*
                    * Une fiche existe réellement
                    * si une ligne existe dans vb_species_content.
                    */

                    'has_ecology' =>
                        !empty($row['content_id']),

                    /*
                    * Taxonomie
                    */

                    'phylum' =>
                        $row['phylum'] ?? '',

                    'class' =>
                        $row['class'] ?? '',

                    'order' =>
                        $row['order_name'] ?? '',

                    'family' =>
                        $row['family'] ?? '',

                    'subfamily' =>
                        $row['subfamily'] ?? '',

                    'tribe' =>
                        $row['tribe'] ?? '',

                    'genus' =>
                        $row['genus'] ?? '',

                    'subgenus' =>
                        $row['subgenus'] ?? '',

                    'species' =>
                        $row['species'] ?? '',

                    /*
                    * Autorité
                    */

                    'author' =>
                        $row['author'] ?? '',

                    'year' =>
                        $row['year'] ?? '',

                    'author_parentheses' =>
                        (bool) $row['author_parentheses'],

                    /*
                    * Statuts de la fiche
                    * (pour utilisation ultérieure)
                    */

                    'status_fr' =>
                        $row['status_fr'] ?? null,

                    'status_en' =>
                        $row['status_en'] ?? null,

                    'status_es' =>
                        $row['status_es'] ?? null

                ];

            }

            return rest_ensure_response($taxa);

        }
    ]);




    register_rest_route('vectobol/v1', '/species', [
        'methods' => 'GET',
        'permission_callback' => '__return_true',
        'callback' => function () {

            $file = WP_CONTENT_DIR . '/data/vectobol/production/taxo_structured.json';

            if (!file_exists($file)) {
                return new WP_Error('no_file', 'taxo_structured.json missing', ['status' => 404]);
            }

            return json_decode(file_get_contents($file), true);
        }
    ]);


    register_rest_route('vectobol/v1', '/ecology/(?P<species>[a-z0-9_-]+)', [
        'methods' => 'GET',
        'permission_callback' => '__return_true',
        'callback' => function ($request) {

            $species = sanitize_key($request['species']);
            $file = WP_CONTENT_DIR . "/data/vectobol/production/ecology/{$species}.json";

            if (!file_exists($file)) {
                return new WP_Error('not_found', 'Species not found', ['status' => 404]);
            }

            return json_decode(file_get_contents($file), true);
        }
    ]);


    /* =========================================================
        SPECIES DATA FROM SQL
        ========================================================= */

        /* Public species-sheet endpoint moved to the VECTOBOL plugin. */





});



/* =========================================================
   VECTOBOL STATS
========================================================= */
add_action('wp_enqueue_scripts', function () {

    wp_enqueue_script('jquery'); // script garanti existant

    wp_add_inline_script(
        'jquery',
        'window.vectobolStatsUrl = ' . json_encode(
            content_url('/data/vectobol/production/stats.json')
        ) . ';',
        'before'
    );

});



/* pur grader les ?genre-espece 
dans les adresse url des fiches especes pour apsser de fr-es-en */
add_filter('pll_the_language_link', function($url) {

    if (isset($_GET['species'])) {
        $url = add_query_arg('species', $_GET['species'], $url);
    }

    return $url;
});


/* =========================================================
   POUR SIDE BAR RECHERCHE D ESPECES
========================================================= */
/* =========================================================
   SIDEBAR + I18N
========================================================= */

add_action('wp_enqueue_scripts', function () {

  if (is_admin()) return;

  $i18n_js_path = get_stylesheet_directory() . '/js/i18n/labels.js';

  if (file_exists($i18n_js_path)) {
    wp_enqueue_script(
      'vectobol-i18n',
      get_stylesheet_directory_uri() . '/js/i18n/labels.js',
      [],
      filemtime($i18n_js_path),
      true
    );
  }


  wp_enqueue_script(
    'vectobol-sidebar-ui',
    get_stylesheet_directory_uri() . '/js/sidebar/sidebar-ui.js',
    ['vectobol-i18n'],
    filemtime(get_stylesheet_directory() . '/js/sidebar/sidebar-ui.js'),
    true
    );

    /* pour gerer les liens sur les pages dans sidebar: triatomes (id=9690) , carte interactive (id=7576) anopheles (id=11920)
     et le;flux rss */

    wp_localize_script(
    'vectobol-sidebar-ui',
    'VECTOBOL_LINKS',
    [
        'maps' => function_exists('pll_get_post')
            ? get_permalink(pll_get_post(7576))
            : get_permalink(7576),

        'anopheles' => function_exists('pll_get_post')
            ? get_permalink(pll_get_post(11920))
            : get_permalink(11920),

        'triatomes' => function_exists('pll_get_post')
            ? get_permalink(pll_get_post(9690))
            : get_permalink(9690),

        'rss' => get_feed_link(),
    ]
);


   
        wp_enqueue_script(
            'vectobol-sidebar-species',
            get_stylesheet_directory_uri() . '/js/sidebar/species-search.js',
            ['vectobol-i18n'],
            filemtime(get_stylesheet_directory() . '/js/sidebar/species-search.js'),
            true
        );




});


/* =========================================================
   POUR FENETRE MODALE NEWSLETTER + BREVO + SIDEBAR
========================================================= */

/* =========================================================
   NEWSLETTER MODALE
========================================================= */

add_action('wp_enqueue_scripts', function () {

    wp_enqueue_script(
        'vectobol-newsletter-modal',
        get_stylesheet_directory_uri() . '/js/sidebar/newsletter-modal.js',
        ['vectobol-i18n'],
        filemtime(get_stylesheet_directory() . '/js/sidebar/newsletter-modal.js'),
        true
    );

    
});

/* =========================================================
   MODAL HTML IN FOOTER
========================================================= */

add_action('wp_footer', function () {
    get_template_part('template-parts/newsletter-modal');
});

/* CONNECTION A BREVO AVEC CLE API */
/* ==================================== */

add_action('rest_api_init', function () {

    register_rest_route('newsletter/v1', '/subscribe', [
        'methods' => 'POST',
        'permission_callback' => '__return_true',
        'callback' => 'vb_newsletter_subscribe'
    ]);

});

function vb_newsletter_subscribe($request) {

    $params = $request->get_json_params();

    $email = isset($params['email'])
        ? sanitize_email($params['email'])
        : '';

    $lang = isset($params['lang'])
        ? strtolower(sanitize_text_field($params['lang']))
        : 'fr';

    // Les seules langues autorisées correspondent aux formulaires VECTOBOL.
    if (!in_array($lang, ['fr', 'en', 'es'], true)) {
        $lang = 'fr';
    }

    // Le consentement doit être explicitement transmis et valoir true.
    $consent = isset($params['consent']) && $params['consent'] === true;

    if (!$email || !is_email($email)) {
        return new WP_REST_Response([
            'status' => 'error',
            'code' => 'invalid'
        ], 400);
    }

    if (!$consent) {
        return new WP_REST_Response([
            'status' => 'error',
            'code' => 'consent_required'
        ], 400);
    }

    // Clé API conservée dans wp-config.php, jamais exposée au navigateur.
    $api_key = defined('BREVO_API_KEY') ? BREVO_API_KEY : '';

    if (empty($api_key)) {
        error_log('VECTOBOL newsletter: BREVO_API_KEY is not configured.');
        return new WP_REST_Response([
            'status' => 'error',
            'code' => 'configuration_error'
        ], 500);
    }

    // URL de retour après confirmation DOI.
    // Peut être surchargée dans wp-config.php avec BREVO_DOI_REDIRECT_URL.
    $redirect_url = defined('BREVO_DOI_REDIRECT_URL')
        ? BREVO_DOI_REDIRECT_URL
        : home_url('/');

    if (!wp_http_validate_url($redirect_url)) {
        error_log('VECTOBOL newsletter: invalid BREVO_DOI_REDIRECT_URL.');
        return new WP_REST_Response([
            'status' => 'error',
            'code' => 'configuration_error'
        ], 500);
    }

    $payload = [
        'email' => $email,
        'includeListIds' => [7],
        'templateId' => 4,
        'redirectionUrl' => $redirect_url,
        'attributes' => [
            'LANG' => $lang
        ]
    ];

    $response = wp_remote_post(
        'https://api.brevo.com/v3/contacts/doubleOptinConfirmation',
        [
            'timeout' => 15,
            'headers' => [
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
                'api-key' => $api_key
            ],
            'body' => wp_json_encode($payload)
        ]
    );

    if (is_wp_error($response)) {
        error_log('VECTOBOL newsletter: Brevo request failed: ' . $response->get_error_message());
        return new WP_REST_Response([
            'status' => 'error',
            'code' => 'brevo_fail'
        ], 502);
    }

    $code = (int) wp_remote_retrieve_response_code($response);

    // Brevo répond 201 pour un nouveau contact et 204 pour un contact mis à jour.
    if ($code === 201 || $code === 204) {
        return new WP_REST_Response([
            'status' => 'success',
            'code' => 'confirmation_pending'
        ], 200);
    }

    // Détails conservés uniquement dans le journal serveur, jamais renvoyés au public.
    $brevo_body = wp_remote_retrieve_body($response);
    error_log(
        'VECTOBOL newsletter: Brevo returned HTTP ' . $code .
        '; response: ' . substr(wp_strip_all_tags($brevo_body), 0, 1000)
    );

    return new WP_REST_Response([
        'status' => 'error',
        'code' => 'brevo_error'
    ], 502);
}

/* =========================================================
   HEADER STICKY
========================================================= */

add_action('wp_enqueue_scripts', function () {

    if (is_admin()) return;

    $js_path = get_stylesheet_directory() . '/js/header-sticky.js';

    if (file_exists($js_path)) {

        wp_enqueue_script(
            'vectobol-header-sticky',
            get_stylesheet_directory_uri() . '/js/header-sticky.js',
            [],
            filemtime($js_path),
            true
        );

    }

});


/* =========================================================
   COLLABORATORS TABLE
   Chargement JS sur la page "À propos" multilingue
========================================================= */

add_action('wp_enqueue_scripts', function () {

    if (!function_exists('pll_get_post')) {
        return;
    }


    $current_id = get_queried_object_id();


    // Vérifie si la page courante appartient au groupe de traduction "À propos"
    $translations = [];

    foreach (['fr', 'es', 'en'] as $lang) {

        $translated_id = pll_get_post($current_id, $lang);

        if ($translated_id) {
            $translations[] = $translated_id;
        }

    }


    if (!in_array($current_id, $translations, true)) {
        return;
    }


    
    wp_enqueue_style(
            'vectobol-collaborators',
            get_stylesheet_directory_uri() . '/css/collaborators.css',
            ['vectobol-child-style'],
            filemtime(
                get_stylesheet_directory() . '/css/collaborators.css'
            )
        );



    $js_path = get_stylesheet_directory() . '/js/collaborators/index.js';


    wp_enqueue_script(
        'vectobol-collaborators',
        get_stylesheet_directory_uri() . '/js/collaborators/index.js',
        ['vectobol-i18n'],
        file_exists($js_path) ? filemtime($js_path) : null,
        true
    );


});
