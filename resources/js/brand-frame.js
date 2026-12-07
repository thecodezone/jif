function initBrandFrames() {
	var targets = document.querySelectorAll( '.brand-frame' );

	if ( ! targets.length ) {
		return;
	}

	var wraps = [];

	targets.forEach( function ( target ) {
		if ( target.parentElement && target.parentElement.classList.contains( 'brand-frame-wrap' ) ) {
			wraps.push( target.parentElement );
			return;
		}

		var wrap = document.createElement( 'div' );
		wrap.className = 'brand-frame-wrap';

		target.parentNode.insertBefore( wrap, target );

		// The ring itself is drawn entirely in CSS (see brand-frame.css).
		var spin = document.createElement( 'span' );
		spin.className = 'brand-frame-wrap__spin';

		var frame = document.createElement( 'span' );
		frame.className = 'brand-frame-wrap__frame';
		frame.setAttribute( 'aria-hidden', 'true' );
		frame.appendChild( spin );

		wrap.appendChild( target );
		wrap.appendChild( frame );

		wraps.push( wrap );
	} );

	if ( ! ( 'IntersectionObserver' in window ) ) {
		wraps.forEach( function ( wrap ) {
			wrap.classList.add( 'is-visible' );
		} );
		return;
	}

	var observer = new IntersectionObserver(
		function ( entries ) {
			entries.forEach( function ( entry ) {
				if ( entry.isIntersecting ) {
					entry.target.classList.add( 'is-visible' );
					observer.unobserve( entry.target );
				}
			} );
		},
		{ threshold: 0.35 }
	);

	wraps.forEach( function ( wrap ) {
		observer.observe( wrap );
	} );
}

initBrandFrames();
