/**
 * API Keys admin UI. Native ES module, no bundler.
 */

const configEl = document.getElementById( 'rsh-api-keys-config' );
const root = document.getElementById( 'rsh-api-keys-root' );

if ( configEl && root ) {
	const config = JSON.parse( configEl.textContent );
	let keys = config.keys || [];
	let lastGeneratedKey = null;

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

	function renderGeneratedKeyBox() {
		if ( ! lastGeneratedKey ) {
			return null;
		}

		const box = document.createElement( 'div' );
		box.className = 'notice notice-success rsh-generated-key-box';
		box.innerHTML = `
			<p>${ config.i18n.copySecret }</p>
			<p style="display:flex;gap:8px;align-items:center;">
				<input type="text" class="rsh-generated-key-input" readonly style="font-family:monospace;flex:1;" />
				<button type="button" class="button rsh-copy-key-btn">${ config.i18n.copy }</button>
				<button type="button" class="button rsh-dismiss-key-btn">${ config.i18n.dismiss }</button>
			</p>
		`;

		const input = box.querySelector( '.rsh-generated-key-input' );
		input.value = lastGeneratedKey;
		input.addEventListener( 'click', () => input.select() );

		box.querySelector( '.rsh-dismiss-key-btn' ).addEventListener( 'click', () => {
			lastGeneratedKey = null;
			render();
		} );

		const copyBtn = box.querySelector( '.rsh-copy-key-btn' );
		copyBtn.addEventListener( 'click', async () => {
			try {
				await navigator.clipboard.writeText( lastGeneratedKey );
				copyBtn.textContent = config.i18n.copied;
				setTimeout( () => {
					copyBtn.textContent = config.i18n.copy;
				}, 2000 );
			} catch ( error ) {
				input.select();
			}
		} );

		return box;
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
			} else {
				const deleteBtn = document.createElement( 'button' );
				deleteBtn.type = 'button';
				deleteBtn.className = 'button-link-delete';
				deleteBtn.textContent = 'Eliminar';
				deleteBtn.addEventListener( 'click', () => onDelete( key.id ) );
				actionsCell.appendChild( deleteBtn );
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
					<th>Ubicación precisa</th>
					<td>
						<label>
							<input type="checkbox" name="reveal_precise_location" />
							Esta key puede ver <code>lat</code>/<code>lng</code> exactos en <code>/properties</code>. Sin marcar, esos dos campos se omiten de la respuesta.
						</label>
					</td>
				</tr>
			</table>
			<p><button type="submit" class="button button-primary">Generar key</button></p>
			<p class="rsh-key-error" role="alert"></p>
		`;

		form.addEventListener( 'submit', onSubmit );

		return form;
	}

	async function onSubmit( event ) {
		event.preventDefault();

		const form = event.target;
		const errorEl = form.querySelector( '.rsh-key-error' );
		errorEl.textContent = '';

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
			lastGeneratedKey = result.data.key;
			render();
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
				lastGeneratedKey = null;
				render();
			}
		} catch ( error ) {
			window.alert( config.i18n.genericError );
		}
	}

	async function onDelete( id ) {
		if ( ! window.confirm( config.i18n.confirmDelete ) ) {
			return;
		}

		try {
			const result = await callAjax( 'rsh_delete_api_key', { id } );

			if ( result.success ) {
				keys = result.data.keys;
				lastGeneratedKey = null;
				render();
			}
		} catch ( error ) {
			window.alert( config.i18n.genericError );
		}
	}

	function render() {
		root.innerHTML = '';

		const generatedBox = renderGeneratedKeyBox();
		if ( generatedBox ) {
			root.appendChild( generatedBox );
		}

		root.appendChild( renderTable() );
		root.appendChild( renderForm() );
	}

	render();
}
