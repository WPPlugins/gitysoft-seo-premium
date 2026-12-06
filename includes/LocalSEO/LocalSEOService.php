<?php
/**
 * Local SEO and Multi-Location Engine for Gitysoft SEO.
 *
 * @package Gitysoft\SEO\LocalSEO
 */

namespace Gitysoft\SEO\LocalSEO;

use Gitysoft\SEO\Core\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class LocalSEOService
 */
class LocalSEOService {

	/**
	 * Initialize Local SEO hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_shortcode( 'gseo_business_info', array( __CLASS__, 'render_business_info_shortcode' ) );
		add_shortcode( 'gseo_opening_hours', array( __CLASS__, 'render_opening_hours_shortcode' ) );
	}

	/**
	 * Render business contact info shortcode.
	 *
	 * @return string HTML output.
	 */
	public static function render_business_info_shortcode() {
		$opts = Options::get( 'local_seo' );
		if ( empty( $opts['business_name'] ) ) {
			return '';
		}

		ob_start();
		?>
		<div class="gseo-local-business-card" style="border: 1px solid #E8E4F2; border-radius: 8px; padding: 1.5rem; background: #fff; font-family: inherit;">
			<h3 style="margin-top: 0; color: #171329;"><?php echo esc_html( $opts['business_name'] ); ?></h3>
			<p style="margin: 0.25rem 0; color: #4B5563;">
				<?php echo esc_html( $opts['street_address'] ); ?><br>
				<?php echo esc_html( $opts['city'] . ', ' . $opts['region'] . ' ' . $opts['postal_code'] ); ?><br>
				<?php echo esc_html( $opts['country'] ); ?>
			</p>
			<?php if ( ! empty( $opts['phone'] ) ) : ?>
				<p style="margin: 0.5rem 0 0 0;">
					<strong><?php esc_html_e( 'Phone:', 'gitysoft-seo-premium' ); ?></strong>
					<a href="tel:<?php echo esc_attr( $opts['phone'] ); ?>" style="color: #7039f9; text-decoration: none;"><?php echo esc_html( $opts['phone'] ); ?></a>
				</p>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Render business opening hours shortcode.
	 *
	 * @return string HTML output.
	 */
	public static function render_opening_hours_shortcode() {
		$opts = Options::get( 'local_seo' );
		if ( empty( $opts['opening_hours'] ) || ! is_array( $opts['opening_hours'] ) ) {
			return '';
		}

		ob_start();
		?>
		<div class="gseo-opening-hours" style="border: 1px solid #E8E4F2; border-radius: 8px; padding: 1rem 1.5rem; background: #fff;">
			<h4 style="margin-top: 0; color: #171329;"><?php esc_html_e( 'Opening Hours', 'gitysoft-seo-premium' ); ?></h4>
			<ul style="list-style: none; padding: 0; margin: 0;">
				<?php foreach ( $opts['opening_hours'] as $day => $hours ) : ?>
					<li style="display: flex; justify-content: space-between; padding: 0.35rem 0; border-bottom: 1px dashed #E8E4F2; font-size: 0.95rem;">
						<span style="text-transform: capitalize; font-weight: 500;"><?php echo esc_html( $day ); ?></span>
						<span style="color: #6B7280;"><?php echo esc_html( $hours ); ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php
		return ob_get_clean();
	}
}
