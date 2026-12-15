<?php
/**
 * Plugin Name: DVR Subpagina's
 * Description: CMS voor de subpagina's van De Droomvrouwroute: galerij (Kunst) en info-blogpagina's met reacties (Projecten).
 * Version: 1.0
 * Author: Ridouan Rashid
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function dvr_subpagina_definities() {
    return array(
        'de-droomvrouw'         => array( 'titel' => 'De Droomvrouw',           'type' => 'info',    'reacties' => false ),
        'creatieve-begeleiding' => array( 'titel' => 'Creatieve begeleiding',   'type' => 'info',    'reacties' => false ),
        'projecten'             => array( 'titel' => 'Projecten',               'type' => 'info',    'reacties' => true ),
        'contact'               => array( 'titel' => 'Contact',                 'type' => 'info',    'reacties' => false ),
        'kunst'                 => array( 'titel' => 'Kunst',                   'type' => 'galerij', 'reacties' => false ),
        'nieuwtjes'             => array( 'titel' => 'Nieuwtjes',               'type' => 'info',    'reacties' => false ),
    );
}

function dvr_subpagina_template( $type ) {
    return 'galerij' === $type ? 'page-galerij.php' : 'page-info-blog.php';
}

function dvr_subpagina_activeer() {
    foreach ( dvr_subpagina_definities() as $slug => $def ) {
        $pagina = get_page_by_path( $slug, OBJECT, 'page' );
        if ( ! $pagina ) {
            continue;
        }
        update_post_meta( $pagina->ID, '_wp_page_template', dvr_subpagina_template( $def['type'] ) );
        wp_update_post( array(
            'ID'             => $pagina->ID,
            'comment_status' => $def['reacties'] ? 'open' : 'closed',
        ) );
        if ( 'info' === $def['type'] && ! term_exists( $slug, 'category' ) ) {
            wp_insert_term( $def['titel'], 'category', array( 'slug' => $slug ) );
        }
    }
}
register_activation_hook( __FILE__, 'dvr_subpagina_activeer' );

function dvr_subpagina_meta_box() {
    global $post;
    if ( ! $post ) {
        return;
    }
    if ( 'page-galerij.php' === get_post_meta( $post->ID, '_wp_page_template', true ) ) {
        add_meta_box( 'dvr_galerij', 'Galerij-afbeeldingen', 'dvr_subpagina_galerij_render', 'page', 'normal', 'high' );
        return;
    }
    // Klantfeedback "Instagram-pagina waar je alle Instagram-foto's ziet":
    // dezelfde foto-galerij (incl. lichtbak) als bij Kunst, maar dan op de
    // De Droomvrouw-pagina voor haar Instagram-foto's.
    if ( 'de-droomvrouw' === $post->post_name ) {
        add_meta_box( 'dvr_galerij', "Instagram-foto's", 'dvr_subpagina_galerij_render', 'page', 'normal', 'high' );
    }
}
add_action( 'add_meta_boxes', 'dvr_subpagina_meta_box' );

function dvr_subpagina_galerij_render( $post ) {
    wp_nonce_field( 'dvr_galerij_opslaan', 'dvr_galerij_nonce' );
    $ids = dvr_subpagina_galerij_ids( $post->ID );
    ?>
    <p class="description">Kies de foto's voor de galerij. Ze verschijnen in de volgorde waarin je ze hieronder ziet.</p>
    <input type="hidden" id="dvr-galerij-ids" name="dvr_galerij_ids" value="<?php echo esc_attr( implode( ',', $ids ) ); ?>">
    <div id="dvr-galerij-voorbeelden" style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:12px;">
        <?php foreach ( $ids as $id ) :
            $thumb = wp_get_attachment_image_url( $id, 'thumbnail' );
            if ( ! $thumb ) { continue; }
            ?>
            <img src="<?php echo esc_url( $thumb ); ?>" alt="" data-id="<?php echo esc_attr( $id ); ?>" style="width:90px;height:90px;object-fit:cover;border:1px solid #ccc;">
        <?php endforeach; ?>
    </div>
    <button type="button" class="button" id="dvr-galerij-kies">Foto's kiezen</button>
    <button type="button" class="button" id="dvr-galerij-leeg">Alles verwijderen</button>
    <script>
    ( function () {
        var veld = document.getElementById( 'dvr-galerij-ids' );
        var voorbeelden = document.getElementById( 'dvr-galerij-voorbeelden' );
        var kies = document.getElementById( 'dvr-galerij-kies' );
        var leeg = document.getElementById( 'dvr-galerij-leeg' );
        if ( ! veld || ! kies || typeof wp === 'undefined' || ! wp.media ) { return; }

        function schrijf( ids, urls ) {
            veld.value = ids.join( ',' );
            voorbeelden.innerHTML = '';
            ids.forEach( function ( id, i ) {
                var img = document.createElement( 'img' );
                img.src = urls[ i ];
                img.dataset.id = id;
                img.style.cssText = 'width:90px;height:90px;object-fit:cover;border:1px solid #ccc;';
                voorbeelden.appendChild( img );
            } );
        }

        var frame = wp.media( { title: 'Galerij-afbeeldingen', button: { text: 'Gebruik deze foto\'s' }, multiple: true, library: { type: 'image' } } );
        frame.on( 'select', function () {
            var selectie = frame.state().get( 'selection' );
            var ids = [];
            var urls = [];
            selectie.each( function ( att ) {
                ids.push( att.id );
                urls.push( att.attributes.sizes && att.attributes.sizes.thumbnail ? att.attributes.sizes.thumbnail.url : att.attributes.url );
            } );
            schrijf( ids, urls );
        } );
        kies.addEventListener( 'click', function () { frame.open(); } );
        leeg.addEventListener( 'click', function () { schrijf( [], [] ); } );
    } )();
    </script>
    <?php
}

function dvr_subpagina_galerij_ids( $post_id ) {
    $ruw = get_post_meta( $post_id, '_dvr_galerij_ids', true );
    if ( ! $ruw ) {
        return array();
    }
    return array_values( array_filter( array_map( 'absint', explode( ',', $ruw ) ) ) );
}

function dvr_subpagina_galerij_opslaan( $post_id ) {
    if ( ! isset( $_POST['dvr_galerij_nonce'] ) || ! wp_verify_nonce( $_POST['dvr_galerij_nonce'], 'dvr_galerij_opslaan' ) ) {
        return;
    }
    if ( ! current_user_can( 'edit_post', $post_id ) || wp_is_post_revision( $post_id ) ) {
        return;
    }
    $ids = isset( $_POST['dvr_galerij_ids'] ) ? array_filter( array_map( 'absint', explode( ',', wp_unslash( $_POST['dvr_galerij_ids'] ) ) ) ) : array();
    update_post_meta( $post_id, '_dvr_galerij_ids', implode( ',', $ids ) );
}
add_action( 'save_post_page', 'dvr_subpagina_galerij_opslaan' );

function dvr_subpagina_admin_scripts( $hook ) {
    if ( 'post.php' === $hook || 'post-new.php' === $hook ) {
        wp_enqueue_media();
    }
}
add_action( 'admin_enqueue_scripts', 'dvr_subpagina_admin_scripts' );

/**
 * Gedeelde inhoud-render voor een subpagina (titel + tekst + het stuk dat per
 * type verschilt: galerij, of berichten/ideeën/reacties). Wordt gebruikt door
 * zowel de klassieke pagina-templates (zonder JS) als het REST-fragment
 * hieronder (overlay-kader bovenop de kaart), zodat ze altijd identiek zijn.
 */
function dvr_subpagina_fragment( $pagina_id ) {
    $pagina = get_post( $pagina_id );
    if ( ! $pagina || 'page' !== $pagina->post_type ) {
        return array( 'title' => '', 'html' => '' );
    }

    global $post;
    $vorige_post = $post;
    $post        = $pagina;
    setup_postdata( $post );

    $template = get_post_meta( $pagina_id, '_wp_page_template', true );

    ob_start();
    if ( 'page-galerij.php' === $template ) {
        dvr_subpagina_fragment_galerij( $pagina_id );
    } else {
        dvr_subpagina_fragment_info( $pagina_id );
    }
    $html = ob_get_clean();

    $post = $vorige_post;
    if ( $post ) {
        setup_postdata( $post );
    } else {
        wp_reset_postdata();
    }

    return array(
        'title' => get_the_title( $pagina_id ),
        'html'  => $html,
    );
}

function dvr_subpagina_fragment_info( $pagina_id ) {
    $slug                     = get_post_field( 'post_name', $pagina_id );
    $is_projecten             = 'projecten' === $slug;
    $is_droomvrouw            = 'de-droomvrouw' === $slug;
    $is_creatieve_begeleiding = 'creatieve-begeleiding' === $slug;
    $is_contact               = 'contact' === $slug;
    ?>
    <div class="dvr-subpagina-tekst"><?php echo apply_filters( 'the_content', get_post_field( 'post_content', $pagina_id ) ); ?></div>

    <?php
    $instagram_url       = $is_droomvrouw ? trim( (string) get_option( 'options_instagram_url' ) ) : '';
    $instagram_video_url = $is_droomvrouw ? trim( (string) get_option( 'options_instagram_video_url' ) ) : '';

    if ( $instagram_video_url ) : ?>
        <div class="dvr-subpagina-instagram-video">
            <blockquote
                class="instagram-media"
                data-instgrm-permalink="<?php echo esc_url( $instagram_video_url ); ?>"
                data-instgrm-version="14"
                style="margin: 0 auto; max-width: 540px; width: 100%;"
            >
                <a href="<?php echo esc_url( $instagram_video_url ); ?>" target="_blank" rel="noopener"></a>
            </blockquote>
        </div>
    <?php endif; ?>

    <?php if ( $instagram_url ) : ?>
        <p class="dvr-subpagina-instagram">
            <a href="<?php echo esc_url( $instagram_url ); ?>" target="_blank" rel="noopener">Volg De Droomvrouw op Instagram</a>
        </p>
    <?php endif; ?>

    <?php
    // Klantfeedback "Instagram-pagina waar je alle Instagram-foto's ziet":
    // zelfde foto-grid + lichtbak als de Kunst-galerij, beheerd via het
    // "Instagram-foto's"-vak op deze pagina in wp-admin.
    if ( $is_droomvrouw ) :
        $instagram_foto_ids = dvr_subpagina_galerij_ids( $pagina_id );
        if ( $instagram_foto_ids ) : ?>
            <h2>Instagram</h2>
            <?php echo dvr_subpagina_galerij_html( $instagram_foto_ids ); // phpcs:ignore -- eigen, al ge-escapete HTML ?>
        <?php endif;
    endif;
    ?>

    <?php
    if ( $is_creatieve_begeleiding ) :
        $contact_pagina = get_page_by_path( 'contact', OBJECT, 'page' );
        if ( $contact_pagina && 'publish' === $contact_pagina->post_status ) : ?>
            <p class="dvr-subpagina-cta">
                <a href="<?php echo esc_url( get_permalink( $contact_pagina ) ); ?>">Neem contact op</a>
            </p>
        <?php endif;
    endif;
    ?>

    <?php
    // Klantfeedback: op de Contact-pagina ook een kopje met de oude website.
    if ( $is_contact ) :
        $oude_website_url = trim( (string) get_option( 'options_oude_website_url' ) );
        if ( $oude_website_url ) : ?>
            <section class="dvr-subpagina-oude-site">
                <h2>Oude website</h2>
                <p><a href="<?php echo esc_url( $oude_website_url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( preg_replace( '#^https?://#', '', $oude_website_url ) ); ?></a></p>
            </section>
        <?php endif;
    endif;
    ?>

    <?php
    $berichten = new WP_Query( array(
        'category_name'  => $slug,
        'posts_per_page' => -1,
        'orderby'        => 'date',
        'order'          => 'DESC',
    ) );
    if ( $berichten->have_posts() ) : ?>
        <section class="dvr-subpagina-berichten">
            <?php while ( $berichten->have_posts() ) : $berichten->the_post(); ?>
                <article <?php post_class( 'dvr-bericht' ); ?>>
                    <?php if ( has_post_thumbnail() ) : ?>
                        <a href="<?php the_permalink(); ?>"><?php the_post_thumbnail( 'medium_large' ); ?></a>
                    <?php endif; ?>
                    <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
                    <time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
                    <div class="dvr-bericht-tekst"><?php the_excerpt(); ?></div>
                </article>
            <?php endwhile; wp_reset_postdata(); ?>
        </section>
    <?php endif; ?>

    <?php if ( $is_projecten ) : ?>
        <section class="dvr-subpagina-ideeen" id="ideeen">
            <h2>Deel je idee of mening</h2>
            <p>Heb je een idee, of wil je inzicht geven of je mening delen? Stuur het in. Na goedkeuring verschijnt het hieronder.</p>
            <?php echo do_shortcode( '[droomvrouwroute_idee_formulier]' ); ?>
            <h3>Goedgekeurde ideeën</h3>
            <?php echo do_shortcode( '[droomvrouwroute_ideeen]' ); ?>
        </section>
    <?php endif; ?>

    <?php if ( comments_open( $pagina_id ) || get_comments_number( $pagina_id ) > 0 ) : ?>
        <section class="dvr-reacties" id="reacties">
            <h2>Reacties</h2>
            <?php
            $reacties = get_comments( array( 'post_id' => $pagina_id, 'status' => 'approve', 'order' => 'ASC' ) );
            if ( $reacties ) {
                echo '<ol class="dvr-reactielijst">';
                wp_list_comments( array( 'style' => 'ol', 'short_ping' => true, 'avatar_size' => 0 ), $reacties );
                echo '</ol>';
            } else {
                echo '<p>Nog geen reacties. Laat als eerste iets achter!</p>';
            }
            if ( comments_open( $pagina_id ) ) {
                comment_form( array(
                    'title_reply'          => 'Reageer of voeg info toe',
                    'label_submit'         => 'Verstuur',
                    'comment_notes_before' => '',
                ), $pagina_id );
            }
            ?>
        </section>
    <?php endif; ?>
    <?php
}

function dvr_subpagina_fragment_galerij( $pagina_id ) {
    ?>
    <div class="dvr-subpagina-tekst"><?php echo apply_filters( 'the_content', get_post_field( 'post_content', $pagina_id ) ); ?></div>

    <?php
    $ids = dvr_subpagina_galerij_ids( $pagina_id );
    if ( $ids ) {
        echo dvr_subpagina_galerij_html( $ids ); // phpcs:ignore -- eigen, al ge-escapete HTML
    } else {
        echo '<p class="dvr-galerij-leeg">Er zijn nog geen foto\'s aan deze galerij toegevoegd.</p>';
    }
}

/**
 * Foto-grid met lichtbak (zelfde opzet als de Kunst-galerij), herbruikt voor
 * elke pagina die foto's via dvr_subpagina_galerij_ids() beheert.
 */
function dvr_subpagina_galerij_html( $ids ) {
    if ( ! $ids ) {
        return '';
    }
    ob_start();
    ?>
    <section class="dvr-galerij">
        <?php foreach ( $ids as $id ) :
            $grote      = wp_get_attachment_image_url( $id, 'large' );
            $volle      = wp_get_attachment_url( $id );
            $bijschrift = wp_get_attachment_caption( $id );
            if ( ! $grote ) { continue; }
            ?>
            <figure class="dvr-galerij-item">
                <a href="<?php echo esc_url( $volle ); ?>" class="dvr-galerij-link" rel="noopener">
                    <img src="<?php echo esc_url( $grote ); ?>" alt="<?php echo esc_attr( get_post_meta( $id, '_wp_attachment_image_alt', true ) ?: get_the_title( $id ) ); ?>" loading="lazy">
                </a>
                <?php if ( $bijschrift ) : ?>
                    <figcaption><?php echo esc_html( $bijschrift ); ?></figcaption>
                <?php endif; ?>
            </figure>
        <?php endforeach; ?>
    </section>
    <?php
    return ob_get_clean();
}

/**
 * REST-route voor het overlay-kader: /wp-json/dvr/v1/subpagina/<slug>
 * Geeft titel + kant-en-klare HTML terug (zelfde render als de normale
 * pagina), zodat de inhoud gewoon via de WordPress-CMS te beheren blijft.
 */
function dvr_subpagina_rest_route() {
    register_rest_route( 'dvr/v1', '/subpagina/(?P<slug>[a-z0-9-]+)', array(
        'methods'             => 'GET',
        'callback'            => 'dvr_subpagina_rest_fragment',
        'permission_callback' => '__return_true',
        'args'                => array(
            'slug' => array(
                'required'          => true,
                'validate_callback' => function ( $param ) {
                    return is_string( $param ) && preg_match( '/^[a-z0-9-]+$/', $param );
                },
            ),
        ),
    ) );
}
add_action( 'rest_api_init', 'dvr_subpagina_rest_route' );

function dvr_subpagina_rest_fragment( WP_REST_Request $request ) {
    $slug       = $request->get_param( 'slug' );
    $definities = dvr_subpagina_definities();

    if ( ! isset( $definities[ $slug ] ) ) {
        return new WP_Error( 'dvr_onbekend', 'Onbekende subpagina.', array( 'status' => 404 ) );
    }

    $pagina = get_page_by_path( $slug, OBJECT, 'page' );
    if ( ! $pagina || 'publish' !== $pagina->post_status ) {
        return new WP_Error( 'dvr_niet_gevonden', 'Pagina niet gevonden.', array( 'status' => 404 ) );
    }

    $fragment = dvr_subpagina_fragment( $pagina->ID );

    return rest_ensure_response( array(
        'slug'  => $slug,
        'title' => $fragment['title'],
        'html'  => $fragment['html'],
        'url'   => get_permalink( $pagina ),
    ) );
}
