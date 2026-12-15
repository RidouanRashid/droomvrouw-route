document.addEventListener( 'DOMContentLoaded', function () {
    var venster = document.getElementById( 'dvr-kaart-venster' );
    var schaal = document.getElementById( 'dvr-kaart-schaal' );
    if ( ! venster || ! schaal ) {
        return;
    }

    /* ================= Lagen aan/uit ================= */
    var toggles = document.querySelectorAll( '.laag-toggle' );
    toggles.forEach( function ( toggle ) {
        toggle.addEventListener( 'change', function () {
            var slug = toggle.getAttribute( 'data-laag' );
            var actief = toggle.checked;

            var overlay = schaal.querySelector( '.laag-overlay[data-laag="' + slug + '"]' );
            if ( overlay ) {
                overlay.classList.toggle( 'is-actief', actief );
            }

            schaal.querySelectorAll( '.infopunt-marker, .infopunt-link' ).forEach( function ( marker ) {
                var markerLagen = ( marker.getAttribute( 'data-laag' ) || '' ).split( ' ' );
                if ( markerLagen.indexOf( slug ) === -1 ) {
                    return;
                }
                marker.classList.toggle( 'is-actief', actief );
            } );
        } );
    } );

    /* ================= Pan & zoom ================= */
    var stand = { x: 0, y: 0, schaal: 1 };
    var MIN_SCHAAL = 1;
    var MAX_SCHAAL = 4;

    function toepassen() {
        schaal.style.transform = 'translate(' + stand.x + 'px, ' + stand.y + 'px) scale(' + stand.schaal + ')';
    }

    function begrenzen() {
        var vensterRect = venster.getBoundingClientRect();
        var maxX = vensterRect.width * ( stand.schaal - 1 );
        var maxY = vensterRect.height * ( stand.schaal - 1 );
        stand.x = Math.min( 0, Math.max( -maxX, stand.x ) );
        stand.y = Math.min( 0, Math.max( -maxY, stand.y ) );
    }

    function zoomenNaar( nieuweSchaal, pivotX, pivotY ) {
        nieuweSchaal = Math.min( MAX_SCHAAL, Math.max( MIN_SCHAAL, nieuweSchaal ) );
        var factor = nieuweSchaal / stand.schaal;
        stand.x = pivotX - ( pivotX - stand.x ) * factor;
        stand.y = pivotY - ( pivotY - stand.y ) * factor;
        stand.schaal = nieuweSchaal;
        begrenzen();
        toepassen();
    }

    venster.addEventListener( 'wheel', function ( event ) {
        event.preventDefault();
        var rect = venster.getBoundingClientRect();
        var pivotX = event.clientX - rect.left;
        var pivotY = event.clientY - rect.top;
        var delta = event.deltaY < 0 ? 1.15 : 1 / 1.15;
        zoomenNaar( stand.schaal * delta, pivotX, pivotY );
    }, { passive: false } );

    var slepen = false;
    var verplaatstAfstand = 0;
    var startPointer = { x: 0, y: 0 };
    var startStand = { x: 0, y: 0 };

    venster.addEventListener( 'pointerdown', function ( event ) {
        if ( event.target.closest( '.infopunt-marker' ) || event.target.closest( '.infopunt-link' ) || event.target.closest( '.dvr-paneel-groep' ) ) {
            return;
        }
        slepen = true;
        verplaatstAfstand = 0;
        startPointer.x = event.clientX;
        startPointer.y = event.clientY;
        startStand.x = stand.x;
        startStand.y = stand.y;
        venster.classList.add( 'is-slepen' );
        venster.setPointerCapture( event.pointerId );
    } );

    venster.addEventListener( 'pointermove', function ( event ) {
        if ( ! slepen ) {
            return;
        }
        var dx = event.clientX - startPointer.x;
        var dy = event.clientY - startPointer.y;
        verplaatstAfstand = Math.max( verplaatstAfstand, Math.abs( dx ), Math.abs( dy ) );
        stand.x = startStand.x + dx;
        stand.y = startStand.y + dy;
        begrenzen();
        toepassen();
    } );

    function slependStoppen( event ) {
        slepen = false;
        venster.classList.remove( 'is-slepen' );
        if ( event && event.pointerId !== undefined ) {
            try { venster.releasePointerCapture( event.pointerId ); } catch ( e ) {}
        }
    }
    venster.addEventListener( 'pointerup', slependStoppen );
    venster.addEventListener( 'pointercancel', slependStoppen );

    /* Klik op een marker onderdrukken als het eigenlijk een sleep-gebaar was.
       Zonder sleep-gebaar is de marker gewoon een link (<a href>) naar de
       eigen pagina van dat informatiepunt — de browser handelt die navigatie
       zelf af. */
    schaal.querySelectorAll( '.infopunt-marker' ).forEach( function ( marker ) {
        marker.addEventListener( 'click', function ( event ) {
            if ( verplaatstAfstand > 6 ) {
                event.preventDefault();
                event.stopPropagation();
            }
        } );
    } );

    /* ================= Hover-tooltip met plaatsnaam ================= */
    /* Tekst verschijnt rechts van het puntje, verticaal gecentreerd, met een
       vaste marge — net als in het ontwerp — i.p.v. de muiscursor te volgen,
       zodat het label het puntje zelf nooit bedekt. */
    var tooltip = document.getElementById( 'dvr-tooltip' );
    var DVR_TOOLTIP_MARGE = 8;
    if ( tooltip ) {
        schaal.querySelectorAll( '.infopunt-marker' ).forEach( function ( marker ) {
            var naam = marker.getAttribute( 'aria-label' ) || '';
            function positioneerTooltip() {
                var markerRect = marker.getBoundingClientRect();
                tooltip.style.left = ( markerRect.right + DVR_TOOLTIP_MARGE ) + 'px';
                tooltip.style.top = ( markerRect.top + markerRect.height / 2 ) + 'px';
            }
            marker.addEventListener( 'mouseenter', function () {
                tooltip.textContent = naam;
                positioneerTooltip();
                tooltip.hidden = false;
            } );
            marker.addEventListener( 'mousemove', positioneerTooltip );
            marker.addEventListener( 'mouseleave', function () {
                tooltip.hidden = true;
            } );
        } );
    }

    /* ================= Zoekveld ================= */
    var zoekveld = document.getElementById( 'dvr-zoekveld' );
    var resultatenLijst = document.getElementById( 'dvr-zoek-resultaten' );
    if ( zoekveld && resultatenLijst ) {
        var alleMarkers = Array.prototype.slice.call( schaal.querySelectorAll( '.infopunt-marker' ) );

        /* Klantfeedback: een zoekresultaat moet je op de kaart laten zien
           i.p.v. naar een andere pagina te sturen. De kaart zoomt in en
           centreert op het punt (en zet de bijbehorende laag aan als die
           nog uit stond), en daarna triggert een normale klik op het
           puntje — dat opent het overlay-kader, net als een directe klik
           op de kaart zelf. */
        function springNaar( marker ) {
            resultatenLijst.hidden = true;

            ( marker.getAttribute( 'data-laag' ) || '' ).split( ' ' ).forEach( function ( slug ) {
                if ( ! slug ) {
                    return;
                }
                var toggle = document.querySelector( '.laag-toggle[data-laag="' + slug + '"]' );
                if ( toggle && ! toggle.checked ) {
                    toggle.checked = true;
                    toggle.dispatchEvent( new Event( 'change', { bubbles: true } ) );
                }
            } );

            var vensterRect = venster.getBoundingClientRect();
            var markerRect = marker.getBoundingClientRect();
            var middenX = markerRect.left + markerRect.width / 2 - vensterRect.left;
            var middenY = markerRect.top + markerRect.height / 2 - vensterRect.top;
            var doelSchaal = Math.max( stand.schaal, 2 );
            var factor = doelSchaal / stand.schaal;
            stand.x = vensterRect.width / 2 - ( middenX - stand.x ) * factor;
            stand.y = vensterRect.height / 2 - ( middenY - stand.y ) * factor;
            stand.schaal = doelSchaal;
            begrenzen();
            toepassen();

            marker.click();
        }

        zoekveld.addEventListener( 'input', function () {
            var term = zoekveld.value.trim().toLowerCase();
            resultatenLijst.innerHTML = '';
            if ( term.length < 2 ) {
                resultatenLijst.hidden = true;
                return;
            }
            var treffers = alleMarkers.filter( function ( marker ) {
                var naam = ( marker.getAttribute( 'aria-label' ) || '' ).toLowerCase();
                return naam.indexOf( term ) !== -1;
            } ).slice( 0, 8 );

            if ( ! treffers.length ) {
                resultatenLijst.hidden = true;
                return;
            }

            treffers.forEach( function ( marker ) {
                var knop = document.createElement( 'button' );
                knop.type = 'button';
                knop.textContent = marker.getAttribute( 'aria-label' );
                knop.addEventListener( 'click', function () {
                    springNaar( marker );
                } );
                resultatenLijst.appendChild( knop );
            } );
            resultatenLijst.hidden = false;
        } );
    }
} );
