<?php
/**
 * Pagina van één informatiepunt (halte). Een klik op een puntje op de kaart
 * komt hier uit. Opzet naar single-dv_location.php uit de projecten-merge:
 * lijn + haltenummer, galerij, titel, tekst en vorige/volgende halte.
 */
the_post();

$dvr_id       = get_the_ID();
$dvr_lijn     = droomvrouwroute_halte_lijn( $dvr_id );
$dvr_laag     = $dvr_lijn['laag'];
$dvr_haltes   = $dvr_lijn['haltes'];
$dvr_ids      = wp_list_pluck( $dvr_haltes, 'ID' );
$dvr_index    = (int) array_search( $dvr_id, $dvr_ids, true );
$dvr_totaal   = count( $dvr_haltes );
$dvr_vorige   = $dvr_haltes[ $dvr_index - 1 ] ?? null;
$dvr_volgende = $dvr_haltes[ $dvr_index + 1 ] ?? null;
$dvr_kleur    = $dvr_laag ? get_term_meta( $dvr_laag->term_id, 'kleur', true ) : '';

$dvr_subthema     = get_post_meta( $dvr_id, 'subthema', true );
$dvr_beschrijving = get_post_meta( $dvr_id, 'beschrijving', true );
$dvr_social       = get_post_meta( $dvr_id, 'social_link', true );
$dvr_beelden      = droomvrouwroute_halte_afbeeldingen( $dvr_id );
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class( 'dvr-halte-body' ); ?>>
<?php wp_body_open(); ?>

<?php get_template_part( 'template-parts/halte-kop' ); ?>

<main id="main" class="dvr-halte"<?php echo $dvr_kleur ? ' style="--dvr-lijn: ' . esc_attr( $dvr_kleur ) . ';"' : ''; ?>>

    <?php if ( $dvr_laag ) : ?>
        <div class="dvr-halte-lijn">
            <p class="dvr-halte-lijn-naam"><?php echo esc_html( $dvr_laag->name ); ?></p>
            <p class="dvr-halte-lijn-stap"><?php printf( 'halte %1$d van %2$d', $dvr_index + 1, $dvr_totaal ); ?></p>
            <span class="dvr-halte-lijn-streep" aria-hidden="true"></span>
        </div>
    <?php endif; ?>

    <?php if ( $dvr_beelden ) : ?>
        <section class="dvr-halte-galerij dvr-halte-galerij--<?php echo min( 2, count( $dvr_beelden ) ); ?>" aria-label="Foto's">
            <?php foreach ( $dvr_beelden as $dvr_nr => $dvr_beeld ) : ?>
                <figure class="dvr-halte-foto">
                    <?php if ( is_numeric( $dvr_beeld ) ) : ?>
                        <?php echo wp_get_attachment_image( (int) $dvr_beeld, 'large', false, array( 'loading' => 0 === $dvr_nr ? 'eager' : 'lazy', 'alt' => get_the_title() ) ); ?>
                        <?php if ( $dvr_bijschrift = wp_get_attachment_caption( (int) $dvr_beeld ) ) : ?>
                            <figcaption><?php echo esc_html( $dvr_bijschrift ); ?></figcaption>
                        <?php endif; ?>
                    <?php else : ?>
                        <img src="<?php echo esc_url( $dvr_beeld ); ?>" alt="<?php the_title_attribute(); ?>">
                    <?php endif; ?>
                </figure>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <article <?php post_class( 'dvr-halte-tekst' ); ?>>
        <h1>
            <?php if ( $dvr_laag ) : ?>
                <span class="screen-reader-text"><?php printf( 'Halte %1$d van %2$d:', $dvr_index + 1, $dvr_totaal ); ?></span>
            <?php endif; ?>
            <?php the_title(); ?>
        </h1>

        <?php if ( $dvr_subthema ) : ?>
            <p class="dvr-halte-subthema"><?php echo esc_html( $dvr_subthema ); ?></p>
        <?php endif; ?>

        <?php if ( $dvr_beschrijving ) : ?>
            <div class="dvr-halte-beschrijving"><?php echo wp_kses_post( $dvr_beschrijving ); ?></div>
        <?php endif; ?>

        <?php if ( $dvr_social ) : ?>
            <p><a class="dvr-halte-knop" href="<?php echo esc_url( $dvr_social ); ?>" target="_blank" rel="noopener">Bekijk op Instagram/Facebook</a></p>
        <?php endif; ?>
    </article>

    <nav class="dvr-halte-nav" aria-label="Andere haltes">
        <div>
            <?php if ( $dvr_vorige ) : ?>
                <a href="<?php echo esc_url( get_permalink( $dvr_vorige ) ); ?>" rel="prev">
                    <span class="dvr-halte-nav-label">&larr; vorige halte</span>
                    <span class="dvr-halte-nav-titel"><?php echo esc_html( get_the_title( $dvr_vorige ) ); ?></span>
                </a>
            <?php endif; ?>
        </div>
        <div class="dvr-halte-nav-midden">
            <a class="dvr-halte-terug" href="<?php echo esc_url( home_url( '/' ) ); ?>">terug naar de kaart</a>
        </div>
        <div class="dvr-halte-nav-rechts">
            <?php if ( $dvr_volgende ) : ?>
                <a href="<?php echo esc_url( get_permalink( $dvr_volgende ) ); ?>" rel="next">
                    <span class="dvr-halte-nav-label">volgende halte &rarr;</span>
                    <span class="dvr-halte-nav-titel"><?php echo esc_html( get_the_title( $dvr_volgende ) ); ?></span>
                </a>
            <?php endif; ?>
        </div>
    </nav>
</main>

<?php wp_footer(); ?>
</body>
</html>
