( () => {
	let counter = Date.now();

	// The Clipboard API needs HTTPS; the fallback covers plain HTTP sites.
	const copyText = async ( button ) => {
		const text = button.dataset.adManagerCopy;

		try {
			await navigator.clipboard.writeText( text );
		} catch {
			const field = document.createElement( 'textarea' );
			field.value = text;
			document.body.append( field );
			field.select();
			document.execCommand( 'copy' );
			field.remove();
		}

		button.dataset.label ??= button.textContent;
		button.textContent = button.dataset.copied;
		clearTimeout( button.copyTimer );
		button.copyTimer = setTimeout( () => ( button.textContent = button.dataset.label ), 2000 );
	};

	document.addEventListener( 'click', ( event ) => {
		const add = event.target.closest( '[data-ad-manager-add]' );
		const remove = event.target.closest( '[data-ad-manager-remove]' );
		const copy = event.target.closest( '[data-ad-manager-copy]' );

		if ( copy ) {
			copyText( copy );
			return;
		}

		if ( add ) {
			const list = add.previousElementSibling;
			const html = document
				.getElementById( 'ad-manager-mapping-template' )
				.innerHTML.replaceAll( '__NAME__', list.dataset.name )
				.replaceAll( '__I__', String( counter++ ) );

			list.insertAdjacentHTML( 'beforeend', html );
		} else if ( remove ) {
			remove.closest( '.ad-manager-row' ).remove();
		}
	} );
} )();
