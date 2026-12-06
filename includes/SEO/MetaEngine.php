<?php
/**
 * On-Page Metadata & Head Tag Generator for Gitysoft SEO.
 *
 * @package Gitysoft\SEO\SEO
 */

namespace Gitysoft\SEO\SEO;

use Gitysoft\SEO\Core\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class MetaEngine
 */
class MetaEngine {

	/**
	 * Initialize hooks.
	 *
	 * @return void
	 */
	public static function init() {
		// Document title filter.
		add_filter( 'pre_get_document_title', array( __CLASS__, 'filter_title' ), 15 );

		// Head output for meta description, robots, canonical, and verification.
		add_action( 'wp_head', array( __CLASS__, 'render_head_meta' ), 1 );

		// Register post meta for REST and Gutenberg.
		add_action( 'init', array( __CLASS__, 'register_post_meta' ) );
	}

	/**
	 * Register meta keys for Gutenberg & REST API.
	 *
	 * @return void
	 */
	public static function register_post_meta() {
		$keys = array(
			'_gseo_title'           => 'string',
			'_gseo_description'     => 'string',
			'_gseo_focus_keywords'  => 'string',
			'_gseo_canonical'       => 'string',
			'_gseo_robots_noindex'  => 'boolean',
			'_gseo_robots_nofollow' => 'boolean',
			'_gseo_schema_type'     => 'string',
			'_gseo_social_title'    => 'string',
			'_gseo_social_desc'     => 'string',
			'_gseo_social_image'    => 'string',
		);

		$post_types = get_post_types( array( 'public' => true ) );
		if ( empty( $post_types ) ) {
			$post_types = array( 'post', 'page', 'product' );
		}

		foreach ( $post_types as $pt ) {
			foreach ( $keys as $key => $type ) {
				register_post_meta(
					$pt,
					$key,
					array(
						'show_in_rest'  => true,
						'single'        => true,
						'type'          => $type,
						'auth_callback' => function () {
							return current_user_can( 'edit_posts' );
						},
					)
				);
			}
		}
	}

	/**
	 * Dynamic variable replacer.
	 *
	 * @param string   $template Template with %%var%% tokens.
	 * @param int|null $post_id Post ID.
	 * @return string Processed string.
	 */
	public static function replace_variables( $template, $post_id = null ) {
		if ( empty( $template ) ) {
			return '';
		}

		$post = $post_id ? get_post( $post_id ) : get_queried_object();
		$general = Options::get( 'general' );
		$sep = ! empty( $general['title_separator'] ) ? $general['title_separator'] : '-';

		$title = '';
		$excerpt = '';
		$author = '';
		$date = '';

		if ( $post instanceof \WP_Post ) {
			$title   = get_the_title( $post );
			$excerpt = ! empty( $post->post_excerpt ) ? $post->post_excerpt : wp_trim_words( wp_strip_all_tags( $post->post_content ), 25 );
			$author  = get_the_author_meta( 'display_name', $post->post_author );
			$date    = get_the_date( '', $post );
		}

		$replacements = array(
			'%%title%%'         => $title,
			'%%sitename%%'      => get_bloginfo( 'name' ),
			'%%sitedesc%%'      => get_bloginfo( 'description' ),
			'%%sep%%'           => $sep,
			'%%excerpt%%'       => $excerpt,
			'%%author%%'        => $author,
			'%%date%%'          => $date,
			'%%currentyear%%'   => gmdate( 'Y' ),
			'%%currentmonth%%'  => gmdate( 'F' ),
		);

		return trim( str_replace( array_keys( $replacements ), array_values( $replacements ), $template ) );
	}

	/**
	 * Filter document title.
	 *
	 * @param string $title Existing title.
	 * @return string Filtered title.
	 */
	public static function filter_title( $title ) {
		if ( is_singular() ) {
			$post_id    = get_the_ID();
			$custom_title = get_post_meta( $post_id, '_gseo_title', true );
			if ( ! empty( $custom_title ) ) {
				return esc_html( self::replace_variables( $custom_title, $post_id ) );
			}

			$titles_opts = Options::get( 'titles_meta' );
			$tmpl = is_page() ? $titles_opts['page_title_template'] : $titles_opts['post_title_template'];
			return esc_html( self::replace_variables( $tmpl, $post_id ) );
		}

		if ( is_front_page() || is_home() ) {
			$general = Options::get( 'general' );
			$sep = ! empty( $general['title_separator'] ) ? $general['title_separator'] : '-';
			return esc_html( get_bloginfo( 'name' ) . ' ' . $sep . ' ' . get_bloginfo( 'description' ) );
		}

		return $title;
	}

	/**
	 * Render metadata inside wp_head.
	 *
	 * @return void
	 */
	public static function render_head_meta() {
		echo "\n<!-- This site is optimized with Gitysoft SEO Premium - https://gitysoft.com -->\n";

		// 1. Meta Description.
		$description = self::get_meta_description();
		if ( ! empty( $description ) ) {
			echo '<meta name="description" content="' . esc_attr( $description ) . '" />' . "\n";
		}

		// 2. Robots Meta.
		$robots = self::get_robots_directives();
		if ( ! empty( $robots ) ) {
			echo '<meta name="robots" content="' . esc_attr( implode( ', ', $robots ) ) . '" />' . "\n";
		}

		// 3. Canonical URL.
		$canonical = self::get_canonical_url();
		if ( ! empty( $canonical ) ) {
			echo '<link rel="canonical" href="' . esc_url( $canonical ) . '" />' . "\n";
		}

		// 4. Webmaster Verification Tags.
		$integrations = Options::get( 'integrations' );
		if ( ! empty( $integrations['google_verification'] ) ) {
			echo '<meta name="google-site-verification" content="' . esc_attr( $integrations['google_verification'] ) . '" />' . "\n";
		}
		if ( ! empty( $integrations['bing_verification'] ) ) {
			echo '<meta name="msvalidate.01" content="' . esc_attr( $integrations['bing_verification'] ) . '" />' . "\n";
		}
		if ( ! empty( $integrations['yandex_verification'] ) ) {
			echo '<meta name="yandex-verification" content="' . esc_attr( $integrations['yandex_verification'] ) . '" />' . "\n";
		}
		if ( ! empty( $integrations['baidu_verification'] ) ) {
			echo '<meta name="baidu-site-verification" content="' . esc_attr( $integrations['baidu_verification'] ) . '" />' . "\n";
		}

		echo "<!-- / Gitysoft SEO Premium -->\n\n";
	}

	/**
	 * Retrieve meta description.
	 *
	 * @return string
	 */
	public static function get_meta_description() {
		if ( is_singular() ) {
			$post_id    = get_the_ID();
			$custom_desc = get_post_meta( $post_id, '_gseo_description', true );
			if ( ! empty( $custom_desc ) ) {
				return self::replace_variables( $custom_desc, $post_id );
			}

			$post = get_post( $post_id );
			if ( $post && ! empty( $post->post_excerpt ) ) {
				return wp_strip_all_tags( $post->post_excerpt );
			} elseif ( $post && ! empty( $post->post_content ) ) {
				return wp_trim_words( wp_strip_all_tags( $post->post_content ), 25 );
			}
		}

		if ( is_front_page() || is_home() ) {
			return get_bloginfo( 'description' );
		}

		return '';
	}

	/**
	 * Compute robots directives.
	 *
	 * @return array
	 */
	public static function get_robots_directives() {
		$directives = array( 'max-snippet:-1', 'max-image-preview:large', 'max-video-preview:-1' );
		$titles_opts = Options::get( 'titles_meta' );

		// Check search pages.
		if ( is_search() && ! empty( $titles_opts['noindex_search_pages'] ) ) {
			return array( 'noindex', 'follow' );
		}

		// Check author archives.
		if ( is_author() && ! empty( $titles_opts['noindex_author_archives'] ) ) {
			return array( 'noindex', 'follow' );
		}

		// Check date archives.
		if ( is_date() && ! empty( $titles_opts['noindex_date_archives'] ) ) {
			return array( 'noindex', 'follow' );
		}

		// Check post-level settings.
		if ( is_singular() ) {
			$post_id = get_the_ID();
			$noindex = get_post_meta( $post_id, '_gseo_robots_noindex', true );
			$nofollow = get_post_meta( $post_id, '_gseo_robots_nofollow', true );

			if ( $noindex ) {
				$directives[] = 'noindex';
			} else {
				$directives[] = 'index';
			}

			if ( $nofollow ) {
				$directives[] = 'nofollow';
			} else {
				$directives[] = 'follow';
			}

			return array_unique( $directives );
		}

		return array_merge( array( 'index', 'follow' ), $directives );
	}

	/**
	 * Compute Canonical URL.
	 *
	 * @return string
	 */
	public static function get_canonical_url() {
		if ( is_singular() ) {
			$post_id = get_the_ID();
			$custom  = get_post_meta( $post_id, '_gseo_canonical', true );
			if ( ! empty( $custom ) ) {
				return esc_url_raw( $custom );
			}
			return wp_get_canonical_url( $post_id );
		}

		if ( is_front_page() ) {
			return home_url( '/' );
		}

		return '';
	}
}
