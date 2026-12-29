<?php
/**
 * AI crawlers: the list (one place to update), the robots.txt switches and a
 * small robots.txt reader to tell whether a crawler may open a page.
 *
 * @package IacloudGeo
 */

defined( 'ABSPATH' ) || exit;

/**
 * AI crawlers.
 */
class IACAIV_Bots {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'robots_txt', array( __CLASS__, 'robots_txt' ), 20, 2 );
	}

	/**
	 * Known AI crawlers. "search" and "user" bring visitors (they read the page
	 * to answer someone); "training" only collects text to train models.
	 *
	 * @return array token => data
	 */
	public static function all() {
		$bots = array(
			'OAI-SearchBot'      => array( 'OpenAI', 'ChatGPT', 'search', 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko); compatible; OAI-SearchBot/1.0; +https://openai.com/searchbot' ),
			'ChatGPT-User'       => array( 'OpenAI', 'ChatGPT', 'user', 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko); compatible; ChatGPT-User/1.0; +https://openai.com/bot' ),
			'GPTBot'             => array( 'OpenAI', 'ChatGPT', 'training', 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko); compatible; GPTBot/1.1; +https://openai.com/gptbot' ),
			'PerplexityBot'      => array( 'Perplexity', 'Perplexity', 'search', 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; PerplexityBot/1.0; +https://perplexity.ai/perplexitybot)' ),
			'Perplexity-User'    => array( 'Perplexity', 'Perplexity', 'user', 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; Perplexity-User/1.0; +https://perplexity.ai/perplexity-user)' ),
			'Claude-SearchBot'   => array( 'Anthropic', 'Claude', 'search', 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; Claude-SearchBot/1.0; +https://www.anthropic.com)' ),
			'Claude-User'        => array( 'Anthropic', 'Claude', 'user', 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; Claude-User/1.0; +https://www.anthropic.com)' ),
			'ClaudeBot'          => array( 'Anthropic', 'Claude', 'training', 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; ClaudeBot/1.0; +claudebot@anthropic.com)' ),
			'Google-Extended'    => array( 'Google', 'Gemini', 'training', '' ),
			'Applebot-Extended'  => array( 'Apple', 'Apple Intelligence', 'training', '' ),
			'DuckAssistBot'      => array( 'DuckDuckGo', 'DuckAssist', 'search', 'DuckAssistBot/1.2; (+http://duckduckgo.com/duckassistbot.html)' ),
			'MistralAI-User'     => array( 'Mistral', 'Le Chat', 'user', 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; MistralAI-User/1.0; +https://docs.mistral.ai/robots)' ),
			'Amazonbot'          => array( 'Amazon', 'Alexa', 'search', 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; Amazonbot/0.1; +https://developer.amazon.com/support/amazonbot)' ),
			'Meta-ExternalAgent' => array( 'Meta', 'Meta AI', 'training', 'meta-externalagent/1.1 (+https://developers.facebook.com/docs/sharing/webmasters/crawler)' ),
			'CCBot'              => array( 'Common Crawl', 'Common Crawl', 'training', 'CCBot/2.0 (https://commoncrawl.org/faq/)' ),
			'Bytespider'         => array( 'ByteDance', 'Doubao', 'training', 'Mozilla/5.0 (Linux; Android 5.0) AppleWebKit/537.36 (KHTML, like Gecko) Mobile Safari/537.36 (compatible; Bytespider; spider-feedback@bytedance.com)' ),
		);

		$out = array();
		foreach ( $bots as $token => $data ) {
			$out[ $token ] = array(
				'company' => $data[0],
				'product' => $data[1],
				'kind'    => $data[2],
				'ua'      => $data[3],
			);
		}

		/**
		 * Filters the list of AI crawlers.
		 *
		 * @param array $out token => company, product, kind (search|user|training), ua.
		 */
		return apply_filters( 'iacaiv_bots', $out );
	}

	/**
	 * Crawlers offered in "How AI sees you".
	 *
	 * @return array token => label
	 */
	public static function inspect_as() {
		return array(
			'OAI-SearchBot'    => 'ChatGPT (OAI-SearchBot)',
			'ClaudeBot'        => 'Claude (ClaudeBot)',
			'PerplexityBot'    => 'Perplexity (PerplexityBot)',
			'Googlebot'        => 'Google (Googlebot)',
		);
	}

	/**
	 * User agent used to download a page as a given crawler.
	 *
	 * @param string $token Crawler token.
	 * @return string
	 */
	public static function user_agent( $token ) {
		if ( 'Googlebot' === $token ) {
			return 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)';
		}
		$bots = self::all();
		return isset( $bots[ $token ] ) && $bots[ $token ]['ua'] ? $bots[ $token ]['ua'] : 'Mozilla/5.0 (compatible; ' . $token . ')';
	}

	/**
	 * Human explanation of a crawler kind.
	 *
	 * @param string $kind Kind.
	 * @return string
	 */
	public static function kind_label( $kind ) {
		switch ( $kind ) {
			case 'search':
				return __( 'Search: reads your pages to show them in AI answers', 'iacloud-geo' );
			case 'user':
				return __( 'Visit on request: opens your page when someone asks the AI about it', 'iacloud-geo' );
			default:
				return __( 'Training: copies text to train AI models (brings no visitors)', 'iacloud-geo' );
		}
	}

	/**
	 * Crawlers blocked in the settings.
	 *
	 * @return string[]
	 */
	public static function blocked() {
		$saved = IACAIV_Settings::get( 'bots' );
		$all   = self::all();
		$out   = array();
		foreach ( (array) $saved as $token => $state ) {
			if ( 'block' === $state && isset( $all[ $token ] ) ) {
				$out[] = $token;
			}
		}
		return $out;
	}

	/**
	 * Whether the site has a real robots.txt file (then WordPress does not
	 * generate one and our switches cannot work).
	 *
	 * @return bool
	 */
	public static function has_physical_file() {
		return file_exists( ABSPATH . 'robots.txt' );
	}

	/**
	 * Lines added to robots.txt for the blocked crawlers.
	 *
	 * @return string
	 */
	public static function rules() {
		$blocked = self::blocked();
		if ( ! $blocked ) {
			return '';
		}
		$out = "\n# iacloud GEO\n";
		foreach ( $blocked as $token ) {
			$out .= 'User-agent: ' . $token . "\nDisallow: /\n\n";
		}
		return $out;
	}

	/**
	 * Adds the rules to the virtual robots.txt. Always, also on a site set to
	 * "noindex": since WordPress 5.3 its robots.txt stays open in that case.
	 *
	 * @param string $output Robots.txt.
	 * @param bool   $public Whether the site is public (not used).
	 * @return string
	 */
	public static function robots_txt( $output, $public ) {
		unset( $public );
		return rtrim( $output ) . "\n" . self::rules();
	}

	/**
	 * Downloads the live robots.txt of this site.
	 *
	 * @return string|null Null when it cannot be read.
	 */
	public static function fetch_live() {
		$response = IACAIV_Inspector::get( home_url( '/robots.txt' ), 'Mozilla/5.0 (compatible; AIVisibilityCheck/1.0)' );
		if ( is_wp_error( $response ) ) {
			return null;
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( 404 === $code ) {
			return '';
		}
		if ( 200 !== $code ) {
			return null;
		}
		return (string) wp_remote_retrieve_body( $response );
	}

	/**
	 * Whether a crawler may open a path according to robots.txt
	 * (groups by user agent, longest matching rule wins, "*" and "$" wildcards).
	 *
	 * @param string $robots Robots.txt contents.
	 * @param string $token  Crawler token.
	 * @param string $path   Path (with query string).
	 * @return bool
	 */
	public static function allowed( $robots, $token, $path ) {
		$groups  = array();
		$current = array();
		$agents  = array();
		$in_rule = false;

		foreach ( preg_split( '/\R/', (string) $robots ) as $line ) {
			$line = trim( preg_replace( '/#.*$/', '', $line ) );
			if ( '' === $line || false === strpos( $line, ':' ) ) {
				continue;
			}
			list( $field, $value ) = array_map( 'trim', explode( ':', $line, 2 ) );
			$field                 = strtolower( $field );

			if ( 'user-agent' === $field ) {
				if ( $in_rule ) {
					$groups[] = array( $agents, $current );
					$agents   = array();
					$current  = array();
					$in_rule  = false;
				}
				$agents[] = strtolower( $value );
			} elseif ( 'allow' === $field || 'disallow' === $field ) {
				$in_rule   = true;
				$current[] = array( $field, $value );
			}
		}
		if ( $agents ) {
			$groups[] = array( $agents, $current );
		}

		$token = strtolower( $token );
		$rules = null;
		foreach ( $groups as $group ) {
			if ( in_array( $token, $group[0], true ) ) {
				$rules = array_merge( (array) $rules, $group[1] );
			}
		}
		if ( null === $rules ) {
			foreach ( $groups as $group ) {
				if ( in_array( '*', $group[0], true ) ) {
					$rules = array_merge( (array) $rules, $group[1] );
				}
			}
		}
		if ( ! $rules ) {
			return true;
		}

		$best_len = -1;
		$allowed  = true;
		foreach ( $rules as $rule ) {
			list( $type, $pattern ) = $rule;
			if ( '' === $pattern ) {
				continue;
			}
			$regex = '#^' . str_replace( array( '\*', '\$' ), array( '.*', '$' ), preg_quote( $pattern, '#' ) ) . '#';
			if ( preg_match( $regex, $path ) ) {
				$len = strlen( $pattern );
				if ( $len > $best_len || ( $len === $best_len && 'allow' === $type ) ) {
					$best_len = $len;
					$allowed  = ( 'allow' === $type );
				}
			}
		}
		return $allowed;
	}
}
