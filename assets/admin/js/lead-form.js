/**
 * Frontend `[rsh_lead_form]` submit handler. Native ES module, no bundler.
 */

const forms = document.querySelectorAll( '.rsh-lead-form' );

forms.forEach( ( form ) => {
	form.addEventListener( 'submit', async ( event ) => {
		event.preventDefault();

		const status = form.querySelector( '.rsh-lead-status' );
		const submitButton = form.querySelector( 'button[type="submit"]' );

		status.textContent = '';
		submitButton.disabled = true;

		const body = new URLSearchParams( new FormData( form ) );
		body.set( 'action', 'rsh_submit_lead' );

		try {
			const response = await fetch( form.dataset.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
				body,
			} );

			const result = await response.json();

			if ( result.success ) {
				status.textContent = result.data.message;
				form.reset();
			} else {
				status.textContent = result.data?.message || 'No se pudo enviar la consulta.';
			}
		} catch ( error ) {
			status.textContent = 'No se pudo enviar la consulta. Probá de nuevo.';
		} finally {
			submitButton.disabled = false;
		}
	} );
} );
