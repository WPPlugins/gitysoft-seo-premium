<?php
/**
 * Open Graph & Twitter/X Social Card Generator for Gitysoft SEO.
 *
 * @package Gitysoft\SEO\SEO
 */

namespace Gitysoft\SEO\SEO;

use Gitysoft\SEO\Core\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class OpenGraphEngine
 */
class OpenGraphEngine {

	/**
	 * Initialize hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_head', array( __CLASS__, 'render_social_meta' ), 5 );
	}

	/**
	 * Render OpenGraph and Twitter tags.
	 *
	 * @return void
	 */
	public static function render_social_meta() {
		$og_tags = self::get_og_tags();
		if ( empty( $og_tags ) ) {
			return;
		}

		echo "\n<!-- Open Graph & Social Cards - Gitysoft SEO Premium -->\n";
		foreach ( $og_tags as $property => $content ) {
			if ( ! empty( $content ) ) {
				if ( 0 === strpos( $property, 'twitter:' ) ) {
					echo '<meta name="' . esc_attr( $property ) . '" content="' . esc_attr( $content ) . '" />' . "\n";
				} else {
					echo '<meta property="' . esc_attr( $property ) . '" content="' . esc_attr( $content ) . '" />' . "\n";
				}
			}
		}
		echo "<!-- / Social Cards -->\n\n";
	}

	/**
	 * Assemble all OpenGraph & Twitter tags.
	 *
	 * @return array
	 */
	public static function get_og_tags() {
		$tags = array();

		$tags['og:locale']    = get_locale();
		$tags['og:site_name'] = get_bloginfo( 'name' );

		if ( is_singular() ) {
			$post_id = get_the_ID();
			$post    = get_post( $post_id );

			$custom_title = get_post_meta( $post_id, '_gseo_social_title', true );
			$title        = ! empty( $custom_title ) ? $custom_title : get_the_title( $post_id );

			$custom_desc = get_post_meta( $post_id, '_gseo_social_desc', true );
			$desc        = ! empty( $custom_desc ) ? $custom_desc : MetaEngine::get_meta_description();

			$tags['og:type']        = is_front_page() ? 'website' : 'article';
			$tags['og:title']       = $title;
			$tags['og:description'] = $desc;
			$tags['og:url']         = get_permalink( $post_id );

			// Featured or custom image.
			$custom_img = get_post_meta( $post_id, '_gseo_social_image', true );
			if ( ! empty( $custom_img ) ) {
				$tags['og:image'] = $custom_img;
			} elseif ( has_post_thumbnail( $post_id ) ) {
				$tags['og:image'] = get_the_post_thumbnail_url( $post_id, 'large' );
			}

			if ( ! is_front_page() && $post ) {
				$tags['article:published_time'] = get_the_date( 'c', $post );
				$tags['article:modified_time']  = get_the_modified_date( 'c', $post );
			}

			// Twitter card tags.
			$tags['twitter:card']        = ! empty( $tags['og:image'] ) ? 'summary_large_image' : 'summary';
			$tags['twitter:title']       = $title;
			$tags['twitter:description'] = $desc;
			if ( ! empty( $tags['og:image'] ) ) {
				$tags['twitter:image'] = $tags['og:image'];
			}
		} elseif ( is_front_page() || is_home() ) {
			$tags['og:type']             = 'website';
			$tags['og:title']            = get_bloginfo( 'name' );
			$tags['og:description']      = get_bloginfo( 'description' );
			$tags['og:url']              = home_url( '/' );
			$tags['twitter:card']        = 'summary';
			$tags['twitter:title']       = get_bloginfo( 'name' );
			$tags['twitter:description'] = get_bloginfo( 'description' );
		}

		return $tags;
	}
}
