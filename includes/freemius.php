<?php
/**
 * Freemius (licenses, Pro trial and checkout).
 *
 * iacaiv_fs() itself is in the main file (Freemius adapts only that file).
 * This is the stand-in used while the Freemius keys are not filled in
 * (local test builds).
 *
 * @package IacloudGeo
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'IACAIV_FS_Local' ) ) {

	/**
	 * Stand-in used only while the Freemius SDK is not bundled.
	 */
	class IACAIV_FS_Local {

		/**
		 * No license: this copy only runs when the Freemius SDK is missing.
		 *
		 * @return bool
		 */
		private function licensed() {
			return false;
		}

		/**
		 * Whether the site has no paid license.
		 *
		 * @return bool
		 */
		public function is_not_paying() {
			return ! $this->licensed();
		}

		/**
		 * Upgrade link.
		 *
		 * @return string
		 */
		public function get_upgrade_url() {
			return 'https://iacloud.es/plugins/';
		}

		/**
		 * Freemius free/Pro switch stand-in (the main file handles it locally).
		 *
		 * @param bool   $is_premium Pro copy.
		 * @param string $file       Main file.
		 */
		public function set_basename( $is_premium, $file ) {
			unset( $is_premium, $file );
		}

		/**
		 * Freemius hook stand-in.
		 *
		 * @param string   $tag      Hook name.
		 * @param callable $callback Callback.
		 */
		public function add_action( $tag, $callback ) {
			unset( $tag, $callback );
		}
	}
}
