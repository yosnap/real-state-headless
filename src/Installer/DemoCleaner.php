<?php
/**
 * Deletes ONLY what the installer created — posts/attachments/users
 * carrying an `_external_id`/`rsh_external_id` value prefixed with
 * `BatchInstaller::EXTERNAL_ID_PREFIX`. Never touches anything else.
 *
 * @package RealStateHeadless
 */

namespace RealStateHeadless\Installer;

use RealStateHeadless\PostTypes\Properties;
use RealStateHeadless\PostTypes\Agents;
use RealStateHeadless\PostTypes\Reviews;

defined( 'ABSPATH' ) || exit;

class DemoCleaner {

	/**
	 * @return array{deleted_posts:int,deleted_attachments:int,deleted_users:int}
	 */
	public function clean(): array {
		$deleted_posts       = 0;
		$deleted_attachments = 0;

		foreach ( array( Properties::POST_TYPE, Agents::POST_TYPE, Reviews::POST_TYPE ) as $post_type ) {
			foreach ( self::demo_post_ids( $post_type ) as $post_id ) {
				$deleted_attachments += $this->delete_attachments_of( $post_id );

				if ( wp_delete_post( $post_id, true ) ) {
					++$deleted_posts;
				}
			}
		}

		$deleted_users = $this->delete_demo_users();

		( new BatchInstaller() )->reset_state();

		return array(
			'deleted_posts'       => $deleted_posts,
			'deleted_attachments' => $deleted_attachments,
			'deleted_users'       => $deleted_users,
		);
	}

	/**
	 * @return int[]
	 */
	private static function demo_post_ids( string $post_type ): array {
		$posts = get_posts(
			array(
				'post_type'      => $post_type,
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_query'     => array(
					array(
						'key'     => '_external_id',
						'value'   => BatchInstaller::EXTERNAL_ID_PREFIX,
						'compare' => 'LIKE',
					),
				),
			)
		);

		return array_map( 'absint', $posts );
	}

	private function delete_attachments_of( int $post_id ): int {
		$attachments = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'any',
				'post_parent'    => $post_id,
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		);

		$count = 0;
		foreach ( $attachments as $attachment_id ) {
			if ( wp_delete_attachment( (int) $attachment_id, true ) ) {
				++$count;
			}
		}

		return $count;
	}

	private function delete_demo_users(): int {
		require_once ABSPATH . 'wp-admin/includes/user.php';

		$users = get_users(
			array(
				'meta_key'   => 'rsh_external_id',
				'meta_value' => BatchInstaller::EXTERNAL_ID_PREFIX,
				'meta_compare' => 'LIKE',
				'fields'     => 'ID',
			)
		);

		$count = 0;
		foreach ( $users as $user_id ) {
			if ( wp_delete_user( (int) $user_id ) ) {
				++$count;
			}
		}

		return $count;
	}
}
