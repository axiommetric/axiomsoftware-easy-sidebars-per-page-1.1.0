<?php
/**
 * Settings screen: Settings → Easy Sidebars per Page.
 *
 * @package SidebarsPerPage
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin settings.
 */
class SPPJM_Settings {

	const PAGE  = 'axiomsoftware-easy-sidebars-per-page';
	const GROUP = 'sppjm';

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'map'        => array(
				'left'  => 'auto',
				'right' => 'auto',
			),
			// Products are on by default when WooCommerce is active.
			'post_types' => class_exists( 'WooCommerce' ) ? array( 'page', 'product' ) : array( 'page' ),
			'shop_area'  => 'auto',
		);
	}

	/**
	 * Current settings merged with defaults.
	 *
	 * @return array
	 */
	public static function get() {
		$saved    = get_option( SPPJM_OPTION, array() );
		$saved    = is_array( $saved ) ? $saved : array();
		$defaults = self::defaults();
		$out      = wp_parse_args( $saved, $defaults );

		$out['map']        = wp_parse_args( is_array( $out['map'] ) ? $out['map'] : array(), $defaults['map'] );
		$out['post_types'] = array_values( array_filter( (array) $out['post_types'], 'is_string' ) );

		return $out;
	}

	/**
	 * Post types the sidebar builder is shown on.
	 *
	 * @return string[]
	 */
	public static function post_types() {
		$settings = self::get();
		return (array) apply_filters( 'sppjm_post_types', $settings['post_types'] );
	}

	/**
	 * Add the settings page.
	 */
	public static function menu() {
		add_options_page(
			__( 'Easy Sidebars per Page', 'axiomsoftware-easy-sidebars-per-page' ),
			__( 'Easy Sidebars per Page', 'axiomsoftware-easy-sidebars-per-page' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Register the option.
	 */
	public static function register() {
		register_setting(
			self::GROUP,
			SPPJM_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Sanitize submitted settings.
	 *
	 * @param mixed $input Submitted value.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$input      = is_array( $input ) ? $input : array();
		$registered = SPPJM_Sidebars::get_registered();
		$out        = self::defaults();

		foreach ( SPPJM_Sidebars::SIDES as $side ) {
			$value = isset( $input['map'][ $side ] ) ? sanitize_text_field( wp_unslash( $input['map'][ $side ] ) ) : 'auto';
			if ( in_array( $value, array( 'auto', 'none', 'manual' ), true ) || isset( $registered[ $value ] ) ) {
				$out['map'][ $side ] = $value;
			}
		}

		$shop = isset( $input['shop_area'] ) ? sanitize_text_field( wp_unslash( $input['shop_area'] ) ) : 'auto';
		$out['shop_area'] = ( in_array( $shop, array( 'auto', 'same' ), true ) || isset( $registered[ $shop ] ) ) ? $shop : 'auto';

		$allowed_types     = get_post_types( array( 'show_ui' => true ) );
		$types             = isset( $input['post_types'] ) ? array_map( 'sanitize_key', (array) $input['post_types'] ) : array();
		$out['post_types'] = array_values( array_intersect( $types, $allowed_types ) );

		return $out;
	}

	/**
	 * Human label for a side.
	 *
	 * @param string $side left|right.
	 * @return string
	 */
	public static function side_label( $side ) {
		return 'left' === $side ? __( 'Left sidebar', 'axiomsoftware-easy-sidebars-per-page' ) : __( 'Right sidebar', 'axiomsoftware-easy-sidebars-per-page' );
	}

	/**
	 * Settings | Support | Go Pro.
	 *
	 * @param string $current Current tab.
	 */
	public static function tabs( $current ) {
		$tabs = array(
			''        => __( 'Settings', 'axiomsoftware-easy-sidebars-per-page' ),
			'support' => __( 'Support', 'axiomsoftware-easy-sidebars-per-page' ),
		);
		/**
		 * More tabs on the settings screen (Pro adds its own). Each gets the
		 * `sppjm_settings_tab_{key}` action.
		 *
		 * @param array $tabs Key => label.
		 */
		$tabs = (array) apply_filters( 'sppjm_settings_tabs', $tabs );
		if ( ! SPPJM_Sidebars::has_pro() ) {
			$tabs['pro'] = __( 'Go Pro', 'axiomsoftware-easy-sidebars-per-page' );
		}
		echo '<nav class="nav-tab-wrapper" style="margin-bottom:16px;">';
		foreach ( $tabs as $k => $label ) {
			$url = admin_url( 'options-general.php?page=' . self::PAGE . ( $k ? '&tab=' . $k : '' ) );
			echo '<a class="nav-tab' . ( $k === $current ? ' nav-tab-active' : '' ) . '" href="' . esc_url( $url ) . '"' . ( 'pro' === $k ? ' style="color:#0057d9;font-weight:600;"' : '' ) . '>' . esc_html( $label ) . '</a>';
		}
		echo '</nav>';
	}

	/**
	 * Render the settings page.
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Which tab to show.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		$extra = '' !== $tab && has_action( 'sppjm_settings_tab_' . $tab );
		if ( 'support' === $tab || ( 'pro' === $tab && ! SPPJM_Sidebars::has_pro() ) || $extra ) {
			echo '<div class="wrap sppjm-settings"><h1>' . esc_html__( 'Easy Sidebars per Page', 'axiomsoftware-easy-sidebars-per-page' ) . '</h1>';
			self::tabs( $tab );
			if ( 'support' === $tab ) {
				SPPJM_Support::page();
			} elseif ( $extra ) {
				do_action( 'sppjm_settings_tab_' . $tab );
			} else {
				SPPJM_Go_Pro::page();
			}
			echo '</div>';
			return;
		}

		$settings   = self::get();
		$registered = SPPJM_Sidebars::get_registered();
		$detected   = SPPJM_Sidebars::detect();
		$mapping    = SPPJM_Sidebars::get_mapping();
		$types      = get_post_types( array( 'show_ui' => true ), 'objects' );
		unset( $types['attachment'], $types['wp_block'], $types['wp_navigation'], $types['wp_template'], $types['wp_template_part'], $types['wp_global_styles'], $types['wp_font_family'], $types['wp_font_face'] );
		?>
		<div class="wrap sppjm-settings">
			<h1><?php esc_html_e( 'Easy Sidebars per Page', 'axiomsoftware-easy-sidebars-per-page' ); ?></h1>
			<?php self::tabs( '' ); ?>

			<?php if ( SPPJM_Sidebars::is_block_theme() ) : ?>
				<div class="notice notice-info inline"><p>
					<?php esc_html_e( 'You\'re using a block theme, which doesn\'t use classic widget areas, so Auto-detect places each side by hand. Add the "Page Sidebar" block to your page template in the Site Editor (Appearance → Editor), and every page shows its own sidebar there.', 'axiomsoftware-easy-sidebars-per-page' ); ?>
				</p></div>
			<?php elseif ( empty( $registered ) ) : ?>
				<div class="notice notice-info inline"><p>
					<?php esc_html_e( 'Your theme doesn\'t register any widget areas. Set a side to Manual below, then place the "Page Sidebar" block or the shortcode where you want the sidebar.', 'axiomsoftware-easy-sidebars-per-page' ); ?>
				</p></div>
			<?php endif; ?>

			<form method="post" action="options.php">
				<?php settings_fields( self::GROUP ); ?>

				<h2><?php esc_html_e( 'Sidebar mapping', 'axiomsoftware-easy-sidebars-per-page' ); ?></h2>
				<p><?php esc_html_e( 'Choose which of your theme\'s widget areas acts as the left and right sidebar. Auto-detect works for most themes; change it if your theme shows its sidebar on the other side.', 'axiomsoftware-easy-sidebars-per-page' ); ?></p>

				<table class="form-table" role="presentation">
					<?php foreach ( SPPJM_Sidebars::SIDES as $side ) : ?>
						<?php
						$current  = $settings['map'][ $side ];
						$auto_id  = $detected[ $side ];
						$auto_lbl = ( '' !== $auto_id && isset( $registered[ $auto_id ] ) )
							/* translators: %s: widget area name. */
							? sprintf( __( 'Auto-detect (currently: %s)', 'axiomsoftware-easy-sidebars-per-page' ), $registered[ $auto_id ] )
							: __( 'Auto-detect (currently: none found)', 'axiomsoftware-easy-sidebars-per-page' );
						?>
						<tr>
							<th scope="row"><label for="sppjm-map-<?php echo esc_attr( $side ); ?>"><?php echo esc_html( self::side_label( $side ) ); ?></label></th>
							<td>
								<select id="sppjm-map-<?php echo esc_attr( $side ); ?>" name="<?php echo esc_attr( SPPJM_OPTION ); ?>[map][<?php echo esc_attr( $side ); ?>]">
									<option value="auto" <?php selected( $current, 'auto' ); ?>><?php echo esc_html( $auto_lbl ); ?></option>
									<?php if ( ! empty( $registered ) ) : ?>
										<optgroup label="<?php esc_attr_e( 'Theme widget areas', 'axiomsoftware-easy-sidebars-per-page' ); ?>">
											<?php foreach ( $registered as $id => $name ) : ?>
												<option value="<?php echo esc_attr( $id ); ?>" <?php selected( $current, $id ); ?>><?php echo esc_html( $name . ' (' . $id . ')' ); ?></option>
											<?php endforeach; ?>
										</optgroup>
									<?php endif; ?>
									<option value="manual" <?php selected( $current, 'manual' ); ?>><?php esc_html_e( 'Manual — Page Sidebar block, shortcode or template tag', 'axiomsoftware-easy-sidebars-per-page' ); ?></option>
									<option value="none" <?php selected( $current, 'none' ); ?>><?php esc_html_e( 'None — inactive', 'axiomsoftware-easy-sidebars-per-page' ); ?></option>
								</select>
								<p class="description">
									<?php
									$m = $mapping[ $side ];
									if ( 'widget' === $m['status'] ) {
										/* translators: %s: widget area name. */
										printf( esc_html__( 'In use: %s', 'axiomsoftware-easy-sidebars-per-page' ), '<strong>' . esc_html( $m['name'] ) . '</strong>' );
									} elseif ( 'manual' === $m['status'] ) {
										printf(
											/* translators: %s: shortcode. */
											esc_html__( 'Shown wherever you place the Page Sidebar block or %s.', 'axiomsoftware-easy-sidebars-per-page' ),
											'<code>[sppjm_sidebar side="' . esc_html( $side ) . '"]</code>'
										);
									} else {
										esc_html_e( 'Inactive — this side can\'t be set on pages.', 'axiomsoftware-easy-sidebars-per-page' );
									}
									?>
								</p>
							</td>
						</tr>
					<?php endforeach; ?>
				</table>

				<?php if ( SPPJM_Woo::active() ) : ?>
					<?php
					$shop_auto = SPPJM_Woo::detect_shop_area();
					$shop_lbl  = '' !== $shop_auto
						/* translators: %s: widget area name. */
						? sprintf( __( 'Auto-detect (currently: %s)', 'axiomsoftware-easy-sidebars-per-page' ), $registered[ $shop_auto ] )
						: __( 'Auto-detect (currently: same as other pages)', 'axiomsoftware-easy-sidebars-per-page' );
					?>
					<h2><?php esc_html_e( 'WooCommerce', 'axiomsoftware-easy-sidebars-per-page' ); ?></h2>
					<p><?php esc_html_e( 'The sidebar builder works on products and on your Shop page. Some themes show a separate shop sidebar on WooCommerce pages; pick it here if Auto-detect doesn\'t find it.', 'axiomsoftware-easy-sidebars-per-page' ); ?></p>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="sppjm-shop-area"><?php esc_html_e( 'Shop and product pages use', 'axiomsoftware-easy-sidebars-per-page' ); ?></label></th>
							<td>
								<select id="sppjm-shop-area" name="<?php echo esc_attr( SPPJM_OPTION ); ?>[shop_area]">
									<option value="auto" <?php selected( $settings['shop_area'], 'auto' ); ?>><?php echo esc_html( $shop_lbl ); ?></option>
									<option value="same" <?php selected( $settings['shop_area'], 'same' ); ?>><?php esc_html_e( 'The same widget area as other pages', 'axiomsoftware-easy-sidebars-per-page' ); ?></option>
									<?php if ( ! empty( $registered ) ) : ?>
										<optgroup label="<?php esc_attr_e( 'Theme widget areas', 'axiomsoftware-easy-sidebars-per-page' ); ?>">
											<?php foreach ( $registered as $id => $name ) : ?>
												<option value="<?php echo esc_attr( $id ); ?>" <?php selected( $settings['shop_area'], $id ); ?>><?php echo esc_html( $name . ' (' . $id . ')' ); ?></option>
											<?php endforeach; ?>
										</optgroup>
									<?php endif; ?>
								</select>
								<p class="description"><?php esc_html_e( 'On the shop, product categories and products, this widget area takes the place of the main sidebar, and the blocks you build show there.', 'axiomsoftware-easy-sidebars-per-page' ); ?></p>
							</td>
						</tr>
					</table>
				<?php endif; ?>

				<h2><?php esc_html_e( 'Where to show the sidebar builder', 'axiomsoftware-easy-sidebars-per-page' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Post types', 'axiomsoftware-easy-sidebars-per-page' ); ?></th>
						<td>
							<fieldset>
								<?php foreach ( $types as $type ) : ?>
									<label style="display:block;margin-bottom:4px">
										<input type="checkbox" name="<?php echo esc_attr( SPPJM_OPTION ); ?>[post_types][]" value="<?php echo esc_attr( $type->name ); ?>" <?php checked( in_array( $type->name, $settings['post_types'], true ) ); ?>>
										<?php echo esc_html( $type->labels->name ); ?>
									</label>
								<?php endforeach; ?>
							</fieldset>
						</td>
					</tr>
				</table>

				<?php submit_button(); ?>
			</form>

			<h2><?php esc_html_e( 'Widget areas found in your theme', 'axiomsoftware-easy-sidebars-per-page' ); ?></h2>
			<?php if ( empty( $registered ) ) : ?>
				<p><?php esc_html_e( 'None.', 'axiomsoftware-easy-sidebars-per-page' ); ?></p>
			<?php else : ?>
				<table class="widefat striped" style="max-width:640px">
					<thead><tr><th><?php esc_html_e( 'Name', 'axiomsoftware-easy-sidebars-per-page' ); ?></th><th><?php esc_html_e( 'ID', 'axiomsoftware-easy-sidebars-per-page' ); ?></th><th><?php esc_html_e( 'Used as', 'axiomsoftware-easy-sidebars-per-page' ); ?></th></tr></thead>
					<tbody>
						<?php foreach ( $registered as $id => $name ) : ?>
							<?php
							$used = array();
							foreach ( SPPJM_Sidebars::SIDES as $side ) {
								if ( 'widget' === $mapping[ $side ]['status'] && $mapping[ $side ]['id'] === $id ) {
									$used[] = self::side_label( $side );
								}
							}
							?>
							<tr>
								<td><?php echo esc_html( $name ); ?></td>
								<td><code><?php echo esc_html( $id ); ?></code></td>
								<td><?php echo $used ? esc_html( implode( ', ', $used ) ) : '—'; ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>

			<h2><?php esc_html_e( 'Placing a sidebar by hand', 'axiomsoftware-easy-sidebars-per-page' ); ?></h2>
			<p><?php esc_html_e( 'You can show a page\'s sidebar anywhere with the "Page Sidebar" block, the shortcode or, in a theme file, the template tag:', 'axiomsoftware-easy-sidebars-per-page' ); ?></p>
			<p><code>[sppjm_sidebar side="right"]</code></p>
			<p><code>&lt;?php if ( function_exists( 'sppjm_the_sidebar' ) ) { sppjm_the_sidebar( 'right' ); } ?&gt;</code></p>

			<?php
			/**
			 * Fires at the bottom of the settings page.
			 */
			do_action( 'sppjm_settings_after' );
			?>
		</div>
		<?php
	}
}
