<?php
/**
 * Kop van de haltepagina: dezelfde titel linksboven en hetzelfde menu als
 * op de kaart (zelfde lettertype: Fredoka voor de titel, Trebuchet MS Bold
 * met 0.2em letterafstand voor het menu).
 */
$dvr_menu = function_exists( 'droomvrouwroute_subpagina_menu' ) ? droomvrouwroute_subpagina_menu() : array();
?>
<header class="dvr-halte-kop">
    <a class="dvr-halte-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
        <span aria-hidden="true">De<br>Droom<br>vrouw<br>route</span>
        <span class="screen-reader-text">De Droomvrouwroute, terug naar de kaart</span>
    </a>

    <?php if ( $dvr_menu ) : ?>
        <nav class="dvr-halte-menu" aria-labelledby="dvr-halte-menu-titel">
            <p id="dvr-halte-menu-titel" class="dvr-halte-menu-titel">Menu</p>
            <ul>
                <?php foreach ( $dvr_menu as $dvr_item ) : ?>
                    <li><a href="<?php echo esc_url( $dvr_item['url'] ); ?>"><?php echo esc_html( $dvr_item['titel'] ); ?></a></li>
                <?php endforeach; ?>
            </ul>
        </nav>
    <?php endif; ?>
</header>
