<?php
/**
 * Serves `GET /docs` as a self-contained HTML page (inline CSS/JS, no CDN,
 * no external assets) that renders the real `/openapi.json` document.
 *
 * NOTE: the plan called for vendoring the official `swagger-ui-dist`
 * package under `assets/vendor/swagger-ui/`. This environment has no
 * network/npm access to fetch that third-party bundle, so this ships a
 * small hand-written offline viewer instead — same goal (browsable,
 * CDN-free API docs), not a drop-in replacement for the real Swagger UI.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Api;

defined( 'ABSPATH' ) || exit;

class SwaggerUi {

	public function register(): void {
		add_filter( 'rest_pre_serve_request', array( $this, 'maybe_serve' ), 10, 4 );
	}

	/**
	 * @param bool             $served
	 * @param mixed            $result
	 * @param \WP_REST_Request $request
	 * @return bool
	 */
	public function maybe_serve( $served, $result, $request ) {
		if ( '/' . Router::NAMESPACE . '/docs' !== $request->get_route() ) {
			return $served;
		}

		header( 'Content-Type: text/html; charset=utf-8' );
		echo self::render_html(); // phpcs:ignore -- static HTML, no user input.

		return true;
	}

	private static function render_html(): string {
		$openapi_url = esc_url_raw( rest_url( Router::NAMESPACE . '/openapi.json' ) );

		return '<!doctype html><html lang="es"><head><meta charset="utf-8">'
			. '<title>Real State Headless API — Docs</title>'
			. '<meta name="viewport" content="width=device-width, initial-scale=1">'
			. '<style>' . self::css() . '</style>'
			. '</head><body>'
			. '<div id="rsh-docs-root"><p>Cargando documentación…</p></div>'
			. '<script type="module">' . self::js( $openapi_url ) . '</script>'
			. '</body></html>';
	}

	private static function css(): string {
		return 'body{font-family:-apple-system,Segoe UI,sans-serif;margin:0;padding:2rem;max-width:960px;margin-inline:auto;color:#1e1e1e}'
			. 'h1{margin-top:0}'
			. '.rsh-route{border:1px solid #ddd;border-radius:8px;padding:1rem;margin-bottom:1rem}'
			. '.rsh-route h3{margin:0 0 .5rem;font-family:monospace}'
			. '.rsh-method{display:inline-block;background:#2271b1;color:#fff;padding:.15rem .5rem;border-radius:4px;font-size:.8rem;margin-right:.5rem}'
			. 'pre{background:#f6f7f7;padding:1rem;overflow-x:auto;border-radius:6px}';
	}

	private static function js( string $openapi_url ): string {
		return "const root = document.getElementById('rsh-docs-root');\n"
			. "fetch(" . wp_json_encode( $openapi_url ) . ")\n"
			. "\t.then((r) => r.json())\n"
			. "\t.then((spec) => {\n"
			. "\t\troot.innerHTML = '';\n"
			. "\t\tconst h1 = document.createElement('h1');\n"
			. "\t\th1.textContent = spec.info?.title || 'API Docs';\n"
			. "\t\troot.appendChild(h1);\n"
			. "\t\tObject.entries(spec.paths || {}).forEach(([path, methods]) => {\n"
			. "\t\t\tObject.entries(methods).forEach(([method, def]) => {\n"
			. "\t\t\t\tconst section = document.createElement('div');\n"
			. "\t\t\t\tsection.className = 'rsh-route';\n"
			. "\t\t\t\tconst title = document.createElement('h3');\n"
			. "\t\t\t\ttitle.innerHTML = '<span class=\"rsh-method\">' + method.toUpperCase() + '</span>' + path;\n"
			. "\t\t\t\tsection.appendChild(title);\n"
			. "\t\t\t\tconst summary = document.createElement('p');\n"
			. "\t\t\t\tsummary.textContent = def.summary || '';\n"
			. "\t\t\t\tsection.appendChild(summary);\n"
			. "\t\t\t\tconst pre = document.createElement('pre');\n"
			. "\t\t\t\tpre.textContent = JSON.stringify(def, null, 2);\n"
			. "\t\t\t\tsection.appendChild(pre);\n"
			. "\t\t\t\troot.appendChild(section);\n"
			. "\t\t\t});\n"
			. "\t\t});\n"
			. "\t})\n"
			. "\t.catch(() => { root.textContent = 'No se pudo cargar /openapi.json'; });\n";
	}
}
