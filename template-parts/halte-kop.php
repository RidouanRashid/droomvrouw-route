<?php
/**
 * Kop van de haltepagina in de vormgeving van Mitchell (header.php uit de
 * projecten-merge): logo linksboven op de aquarel-vlek, rechts "De lijnen"
 * en "Menu", op mobiel achter een hamburgerknop (assets/js/menu.js).
 * De lijnen en het menu komen uit de kaart-plugin (laag-termen en
 * droomvrouwroute_subpagina_menu()).
 */
$dvr_menu  = function_exists( 'droomvrouwroute_subpagina_menu' ) ? droomvrouwroute_subpagina_menu() : array();
$dvr_lagen = get_terms( array(
    'taxonomy'   => 'laag',
    'hide_empty' => false,
    'meta_key'   => 'volgorde',
    'orderby'    => 'meta_value_num',
    'order'      => 'ASC',
) );
if ( is_wp_error( $dvr_lagen ) ) {
    $dvr_lagen = array();
}
$dvr_huidige_laag = $args['laag'] ?? null;
?>
<a href="#main" class="skip-link sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:bg-ink focus:px-4 focus:py-3 focus:font-sans focus:text-paper">Naar de inhoud</a>

<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/wash.webp' ); ?>" alt="" width="820" height="594" decoding="async" class="pointer-events-none absolute left-0 top-0 -z-10 w-[calc(var(--logo-size)*10.5)] select-none">

<header class="site-header relative z-30">
    <div class="mx-auto flex min-h-[calc(var(--logo-size)*6.2)] max-w-7xl flex-wrap items-start justify-end gap-8 px-5 pt-8 sm:px-8 lg:flex-nowrap lg:px-16 lg:pt-16">
        <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="dvr-logo absolute left-[0.75em] top-[0.8em] z-50 font-sans text-[length:var(--logo-size)] font-bold leading-[1.15] tracking-[0.04em] text-logo" rel="home">
            <span aria-hidden="true">De<br>Droom<br>vrouw<br>route</span>
            <span class="sr-only">De Droomvrouwroute, terug naar de kaart</span>
        </a>

        <button type="button" class="group relative z-50 hidden size-12 place-items-center text-ink js:max-lg:grid" aria-expanded="false" aria-controls="site-nav" data-menu-toggle data-label-open="Menu openen" data-label-close="Menu sluiten">
            <svg viewBox="0 0 32 32" class="size-9 group-aria-expanded:hidden" aria-hidden="true" focusable="false"><path d="M4 8h24M4 16h24M4 24h24" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
            <svg viewBox="0 0 32 32" class="hidden size-8 group-aria-expanded:block" aria-hidden="true" focusable="false"><path d="M7 7l18 18M25 7L7 25" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
            <span class="sr-only" data-menu-label>Menu openen</span>
        </button>

        <nav id="site-nav" class="nav-panel" aria-label="Hoofdmenu">
            <div class="flex flex-col gap-10 lg:flex-row lg:gap-20 lg:pt-2">
                <?php if ( $dvr_lagen ) : ?>
                    <div>
                        <p id="nav-lines-title" class="nav-heading text-ink">De lijnen</p>
                        <ul class="nav-list nav-list--lines" aria-labelledby="nav-lines-title">
                            <?php foreach ( $dvr_lagen as $dvr_laag ) :
                                $dvr_dot = get_term_meta( $dvr_laag->term_id, 'kleur', true ) ?: '#2f6e95';
                                $dvr_is  = $dvr_huidige_laag && $dvr_huidige_laag->term_id === $dvr_laag->term_id;
                                ?>
                                <li>
                                    <a href="<?php echo esc_url( home_url( '/' ) ); ?>"<?php echo $dvr_is ? ' aria-current="page"' : ''; ?>>
                                        <span><?php echo esc_html( $dvr_laag->name ); ?></span>
                                        <span class="nav-dot" style="--dot: <?php echo esc_attr( $dvr_dot ); ?>" aria-hidden="true"></span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if ( $dvr_menu ) : ?>
                    <div>
                        <p id="nav-menu-title" class="nav-heading text-muted">Menu</p>
                        <ul class="nav-list" aria-labelledby="nav-menu-title">
                            <?php foreach ( $dvr_menu as $dvr_item ) : ?>
                                <li><a href="<?php echo esc_url( $dvr_item['url'] ); ?>"><span><?php echo esc_html( $dvr_item['titel'] ); ?></span></a></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
        </nav>
    </div>
</header>
