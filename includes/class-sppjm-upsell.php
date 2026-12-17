<?php
/**
 * Pro: a "Go Pro" link on the Plugins screen and a short Pro section at the
 * bottom of the settings page. Nothing else, and none of it shows once Pro is
 * installed.
 *
 * Kept small on purpose (WordPress.org guideline 11: upgrade prompts must be
 * limited). Nothing in this plugin is locked.
 *
 * @package SidebarsPerPage
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Upgrade links.
 */
class SPPJM_Upsell {

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'maybe_hook' ) );
	}

	/**
	 * Add the links only when Pro isn't active (Pro loads after this plugin).
	 */
	public static function maybe_hook() {
		if ( SPPJM_Sidebars::has_pro() ) {
			return;
		}
		add_filter( 'plugin_action_links_' . plugin_basename( SPPJM_FILE ), array( __CLASS__, 'plugin_link' ), 20 );
		add_action( 'sppjm_settings_after', array( __CLASS__, 'settings_box' ) );
	}

	/**
	 * The Pro product page, tagged with where the click came from.
	 *
	 * @param string $from Where the link is.
	 * @return string
	 */
	public static function url( $from ) {
		return add_query_arg(
			array(
				'utm_source'   => 'plugin',
				'utm_medium'   => 'wp-admin',
				'utm_campaign' => sanitize_key( $from ),
			),
			SPPJM_PRO_URL
		);
	}

	/**
	 * "Go Pro" next to Deactivate on the Plugins screen.
	 *
	 * @param array $links Action links.
	 * @return array
	 */
	public static function plugin_link( $links ) {
		$links['sppjm-pro'] = '<a href="' . esc_url( self::url( 'plugins-screen' ) ) . '" target="_blank" rel="noopener noreferrer" style="font-weight:600;">' . esc_html__( 'Go Pro', 'axiomsoftware-easy-sidebars-per-page' ) . '</a>';
		return $links;
	}

	/**
	 * Short Pro section at the bottom of the settings page.
	 */
	public static function settings_box() {
		$features = array(
			__( 'Product category sidebars, bulk assign, product page spots, WooCommerce blocks and cart rules', 'axiomsoftware-easy-sidebars-per-page' ),
			__( 'AxioStyle Pro: exact sizes, gradients, shadows, phone sizes, CSS per page and a look for each block', 'axiomsoftware-easy-sidebars-per-page' ),
			__( 'Use every widget area your theme has, like the footer and header', 'axiomsoftware-easy-sidebars-per-page' ),
			__( 'Show a block only on desktop or mobile, to logged-in visitors, to certain roles, or between two dates', 'axiomsoftware-easy-sidebars-per-page' ),
			__( 'PHP code blocks, for administrators', 'axiomsoftware-easy-sidebars-per-page' ),
			__( 'Build a sidebar once and use it on many pages', 'axiomsoftware-easy-sidebars-per-page' ),
			__( 'Sidebars for category and tag archives, the blog page, search results and 404 pages', 'axiomsoftware-easy-sidebars-per-page' ),
			__( 'Child pages use their parent\'s sidebar', 'axiomsoftware-easy-sidebars-per-page' ),
			__( 'Image, post list, synced pattern and widget blocks', 'axiomsoftware-easy-sidebars-per-page' ),
			__( 'Copy a sidebar from another page, import and export, and a sticky sidebar', 'axiomsoftware-easy-sidebars-per-page' ),
		);
		?>
		<div class="sppjm-pro-box" style="max-width:640px;margin:32px 0 8px;padding:18px 22px;background:#fff;border:1px solid #dcdcde;border-left:4px solid #03002e;border-radius:4px;">
			<h2 style="margin:0 0 6px;"><?php esc_html_e( 'Need more? Easy Sidebars per Page Pro', 'axiomsoftware-easy-sidebars-per-page' ); ?></h2>
			<p style="margin:0 0 10px;color:#50575e;"><?php esc_html_e( 'Everything here stays free. Pro is an add-on for bigger sites:', 'axiomsoftware-easy-sidebars-per-page' ); ?></p>
			<ul style="list-style:disc;margin:0 0 14px 20px;">
				<?php foreach ( $features as $feature ) : ?>
					<li><?php echo esc_html( $feature ); ?></li>
				<?php endforeach; ?>
			</ul>
			<a class="button button-primary" href="<?php echo esc_url( self::url( 'settings-page' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'See Pro', 'axiomsoftware-easy-sidebars-per-page' ); ?></a>
		</div>
		<?php
	}
}
