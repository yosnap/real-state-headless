<?php
/**
 * Validates an uploaded backup's structure before Importer ever touches
 * the database. Rejects unknown post types and oversized payloads.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Backup;

use RealStateHeadless\PostTypes\Properties;
use RealStateHeadless\PostTypes\Agents;
use RealStateHeadless\PostTypes\Reviews;
use RealStateHeadless\Leads\LeadPostType;

defined( 'ABSPATH' ) || exit;

class SchemaValidator {

	private const ALLOWED_POST_TYPES = array(
		Properties::POST_TYPE,
		Agents::POST_TYPE,
		Reviews::POST_TYPE,
		LeadPostType::POST_TYPE,
	);

	private const MAX_POSTS = 5000;

	/**
	 * @param mixed $data
	 * @return true|\WP_Error
	 */
	public static function validate( $data ) {
		if ( ! is_array( $data ) ) {
			return new \WP_Error( 'rsh_invalid_schema', __( 'Formato de backup inválido.', 'real-state-headless' ) );
		}

		if ( empty( $data['version'] ) || ! is_string( $data['version'] ) ) {
			return new \WP_Error( 'rsh_invalid_schema', __( 'Falta la versión del backup.', 'real-state-headless' ) );
		}

		if ( ! isset( $data['posts'] ) || ! is_array( $data['posts'] ) ) {
			return new \WP_Error( 'rsh_invalid_schema', __( 'Falta la lista de posts.', 'real-state-headless' ) );
		}

		if ( count( $data['posts'] ) > self::MAX_POSTS ) {
			return new \WP_Error( 'rsh_invalid_schema', __( 'El backup excede el máximo de posts soportado.', 'real-state-headless' ) );
		}

		foreach ( $data['posts'] as $post ) {
			if ( ! is_array( $post ) ) {
				return new \WP_Error( 'rsh_invalid_schema', __( 'Entrada de post inválida.', 'real-state-headless' ) );
			}

			if ( empty( $post['type'] ) || ! in_array( $post['type'], self::ALLOWED_POST_TYPES, true ) ) {
				return new \WP_Error( 'rsh_invalid_schema', __( 'Tipo de post no soportado en el backup.', 'real-state-headless' ) );
			}

			if ( empty( $post['external_id'] ) || ! is_string( $post['external_id'] ) ) {
				return new \WP_Error( 'rsh_invalid_schema', __( 'Falta external_id en un post.', 'real-state-headless' ) );
			}

			if ( ! isset( $post['title'] ) || ! is_string( $post['title'] ) ) {
				return new \WP_Error( 'rsh_invalid_schema', __( 'Falta título en un post.', 'real-state-headless' ) );
			}

			if ( isset( $post['meta'] ) && ! is_array( $post['meta'] ) ) {
				return new \WP_Error( 'rsh_invalid_schema', __( 'Meta inválida en un post.', 'real-state-headless' ) );
			}
		}

		if ( isset( $data['options'] ) && ! is_array( $data['options'] ) ) {
			return new \WP_Error( 'rsh_invalid_schema', __( 'Opciones inválidas en el backup.', 'real-state-headless' ) );
		}

		return true;
	}
}
