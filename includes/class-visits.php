<?php
/**
 * Visitors sent by AI assistants (ChatGPT, Perplexity, Gemini…).
 *
 * A tiny script on the public pages tells the site, once per visit, that the
 * person arrived from an AI assistant. Only numbers per day, page and source
 * are kept: no IP address, no cookies, no personal data.
 *
 * @package IacloudGeo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Visits from AI.
 */
class IACAIV_Visits {

	const DB_VERSION = '2';

	/**
	 * Most new rows (page + source) stored per day: stops anyone from
	 * filling the database with invented addresses.
	 */
	const MAX_NEW_ROWS_PER_DAY = 500;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'maybe_install' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		if ( IACAIV_Settings::get( 'track_visits' ) ) {
			add_action( 'wp_enqueue_scripts', array( __CLASS__, 'script' ) );
		}
	}

	/**
	 * Table name.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return esc_sql( $wpdb->prefix . 'iacaiv_visits' );
	}

	/**
	 * Creates the table (only when the plugin is installed or updated).
	 *
	 * The unique key uses a short hash of the path, not the path itself, so
	 * the index fits the 767-byte limit of older MySQL versions with utf8mb4.
	 * The version is only saved when the table really exists, so a failed
	 * attempt is tried again on the next admin page.
	 */
	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();
		$table   = self::table();
		self::upgrade_from_1( $table );
		dbDelta(
			"CREATE TABLE {$table} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				day date NOT NULL,
				source varchar(20) NOT NULL,
				path varchar(191) NOT NULL,
				path_hash char(32) NOT NULL,
				hits int(10) unsigned NOT NULL DEFAULT 0,
				PRIMARY KEY  (id),
				UNIQUE KEY day_source_path (day,source,path_hash),
				KEY source (source)
			) {$charset};"
		);
		if ( self::table_ready( $table ) ) {
			update_option( 'iacaiv_db_version', self::DB_VERSION, false );
		}
	}

	/**
	 * Whether a table exists with the new "path_hash" column.
	 *
	 * @param string $table Table name.
	 * @return bool
	 */
	public static function table_ready( $table ) {
		global $wpdb;
		$table = esc_sql( $table );
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) !== $table ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			return false;
		}
		return (bool) $wpdb->get_var( "SHOW COLUMNS FROM {$table} LIKE 'path_hash'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- fixed table name.
	}

	/**
	 * Moves a table made by version 1 (key on the full path) to the new key,
	 * keeping its data. dbDelta() cannot change a primary key by itself.
	 *
	 * @param string $table Table name.
	 */
	public static function upgrade_from_1( $table ) {
		global $wpdb;
		$table = esc_sql( $table );
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) !== $table || self::table_ready( $table ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			return;
		}
		// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.SchemaChange -- fixed table name, one-time update.
		$wpdb->query( "ALTER TABLE {$table} ADD COLUMN path_hash char(32) NOT NULL DEFAULT '' AFTER path" );
		$wpdb->query( "UPDATE {$table} SET path_hash = MD5(path)" );
		$wpdb->query( "ALTER TABLE {$table} DROP PRIMARY KEY, ADD COLUMN id bigint(20) unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY FIRST, ADD UNIQUE KEY day_source_path (day,source,path_hash)" );
		// phpcs:enable
	}

	/**
	 * Installs the table after an update, if needed.
	 */
	public static function maybe_install() {
		if ( self::DB_VERSION !== get_option( 'iacaiv_db_version' ) ) {
			self::install();
		}
	}

	/**
	 * AI sources: key => name and the addresses they come from.
	 *
	 * @return array
	 */
	public static function sources() {
		$sources = array(
			'chatgpt'    => array( 'ChatGPT', array( 'chatgpt.com', 'chat.openai.com' ) ),
			'perplexity' => array( 'Perplexity', array( 'perplexity.ai' ) ),
			'gemini'     => array( 'Gemini', array( 'gemini.google.com', 'bard.google.com' ) ),
			'copilot'    => array( 'Copilot', array( 'copilot.microsoft.com', 'copilot.cloud.microsoft' ) ),
			'claude'     => array( 'Claude', array( 'claude.ai' ) ),
			'deepseek'   => array( 'DeepSeek', array( 'chat.deepseek.com', 'deepseek.com' ) ),
			'meta'       => array( 'Meta AI', array( 'meta.ai' ) ),
			'grok'       => array( 'Grok', array( 'grok.com' ) ),
			'mistral'    => array( 'Le Chat', array( 'chat.mistral.ai' ) ),
			'you'        => array( 'You.com', array( 'you.com' ) ),
		);
		/**
		 * Filters the AI sources that are counted.
		 *
		 * @param array $sources key => array( name, hosts ).
		 */
		return apply_filters( 'iacaiv_sources', $sources );
	}

	/**
	 * Name of a source.
	 *
	 * @param string $key Key.
	 * @return string
	 */
	public static function source_name( $key ) {
		$sources = self::sources();
		return isset( $sources[ $key ] ) ? $sources[ $key ][0] : $key;
	}

	/**
	 * Clean path of a page, as stored.
	 *
	 * @param string $path Path or URL.
	 * @return string
	 */
	public static function clean_path( $path ) {
		$path = '/' . ltrim( sanitize_text_field( (string) wp_parse_url( (string) $path, PHP_URL_PATH ) ), '/' );
		return substr( $path, 0, 191 );
	}

	/**
	 * Signature of a page path: only pages this site really served (not a
	 * "not found" page) can be counted.
	 *
	 * @param string $path Clean path.
	 * @return string
	 */
	public static function sign( $path ) {
		return substr( wp_hash( 'iacaiv_visit|' . $path, 'nonce' ), 0, 16 );
	}

	/**
	 * Whether a new row may still be added today.
	 *
	 * @param string $which 'visits' or 'crawls' (Pro).
	 * @param string $day   Day.
	 * @param int    $max   Maximum rows.
	 * @return bool
	 */
	public static function room_today( $which, $day, $max ) {
		global $wpdb;
		if ( 'crawls' === $which ) {
			$rows = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}iacaiv_crawls WHERE day = %s", $day ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		} else {
			$rows = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}iacaiv_visits WHERE day = %s", $day ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
		return (int) $rows < $max;
	}

	/**
	 * The script on public pages.
	 */
	public static function script() {
		if ( is_404() ) {
			return;
		}
		$path  = self::clean_path( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned in clean_path().
		$hosts = array();
		foreach ( self::sources() as $key => $source ) {
			foreach ( $source[1] as $host ) {
				$hosts[ $host ] = $key;
			}
		}
		wp_enqueue_script(
			'iacaiv-track',
			IACAIV_URL . 'assets/track.js',
			array(),
			IACAIV_Admin::asset_version( 'assets/track.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_add_inline_script(
			'iacaiv-track',
			'window.iacaivTrack=' . wp_json_encode(
				array(
					'url'   => esc_url_raw( rest_url( 'iacloud-geo/v1/visit' ) ),
					'hosts' => $hosts,
					'path'  => $path,
					'sig'   => self::sign( $path ),
				)
			) . ';',
			'before'
		);
	}

	/**
	 * REST route that counts a visit.
	 */
	public static function routes() {
		register_rest_route(
			'iacloud-geo/v1',
			'/visit',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'count' ),
				// Public on purpose: visitors are not logged in. It only adds 1
				// to a counter of a known source, for a page this site really
				// served (signed path), with a daily limit of new rows.
				'permission_callback' => '__return_true',
				'args'                => array(
					'source' => array(
						'type'     => 'string',
						'required' => true,
					),
					'path'   => array(
						'type'     => 'string',
						'required' => true,
					),
					'sig'    => array(
						'type'     => 'string',
						'required' => true,
					),
				),
			)
		);
	}

	/**
	 * Counts one visit.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function count( $request ) {
		global $wpdb;
		$source = sanitize_key( $request->get_param( 'source' ) );
		$path   = (string) $request->get_param( 'path' );
		if ( ! IACAIV_Settings::get( 'track_visits' ) || ! isset( self::sources()[ $source ] ) ) {
			return new WP_REST_Response( null, 204 );
		}
		$path = self::clean_path( $path );
		if ( ! hash_equals( self::sign( $path ), (string) $request->get_param( 'sig' ) ) ) {
			return new WP_REST_Response( null, 204 );
		}
		$day     = current_time( 'Y-m-d' );
		$updated = $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"UPDATE {$wpdb->prefix}iacaiv_visits SET hits = hits + 1 WHERE day = %s AND source = %s AND path_hash = %s",
				$day,
				$source,
				md5( $path )
			)
		);
		if ( $updated || ! self::room_today( 'visits', $day, self::MAX_NEW_ROWS_PER_DAY ) ) {
			return new WP_REST_Response( null, 204 );
		}
		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"INSERT INTO {$wpdb->prefix}iacaiv_visits (day, source, path, path_hash, hits) VALUES (%s, %s, %s, %s, 1) ON DUPLICATE KEY UPDATE hits = hits + 1",
				$day,
				$source,
				$path,
				md5( $path )
			)
		);
		return new WP_REST_Response( null, 204 );
	}

	/**
	 * Totals for a period.
	 *
	 * @param int    $days  Days back (0 = all).
	 * @param string $group source|path|month.
	 * @param int    $limit Rows.
	 * @return array
	 */
	public static function totals( $days, $group = 'source', $limit = 20 ) {
		global $wpdb;
		$since = $days ? wp_date( 'Y-m-d', time() - $days * DAY_IN_SECONDS ) : '1970-01-01';
		$limit = absint( $limit );

		// One fixed query per grouping: nothing from outside reaches the SQL.
		if ( 'path' === $group ) {
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT path AS k, SUM(hits) AS n FROM {$wpdb->prefix}iacaiv_visits WHERE day >= %s GROUP BY k ORDER BY n DESC LIMIT %d", $since, $limit ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		} elseif ( 'month' === $group ) {
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT DATE_FORMAT(day, %s) AS k, SUM(hits) AS n FROM {$wpdb->prefix}iacaiv_visits WHERE day >= %s GROUP BY k ORDER BY k DESC LIMIT %d", '%Y-%m', $since, $limit ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			// Latest months, shown oldest first.
			$rows = is_array( $rows ) ? array_reverse( $rows ) : $rows;
		} else {
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT source AS k, SUM(hits) AS n FROM {$wpdb->prefix}iacaiv_visits WHERE day >= %s GROUP BY k ORDER BY n DESC LIMIT %d", $since, $limit ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Total visits in a period.
	 *
	 * @param int $days Days back.
	 * @return int
	 */
	public static function total( $days ) {
		$sum = 0;
		foreach ( self::totals( $days, 'source', 100 ) as $row ) {
			$sum += (int) $row['n'];
		}
		return $sum;
	}

	/**
	 * Rows for export (Pro).
	 *
	 * @return array
	 */
	public static function all_rows() {
		global $wpdb;
		$rows = $wpdb->get_results( "SELECT day, source, path, hits FROM {$wpdb->prefix}iacaiv_visits ORDER BY day ASC", ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return is_array( $rows ) ? $rows : array();
	}
}
