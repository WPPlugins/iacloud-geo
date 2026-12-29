<?php
/**
 * "How AI sees you": downloads a page of this website the way an AI crawler
 * does (plain HTML, no JavaScript) and checks what it can read.
 * The comparison with what a person sees is done in the browser (admin.js).
 *
 * Only pages of this same website can be checked: no external connections.
 *
 * @package IacloudGeo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Page inspector.
 */
class IACAIV_Inspector {

	const META = '_iacaiv_inspection';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'wp_ajax_iacaiv_inspect', array( __CLASS__, 'ajax_inspect' ) );
		add_action( 'wp_ajax_iacaiv_save_score', array( __CLASS__, 'ajax_save_score' ) );
	}

	/**
	 * URL actually requested (a test site may need to rewrite it).
	 *
	 * @param string $url URL.
	 * @return string
	 */
	public static function fetch_url( $url ) {
		/**
		 * Filters the URL used to download a page of this site.
		 *
		 * @param string $url URL.
		 */
		return (string) apply_filters( 'iacaiv_fetch_url', $url );
	}

	/**
	 * Request arguments for a download from this same site.
	 *
	 * @param string $user_agent User agent.
	 * @return array
	 */
	public static function request_args( $user_agent ) {
		$args = array(
			'timeout'     => 20,
			// Redirects are followed by get(), only inside this website.
			'redirection' => 0,
			'user-agent'  => $user_agent,
			// Same setting WordPress uses for its own requests to this site.
			'sslverify'   => apply_filters( 'https_local_ssl_verify', false ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core hook.
			'headers'     => array(
				'Accept'          => 'text/html,application/xhtml+xml;q=0.9,*/*;q=0.8',
				'Accept-Language' => str_replace( '_', '-', get_locale() ) . ',en;q=0.5',
				// Marks our own checks so they are not counted as crawler visits.
				'X-Iacloud-Geo-Check' => '1',
			),
			'cookies'     => array(),
		);
		/**
		 * Filters the arguments used to download a page of this site.
		 *
		 * @param array $args Arguments for wp_remote_get().
		 */
		return apply_filters( 'iacaiv_request_args', $args );
	}

	/**
	 * Downloads a page of this website, following up to 5 redirects by hand
	 * and only while they stay on this website (a redirect to another host,
	 * or to an internal address, is never followed).
	 *
	 * @param string $url        URL of this site.
	 * @param string $user_agent User agent.
	 * @return array|WP_Error Response of the last request.
	 */
	public static function get( $url, $user_agent ) {
		$args = self::request_args( $user_agent );
		for ( $i = 0; $i <= 5; $i++ ) {
			$response = wp_remote_get( self::fetch_url( $url ), $args );
			if ( is_wp_error( $response ) ) {
				return $response;
			}
			$code     = (int) wp_remote_retrieve_response_code( $response );
			$location = wp_remote_retrieve_header( $response, 'location' );
			if ( $code < 300 || $code > 399 || ! $location || is_array( $location ) ) {
				return $response;
			}
			$next = WP_Http::make_absolute_url( $location, $url );
			if ( ! self::is_own_url( $next ) || ! in_array( wp_parse_url( $next, PHP_URL_SCHEME ), array( 'http', 'https' ), true ) ) {
				return $response; // Leaves the website: stop here.
			}
			$url = $next;
		}
		return $response;
	}

	/**
	 * Whether a URL belongs to this website.
	 *
	 * @param string $url URL.
	 * @return bool
	 */
	public static function is_own_url( $url ) {
		$host = wp_parse_url( $url, PHP_URL_HOST );
		$home = wp_parse_url( home_url(), PHP_URL_HOST );
		return $host && $home && strtolower( $host ) === strtolower( $home );
	}

	/**
	 * AJAX: inspects one URL.
	 */
	public static function ajax_inspect() {
		check_ajax_referer( 'iacaiv', 'nonce' );
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'iacloud-geo' ) ), 403 );
		}
		$url = isset( $_POST['url'] ) ? esc_url_raw( wp_unslash( $_POST['url'] ) ) : '';
		$bot = isset( $_POST['bot'] ) ? sanitize_text_field( wp_unslash( $_POST['bot'] ) ) : 'OAI-SearchBot';
		if ( ! isset( IACAIV_Bots::inspect_as()[ $bot ] ) ) {
			$bot = 'OAI-SearchBot';
		}
		if ( ! $url ) {
			$url = home_url( '/' );
		}
		if ( ! self::is_own_url( $url ) ) {
			wp_send_json_error( array( 'message' => __( 'Only pages of this website can be checked.', 'iacloud-geo' ) ) );
		}

		$result = self::inspect( $url, $bot );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}
		wp_send_json_success( $result );
	}

	/**
	 * AJAX: saves the final score (computed in the browser, with the
	 * JavaScript comparison included).
	 */
	public static function ajax_save_score() {
		check_ajax_referer( 'iacaiv', 'nonce' );
		$url = isset( $_POST['url'] ) ? esc_url_raw( wp_unslash( $_POST['url'] ) ) : '';
		if ( ! $url || ! self::is_own_url( $url ) || ! self::can_store( $url ) ) {
			wp_send_json_error( null, 403 );
		}
		$data = array(
			'score'  => isset( $_POST['score'] ) ? max( 0, min( 100, absint( $_POST['score'] ) ) ) : 0,
			'bad'    => isset( $_POST['bad'] ) ? absint( $_POST['bad'] ) : 0,
			'warn'   => isset( $_POST['warn'] ) ? absint( $_POST['warn'] ) : 0,
			'hidden' => isset( $_POST['hidden'] ) ? absint( $_POST['hidden'] ) : 0,
			'bot'    => isset( $_POST['bot'] ) ? sanitize_text_field( wp_unslash( $_POST['bot'] ) ) : '',
			'issues' => isset( $_POST['issues'] ) && is_array( $_POST['issues'] ) ? array_slice( array_map( 'sanitize_text_field', wp_unslash( $_POST['issues'] ) ), 0, 12 ) : array(),
			'time'   => time(),
			'url'    => $url,
		);
		self::store( $url, $data );
		wp_send_json_success();
	}

	/**
	 * Whether the current user may save the result of a URL: the home page
	 * needs an administrator; a post or page, permission to edit that one.
	 *
	 * @param string $url URL.
	 * @return bool
	 */
	public static function can_store( $url ) {
		if ( untrailingslashit( $url ) === untrailingslashit( home_url( '/' ) ) ) {
			return current_user_can( 'manage_options' );
		}
		$post_id = url_to_postid( $url );
		return $post_id && current_user_can( 'edit_post', $post_id );
	}

	/**
	 * Saves the last result of a URL (post meta, or an option for the home page).
	 *
	 * @param string $url  URL.
	 * @param array  $data Result summary.
	 */
	public static function store( $url, array $data ) {
		$post_id = url_to_postid( $url );
		if ( $post_id ) {
			update_post_meta( $post_id, self::META, $data );
		}
		if ( untrailingslashit( $url ) === untrailingslashit( home_url( '/' ) ) ) {
			update_option( 'iacaiv_home_inspection', $data, false );
		}
	}

	/**
	 * Last result of a URL, if any.
	 *
	 * @param int $post_id Post ID (0 = home page).
	 * @return array|null
	 */
	public static function last( $post_id = 0 ) {
		$data = $post_id ? get_post_meta( $post_id, self::META, true ) : get_option( 'iacaiv_home_inspection' );
		return is_array( $data ) ? $data : null;
	}

	/**
	 * Downloads and analyses a page.
	 *
	 * @param string $url URL of this site.
	 * @param string $bot Crawler token.
	 * @return array|WP_Error
	 */
	public static function inspect( $url, $bot ) {
		if ( ! class_exists( 'DOMDocument' ) ) {
			return new WP_Error( 'iacaiv_dom', __( 'Your server is missing the PHP "dom" extension. Ask your hosting provider to enable it.', 'iacloud-geo' ) );
		}

		$start    = microtime( true );
		$response = self::get( $url, IACAIV_Bots::user_agent( $bot ) );
		$elapsed  = round( microtime( true ) - $start, 2 );

		if ( is_wp_error( $response ) ) {
			return new WP_Error(
				'iacaiv_fetch',
				sprintf(
					/* translators: %s: error message. */
					__( 'The website could not download its own page (%s). Some hosting providers block a website from calling itself: ask them to allow "loopback requests".', 'iacloud-geo' ),
					$response->get_error_message()
				)
			);
		}

		$code    = (int) wp_remote_retrieve_response_code( $response );
		$html    = (string) wp_remote_retrieve_body( $response );
		$headers = wp_remote_retrieve_headers( $response );
		$checks  = array();

		// Is the crawler being blocked by the server or a firewall?
		$browser_code = 0;
		if ( 200 !== $code ) {
			$again        = self::get( $url, 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Safari/537.36' );
			$browser_code = is_wp_error( $again ) ? 0 : (int) wp_remote_retrieve_response_code( $again );
		}

		$bot_name = IACAIV_Bots::inspect_as()[ $bot ];

		if ( 200 === $code ) {
			$checks[] = self::check( 'access', 'good', __( 'The crawler can open the page', 'iacloud-geo' ), '' );
		} elseif ( 200 === $browser_code ) {
			$checks[] = self::check(
				'access',
				'bad',
				/* translators: 1: crawler name, 2: HTTP status code. */
				sprintf( __( 'Your website blocks %1$s (error %2$d), but lets people in', 'iacloud-geo' ), $bot_name, $code ),
				__( 'A security plugin, firewall or CDN (Cloudflare, Wordfence…) is stopping this crawler. Allow it there, or the AI will never read you.', 'iacloud-geo' )
			);
		} else {
			$checks[] = self::check(
				'access',
				'bad',
				/* translators: %d: HTTP status code. */
				sprintf( __( 'The page answers with error %d', 'iacloud-geo' ), $code ),
				__( 'Check that the address is right and that the page is published.', 'iacloud-geo' )
			);
		}

		if ( ! get_option( 'blog_public' ) ) {
			$checks[] = self::check(
				'access',
				'bad',
				__( 'WordPress asks search engines not to index this site', 'iacloud-geo' ),
				__( 'Untick "Discourage search engines from indexing this site" in Settings > Reading.', 'iacloud-geo' )
			);
		}

		$x_robots = isset( $headers['x-robots-tag'] ) ? strtolower( implode( ',', (array) $headers['x-robots-tag'] ) ) : '';

		// Robots.txt for the main crawlers on this path.
		$path   = (string) wp_parse_url( $url, PHP_URL_PATH );
		$query  = (string) wp_parse_url( $url, PHP_URL_QUERY );
		$path   = ( $path ? $path : '/' ) . ( $query ? '?' . $query : '' );
		$robots = IACAIV_Bots::fetch_live();
		$table  = array();
		foreach ( array( 'OAI-SearchBot', 'GPTBot', 'ClaudeBot', 'Claude-SearchBot', 'PerplexityBot', 'Googlebot', 'Bingbot', 'Google-Extended' ) as $token ) {
			$table[ $token ] = null === $robots ? null : IACAIV_Bots::allowed( $robots, $token, $path );
		}
		if ( null !== $robots && false === $table[ 'Googlebot' === $bot ? 'Googlebot' : $bot ] ) {
			$checks[] = self::check(
				'access',
				'bad',
				/* translators: %s: crawler name. */
				sprintf( __( 'Your robots.txt does not let %s in', 'iacloud-geo' ), $bot_name ),
				__( 'Open the "AI crawlers" tab to let it in.', 'iacloud-geo' )
			);
		} elseif ( null !== $robots ) {
			$checks[] = self::check( 'access', 'good', __( 'Your robots.txt lets the crawler in', 'iacloud-geo' ), '' );
		}

		$empty = array(
			'title'   => '',
			'words'   => 0,
			'h1'      => array(),
			'h2'      => 0,
			'schema'  => array(),
			'text'    => '',
			'heads'   => array(),
		);

		if ( 200 !== $code || '' === trim( $html ) ) {
			return array(
				'url'     => $url,
				'bot'     => $bot,
				'botName' => $bot_name,
				'code'    => $code,
				'time'    => $elapsed,
				'checks'  => $checks,
				'robots'  => $table,
				'page'    => $empty,
			);
		}

		$page   = self::analyse( $html );
		$checks = array_merge( $checks, self::page_checks( $page, $x_robots, $elapsed ) );

		return array(
			'url'     => $url,
			'bot'     => $bot,
			'botName' => $bot_name,
			'code'    => $code,
			'time'    => $elapsed,
			'checks'  => $checks,
			'robots'  => $table,
			'page'    => array(
				'title'  => $page['title'],
				'words'  => $page['words'],
				'h1'     => $page['h1'],
				'h2'     => count( $page['h2'] ),
				'schema' => $page['schema'],
				'heads'  => array_slice( $page['headings'], 0, 40 ),
				// What the crawler reads, for the comparison in the browser.
				'text'   => function_exists( 'mb_substr' ) ? mb_substr( $page['text'], 0, 80000 ) : substr( $page['text'], 0, 80000 ),
			),
		);
	}

	/**
	 * One check.
	 *
	 * @param string $group  access|seo|geo.
	 * @param string $status good|warn|bad.
	 * @param string $label  What was found.
	 * @param string $tip    What to do.
	 * @return array
	 */
	private static function check( $group, $status, $label, $tip ) {
		return compact( 'group', 'status', 'label', 'tip' );
	}

	/**
	 * Reads the parts of the HTML that matter.
	 *
	 * @param string $html HTML.
	 * @return array
	 */
	public static function analyse( $html ) {
		$out = array(
			'lang'         => '',
			'title'        => '',
			'description'  => '',
			'canonical'    => '',
			'meta_robots'  => '',
			'modified'     => '',
			'h1'           => array(),
			'h2'           => array(),
			'headings'     => array(),
			'questions'    => 0,
			'images'       => 0,
			'images_noalt' => 0,
			'internal'     => 0,
			'tel_links'    => 0,
			'first_p'      => 0,
			'schema'       => array(),
			'schema_bad'   => 0,
			'text'         => '',
			'words'        => 0,
		);

		$previous = libxml_use_internal_errors( true );
		$dom      = new DOMDocument();
		$dom->loadHTML( '<?xml encoding="utf-8" ?>' . $html, LIBXML_NOWARNING | LIBXML_NOERROR );
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );
		$xpath = new DOMXPath( $dom );

		$html_el = $dom->getElementsByTagName( 'html' )->item( 0 );
		if ( $html_el ) {
			$out['lang'] = $html_el->getAttribute( 'lang' );
		}
		$title = $dom->getElementsByTagName( 'title' )->item( 0 );
		if ( $title ) {
			$out['title'] = self::clean( $title->textContent );
		}
		foreach ( $dom->getElementsByTagName( 'meta' ) as $meta ) {
			$name     = strtolower( $meta->getAttribute( 'name' ) );
			$property = strtolower( $meta->getAttribute( 'property' ) );
			if ( 'description' === $name ) {
				$out['description'] = self::clean( $meta->getAttribute( 'content' ) );
			} elseif ( 'robots' === $name ) {
				$out['meta_robots'] = strtolower( $meta->getAttribute( 'content' ) );
			} elseif ( in_array( $property, array( 'article:modified_time', 'og:updated_time' ), true ) ) {
				$out['modified'] = $meta->getAttribute( 'content' );
			}
		}
		foreach ( $dom->getElementsByTagName( 'link' ) as $link ) {
			if ( 'canonical' === strtolower( $link->getAttribute( 'rel' ) ) ) {
				$out['canonical'] = $link->getAttribute( 'href' );
			}
		}

		// Structured data (JSON-LD).
		foreach ( $xpath->query( '//script[@type="application/ld+json"]' ) as $script ) {
			$data = json_decode( trim( $script->textContent ), true );
			if ( null === $data ) {
				++$out['schema_bad'];
				continue;
			}
			self::collect_types( $data, $out['schema'], $out );
		}
		$out['schema'] = array_values( array_unique( $out['schema'] ) );
		if ( $xpath->query( '//*[@itemtype]' )->length ) {
			$out['schema'][] = 'Microdata';
		}

		// Remove what a crawler without JavaScript does not read as text.
		foreach ( array( 'script', 'style', 'noscript', 'template', 'svg', 'iframe', 'canvas' ) as $tag ) {
			$nodes = $dom->getElementsByTagName( $tag );
			for ( $i = $nodes->length - 1; $i >= 0; $i-- ) {
				$node = $nodes->item( $i );
				$node->parentNode->removeChild( $node );
			}
		}

		foreach ( $xpath->query( '//h1|//h2|//h3' ) as $heading ) {
			$text = self::clean( $heading->textContent );
			if ( '' === $text ) {
				continue;
			}
			$level = strtolower( $heading->nodeName );
			if ( 'h1' === $level ) {
				$out['h1'][] = $text;
			} elseif ( 'h2' === $level ) {
				$out['h2'][] = $text;
			}
			$out['headings'][] = array( $level, $text );
			if ( '?' === substr( $text, -1 ) ) {
				++$out['questions'];
			}
		}
		foreach ( $xpath->query( '//summary|//dt' ) as $node ) {
			if ( '?' === substr( self::clean( $node->textContent ), -1 ) ) {
				++$out['questions'];
			}
		}

		$home_host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		foreach ( $dom->getElementsByTagName( 'a' ) as $a ) {
			$href = trim( $a->getAttribute( 'href' ) );
			if ( 0 === stripos( $href, 'tel:' ) ) {
				++$out['tel_links'];
				continue;
			}
			$host = wp_parse_url( $href, PHP_URL_HOST );
			if ( ( '' !== $href && '#' !== $href[0] && ! $host && 0 !== stripos( $href, 'mailto:' ) && 0 !== stripos( $href, 'javascript:' ) ) || ( $host && strtolower( $host ) === $home_host ) ) {
				++$out['internal'];
			}
		}
		foreach ( $dom->getElementsByTagName( 'img' ) as $img ) {
			++$out['images'];
			if ( ! $img->hasAttribute( 'alt' ) ) {
				++$out['images_noalt'];
			}
		}
		if ( ! $out['modified'] && $xpath->query( '//time[@datetime]' )->length ) {
			$out['modified'] = $xpath->query( '//time[@datetime]' )->item( 0 )->getAttribute( 'datetime' );
		}

		// Main content: <main> or <article>, else the body.
		$main = $xpath->query( '//main' )->item( 0 );
		if ( ! $main ) {
			$main = $xpath->query( '//article' )->item( 0 );
		}
		$body = $dom->getElementsByTagName( 'body' )->item( 0 );
		if ( ! $main ) {
			$main = $body;
		}
		if ( $main ) {
			foreach ( $xpath->query( './/p', $main ) as $p ) {
				$words = self::count_words( $p->textContent );
				if ( $words >= 8 ) {
					$out['first_p'] = $words;
					break;
				}
			}
		}

		if ( $body ) {
			$out['text']  = self::block_text( $body );
			$out['words'] = self::count_words( $out['text'] );
		}
		return $out;
	}

	/**
	 * Collects schema.org types from decoded JSON-LD.
	 *
	 * @param mixed $data  Data.
	 * @param array $types Types found (by reference).
	 * @param array $out   Analysis (by reference, for dates).
	 */
	private static function collect_types( $data, array &$types, array &$out ) {
		if ( ! is_array( $data ) ) {
			return;
		}
		if ( isset( $data['@type'] ) ) {
			foreach ( (array) $data['@type'] as $type ) {
				if ( is_string( $type ) ) {
					$types[] = $type;
				}
			}
		}
		if ( empty( $out['modified'] ) && ! empty( $data['dateModified'] ) && is_string( $data['dateModified'] ) ) {
			$out['modified'] = $data['dateModified'];
		}
		foreach ( $data as $key => $value ) {
			if ( is_array( $value ) && '@context' !== $key ) {
				self::collect_types( $value, $types, $out );
			}
		}
	}

	/**
	 * Text of a node with line breaks between blocks.
	 *
	 * @param DOMNode $node Node.
	 * @return string
	 */
	private static function block_text( $node ) {
		$blocks = array( 'p', 'div', 'li', 'ul', 'ol', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'section', 'article', 'header', 'footer', 'nav', 'aside', 'main', 'table', 'tr', 'td', 'th', 'dt', 'dd', 'blockquote', 'figcaption', 'br', 'summary', 'details', 'form', 'label', 'button', 'address' );
		$text   = '';
		foreach ( $node->childNodes as $child ) {
			if ( XML_TEXT_NODE === $child->nodeType ) {
				$text .= $child->nodeValue;
			} elseif ( XML_ELEMENT_NODE === $child->nodeType ) {
				$is_block = in_array( strtolower( $child->nodeName ), $blocks, true );
				$inner    = self::block_text( $child );
				$text    .= $is_block ? "\n" . $inner . "\n" : $inner;
			}
		}
		if ( $node->parentNode && 'body' === strtolower( $node->nodeName ) ) {
			$lines = array_filter( array_map( array( __CLASS__, 'clean' ), explode( "\n", $text ) ), 'strlen' );
			return implode( "\n", $lines );
		}
		return $text;
	}

	/**
	 * Collapses white space.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function clean( $text ) {
		return trim( preg_replace( '/[\s\x{00A0}]+/u', ' ', html_entity_decode( (string) $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
	}

	/**
	 * Counts words (works with accents).
	 *
	 * @param string $text Text.
	 * @return int
	 */
	public static function count_words( $text ) {
		return (int) preg_match_all( '/[\p{L}\p{N}][\p{L}\p{N}\'’\-]*/u', (string) $text );
	}

	/**
	 * SEO and AI checks of an analysed page.
	 *
	 * @param array  $page     Analysis.
	 * @param string $x_robots X-Robots-Tag header.
	 * @param float  $elapsed  Download time (s).
	 * @return array
	 */
	private static function page_checks( array $page, $x_robots, $elapsed ) {
		$c   = array();
		$len = function ( $s ) {
			return function_exists( 'mb_strlen' ) ? mb_strlen( $s ) : strlen( $s );
		};

		// Access.
		if ( false !== strpos( $page['meta_robots'] . ',' . $x_robots, 'noindex' ) ) {
			$c[] = self::check( 'access', 'bad', __( 'The page says "noindex": search engines and AI will leave it out', 'iacloud-geo' ), __( 'Remove "noindex" in your SEO plugin if this page should be found.', 'iacloud-geo' ) );
		}
		if ( $elapsed > 3 ) {
			/* translators: %s: seconds. */
			$c[] = self::check( 'access', 'warn', sprintf( __( 'The page is slow to load (%s s)', 'iacloud-geo' ), number_format_i18n( $elapsed, 1 ) ), __( 'Crawlers give up on slow pages. A cache plugin and lighter images help.', 'iacloud-geo' ) );
		}

		// SEO.
		$tl = $len( $page['title'] );
		if ( ! $tl ) {
			$c[] = self::check( 'seo', 'bad', __( 'The page has no title', 'iacloud-geo' ), __( 'Give it a clear title with what you do and where.', 'iacloud-geo' ) );
		} elseif ( $tl < 15 || $tl > 65 ) {
			/* translators: %d: number of characters. */
			$c[] = self::check( 'seo', 'warn', sprintf( __( 'The title has %d characters', 'iacloud-geo' ), $tl ), __( 'Between 15 and 65 characters is best, so it is not cut in search results.', 'iacloud-geo' ) );
		} else {
			$c[] = self::check( 'seo', 'good', __( 'Title of a good length', 'iacloud-geo' ), '' );
		}

		if ( ! $page['description'] ) {
			$c[] = self::check( 'seo', 'warn', __( 'No meta description', 'iacloud-geo' ), __( 'Write a sentence or two summarising the page (your SEO plugin has a box for it).', 'iacloud-geo' ) );
		} else {
			$c[] = self::check( 'seo', 'good', __( 'Has a meta description', 'iacloud-geo' ), '' );
		}

		$h1 = count( $page['h1'] );
		if ( 1 === $h1 ) {
			$c[] = self::check( 'seo', 'good', __( 'One main heading (H1)', 'iacloud-geo' ), '' );
		} elseif ( 0 === $h1 ) {
			$c[] = self::check( 'seo', 'warn', __( 'No main heading (H1)', 'iacloud-geo' ), __( 'Add one H1 that says what the page is about.', 'iacloud-geo' ) );
		} else {
			/* translators: %d: number of H1 headings. */
			$c[] = self::check( 'seo', 'warn', sprintf( __( '%d main headings (H1)', 'iacloud-geo' ), $h1 ), __( 'Leave just one H1 and turn the others into H2.', 'iacloud-geo' ) );
		}

		$h2 = count( $page['h2'] );
		if ( $h2 >= 2 ) {
			$c[] = self::check( 'seo', 'good', __( 'Organised with subheadings', 'iacloud-geo' ), '' );
		} else {
			$c[] = self::check( 'seo', 'warn', __( 'Few subheadings (H2)', 'iacloud-geo' ), __( 'Split the text into sections with H2 subheadings: people and AI find answers faster.', 'iacloud-geo' ) );
		}

		$words = $page['words'];
		if ( $words >= 300 ) {
			/* translators: %s: number of words. */
			$c[] = self::check( 'seo', 'good', sprintf( __( '%s words of text the crawler can read', 'iacloud-geo' ), number_format_i18n( $words ) ), '' );
		} elseif ( $words >= 100 ) {
			/* translators: %s: number of words. */
			$c[] = self::check( 'seo', 'warn', sprintf( __( 'Only %s words of text', 'iacloud-geo' ), number_format_i18n( $words ) ), __( 'Explain more: what you do, for whom, where, prices and common questions. 300 words or more is a good start.', 'iacloud-geo' ) );
		} else {
			/* translators: %s: number of words. */
			$c[] = self::check( 'seo', 'bad', sprintf( __( 'Almost no text (%s words)', 'iacloud-geo' ), number_format_i18n( $words ) ), __( 'With so little text, Google and AI have nothing to understand or quote.', 'iacloud-geo' ) );
		}

		if ( $page['images'] && $page['images_noalt'] ) {
			/* translators: 1: images without alt, 2: total images. */
			$c[] = self::check( 'seo', 'warn', sprintf( __( '%1$d of %2$d images have no alternative text', 'iacloud-geo' ), $page['images_noalt'], $page['images'] ), __( 'Describe each image in its "Alternative text" field in the Media Library.', 'iacloud-geo' ) );
		} elseif ( $page['images'] ) {
			$c[] = self::check( 'seo', 'good', __( 'All images have alternative text', 'iacloud-geo' ), '' );
		}

		if ( $page['internal'] < 3 ) {
			$c[] = self::check( 'seo', 'warn', __( 'Few links to other pages of your website', 'iacloud-geo' ), __( 'Link to your services, contact page and related articles.', 'iacloud-geo' ) );
		}
		if ( ! $page['lang'] ) {
			$c[] = self::check( 'seo', 'warn', __( 'The page does not say its language', 'iacloud-geo' ), __( 'Your theme should add the lang attribute; check Settings > General > Site language.', 'iacloud-geo' ) );
		}

		// AI (GEO).
		if ( $page['first_p'] >= 15 && $page['first_p'] <= 90 ) {
			$c[] = self::check( 'geo', 'good', __( 'Starts with a clear paragraph', 'iacloud-geo' ), '' );
		} else {
			$c[] = self::check( 'geo', 'warn', __( 'No short, direct answer at the start', 'iacloud-geo' ), __( 'Open with 2–3 sentences that answer: what is this, for whom and where. AI often quotes exactly that paragraph.', 'iacloud-geo' ) );
		}

		$schema = $page['schema'];
		$local  = array_intersect( $schema, array_merge( array_keys( IACAIV_Business::types() ), array( 'Organization', 'Corporation' ) ) );
		if ( $local ) {
			/* translators: %s: list of schema types. */
			$c[] = self::check( 'geo', 'good', sprintf( __( 'Business card for AI found (%s)', 'iacloud-geo' ), implode( ', ', array_slice( array_values( $local ), 0, 3 ) ) ), '' );
		} else {
			$c[] = self::check( 'geo', 'warn', __( 'No business card (structured data) on this page', 'iacloud-geo' ), __( 'Fill in the "Business card" tab: name, address, opening hours and phone in the format Google and AI understand.', 'iacloud-geo' ) );
		}
		if ( $page['schema_bad'] ) {
			$c[] = self::check( 'geo', 'warn', __( 'Some structured data is broken', 'iacloud-geo' ), __( 'A JSON-LD block cannot be read. Check it with Google\'s Rich Results Test.', 'iacloud-geo' ) );
		}

		$biz  = IACAIV_Settings::get( 'business' );
		$text = function_exists( 'mb_strtolower' ) ? mb_strtolower( $page['text'] ) : strtolower( $page['text'] );
		if ( $biz['phone'] ) {
			$digits = preg_replace( '/\D/', '', $biz['phone'] );
			$plain  = preg_replace( '/\D/', '', $page['text'] );
			if ( strlen( $digits ) >= 6 && false !== strpos( $plain, substr( $digits, -9 ) ) ) {
				$c[] = self::check( 'geo', 'good', __( 'Your phone number is written on the page', 'iacloud-geo' ), '' );
			} elseif ( $page['tel_links'] ) {
				$c[] = self::check( 'geo', 'warn', __( 'Your phone is only inside a button, not written as text', 'iacloud-geo' ), __( 'Write the number as text too (for example in the footer, or with the [iacaiv_business_card] shortcode).', 'iacloud-geo' ) );
			} else {
				$c[] = self::check( 'geo', 'warn', __( 'Your phone number does not appear on the page', 'iacloud-geo' ), __( 'Show it as text, for example with the [iacaiv_business_card] shortcode.', 'iacloud-geo' ) );
			}
		} elseif ( $page['tel_links'] ) {
			$c[] = self::check( 'geo', 'warn', __( 'There is a call button, but the business card has no phone', 'iacloud-geo' ), __( 'Add your phone in the "Business card" tab so it can be checked.', 'iacloud-geo' ) );
		}

		if ( $biz['city'] ) {
			$city = function_exists( 'mb_strtolower' ) ? mb_strtolower( $biz['city'] ) : strtolower( $biz['city'] );
			if ( false !== strpos( $text, $city ) ) {
				/* translators: %s: city. */
				$c[] = self::check( 'geo', 'good', sprintf( __( 'Mentions where you are (%s)', 'iacloud-geo' ), $biz['city'] ), '' );
			} else {
				/* translators: %s: city. */
				$c[] = self::check( 'geo', 'warn', sprintf( __( 'The text does not mention %s', 'iacloud-geo' ), $biz['city'] ), __( 'Say where you work in the text: AI recommends local businesses when the place is clear.', 'iacloud-geo' ) );
			}
		}

		if ( $page['questions'] >= 2 || in_array( 'FAQPage', $schema, true ) ) {
			$c[] = self::check( 'geo', 'good', __( 'Answers common questions', 'iacloud-geo' ), '' );
		} else {
			$c[] = self::check( 'geo', 'warn', __( 'No questions and answers', 'iacloud-geo' ), __( 'Add a few questions your customers ask, as headings ending in "?", each with a short answer.', 'iacloud-geo' ) );
		}

		if ( $page['modified'] ) {
			$c[] = self::check( 'geo', 'good', __( 'Shows when it was last updated', 'iacloud-geo' ), '' );
		} else {
			$c[] = self::check( 'geo', 'warn', __( 'No update date', 'iacloud-geo' ), __( 'AI prefers recent information. Most SEO plugins add the date; on pages, mention "Updated in…" when it matters.', 'iacloud-geo' ) );
		}

		return $c;
	}
}
