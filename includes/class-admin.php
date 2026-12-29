<?php
/**
 * Admin screen: iacloud GEO menu with its tabs.
 *
 * @package IacloudGeo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin page.
 */
class IACAIV_Admin {

	const SLUG = 'iacloud-geo';

	/**
	 * Screen hook suffix.
	 *
	 * @var string
	 */
	private static $hook = '';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_iacaiv_save', array( __CLASS__, 'save' ) );
		add_filter( 'plugin_action_links_' . IACAIV_BASENAME, array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Adds the menu.
	 */
	public static function menu() {
		self::$hook = add_menu_page(
			__( 'iacloud GEO', 'iacloud-geo' ),
			__( 'iacloud GEO', 'iacloud-geo' ),
			'manage_options',
			self::SLUG,
			array( __CLASS__, 'render' ),
			'dashicons-visibility',
			82
		);
	}

	/**
	 * Settings link in the plugins list.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift(
			$links,
			sprintf( '<a href="%s">%s</a>', esc_url( self::url() ), esc_html__( 'Open', 'iacloud-geo' ) )
		);
		return $links;
	}

	/**
	 * URL of a tab.
	 *
	 * @param string $tab  Tab.
	 * @param array  $args Extra query args.
	 * @return string
	 */
	public static function url( $tab = '', $args = array() ) {
		$args = array_merge( array( 'page' => self::SLUG ), $tab ? array( 'tab' => $tab ) : array(), $args );
		return add_query_arg( $args, admin_url( 'admin.php' ) );
	}

	/**
	 * Colour class of a score.
	 *
	 * @param int $score Score.
	 * @return string
	 */
	public static function score_class( $score ) {
		return $score >= 80 ? 'good' : ( $score >= 50 ? 'warn' : 'bad' );
	}

	/**
	 * Circular score gauge (SVG, no external files).
	 *
	 * @param int    $score Score 0-100.
	 * @param string $size  'big' or 'small'.
	 * @return string
	 */
	public static function ring( $score, $size = 'big' ) {
		$score = max( 0, min( 100, (int) $score ) );
		$len   = round( 263.89 * $score / 100, 2 );
		return sprintf(
			'<span class="iacaiv-ring iacaiv-ring-%1$s iacaiv-ring-%2$s" role="img" aria-label="%3$s"><svg viewBox="0 0 100 100" aria-hidden="true"><circle class="iacaiv-ring-bg" cx="50" cy="50" r="42"/><circle class="iacaiv-ring-fg" cx="50" cy="50" r="42" stroke-dasharray="%4$s 263.89"/></svg><b>%5$d</b></span>',
			esc_attr( $size ),
			esc_attr( self::score_class( $score ) ),
			/* translators: %d: score out of 100. */
			esc_attr( sprintf( __( 'Score: %d out of 100', 'iacloud-geo' ), $score ) ),
			esc_attr( $len ),
			$score
		);
	}

	/**
	 * Empty state with an icon.
	 *
	 * @param string $icon Dashicon name (without the dashicons- prefix).
	 * @param string $text Text.
	 * @return string
	 */
	public static function empty_state( $icon, $text ) {
		return '<div class="iacaiv-empty-state"><span class="iacaiv-empty-icon dashicons dashicons-' . esc_attr( $icon ) . '" aria-hidden="true"></span><p>' . esc_html( $text ) . '</p></div>';
	}

	/**
	 * Icon of a tab.
	 *
	 * @param string $tab Tab.
	 * @return string Dashicon name.
	 */
	public static function tab_icon( $tab ) {
		$icons = array(
			'overview' => 'dashboard',
			'inspect'  => 'visibility',
			'ask'      => 'format-chat',
			'business' => 'store',
			'bots'     => 'shield',
			'visits'   => 'chart-bar',
			'bulk'     => 'list-view',
			'report'   => 'media-document',
			'crawlers' => 'admin-site-alt3',
			'tools'    => 'admin-tools',
			'pro'      => 'star-filled',
		);
		return isset( $icons[ $tab ] ) ? $icons[ $tab ] : 'admin-generic';
	}

	/**
	 * Version for a file's URL: changes with every new copy of the file, so
	 * browsers never keep an old style sheet after an update.
	 *
	 * @param string $file File inside the plugin.
	 * @return string
	 */
	public static function asset_version( $file ) {
		$time = @filemtime( IACAIV_DIR . $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- missing file just falls back to the version.
		return $time ? IACAIV_VERSION . '.' . $time : IACAIV_VERSION;
	}

	/**
	 * Scripts and styles.
	 *
	 * @param string $hook Hook suffix.
	 */
	public static function assets( $hook ) {
		$ver = self::asset_version( 'assets/admin.css' );
		if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			wp_enqueue_style( 'iacaiv-admin', IACAIV_URL . 'assets/admin.css', array(), $ver );
			return;
		}
		if ( $hook !== self::$hook ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'iacaiv-admin', IACAIV_URL . 'assets/admin.css', array(), $ver );
		wp_enqueue_script( 'iacaiv-admin', IACAIV_URL . 'assets/admin.js', array( 'jquery' ), self::asset_version( 'assets/admin.js' ), true );
		wp_localize_script(
			'iacaiv-admin',
			'iacaivAdmin',
			array(
				'ajax'    => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'iacaiv' ),
				'home'    => home_url( '/' ),
				'engines' => IACAIV_Questions::engines(),
				'i18n'    => array(
					'checking'     => __( 'Downloading the page as the crawler does…', 'iacloud-geo' ),
					'comparing'    => __( 'Comparing with what a person sees…', 'iacloud-geo' ),
					'error'        => __( 'Something went wrong. Try again in a moment.', 'iacloud-geo' ),
					'access'       => __( 'Can the AI get in?', 'iacloud-geo' ),
					'seo'          => __( 'SEO: Google basics', 'iacloud-geo' ),
					'geo'          => __( 'GEO: easy for AI to understand and quote', 'iacloud-geo' ),
					'person'       => __( 'A person sees', 'iacloud-geo' ),
					'crawler'      => __( 'The AI reads', 'iacloud-geo' ),
					'words'        => __( 'words', 'iacloud-geo' ),
					/* translators: %d: number of text blocks. */
					'hiddenBad'    => __( '%d pieces of text only appear with JavaScript: the AI does not see them', 'iacloud-geo' ),
					'hiddenTip'    => __( 'Tabs, sliders, accordions or effects that load text with JavaScript. Put the important text directly in the page, or use blocks that write it in the HTML.', 'iacloud-geo' ),
					'hiddenGood'   => __( 'Everything a person reads is also in the HTML: the AI sees it', 'iacloud-geo' ),
					'hiddenList'   => __( 'Text the AI does not see', 'iacloud-geo' ),
					'noCompare'    => __( 'The page could not be opened here to compare it with what a person sees (it may forbid being shown in a frame). The other checks are still valid.', 'iacloud-geo' ),
					'rawText'      => __( 'See the text exactly as the AI reads it', 'iacloud-geo' ),
					'headings'     => __( 'Headings the AI reads', 'iacloud-geo' ),
					'robots'       => __( 'robots.txt: who may read this page', 'iacloud-geo' ),
					'yes'          => __( 'Allowed', 'iacloud-geo' ),
					'no'           => __( 'Blocked', 'iacloud-geo' ),
					'unknown'      => __( 'Unknown', 'iacloud-geo' ),
					'score'        => __( 'Score', 'iacloud-geo' ),
					'schema'       => __( 'Structured data found', 'iacloud-geo' ),
					'none'         => __( 'none', 'iacloud-geo' ),
					'copied'       => __( 'Question copied. Paste it in the chat (Ctrl+V or ⌘+V).', 'iacloud-geo' ),
					'saved'        => __( 'Saved', 'iacloud-geo' ),
					'chooseImage'  => __( 'Choose image', 'iacloud-geo' ),
					'useImage'     => __( 'Use this image', 'iacloud-geo' ),
					'seconds'      => __( 's', 'iacloud-geo' ),
				),
			)
		);
	}

	/**
	 * Tabs.
	 *
	 * @return array slug => label
	 */
	public static function tabs() {
		$tabs = array(
			'overview' => __( 'Overview', 'iacloud-geo' ),
			'inspect'  => __( 'How AI sees you', 'iacloud-geo' ),
			'ask'      => __( 'Ask the AI', 'iacloud-geo' ),
			'business' => __( 'Business card', 'iacloud-geo' ),
			'bots'     => __( 'AI crawlers', 'iacloud-geo' ),
			'visits'   => __( 'Visits from AI', 'iacloud-geo' ),
		);
		/**
		 * Lets the Pro version add tabs.
		 *
		 * @param array $tabs Tabs.
		 */
		$tabs = apply_filters( 'iacaiv_tabs', $tabs );
		if ( iacaiv_fs()->is_not_paying() ) {
			$tabs['pro'] = __( 'Pro', 'iacloud-geo' );
		}
		return $tabs;
	}

	/**
	 * Saves a section.
	 */
	public static function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'iacloud-geo' ) );
		}
		check_admin_referer( 'iacaiv_save' );
		$section = isset( $_POST['section'] ) ? sanitize_key( wp_unslash( $_POST['section'] ) ) : '';
		$tab     = $section;

		switch ( $section ) {
			case 'business':
				$raw = isset( $_POST['business'] ) && is_array( $_POST['business'] ) ? wp_unslash( $_POST['business'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized below.
				IACAIV_Settings::update(
					array(
						'business'       => IACAIV_Settings::sanitize_business( $raw ),
						'schema_enabled' => empty( $_POST['schema_enabled'] ) ? 0 : 1,
					)
				);
				break;

			case 'ask':
				$lines = isset( $_POST['questions'] ) ? IACAIV_Settings::lines( sanitize_textarea_field( wp_unslash( $_POST['questions'] ) ) ) : array();
				$lines = array_slice( array_map( 'sanitize_text_field', $lines ), 0, IACAIV_Questions::MAX_QUESTIONS );
				IACAIV_Settings::update( array( 'questions' => $lines ) );
				break;

			case 'bots':
				$raw  = isset( $_POST['bots'] ) && is_array( $_POST['bots'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['bots'] ) ) : array();
				$bots = array();
				foreach ( array_keys( IACAIV_Bots::all() ) as $token ) {
					$key = sanitize_key( $token );
					if ( isset( $raw[ $key ] ) && 'block' === $raw[ $key ] ) {
						$bots[ $token ] = 'block';
					}
				}
				IACAIV_Settings::update( array( 'bots' => $bots ) );
				break;

			case 'visits':
				IACAIV_Settings::update( array( 'track_visits' => empty( $_POST['track_visits'] ) ? 0 : 1 ) );
				break;

			default:
				/**
				 * Lets the Pro version save its own sections.
				 *
				 * @param string $section Section.
				 */
				do_action( 'iacaiv_save_section', $section );
		}

		wp_safe_redirect( self::url( $tab, array( 'saved' => 1 ) ) );
		exit;
	}

	/**
	 * Opens a settings form.
	 *
	 * @param string $section Section.
	 */
	public static function form_open( $section ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="iacaiv-form">';
		echo '<input type="hidden" name="action" value="iacaiv_save">';
		echo '<input type="hidden" name="section" value="' . esc_attr( $section ) . '">';
		wp_nonce_field( 'iacaiv_save' );
	}

	/**
	 * Closes a settings form.
	 */
	public static function form_close() {
		echo '<p class="iacaiv-save">';
		submit_button( __( 'Save changes', 'iacloud-geo' ), 'primary', 'submit', false );
		echo '</p></form>';
	}

	/**
	 * Renders the screen.
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$tabs = self::tabs();
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'overview'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $tabs[ $tab ] ) ) {
			$tab = 'overview';
		}
		?>
		<div class="wrap iacaiv">
			<header class="iacaiv-head">
				<span class="iacaiv-logo" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 4.5c-5 0-8.6 4.3-9.6 6.8a1.9 1.9 0 0 0 0 1.4C3.4 15.2 7 19.5 12 19.5s8.6-4.3 9.6-6.8a1.9 1.9 0 0 0 0-1.4C20.6 8.8 17 4.5 12 4.5Z" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="12" r="3.2" fill="currentColor"/><path d="M18.5 2.5l.6 1.5 1.5.6-1.5.6-.6 1.5-.6-1.5-1.5-.6 1.5-.6z" fill="currentColor"/></svg></span>
				<div class="iacaiv-head-text">
					<h1><?php esc_html_e( 'iacloud GEO', 'iacloud-geo' ); ?></h1>
					<p><?php esc_html_e( 'Can Google and AI assistants find you? Find out, and see what to fix.', 'iacloud-geo' ); ?></p>
				</div>
				<span class="iacaiv-badge<?php echo iacaiv_fs()->is_not_paying() ? '' : ' iacaiv-badge-pro'; ?>"><?php echo iacaiv_fs()->is_not_paying() ? esc_html__( 'Free', 'iacloud-geo' ) : esc_html__( 'Pro', 'iacloud-geo' ); ?></span>
			</header>
			<hr class="wp-header-end">

			<?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Changes saved.', 'iacloud-geo' ); ?></p></div>
			<?php endif; ?>

			<div class="iacaiv-layout">
				<nav class="iacaiv-tabs" aria-label="<?php esc_attr_e( 'iacloud GEO sections', 'iacloud-geo' ); ?>">
					<?php foreach ( $tabs as $slug => $label ) : ?>
						<a href="<?php echo esc_url( self::url( $slug ) ); ?>" class="iacaiv-tab iacaiv-tab-<?php echo esc_attr( $slug ); ?><?php echo $slug === $tab ? ' is-active' : ''; ?>"<?php echo $slug === $tab ? ' aria-current="page"' : ''; ?>><span class="dashicons dashicons-<?php echo esc_attr( self::tab_icon( $slug ) ); ?>" aria-hidden="true"></span><span><?php echo esc_html( $label ); ?></span></a>
					<?php endforeach; ?>
				</nav>

				<main class="iacaiv-body">
					<h2 class="iacaiv-title"><?php echo esc_html( $tabs[ $tab ] ); ?></h2>
					<?php
					$method = 'tab_' . $tab;
					if ( method_exists( __CLASS__, $method ) ) {
						self::$method();
					} else {
						/**
						 * Renders a tab added by the Pro version.
						 */
						do_action( 'iacaiv_render_tab_' . $tab );
					}
					?>
				</main>
			</div>
		</div>
		<?php
	}

	/**
	 * Overview.
	 */
	private static function tab_overview() {
		$home     = IACAIV_Inspector::last( 0 );
		$public   = (bool) get_option( 'blog_public' );
		$blocked  = array_intersect( IACAIV_Bots::blocked(), array( 'OAI-SearchBot', 'ChatGPT-User', 'PerplexityBot', 'Perplexity-User', 'Claude-SearchBot', 'Claude-User' ) );
		$complete = IACAIV_Business::completeness();
		$summary  = IACAIV_Questions::summary();
		$visits   = IACAIV_Visits::total( 30 );
		$answered = array_sum( $summary );
		$doors_ok = $public && ! $blocked;
		?>
		<div class="iacaiv-dash">
			<section class="iacaiv-card iacaiv-hero">
				<?php if ( $home ) : ?>
					<?php echo self::ring( $home['score'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in ring(). ?>
				<?php else : ?>
					<span class="iacaiv-ring iacaiv-ring-big iacaiv-ring-none" aria-hidden="true"><svg viewBox="0 0 100 100"><circle class="iacaiv-ring-bg" cx="50" cy="50" r="42"/></svg><b>?</b></span>
				<?php endif; ?>
				<div class="iacaiv-hero-text">
					<span class="iacaiv-eyebrow"><?php esc_html_e( 'Your home page, as AI reads it', 'iacloud-geo' ); ?></span>
					<?php if ( $home ) : ?>
						<p class="iacaiv-hero-main">
							<?php
							/* translators: 1: number of problems, 2: number of improvements. */
							echo esc_html( sprintf( __( 'Problems: %1$d · improvements: %2$d', 'iacloud-geo' ), $home['bad'], $home['warn'] ) );
							?>
						</p>
						<p class="description">
							<?php
							/* translators: %s: date. */
							echo esc_html( sprintf( __( 'Checked on %s.', 'iacloud-geo' ), wp_date( get_option( 'date_format' ), $home['time'] ) ) );
							?>
						</p>
					<?php else : ?>
						<p class="iacaiv-hero-main"><?php esc_html_e( 'Not checked yet. It takes 10 seconds.', 'iacloud-geo' ); ?></p>
					<?php endif; ?>
					<p><a class="button button-primary" href="<?php echo esc_url( self::url( 'inspect', array( 'url' => home_url( '/' ), 'run' => 1 ) ) ); ?>"><?php esc_html_e( 'Check my home page', 'iacloud-geo' ); ?></a></p>
				</div>
			</section>

			<a class="iacaiv-card iacaiv-stat" href="<?php echo esc_url( self::url( 'visits' ) ); ?>">
				<span class="iacaiv-stat-icon dashicons dashicons-chart-bar" aria-hidden="true"></span>
				<span class="iacaiv-stat-label"><?php esc_html_e( 'Visitors sent by AI (30 days)', 'iacloud-geo' ); ?></span>
				<strong class="iacaiv-stat-value"><?php echo esc_html( number_format_i18n( $visits ) ); ?></strong>
				<span class="iacaiv-stat-foot"><?php echo IACAIV_Settings::get( 'track_visits' ) ? esc_html__( 'See details', 'iacloud-geo' ) . ' →' : esc_html__( 'Counting is switched off.', 'iacloud-geo' ); ?></span>
			</a>

			<a class="iacaiv-card iacaiv-stat" href="<?php echo esc_url( self::url( 'business' ) ); ?>">
				<span class="iacaiv-stat-icon dashicons dashicons-store" aria-hidden="true"></span>
				<span class="iacaiv-stat-label"><?php esc_html_e( 'Business card', 'iacloud-geo' ); ?></span>
				<strong class="iacaiv-stat-value"><?php echo esc_html( $complete ); ?><small>%</small></strong>
				<span class="iacaiv-meter"><span style="width:<?php echo esc_attr( $complete ); ?>%"></span></span>
				<span class="iacaiv-stat-foot"><?php esc_html_e( 'Fill in the card', 'iacloud-geo' ); ?> →</span>
			</a>

			<a class="iacaiv-card iacaiv-stat" href="<?php echo esc_url( self::url( 'ask' ) ); ?>">
				<span class="iacaiv-stat-icon dashicons dashicons-format-chat" aria-hidden="true"></span>
				<span class="iacaiv-stat-label"><?php esc_html_e( 'Do AI assistants recommend you?', 'iacloud-geo' ); ?></span>
				<?php if ( $answered ) : ?>
					<strong class="iacaiv-stat-value"><?php echo esc_html( number_format_i18n( $summary['me'] ) ); ?><small>/<?php echo esc_html( number_format_i18n( $answered ) ); ?></small></strong>
					<span class="iacaiv-chips">
						<?php foreach ( IACAIV_Questions::results() as $key => $label ) : ?>
							<span class="iacaiv-chip iacaiv-chip-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label . ': ' . $summary[ $key ] ); ?></span>
						<?php endforeach; ?>
					</span>
				<?php else : ?>
					<strong class="iacaiv-stat-value">—</strong>
					<span class="iacaiv-stat-note"><?php esc_html_e( 'Ask ChatGPT, Gemini or Perplexity what your customers would ask, and note if you appear.', 'iacloud-geo' ); ?></span>
				<?php endif; ?>
				<span class="iacaiv-stat-foot"><?php esc_html_e( 'Ask the AI', 'iacloud-geo' ); ?> →</span>
			</a>

			<section class="iacaiv-card iacaiv-doors">
				<div class="iacaiv-card-head">
					<span class="iacaiv-card-icon iacaiv-card-icon-<?php echo $doors_ok ? 'good' : 'warn'; ?> dashicons dashicons-shield" aria-hidden="true"></span>
					<h2><?php esc_html_e( 'Is the door open?', 'iacloud-geo' ); ?></h2>
				</div>
				<ul class="iacaiv-list">
					<?php if ( $public ) : ?>
						<li class="iacaiv-st-good"><span class="iacaiv-dot"></span><span><?php esc_html_e( 'Search engines may index your site', 'iacloud-geo' ); ?></span></li>
					<?php else : ?>
						<li class="iacaiv-st-bad"><span class="iacaiv-dot"></span><span><?php esc_html_e( 'Your site asks search engines not to index it', 'iacloud-geo' ); ?><small><?php esc_html_e( 'Settings > Reading.', 'iacloud-geo' ); ?></small></span></li>
					<?php endif; ?>
					<?php if ( $blocked ) : ?>
						<li class="iacaiv-st-warn"><span class="iacaiv-dot"></span><span>
							<?php
							/* translators: %s: list of crawlers. */
							echo esc_html( sprintf( __( 'You are blocking AI search crawlers: %s', 'iacloud-geo' ), implode( ', ', $blocked ) ) );
							?>
						</span></li>
					<?php else : ?>
						<li class="iacaiv-st-good"><span class="iacaiv-dot"></span><span><?php esc_html_e( 'AI search crawlers are allowed in', 'iacloud-geo' ); ?></span></li>
					<?php endif; ?>
					<?php if ( IACAIV_Bots::has_physical_file() ) : ?>
						<li class="iacaiv-st-warn"><span class="iacaiv-dot"></span><span><?php esc_html_e( 'Your site has its own robots.txt file: the crawler switches cannot change it', 'iacloud-geo' ); ?></span></li>
					<?php endif; ?>
				</ul>
				<p class="iacaiv-more"><a href="<?php echo esc_url( self::url( 'bots' ) ); ?>"><?php esc_html_e( 'AI crawlers', 'iacloud-geo' ); ?> →</a></p>
			</section>

			<section class="iacaiv-card iacaiv-card-note">
				<div class="iacaiv-card-head">
					<span class="iacaiv-card-icon dashicons dashicons-lightbulb" aria-hidden="true"></span>
					<h2><?php esc_html_e( 'The honest truth about GEO', 'iacloud-geo' ); ?></h2>
				</div>
				<p><?php esc_html_e( 'There is no magic trick to appear in AI answers. AI assistants use search engines and read your pages like any crawler: clear text in the HTML, good SEO, a complete business card and open doors to their crawlers. That is exactly what this plugin checks.', 'iacloud-geo' ); ?></p>
			</section>
		</div>
		<?php
	}

	/**
	 * How AI sees you.
	 */
	private static function tab_inspect() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$url = isset( $_GET['url'] ) ? esc_url_raw( wp_unslash( $_GET['url'] ) ) : home_url( '/' );
		$run = ! empty( $_GET['run'] ) || isset( $_GET['url'] );
		// phpcs:enable
		$pages = get_posts(
			array(
				'post_type'      => array( 'page', 'post' ),
				'post_status'    => 'publish',
				'posts_per_page' => 60,
				'orderby'        => 'menu_order title',
				'order'          => 'ASC',
			)
		);
		?>
		<div class="iacaiv-card">
			<h2><?php esc_html_e( 'See your page the way an AI crawler reads it', 'iacloud-geo' ); ?></h2>
			<p class="description"><?php esc_html_e( 'ChatGPT and Claude crawlers do not run JavaScript: they only read the HTML your server sends. We download the page the same way and compare it with what a person sees.', 'iacloud-geo' ); ?></p>
			<form class="iacaiv-inspect-form" data-autorun="<?php echo $run ? '1' : '0'; ?>">
				<label class="screen-reader-text" for="iacaiv-url"><?php esc_html_e( 'Page address', 'iacloud-geo' ); ?></label>
				<input type="url" id="iacaiv-url" class="regular-text" list="iacaiv-pages" value="<?php echo esc_attr( $url ); ?>" required>
				<datalist id="iacaiv-pages">
					<option value="<?php echo esc_attr( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home page', 'iacloud-geo' ); ?></option>
					<?php foreach ( $pages as $p ) : ?>
						<option value="<?php echo esc_attr( get_permalink( $p ) ); ?>"><?php echo esc_html( get_the_title( $p ) ); ?></option>
					<?php endforeach; ?>
				</datalist>
				<label class="screen-reader-text" for="iacaiv-bot"><?php esc_html_e( 'Crawler', 'iacloud-geo' ); ?></label>
				<select id="iacaiv-bot">
					<?php foreach ( IACAIV_Bots::inspect_as() as $token => $label ) : ?>
						<option value="<?php echo esc_attr( $token ); ?>"><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Check', 'iacloud-geo' ); ?></button>
			</form>
		</div>
		<div id="iacaiv-result" aria-live="polite"></div>
		<?php
	}

	/**
	 * Ask the AI.
	 */
	private static function tab_ask() {
		$questions = IACAIV_Questions::current();
		$own       = (array) IACAIV_Settings::get( 'questions' );
		$engines   = IACAIV_Questions::engines();
		$results   = IACAIV_Questions::results();
		$max       = IACAIV_Questions::MAX_QUESTIONS;
		?>
		<div class="iacaiv-card">
			<h2><?php esc_html_e( 'Ask the AI what your customers would ask', 'iacloud-geo' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Click an assistant: it opens in a new tab with the question ready (Gemini and Copilot: the question is copied, paste it). Then note what happened. Answers change from day to day, so check again every month.', 'iacloud-geo' ); ?></p>
			<?php if ( ! $questions ) : ?>
				<?php echo self::empty_state( 'format-chat', __( 'Fill in the business card (name, activity and city) and questions will be suggested, or write your own below.', 'iacloud-geo' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in empty_state(). ?>
			<?php else : ?>
				<p class="description">
					<?php
					echo esc_html(
						$own ? __( 'Your questions.', 'iacloud-geo' ) : __( 'Questions suggested from your business card.', 'iacloud-geo' )
					);
					?>
				</p>
				<div class="iacaiv-questions">
					<?php foreach ( $questions as $q ) : ?>
						<div class="iacaiv-q" data-question="<?php echo esc_attr( $q ); ?>">
							<p class="iacaiv-q-text">“<?php echo esc_html( $q ); ?>”</p>
							<div class="iacaiv-q-engines">
								<?php foreach ( $engines as $key => $engine ) : ?>
									<?php $last = IACAIV_Questions::last( $q, $key ); ?>
									<div class="iacaiv-engine" data-engine="<?php echo esc_attr( $key ); ?>">
										<button type="button" class="button iacaiv-open"><?php echo esc_html( $engine['name'] ); ?> ↗</button>
										<span class="iacaiv-results">
											<?php foreach ( $results as $rkey => $rlabel ) : ?>
												<button type="button" class="iacaiv-r iacaiv-r-<?php echo esc_attr( $rkey ); ?><?php echo $last && $last['r'] === $rkey ? ' is-on' : ''; ?>" data-result="<?php echo esc_attr( $rkey ); ?>" title="<?php echo esc_attr( $rlabel ); ?>"><?php echo esc_html( $rlabel ); ?></button>
											<?php endforeach; ?>
										</span>
										<small class="iacaiv-when"><?php echo $last ? esc_html( wp_date( get_option( 'date_format' ), $last['t'] ) ) : ''; ?></small>
									</div>
								<?php endforeach; ?>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>

		<?php
		/**
		 * Lets the Pro version add the history.
		 */
		do_action( 'iacaiv_after_questions' );
		?>

		<div class="iacaiv-card">
			<h2><?php esc_html_e( 'Your own questions', 'iacloud-geo' ); ?></h2>
			<?php self::form_open( 'ask' ); ?>
				<p class="description">
					<?php
					/* translators: %d: maximum number of questions. */
					echo esc_html( sprintf( __( 'One per line. Leave it empty to use the suggested ones. Up to %d are shown.', 'iacloud-geo' ), $max ) );
					?>
				</p>
				<textarea name="questions" rows="6" class="large-text" placeholder="<?php echo esc_attr( implode( "\n", IACAIV_Questions::suggested() ) ); ?>"><?php echo esc_textarea( implode( "\n", $own ) ); ?></textarea>
			<?php self::form_close(); ?>
		</div>
		<?php
	}

	/**
	 * Business card.
	 */
	private static function tab_business() {
		$b    = IACAIV_Settings::get( 'business' );
		$node = IACAIV_Business::node();
		$seo  = defined( 'WPSEO_VERSION' ) ? 'Yoast SEO' : ( class_exists( 'RankMath' ) ? 'Rank Math' : '' );
		self::form_open( 'business' );
		?>
		<div class="iacaiv-grid iacaiv-grid-2">
			<div class="iacaiv-card">
				<h2><?php esc_html_e( 'What you do', 'iacloud-geo' ); ?></h2>
				<?php
				self::field( 'name', __( 'Business name', 'iacloud-geo' ), $b );
				?>
				<p class="iacaiv-row">
					<label for="iacaiv-b-type"><?php esc_html_e( 'Type of business', 'iacloud-geo' ); ?></label>
					<select id="iacaiv-b-type" name="business[type]">
						<?php foreach ( IACAIV_Business::types() as $key => $label ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $b['type'], $key ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
				<?php
				self::field( 'activity', __( 'Your activity in a few words', 'iacloud-geo' ), $b, __( 'As a customer would say it: "electrician", "DJ for weddings", "Italian restaurant".', 'iacloud-geo' ) );
				self::field( 'description', __( 'Description', 'iacloud-geo' ), $b, __( '2–3 sentences: what you do, for whom and where.', 'iacloud-geo' ), 'textarea' );
				self::field( 'services', __( 'Main services', 'iacloud-geo' ), $b, __( 'One per line.', 'iacloud-geo' ), 'textarea' );
				self::field( 'price', __( 'Price range', 'iacloud-geo' ), $b, __( 'Optional. For example "€€" or "From 300 €".', 'iacloud-geo' ) );
				?>
			</div>
			<div class="iacaiv-card">
				<h2><?php esc_html_e( 'Where and how to contact you', 'iacloud-geo' ); ?></h2>
				<?php
				self::field( 'phone', __( 'Phone', 'iacloud-geo' ), $b, '', 'tel' );
				self::field( 'whatsapp', __( 'WhatsApp', 'iacloud-geo' ), $b, __( 'Optional. With country code, for example +34 600 000 000.', 'iacloud-geo' ), 'tel' );
				self::field( 'email', __( 'Email', 'iacloud-geo' ), $b, '', 'email' );
				self::field( 'street', __( 'Street and number', 'iacloud-geo' ), $b, __( 'Leave it empty if customers do not come to you.', 'iacloud-geo' ) );
				?>
				<div class="iacaiv-cols">
					<?php
					self::field( 'postal', __( 'Postcode', 'iacloud-geo' ), $b );
					self::field( 'city', __( 'Town or city', 'iacloud-geo' ), $b );
					?>
				</div>
				<div class="iacaiv-cols">
					<?php
					self::field( 'region', __( 'Province or region', 'iacloud-geo' ), $b );
					self::field( 'country', __( 'Country (2 letters)', 'iacloud-geo' ), $b );
					?>
				</div>
				<?php self::field( 'area', __( 'Area you serve', 'iacloud-geo' ), $b, __( 'Towns or areas, separated by commas.', 'iacloud-geo' ) ); ?>
				<div class="iacaiv-cols">
					<?php
					self::field( 'lat', __( 'Latitude', 'iacloud-geo' ), $b, __( 'Optional (Google Maps: right click on your location).', 'iacloud-geo' ) );
					self::field( 'lng', __( 'Longitude', 'iacloud-geo' ), $b );
					?>
				</div>
			</div>
			<div class="iacaiv-card">
				<h2><?php esc_html_e( 'Opening hours', 'iacloud-geo' ); ?></h2>
				<p class="description"><?php esc_html_e( 'For example "09:00-14:00, 17:00-20:00", "24h", or empty if closed.', 'iacloud-geo' ); ?></p>
				<table class="iacaiv-hours-table">
					<?php foreach ( IACAIV_Settings::days() as $day => $label ) : ?>
						<tr>
							<th scope="row"><label for="iacaiv-h-<?php echo esc_attr( $day ); ?>"><?php echo esc_html( $label ); ?></label></th>
							<td><input type="text" id="iacaiv-h-<?php echo esc_attr( $day ); ?>" name="business[hours][<?php echo esc_attr( $day ); ?>]" value="<?php echo esc_attr( $b['hours'][ $day ] ); ?>" class="regular-text" placeholder="09:00-14:00"></td>
						</tr>
					<?php endforeach; ?>
				</table>
			</div>
			<div class="iacaiv-card">
				<h2><?php esc_html_e( 'Image and profiles', 'iacloud-geo' ); ?></h2>
				<?php
				self::media( 'business[logo]', __( 'Logo', 'iacloud-geo' ), $b['logo'] );
				self::media( 'business[image]', __( 'Photo of the business', 'iacloud-geo' ), $b['image'] );
				self::field( 'same_as', __( 'Your profiles elsewhere', 'iacloud-geo' ), $b, __( 'One address per line: Google Business Profile, Facebook, Instagram, LinkedIn… They help AI confirm who you are.', 'iacloud-geo' ), 'textarea' );
				?>
			</div>
		</div>

		<div class="iacaiv-card">
			<h2><?php esc_html_e( 'Publishing', 'iacloud-geo' ); ?></h2>
			<p><label class="iacaiv-check"><input type="checkbox" name="schema_enabled" value="1" <?php checked( IACAIV_Settings::get( 'schema_enabled' ) ); ?>> <span><?php esc_html_e( 'Add the business card to the home page (structured data)', 'iacloud-geo' ); ?></span></label></p>
			<?php if ( $seo ) : ?>
				<p class="description">
					<?php
					/* translators: %s: SEO plugin name. */
					echo esc_html( sprintf( __( '%s is active: the card is added to its own structured data, so nothing is repeated.', 'iacloud-geo' ), $seo ) );
					?>
				</p>
			<?php endif; ?>
			<p><?php esc_html_e( 'To show the same data as text (recommended, AI reads it better), add this shortcode to your footer or contact page:', 'iacloud-geo' ); ?> <code>[iacaiv_business_card]</code></p>
			<?php if ( $node ) : ?>
				<details>
					<summary><?php esc_html_e( 'See the structured data', 'iacloud-geo' ); ?></summary>
					<pre class="iacaiv-pre"><?php echo esc_html( wp_json_encode( array( '@context' => 'https://schema.org' ) + $node, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) ); ?></pre>
				</details>
			<?php else : ?>
				<p class="description"><?php esc_html_e( 'The card is published when it has at least the name and a phone, email or town.', 'iacloud-geo' ); ?></p>
			<?php endif; ?>
		</div>
		<?php
		self::form_close();
	}

	/**
	 * AI crawlers.
	 */
	private static function tab_bots() {
		$blocked = IACAIV_Bots::blocked();
		$file    = IACAIV_Bots::has_physical_file();
		self::form_open( 'bots' );
		?>
		<div class="iacaiv-card">
			<h2><?php esc_html_e( 'Let in the crawlers that bring you customers', 'iacloud-geo' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Search crawlers read your pages to show them in AI answers: if you block them, AI cannot recommend you. Training crawlers only copy text to train models; blocking them does not affect your visibility.', 'iacloud-geo' ); ?></p>
			<?php if ( ! get_option( 'blog_public' ) ) : ?>
				<div class="notice notice-error inline"><p><?php esc_html_e( 'Your site asks search engines not to index it (Settings > Reading). WordPress adds "noindex" to every page, so Google and AI search engines leave it out of their results, even if their crawlers can read it.', 'iacloud-geo' ); ?></p></div>
			<?php endif; ?>
			<?php if ( $file ) : ?>
				<div class="notice notice-warning inline"><p><?php esc_html_e( 'Your site has its own robots.txt file, so WordPress cannot change it. Add these lines to that file by hand (or ask whoever manages your hosting):', 'iacloud-geo' ); ?></p><pre class="iacaiv-pre"><?php echo esc_html( trim( IACAIV_Bots::rules() ) ? trim( IACAIV_Bots::rules() ) : '# ' . __( 'Nothing to add: no crawler is blocked.', 'iacloud-geo' ) ); ?></pre></div>
			<?php endif; ?>
			<p class="iacaiv-presets">
				<button type="button" class="button" data-preset="all"><?php esc_html_e( 'Let them all in', 'iacloud-geo' ); ?></button>
				<button type="button" class="button" data-preset="training"><?php esc_html_e( 'Only those that bring customers (block training)', 'iacloud-geo' ); ?></button>
			</p>
			<table class="widefat striped iacaiv-bots">
				<thead><tr>
					<th><?php esc_html_e( 'Crawler', 'iacloud-geo' ); ?></th>
					<th><?php esc_html_e( 'What it does', 'iacloud-geo' ); ?></th>
					<th><?php esc_html_e( 'Access', 'iacloud-geo' ); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach ( IACAIV_Bots::all() as $token => $bot ) : ?>
					<?php $key = sanitize_key( $token ); ?>
					<tr data-kind="<?php echo esc_attr( $bot['kind'] ); ?>">
						<td><strong><?php echo esc_html( $token ); ?></strong><br><small><?php echo esc_html( $bot['company'] === $bot['product'] ? $bot['company'] : $bot['company'] . ' · ' . $bot['product'] ); ?></small></td>
						<td><span class="iacaiv-kind iacaiv-kind-<?php echo esc_attr( $bot['kind'] ); ?>"><?php echo esc_html( IACAIV_Bots::kind_label( $bot['kind'] ) ); ?></span></td>
						<td class="iacaiv-access">
							<label><input type="radio" name="bots[<?php echo esc_attr( $key ); ?>]" value="allow" <?php checked( ! in_array( $token, $blocked, true ) ); ?>> <?php esc_html_e( 'Allow', 'iacloud-geo' ); ?></label>
							<label><input type="radio" name="bots[<?php echo esc_attr( $key ); ?>]" value="block" <?php checked( in_array( $token, $blocked, true ) ); ?>> <?php esc_html_e( 'Block', 'iacloud-geo' ); ?></label>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<p class="description">
				<?php esc_html_e( 'Googlebot and Bingbot are not listed: blocking them would remove you from Google and Bing (and from ChatGPT, which uses Bing).', 'iacloud-geo' ); ?>
				<a href="<?php echo esc_url( home_url( '/robots.txt' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'See your robots.txt', 'iacloud-geo' ); ?> ↗</a>
			</p>
			<p class="description"><?php esc_html_e( 'robots.txt is a request that honest crawlers respect, not a lock. A firewall or security plugin can also block crawlers: "How AI sees you" detects it.', 'iacloud-geo' ); ?></p>
		</div>
		<?php
		self::form_close();
	}

	/**
	 * Visits from AI.
	 */
	private static function tab_visits() {
		$sources = IACAIV_Visits::totals( 30, 'source' );
		$pages   = IACAIV_Visits::totals( 30, 'path', 15 );
		$months  = IACAIV_Visits::totals( 0, 'month', 36 );
		$max     = 1;
		foreach ( $months as $row ) {
			$max = max( $max, (int) $row['n'] );
		}
		?>
		<div class="iacaiv-grid iacaiv-grid-2">
			<div class="iacaiv-card">
				<h2><?php esc_html_e( 'Last 30 days, by assistant', 'iacloud-geo' ); ?></h2>
				<?php if ( $sources ) : ?>
					<table class="widefat striped"><tbody>
						<?php foreach ( $sources as $row ) : ?>
							<tr><td><?php echo esc_html( IACAIV_Visits::source_name( $row['k'] ) ); ?></td><td class="num"><strong><?php echo esc_html( number_format_i18n( $row['n'] ) ); ?></strong></td></tr>
						<?php endforeach; ?>
					</tbody></table>
				<?php else : ?>
					<?php echo self::empty_state( 'chart-bar', __( 'No visitors from AI assistants yet. It is normal at the start: they appear when ChatGPT, Perplexity or Gemini show a link to your website and someone clicks it.', 'iacloud-geo' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in empty_state(). ?>
				<?php endif; ?>
			</div>
			<div class="iacaiv-card">
				<h2><?php esc_html_e( 'Pages they arrive at (30 days)', 'iacloud-geo' ); ?></h2>
				<?php if ( $pages ) : ?>
					<table class="widefat striped"><tbody>
						<?php foreach ( $pages as $row ) : ?>
							<tr><td><a href="<?php echo esc_url( home_url( $row['k'] ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $row['k'] ); ?></a></td><td class="num"><?php echo esc_html( number_format_i18n( $row['n'] ) ); ?></td></tr>
						<?php endforeach; ?>
					</tbody></table>
				<?php else : ?>
					<p class="iacaiv-empty">—</p>
				<?php endif; ?>
			</div>
		</div>

		<div class="iacaiv-card">
			<h2><?php esc_html_e( 'Month by month', 'iacloud-geo' ); ?></h2>
			<?php if ( $months ) : ?>
				<div class="iacaiv-bars">
					<?php foreach ( $months as $row ) : ?>
						<div class="iacaiv-bar"><span style="height:<?php echo esc_attr( max( 2, round( $row['n'] * 100 / $max ) ) ); ?>%"></span><b><?php echo esc_html( number_format_i18n( $row['n'] ) ); ?></b><small><?php echo esc_html( $row['k'] ); ?></small></div>
					<?php endforeach; ?>
				</div>
			<?php else : ?>
				<p class="iacaiv-empty">—</p>
			<?php endif; ?>
			<?php
			/**
			 * Lets the Pro version add the export.
			 */
			do_action( 'iacaiv_after_visits' );
			?>
		</div>

		<div class="iacaiv-card">
			<h2><?php esc_html_e( 'How it is counted', 'iacloud-geo' ); ?></h2>
			<?php self::form_open( 'visits' ); ?>
				<p><label class="iacaiv-check"><input type="checkbox" name="track_visits" value="1" <?php checked( IACAIV_Settings::get( 'track_visits' ) ); ?>> <span><?php esc_html_e( 'Count visitors that arrive from AI assistants', 'iacloud-geo' ); ?></span></label></p>
				<p class="description"><?php esc_html_e( 'A tiny script (under 1 KB) notes "1 visit from ChatGPT to this page" when someone arrives from an assistant. No cookies, no IP address, no personal data, no external services: everything stays in your database, so no cookie banner is needed for it. Some assistants hide where the visit comes from, so the real number can be higher.', 'iacloud-geo' ); ?></p>
			<?php self::form_close(); ?>
		</div>
		<?php
	}

	/**
	 * Pro (information only; nothing is locked in the free version).
	 */
	private static function tab_pro() {
		$features = array(
			__( 'Check all your pages at once and see the worst ones first', 'iacloud-geo' ),
			__( 'Monthly "SEO + GEO" report for your client, ready to save as PDF, with your agency logo', 'iacloud-geo' ),
			__( 'History of "Ask the AI" with month-by-month chart', 'iacloud-geo' ),
			__( 'Export the visits from AI to CSV', 'iacloud-geo' ),
			__( 'Which AI crawlers visit you, when, and whether they are real or fake', 'iacloud-geo' ),
			__( 'Export and import the business card and questions between websites', 'iacloud-geo' ),
		);
		?>
		<div class="iacaiv-card iacaiv-pro">
			<h2><?php esc_html_e( 'iacloud GEO Pro', 'iacloud-geo' ); ?></h2>
			<p><?php esc_html_e( 'Everything in the free version, plus:', 'iacloud-geo' ); ?></p>
			<ul class="iacaiv-pro-list">
				<?php foreach ( $features as $feature ) : ?>
					<li><?php echo esc_html( $feature ); ?></li>
				<?php endforeach; ?>
			</ul>
			<p><a class="button button-primary" href="<?php echo esc_url( iacaiv_fs()->get_upgrade_url() ); ?>"><?php esc_html_e( 'See Pro plans', 'iacloud-geo' ); ?></a></p>
		</div>
		<?php
	}

	/**
	 * Text field of the business card.
	 *
	 * @param string $key   Key.
	 * @param string $label Label.
	 * @param array  $b     Business card.
	 * @param string $help  Help.
	 * @param string $type  text|textarea|email|tel.
	 */
	private static function field( $key, $label, $b, $help = '', $type = 'text' ) {
		$id   = 'iacaiv-b-' . $key;
		$name = 'business[' . $key . ']';
		echo '<p class="iacaiv-row"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
		if ( 'textarea' === $type ) {
			echo '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="3" class="large-text">' . esc_textarea( $b[ $key ] ) . '</textarea>';
		} else {
			echo '<input type="' . esc_attr( $type ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $b[ $key ] ) . '" class="regular-text">';
		}
		if ( $help ) {
			echo '<span class="description">' . esc_html( $help ) . '</span>';
		}
		echo '</p>';
	}

	/**
	 * Image field (Media Library).
	 *
	 * @param string $name  Field name.
	 * @param string $label Label.
	 * @param string $value URL.
	 */
	public static function media( $name, $label, $value ) {
		$id = 'iacaiv-' . sanitize_key( $name );
		?>
		<div class="iacaiv-row">
			<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
			<div class="iacaiv-media">
				<img src="<?php echo esc_url( $value ); ?>" alt="" <?php echo $value ? '' : 'hidden'; ?>>
				<input type="url" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>" class="regular-text">
				<button type="button" class="button iacaiv-pick"><?php esc_html_e( 'Choose…', 'iacloud-geo' ); ?></button>
			</div>
		</div>
		<?php
	}
}
