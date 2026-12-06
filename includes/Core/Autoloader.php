<?php
/**
 * PSR-4 Autoloader for Gitysoft SEO.
 *
 * @package Gitysoft\SEO\Core
 */

namespace Gitysoft\SEO\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Autoloader
 */
class Autoloader {

	/**
	 * Register the autoloader.
	 *
	 * @return void
	 */
	public static function register() {
		spl_autoload_register( array( __CLASS__, 'autoload' ) );
	}

	/**
	 * Autoload handler.
	 *
	 * @param string $class Class name to load.
	 * @return void
	 */
	public static function autoload( $class ) {
		$prefix = 'Gitysoft\\SEO\\';
		$len    = strlen( $prefix );

		if ( strncmp( $prefix, $class, $len ) !== 0 ) {
			return;
		}

		$relative_class = substr( $class, $len );
		$file           = GSEO_PATH . 'includes/' . str_replace( '\\', '/', $relative_class ) . '.php';

		if ( file_exists( $file ) ) {
			require_once $file;
		}
	}
}
