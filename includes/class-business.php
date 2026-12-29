<?php
/**
 * Business card: structured data (schema.org) that Google and AI understand,
 * and a [iacaiv_business_card] shortcode that shows the same data as text.
 *
 * If Yoast SEO or Rank Math are active, the card is added to their own graph
 * instead of printing a second, repeated one.
 *
 * @package IacloudGeo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Business card.
 */
class IACAIV_Business {

	/**
	 * True once the card went into Yoast's or Rank Math's own structured data.
	 *
	 * @var bool
	 */
	private static $added = false;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_shortcode( 'iacaiv_business_card', array( __CLASS__, 'shortcode' ) );

		if ( ! IACAIV_Settings::get( 'schema_enabled' ) ) {
			return;
		}
		add_filter( 'wpseo_schema_graph', array( __CLASS__, 'yoast_graph' ), 20 );
		add_filter( 'rank_math/json_ld', array( __CLASS__, 'rank_math' ), 20 );
		// Late: Yoast and Rank Math print their data earlier in wp_head, so by
		// now we know whether the card went into it.
		add_action( 'wp_head', array( __CLASS__, 'print_schema' ), 99 );
	}

	/**
	 * Business types offered (schema.org).
	 *
	 * @return array
	 */
	public static function types() {
		return array(
			'LocalBusiness'               => __( 'Local business (general)', 'iacloud-geo' ),
			'ProfessionalService'         => __( 'Professional services', 'iacloud-geo' ),
			'Electrician'                 => __( 'Electrician', 'iacloud-geo' ),
			'Plumber'                     => __( 'Plumber', 'iacloud-geo' ),
			'HVACBusiness'                => __( 'Heating and air conditioning', 'iacloud-geo' ),
			'HomeAndConstructionBusiness' => __( 'Home and construction', 'iacloud-geo' ),
			'AutomotiveBusiness'          => __( 'Car workshop / automotive', 'iacloud-geo' ),
			'Restaurant'                  => __( 'Restaurant', 'iacloud-geo' ),
			'CafeOrCoffeeShop'            => __( 'Café or bar', 'iacloud-geo' ),
			'Store'                       => __( 'Shop', 'iacloud-geo' ),
			'BeautySalon'                 => __( 'Beauty salon', 'iacloud-geo' ),
			'HairSalon'                   => __( 'Hairdresser', 'iacloud-geo' ),
			'HealthAndBeautyBusiness'     => __( 'Health and beauty', 'iacloud-geo' ),
			'MedicalBusiness'             => __( 'Medical or health clinic', 'iacloud-geo' ),
			'Dentist'                     => __( 'Dentist', 'iacloud-geo' ),
			'LegalService'                => __( 'Lawyer / legal services', 'iacloud-geo' ),
			'AccountingService'           => __( 'Accountant / tax advisor', 'iacloud-geo' ),
			'RealEstateAgent'             => __( 'Real estate agency', 'iacloud-geo' ),
			'EducationalOrganization'     => __( 'School or academy', 'iacloud-geo' ),
			'SportsActivityLocation'      => __( 'Gym or sports centre', 'iacloud-geo' ),
			'EntertainmentBusiness'       => __( 'Entertainment, events, DJ', 'iacloud-geo' ),
			'LodgingBusiness'             => __( 'Hotel or accommodation', 'iacloud-geo' ),
			'TravelAgency'                => __( 'Travel agency', 'iacloud-geo' ),
		);
	}

	/**
	 * Whether the card has the minimum data to be published.
	 *
	 * @return bool
	 */
	public static function is_ready() {
		$b = IACAIV_Settings::get( 'business' );
		return '' !== $b['name'] && ( '' !== $b['phone'] || '' !== $b['email'] || '' !== $b['city'] );
	}

	/**
	 * How complete the card is (0–100).
	 *
	 * @return int
	 */
	public static function completeness() {
		$b      = IACAIV_Settings::get( 'business' );
		$fields = array( 'name', 'activity', 'description', 'phone', 'email', 'street', 'city', 'area', 'services', 'logo', 'same_as' );
		$done   = 0;
		foreach ( $fields as $field ) {
			if ( '' !== trim( (string) $b[ $field ] ) ) {
				++$done;
			}
		}
		if ( array_filter( $b['hours'] ) ) {
			++$done;
		}
		return (int) round( $done * 100 / ( count( $fields ) + 1 ) );
	}

	/**
	 * Parses "09:00-14:00, 17:00-20:00" into ranges.
	 *
	 * @param string $value Value.
	 * @return array[] Pairs of opens/closes.
	 */
	public static function parse_hours( $value ) {
		$value = strtolower( trim( (string) $value ) );
		if ( '' === $value ) {
			return array();
		}
		if ( preg_match( '/^24\s*h/', $value ) ) {
			return array( array( '00:00', '23:59' ) );
		}
		preg_match_all( '/(\d{1,2})(?:[:.h](\d{2}))?\s*(?:-|–|a|to)\s*(\d{1,2})(?:[:.h](\d{2}))?/u', $value, $m, PREG_SET_ORDER );
		$out = array();
		foreach ( $m as $range ) {
			$open  = sprintf( '%02d:%02d', min( 23, (int) $range[1] ), isset( $range[2] ) && '' !== $range[2] ? (int) $range[2] : 0 );
			$close = sprintf( '%02d:%02d', min( 24, (int) $range[3] ), isset( $range[4] ) && '' !== $range[4] ? (int) $range[4] : 0 );
			$out[] = array( $open, '24:00' === $close ? '23:59' : $close );
		}
		return $out;
	}

	/**
	 * The schema.org node of the business.
	 *
	 * @return array|null
	 */
	public static function node() {
		if ( ! self::is_ready() ) {
			return null;
		}
		$b    = IACAIV_Settings::get( 'business' );
		$node = array(
			'@type' => $b['type'],
			'@id'   => home_url( '/#iacaiv-business' ),
			'name'  => $b['name'],
			'url'   => home_url( '/' ),
		);
		if ( $b['description'] ) {
			$node['description'] = $b['description'];
		} elseif ( $b['activity'] ) {
			$node['description'] = $b['activity'];
		}
		if ( $b['phone'] ) {
			$node['telephone'] = $b['phone'];
		}
		if ( $b['email'] ) {
			$node['email'] = $b['email'];
		}
		if ( $b['logo'] ) {
			$node['logo'] = $b['logo'];
		}
		$node['image'] = $b['image'] ? $b['image'] : ( $b['logo'] ? $b['logo'] : null );
		if ( ! $node['image'] ) {
			unset( $node['image'] );
		}
		if ( $b['price'] ) {
			$node['priceRange'] = $b['price'];
		}
		if ( $b['street'] || $b['city'] ) {
			$node['address'] = array_filter(
				array(
					'@type'           => 'PostalAddress',
					'streetAddress'   => $b['street'],
					'addressLocality' => $b['city'],
					'postalCode'      => $b['postal'],
					'addressRegion'   => $b['region'],
					'addressCountry'  => $b['country'],
				)
			);
		}
		if ( '' !== $b['lat'] && '' !== $b['lng'] ) {
			$node['geo'] = array(
				'@type'     => 'GeoCoordinates',
				'latitude'  => (float) $b['lat'],
				'longitude' => (float) $b['lng'],
			);
		}
		$areas = array_filter( array_map( 'trim', explode( ',', $b['area'] ) ) );
		if ( $areas ) {
			$node['areaServed'] = array();
			foreach ( $areas as $area ) {
				$node['areaServed'][] = array(
					'@type' => 'Place',
					'name'  => $area,
				);
			}
		}
		$services = IACAIV_Settings::lines( $b['services'] );
		if ( $services ) {
			$items = array();
			foreach ( $services as $service ) {
				$items[] = array(
					'@type'       => 'Offer',
					'itemOffered' => array(
						'@type' => 'Service',
						'name'  => $service,
					),
				);
			}
			$node['hasOfferCatalog'] = array(
				'@type'           => 'OfferCatalog',
				'name'            => $b['activity'] ? $b['activity'] : $b['name'],
				'itemListElement' => $items,
			);
		}
		$specs = array();
		foreach ( $b['hours'] as $day => $value ) {
			foreach ( self::parse_hours( $value ) as $range ) {
				$specs[] = array(
					'@type'     => 'OpeningHoursSpecification',
					'dayOfWeek' => $day,
					'opens'     => $range[0],
					'closes'    => $range[1],
				);
			}
		}
		if ( $specs ) {
			$node['openingHoursSpecification'] = $specs;
		}
		$same = IACAIV_Settings::lines( $b['same_as'] );
		if ( $b['whatsapp'] ) {
			$digits = preg_replace( '/\D/', '', $b['whatsapp'] );
			if ( $digits ) {
				$same[] = 'https://wa.me/' . $digits;
			}
		}
		if ( $same ) {
			$node['sameAs'] = array_values( array_unique( $same ) );
		}

		/**
		 * Filters the business node before it is printed.
		 *
		 * @param array $node schema.org node.
		 */
		return apply_filters( 'iacaiv_business_node', $node );
	}

	/**
	 * Where the card is printed: the home page and the pages chosen by filter.
	 *
	 * @return bool
	 */
	private static function should_print() {
		/**
		 * Whether to print the business card on the current page.
		 *
		 * @param bool $print Default: only on the home page.
		 */
		return (bool) apply_filters( 'iacaiv_print_business', is_front_page() || is_home() );
	}

	/**
	 * Yoast SEO: adds the card to its graph.
	 *
	 * @param array $graph Graph.
	 * @return array
	 */
	public static function yoast_graph( $graph ) {
		$node = self::should_print() ? self::node() : null;
		if ( $node && is_array( $graph ) ) {
			$graph[]      = $node;
			self::$added = true;
		}
		return $graph;
	}

	/**
	 * Rank Math: adds the card to its data.
	 *
	 * @param array $data Data.
	 * @return array
	 */
	public static function rank_math( $data ) {
		$node = self::should_print() ? self::node() : null;
		if ( $node && is_array( $data ) ) {
			$data['iacaivBusiness'] = $node;
			self::$added            = true;
		}
		return $data;
	}

	/**
	 * Prints the card when no SEO plugin took it (none active, or the SEO
	 * plugin printed no structured data on this page, as Rank Math does on a
	 * site set to "noindex" or before its setup).
	 */
	public static function print_schema() {
		if ( self::$added || ! self::should_print() ) {
			return;
		}
		$node = self::node();
		if ( ! $node ) {
			return;
		}
		$node = array( '@context' => 'https://schema.org' ) + $node;
		echo "\n<script type=\"application/ld+json\" class=\"iacaiv-schema\">" . wp_json_encode( $node, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ) . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON encoded.
	}

	/**
	 * [iacaiv_business_card] — the business data as visible text.
	 *
	 * @param array $atts Attributes: hours="yes|no".
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'hours' => 'yes' ), $atts, 'iacaiv_business_card' );
		$b    = IACAIV_Settings::get( 'business' );
		if ( '' === $b['name'] ) {
			return '';
		}
		$address = implode( ', ', array_filter( array( $b['street'], trim( $b['postal'] . ' ' . $b['city'] ), $b['region'] ) ) );

		$html  = '<address class="iacaiv-card" style="font-style:normal">';
		$html .= '<strong>' . esc_html( $b['name'] ) . '</strong>';
		if ( $b['activity'] ) {
			$html .= '<br>' . esc_html( $b['activity'] );
		}
		if ( $address ) {
			$html .= '<br>' . esc_html( $address );
		}
		if ( $b['phone'] ) {
			$html .= '<br>' . esc_html__( 'Phone:', 'iacloud-geo' ) . ' <a href="tel:' . esc_attr( preg_replace( '/[^\d+]/', '', $b['phone'] ) ) . '">' . esc_html( $b['phone'] ) . '</a>';
		}
		if ( $b['email'] ) {
			$html .= '<br>' . esc_html__( 'Email:', 'iacloud-geo' ) . ' <a href="mailto:' . esc_attr( antispambot( $b['email'] ) ) . '">' . esc_html( antispambot( $b['email'] ) ) . '</a>';
		}
		if ( $b['area'] ) {
			$html .= '<br>' . esc_html__( 'Area served:', 'iacloud-geo' ) . ' ' . esc_html( $b['area'] );
		}
		if ( 'no' !== $atts['hours'] && array_filter( $b['hours'] ) ) {
			$html .= '<br>' . esc_html__( 'Opening hours:', 'iacloud-geo' );
			$html .= '<ul class="iacaiv-hours" style="margin:.3em 0 0 1.2em">';
			foreach ( IACAIV_Settings::days() as $key => $label ) {
				$value = $b['hours'][ $key ];
				$html .= '<li>' . esc_html( $label ) . ': ' . esc_html( '' !== $value ? $value : __( 'closed', 'iacloud-geo' ) ) . '</li>';
			}
			$html .= '</ul>';
		}
		$html .= '</address>';
		return $html;
	}
}
