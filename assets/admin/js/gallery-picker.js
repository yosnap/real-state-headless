/**
 * Wires the Inmueble meta box gallery field to the native wp.media frame.
 * Native ES module, no bundler.
 */

const button = document.querySelector( '.rsh-gallery-select' );
const hiddenInput = document.querySelector( '.rsh-gallery-ids' );
const preview = document.querySelector( '.rsh-gallery-preview' );

if ( button && hiddenInput && preview && window.wp?.media ) {
	let frame = null;

	button.addEventListener( 'click', ( event ) => {
		event.preventDefault();

		if ( ! frame ) {
			frame = window.wp.media( {
				title: 'Seleccionar imágenes',
				button: { text: 'Usar en la galería' },
				multiple: true,
			} );

			frame.on( 'select', onSelect );
		}

		frame.open();
	} );

	function onSelect() {
		const attachments = frame.state().get( 'selection' ).toJSON();
		const ids = attachments.map( ( attachment ) => attachment.id );

		hiddenInput.value = ids.join( ',' );

		preview.innerHTML = '';
		attachments.forEach( ( attachment ) => {
			const img = document.createElement( 'img' );
			img.src = attachment.sizes?.thumbnail?.url || attachment.url;
			img.width = 150;
			preview.appendChild( img );
		} );
	}
}
