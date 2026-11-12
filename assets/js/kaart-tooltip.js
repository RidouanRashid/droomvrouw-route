/**
 * Plaatsnaam bij het hoveren over een puntje op de kaart: het label gaat de
 * kant op waar géén kaart is (van het eiland af), in plaats van altijd rechts.
 *
 * Werking: bij het laden wordt de basiskaart op een onzichtbaar canvas
 * getekend. Per puntje wordt in 8 richtingen gekeken hoeveel "kaart" (blauwe
 * aquarel) er ligt; het label komt in de richting met de minste kaart.
 * Lukt het lezen van de afbeelding niet, dan gaat het label van het midden
 * van de kaart af. Overschrijft alleen de positie die plattegrond.js
 * (kaart-plugin) zet; tekst en tonen/verbergen blijven van de plugin.
 */
( function () {
    'use strict';

    var RICHTINGEN = [
        [ 1, 0 ], [ -1, 0 ], [ 0, -1 ], [ 0, 1 ],
        [ 0.7071, -0.7071 ], [ -0.7071, -0.7071 ], [ 0.7071, 0.7071 ], [ -0.7071, 0.7071 ]
    ];
    var MARGE = 8;
    var PAPIER = [ 244, 236, 201 ];

    function init() {
        var schaal = document.getElementById( 'dvr-kaart-schaal' );
        var tooltip = document.getElementById( 'dvr-tooltip' );
        var kaart = schaal ? schaal.querySelector( '.basis-kaart' ) : null;
        if ( ! schaal || ! tooltip ) {
            return;
        }

        var pixels = null;
        var breedte = 0;
        var hoogte = 0;

        function leesKaart() {
            if ( ! kaart || ! kaart.naturalWidth ) {
                return;
            }
            try {
                var max = 600;
                var factor = Math.min( 1, max / kaart.naturalWidth );
                breedte = Math.round( kaart.naturalWidth * factor );
                hoogte = Math.round( kaart.naturalHeight * factor );
                var canvas = document.createElement( 'canvas' );
                canvas.width = breedte;
                canvas.height = hoogte;
                var ctx = canvas.getContext( '2d', { willReadFrequently: true } );
                ctx.drawImage( kaart, 0, 0, breedte, hoogte );
                pixels = ctx.getImageData( 0, 0, breedte, hoogte ).data;
            } catch ( e ) {
                pixels = null;
            }
        }

        function isKaart( x, y ) {
            if ( x < 0 || y < 0 || x >= breedte || y >= hoogte ) {
                return false;
            }
            var i = ( Math.round( y ) * breedte + Math.round( x ) ) * 4;
            if ( pixels[ i + 3 ] < 50 ) {
                return false;
            }
            var dr = pixels[ i ] - PAPIER[ 0 ];
            var dg = pixels[ i + 1 ] - PAPIER[ 1 ];
            var db = pixels[ i + 2 ] - PAPIER[ 2 ];
            return Math.sqrt( dr * dr + dg * dg + db * db ) > 60;
        }

        function richtingVoor( marker ) {
            var px = parseFloat( marker.style.left ) / 100;
            var py = parseFloat( marker.style.top ) / 100;

            if ( pixels ) {
                var x0 = px * breedte;
                var y0 = py * hoogte;
                var stappen = 12;
                var bereik = breedte * 0.16;
                var beste = RICHTINGEN[ 0 ];
                var minste = Infinity;
                RICHTINGEN.forEach( function ( r ) {
                    var telling = 0;
                    for ( var s = 1; s <= stappen; s++ ) {
                        var d = ( s / stappen ) * bereik;
                        // dichtbij zwaarder laten wegen: daar staat het label echt
                        if ( isKaart( x0 + r[ 0 ] * d, y0 + r[ 1 ] * d ) ) {
                            telling += ( stappen - s + 1 );
                        }
                    }
                    if ( telling < minste ) {
                        minste = telling;
                        beste = r;
                    }
                } );
                return beste;
            }

            // Terugval: van het midden van de kaart af.
            var dx = px - 0.5;
            var dy = py - 0.5;
            var lengte = Math.sqrt( dx * dx + dy * dy ) || 1;
            return [ dx / lengte, dy / lengte ];
        }

        function positioneer( marker ) {
            var r = marker._dvrRichting || ( marker._dvrRichting = richtingVoor( marker ) );
            var rect = marker.getBoundingClientRect();
            var cx = rect.left + rect.width / 2;
            var cy = rect.top + rect.height / 2;
            var straal = rect.width / 2 + MARGE;

            var tx = r[ 0 ] > 0.3 ? '0%' : ( r[ 0 ] < -0.3 ? '-100%' : '-50%' );
            var ty = r[ 1 ] > 0.3 ? '0%' : ( r[ 1 ] < -0.3 ? '-100%' : '-50%' );

            tooltip.style.left = ( cx + r[ 0 ] * straal ) + 'px';
            tooltip.style.top = ( cy + r[ 1 ] * straal ) + 'px';
            tooltip.style.transform = 'translate(' + tx + ', ' + ty + ')';
        }

        schaal.querySelectorAll( '.infopunt-marker' ).forEach( function ( marker ) {
            // Na de handlers van plattegrond.js, zodat deze positie wint.
            marker.addEventListener( 'mouseenter', function () { positioneer( marker ); } );
            marker.addEventListener( 'mousemove', function () { positioneer( marker ); } );
            marker.addEventListener( 'focus', function () { positioneer( marker ); } );
        } );

        if ( kaart && ! kaart.complete ) {
            kaart.addEventListener( 'load', leesKaart, { once: true } );
        } else {
            leesKaart();
        }
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
}() );
