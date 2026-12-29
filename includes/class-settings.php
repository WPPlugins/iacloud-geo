<?php
/**
 * Settings storage: one option, same format in the free and Pro versions,
 * so nothing is lost when upgrading.
 *
 * @package IacloudGeo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings helper.
 */
class IACAIV_Settings {

	const OPTION = 'iacaiv_settings';

	/**
	 * Cached settings.
	 *
	 * @var array|null
	 */
	private static $cache = null;

	/**
	 * Days of the week (schema.org names).
	 *
	 * @return array
	 */
	public static function days() {
		return array(
			'Monday'    => __( 'Monday', 'iacloud-geo' ),
			'Tuesday'   => __( 'Tuesday', 'iacloud-geo' ),
			'Wednesday' => __( 'Wednesday', 'iacloud-geo' ),
			'Thursday'  => __( 'Thursday', 'iacloud-geo' ),
			'Friday'    => __( 'Friday', 'iacloud-geo' ),
			'Saturday'  => __( 'Saturday', 'iacloud-geo' ),
			'Sunday'    => __( 'Sunday', 'iacloud-geo' ),
		);
	}

	/**
	 * Default business card.
	 *
	 * @return array
	 */
	public static function business_defaults() {
		return array(
			'type'        => 'LocalBusiness',
			'name'        => '',
			'activity'    => '',
			'description' => '',
			'phone'       => '',
			'whatsapp'    => '',
			'email'       => '',
			'street'      => '',
			'city'        => '',
			'postal'      => '',
			'region'      => '',
			'country'     => 'ES',
			'area'        => '',
			'services'    => '',
			// Day keys without translation: this runs before translations load.
			'hours'       => array_fill_keys( array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday' ), '' ),
			'price'       => '',
			'logo'        => '',
			'image'       => '',
			'same_as'     => '',
			'lat'         => '',
			'lng'         => '',
		);
	}

	/**
	 * Default values (free and Pro).
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'business'       => self::business_defaults(),
			'schema_enabled' => 1,
			'bots'           => array(),
			'questions'      => array(),
			'track_visits'   => 1,
			// Pro.
			'report_brand'   => '',
			'report_logo'    => '',
			'report_color'   => '#0f766e',
			'log_crawlers'   => 0,
		);
	}

	/**
	 * All settings merged with the defaults.
	 *
	 * @return array
	 */
	public static function all() {
		if ( null === self::$cache ) {
			$saved = get_option( self::OPTION, array() );
			$saved = is_array( $saved ) ? $saved : array();
			$all   = wp_parse_args( $saved, self::defaults() );

			$all['business']          = wp_parse_args( is_array( $all['business'] ) ? $all['business'] : array(), self::business_defaults() );
			$all['business']['hours'] = wp_parse_args( is_array( $all['business']['hours'] ) ? $all['business']['hours'] : array(), self::business_defaults()['hours'] );
			self::$cache              = $all;
		}
		return self::$cache;
	}

	/**
	 * One setting.
	 *
	 * @param string $key Key.
	 * @return mixed
	 */
	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/**
	 * Saves some keys (already sanitized) on top of the current settings.
	 *
	 * @param array $values Values.
	 */
	public static function update( array $values ) {
		$all = self::all();
		foreach ( $values as $key => $value ) {
			$all[ $key ] = $value;
		}
		update_option( self::OPTION, $all, false );
		self::$cache = null;
	}

	/**
	 * Sanitizes a color (hex) or returns the fallback.
	 *
	 * @param mixed  $value    Value.
	 * @param string $fallback Fallback.
	 * @return string
	 */
	public static function color( $value, $fallback = '' ) {
		$color = sanitize_hex_color( is_string( $value ) ? $value : '' );
		return $color ? $color : $fallback;
	}

	/**
	 * Sanitizes the business card sent from the form.
	 *
	 * @param array $raw Raw values (unslashed).
	 * @return array
	 */
	public static function sanitize_business( array $raw ) {
		$out   = self::business_defaults();
		$types = array_keys( IACAIV_Business::types() );

		$out['type'] = isset( $raw['type'] ) && in_array( $raw['type'], $types, true ) ? $raw['type'] : 'LocalBusiness';

		foreach ( array( 'name', 'activity', 'phone', 'whatsapp', 'street', 'city', 'postal', 'region', 'area', 'price' ) as $key ) {
			$out[ $key ] = isset( $raw[ $key ] ) ? sanitize_text_field( $raw[ $key ] ) : '';
		}
		$out['country']     = isset( $raw['country'] ) ? strtoupper( substr( preg_replace( '/[^A-Za-z]/', '', $raw['country'] ), 0, 2 ) ) : 'ES';
		$out['email']       = isset( $raw['email'] ) ? sanitize_email( $raw['email'] ) : '';
		$out['description'] = isset( $raw['description'] ) ? sanitize_textarea_field( $raw['description'] ) : '';
		$out['services']    = isset( $raw['services'] ) ? sanitize_textarea_field( $raw['services'] ) : '';
		$out['logo']        = isset( $raw['logo'] ) ? esc_url_raw( $raw['logo'] ) : '';
		$out['image']       = isset( $raw['image'] ) ? esc_url_raw( $raw['image'] ) : '';

		$links = array();
		if ( isset( $raw['same_as'] ) ) {
			foreach ( preg_split( '/\R/', (string) $raw['same_as'] ) as $line ) {
				$url = esc_url_raw( trim( $line ), array( 'http', 'https' ) );
				if ( $url ) {
					$links[] = $url;
				}
			}
		}
		$out['same_as'] = implode( "\n", array_unique( $links ) );

		foreach ( array( 'lat', 'lng' ) as $key ) {
			$value       = isset( $raw[ $key ] ) ? str_replace( ',', '.', trim( (string) $raw[ $key ] ) ) : '';
			$out[ $key ] = is_numeric( $value ) ? (string) round( (float) $value, 6 ) : '';
		}

		foreach ( array_keys( self::days() ) as $day ) {
			$value               = isset( $raw['hours'][ $day ] ) ? sanitize_text_field( $raw['hours'][ $day ] ) : '';
			$out['hours'][ $day ] = $value;
		}
		return $out;
	}

	/**
	 * Lines of a textarea value, trimmed and without empty lines.
	 *
	 * @param string $value Value.
	 * @return string[]
	 */
	public static function lines( $value ) {
		$lines = array_map( 'trim', preg_split( '/\R/', (string) $value ) );
		return array_values( array_filter( $lines, 'strlen' ) );
	}
}
