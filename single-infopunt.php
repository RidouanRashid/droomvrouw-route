<?php
/**
 * Pagina van één informatiepunt (halte). Een klik op een puntje op de kaart
 * komt hier uit. Vormgeving van Mitchell (single-dv_location.php uit de
 * projecten-merge): lijnkop, haltes als genummerde bolletjes op de lijn,
 * fotogalerij (carousel), titel, tekst en vorige/volgende halte.
 * Data komt uit de kaart-plugin (infopunt + laag).
 */
the_post();

$dvr_id       = get_the_ID();
$dvr_lijn     = droomvrouwroute_halte_lijn( $dvr_id );
$dvr_laag     = $dvr_lijn['laag'];
$dvr_haltes   = $dvr_lijn['haltes'];
$dvr_ids      = array_map( 'intval', wp_list_pluck( $dvr_haltes, 'ID' ) );
$dvr_index    = (int) array_search( $dvr_id, $dvr_ids, true );
$dvr_totaal   = count( $dvr_haltes );
$dvr_vorige   = $dvr_haltes[ $dvr_index - 1 ] ?? null;
$dvr_volgende = $dvr_haltes[ $dvr_index + 1 ] ?? null;
$dvr_kleur    = ( $dvr_laag ? get_term_meta( $dvr_laag->term_id, 'kleur', true ) : '' ) ?: '#2f6e95';

$dvr_subthema     = get_post_meta( $dvr_id, 'subthema', true );
$dvr_beschrijving = get_post_meta( $dvr_id, 'beschrijving', true );
$dvr_social       = get_post_meta( $dvr_id, 'social_link', true );
$dvr_beelden      = droomvrouwroute_halte_afbeeldingen( $dvr_id );
$dvr_aantal       = count( $dvr_beelden );

// Bij veel haltes alleen een venster rond de huidige halte tonen (max. 7),
// anders passen de bolletjes niet op één regel.
$dvr_venster_start = max( 0, min( $dvr_index - 3, $dvr_totaal - 7 ) );
$dvr_venster       = array_slice( $dvr_haltes, $dvr_venster_start, 7, true );
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class( 'bg-paper font-serif text-body antialiased' ); ?>>
<?php wp_body_open(); ?>

<?php get_template_part( 'template-parts/halte-kop', null, array( 'laag' => $dvr_laag ) ); ?>

<main id="main" class="relative isolate overflow-x-clip pt-10 lg:pt-12 line-drawn<?php echo droomvrouwroute_is_lichte_kleur( $dvr_kleur ) ? ' is-light-line' : ''; ?>" style="--line: <?php echo esc_attr( $dvr_kleur ); ?>">
    <img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/route-wash.webp' ); ?>" alt="" width="780" height="796" loading="lazy" decoding="async" class="pointer-events-none absolute -right-24 top-24 -z-10 w-[min(110vw,52rem)] select-none opacity-20 lg:-right-10 lg:top-40">

    <div class="mx-auto max-w-7xl px-5 sm:px-8 lg:px-16">
        <div class="lg:ml-[24%]">

            <?php if ( $dvr_laag ) : ?>
                <div class="line-head">
                    <div class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1">
                        <p class="font-sans text-lg font-bold tracking-[0.2em] text-ink lg:text-xl">
                            <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="underline-offset-[6px] hover:underline"><?php echo esc_html( $dvr_laag->name ); ?></a>
                        </p>
                        <p class="italic text-muted"><?php printf( '%d haltes', $dvr_totaal ); ?></p>
                    </div>
                </div>

                <nav class="relative mt-6 max-sm:px-12 lg:mt-8" aria-label="<?php echo esc_attr( sprintf( 'Haltes op %s', $dvr_laag->name ) ); ?>">
                    <span class="journey-line absolute left-6 top-1/2 -translate-y-1/2 max-sm:left-18 <?php echo count( $dvr_venster ) > 1 ? 'right-6 max-sm:right-18' : 'right-0'; ?> lg:right-[-50vw]" aria-hidden="true"></span>
                    <ol class="relative flex justify-between gap-1">
                        <?php foreach ( $dvr_venster as $dvr_nr => $dvr_halte ) :
                            $dvr_actief = (int) $dvr_halte->ID === $dvr_id;
                            ?>
                            <li class="<?php echo abs( $dvr_nr - $dvr_index ) >= 3 ? 'dvr-halte-ver' : ''; ?>">
                                <a href="<?php echo esc_url( get_permalink( $dvr_halte ) ); ?>" class="block rounded-full"<?php echo $dvr_actief ? ' aria-current="page"' : ''; ?>>
                                    <?php echo droomvrouwroute_halte_marker( $dvr_nr + 1, $dvr_actief, 'size-11 lg:size-14' ); ?>
                                    <span class="sr-only"><?php printf( 'Halte %1$d van %2$d: %3$s', $dvr_nr + 1, $dvr_totaal, esc_html( get_the_title( $dvr_halte ) ) ); ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                </nav>
            <?php endif; ?>

            <?php if ( $dvr_aantal ) :
                $dvr_breedtes = array(
                    1 => 'w-[100cqw] px-12 sm:px-0',
                    2 => 'w-[100cqw] px-12 sm:w-[calc((100cqw-2rem)/2)] sm:px-0',
                );
                $dvr_breedte = $dvr_breedtes[ min( 2, $dvr_aantal ) ];
                $dvr_label   = $dvr_aantal > 1 ? sprintf( 'Galerij, %d afbeeldingen', $dvr_aantal ) : 'Galerij, 1 afbeelding';
                ?>
                <section class="mt-8 lg:mt-10" aria-label="<?php echo esc_attr( $dvr_label ); ?>" data-carousel>
                    <div class="relative @container [--arrow-top:calc((100cqw-6rem)*0.375)]">
                        <div class="carousel-track"<?php echo $dvr_aantal > 1 ? ' role="region" tabindex="0" aria-label="' . esc_attr( $dvr_label ) . '"' : ''; ?> data-carousel-track>
                            <ul class="flex w-max min-w-full sm:gap-8">
                                <?php foreach ( $dvr_beelden as $dvr_nr => $dvr_beeld ) : ?>
                                    <li class="<?php echo esc_attr( $dvr_breedte ); ?> shrink-0 snap-start" data-carousel-slide>
                                        <figure>
                                            <div class="relative">
                                                <?php if ( is_numeric( $dvr_beeld ) ) : ?>
                                                    <?php echo wp_get_attachment_image( (int) $dvr_beeld, 'large', false, array(
                                                        'class'   => 'aspect-[4/3] w-full object-cover',
                                                        'loading' => 0 === $dvr_nr ? 'eager' : 'lazy',
                                                        'alt'     => get_the_title(),
                                                    ) ); ?>
                                                <?php else : ?>
                                                    <img src="<?php echo esc_url( $dvr_beeld ); ?>" alt="<?php the_title_attribute(); ?>" class="aspect-[4/3] w-full object-cover">
                                                <?php endif; ?>
                                                <?php if ( $dvr_aantal > 1 ) : ?>
                                                    <span class="counter" aria-hidden="true"><?php echo esc_html( ( $dvr_nr + 1 ) . ' / ' . $dvr_aantal ); ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <?php if ( is_numeric( $dvr_beeld ) && ( $dvr_bijschrift = wp_get_attachment_caption( (int) $dvr_beeld ) ) ) : ?>
                                                <figcaption class="mt-2 font-sans text-xs tracking-[0.08em] text-muted"><?php echo esc_html( $dvr_bijschrift ); ?></figcaption>
                                            <?php endif; ?>
                                        </figure>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        <?php
                        if ( $dvr_aantal > 1 ) {
                            get_template_part( 'template-parts/journey/carousel-buttons', null, array( 'prev' => 'Vorige afbeelding', 'next' => 'Volgende afbeelding' ) );
                        }
                        ?>
                    </div>
                </section>
            <?php endif; ?>

            <article <?php post_class( 'mt-10 max-w-2xl lg:mt-12' ); ?>>
                <h1 class="font-sans text-xl font-bold leading-snug tracking-[0.1em] text-ink lg:text-2xl">
                    <?php if ( $dvr_laag ) : ?>
                        <span class="sr-only"><?php printf( 'Halte %1$d van %2$d:', $dvr_index + 1, $dvr_totaal ); ?></span>
                    <?php endif; ?>
                    <?php the_title(); ?>
                </h1>

                <?php if ( $dvr_subthema ) : ?>
                    <p class="mt-5 text-xl leading-relaxed"><?php echo esc_html( $dvr_subthema ); ?></p>
                <?php endif; ?>

                <?php if ( $dvr_beschrijving ) : ?>
                    <div class="entry-content mt-5 text-lg leading-relaxed">
                        <?php echo wp_kses_post( wpautop( $dvr_beschrijving ) ); ?>
                    </div>
                <?php endif; ?>

                <?php if ( $dvr_social ) : ?>
                    <p class="mt-8"><a class="btn" href="<?php echo esc_url( $dvr_social ); ?>" target="_blank" rel="noopener">Bekijk op Instagram/Facebook</a></p>
                <?php endif; ?>
            </article>

            <?php if ( $dvr_laag ) : ?>
                <nav class="mt-16 grid gap-6 border-t border-rule pt-6 font-sans text-sm tracking-[0.1em] sm:grid-cols-3" aria-label="Andere haltes">
                    <div>
                        <?php if ( $dvr_vorige ) : ?>
                            <a href="<?php echo esc_url( get_permalink( $dvr_vorige ) ); ?>" rel="prev" class="group block">
                                <span class="text-muted">&larr; vorige halte</span>
                                <span class="mt-1 block font-bold text-ink group-hover:underline"><?php echo esc_html( get_the_title( $dvr_vorige ) ); ?></span>
                            </a>
                        <?php endif; ?>
                    </div>
                    <div class="sm:text-center">
                        <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="read-more">terug naar de kaart</a>
                    </div>
                    <div class="sm:text-right">
                        <?php if ( $dvr_volgende ) : ?>
                            <a href="<?php echo esc_url( get_permalink( $dvr_volgende ) ); ?>" rel="next" class="group block">
                                <span class="text-muted">volgende halte &rarr;</span>
                                <span class="mt-1 block font-bold text-ink group-hover:underline"><?php echo esc_html( get_the_title( $dvr_volgende ) ); ?></span>
                            </a>
                        <?php endif; ?>
                    </div>
                </nav>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php $dvr_oude_site = get_option( 'options_oude_website_url' ); ?>
<footer class="site-footer mx-auto mt-24 max-w-7xl px-5 pb-10 sm:px-8 lg:mt-32 lg:px-16">
    <?php if ( $dvr_oude_site ) : ?>
        <p class="font-sans text-xs leading-relaxed tracking-[0.18em] text-ink">
            Oude website<br>
            <a href="<?php echo esc_url( $dvr_oude_site ); ?>" class="underline-offset-4 hover:underline" target="_blank" rel="noopener"><?php echo esc_html( preg_replace( '/^www\./', '', (string) wp_parse_url( $dvr_oude_site, PHP_URL_HOST ) ) ); ?></a>
        </p>
    <?php endif; ?>
</footer>

<?php wp_footer(); ?>
</body>
</html>
