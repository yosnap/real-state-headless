/**
 * API Keys admin UI. Native ES module, no bundler.
 */

const configEl = document.getElementById( 'rsh-api-keys-config' );
const root = document.getElementById( 'rsh-api-keys-root' );

if ( configEl && root ) {
	const config = JSON.parse( configEl.textContent );
	let keys = config.keys || [];

	async function callAjax( action, payload ) {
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

	function renderTable() {
		const table = document.createElement( 'table' );
		table.className = 'widefat striped rsh-api-keys-table';
		table.innerHTML = `
			<thead>
				<tr>
					<th>ID</th>
					<th>Key</th>
					<th>Nivel</th>
					<th>Ubicación precisa</th>
					<th>Creada</th>
					<th>Estado</th>
					<th></th>
				</tr>
			</thead>
			<tbody></tbody>
		`;

		const tbody = table.querySelector( 'tbody' );

		if ( 0 === keys.length ) {
			tbody.innerHTML = '<tr><td colspan="7">Todavía no hay API keys.</td></tr>';
		}

		keys.forEach( ( key ) => {
			const row = document.createElement( 'tr' );

			const cells = [
				String( key.id ),
				`…${ key.secret_last4 }`,
				key.level,
				key.permissions?.reveal_precise_location ? 'Sí' : 'No',
				key.created_at,
				key.revoked ? 'Revocada' : 'Activa',
			];

			cells.forEach( ( text ) => {
				const cell = document.createElement( 'td' );
				cell.textContent = text;
				row.appendChild( cell );
			} );

			const actionsCell = document.createElement( 'td' );
			if ( ! key.revoked ) {
				const revokeBtn = document.createElement( 'button' );
				revokeBtn.type = 'button';
				revokeBtn.className = 'button-link-delete';
				revokeBtn.textContent = 'Revocar';
				revokeBtn.addEventListener( 'click', () => onRevoke( key.id ) );
				actionsCell.appendChild( revokeBtn );
			}
			row.appendChild( actionsCell );

			tbody.appendChild( row );
		} );

		return table;
	}

	function renderForm() {
		const form = document.createElement( 'form' );
		form.className = 'rsh-api-key-form';
		form.innerHTML = `
			<h2>Generar nueva key</h2>
			<table class="form-table">
				<tr>
					<th><label for="rsh-key-level">Nivel</label></th>
					<td>
						<select id="rsh-key-level" name="level">
							${ config.levels.map( ( level ) => `<option value="${ level }">${ level }</option>` ).join( '' ) }
						</select>
					</td>
				</tr>
				<tr>
					<th>Permisos</th>
					<td>
						<label>
							<input type="checkbox" name="reveal_precise_location" />
							Revelar ubicación precisa (lat/lng)
						</label>
					</td>
				</tr>
			</table>
			<p><button type="submit" class="button button-primary">Generar key</button></p>
			<p class="rsh-key-error" role="alert"></p>
			<p class="rsh-key-secret" role="status"></p>
		`;

		form.addEventListener( 'submit', onSubmit );

		return form;
	}

	async function onSubmit( event ) {
		event.preventDefault();

		const form = event.target;
		const errorEl = form.querySelector( '.rsh-key-error' );
		const secretEl = form.querySelector( '.rsh-key-secret' );
		errorEl.textContent = '';
		secretEl.textContent = '';

		try {
			const result = await callAjax( 'rsh_create_api_key', {
				level: form.level.value,
				reveal_precise_location: form.reveal_precise_location.checked ? '1' : '',
			} );

			if ( ! result.success ) {
				errorEl.textContent = result.data?.message || config.i18n.genericError;
				return;
			}

			keys = result.data.keys;
			secretEl.textContent = `${ config.i18n.copySecret } ${ result.data.key }`;
			render( secretEl.textContent );
		} catch ( error ) {
			errorEl.textContent = config.i18n.genericError;
		}
	}

	async function onRevoke( id ) {
		if ( ! window.confirm( config.i18n.confirmRevoke ) ) {
			return;
		}

		try {
			const result = await callAjax( 'rsh_revoke_api_key', { id } );

			if ( result.success ) {
				keys = result.data.keys;
				render();
			}
		} catch ( error ) {
			window.alert( config.i18n.genericError );
		}
	}

	function render( secretMessage ) {
		root.innerHTML = '';
		root.appendChild( renderTable() );
		root.appendChild( renderForm() );

		if ( secretMessage ) {
			root.querySelector( '.rsh-key-secret' ).textContent = secretMessage;
		}
	}

	render();
}
