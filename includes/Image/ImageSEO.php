<?php
/**
 * Image SEO and Missing ALT Text Scanner for Gitysoft SEO.
 *
 * @package Gitysoft\SEO\Image
 */

namespace Gitysoft\SEO\Image;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class ImageSEO
 */
class ImageSEO {

	/**
	 * Initialize image SEO hooks.
	 *
	 * @return void
	 */
	public static function init() {
		// Automatically add image attributes if configured.
		add_filter( 'the_content', array( __CLASS__, 'filter_content_images' ), 20 );
	}

	/**
	 * Scan library for images missing ALT text.
	 *
	 * @param int $limit Maximum records.
	 * @param int $offset Offset.
	 * @return array
	 */
	public static function scan_missing_alt( $limit = 50, $offset = 0 ) {
		$query_args = array(
			'post_type'      => 'attachment',
			'post_mime_type' => 'image',
			'post_status'    => 'inherit',
			'posts_per_page' => $limit,
			'offset'         => $offset,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			'meta_query'     => array(
				'relation' => 'OR',
				array(
					'key'     => '_wp_attachment_image_alt',
					'value'   => '',
					'compare' => '=',
				),
				array(
					'key'     => '_wp_attachment_image_alt',
					'compare' => 'NOT EXISTS',
				),
			),
		);

		$images = get_posts( $query_args );
		$list   = array();

		foreach ( $images as $img ) {
			$list[] = array(
				'id'        => $img->ID,
				'title'     => $img->post_title,
				'filename'  => basename( get_attached_file( $img->ID ) ),
				'url'       => wp_get_attachment_url( $img->ID ),
				'thumbnail' => wp_get_attachment_thumb_url( $img->ID ),
				'date'      => get_the_date( 'Y-m-d', $img ),
			);
		}

		return $list;
	}

	/**
	 * Update an attachment's ALT text.
	 *
	 * @param int    $attachment_id Attachment ID.
	 * @param string $alt_text ALT text.
	 * @return bool
	 */
	public static function update_alt( $attachment_id, $alt_text ) {
		return (bool) update_post_meta( $attachment_id, '_wp_attachment_image_alt', sanitize_text_field( $alt_text ) );
	}

	/**
	 * Filter content to ensure decorative tags or alt attributes are present.
	 *
	 * @param string $content HTML content.
	 * @return string
	 */
	public static function filter_content_images( $content ) {
		if ( empty( $content ) || ! is_singular() ) {
			return $content;
		}

		// Ensure <img> tags without alt attribute receive alt="".
		return preg_replace( '/<img((?![^>]*\balt=)[^>]*)>/i', '<img$1 alt="" role="presentation">', $content );
	}
}
