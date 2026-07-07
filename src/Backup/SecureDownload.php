<?php
/**
 * Stores an export as a uuid-named file in a protected, non-listable
 * `uploads/rsh-backups/` directory and streams it exactly once (deleted
 * right after) via an authenticated admin-ajax request. Never a public URL.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Backup;

defined( 'ABSPATH' ) || exit;

class SecureDownload {

	private static function dir(): string {
		$dir = trailingslashit( wp_upload_dir()['basedir'] ) . 'rsh-backups/';

		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
		}

		if ( ! file_exists( $dir . 'index.php' ) ) {
			file_put_contents( $dir . 'index.php', "<?php\n// Silence is golden.\n" );
		}

		if ( ! file_exists( $dir . '.htaccess' ) ) {
			file_put_contents(
				$dir . '.htaccess',
				"<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n"
			);
		}

		return $dir;
	}

	public static function store( string $contents ): string {
		$token = wp_generate_uuid4();
		file_put_contents( self::dir() . $token . '.json', $contents );

		return $token;
	}

	/**
	 * Echoes the file and exits with proper download headers. Returns
	 * false (without echoing anything) if the token doesn't resolve to a
	 * real file — `basename()` also blocks path traversal in `$token`.
	 */
	public static function stream_and_delete( string $token ): bool {
		$path = self::dir() . basename( $token ) . '.json';

		if ( ! file_exists( $path ) ) {
			return false;
		}

		nocache_headers();
		header( 'Content-Type: application/json' );
		header( 'Content-Disposition: attachment; filename="real-state-headless-backup-' . gmdate( 'Y-m-d' ) . '.json"' );
		header( 'Content-Length: ' . filesize( $path ) );
		readfile( $path ); // phpcs:ignore -- streamed download, not HTML output.

		wp_delete_file( $path );

		return true;
	}

	/**
	 * Deletes stray export files older than `$max_age` — a download that
	 * never completed (browser closed, network error) would otherwise
	 * leave a UUID-named file (potentially containing Lead PII) on disk
	 * indefinitely; `.htaccess` alone doesn't help on non-Apache servers.
	 * Scheduled hourly via WP-Cron by `BackupPage`.
	 */
	public static function purge_expired( int $max_age = HOUR_IN_SECONDS ): int {
		$deleted = 0;

		foreach ( glob( self::dir() . '*.json' ) ?: array() as $file ) {
			if ( is_file( $file ) && ( time() - (int) filemtime( $file ) ) > $max_age ) {
				wp_delete_file( $file );
				++$deleted;
			}
		}

		return $deleted;
	}
}
