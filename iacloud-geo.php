<?php
/**
 * Plugin Name:       iacloud GEO – AI Crawler Checker, AI SEO & AI Visitors
 * Plugin URI:        https://iacloud.es/plugins/ai-visibility/
 * Description:       Can Google and AI assistants find you? See your pages the way AI crawlers read them, ask ChatGPT, Gemini and Perplexity in one click, add your business card for AI and count the visitors AI sends you.
 * Version:           0.1.1
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            iacloud
 * Author URI:        https://iacloud.es/plugins/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       iacloud-geo
 * Domain Path:       /languages
 *
 * @package IacloudGeo
 */

defined( 'ABSPATH' ) || exit;

// Free and Pro both installed: Freemius keeps only one of them active.
if ( function_exists( 'iacaiv_fs' ) ) {
	iacaiv_fs()->set_basename( '-premium' === substr( basename( __DIR__ ), -8 ), __FILE__ );
	return;
}

if ( defined( 'IACAIV_VERSION' ) ) {
	// Another copy (free or Pro) is already loaded: Freemius deactivates the other one.
	return;
}

define( 'IACAIV_VERSION', '0.1.1' );
define( 'IACAIV_FILE', __FILE__ );
define( 'IACAIV_DIR', plugin_dir_path( __FILE__ ) );
define( 'IACAIV_URL', plugin_dir_url( __FILE__ ) );
define( 'IACAIV_BASENAME', plugin_basename( __FILE__ ) );

require_once IACAIV_DIR . 'includes/freemius.php';

if ( ! function_exists( 'iacaiv_fs' ) ) {
	/**
	 * Returns the Freemius instance (or the local stand-in).
	 *
	 * The settings stay in this file because Freemius only adapts the main
	 * file when it makes the free version. The public key and the gatekeeper
	 * are filled in by herramientas/construir.py for the release zip; while
	 * they are placeholders, the local stand-in is used.
	 *
	 * @return object
	 */
	function iacaiv_fs() {
		global $iacaiv_fs;

		if ( ! isset( $iacaiv_fs ) ) {
			if ( 0 === strpos( 'pk_f5543f9021cb9290fbb3d37ea2ae9', 'pk_' ) && file_exists( IACAIV_DIR . 'vendor/freemius/start.php' ) ) {
				require_once IACAIV_DIR . 'vendor/freemius/start.php';
				$iacaiv_fs = fs_dynamic_init(
					array(
						'id'                  => '46684',
						'slug'                => 'iacloud-geo',
						'premium_slug'        => 'iacloud-geo-premium',
						'type'                => 'plugin',
						'public_key'          => 'pk_f5543f9021cb9290fbb3d37ea2ae9',
						'is_premium'          => false,
						'premium_suffix'      => 'Pro',
						'has_addons'          => false,
						'has_paid_plans'      => true,
						'is_org_compliant'    => true,
						'trial'               => array(
							'days'               => 14,
							'is_require_payment' => false,
						),
						'menu'                => array(
							'slug'    => 'iacloud-geo',
							'support' => false,
						),
						'is_live'                => true,
					)
				);
			} else {
				$iacaiv_fs = new IACAIV_FS_Local();
			}
		}

		return $iacaiv_fs;
	}

	iacaiv_fs();
	do_action( 'iacaiv_fs_loaded' );
}

require_once IACAIV_DIR . 'includes/class-settings.php';
require_once IACAIV_DIR . 'includes/class-bots.php';
require_once IACAIV_DIR . 'includes/class-inspector.php';
require_once IACAIV_DIR . 'includes/class-business.php';
require_once IACAIV_DIR . 'includes/class-questions.php';
require_once IACAIV_DIR . 'includes/class-visits.php';
require_once IACAIV_DIR . 'includes/class-metabox.php';
require_once IACAIV_DIR . 'includes/class-admin.php';

require_once IACAIV_DIR . 'includes/bootstrap.php';
