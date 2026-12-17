<?php
/**
 * The "Easy Sidebars per Page" box at the bottom of the page editor.
 *
 * @package SidebarsPerPage
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Meta box UI and saving.
 */
class SPPJM_Metabox {

	const NONCE_FIELD  = 'sppjm_nonce';
	const NONCE_ACTION = 'sppjm_save_sidebars';

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'add' ), 10, 1 );
		add_action( 'save_post', array( __CLASS__, 'save' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	/**
	 * Register the meta box on enabled post types.
	 *
	 * @param string $post_type Current post type.
	 */
	public static function add( $post_type ) {
		if ( ! in_array( $post_type, SPPJM_Settings::post_types(), true ) ) {
			return;
		}
		add_meta_box(
			'sppjm-metabox',
			__( 'Easy Sidebars per Page', 'axiomsoftware-easy-sidebars-per-page' ),
			array( __CLASS__, 'render' ),
			$post_type,
			'normal',
			'low'
		);
	}

	/**
	 * Block type labels.
	 *
	 * @return array
	 */
	public static function type_labels() {
		/**
		 * Filters the block type choices (type => label). Add-ons add their types here.
		 *
		 * @param array $labels Block type labels.
		 */
		return (array) apply_filters( 'sppjm_block_type_labels', array(
			'shortcode' => __( 'Shortcode', 'axiomsoftware-easy-sidebars-per-page' ),
			'html'      => __( 'HTML / Code', 'axiomsoftware-easy-sidebars-per-page' ),
			'menu'      => __( 'Menu', 'axiomsoftware-easy-sidebars-per-page' ),
		) );
	}

	/**
	 * Mode labels.
	 *
	 * @return array
	 */
	public static function mode_labels() {
		return array(
			'replace' => __( 'Replace the theme\'s widgets', 'axiomsoftware-easy-sidebars-per-page' ),
			'before'  => __( 'Show above the theme\'s widgets', 'axiomsoftware-easy-sidebars-per-page' ),
			'after'   => __( 'Show below the theme\'s widgets', 'axiomsoftware-easy-sidebars-per-page' ),
			'hide'    => __( 'Hide this sidebar on this page', 'axiomsoftware-easy-sidebars-per-page' ),
		);
	}

	/**
	 * Placeholder text per block type.
	 *
	 * @return array
	 */
	public static function placeholders() {
		/**
		 * Filters the content placeholder per block type.
		 *
		 * @param array $placeholders Type => placeholder text.
		 */
		return (array) apply_filters( 'sppjm_block_placeholders', array(
			'shortcode' => '[my_shortcode id="1"]',
			'html'      => '<div class="promo">…</div>',
			'menu'      => '',
		) );
	}

	/**
	 * Help text per block type.
	 *
	 * @return array
	 */
	public static function help() {
		/**
		 * Filters the help line shown under each block type.
		 *
		 * @param array $help Type => help text.
		 */
		return (array) apply_filters( 'sppjm_block_help', array(
			'shortcode' => __( 'Any WordPress shortcode. You can put text around it too.', 'axiomsoftware-easy-sidebars-per-page' ),
			'html'      => current_user_can( 'unfiltered_html' )
				? __( 'HTML, CSS (<style>) or JavaScript (<script>). Shortcodes inside it also work.', 'axiomsoftware-easy-sidebars-per-page' )
				: __( 'HTML. Scripts and some tags are removed for your user role.', 'axiomsoftware-easy-sidebars-per-page' ),
			'menu'      => __( 'Pick a menu from Appearance → Menus.', 'axiomsoftware-easy-sidebars-per-page' ),
		) );
	}

	/**
	 * Whether the current user may add or change blocks of a type. A block the
	 * user can't edit (or whose add-on is switched off) is shown locked and
	 * kept exactly as it was when the page is saved.
	 *
	 * @param string $type Block type.
	 * @return bool
	 */
	public static function can_edit_type( $type ) {
		if ( ! in_array( $type, SPPJM_Sidebars::block_types(), true ) ) {
			return false;
		}
		/**
		 * Filters whether the current user may edit blocks of a type.
		 *
		 * @param bool   $can  Whether the user may edit.
		 * @param string $type Block type.
		 */
		return (bool) apply_filters( 'sppjm_can_edit_block_type', true, $type );
	}

	/**
	 * Block types that get the code editor, with their CodeMirror mode.
	 *
	 * @return array
	 */
	public static function code_types() {
		/**
		 * Filters which block types get syntax highlighting (type => CodeMirror mode).
		 *
		 * @param array $types Type => mode.
		 */
		return (array) apply_filters( 'sppjm_code_block_types', array( 'html' => 'htmlmixed' ) );
	}

	/**
	 * Enqueue admin assets on the editor screens of enabled post types.
	 *
	 * @param string $hook Admin page hook.
	 */
	public static function assets( $hook ) {
		if ( 'post.php' !== $hook && 'post-new.php' !== $hook ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->post_type, SPPJM_Settings::post_types(), true ) ) {
			return;
		}

		wp_enqueue_style( 'sppjm-admin', SPPJM_URL . 'assets/admin.css', array(), SPPJM_VERSION );
		SPPJM_AxioStyle::enqueue_design( false );

		// Syntax highlighting for code blocks. Returns false if the user turned it off in their profile.
		$code_editor = wp_enqueue_code_editor( array( 'type' => 'application/x-httpd-php' ) );

		wp_enqueue_script( 'sppjm-admin', SPPJM_URL . 'assets/admin.js', array(), SPPJM_VERSION, true );
		wp_localize_script(
			'sppjm-admin',
			'sppjmAdmin',
			array(
				'codeEditor'   => $code_editor ? $code_editor : false,
				'codeTypes'    => self::code_types(),
				'placeholders' => self::placeholders(),
				'help'         => self::help(),
				'i18n'         => array(
					'confirmRemove' => __( 'Remove this block?', 'axiomsoftware-easy-sidebars-per-page' ),
				),
			)
		);
	}

	/**
	 * Render the meta box.
	 *
	 * @param WP_Post $post Current post.
	 */
	public static function render( $post ) {
		$data    = SPPJM_Sidebars::get_page_data( $post->ID );
		$mapping = SPPJM_Sidebars::get_mapping();
		$menus   = wp_get_nav_menus();

		wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD );

		$all_inactive = ( 'inactive' === $mapping['left']['status'] && 'inactive' === $mapping['right']['status'] );
		?>
		<div id="sppjm-builder" class="sppjm-builder">
			<?php if ( $all_inactive ) : ?>
				<div class="sppjm-notice">
					<p>
						<?php esc_html_e( 'Your theme doesn\'t have a left or right sidebar this plugin can use.', 'axiomsoftware-easy-sidebars-per-page' ); ?>
						<?php if ( current_user_can( 'manage_options' ) ) : ?>
							<?php
							printf(
								/* translators: %s: link to settings page. */
								esc_html__( 'You can map a widget area or switch a side to Manual in %s.', 'axiomsoftware-easy-sidebars-per-page' ),
								'<a href="' . esc_url( admin_url( 'options-general.php?page=' . SPPJM_Settings::PAGE ) ) . '">' . esc_html__( 'Settings → Easy Sidebars per Page', 'axiomsoftware-easy-sidebars-per-page' ) . '</a>'
							);
							?>
						<?php endif; ?>
					</p>
				</div>
			<?php endif; ?>

			<?php
			/**
			 * Prints notes at the top of the builder (the WooCommerce support says when this is the Shop page).
			 *
			 * @param WP_Post $post The post being edited.
			 */
			do_action( 'sppjm_builder_notes', $post );
			?>

			<div class="sppjm-columns">
				<?php foreach ( SPPJM_Sidebars::SIDES as $side ) : ?>
					<?php self::render_side( $side, $mapping[ $side ], $data[ $side ], $menus ); ?>
				<?php endforeach; ?>
			</div>

			<?php
			if ( ! $all_inactive ) {
				SPPJM_AxioStyle::panel( 'sppjm[design]', $data['design'], 'product' === $post->post_type ? 'product' : 'page' );
			}
			?>

			<script type="text/html" id="tmpl-sppjm-block">
				<?php
				self::render_block(
					'__SIDE__',
					array(
						'uid'     => '__UID__',
						'type'    => 'shortcode',
						'title'   => '',
						'content' => '',
						'menu'    => 0,
						'extra'   => array(),
					),
					$menus
				);
				?>
			</script>
		</div>
		<?php
	}

	/**
	 * Render one side column.
	 *
	 * @param string $side    left|right.
	 * @param array  $map     Mapping for this side.
	 * @param array  $data    Saved data for this side.
	 * @param array  $menus   Nav menus.
	 */
	private static function render_side( $side, $map, $data, $menus ) {
		$inactive = ( 'inactive' === $map['status'] );
		$classes  = 'sppjm-side sppjm-side-' . $side . ( $inactive ? ' is-inactive' : '' );
		?>
		<div class="<?php echo esc_attr( $classes ); ?>" data-side="<?php echo esc_attr( $side ); ?>" data-mode="<?php echo esc_attr( $data['mode'] ); ?>">
			<div class="sppjm-side-head">
				<h3><?php echo esc_html( SPPJM_Settings::side_label( $side ) ); ?></h3>
				<?php if ( $inactive ) : ?>
					<span class="sppjm-badge is-inactive"><?php esc_html_e( 'Inactive', 'axiomsoftware-easy-sidebars-per-page' ); ?></span>
				<?php elseif ( 'manual' === $map['status'] ) : ?>
					<span class="sppjm-badge is-manual"><?php esc_html_e( 'Manual', 'axiomsoftware-easy-sidebars-per-page' ); ?></span>
				<?php else : ?>
					<span class="sppjm-badge is-active"><?php esc_html_e( 'Active', 'axiomsoftware-easy-sidebars-per-page' ); ?></span>
				<?php endif; ?>
			</div>

			<?php if ( $inactive ) : ?>
				<p class="sppjm-area"><?php esc_html_e( 'Your theme doesn\'t have a sidebar on this side, so nothing can be set here.', 'axiomsoftware-easy-sidebars-per-page' ); ?></p>
				<?php
				// Keep anything saved earlier (e.g. under a different theme); it is preserved on save.
				if ( ! empty( $data['blocks'] ) ) :
					?>
					<p class="sppjm-area">
						<?php
						/* translators: %d: number of blocks. */
						printf( esc_html( _n( '%d saved block is kept and will show again if this side becomes active.', '%d saved blocks are kept and will show again if this side becomes active.', count( $data['blocks'] ), 'axiomsoftware-easy-sidebars-per-page' ) ), count( $data['blocks'] ) );
						?>
					</p>
				<?php endif; ?>
			</div>
				<?php
				return;
			endif;
			?>

			<p class="sppjm-area">
				<?php
				if ( 'manual' === $map['status'] ) {
					printf(
						/* translators: %s: shortcode. */
						esc_html__( 'Shown where you place the Page Sidebar block or %s.', 'axiomsoftware-easy-sidebars-per-page' ),
						'<code>[sppjm_sidebar side="' . esc_html( $side ) . '"]</code>'
					);
				} else {
					/* translators: %s: widget area name. */
					printf( esc_html__( 'Theme widget area: %s', 'axiomsoftware-easy-sidebars-per-page' ), '<strong>' . esc_html( $map['name'] ) . '</strong>' );
				}
				?>
			</p>

			<?php if ( 'widget' === $map['status'] ) : ?>
				<p class="sppjm-mode">
					<label for="sppjm-mode-<?php echo esc_attr( $side ); ?>"><?php esc_html_e( 'On this page:', 'axiomsoftware-easy-sidebars-per-page' ); ?></label>
					<select id="sppjm-mode-<?php echo esc_attr( $side ); ?>" class="sppjm-mode-select" name="sppjm[<?php echo esc_attr( $side ); ?>][mode]">
						<?php foreach ( self::mode_labels() as $value => $label ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $data['mode'], $value ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
			<?php else : ?>
				<input type="hidden" name="sppjm[<?php echo esc_attr( $side ); ?>][mode]" value="replace">
			<?php endif; ?>

			<p class="sppjm-hidden-note"><?php esc_html_e( 'The theme\'s sidebar will not be shown on this page.', 'axiomsoftware-easy-sidebars-per-page' ); ?></p>

			<div class="sppjm-blocks-wrap">
				<div class="sppjm-list">
					<?php
					foreach ( $data['blocks'] as $block ) {
						self::render_block( $side, $block, $menus );
					}
					?>
				</div>
				<p class="sppjm-empty<?php echo empty( $data['blocks'] ) ? '' : ' is-hidden'; ?>">
					<?php esc_html_e( 'No blocks yet — the theme\'s normal sidebar is used.', 'axiomsoftware-easy-sidebars-per-page' ); ?>
				</p>
				<button type="button" class="button sppjm-add" data-side="<?php echo esc_attr( $side ); ?>">
					<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>
					<?php esc_html_e( 'Add block', 'axiomsoftware-easy-sidebars-per-page' ); ?>
				</button>
			</div>
		</div>
		<?php
	}

	/**
	 * Render one block's fields.
	 *
	 * @param string $side    left|right (or a template placeholder).
	 * @param array  $block   Block data.
	 * @param array  $menus   Nav menus.
	 */
	private static function render_block( $side, $block, $menus ) {
		$base   = 'sppjm[' . $side . '][blocks][' . $block['uid'] . ']';
		$labels = self::type_labels();
		$locked = ! self::can_edit_type( $block['type'] );
		$ph     = self::placeholders();
		$help   = self::help();
		?>
		<div class="sppjm-block<?php echo $locked ? ' is-locked' : ''; ?>" data-type="<?php echo esc_attr( $block['type'] ); ?>">
			<input type="hidden" name="<?php echo esc_attr( $base ); ?>[uid]" value="<?php echo esc_attr( $block['uid'] ); ?>">

			<?php if ( $locked ) : ?>
				<input type="hidden" name="<?php echo esc_attr( $base ); ?>[type]" value="<?php echo esc_attr( $block['type'] ); ?>">
				<div class="sppjm-block-head">
					<span class="sppjm-locked-label">
						<span class="dashicons dashicons-lock" aria-hidden="true"></span>
						<?php
						$type_label = isset( $labels[ $block['type'] ] ) ? $labels[ $block['type'] ] : ucfirst( $block['type'] );
						echo esc_html(
							'' !== $block['title']
								/* translators: 1: block type, 2: block title. */
								? sprintf( __( '%1$s block: %2$s', 'axiomsoftware-easy-sidebars-per-page' ), $type_label, $block['title'] )
								/* translators: %s: block type. */
								: sprintf( __( '%s block', 'axiomsoftware-easy-sidebars-per-page' ), $type_label )
						);
						?>
					</span>
					<?php self::render_buttons( false ); ?>
				</div>
				<div class="sppjm-block-body">
					<p class="sppjm-help">
						<?php
						echo in_array( $block['type'], SPPJM_Sidebars::block_types(), true )
							? esc_html__( 'You can\'t edit this block with your user role. You can move it, and it is kept as it is when you save.', 'axiomsoftware-easy-sidebars-per-page' )
							: esc_html__( 'This block comes from an add-on that is switched off, so it isn\'t shown on the site. It is kept as it is when you save.', 'axiomsoftware-easy-sidebars-per-page' );
						?>
					</p>
				</div>
			</div>
				<?php
				return;
			endif;
			?>

			<div class="sppjm-block-head">
				<label class="screen-reader-text" for="<?php echo esc_attr( 'sppjm-type-' . $block['uid'] ); ?>"><?php esc_html_e( 'Block type', 'axiomsoftware-easy-sidebars-per-page' ); ?></label>
				<select id="<?php echo esc_attr( 'sppjm-type-' . $block['uid'] ); ?>" class="sppjm-type" name="<?php echo esc_attr( $base ); ?>[type]">
					<?php foreach ( $labels as $value => $label ) : ?>
						<?php
						if ( ! self::can_edit_type( $value ) ) {
							continue;
						}
						?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $block['type'], $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>

				<label class="screen-reader-text" for="<?php echo esc_attr( 'sppjm-title-' . $block['uid'] ); ?>"><?php esc_html_e( 'Title', 'axiomsoftware-easy-sidebars-per-page' ); ?></label>
				<input type="text" id="<?php echo esc_attr( 'sppjm-title-' . $block['uid'] ); ?>" class="sppjm-title" name="<?php echo esc_attr( $base ); ?>[title]" value="<?php echo esc_attr( $block['title'] ); ?>" placeholder="<?php esc_attr_e( 'Title (optional)', 'axiomsoftware-easy-sidebars-per-page' ); ?>">

				<?php self::render_buttons( true ); ?>
			</div>

			<div class="sppjm-block-body">
				<div class="sppjm-field-content">
					<label class="screen-reader-text" for="<?php echo esc_attr( 'sppjm-content-' . $block['uid'] ); ?>"><?php esc_html_e( 'Content', 'axiomsoftware-easy-sidebars-per-page' ); ?></label>
					<textarea id="<?php echo esc_attr( 'sppjm-content-' . $block['uid'] ); ?>" class="sppjm-content" name="<?php echo esc_attr( $base ); ?>[content]" rows="5" spellcheck="false" placeholder="<?php echo esc_attr( isset( $ph[ $block['type'] ] ) ? $ph[ $block['type'] ] : '' ); ?>"><?php echo esc_textarea( $block['content'] ); ?></textarea>
				</div>

				<div class="sppjm-field-menu">
					<?php if ( empty( $menus ) ) : ?>
						<input type="hidden" name="<?php echo esc_attr( $base ); ?>[menu]" value="0">
						<p class="sppjm-help">
							<?php esc_html_e( 'You haven\'t created any menus yet.', 'axiomsoftware-easy-sidebars-per-page' ); ?>
							<?php if ( current_user_can( 'edit_theme_options' ) ) : ?>
								<a href="<?php echo esc_url( admin_url( 'nav-menus.php' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Create a menu', 'axiomsoftware-easy-sidebars-per-page' ); ?></a>
							<?php endif; ?>
						</p>
					<?php else : ?>
						<label class="screen-reader-text" for="<?php echo esc_attr( 'sppjm-menu-' . $block['uid'] ); ?>"><?php esc_html_e( 'Menu', 'axiomsoftware-easy-sidebars-per-page' ); ?></label>
						<select id="<?php echo esc_attr( 'sppjm-menu-' . $block['uid'] ); ?>" class="sppjm-menu" name="<?php echo esc_attr( $base ); ?>[menu]">
							<option value="0"><?php esc_html_e( '— Select a menu —', 'axiomsoftware-easy-sidebars-per-page' ); ?></option>
							<?php foreach ( $menus as $menu ) : ?>
								<option value="<?php echo esc_attr( $menu->term_id ); ?>" <?php selected( (int) $block['menu'], (int) $menu->term_id ); ?>><?php echo esc_html( $menu->name ); ?></option>
							<?php endforeach; ?>
						</select>
					<?php endif; ?>
				</div>

				<?php
				/**
				 * Prints extra fields inside a block. Add-ons save them with the
				 * `sppjm_sanitize_block_extra` filter, under {$base}[extra][...].
				 *
				 * @param array  $block Block data.
				 * @param string $base  Field name prefix for this block.
				 * @param string $side  left|right.
				 */
				do_action( 'sppjm_block_fields', $block, $base, $side );
				?>

				<p class="sppjm-help"><?php echo esc_html( isset( $help[ $block['type'] ] ) ? $help[ $block['type'] ] : '' ); ?></p>
			</div>
		</div>
		<?php
	}

	/**
	 * Move / remove buttons.
	 *
	 * @param bool $removable Whether to include the remove button.
	 */
	private static function render_buttons( $removable ) {
		?>
		<span class="sppjm-buttons">
			<button type="button" class="button-link sppjm-up" title="<?php esc_attr_e( 'Move up', 'axiomsoftware-easy-sidebars-per-page' ); ?>"><span class="dashicons dashicons-arrow-up-alt2" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e( 'Move up', 'axiomsoftware-easy-sidebars-per-page' ); ?></span></button>
			<button type="button" class="button-link sppjm-down" title="<?php esc_attr_e( 'Move down', 'axiomsoftware-easy-sidebars-per-page' ); ?>"><span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e( 'Move down', 'axiomsoftware-easy-sidebars-per-page' ); ?></span></button>
			<?php if ( $removable ) : ?>
				<button type="button" class="button-link sppjm-remove" title="<?php esc_attr_e( 'Remove', 'axiomsoftware-easy-sidebars-per-page' ); ?>"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e( 'Remove', 'axiomsoftware-easy-sidebars-per-page' ); ?></span></button>
			<?php endif; ?>
		</span>
		<?php
	}

	/**
	 * Save the meta box.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 */
	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST[ self::NONCE_FIELD ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE_FIELD ] ) ), self::NONCE_ACTION ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		if ( ! in_array( $post->post_type, SPPJM_Settings::post_types(), true ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// Each field is validated and sanitized individually below.
		$raw = ( isset( $_POST['sppjm'] ) && is_array( $_POST['sppjm'] ) ) ? wp_unslash( $_POST['sppjm'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		$old     = SPPJM_Sidebars::get_page_data( $post_id );
		$mapping = SPPJM_Sidebars::get_mapping();
		$can_raw = current_user_can( 'unfiltered_html' );

		$old_by_uid = array();
		foreach ( SPPJM_Sidebars::SIDES as $side ) {
			foreach ( $old[ $side ]['blocks'] as $b ) {
				$old_by_uid[ $b['uid'] ] = $b;
			}
		}

		$new = array();
		foreach ( SPPJM_Sidebars::SIDES as $side ) {
			// An inactive side has no fields on screen: keep whatever was saved.
			if ( 'inactive' === $mapping[ $side ]['status'] ) {
				$new[ $side ] = $old[ $side ];
				continue;
			}

			$in     = ( isset( $raw[ $side ] ) && is_array( $raw[ $side ] ) ) ? $raw[ $side ] : array();
			$mode   = isset( $in['mode'] ) ? sanitize_key( $in['mode'] ) : 'replace';
			$mode   = in_array( $mode, SPPJM_Sidebars::modes(), true ) ? $mode : 'replace';
			$blocks = array();

			if ( ! empty( $in['blocks'] ) && is_array( $in['blocks'] ) ) {
				foreach ( $in['blocks'] as $key => $b ) {
					if ( ! is_array( $b ) ) {
						continue;
					}
					$uid  = sanitize_key( isset( $b['uid'] ) ? $b['uid'] : $key );
					$uid  = ( '' === $uid || '__uid__' === $uid ) ? SPPJM_Sidebars::new_uid() : $uid;
					$type = isset( $b['type'] ) ? sanitize_key( $b['type'] ) : 'shortcode';
					$type = '' === $type ? 'shortcode' : $type;

					// A block the user can't edit (or whose add-on is off) is kept exactly as it was.
					if ( ! self::can_edit_type( $type ) ) {
						if ( isset( $old_by_uid[ $uid ] ) && $type === $old_by_uid[ $uid ]['type'] ) {
							$blocks[] = $old_by_uid[ $uid ];
						}
						continue;
					}

					$title   = isset( $b['title'] ) ? sanitize_text_field( $b['title'] ) : '';
					$content = isset( $b['content'] ) ? (string) $b['content'] : '';
					$menu    = isset( $b['menu'] ) ? absint( $b['menu'] ) : 0;

					if ( 'menu' === $type ) {
						$content = '';
						if ( $menu && ! is_nav_menu( $menu ) ) {
							$menu = 0;
						}
						if ( ! $menu ) {
							continue;
						}
					} else {
						$menu = 0;
						$core = in_array( $type, array( 'shortcode', 'html' ), true );
						if ( $core && '' === trim( $content ) ) {
							continue;
						}
						if ( ! $can_raw ) {
							$content = wp_kses_post( $content );
						}
					}

					/**
					 * Sanitizes an add-on's extra block settings (display rules, an image, ...).
					 * Return only clean values; anything not returned is dropped.
					 *
					 * @param array  $extra   Clean extra settings (empty by default).
					 * @param array  $raw     The block's submitted fields, unslashed and unsanitized.
					 * @param string $type    Block type.
					 * @param bool   $can_raw Whether the user has unfiltered_html.
					 */
					$extra = apply_filters( 'sppjm_sanitize_block_extra', array(), $b, $type, $can_raw );

					$blocks[] = array(
						'uid'     => $uid,
						'type'    => $type,
						'title'   => $title,
						'content' => $content,
						'menu'    => $menu,
						'extra'   => is_array( $extra ) ? $extra : array(),
					);
				}
			}

			$new[ $side ] = array(
				'mode'   => $mode,
				'blocks' => $blocks,
			);
		}

		$is_empty = true;
		foreach ( $new as $side_data ) {
			if ( ! empty( $side_data['blocks'] ) || 'replace' !== $side_data['mode'] ) {
				$is_empty = false;
			}
		}

		// This page's own design. Kept as it was when the panel isn't on screen (no active side).
		if ( isset( $raw['design'] ) && is_array( $raw['design'] ) ) {
			/**
			 * Lets add-ons (Pro) check who may set parts of a page design (custom CSS, for example).
			 *
			 * @param array $design  Clean design.
			 * @param array $raw     Submitted design fields.
			 * @param array $old     The design saved before.
			 * @param int   $post_id Post ID.
			 */
			$design = apply_filters( 'sppjm_save_page_design', SPPJM_Style::clean( $raw['design'], true ), $raw['design'], $old['design'], $post_id );
		} else {
			$design = $old['design'];
		}
		if ( SPPJM_Style::is_set( $design ) ) {
			$new['design'] = $design;
			$is_empty      = false;
		}

		if ( $is_empty ) {
			delete_post_meta( $post_id, SPPJM_META_KEY );
		} else {
			update_post_meta( $post_id, SPPJM_META_KEY, wp_slash( $new ) );
		}
	}
}
