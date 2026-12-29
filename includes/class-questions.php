<?php
/**
 * "Ask the AI yourself": questions a customer would ask, opened ready-written
 * in ChatGPT, Perplexity, Gemini or Copilot from the user's own browser.
 * The plugin never connects to any AI. The user notes the result.
 *
 * @package IacloudGeo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Questions.
 */
class IACAIV_Questions {

	const ANSWERS       = 'iacaiv_answers';
	const MAX_QUESTIONS = 50;
	const MAX_SAVED     = 2000;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'wp_ajax_iacaiv_answer', array( __CLASS__, 'ajax_answer' ) );
	}

	/**
	 * AI assistants. "url" has %s for the encoded question; empty = copy and open.
	 *
	 * @return array
	 */
	public static function engines() {
		$engines = array(
			'chatgpt'    => array(
				'name' => 'ChatGPT',
				'url'  => 'https://chatgpt.com/?q=%s',
				'open' => 'https://chatgpt.com/',
			),
			'perplexity' => array(
				'name' => 'Perplexity',
				'url'  => 'https://www.perplexity.ai/search?q=%s',
				'open' => 'https://www.perplexity.ai/',
			),
			'gemini'     => array(
				'name' => 'Gemini',
				'url'  => '',
				'open' => 'https://gemini.google.com/app',
			),
			'copilot'    => array(
				'name' => 'Copilot',
				'url'  => '',
				'open' => 'https://copilot.microsoft.com/',
			),
		);
		/**
		 * Filters the AI assistants offered.
		 *
		 * @param array $engines Engines.
		 */
		return apply_filters( 'iacaiv_engines', $engines );
	}

	/**
	 * Possible results.
	 *
	 * @return array
	 */
	public static function results() {
		return array(
			'me'     => __( 'I appear', 'iacloud-geo' ),
			'others' => __( 'Others appear', 'iacloud-geo' ),
			'none'   => __( 'No businesses named', 'iacloud-geo' ),
		);
	}

	/**
	 * Questions suggested from the business card.
	 *
	 * @return string[]
	 */
	public static function suggested() {
		$b        = IACAIV_Settings::get( 'business' );
		$activity = self::lcfirst( trim( $b['activity'] ) );
		$city     = trim( $b['city'] );
		$areas    = array_values( array_filter( array_map( 'trim', explode( ',', $b['area'] ) ) ) );
		$area     = $city ? $city : ( $areas ? $areas[0] : '' );
		$region   = trim( $b['region'] );
		$services = IACAIV_Settings::lines( $b['services'] );
		$out      = array();

		if ( $activity && $city ) {
			/* translators: 1: activity (e.g. "electrician"), 2: city. */
			$out[] = sprintf( __( 'Which %1$s would you recommend in %2$s?', 'iacloud-geo' ), $activity, $city );
		}
		if ( $services && $area ) {
			/* translators: 1: service, 2: area. */
			$out[] = sprintf( __( 'Where can I hire %1$s in %2$s?', 'iacloud-geo' ), self::lcfirst( $services[0] ), $area );
		}
		if ( $activity && ( $region || count( $areas ) > 1 ) ) {
			$wide = $region ? $region : $areas[1];
			/* translators: 1: activity, 2: region or area. */
			$out[] = sprintf( __( 'Which is the best %1$s in %2$s?', 'iacloud-geo' ), $activity, $wide );
		}
		if ( $b['name'] ) {
			$where = $city ? $city : $area;
			$out[] = $where
				/* translators: 1: business name, 2: city. */
				? sprintf( __( 'What do you know about %1$s in %2$s? Is it recommended?', 'iacloud-geo' ), $b['name'], $where )
				/* translators: %s: business name. */
				: sprintf( __( 'What do you know about %s? Is it recommended?', 'iacloud-geo' ), $b['name'] );
			/* translators: %s: business name. */
			$out[] = sprintf( __( 'What are the opening hours and phone number of %s?', 'iacloud-geo' ), $b['name'] );
		}
		if ( isset( $services[1] ) && $area ) {
			/* translators: 1: service, 2: area. */
			$out[] = sprintf( __( 'I need %1$s near %2$s. Who can do it?', 'iacloud-geo' ), self::lcfirst( $services[1] ), $area );
		}
		return $out;
	}

	/**
	 * Lower-cases the first letter (multibyte safe).
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function lcfirst( $text ) {
		if ( ! function_exists( 'mb_substr' ) ) {
			return preg_match( '/^[A-Z]{2}/', $text ) ? $text : lcfirst( $text );
		}
		// Keep acronyms and brands written in capitals ("SEO", "DJ", "iPhone" stays as is).
		$second = mb_substr( $text, 1, 1 );
		if ( '' !== $second && mb_strtoupper( $second ) === $second && mb_strtolower( $second ) !== $second ) {
			return $text;
		}
		return mb_strtolower( mb_substr( $text, 0, 1 ) ) . mb_substr( $text, 1 );
	}

	/**
	 * Questions in use: the user's own, or the suggested ones.
	 *
	 * @return string[]
	 */
	public static function current() {
		$own = (array) IACAIV_Settings::get( 'questions' );
		$out = $own ? $own : self::suggested();
		return array_slice( array_values( array_unique( $out ) ), 0, self::MAX_QUESTIONS );
	}

	/**
	 * Key of a question.
	 *
	 * @param string $question Question.
	 * @return string
	 */
	public static function key( $question ) {
		return substr( md5( strtolower( trim( $question ) ) ), 0, 12 );
	}

	/**
	 * All saved answers (oldest first).
	 *
	 * @return array
	 */
	public static function answers() {
		$saved = get_option( self::ANSWERS, array() );
		return is_array( $saved ) ? $saved : array();
	}

	/**
	 * Last answer of a question in an engine.
	 *
	 * @param string $question Question.
	 * @param string $engine   Engine.
	 * @return array|null
	 */
	public static function last( $question, $engine ) {
		$key  = self::key( $question );
		$last = null;
		foreach ( self::answers() as $row ) {
			if ( $row['k'] === $key && $row['e'] === $engine ) {
				$last = $row;
			}
		}
		return $last;
	}

	/**
	 * AJAX: saves a result.
	 */
	public static function ajax_answer() {
		check_ajax_referer( 'iacaiv', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}
		$question = isset( $_POST['question'] ) ? sanitize_text_field( wp_unslash( $_POST['question'] ) ) : '';
		$engine   = isset( $_POST['engine'] ) ? sanitize_key( wp_unslash( $_POST['engine'] ) ) : '';
		$result   = isset( $_POST['result'] ) ? sanitize_key( wp_unslash( $_POST['result'] ) ) : '';
		if ( '' === $question || ! isset( self::engines()[ $engine ] ) || ! isset( self::results()[ $result ] ) ) {
			wp_send_json_error();
		}
		$answers   = self::answers();
		$answers[] = array(
			'k' => self::key( $question ),
			'q' => $question,
			'e' => $engine,
			'r' => $result,
			't' => time(),
		);
		if ( count( $answers ) > self::MAX_SAVED ) {
			$answers = array_slice( $answers, -self::MAX_SAVED );
		}
		update_option( self::ANSWERS, $answers, false );
		wp_send_json_success(
			array(
				'label' => self::results()[ $result ],
				'date'  => wp_date( get_option( 'date_format' ) ),
			)
		);
	}

	/**
	 * Summary of the latest result per question and engine.
	 *
	 * @return array result => count
	 */
	public static function summary() {
		$out = array_fill_keys( array_keys( self::results() ), 0 );
		foreach ( self::current() as $question ) {
			foreach ( array_keys( self::engines() ) as $engine ) {
				$last = self::last( $question, $engine );
				if ( $last && isset( $out[ $last['r'] ] ) ) {
					++$out[ $last['r'] ];
				}
			}
		}
		return $out;
	}
}
