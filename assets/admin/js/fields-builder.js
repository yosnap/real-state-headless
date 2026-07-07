/**
 * Custom Fields Builder admin UI. Native ES module, no bundler.
 */

const configEl = document.getElementById( 'rsh-fields-builder-config' );
const root = document.getElementById( 'rsh-fields-builder-root' );

if ( configEl && root ) {
	const config = JSON.parse( configEl.textContent );
	let definitions = Object.values( config.definitions || {} );

	async function callAjax( action, payload ) {
		const body = new URLSearchParams();
		body.set( 'action', action );
		body.set( 'nonce', config.nonce );

		for ( const [ key, value ] of Object.entries( payload ) ) {
			if ( Array.isArray( value ) ) {
				value.forEach( ( item ) => body.append( `${ key }[]`, item ) );
			} else {
				body.set( key, value );
			}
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
		table.className = 'widefat striped rsh-fields-table';
		table.innerHTML = `
			<thead>
				<tr>
					<th>Nombre</th>
					<th>Etiqueta</th>
					<th>Tipo</th>
					<th></th>
				</tr>
			</thead>
			<tbody></tbody>
		`;

		const tbody = table.querySelector( 'tbody' );

		if ( 0 === definitions.length ) {
			tbody.innerHTML = '<tr><td colspan="4">Todavía no hay campos personalizados.</td></tr>';
		}

		definitions.forEach( ( def ) => {
			const row = document.createElement( 'tr' );

			const nameCell = document.createElement( 'td' );
			nameCell.textContent = def.key;

			const labelCell = document.createElement( 'td' );
			labelCell.textContent = def.label;

			const typeCell = document.createElement( 'td' );
			typeCell.textContent = def.type;

			const actionsCell = document.createElement( 'td' );
			const deleteBtn = document.createElement( 'button' );
			deleteBtn.type = 'button';
			deleteBtn.className = 'button-link-delete';
			deleteBtn.textContent = 'Eliminar';
			deleteBtn.addEventListener( 'click', () => onDelete( def.key ) );
			actionsCell.appendChild( deleteBtn );

			row.append( nameCell, labelCell, typeCell, actionsCell );
			tbody.appendChild( row );
		} );

		return table;
	}

	function renderForm() {
		const form = document.createElement( 'form' );
		form.className = 'rsh-fields-form';
		form.innerHTML = `
			<h2>Añadir campo</h2>
			<table class="form-table">
				<tr>
					<th><label for="rsh-field-key">Nombre (slug)</label></th>
					<td><input type="text" id="rsh-field-key" name="key" required pattern="[a-z0-9_]+" maxlength="32" /></td>
				</tr>
				<tr>
					<th><label for="rsh-field-label">Etiqueta</label></th>
					<td><input type="text" id="rsh-field-label" name="label" required /></td>
				</tr>
				<tr>
					<th><label for="rsh-field-type">Tipo</label></th>
					<td>
						<select id="rsh-field-type" name="type">
							${ config.types.map( ( type ) => `<option value="${ type }">${ type }</option>` ).join( '' ) }
						</select>
					</td>
				</tr>
				<tr class="rsh-field-choices-row" hidden>
					<th><label for="rsh-field-choices">Opciones (una por línea)</label></th>
					<td><textarea id="rsh-field-choices" name="choices" rows="4"></textarea></td>
				</tr>
			</table>
			<p><button type="submit" class="button button-primary">Guardar campo</button></p>
			<p class="rsh-field-error" role="alert"></p>
		`;

		const typeSelect = form.querySelector( '#rsh-field-type' );
		const choicesRow = form.querySelector( '.rsh-field-choices-row' );
		typeSelect.addEventListener( 'change', () => {
			choicesRow.hidden = 'select' !== typeSelect.value;
		} );

		form.addEventListener( 'submit', onSubmit );

		return form;
	}

	async function onSubmit( event ) {
		event.preventDefault();

		const form = event.target;
		const errorEl = form.querySelector( '.rsh-field-error' );
		errorEl.textContent = '';

		const key = form.key.value.trim().toLowerCase();
		const label = form.label.value.trim();
		const type = form.type.value;
		const choices = form.choices.value
			.split( '\n' )
			.map( ( line ) => line.trim() )
			.filter( Boolean );

		if ( config.reservedKeys.includes( key ) ) {
			errorEl.textContent = 'Ese nombre ya lo usa un campo predefinido.';
			return;
		}

		try {
			const result = await callAjax( 'rsh_save_field_def', { key, label, type, choices } );

			if ( ! result.success ) {
				errorEl.textContent = result.data?.message || config.i18n.saveError;
				return;
			}

			definitions = Object.values( result.data.definitions );
			render();
		} catch ( error ) {
			errorEl.textContent = config.i18n.saveError;
		}
	}

	async function onDelete( key ) {
		if ( ! window.confirm( config.i18n.confirmDelete ) ) {
			return;
		}

		try {
			const result = await callAjax( 'rsh_delete_field_def', { key } );

			if ( result.success ) {
				definitions = Object.values( result.data.definitions );
				render();
			}
		} catch ( error ) {
			window.alert( config.i18n.saveError );
		}
	}

	function render() {
		root.innerHTML = '';
		root.appendChild( renderTable() );
		root.appendChild( renderForm() );
	}

	render();
}
