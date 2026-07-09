/**
 * Demo installer admin UI: batch polling loop + Unsplash key form.
 * Native ES module, no bundler.
 */

const configEl = document.getElementById( 'rsh-installer-config' );

if ( configEl ) {
	const config = JSON.parse( configEl.textContent );

	async function callAjax( action, payload = {} ) {
		const body = new URLSearchParams();
		body.set( 'action', action );
		body.set( 'nonce', config.nonce );

		for ( const [ key, value ] of Object.entries( payload ) ) {
			body.set( key, value );
		}

		const response = await fetch( config.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body,
		} );

		return response.json();
	}

	const unsplashForm = document.getElementById( 'rsh-unsplash-form' );
	if ( unsplashForm ) {
		unsplashForm.addEventListener( 'submit', async ( event ) => {
			event.preventDefault();
			const status = unsplashForm.querySelector( '.rsh-unsplash-status' );
			const input = document.getElementById( 'rsh-unsplash-key' );

			try {
				const result = await callAjax( 'rsh_save_unsplash_key', { key: input.value } );
				status.textContent = result.success ? 'Guardado.' : 'Error al guardar.';
			} catch ( error ) {
				status.textContent = 'Error al guardar.';
			}
		} );
	}

	const installBtn = document.getElementById( 'rsh-install-btn' );
	const cleanBtn = document.getElementById( 'rsh-clean-btn' );
	const progressWrap = document.getElementById( 'rsh-installer-progress-wrap' );
	const progressBar = document.querySelector( '#rsh-installer-progress-bar span' );
	const log = document.getElementById( 'rsh-installer-log' );

	async function runInstall() {
		installBtn.disabled = true;
		progressWrap.hidden = false;
		log.textContent = '';

		const counts = {
			properties: document.getElementById( 'rsh-count-properties' )?.value || '',
			agents: document.getElementById( 'rsh-count-agents' )?.value || '',
			reviews: document.getElementById( 'rsh-count-reviews' )?.value || '',
		};

		let done = false;

		while ( ! done ) {
			try {
				const result = await callAjax( 'rsh_install_batch', counts );

				if ( ! result.success ) {
					log.textContent += `\n${ config.i18n.error }`;
					break;
				}

				const data = result.data;
				progressBar.style.width = `${ data.progress }%`;
				log.textContent += data.log.join( '\n' ) + '\n';
				log.scrollTop = log.scrollHeight;
				done = data.done;
			} catch ( error ) {
				log.textContent += `\n${ config.i18n.error }`;
				break;
			}
		}

		log.textContent += `\n${ config.i18n.done }`;
		installBtn.disabled = false;
	}

	if ( installBtn ) {
		installBtn.addEventListener( 'click', runInstall );
	}

	if ( cleanBtn ) {
		cleanBtn.addEventListener( 'click', async () => {
			if ( ! window.confirm( config.i18n.confirmClean ) ) {
				return;
			}

			cleanBtn.disabled = true;

			try {
				await callAjax( 'rsh_clean_demo' );
				window.location.reload();
			} catch ( error ) {
				cleanBtn.disabled = false;
			}
		} );
	}
}
