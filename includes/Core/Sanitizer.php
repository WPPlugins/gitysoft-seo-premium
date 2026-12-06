<?php
/**
 * Data Sanitization and Validation Engine for Gitysoft SEO.
 *
 * @package Gitysoft\SEO\Core
 */

namespace Gitysoft\SEO\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Sanitizer
 */
class Sanitizer {

	/**
	 * Sanitize text field, stripping tags and unwanted characters.
	 *
	 * @param string $input Raw input.
	 * @return string Sanitized text.
	 */
	public static function clean_text( $input ) {
		return sanitize_text_field( wp_unslash( $input ) );
	}

	/**
	 * Sanitize multiline textarea / description field.
	 *
	 * @param string $input Raw textarea.
	 * @return string Sanitized textarea.
	 */
	public static function clean_textarea( $input ) {
		return sanitize_textarea_field( wp_unslash( $input ) );
	}

	/**
	 * Sanitize URL with protocol check.
	 *
	 * @param string $url Raw URL.
	 * @return string Sanitized URL.
	 */
	public static function clean_url( $url ) {
		return esc_url_raw( trim( $url ) );
	}

	/**
	 * Sanitize JSON or array of schema structures.
	 *
	 * @param mixed $data Array or JSON string.
	 * @return array
	 */
	public static function clean_array_recursive( $data ) {
		if ( ! is_array( $data ) ) {
			return array();
		}

		$cleaned = array();
		foreach ( $data as $key => $value ) {
			$clean_key = sanitize_key( $key );
			if ( is_array( $value ) ) {
				$cleaned[ $clean_key ] = self::clean_array_recursive( $value );
			} elseif ( is_numeric( $value ) ) {
				$cleaned[ $clean_key ] = $value + 0;
			} elseif ( is_bool( $value ) ) {
				$cleaned[ $clean_key ] = (bool) $value;
			} else {
				$cleaned[ $clean_key ] = sanitize_text_field( $value );
			}
		}
		return $cleaned;
	}

	/**
	 * Validate HTTP status code for redirects.
	 *
	 * @param int $code Status code.
	 * @return int Valid status code (fallback 301).
	 */
	public static function validate_redirect_code( $code ) {
		$allowed = array( 301, 302, 307, 410, 451 );
		$code    = (int) $code;
		return in_array( $code, $allowed, true ) ? $code : 301;
	}
}
