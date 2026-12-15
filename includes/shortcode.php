<?php
/**
 * Shortcode [droomvrouwroute_kaart]: de volledige interactieve plattegrond.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function droomvrouwroute_kaart_assets() {
    // Versie = tijdstip van de laatste wijziging, zodat browsers na een
    // aanpassing meteen de nieuwe CSS/JS ophalen.
    $map = plugin_dir_path( dirname( __FILE__ ) );
    wp_enqueue_style( 'dvr-kaart', DVR_KAART_URL . 'assets/css/plattegrond.css', array(), filemtime( $map . 'assets/css/plattegrond.css' ) );
    wp_enqueue_script( 'dvr-kaart', DVR_KAART_URL . 'assets/js/plattegrond.js', array(), filemtime( $map . 'assets/js/plattegrond.js' ), true );
}

/**
 * Subpagina's uit het menu naast "De lijnen". Titels volgen het ontwerp;
 * pagina's die (nog) niet bestaan worden overgeslagen.
 */
function droomvrouwroute_subpagina_menu() {
    $subpagina = array(
        'de-droomvrouw'         => 'De Droomvrouw',
        'zelf-de-route-volgen'  => 'Zelf de route volgen',
        'creatieve-begeleiding' => 'Creatieve begeleiding',
        'kunst'                 => 'Kunst',
        'projecten'             => 'Projecten',
        'contact'               => 'Contact',
        'nieuwtjes'             => 'Nieuwtjes',
    );

    $items = array();
    foreach ( $subpagina as $slug => $titel ) {
        if ( 'zelf-de-route-volgen' === $slug ) {
            $items[] = array( 'slug' => $slug, 'titel' => $titel, 'url' => home_url( '/' ) );
            continue;
        }
        $pagina = get_page_by_path( $slug, OBJECT, 'page' );
        if ( ! $pagina || 'publish' !== $pagina->post_status ) {
            continue;
        }
        $items[] = array( 'slug' => $slug, 'titel' => $titel, 'url' => get_permalink( $pagina ) );
    }
    return $items;
}

function droomvrouwroute_kaart_shortcode() {
    droomvrouwroute_kaart_assets();

    $basis_kaart_id  = get_option( 'options_basis_kaart' );
    $basis_kaart_url = droomvrouwroute_afbeelding_url( $basis_kaart_id );

    $kaart_breedte = 1056;
    $kaart_hoogte  = 790;
    if ( $basis_kaart_id && is_numeric( $basis_kaart_id ) ) {
        $afmetingen = wp_get_attachment_image_src( $basis_kaart_id, 'full' );
        if ( $afmetingen ) {
            $kaart_breedte = $afmetingen[1];
            $kaart_hoogte  = $afmetingen[2];
        }
    }

    $lagen = get_terms( array(
        'taxonomy'   => 'laag',
        'hide_empty' => false,
        'meta_key'   => 'volgorde',
        'orderby'    => 'meta_value_num',
        'order'      => 'ASC',
    ) );
    if ( is_wp_error( $lagen ) ) {
        $lagen = array();
    }

    $infopunten = new WP_Query( array(
        'post_type'      => 'infopunt',
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
    ) );

    $subpagina_per_titel = array();
    foreach ( droomvrouwroute_subpagina_menu() as $subpagina_item ) {
        $subpagina_per_titel[ mb_strtolower( $subpagina_item['titel'] ) ] = $subpagina_item['url'];
    }

    // Klantfeedback "Woorden op de lijnen doorverwijzen naar dezelfde soort":
    // een woord op een lijn dat geen eigen subpagina heeft (bv. "EDUCATIE")
    // verwijst naar de eerste halte op de basisroute met hetzelfde subthema,
    // zodat je bij dat woord altijd bij een halte van "dezelfde soort" komt.
    $subthema_per_titel = array();
    $route_haltes_ids   = get_posts( array(
        'post_type'      => 'infopunt',
        'posts_per_page' => -1,
        'fields'         => 'ids',
        'tax_query'      => array(
            array(
                'taxonomy' => 'laag',
                'field'    => 'slug',
                'terms'    => 'basisroute',
            ),
        ),
    ) );
    foreach ( $route_haltes_ids as $route_halte_id ) {
        $subthema = trim( (string) get_post_meta( $route_halte_id, 'subthema', true ) );
        if ( '' === $subthema ) {
            continue;
        }
        $subthema_sleutel = mb_strtolower( $subthema );
        if ( ! isset( $subthema_per_titel[ $subthema_sleutel ] ) ) {
            $subthema_per_titel[ $subthema_sleutel ] = get_permalink( $route_halte_id );
        }
    }

    ob_start();
    ?>
    <div class="dvr-kaart-wrap">

        <img class="dvr-achtergrond-vlek" src="<?php echo esc_url( DVR_KAART_URL . 'assets/img/achtergrond-schoon.png' ); ?>" alt="" aria-hidden="true">

        <div class="dvr-titel" aria-hidden="true">
            <span>De</span>
            <span>Droom</span>
            <span>vrouw</span>
            <span>route</span>
        </div>

        <img class="dvr-ondertitel" src="<?php echo esc_url( DVR_KAART_URL . 'assets/img/ondertitel.png' ); ?>" alt="Maak nu je droom waar">

        <div class="dvr-zoek">
            <input type="search" id="dvr-zoekveld" placeholder="Zoek een plek…" autocomplete="off">
            <div class="dvr-zoek-resultaten" id="dvr-zoek-resultaten" hidden></div>
        </div>

        <div class="dvr-paneel-groep">
            <?php if ( ! empty( $lagen ) ) : ?>
            <details class="dvr-paneel dvr-paneel-lijnen" open>
                <summary>De lijnen</summary>
                <ul>
                    <?php foreach ( $lagen as $index => $laag ) : ?>
                        <li>
                            <label>
                                <input
                                    type="checkbox"
                                    class="laag-toggle"
                                    data-laag="<?php echo esc_attr( $laag->slug ); ?>"
                                    <?php checked( 0 === $index ); ?>
                                >
                                <?php echo esc_html( $laag->name ); ?>
                            </label>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </details>
            <?php endif; ?>

            <details class="dvr-paneel dvr-paneel-menu" open>
                <summary>Menu</summary>
                <ul>
                    <?php foreach ( droomvrouwroute_subpagina_menu() as $subpagina ) : ?>
                        <li><a href="<?php echo esc_url( $subpagina['url'] ); ?>"><?php echo esc_html( $subpagina['titel'] ); ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </details>
        </div>

        <div
            class="dvr-kaart-venster"
            id="dvr-kaart-venster"
            style="--dvr-kaart-w: <?php echo esc_attr( $kaart_breedte ); ?>; --dvr-kaart-h: <?php echo esc_attr( $kaart_hoogte ); ?>;"
        >
            <div class="dvr-kaart-schaal" id="dvr-kaart-schaal">

                <?php if ( $basis_kaart_url ) : ?>
                    <img class="basis-kaart" src="<?php echo esc_url( $basis_kaart_url ); ?>" alt="Plattegrond van De Droomvrouwroute">
                <?php endif; ?>

                <?php foreach ( $lagen as $index => $laag ) :
                    $overlay_url = droomvrouwroute_afbeelding_url( get_term_meta( $laag->term_id, 'lijn_overlay', true ) );
                    if ( ! $overlay_url ) {
                        continue;
                    }
                    // Klantfeedback "kleuren van de lijnen moeten aanpasbaar zijn":
                    // de afbeelding bevat alleen de lijnvorm (transparante
                    // achtergrond); als CSS-mask met background-color i.p.v.
                    // een <img> komt de kleur nu echt uit het "Kleur"-veld
                    // hiernaast, zonder dat de afbeelding opnieuw getekend
                    // hoeft te worden.
                    $lijn_kleur = sanitize_hex_color( (string) get_term_meta( $laag->term_id, 'kleur', true ) );
                    if ( ! $lijn_kleur ) {
                        $lijn_kleur = '#2f6e95';
                    }
                    ?>
                    <div
                        class="laag-overlay <?php echo 0 === $index ? 'is-actief' : ''; ?>"
                        data-laag="<?php echo esc_attr( $laag->slug ); ?>"
                        style="--dvr-lijn-kleur: <?php echo esc_attr( $lijn_kleur ); ?>; -webkit-mask-image: url('<?php echo esc_url( $overlay_url ); ?>'); mask-image: url('<?php echo esc_url( $overlay_url ); ?>');"
                        role="img"
                        aria-label="Route-lijn: <?php echo esc_attr( $laag->name ); ?>"
                    ></div>
                <?php endforeach; ?>

                <?php if ( $infopunten->have_posts() ) : while ( $infopunten->have_posts() ) : $infopunten->the_post();
                    $id            = get_the_ID();
                    $x             = get_post_meta( $id, 'positie_x', true );
                    $y             = get_post_meta( $id, 'positie_y', true );
                    $x             = ( '' === $x ) ? 50 : $x;
                    $y             = ( '' === $y ) ? 50 : $y;
                    $punt_lagen    = wp_get_post_terms( $id, 'laag', array( 'fields' => 'slugs' ) );
                    $eerste_laag   = ! empty( $lagen ) ? $lagen[0]->slug : '';
                    $is_actief     = in_array( $eerste_laag, $punt_lagen, true );
                    $is_basisroute = in_array( 'basisroute', $punt_lagen, true );
                    $is_nieuw      = 'nieuw' === get_post_meta( $id, 'station_type', true );

                    if ( ! $is_basisroute ) :
                        // Tekst van een lijn (groen/rood/blauw) staat al in de
                        // lijn-afbeelding zelf getekend — daar hoort geen los
                        // infopuntje bij. Komt de titel overeen met een
                        // subpagina (bv. "PROJECTEN"), dan wordt het een
                        // onzichtbare link daarnaartoe.
                        $lijn_titel_sleutel = mb_strtolower( trim( get_the_title() ) );
                        $subpagina_url      = isset( $subpagina_per_titel[ $lijn_titel_sleutel ] )
                            ? $subpagina_per_titel[ $lijn_titel_sleutel ]
                            : '';
                        if ( ! $subpagina_url && isset( $subthema_per_titel[ $lijn_titel_sleutel ] ) ) {
                            $subpagina_url = $subthema_per_titel[ $lijn_titel_sleutel ];
                        }
                        if ( $subpagina_url ) :
                            ?>
                            <a
                                href="<?php echo esc_url( $subpagina_url ); ?>"
                                class="infopunt-link <?php echo $is_actief ? 'is-actief' : ''; ?>"
                                data-laag="<?php echo esc_attr( implode( ' ', $punt_lagen ) ); ?>"
                                style="left: <?php echo esc_attr( $x ); ?>%; top: <?php echo esc_attr( $y ); ?>%;"
                                aria-label="<?php the_title_attribute(); ?>"
                            ></a>
                            <?php
                        endif;
                        continue;
                    endif;
                    ?>
                    <a
                        href="<?php echo esc_url( get_permalink( $id ) ); ?>"
                        class="infopunt-marker<?php echo $is_actief ? ' is-actief' : ''; ?><?php echo $is_nieuw ? ' is-nieuw' : ''; ?>"
                        data-laag="<?php echo esc_attr( implode( ' ', $punt_lagen ) ); ?>"
                        style="left: <?php echo esc_attr( $x ); ?>%; top: <?php echo esc_attr( $y ); ?>%;"
                        aria-label="<?php the_title_attribute(); ?>"
                    ></a>
                <?php endwhile; wp_reset_postdata(); endif; ?>

            </div>
        </div>

        <div id="dvr-tooltip" class="dvr-tooltip" hidden></div>

        <?php
        // Legenda: op brede schermen in de open ruimte links, op smalle
        // schermen achter een icoontje rechtsonder.
        $legenda = '<ul class="dvr-legenda-lijst">'
            . '<li><span class="dvr-legenda-symbool dvr-legenda-symbool--vast" aria-hidden="true"></span>Vast station</li>'
            . '<li><span class="dvr-legenda-symbool dvr-legenda-symbool--nieuw" aria-hidden="true"></span>Nieuw station</li>'
            . '</ul>';
        ?>
        <aside class="dvr-legenda" aria-labelledby="dvr-legenda-titel">
            <p class="dvr-legenda-titel" id="dvr-legenda-titel">Legenda</p>
            <?php echo $legenda; // phpcs:ignore -- vaste HTML hierboven ?>
        </aside>

        <details class="dvr-legenda-knop">
            <summary aria-label="Legenda">
                <svg viewBox="0 0 32 32" aria-hidden="true" focusable="false"><circle cx="9" cy="10" r="4" fill="currentColor"/><path d="M9 19.5l4.5 7.5h-9z" fill="currentColor"/><path d="M17 10.5c3.2-.3 6.6.2 10-.2M17 23.8c3.4.2 6.5-.3 10 .1" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" fill="none"/></svg>
            </summary>
            <div class="dvr-legenda-popup">
                <p class="dvr-legenda-titel">Legenda</p>
                <?php echo $legenda; // phpcs:ignore -- vaste HTML hierboven ?>
            </div>
        </details>

    </div>
    <?php
    return ob_get_clean();
}
add_shortcode( 'droomvrouwroute_kaart', 'droomvrouwroute_kaart_shortcode' );
