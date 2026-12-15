<?php
/**
 * Klantfeedback "Informatiepunten openklappen zoals subpagina's": een klik
 * op een puntje op de kaart opent de inhoud nu in hetzelfde overlay-kader
 * als de subpagina's (zelfde transparantie/leesbaarheid), i.p.v. een hele
 * nieuwe pagina te laden. De uitgebreide haltepagina (single-infopunt.php,
 * het ontwerp van Mitchell, met fotocarousel en lijnnavigatie) blijft
 * gewoon bestaan: wie de link direct bezoekt of deelt komt daar terecht.
 *
 * Werking: zelfde patroon als dvr_subpagina_fragment() in de plugin
 * "dvr-subpaginas" — een REST-route geeft titel + kant-en-klare HTML terug;
 * subpagina-overlay.js (thema) herkent de link naar een informatiepunt en
 * haalt 'm via deze route op i.p.v. de pagina te verlaten.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function dvr_infopunt_fragment( $infopunt_id ) {
    $infopunt = get_post( $infopunt_id );
    if ( ! $infopunt || 'infopunt' !== $infopunt->post_type || 'publish' !== $infopunt->post_status ) {
        return array(
            'title' => '',
            'html'  => '',
        );
    }

    $beschrijving = get_post_meta( $infopunt_id, 'beschrijving', true );
    $subthema     = get_post_meta( $infopunt_id, 'subthema', true );
    $social       = get_post_meta( $infopunt_id, 'social_link', true );
    $foto_id      = get_post_meta( $infopunt_id, 'foto', true );
    $foto_url     = $foto_id ? droomvrouwroute_afbeelding_url( wp_get_attachment_image_url( $foto_id, 'large' ) ) : '';
    $volle_url    = $foto_id ? droomvrouwroute_afbeelding_url( wp_get_attachment_url( $foto_id ) ) : '';

    // Zelfde lijn-context als op de volledige haltepagina (single-infopunt.php):
    // lijnnaam, "Halte X van Y", en de bolletjes/driehoekjes-strip van de
    // vorige/huidige/volgende halte — klantfeedback: vormgeving van de
    // haltes blijft hetzelfde, alleen nu in het doorzichtige overlay-kader
    // i.p.v. een eigen, dekkende pagina.
    $lijn      = null;
    $haltes    = array();
    $index     = false;
    $kleur     = '#a13d2b';
    $vorige    = null;
    $volgende  = null;
    $venster   = array();
    if ( function_exists( 'droomvrouwroute_halte_lijn' ) ) {
        $resultaat = droomvrouwroute_halte_lijn( $infopunt_id );
        $lijn      = $resultaat['laag'];
        $haltes    = $resultaat['haltes'];
        $ids       = array_map( 'intval', wp_list_pluck( $haltes, 'ID' ) );
        $index     = array_search( (int) $infopunt_id, $ids, true );
        if ( function_exists( 'droomvrouwroute_lijn_kleur' ) ) {
            $kleur = droomvrouwroute_lijn_kleur( $lijn );
        }
        if ( false !== $index ) {
            $vorige   = $haltes[ $index - 1 ] ?? null;
            $volgende = $haltes[ $index + 1 ] ?? null;
            $start    = max( 0, min( $index - 1, count( $haltes ) - 3 ) );
            $venster  = array_slice( $haltes, $start, 3, true );
        }
    }

    ob_start();
    ?>
    <?php if ( $lijn && false !== $index ) : ?>
        <div class="dvr-infopunt-lijnkop" style="--dvr-lijn-kleur: <?php echo esc_attr( $kleur ); ?>">
            <div class="dvr-infopunt-lijnkop-rij">
                <p class="dvr-infopunt-lijnnaam"><?php echo esc_html( $lijn->name ); ?></p>
                <p class="dvr-infopunt-lijnaantal"><?php printf( '%d haltes', count( $haltes ) ); ?></p>
            </div>
            <?php if ( count( $venster ) > 1 && function_exists( 'droomvrouwroute_halte_marker' ) ) : ?>
                <ol class="dvr-infopunt-navstrip" style="--line: <?php echo esc_attr( $kleur ); ?>">
                    <?php foreach ( $venster as $nr => $halte ) :
                        $actief = (int) $halte->ID === (int) $infopunt_id;
                        ?>
                        <li>
                            <a href="<?php echo esc_url( get_permalink( $halte ) ); ?>" aria-current="<?php echo $actief ? 'true' : 'false'; ?>">
                                <?php echo droomvrouwroute_halte_marker( $nr + 1, $actief, 'dvr-infopunt-marker', get_post_meta( $halte->ID, 'station_type', true ) ); ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ( $foto_url ) : ?>
        <a href="<?php echo esc_url( $volle_url ? $volle_url : $foto_url ); ?>" class="dvr-galerij-link dvr-infopunt-foto">
            <img src="<?php echo esc_url( $foto_url ); ?>" alt="<?php echo esc_attr( get_the_title( $infopunt_id ) ); ?>" loading="lazy">
        </a>
    <?php endif; ?>

    <?php if ( $subthema ) : ?>
        <p class="dvr-infopunt-subthema"><?php echo esc_html( $subthema ); ?></p>
    <?php endif; ?>

    <?php if ( $beschrijving ) : ?>
        <div class="dvr-subpagina-tekst"><?php echo wp_kses_post( wpautop( $beschrijving ) ); ?></div>
    <?php endif; ?>

    <?php if ( $social ) : ?>
        <p class="dvr-subpagina-cta"><a href="<?php echo esc_url( $social ); ?>" target="_blank" rel="noopener">Bekijk op Instagram/Facebook</a></p>
    <?php endif; ?>

    <?php if ( $vorige || $volgende ) : ?>
        <nav class="dvr-infopunt-navigatie">
            <?php if ( $vorige ) : ?>
                <a href="<?php echo esc_url( get_permalink( $vorige ) ); ?>">&larr; <?php echo esc_html( get_the_title( $vorige ) ); ?></a>
            <?php endif; ?>
            <?php if ( $volgende ) : ?>
                <a href="<?php echo esc_url( get_permalink( $volgende ) ); ?>"><?php echo esc_html( get_the_title( $volgende ) ); ?> &rarr;</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
    <?php
    $html = ob_get_clean();

    return array(
        'title' => get_the_title( $infopunt_id ),
        'html'  => $html,
    );
}

/**
 * REST-route: /wp-json/dvr/v1/infopunt/<id>
 */
function dvr_infopunt_rest_route() {
    register_rest_route( 'dvr/v1', '/infopunt/(?P<id>\d+)', array(
        'methods'             => 'GET',
        'callback'            => 'dvr_infopunt_rest_fragment',
        'permission_callback' => '__return_true',
        'args'                => array(
            'id' => array(
                'required'          => true,
                'validate_callback' => function ( $param ) {
                    return is_numeric( $param );
                },
            ),
        ),
    ) );
}
add_action( 'rest_api_init', 'dvr_infopunt_rest_route' );

function dvr_infopunt_rest_fragment( WP_REST_Request $request ) {
    $id       = (int) $request->get_param( 'id' );
    $infopunt = get_post( $id );
    if ( ! $infopunt || 'infopunt' !== $infopunt->post_type || 'publish' !== $infopunt->post_status ) {
        return new WP_Error( 'dvr_niet_gevonden', 'Informatiepunt niet gevonden.', array( 'status' => 404 ) );
    }

    $fragment = dvr_infopunt_fragment( $id );

    return rest_ensure_response( array(
        'id'    => $id,
        'title' => $fragment['title'],
        'html'  => $fragment['html'],
        'url'   => get_permalink( $id ),
    ) );
}

/**
 * Alle gepubliceerde informatiepunten als {id, url}, voor subpagina-overlay.js
 * (zie dvrOverlayData.infopunten, gezet in droomvrouwroute_render_kaart_pagina()).
 */
function droomvrouwroute_infopunt_overlay_lijst() {
    $ids = get_posts( array(
        'post_type'      => 'infopunt',
        'posts_per_page' => -1,
        'fields'         => 'ids',
    ) );

    $items = array();
    foreach ( $ids as $id ) {
        $items[] = array(
            'id'  => $id,
            'url' => get_permalink( $id ),
        );
    }
    return $items;
}
