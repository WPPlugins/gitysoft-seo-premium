<?php
/**
 * Security and Permissions Helper for Gitysoft SEO.
 *
 * @package Gitysoft\SEO\Core
 */

namespace Gitysoft\SEO\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Permissions
 */
class Permissions {

	/**
	 * Verify current user can manage SEO settings.
	 *
	 * @return bool
	 */
	public static function can_manage() {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Verify current user can edit post SEO metadata.
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	public static function can_edit_post( $post_id ) {
		return current_user_can( 'edit_post', $post_id );
	}

	/**
	 * REST permission callback for admin endpoints.
	 *
	 * @return bool
	 */
	public static function rest_admin_permission() {
		return self::can_manage();
	}
}
