<?php
/**
 * Answer Engine Optimization (AEO/GEO) and AI Crawler Firewall for Gitysoft SEO.
 *
 * @package Gitysoft\SEO\AEO
 */

namespace Gitysoft\SEO\AEO;

use Gitysoft\SEO\Core\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class AEOService
 */
class AEOService {

	/**
	 * Initialize rewrite rules and hooks.
	 *
	 * @return void
	 */
	public static function init() {
		// Virtual routes for llms.txt and llms-full.txt.
		add_action( 'init', array( __CLASS__, 'register_rewrites' ) );
		add_filter( 'query_vars', array( __CLASS__, 'register_query_vars' ) );
		add_action( 'template_redirect', array( __CLASS__, 'render_llms_txt' ) );

		// Filter robots.txt to output AI crawler directives.
		add_filter( 'robots_txt', array( __CLASS__, 'filter_robots_txt' ), 20, 2 );
	}

	/**
	 * Register virtual rewrites.
	 *
	 * @return void
	 */
	public static function register_rewrites() {
		add_rewrite_rule(
			'^llms\.txt$',
			'index.php?gseo_llms=summary',
			'top'
		);

		add_rewrite_rule(
			'^llms-full\.txt$',
			'index.php?gseo_llms=full',
			'top'
		);
	}

	/**
	 * Register query variables.
	 *
	 * @param array $vars Public query vars.
	 * @return array
	 */
	public static function register_query_vars( $vars ) {
		$vars[] = 'gseo_llms';
		return $vars;
	}

	/**
	 * Render llms.txt or llms-full.txt.
	 *
	 * @return void
	 */
	public static function render_llms_txt() {
		$mode = get_query_var( 'gseo_llms' );
		if ( empty( $mode ) ) {
			return;
		}

		$opts = Options::get( 'aeo' );
		if ( empty( $opts['llms_txt_enabled'] ) ) {
			return;
		}

		if ( ! headers_sent() ) {
			header( 'HTTP/1.1 200 OK' );
			header( 'Content-Type: text/plain; charset=utf-8' );
		}

		$site_name = get_bloginfo( 'name' );
		$site_desc = get_bloginfo( 'description' );
		$site_url  = home_url( '/' );

		echo "# " . esc_html( $site_name ) . "\n\n";
		echo "> " . esc_html( $opts['brand_summary'] ? $opts['brand_summary'] : $site_desc ) . "\n\n";

		if ( ! empty( $opts['key_topics'] ) ) {
			echo "## Key Topics\n\n";
			echo esc_html( $opts['key_topics'] ) . "\n\n";
		}

		echo "## Core Pages\n\n";

		$posts = get_posts(
			array(
				'post_type'      => array( 'page', 'post' ),
				'post_status'    => 'publish',
				'posts_per_page' => ( 'full' === $mode ) ? 100 : 30,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);

		foreach ( $posts as $post ) {
			$title = get_the_title( $post );
			$link  = get_permalink( $post );
			$excerpt = ! empty( $post->post_excerpt ) ? $post->post_excerpt : wp_trim_words( wp_strip_all_tags( $post->post_content ), 20 );

			echo "- [" . esc_html( $title ) . "](" . esc_url( $link ) . "): " . esc_html( $excerpt ) . "\n";

			if ( 'full' === $mode ) {
				echo "\n```text\n";
				echo esc_html( wp_strip_all_tags( $post->post_content ) ) . "\n";
				echo "```\n\n";
			}
		}

		exit;
	}

	/**
	 * Inject AI Bot crawler rules into robots.txt.
	 *
	 * @param string $output Existing robots.txt output.
	 * @param bool   $public Whether blog is public.
	 * @return string
	 */
	public static function filter_robots_txt( $output, $public ) {
		if ( ! $public ) {
			return $output;
		}

		$opts = Options::get( 'aeo' );
		$rules = ! empty( $opts['ai_crawler_rules'] ) ? (array) $opts['ai_crawler_rules'] : array();

		if ( empty( $rules ) ) {
			return $output;
		}

		$ai_output = "\n# Gitysoft SEO Premium - AI Crawler Directives\n";
		foreach ( $rules as $bot => $policy ) {
			$bot_clean = sanitize_text_field( $bot );
			$ai_output .= "User-agent: {$bot_clean}\n";
			if ( 'disallow' === strtolower( $policy ) ) {
				$ai_output .= "Disallow: /\n";
			} else {
				$ai_output .= "Allow: /\n";
			}
		}

		// Also mention llms.txt link.
		if ( ! empty( $opts['llms_txt_enabled'] ) ) {
			$ai_output .= "\n# AI Search Knowledge File\n";
			$ai_output .= "# llms.txt: " . home_url( '/llms.txt' ) . "\n";
		}

		return $output . $ai_output;
	}
}
