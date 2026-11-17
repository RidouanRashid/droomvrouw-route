/**
 * Kaart (voorpagina):
 * 1. Staat een subpagina open (overlay, body.dvr-overlay-open), dan is de
 *    kaart "op slot": geen puntjes aanklikken, niet slepen of zoomen, en
 *    ook niet met het toetsenbord naar de puntjes tabben (inert).
 * 2. Op smalle schermen (≤ 700px) staan "De lijnen" en "Menu" achter een
 *    hamburgerknop, net als op de haltepagina (Mitchells menu.js).
 * 3. Bij het openen van de kaart staat de blauwe lijn ook aan.
 */
( function () {
    'use strict';

    function init() {
        var wrap = document.querySelector( '.dvr-kaart-wrap' );
        if ( ! wrap ) {
            return;
        }
        var venster = document.getElementById( 'dvr-kaart-venster' );
        var zoek = wrap.querySelector( '.dvr-zoek' );
        var tooltip = document.getElementById( 'dvr-tooltip' );
        var groep = wrap.querySelector( '.dvr-paneel-groep' );

        /* ---- 1. Kaart op slot zolang een subpagina open staat ---- */
        function slot() {
            var open = document.body.classList.contains( 'dvr-overlay-open' );
            if ( venster ) {
                venster.inert = open;
            }
            if ( zoek ) {
                zoek.inert = open;
            }
            if ( open && tooltip ) {
                tooltip.hidden = true;
            }
            if ( open ) {
                zetMenu( false );
            }
        }
        new MutationObserver( slot ).observe( document.body, { attributes: true, attributeFilter: [ 'class' ] } );

        /* ---- Bij het openen van de pagina staat ook de blauwe lijn aan ---- */
        wrap.querySelectorAll( '.laag-toggle' ).forEach( function ( toggle ) {
            var label = toggle.closest( 'label' );
            var naam = ( label ? label.textContent : '' ).trim().toLowerCase();
            var isBlauw = 'blauw' === toggle.getAttribute( 'data-laag' ) || 'blauw' === naam;
            if ( isBlauw && ! toggle.checked ) {
                toggle.checked = true;
                toggle.dispatchEvent( new Event( 'change', { bubbles: true } ) );
            }
        } );

        /* ---- 2. Hamburgermenu op smalle schermen ---- */
        if ( ! groep ) {
            slot();
            return;
        }
        groep.id = groep.id || 'dvr-kaart-menu';

        var knop = document.createElement( 'button' );
        knop.type = 'button';
        knop.className = 'dvr-menu-knop';
        knop.setAttribute( 'aria-expanded', 'false' );
        knop.setAttribute( 'aria-controls', groep.id );
        knop.innerHTML =
            '<svg viewBox="0 0 32 32" class="dvr-menu-knop-open" aria-hidden="true" focusable="false"><path d="M4 8h24M4 16h24M4 24h24" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>' +
            '<svg viewBox="0 0 32 32" class="dvr-menu-knop-dicht" aria-hidden="true" focusable="false"><path d="M7 7l18 18M25 7L7 25" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>' +
            '<span class="dvr-sr">Menu openen</span>';
        wrap.appendChild( knop );
        var label = knop.querySelector( '.dvr-sr' );

        function zetMenu( open ) {
            groep.classList.toggle( 'is-open', open );
            wrap.classList.toggle( 'dvr-menu-open', open );
            knop.setAttribute( 'aria-expanded', String( open ) );
            label.textContent = open ? 'Menu sluiten' : 'Menu openen';
        }

        knop.addEventListener( 'click', function () {
            var open = ! groep.classList.contains( 'is-open' );
            zetMenu( open );
            if ( open ) {
                var eerste = groep.querySelector( 'a, input' );
                if ( eerste ) {
                    eerste.focus();
                }
            }
        } );

        // Een menu-item opent een subpagina: menu dan dichtdoen.
        groep.querySelectorAll( '.dvr-paneel-menu a' ).forEach( function ( link ) {
            link.addEventListener( 'click', function () {
                zetMenu( false );
            } );
        } );

        document.addEventListener( 'keydown', function ( event ) {
            if ( 'Escape' === event.key && groep.classList.contains( 'is-open' ) ) {
                zetMenu( false );
                knop.focus();
            }
        } );

        window.matchMedia( '(min-width: 701px)' ).addEventListener( 'change', function ( event ) {
            if ( event.matches ) {
                zetMenu( false );
            }
        } );

        // Op een smal scherm de panelen altijd open houden binnen het menu.
        groep.querySelectorAll( 'details' ).forEach( function ( details ) {
            details.open = true;
        } );

        slot();
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
}() );
