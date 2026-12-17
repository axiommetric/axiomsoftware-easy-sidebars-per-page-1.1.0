<?php
/**
 * Plugin Name:       AxiomSoftware Easy Sidebars per Page
 * Description:       Give every page, post and WooCommerce product its own sidebar, and its own look, built right in the editor from shortcodes, HTML or menus. Works with any theme.
 * Version:           1.1.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            AxioMetric
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       axiomsoftware-easy-sidebars-per-page
 *
 * @package SidebarsPerPage
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SPPJM_VERSION', '1.1.0' );
define( 'SPPJM_FILE', __FILE__ );
define( 'SPPJM_DIR', plugin_dir_path( __FILE__ ) );
define( 'SPPJM_URL', plugin_dir_url( __FILE__ ) );
define( 'SPPJM_META_KEY', '_sppjm_sidebars' );
define( 'SPPJM_OPTION', 'sppjm_settings' );
define( 'SPPJM_PRO_URL', 'https://flyingmittshockey.com/product/axiomsoftware-easy-sidebars-per-page-pro/' );

require_once SPPJM_DIR . 'includes/class-sppjm-sidebars.php';
require_once SPPJM_DIR . 'includes/class-sppjm-settings.php';
require_once SPPJM_DIR . 'includes/class-sppjm-metabox.php';
require_once SPPJM_DIR . 'includes/class-sppjm-frontend.php';
require_once SPPJM_DIR . 'includes/class-sppjm-block.php';
require_once SPPJM_DIR . 'includes/class-sppjm-upsell.php';
require_once SPPJM_DIR . 'includes/class-sppjm-support.php';
require_once SPPJM_DIR . 'includes/class-sppjm-go-pro.php';
require_once SPPJM_DIR . 'includes/class-sppjm-style.php';
require_once SPPJM_DIR . 'includes/class-sppjm-axiostyle.php';
require_once SPPJM_DIR . 'includes/class-sppjm-woo.php';
require_once SPPJM_DIR . 'includes/class-sppjm-columns.php';

SPPJM_Settings::init();
SPPJM_Metabox::init();
SPPJM_Frontend::init();
SPPJM_Block::init();
SPPJM_Upsell::init();
SPPJM_Style::init();
SPPJM_Woo::init();
if ( is_admin() ) {
	SPPJM_AxioStyle::init();
	SPPJM_Columns::init();
	SPPJM_Support::init();
	SPPJM_Go_Pro::init();
	add_filter(
		'sppjm_support_url',
		function () {
			return admin_url( 'options-general.php?page=' . SPPJM_Settings::PAGE . '&tab=support' );
		}
	);
}

/**
 * Add a "Settings" link on the Plugins screen.
 *
 * @param array $links Existing action links.
 * @return array
 */
function sppjm_action_links( $links ) {
	$url = admin_url( 'options-general.php?page=' . SPPJM_Settings::PAGE );
	array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'axiomsoftware-easy-sidebars-per-page' ) . '</a>' );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'sppjm_action_links' );

/**
 * Tell add-ons the free plugin has loaded, so they can hook in.
 */
function sppjm_loaded() {
	/**
	 * Fires once Easy Sidebars per Page has loaded. Add-ons hook in here.
	 *
	 * @param string $version Plugin version.
	 */
	do_action( 'sppjm_loaded', SPPJM_VERSION );
}
add_action( 'plugins_loaded', 'sppjm_loaded', 5 );
