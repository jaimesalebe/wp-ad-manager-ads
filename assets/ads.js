( () => {
	const config = window.adManagerConfig || {};
	// Other scripts, such as Google's own tag library, can create googletag
	// without its command queue, so create each part separately.
	const googletag = ( window.googletag = window.googletag || {} );
	googletag.cmd = googletag.cmd || [];
	const slots = new Map();

	googletag.cmd.push( () => {
		// One request for every slot. display() only registers a slot: it is
		// fetched with refresh(), when it gets close to the screen. Another
		// script may have enabled the service first, and then GPT ignores these.
		googletag.setConfig( { singleRequest: true, disableInitialLoad: true } );
		googletag.setConfig( { centering: true } );

		if ( config.targeting ) {
			googletag.setConfig( { targeting: { [ config.targeting.key ]: config.targeting.value } } );
		}

		const pubads = googletag.pubads();

		googletag.setAdIframeTitle( 'Publicidad' );

		if ( config.debug ) {
			const log = ( label, event ) =>
				console.log( '%c[ads]', 'color: #22c55e; font-weight: bold', label, event.slot.getSlotElementId(), event );

			pubads.addEventListener( 'slotRequested', ( event ) => log( 'slot solicitado', event ) );
			pubads.addEventListener( 'slotResponseReceived', ( event ) => log( 'respuesta recibida', event ) );
			pubads.addEventListener( 'slotRenderEnded', ( event ) => log( event.isEmpty ? 'render vacío' : 'render lleno', event ) );
			pubads.addEventListener( 'impressionViewable', ( event ) => log( 'impresión visible', event ) );
		}

		googletag.enableServices();
	} );

	const observer =
		config.lazyLoad && 'IntersectionObserver' in window
			? new IntersectionObserver(
					( entries ) => {
						entries.forEach( ( entry ) => {
							if ( entry.isIntersecting ) {
								observer.unobserve( entry.target );
								googletag.pubads().refresh( [ slots.get( entry.target ) ] );
							}
						} );
					},
					{ rootMargin: '200px 0px' }
			  )
			: null;

	document.querySelectorAll( '.ad-manager-slot' ).forEach( ( element ) => {
		googletag.cmd.push( () => {
			const slot = googletag.defineSlot( element.dataset.adUnit, JSON.parse( element.dataset.adSizes ), element.id );

			if ( ! slot ) {
				return;
			}

			const mapping = googletag.sizeMapping();
			JSON.parse( element.dataset.adMapping ).forEach( ( [ width, sizes ] ) => mapping.addSize( [ width, 0 ], sizes ) );

			slot.defineSizeMapping( mapping.build() ).addService( googletag.pubads() );
			googletag.display( element.id );
			slots.set( element, slot );

			if ( observer ) {
				observer.observe( element );
			} else {
				googletag.pubads().refresh( [ slot ] );
			}
		} );
	} );
} )();
