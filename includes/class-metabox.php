<?php
/**
 * SEO + AI traffic light in the editor of pages and posts.
 * Quick checks of the saved content, plus the last "How AI sees you" result.
 *
 * @package IacloudGeo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Editor box.
 */
class IACAIV_Metabox {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'add' ) );
	}

	/**
	 * Adds the box to public post types.
	 */
	public static function add() {
		$types = get_post_types( array( 'public' => true ) );
		unset( $types['attachment'] );
		foreach ( $types as $type ) {
			add_meta_box( 'iacaiv-box', __( 'iacloud GEO', 'iacloud-geo' ), array( __CLASS__, 'render' ), $type, 'side', 'default' );
		}
	}

	/**
	 * Quick checks of a post.
	 *
	 * @param WP_Post $post Post.
	 * @return array[] status, label, tip
	 */
	public static function checks( $post ) {
		$content = (string) $post->post_content;
		$out     = array();
		$text    = wp_strip_all_tags( strip_shortcodes( $content ) );
		$words   = IACAIV_Inspector::count_words( $text );

		if ( $words >= 300 ) {
			/* translators: %s: number of words. */
			$out[] = array( 'good', sprintf( __( '%s words', 'iacloud-geo' ), number_format_i18n( $words ) ), '' );
		} else {
			/* translators: %s: number of words. */
			$out[] = array( $words >= 100 ? 'warn' : 'bad', sprintf( __( 'Only %s words', 'iacloud-geo' ), number_format_i18n( $words ) ), __( 'Aim for 300 words or more.', 'iacloud-geo' ) );
		}

		$h2 = preg_match_all( '/<h2[\s>]/i', $content );
		$out[] = $h2 >= 2
			? array( 'good', __( 'Has subheadings (H2)', 'iacloud-geo' ), '' )
			: array( 'warn', __( 'Few subheadings (H2)', 'iacloud-geo' ), __( 'Split the text into sections.', 'iacloud-geo' ) );

		preg_match_all( '/<h[2-4][^>]*>(.*?)<\/h[2-4]>/is', $content, $heads );
		$questions = 0;
		foreach ( $heads[1] as $head ) {
			if ( '?' === substr( trim( wp_strip_all_tags( $head ) ), -1 ) ) {
				++$questions;
			}
		}
		$out[] = $questions >= 2
			? array( 'good', __( 'Answers questions', 'iacloud-geo' ), '' )
			: array( 'warn', __( 'No questions and answers', 'iacloud-geo' ), __( 'Add 2–3 headings ending in "?" with short answers.', 'iacloud-geo' ) );

		$first = 0;
		if ( preg_match_all( '/<p[^>]*>(.*?)<\/p>/is', $content, $paras ) ) {
			foreach ( $paras[1] as $p ) {
				$n = IACAIV_Inspector::count_words( wp_strip_all_tags( $p ) );
				if ( $n >= 8 ) {
					$first = $n;
					break;
				}
			}
		}
		$out[] = ( $first >= 15 && $first <= 90 )
			? array( 'good', __( 'Clear opening paragraph', 'iacloud-geo' ), '' )
			: array( 'warn', __( 'No short, direct answer at the start', 'iacloud-geo' ), __( 'Open with 2–3 sentences: what, for whom, where.', 'iacloud-geo' ) );

		$imgs  = preg_match_all( '/<img\b[^>]*>/i', $content, $img_tags );
		$noalt = 0;
		foreach ( $img_tags[0] as $tag ) {
			if ( ! preg_match( '/\balt\s*=\s*"[^"]+"/i', $tag ) ) {
				++$noalt;
			}
		}
		if ( $imgs ) {
			$out[] = $noalt
				/* translators: %d: number of images. */
				? array( 'warn', sprintf( _n( '%d image without alternative text', '%d images without alternative text', $noalt, 'iacloud-geo' ), $noalt ), __( 'Describe them in the image settings.', 'iacloud-geo' ) )
				: array( 'good', __( 'Images described', 'iacloud-geo' ), '' );
		}

		$home  = preg_quote( (string) wp_parse_url( home_url(), PHP_URL_HOST ), '/' );
		$links = preg_match_all( '/<a\s[^>]*href="(?:\/(?!\/)|https?:\/\/' . $home . ')/i', $content );
		$out[] = $links >= 2
			? array( 'good', __( 'Links to other pages', 'iacloud-geo' ), '' )
			: array( 'warn', __( 'Few links to your other pages', 'iacloud-geo' ), __( 'Link to services or contact.', 'iacloud-geo' ) );

		return $out;
	}

	/**
	 * Renders the box.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function render( $post ) {
		$last   = IACAIV_Inspector::last( $post->ID );
		$link   = admin_url( 'admin.php?page=' . IACAIV_Admin::SLUG . '&tab=inspect&url=' . rawurlencode( get_permalink( $post ) ) );
		$public = 'publish' === $post->post_status;
		?>
		<div class="iacaiv-box">
			<?php if ( $last ) : ?>
				<p class="iacaiv-box-score">
					<span class="iacaiv-score iacaiv-score-<?php echo esc_attr( IACAIV_Admin::score_class( $last['score'] ) ); ?>"><?php echo esc_html( $last['score'] ); ?></span>
					<?php
					/* translators: %s: date. */
					echo esc_html( sprintf( __( '"How AI sees you" on %s', 'iacloud-geo' ), wp_date( get_option( 'date_format' ), $last['time'] ) ) );
					?>
				</p>
			<?php endif; ?>
			<ul class="iacaiv-box-list">
				<?php foreach ( self::checks( $post ) as $check ) : ?>
					<li class="iacaiv-st-<?php echo esc_attr( $check[0] ); ?>">
						<span class="iacaiv-dot" aria-hidden="true"></span>
						<span><?php echo esc_html( $check[1] ); ?><?php if ( $check[2] ) : ?><small><?php echo esc_html( $check[2] ); ?></small><?php endif; ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
			<p class="description"><?php esc_html_e( 'Checks of the saved content. Save to update.', 'iacloud-geo' ); ?></p>
			<?php if ( $public ) : ?>
				<p><a class="button" href="<?php echo esc_url( $link ); ?>"><?php esc_html_e( 'How AI sees this page', 'iacloud-geo' ); ?></a></p>
			<?php else : ?>
				<p class="description"><?php esc_html_e( 'Publish it to see how AI reads it.', 'iacloud-geo' ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}
}
