<?php
/**
 * Functies voor het Droomvrouwroute-thema.
 *
 * De interactieve kaart zelf (infopunt/laag/velden/shortcode) zit in de
 * plugin "droomvrouwroute-kaart" — dit thema is alleen verantwoordelijk
 * voor de vormgeving eromheen (header, footer, kleuren, lettertype).
 */

/**
 * Thema-basisinstellingen: hoofdmenu-locatie en featured images.
 */
function droomvrouwroute_setup() {
    register_nav_menus( array(
        'hoofdmenu' => __( 'Hoofdmenu', 'droomvrouwroute' ),
    ) );
    add_theme_support( 'post-thumbnails' );
    add_theme_support( 'title-tag' );
}
add_action( 'after_setup_theme', 'droomvrouwroute_setup' );

/**
 * Vervangt de sitenaam in de document-title door "De Droomvrouwroute",
 * los van de gedeelde WordPress-siteinstelling (die nog "Wereld Records"
 * heet van een andere opdracht op dezelfde installatie).
 */
function droomvrouwroute_document_title_parts( $title ) {
    if ( is_front_page() ) {
        // Op de voorpagina zet WP de sitenaam in 'title' (i.p.v. 'site').
        $title['title'] = 'De Droomvrouwroute';
        unset( $title['site'] );
    } else {
        $title['site'] = 'De Droomvrouwroute';
    }
    return $title;
}
add_filter( 'document_title_parts', 'droomvrouwroute_document_title_parts' );

/**
 * Verbergt de WP-adminbalk op de voorkant: die toont altijd de gedeelde
 * sitenaam ("Wereld Records") en past niet bij het schermvullende ontwerp.
 */
add_filter( 'show_admin_bar', '__return_false' );

/**
 * Laadt de algemene thema-stylesheet.
 */
function droomvrouwroute_enqueue_assets() {
    wp_enqueue_style( 'droomvrouwroute-style', get_stylesheet_uri(), array(), '1.0' );
}
add_action( 'wp_enqueue_scripts', 'droomvrouwroute_enqueue_assets' );

/**
 * Rendert de kaart (altijd dezelfde, echte, interactieve kaart — nooit een
 * kopie) als basis van de pagina, met daarboven een overlay-kader. Op de
 * voorpagina is dat kader leeg/verborgen; op een subpagina-URL (direct
 * bezocht, of zonder JS) staat het al open met de inhoud van die pagina.
 * JS (subpagina-overlay.js) neemt het daarna over: klikken op een
 * menu-item haalt de volgende subpagina via de REST API op zonder dat de
 * kaart ooit opnieuw geladen wordt.
 */
function droomvrouwroute_render_kaart_pagina( $open_pagina_id = 0 ) {
    if ( function_exists( 'droomvrouwroute_kaart_assets' ) ) {
        droomvrouwroute_kaart_assets();
    }

    wp_enqueue_style( 'dvr-overlay', get_template_directory_uri() . '/assets/css/subpagina-overlay.css', array( 'droomvrouwroute-style', 'dvr-kaart' ), filemtime( get_template_directory() . '/assets/css/subpagina-overlay.css' ) );

    // Titel en menu op de kaart in de vormgeving van Mitchell, met per lijn
    // de kleur uit het CMS voor het bolletje bij "De lijnen".
    $kaart_menu_pad = get_template_directory() . '/assets/css/kaart-menu.css';
    wp_enqueue_style( 'dvr-kaart-menu', get_template_directory_uri() . '/assets/css/kaart-menu.css', array( 'dvr-kaart', 'dvr-overlay' ), filemtime( $kaart_menu_pad ) );
    $lijn_kleuren = '';
    $kaart_lagen  = get_terms( array( 'taxonomy' => 'laag', 'hide_empty' => false ) );
    if ( ! is_wp_error( $kaart_lagen ) ) {
        foreach ( $kaart_lagen as $kaart_laag ) {
            $kleur = droomvrouwroute_lijn_kleur( $kaart_laag );
            $lijn_kleuren .= sprintf(
                '.laag-toggle[data-laag="%1$s"],.dvr-paneel-lijnen label:has(.laag-toggle[data-laag="%1$s"]){--dot:%2$s}',
                esc_attr( $kaart_laag->slug ),
                $kleur
            );
            // Klantfeedback "Kleurverandering bij de puntjes": de puntjes op de
            // kaart krijgen de kleur van hun eigen lijn i.p.v. allemaal
            // dezelfde rode kleur (zie plattegrond.css, --dvr-punt-kleur).
            $lijn_kleuren .= sprintf(
                '.infopunt-marker[data-laag~="%1$s"],.infopunt-link[data-laag~="%1$s"]{--dvr-punt-kleur:%2$s}',
                esc_attr( $kaart_laag->slug ),
                $kleur
            );
        }
    }
    if ( $lijn_kleuren ) {
        wp_add_inline_style( 'dvr-kaart-menu', $lijn_kleuren );
    }

    // Plaatsnaam bij hoveren de kant op laten gaan waar geen kaart is.
    $tooltip_pad = get_template_directory() . '/assets/js/kaart-tooltip.js';
    wp_enqueue_script( 'dvr-kaart-tooltip', get_template_directory_uri() . '/assets/js/kaart-tooltip.js', array( 'dvr-kaart' ), filemtime( $tooltip_pad ), true );

    // Kaart op slot als een subpagina open staat + hamburgermenu op mobiel.
    $interactie_pad = get_template_directory() . '/assets/js/kaart-interactie.js';
    wp_enqueue_script( 'dvr-kaart-interactie', get_template_directory_uri() . '/assets/js/kaart-interactie.js', array( 'dvr-kaart', 'dvr-overlay' ), filemtime( $interactie_pad ), true );
    wp_enqueue_script( 'dvr-overlay', get_template_directory_uri() . '/assets/js/subpagina-overlay.js', array(), '1.0', true );

    if ( function_exists( 'droomvrouwroute_idee_assets' ) ) {
        droomvrouwroute_idee_assets();
    }

    // Instagram's embed.js alleen laden als er echt een video-URL is
    // ingesteld — anders onnodige laadtijd voor niets (zie checklist
    // "Laadtijd checken" op de Instagram-kaart in Trello). De officiële
    // embed is zelf al lazy en start nooit met geluid aan.
    if ( trim( (string) get_option( 'options_instagram_video_url' ) ) ) {
        wp_enqueue_script( 'dvr-instagram-embed', 'https://www.instagram.com/embed.js', array(), null, true );
    }

    $menu       = function_exists( 'droomvrouwroute_subpagina_menu' ) ? droomvrouwroute_subpagina_menu() : array();
    $infopunten = function_exists( 'droomvrouwroute_infopunt_overlay_lijst' ) ? droomvrouwroute_infopunt_overlay_lijst() : array();
    wp_localize_script( 'dvr-overlay', 'dvrOverlayData', array(
        'restBase'         => esc_url_raw( rest_url( 'dvr/v1/subpagina/' ) ),
        'restBaseInfopunt' => esc_url_raw( rest_url( 'dvr/v1/infopunt/' ) ),
        'homeUrl'          => esc_url_raw( home_url( '/' ) ),
        'homeTitel'        => 'De Droomvrouwroute',
        'menu'             => $menu,
        'infopunten'       => $infopunten,
    ) );

    $fragment = null;
    if ( $open_pagina_id && function_exists( 'dvr_subpagina_fragment' ) ) {
        $fragment = dvr_subpagina_fragment( $open_pagina_id );
    }
    ?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class( $fragment ? 'dvr-overlay-open' : '' ); ?>>

<?php echo function_exists( 'droomvrouwroute_kaart_shortcode' ) ? droomvrouwroute_kaart_shortcode() : ''; ?>

<div id="dvr-overlay" class="dvr-overlay<?php echo $fragment ? ' is-open' : ''; ?>">
    <div class="dvr-overlay-paneel" role="dialog" aria-modal="true">
        <button type="button" class="dvr-overlay-sluiten" data-dvr-overlay-sluiten aria-label="Sluiten">&times;</button>
        <div class="dvr-overlay-inhoud" id="dvr-overlay-inhoud"><?php if ( $fragment ) : ?><h1><?php echo esc_html( $fragment['title'] ); ?></h1><?php echo $fragment['html']; ?><?php endif; ?></div>
    </div>
</div>

<?php wp_footer(); ?>
</body>
</html>
    <?php
}

/**
 * Haltepagina (single-infopunt.php) in de vormgeving van Mitchell: op die
 * pagina het Tailwind-stylesheet uit de projecten-merge (assets/dist/main.css,
 * bouwen met `npm run build`) plus menu.js en carousel.js, in plaats van de
 * algemene thema-stylesheet. assets/css/halte.css zet het menu in het
 * lettertype van de kaart.
 */
function droomvrouwroute_halte_assets() {
    if ( ! is_singular( 'infopunt' ) ) {
        return;
    }
    $dir = get_template_directory();
    $uri = get_template_directory_uri();

    wp_dequeue_style( 'droomvrouwroute-style' );
    wp_enqueue_style( 'droomvrouw', "$uri/assets/dist/main.css", array(), filemtime( "$dir/assets/dist/main.css" ) );
    wp_enqueue_style( 'dvr-halte', "$uri/assets/css/halte.css", array( 'droomvrouw' ), filemtime( "$dir/assets/css/halte.css" ) );

    if ( function_exists( 'wp_enqueue_script_module' ) ) {
        wp_enqueue_script_module( 'droomvrouw-menu', "$uri/assets/js/menu.js", array(), filemtime( "$dir/assets/js/menu.js" ) );
        wp_enqueue_script_module( 'droomvrouw-carousel', "$uri/assets/js/carousel.js", array(), filemtime( "$dir/assets/js/carousel.js" ) );
    }
}
add_action( 'wp_enqueue_scripts', 'droomvrouwroute_halte_assets', 20 );

/**
 * Zet de klasse "js" op <html> op de haltepagina, zodat de js:-varianten uit
 * Mitchells stylesheet (o.a. de hamburgerknop op mobiel) werken.
 */
function droomvrouwroute_halte_js_klasse() {
    if ( is_singular( 'infopunt' ) ) {
        echo "<script>document.documentElement.classList.add('js')</script>\n";
    }
}
add_action( 'wp_head', 'droomvrouwroute_halte_js_klasse', 0 );

/**
 * Genummerd halte-bolletje, zoals dv_marker() uit de projecten-merge.
 * Bolletje = vast droomstation, driehoekje = nieuw station (veld
 * "type_station" op het informatiepunt) — zelfde onderscheid als de
 * puntjes/legenda op de kaart (plattegrond.css).
 */
function droomvrouwroute_halte_marker( $nummer, $actief = false, $klasse = 'size-12', $type_station = 'vast' ) {
    $is_nieuw = 'nieuw' === $type_station;
    $klassen  = 'dv-marker dv-marker--' . ( $is_nieuw ? 'triangle' : 'circle' ) . ' relative inline-grid shrink-0 place-items-center ' . $klasse . ( $actief ? ' is-active' : '' );
    $fill     = 'fill="var(--marker-fill, #f4ecc8)"';
    $stroke   = 'stroke="var(--marker-stroke, var(--line, #2f6e95))" stroke-width="4" stroke-linejoin="round"';
    $tekst    = sprintf( '<text x="24" y="%d" text-anchor="middle" dominant-baseline="central" font-family="Verdana, sans-serif" font-weight="700" font-size="15" fill="var(--marker-ink, #050333)">%d</text>', $is_nieuw ? 30 : 24, (int) $nummer );
    $vorm     = $is_nieuw
        ? sprintf( '<path d="M24 4 L45 42 H3 Z" %s %s/>', $fill, $stroke )
        : sprintf( '<circle cx="24" cy="24" r="22" %s %s/>', $fill, $stroke );
    $svg      = sprintf( '<svg viewBox="0 0 48 48" class="size-full overflow-visible" focusable="false">%s%s</svg>', $vorm, $tekst );
    return sprintf( '<span class="%s" aria-hidden="true">%s</span>', esc_attr( $klassen ), $svg );
}

/**
 * Lichte lijnkleur? Dan krijgt de lijn een schaduw (is-light-line), zoals
 * dv_is_light_color() uit de projecten-merge.
 */
function droomvrouwroute_is_lichte_kleur( $hex ) {
    $hex = ltrim( (string) $hex, '#' );
    if ( 3 === strlen( $hex ) ) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    if ( 6 !== strlen( $hex ) || ! ctype_xdigit( $hex ) ) {
        return false;
    }
    list( $r, $g, $b ) = array_map( 'hexdec', str_split( $hex, 2 ) );
    return ( 0.2126 * $r + 0.7152 * $g + 0.0722 * $b ) / 255 > 0.8;
}

/**
 * Kleur van een lijn (laag) uit het CMS. Is die kleur grijs/kleurloos (zoals
 * bij de Basisroute), dan de rode kleur van de puntjes op de kaart, zodat er
 * in het menu en op de haltepagina altijd echt kleur te zien is.
 */
function droomvrouwroute_lijn_kleur( $laag ) {
    $kleur = $laag ? sanitize_hex_color( (string) get_term_meta( $laag->term_id, 'kleur', true ) ) : '';
    if ( ! $kleur ) {
        return '#a13d2b';
    }
    $hex = ltrim( $kleur, '#' );
    if ( 3 === strlen( $hex ) ) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    $rgb = array_map( 'hexdec', str_split( $hex, 2 ) );
    if ( ( max( $rgb ) - min( $rgb ) ) / 255 < 0.15 ) {
        return '#a13d2b';
    }
    return $kleur;
}

/**
 * De lijn (laag) waar een halte bij hoort, plus alle haltes op die lijn in
 * dezelfde volgorde als op de kaart (op titel). De basisroute gaat voor,
 * omdat alleen haltes op de basisroute als puntje op de kaart staan.
 *
 * @return array{laag: WP_Term|null, haltes: WP_Post[]}
 */
function droomvrouwroute_halte_lijn( $post_id ) {
    $lagen = wp_get_post_terms( $post_id, 'laag' );
    if ( is_wp_error( $lagen ) || empty( $lagen ) ) {
        return array( 'laag' => null, 'haltes' => array( get_post( $post_id ) ) );
    }

    $laag = $lagen[0];
    foreach ( $lagen as $kandidaat ) {
        if ( 'basisroute' === $kandidaat->slug ) {
            $laag = $kandidaat;
            break;
        }
    }

    $haltes = get_posts( array(
        'post_type'      => 'infopunt',
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
        'tax_query'      => array(
            array(
                'taxonomy' => 'laag',
                'field'    => 'term_id',
                'terms'    => $laag->term_id,
            ),
        ),
    ) );

    return array( 'laag' => $laag, 'haltes' => $haltes ? $haltes : array( get_post( $post_id ) ) );
}

/**
 * Afbeeldingen van een halte: de foto uit het infopunt-veld en de
 * uitgelichte afbeelding (als die anders is). Geeft attachment-ID's of URL's.
 */
function droomvrouwroute_halte_afbeeldingen( $post_id ) {
    $afbeeldingen = array();
    $foto = get_post_meta( $post_id, 'foto', true );
    if ( $foto ) {
        $afbeeldingen[] = $foto;
    }
    $uitgelicht = get_post_thumbnail_id( $post_id );
    if ( $uitgelicht && (string) $uitgelicht !== (string) $foto ) {
        $afbeeldingen[] = $uitgelicht;
    }
    return $afbeeldingen;
}
