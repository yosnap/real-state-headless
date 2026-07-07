/**
 * Backup admin UI: export → authenticated download link, and a
 * batched-restore polling loop. Native ES module, no bundler.
 */

const configEl = document.getElementById( 'rsh-backup-config' );

if ( configEl ) {
	const config = JSON.parse( configEl.textContent );

	async function callAjax( body ) {
		body.set( 'nonce', config.nonce );

		const response = await fetch( config.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body,
		} );

		return response.json();
	}

	const exportForm = document.getElementById( 'rsh-export-form' );
	if ( exportForm ) {
		exportForm.addEventListener( 'submit', async ( event ) => {
			event.preventDefault();
			const status = exportForm.querySelector( '.rsh-export-status' );
			status.textContent = config.i18n.exporting;

			const body = new URLSearchParams( new FormData( exportForm ) );
			body.set( 'action', 'rsh_backup_export' );

			try {
				const result = await callAjax( body );

				if ( result.success ) {
					status.textContent = config.i18n.done;
					window.location.href = result.data.downloadUrl;
				} else {
					status.textContent = result.data?.message || config.i18n.error;
				}
			} catch ( error ) {
				status.textContent = config.i18n.error;
			}
		} );
	}

	const restoreForm = document.getElementById( 'rsh-restore-form' );
	if ( restoreForm ) {
		const progressWrap = document.getElementById( 'rsh-restore-progress-wrap' );
		const progressBar = document.querySelector( '#rsh-restore-progress-bar span' );
		const log = document.getElementById( 'rsh-restore-log' );

		restoreForm.addEventListener( 'submit', async ( event ) => {
			event.preventDefault();

			const fileInput = document.getElementById( 'rsh-restore-file' );
			if ( ! fileInput.files.length ) {
				return;
			}

			progressWrap.hidden = false;
			log.textContent = config.i18n.restoring + '\n';

			const startBody = new FormData();
			startBody.set( 'action', 'rsh_backup_restore_start' );
			startBody.set( 'nonce', config.nonce );
			startBody.set( 'backup_file', fileInput.files[ 0 ] );

			try {
				const startResponse = await fetch( config.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					body: startBody,
				} );
				const start = await startResponse.json();

				if ( ! start.success ) {
					log.textContent += start.data?.message || config.i18n.error;
					return;
				}

				const { token } = start.data;
				let offset = 0;
				let done = false;

				while ( ! done ) {
					const body = new URLSearchParams();
					body.set( 'action', 'rsh_backup_restore_batch' );
					body.set( 'token', token );
					body.set( 'offset', offset );

					const result = await callAjax( body );

					if ( ! result.success ) {
						log.textContent += result.data?.message || config.i18n.error;
						break;
					}

					const data = result.data;
					const pct = data.total > 0 ? Math.round( ( data.processed / data.total ) * 100 ) : 100;
					progressBar.style.width = `${ pct }%`;
					log.textContent += data.log.join( '\n' ) + '\n';
					log.scrollTop = log.scrollHeight;
					offset = data.processed;
					done = data.done;
				}

				log.textContent += config.i18n.done;
			} catch ( error ) {
				log.textContent += config.i18n.error;
			}
		} );
	}
}
