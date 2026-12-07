function initBrandFrames() {
	var targets = document.querySelectorAll( '.brand-frame' );

	if ( ! targets.length ) {
		return;
	}

	targets.forEach( function ( target ) {
		if ( target.parentElement && target.parentElement.classList.contains( 'brand-frame-wrap' ) ) {
			return;
		}

		var wrap = document.createElement( 'div' );
		wrap.className = 'brand-frame-wrap';

		target.parentNode.insertBefore( wrap, target );

		// Normally Theme::wrap_brand_frame() has already built this markup on
		// the server; this is the fallback for frames it did not wrap.
		// The ring itself is drawn entirely in CSS (see brand-frame.css).
		var spin = document.createElement( 'span' );
		spin.className = 'brand-frame-wrap__spin';

		// The arrow trail behind the gold arrowhead: alternating solid arrows
		// and fading arrow-shaped cutouts, positioned in CSS.
		for ( var i = 0; i < 10; i++ ) {
			var piece = document.createElement( 'span' );
			piece.className = 'brand-frame-wrap__piece';
			spin.appendChild( piece );
		}

		var frame = document.createElement( 'span' );
		frame.className = 'brand-frame-wrap__frame';
		frame.setAttribute( 'aria-hidden', 'true' );
		frame.appendChild( spin );

		wrap.appendChild( target );
		wrap.appendChild( frame );
	} );
}

initBrandFrames();
