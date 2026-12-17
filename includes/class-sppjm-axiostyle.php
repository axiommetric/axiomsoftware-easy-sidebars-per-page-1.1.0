<?php
/**
 * AxioStyle: the Design tab (Settings → Easy Sidebars per Page → Design) and the
 * "Design" panel in each page's sidebar builder.
 *
 * Design tab, sub-tabs:
 * - Style (free): sitewide color theme, colors, title style, box and spacing, with a live preview.
 * - Fine-tune (Pro): exact numbers, gradients, borders, shadows and phone sizes.
 * - CSS (Pro): the plugin's CSS in small labeled blocks.
 * - Selectors (free): every class name the plugin uses and what it styles.
 *
 * Page panel (free): a color theme, four colors and a title style for one page, post or
 * product. Pro adds more fields through the sppjm_design_panel_fields action.
 *
 * @package SidebarsPerPage
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SPPJM_AxioStyle {

	const TAB = 'design';

	public static function init() {
		add_filter( 'sppjm_settings_tabs', array( __CLASS__, 'add_tab' ), 1 );
		add_action( 'sppjm_settings_tab_' . self::TAB, array( __CLASS__, 'page' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_sppjm_style_save', array( __CLASS__, 'save' ) );
	}

	public static function add_tab( $tabs ) {
		$out = array();
		foreach ( $tabs as $k => $v ) {
			$out[ $k ] = $v;
			if ( '' === $k ) {
				$out[ self::TAB ] = __( 'Design (AxioStyle)', 'axiomsoftware-easy-sidebars-per-page' );
			}
		}
		if ( ! isset( $out[ self::TAB ] ) ) {
			$out[ self::TAB ] = __( 'Design (AxioStyle)', 'axiomsoftware-easy-sidebars-per-page' );
		}
		return $out;
	}

	public static function has_editor() {
		return (bool) apply_filters( 'sppjm_axiostyle_editor', false );
	}

	public static function has_finetune() {
		return (bool) apply_filters( 'sppjm_axiostyle_finetune', false );
	}

	public static function url( $sub = '' ) {
		return add_query_arg(
			array_filter(
				array(
					'page' => SPPJM_Settings::PAGE,
					'tab'  => self::TAB,
					'sub'  => $sub,
				)
			),
			admin_url( 'options-general.php' )
		);
	}

	/* ------------------------------------------------------------------ */
	/* Stylesheet blocks                                                  */
	/* ------------------------------------------------------------------ */

	public static function files() {
		return (array) apply_filters(
			'sppjm_axiostyle_files',
			array(
				array(
					'id'      => 'front',
					'handles' => array( 'sppjm-front' ),
					'path'    => SPPJM_DIR . 'assets/front.css',
					'label'   => __( 'Sidebar blocks', 'axiomsoftware-easy-sidebars-per-page' ),
				),
			)
		);
	}

	public static function parse( $path ) {
		static $cache = array();
		if ( isset( $cache[ $path ] ) ) {
			return $cache[ $path ];
		}
		$out   = array();
		$css   = is_readable( $path ) ? (string) file_get_contents( $path ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading our own stylesheet from disk.
		$css   = str_replace( "\r\n", "\n", $css );
		$parts = preg_split( '#/\*@axiostyle\s+([a-z0-9-]+)\s*\*/#', $css, -1, PREG_SPLIT_DELIM_CAPTURE );
		for ( $i = 1, $n = count( $parts ); $i < $n; $i += 2 ) {
			if ( ! isset( $out[ $parts[ $i ] ] ) ) {
				$out[ $parts[ $i ] ] = trim( $parts[ $i + 1 ] );
			}
		}
		$cache[ $path ] = $out;
		return $out;
	}

	public static function selectors( $css ) {
		$css  = preg_replace( '#/\*.*?\*/#s', '', (string) $css );
		$list = array();
		if ( preg_match_all( '#([^{}@]+)\{[^{}]*\}#', $css, $m ) ) {
			foreach ( $m[1] as $group ) {
				foreach ( explode( ',', $group ) as $sel ) {
					$sel = trim( preg_replace( '/\s+/', ' ', $sel ) );
					if ( '' !== $sel ) {
						$list[ $sel ] = true;
					}
				}
			}
		}
		return array_keys( $list );
	}

	public static function blocks() {
		$texts = (array) apply_filters( 'sppjm_axiostyle_blocks', self::texts() );
		$out   = array();
		foreach ( self::files() as $file ) {
			foreach ( self::parse( $file['path'] ) as $id => $css ) {
				$t     = isset( $texts[ $id ] ) ? $texts[ $id ] : array();
				$out[] = array(
					'id'         => $id,
					'file'       => $file['id'],
					'file_label' => $file['label'],
					'title'      => isset( $t['title'] ) ? $t['title'] : $id,
					'where'      => isset( $t['where'] ) ? $t['where'] : '',
					'desc'       => isset( $t['desc'] ) ? $t['desc'] : '',
					'hints'      => isset( $t['hints'] ) ? (array) $t['hints'] : array(),
					'notes'      => isset( $t['sel'] ) ? (array) $t['sel'] : array(),
					'css'        => $css,
				);
			}
		}
		return $out;
	}

	/* ------------------------------------------------------------------ */
	/* Assets                                                             */
	/* ------------------------------------------------------------------ */

	/** Data the design script needs (Design tab and page panel). */
	public static function script_data() {
		$themes = array();
		foreach ( SPPJM_Style::themes() as $k => $t ) {
			$themes[ $k ] = array_slice( $t, 1 );
		}
		return array(
			'themes' => $themes,
			'site'   => SPPJM_Style::get(),
			'i18n'   => array(
				'bad'     => __( 'Use a hex code like #03002e or RGB like 3, 0, 46', 'axiomsoftware-easy-sidebars-per-page' ),
				'leave'   => __( 'You have changes that aren\'t saved yet.', 'axiomsoftware-easy-sidebars-per-page' ),
				'unsaved' => __( 'Unsaved changes', 'axiomsoftware-easy-sidebars-per-page' ),
			),
		);
	}

	public static function enqueue_design( $warn_unsaved = true ) {
		wp_enqueue_style( 'sppjm-front-preview', SPPJM_URL . 'assets/front.css', array(), SPPJM_VERSION );
		wp_enqueue_style( 'sppjm-axiostyle', SPPJM_URL . 'assets/axiostyle.css', array(), SPPJM_VERSION );
		wp_enqueue_script( 'sppjm-axiostyle', SPPJM_URL . 'assets/axiostyle.js', array(), SPPJM_VERSION, true );
		wp_enqueue_script( 'sppjm-design', SPPJM_URL . 'assets/design.js', array( 'jquery', 'iris' ), SPPJM_VERSION, true );
		$data         = self::script_data();
		$data['warn'] = $warn_unsaved ? 1 : 0;
		wp_localize_script( 'sppjm-design', 'SPPJM_DESIGN', $data );
		wp_localize_script(
			'sppjm-axiostyle',
			'sppjmAxioStyle',
			array(
				'copied' => __( 'Copied', 'axiomsoftware-easy-sidebars-per-page' ),
				/* translators: %d: number of matching selectors */
				'found'  => __( '%d found', 'axiomsoftware-easy-sidebars-per-page' ),
			)
		);
		do_action( 'sppjm_design_assets' );
	}

	public static function assets( $hook ) {
		if ( 'settings_page_' . SPPJM_Settings::PAGE !== $hook ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Which tab is showing.
		if ( isset( $_GET['tab'] ) && self::TAB === sanitize_key( wp_unslash( $_GET['tab'] ) ) ) {
			self::enqueue_design();
		}
	}

	/* ------------------------------------------------------------------ */
	/* Controls                                                           */
	/* ------------------------------------------------------------------ */

	/**
	 * A color box: hex field, RGB field and a color picker.
	 *
	 * @param string $name  Field name.
	 * @param string $value #hex, "transparent" or "".
	 * @param string $label Label.
	 * @param array  $args  none (offer "None"), key (data key for the preview), help, empty (placeholder).
	 */
	public static function color_field( $name, $value, $label, $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'none'  => false,
				'key'   => '',
				'help'  => '',
				'empty' => __( 'Theme', 'axiomsoftware-easy-sidebars-per-page' ),
				'clear' => __( 'Use theme', 'axiomsoftware-easy-sidebars-per-page' ),
				'attrs' => '',
			)
		);
		$id   = 'sppjm-cc-' . md5( $name );
		$hex  = 'transparent' === $value ? 'none' : $value;
		$rgb  = '';
		if ( $value && 'transparent' !== $value ) {
			$h   = ltrim( $value, '#' );
			$rgb = hexdec( substr( $h, 0, 2 ) ) . ', ' . hexdec( substr( $h, 2, 2 ) ) . ', ' . hexdec( substr( $h, 4, 2 ) );
		}
		?>
		<div class="sppjm-cc" data-none="<?php echo $args['none'] ? '1' : '0'; ?>"<?php echo $args['key'] ? ' data-key="' . esc_attr( $args['key'] ) . '"' : ''; ?><?php echo $args['attrs']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped attributes by the caller. ?>>
			<label class="sppjm-cc__label" for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
			<div class="sppjm-cc__row">
				<button type="button" class="sppjm-cc__swatch" aria-expanded="false" title="<?php esc_attr_e( 'Open the color picker', 'axiomsoftware-easy-sidebars-per-page' ); ?>"><span class="screen-reader-text"><?php esc_html_e( 'Open the color picker', 'axiomsoftware-easy-sidebars-per-page' ); ?></span></button>
				<span class="sppjm-cc__in"><abbr title="<?php esc_attr_e( 'Hex code', 'axiomsoftware-easy-sidebars-per-page' ); ?>">HEX</abbr><input type="text" id="<?php echo esc_attr( $id ); ?>" class="sppjm-cc__hex" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $hex ); ?>" placeholder="<?php echo esc_attr( $args['empty'] ); ?>" spellcheck="false" autocomplete="off" maxlength="24"></span>
				<span class="sppjm-cc__in"><abbr title="<?php esc_attr_e( 'Red, green, blue (0 to 255 each)', 'axiomsoftware-easy-sidebars-per-page' ); ?>">RGB</abbr><input type="text" class="sppjm-cc__rgb" value="<?php echo esc_attr( $rgb ); ?>" placeholder="r, g, b" spellcheck="false" autocomplete="off" maxlength="20" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: field label */ __( '%s as RGB', 'axiomsoftware-easy-sidebars-per-page' ), $label ) ); ?>"></span>
				<span class="sppjm-cc__links"><button type="button" class="button-link sppjm-cc__clear"><?php echo esc_html( $args['clear'] ); ?></button>
				<?php if ( $args['none'] ) : ?>
					<button type="button" class="button-link sppjm-cc__none"><?php esc_html_e( 'None', 'axiomsoftware-easy-sidebars-per-page' ); ?></button>
				<?php endif; ?>
				</span>
			</div>
			<?php if ( $args['help'] ) : ?>
				<p class="sppjm-cc__help"><?php echo esc_html( $args['help'] ); ?></p>
			<?php endif; ?>
			<p class="sppjm-cc__error" hidden></p>
			<div class="sppjm-cc__pop" hidden><input type="text" class="sppjm-cc__iris" value="<?php echo esc_attr( $value && 'transparent' !== $value ? $value : '#1f51ff' ); ?>" tabindex="-1" aria-hidden="true"></div>
		</div>
		<?php
	}

	/**
	 * A row of choice buttons.
	 *
	 * @param string $name    Field name.
	 * @param string $current Saved value.
	 * @param array  $options value => label.
	 * @param string $key     Data key for the preview.
	 */
	public static function choice( $name, $current, $options, $key = '' ) {
		echo '<div class="sppjm-seg" role="radiogroup"' . ( $key ? ' data-key="' . esc_attr( $key ) . '"' : '' ) . '>';
		foreach ( $options as $value => $label ) {
			printf(
				'<label class="sppjm-seg__opt"><input type="radio" name="%1$s" value="%2$s" %3$s><span>%4$s</span></label>',
				esc_attr( $name ),
				esc_attr( $value ),
				checked( (string) $value, (string) $current, false ),
				esc_html( $label )
			);
		}
		echo '</div>';
	}

	public static function title_styles() {
		return array(
			'theme'     => __( 'Theme', 'axiomsoftware-easy-sidebars-per-page' ),
			'plain'     => __( 'Plain', 'axiomsoftware-easy-sidebars-per-page' ),
			'underline' => __( 'Underlined', 'axiomsoftware-easy-sidebars-per-page' ),
			'bar'       => __( 'Side bar', 'axiomsoftware-easy-sidebars-per-page' ),
			'filled'    => __( 'Filled', 'axiomsoftware-easy-sidebars-per-page' ),
		);
	}

	/** The sample sidebar used by both previews. */
	public static function preview_markup( $id = 'sppjm-preview', $compact = false ) {
		?>
		<div class="sppjm-pv<?php echo $compact ? ' is-compact' : ''; ?>" id="<?php echo esc_attr( $id ); ?>" aria-hidden="true">
			<section class="widget sppjm-block sppjm-pv-block">
				<h2 class="widget-title sppjm-title"><?php esc_html_e( 'Shop by category', 'axiomsoftware-easy-sidebars-per-page' ); ?></h2>
				<nav class="sppjm-menu"><ul class="menu">
					<li><a href="#"><?php esc_html_e( 'New arrivals', 'axiomsoftware-easy-sidebars-per-page' ); ?></a></li>
					<li><a href="#"><?php esc_html_e( 'Best sellers', 'axiomsoftware-easy-sidebars-per-page' ); ?></a></li>
					<li><a href="#"><?php esc_html_e( 'On sale', 'axiomsoftware-easy-sidebars-per-page' ); ?></a></li>
				</ul></nav>
			</section>
			<section class="widget sppjm-block sppjm-pv-block">
				<h2 class="widget-title sppjm-title"><?php esc_html_e( 'Free shipping', 'axiomsoftware-easy-sidebars-per-page' ); ?></h2>
				<p><?php esc_html_e( 'On every order over $50.', 'axiomsoftware-easy-sidebars-per-page' ); ?> <a href="#"><?php esc_html_e( 'See the details', 'axiomsoftware-easy-sidebars-per-page' ); ?></a></p>
			</section>
			<?php if ( ! $compact ) : ?>
				<section class="widget sppjm-block sppjm-pv-block">
					<h2 class="widget-title sppjm-title"><?php esc_html_e( 'Newsletter', 'axiomsoftware-easy-sidebars-per-page' ); ?></h2>
					<p><?php esc_html_e( 'Get new deals in your inbox first.', 'axiomsoftware-easy-sidebars-per-page' ); ?></p>
					<span class="sppjm-pv-btn"><?php esc_html_e( 'Sign up', 'axiomsoftware-easy-sidebars-per-page' ); ?></span>
				</section>
			<?php endif; ?>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/* The Design tab                                                     */
	/* ------------------------------------------------------------------ */

	public static function subtabs() {
		return array(
			'style'     => array( __( 'Style', 'axiomsoftware-easy-sidebars-per-page' ), __( 'Colors and layout, with a live preview', 'axiomsoftware-easy-sidebars-per-page' ), false ),
			'finetune'  => array( __( 'Fine-tune', 'axiomsoftware-easy-sidebars-per-page' ), __( 'Exact sizes, gradients, borders, phones', 'axiomsoftware-easy-sidebars-per-page' ), ! self::has_finetune() ),
			'css'       => array( __( 'CSS', 'axiomsoftware-easy-sidebars-per-page' ), __( 'Edit the styles block by block', 'axiomsoftware-easy-sidebars-per-page' ), ! self::has_editor() ),
			'selectors' => array( __( 'Selectors', 'axiomsoftware-easy-sidebars-per-page' ), __( 'Every class name and what it styles', 'axiomsoftware-easy-sidebars-per-page' ), false ),
		);
	}

	public static function page() {
		$tabs = self::subtabs();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Which sub-tab to show.
		$sub = isset( $_GET['sub'] ) ? sanitize_key( wp_unslash( $_GET['sub'] ) ) : 'style';
		$sub = isset( $tabs[ $sub ] ) ? $sub : 'style';
		?>
		<div class="sppjm-axs">
			<div class="sppjm-axs-hero">
				<span class="sppjm-axs-logo" aria-hidden="true">Ax</span>
				<div>
					<h2><?php esc_html_e( 'AxioStyle Design', 'axiomsoftware-easy-sidebars-per-page' ); ?></h2>
					<p><?php esc_html_e( 'Give your sidebars a look that matches your site. Set the sitewide look here, then give any page, post or product its own look in its sidebar builder.', 'axiomsoftware-easy-sidebars-per-page' ); ?></p>
				</div>
			</div>
			<nav class="sppjm-axs-tabs" aria-label="<?php esc_attr_e( 'Design', 'axiomsoftware-easy-sidebars-per-page' ); ?>">
				<?php foreach ( $tabs as $key => $t ) : ?>
					<a href="<?php echo esc_url( self::url( $key ) ); ?>" class="<?php echo $sub === $key ? 'is-active' : ''; ?>"<?php echo $sub === $key ? ' aria-current="page"' : ''; ?>>
						<span class="sppjm-axs-tab-title"><?php echo esc_html( $t[0] ); ?><?php echo $t[2] ? ' <span class="sppjm-axs-pro">PRO</span>' : ''; ?></span>
						<small><?php echo esc_html( $t[1] ); ?></small>
					</a>
				<?php endforeach; ?>
			</nav>
			<?php
			switch ( $sub ) {
				case 'finetune':
					if ( self::has_finetune() ) {
						do_action( 'sppjm_axiostyle_finetune_tab' );
					} else {
						self::finetune_promo();
					}
					break;
				case 'css':
					if ( self::has_editor() ) {
						do_action( 'sppjm_axiostyle_css_tab', self::blocks() );
					} else {
						self::css_promo( self::blocks() );
					}
					break;
				case 'selectors':
					self::selectors_tab( self::blocks() );
					break;
				default:
					self::style_tab();
			}
			?>
		</div>
		<?php
	}

	public static function notice() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only shows a message after saving.
		$msg  = isset( $_GET['axs'] ) ? sanitize_key( wp_unslash( $_GET['axs'] ) ) : '';
		$msgs = array(
			'saved' => __( 'Design saved.', 'axiomsoftware-easy-sidebars-per-page' ),
			'reset' => __( 'Back to your theme\'s look.', 'axiomsoftware-easy-sidebars-per-page' ),
		);
		if ( isset( $msgs[ $msg ] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $msgs[ $msg ] ) . '</p></div>';
		}
	}

	/** Theme cards (radios). */
	public static function theme_cards( $name, $current, $with_site = false ) {
		echo '<div class="sppjm-themes" data-key="theme">';
		$all = array();
		if ( 'term' === $with_site ) {
			$all[''] = array( __( 'Not set here (the library sidebar\'s look)', 'axiomsoftware-easy-sidebars-per-page' ), 'site' );
		} elseif ( $with_site ) {
			$site    = SPPJM_Style::get( 'theme' );
			$all[''] = array(
				/* translators: %s: name of the sitewide color theme */
				sprintf( __( 'Sitewide (%s)', 'axiomsoftware-easy-sidebars-per-page' ), SPPJM_Style::theme_label( $site ) ),
				'site',
			);
		}
		$all['none'] = array( SPPJM_Style::theme_label( 'none' ), 'none' );
		foreach ( SPPJM_Style::themes() as $k => $t ) {
			$all[ $k ] = array( $t[0], $t );
		}
		foreach ( $all as $k => $t ) {
			echo '<label class="sppjm-theme-card"><input type="radio" name="' . esc_attr( $name ) . '" value="' . esc_attr( $k ) . '" ' . checked( (string) $k, (string) $current, false ) . '>';
			if ( is_array( $t[1] ) ) {
				echo '<span class="sppjm-swatch" aria-hidden="true"><i style="background:' . esc_attr( $t[1][1] ) . '"></i><i style="background:' . esc_attr( $t[1][3] ) . '"></i><i style="background:' . esc_attr( $t[1][4] ) . '"></i></span>';
			} else {
				echo '<span class="sppjm-swatch is-' . esc_attr( $t[1] ) . '" aria-hidden="true"><i></i></span>';
			}
			echo '<span class="sppjm-theme-card__name">' . esc_html( $t[0] ) . '</span></label>';
		}
		echo '</div>';
	}

	private static function style_tab() {
		$s = SPPJM_Style::get();
		$n = function ( $key ) {
			return 'sppjm_style[' . $key . ']';
		};
		$c = function ( $key, $label, $help = '' ) use ( $s, $n ) {
			$none = SPPJM_Style::color_keys()[ $key ];
			self::color_field(
				$n( $key ),
				$s[ $key ],
				$label,
				array(
					'key'  => $key,
					'none' => $none,
					'help' => $help,
				)
			);
		};
		self::notice();
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sppjm-design-form" data-sppjm-design="site" data-preview="#sppjm-preview">
			<input type="hidden" name="action" value="sppjm_style_save">
			<?php wp_nonce_field( 'sppjm_style_save' ); ?>

			<div class="sppjm-axs-bar">
				<p><?php esc_html_e( 'This is the look for every sidebar block on your site. Empty colors follow the color theme. Pages, posts and products can change it in their own builder.', 'axiomsoftware-easy-sidebars-per-page' ); ?></p>
				<span class="sppjm-design-state" aria-live="polite"></span>
				<?php submit_button( __( 'Save design', 'axiomsoftware-easy-sidebars-per-page' ), 'primary', 'save_top', false ); ?>
			</div>

			<div class="sppjm-design">
				<div class="sppjm-design__controls">
					<section class="sppjm-dsec">
						<header><h2><?php esc_html_e( 'Color theme', 'axiomsoftware-easy-sidebars-per-page' ); ?></h2><p><?php esc_html_e( '"Your theme\'s look" changes nothing: your blocks look like your theme\'s widgets. Pick a color theme to give them a box, colors and titles.', 'axiomsoftware-easy-sidebars-per-page' ); ?></p></header>
						<?php self::theme_cards( $n( 'theme' ), $s['theme'] ); ?>
					</section>

					<section class="sppjm-dsec">
						<header><h2><?php esc_html_e( 'Colors', 'axiomsoftware-easy-sidebars-per-page' ); ?></h2><p><?php esc_html_e( 'Change only what you want. Type a hex code or RGB, or click the square to pick a color.', 'axiomsoftware-easy-sidebars-per-page' ); ?></p></header>
						<div class="sppjm-cc-grid">
							<?php
							$c( 'bg', __( 'Block background', 'axiomsoftware-easy-sidebars-per-page' ), __( 'Gives each block a box. "None" removes it.', 'axiomsoftware-easy-sidebars-per-page' ) );
							$c( 'fg', __( 'Text', 'axiomsoftware-easy-sidebars-per-page' ) );
							$c( 'title', __( 'Titles', 'axiomsoftware-easy-sidebars-per-page' ) );
							$c( 'link', __( 'Links', 'axiomsoftware-easy-sidebars-per-page' ) );
							$c( 'accent', __( 'Accent', 'axiomsoftware-easy-sidebars-per-page' ), __( 'The title underline, side bar or fill.', 'axiomsoftware-easy-sidebars-per-page' ) );
							$c( 'border', __( 'Border', 'axiomsoftware-easy-sidebars-per-page' ) );
							?>
						</div>
					</section>

					<section class="sppjm-dsec">
						<header><h2><?php esc_html_e( 'Titles', 'axiomsoftware-easy-sidebars-per-page' ); ?></h2><p><?php esc_html_e( 'How block titles look.', 'axiomsoftware-easy-sidebars-per-page' ); ?></p></header>
						<div class="sppjm-dfield"><?php self::choice( $n( 'title_style' ), $s['title_style'], self::title_styles(), 'title_style' ); ?></div>
					</section>

					<section class="sppjm-dsec">
						<header><h2><?php esc_html_e( 'Box and spacing', 'axiomsoftware-easy-sidebars-per-page' ); ?></h2><p><?php esc_html_e( 'Room inside each box and its corners (when blocks have a background or border), and the space between blocks.', 'axiomsoftware-easy-sidebars-per-page' ); ?></p></header>
						<div class="sppjm-dfield"><span class="sppjm-dfield__label"><?php esc_html_e( 'Room inside', 'axiomsoftware-easy-sidebars-per-page' ); ?></span>
							<?php
							self::choice(
								$n( 'pad' ),
								$s['pad'],
								array(
									's' => __( 'Small', 'axiomsoftware-easy-sidebars-per-page' ),
									'm' => __( 'Medium', 'axiomsoftware-easy-sidebars-per-page' ),
									'l' => __( 'Large', 'axiomsoftware-easy-sidebars-per-page' ),
								),
								'pad'
							);
							?>
						</div>
						<div class="sppjm-dfield"><span class="sppjm-dfield__label"><?php esc_html_e( 'Corners', 'axiomsoftware-easy-sidebars-per-page' ); ?></span>
							<?php
							self::choice(
								$n( 'corners' ),
								$s['corners'],
								array(
									'none' => __( 'Square', 'axiomsoftware-easy-sidebars-per-page' ),
									's'    => __( 'Slight', 'axiomsoftware-easy-sidebars-per-page' ),
									'm'    => __( 'Rounded', 'axiomsoftware-easy-sidebars-per-page' ),
									'l'    => __( 'Very round', 'axiomsoftware-easy-sidebars-per-page' ),
								),
								'corners'
							);
							?>
						</div>
						<div class="sppjm-dfield"><span class="sppjm-dfield__label"><?php esc_html_e( 'Space between blocks', 'axiomsoftware-easy-sidebars-per-page' ); ?></span>
							<?php
							self::choice(
								$n( 'gap' ),
								$s['gap'],
								array(
									'theme' => __( 'Theme', 'axiomsoftware-easy-sidebars-per-page' ),
									's'     => __( 'Small', 'axiomsoftware-easy-sidebars-per-page' ),
									'm'     => __( 'Medium', 'axiomsoftware-easy-sidebars-per-page' ),
									'l'     => __( 'Large', 'axiomsoftware-easy-sidebars-per-page' ),
								),
								'gap'
							);
							?>
						</div>
					</section>

					<?php do_action( 'sppjm_design_style_tab_after', $s ); ?>

					<p class="sppjm-design-actions">
						<?php submit_button( __( 'Save design', 'axiomsoftware-easy-sidebars-per-page' ), 'primary', 'save_bottom', false ); ?>
						<button type="submit" name="reset" value="1" class="button-link sppjm-danger" data-sppjm-confirm="<?php esc_attr_e( 'Go back to your theme\'s look? Your colors and choices here are cleared.', 'axiomsoftware-easy-sidebars-per-page' ); ?>"><?php esc_html_e( 'Back to the theme\'s look', 'axiomsoftware-easy-sidebars-per-page' ); ?></button>
					</p>
				</div>

				<div class="sppjm-design__preview">
					<div class="sppjm-preview-wrap">
						<p class="sppjm-preview__title"><?php esc_html_e( 'Preview', 'axiomsoftware-easy-sidebars-per-page' ); ?> <span><?php esc_html_e( 'Changes show here before you save. Your theme\'s fonts and widths may differ.', 'axiomsoftware-easy-sidebars-per-page' ); ?></span></p>
						<?php self::preview_markup(); ?>
					</div>
				</div>
			</div>
		</form>
		<?php
	}

	public static function save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'axiomsoftware-easy-sidebars-per-page' ) );
		}
		check_admin_referer( 'sppjm_style_save' );
		if ( ! empty( $_POST['reset'] ) ) {
			delete_option( SPPJM_Style::OPTION );
			SPPJM_Style::flush();
			do_action( 'sppjm_design_reset' );
			wp_safe_redirect( add_query_arg( 'axs', 'reset', self::url( 'style' ) ) );
			exit;
		}
		$in = isset( $_POST['sppjm_style'] ) && is_array( $_POST['sppjm_style'] ) ? wp_unslash( $_POST['sppjm_style'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Cleaned in SPPJM_Style::save().
		SPPJM_Style::save( $in );
		wp_safe_redirect( add_query_arg( 'axs', 'saved', self::url( 'style' ) ) );
		exit;
	}

	/* ------------------------------------------------------------------ */
	/* The page panel                                                     */
	/* ------------------------------------------------------------------ */

	/**
	 * The "Design" panel for one page, post, product (or, in Pro, a library sidebar or category).
	 *
	 * @param string $prefix Field name prefix, e.g. sppjm[design].
	 * @param array  $design Saved partial design.
	 * @param string $what   Wording: page, product, library, term.
	 */
	public static function panel( $prefix, $design, $what = 'page' ) {
		$design = wp_parse_args( (array) $design, array_fill_keys( SPPJM_Style::page_keys(), '' ) );
		$n      = function ( $key ) use ( $prefix ) {
			return $prefix . '[' . $key . ']';
		};
		$open   = SPPJM_Style::is_set( $design );
		$site   = 'term' === $what ? __( 'Not set here', 'axiomsoftware-easy-sidebars-per-page' ) : __( 'Sitewide', 'axiomsoftware-easy-sidebars-per-page' );
		$ts     = array( '' => $site ) + self::title_styles();
		?>
		<details class="sppjm-design-panel" data-sppjm-design="page" data-preview=".sppjm-pv"<?php echo $open ? ' open' : ''; ?>>
			<summary>
				<span class="sppjm-axs-mini" aria-hidden="true">Ax</span>
				<strong><?php esc_html_e( 'Design', 'axiomsoftware-easy-sidebars-per-page' ); ?></strong>
				<span class="sppjm-design-panel__state"><?php echo $open ? esc_html__( 'This one has its own look', 'axiomsoftware-easy-sidebars-per-page' ) : esc_html__( 'Using the sitewide look', 'axiomsoftware-easy-sidebars-per-page' ); ?></span>
			</summary>
			<div class="sppjm-design-panel__body">
				<div class="sppjm-design-panel__controls">
					<p class="description">
						<?php
						if ( 'term' === $what ) {
							esc_html_e( 'Anything left on "Not set here" uses the library sidebar\'s own look. Anything you set here is only for this category.', 'axiomsoftware-easy-sidebars-per-page' );
						} elseif ( current_user_can( 'manage_options' ) ) {
							printf(
								/* translators: %s: link to the Design tab */
								esc_html__( 'Leave everything on Sitewide to use the look from %s. Anything you set here is only for this sidebar.', 'axiomsoftware-easy-sidebars-per-page' ),
								'<a href="' . esc_url( self::url( 'style' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Settings → Easy Sidebars per Page → Design', 'axiomsoftware-easy-sidebars-per-page' ) . '</a>'
							);
						} else {
							esc_html_e( 'Leave everything on Sitewide to use the site\'s look. Anything you set here is only for this sidebar.', 'axiomsoftware-easy-sidebars-per-page' );
						}
						?>
					</p>
					<div class="sppjm-dfield"><span class="sppjm-dfield__label"><?php esc_html_e( 'Color theme', 'axiomsoftware-easy-sidebars-per-page' ); ?></span>
						<?php self::theme_cards( $n( 'theme' ), $design['theme'], 'term' === $what ? 'term' : true ); ?>
					</div>
					<div class="sppjm-cc-grid is-compact">
						<?php
						$colors = array(
							'bg'    => __( 'Background', 'axiomsoftware-easy-sidebars-per-page' ),
							'fg'    => __( 'Text', 'axiomsoftware-easy-sidebars-per-page' ),
							'title' => __( 'Titles', 'axiomsoftware-easy-sidebars-per-page' ),
							'link'  => __( 'Links', 'axiomsoftware-easy-sidebars-per-page' ),
						);
						foreach ( $colors as $k => $label ) {
							self::color_field(
								$n( $k ),
								$design[ $k ],
								$label,
								array(
									'key'   => $k,
									'none'  => 'bg' === $k,
									'empty' => 'term' === $what ? '—' : $site,
									'clear' => $site,
								)
							);
						}
						?>
					</div>
					<div class="sppjm-dfield"><span class="sppjm-dfield__label"><?php esc_html_e( 'Titles', 'axiomsoftware-easy-sidebars-per-page' ); ?></span>
						<?php self::choice( $n( 'title_style' ), $design['title_style'], $ts, 'title_style' ); ?>
					</div>
					<?php
					/**
					 * More design fields (Pro).
					 *
					 * @param string $prefix Field name prefix.
					 * @param array  $design Saved values.
					 * @param string $what   page, product, library or term.
					 */
					do_action( 'sppjm_design_panel_fields', $prefix, $design, $what );

					if ( ! SPPJM_Sidebars::has_pro() ) :
						?>
						<p class="sppjm-design-panel__pro">
							<span class="sppjm-axs-pro">PRO</span>
							<?php esc_html_e( 'Pro adds gradients, borders, shadows, exact sizes, a look for each block, CSS for this page, and looks for categories, product categories and library sidebars.', 'axiomsoftware-easy-sidebars-per-page' ); ?>
							<a href="<?php echo esc_url( SPPJM_PRO_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'See Pro', 'axiomsoftware-easy-sidebars-per-page' ); ?></a>
						</p>
					<?php endif; ?>
				</div>
				<div class="sppjm-design-panel__preview">
					<p class="sppjm-preview__title"><?php esc_html_e( 'Preview', 'axiomsoftware-easy-sidebars-per-page' ); ?></p>
					<?php self::preview_markup( '', true ); ?>
				</div>
			</div>
		</details>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/* Fine-tune and CSS without Pro                                      */
	/* ------------------------------------------------------------------ */

	private static function finetune_promo() {
		?>
		<div class="sppjm-axs-promo">
			<div class="sppjm-axs-promo-text">
				<h3><?php esc_html_e( 'Exact control over every block', 'axiomsoftware-easy-sidebars-per-page' ); ?> <span class="sppjm-axs-pro">PRO</span></h3>
				<p><?php esc_html_e( 'Fine-tune comes with Pro. Instead of Small, Medium and Large, type the exact numbers:', 'axiomsoftware-easy-sidebars-per-page' ); ?></p>
				<ul>
					<li><?php esc_html_e( 'Padding, corners and the space between blocks, in pixels', 'axiomsoftware-easy-sidebars-per-page' ); ?></li>
					<li><?php esc_html_e( 'Gradient backgrounds and background opacity', 'axiomsoftware-easy-sidebars-per-page' ); ?></li>
					<li><?php esc_html_e( 'Border width and style: solid, dashed, dotted or double', 'axiomsoftware-easy-sidebars-per-page' ); ?></li>
					<li><?php esc_html_e( 'Shadows, title size and weight, text size', 'axiomsoftware-easy-sidebars-per-page' ); ?></li>
					<li><?php esc_html_e( 'A separate look on phones', 'axiomsoftware-easy-sidebars-per-page' ); ?></li>
				</ul>
				<p><a class="button button-primary button-hero" href="<?php echo esc_url( SPPJM_PRO_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get AxioStyle with Pro', 'axiomsoftware-easy-sidebars-per-page' ); ?> <span aria-hidden="true">↗</span></a></p>
			</div>
			<figure class="sppjm-axs-promo-sample">
				<figcaption><strong><?php esc_html_e( 'Fine-tune', 'axiomsoftware-easy-sidebars-per-page' ); ?></strong><span><?php esc_html_e( 'Example', 'axiomsoftware-easy-sidebars-per-page' ); ?></span></figcaption>
				<div class="sppjm-ft-sample">
					<p><b><?php esc_html_e( 'Padding', 'axiomsoftware-easy-sidebars-per-page' ); ?></b> <i>18</i><i>20</i><i>18</i><i>20</i> <small>px</small></p>
					<p><b><?php esc_html_e( 'Corners', 'axiomsoftware-easy-sidebars-per-page' ); ?></b> <i>12</i> <small>px</small></p>
					<p><b><?php esc_html_e( 'Background', 'axiomsoftware-easy-sidebars-per-page' ); ?></b> <i class="is-wide"><?php esc_html_e( 'Gradient', 'axiomsoftware-easy-sidebars-per-page' ); ?></i> <i>135°</i></p>
					<p><b><?php esc_html_e( 'Border', 'axiomsoftware-easy-sidebars-per-page' ); ?></b> <i>2</i> <small>px</small> <i class="is-wide"><?php esc_html_e( 'Dashed', 'axiomsoftware-easy-sidebars-per-page' ); ?></i></p>
					<p><b><?php esc_html_e( 'On phones', 'axiomsoftware-easy-sidebars-per-page' ); ?></b> <i>12</i><i>14</i> <small>px</small></p>
				</div>
			</figure>
		</div>
		<?php
	}

	public static function css_promo( $blocks ) {
		$sample = $blocks ? $blocks[0] : null;
		foreach ( $blocks as $b ) {
			if ( 'titles' === $b['id'] ) {
				$sample = $b;
			}
		}
		?>
		<div class="sppjm-axs-promo">
			<div class="sppjm-axs-promo-text">
				<h3><?php esc_html_e( 'Edit the styles one small block at a time', 'axiomsoftware-easy-sidebars-per-page' ); ?> <span class="sppjm-axs-pro">PRO</span></h3>
				<p><?php esc_html_e( 'The AxioStyle CSS editor comes with Pro. Instead of one long stylesheet, you get the CSS for each part in its own labeled box:', 'axiomsoftware-easy-sidebars-per-page' ); ?></p>
				<ul>
					<li><?php esc_html_e( 'A plain-English name for every block, like "Block titles"', 'axiomsoftware-easy-sidebars-per-page' ); ?></li>
					<li><?php esc_html_e( 'Tips under each box', 'axiomsoftware-easy-sidebars-per-page' ); ?></li>
					<li><?php esc_html_e( 'Save one box or Save all, and Reset any box to the original', 'axiomsoftware-easy-sidebars-per-page' ); ?></li>
					<li><?php esc_html_e( 'CSS for one page, post or product in its own builder', 'axiomsoftware-easy-sidebars-per-page' ); ?></li>
					<li><?php esc_html_e( 'Your changes survive plugin updates', 'axiomsoftware-easy-sidebars-per-page' ); ?></li>
				</ul>
				<p><a class="button button-primary button-hero" href="<?php echo esc_url( SPPJM_PRO_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get AxioStyle with Pro', 'axiomsoftware-easy-sidebars-per-page' ); ?> <span aria-hidden="true">↗</span></a></p>
				<p class="description"><?php esc_html_e( 'The Style and Selectors tabs are free.', 'axiomsoftware-easy-sidebars-per-page' ); ?> <a href="<?php echo esc_url( self::url( 'selectors' ) ); ?>"><?php esc_html_e( 'Open Selectors', 'axiomsoftware-easy-sidebars-per-page' ); ?></a></p>
			</div>
			<?php if ( $sample ) : ?>
				<figure class="sppjm-axs-promo-sample">
					<figcaption><strong><?php echo esc_html( $sample['title'] ); ?></strong><span><?php echo esc_html( $sample['where'] ); ?></span></figcaption>
					<pre><?php echo esc_html( $sample['css'] ); ?></pre>
					<?php if ( $sample['hints'] ) : ?>
						<p class="sppjm-axs-hint"><?php echo esc_html( $sample['hints'][0] ); ?></p>
					<?php endif; ?>
				</figure>
			<?php endif; ?>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/* Selectors                                                          */
	/* ------------------------------------------------------------------ */

	public static function selectors_tab( $blocks ) {
		$total = 0;
		foreach ( $blocks as $b ) {
			$total += count( self::selectors( $b['css'] ) );
		}
		?>
		<div class="sppjm-axs-help">
			<h3><?php esc_html_e( 'What is a selector?', 'axiomsoftware-easy-sidebars-per-page' ); ?></h3>
			<p><?php esc_html_e( 'A selector is the name CSS uses to pick which part of the page a style applies to. Every sidebar block from this plugin has the class .sppjm-block, and its title has .sppjm-title.', 'axiomsoftware-easy-sidebars-per-page' ); ?></p>
			<ol>
				<li><?php esc_html_e( 'Find the part you want to change below. Type in the search box to narrow it down.', 'axiomsoftware-easy-sidebars-per-page' ); ?></li>
				<li><?php esc_html_e( 'Click a selector to copy it, then use it in Appearance → Customize → Additional CSS (or the CSS tab with Pro).', 'axiomsoftware-easy-sidebars-per-page' ); ?></li>
				<li><?php esc_html_e( 'Each block also has .sppjm-block-shortcode, .sppjm-block-html or .sppjm-block-menu (and Pro types), so you can style one kind of block.', 'axiomsoftware-easy-sidebars-per-page' ); ?></li>
			</ol>
		</div>

		<div class="sppjm-axs-bar">
			<label class="screen-reader-text" for="sppjm-axs-search"><?php esc_html_e( 'Search selectors', 'axiomsoftware-easy-sidebars-per-page' ); ?></label>
			<input type="search" id="sppjm-axs-search" class="sppjm-axs-search" placeholder="<?php esc_attr_e( 'Search: title, background, link, menu…', 'axiomsoftware-easy-sidebars-per-page' ); ?>" data-scope=".sppjm-axs-sel-group">
			<span class="sppjm-axs-count" aria-live="polite">
				<?php
				/* translators: %d: number of selectors */
				echo esc_html( sprintf( _n( '%d selector', '%d selectors', $total, 'axiomsoftware-easy-sidebars-per-page' ), $total ) );
				?>
			</span>
		</div>

		<section class="sppjm-axs-sel-group" id="sel-base">
			<header><h3><?php esc_html_e( 'Every block', 'axiomsoftware-easy-sidebars-per-page' ); ?></h3><p class="sppjm-axs-where"><?php esc_html_e( 'Classes on every sidebar block, with or without a design', 'axiomsoftware-easy-sidebars-per-page' ); ?></p></header>
			<table class="sppjm-axs-sel-table">
				<thead><tr><th scope="col"><?php esc_html_e( 'Selector', 'axiomsoftware-easy-sidebars-per-page' ); ?></th><th scope="col"><?php esc_html_e( 'What it styles', 'axiomsoftware-easy-sidebars-per-page' ); ?></th></tr></thead>
				<tbody>
					<?php
					$base = array(
						'.sppjm-block'           => __( 'Any block from this plugin', 'axiomsoftware-easy-sidebars-per-page' ),
						'.sppjm-title'           => __( 'A block\'s title', 'axiomsoftware-easy-sidebars-per-page' ),
						'.sppjm-block-shortcode' => __( 'Shortcode blocks', 'axiomsoftware-easy-sidebars-per-page' ),
						'.sppjm-block-html'      => __( 'HTML / Code blocks', 'axiomsoftware-easy-sidebars-per-page' ),
						'.sppjm-block-menu'      => __( 'Menu blocks', 'axiomsoftware-easy-sidebars-per-page' ),
						'.sppjm-menu'            => __( 'The menu inside a Menu block', 'axiomsoftware-easy-sidebars-per-page' ),
						'.sppjm-sidebar'         => __( 'A sidebar placed by hand (block, shortcode or template tag)', 'axiomsoftware-easy-sidebars-per-page' ),
						'#sppjm-right-1'         => __( 'One block by position: right sidebar, first block (left-2 is the second block on the left)', 'axiomsoftware-easy-sidebars-per-page' ),
					);
					foreach ( $base as $sel => $note ) :
						?>
						<tr data-search="<?php echo esc_attr( strtolower( $sel . ' ' . $note ) ); ?>"><td><button type="button" class="sppjm-axs-copy" data-copy="<?php echo esc_attr( $sel ); ?>"><code><?php echo esc_html( $sel ); ?></code></button></td><td><?php echo esc_html( $note ); ?></td></tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</section>

		<?php foreach ( $blocks as $b ) : ?>
			<section class="sppjm-axs-sel-group" id="sel-<?php echo esc_attr( $b['id'] ); ?>">
				<header>
					<h3><?php echo esc_html( $b['title'] ); ?></h3>
					<?php if ( $b['where'] ) : ?>
						<p class="sppjm-axs-where"><?php echo esc_html( $b['where'] ); ?></p>
					<?php endif; ?>
				</header>
				<table class="sppjm-axs-sel-table">
					<thead><tr><th scope="col"><?php esc_html_e( 'Selector', 'axiomsoftware-easy-sidebars-per-page' ); ?></th><th scope="col"><?php esc_html_e( 'What it styles', 'axiomsoftware-easy-sidebars-per-page' ); ?></th></tr></thead>
					<tbody>
						<?php foreach ( self::selectors( $b['css'] ) as $sel ) : ?>
							<tr data-search="<?php echo esc_attr( strtolower( $sel . ' ' . self::note( $b, $sel ) . ' ' . $b['title'] ) ); ?>">
								<td><button type="button" class="sppjm-axs-copy" data-copy="<?php echo esc_attr( $sel ); ?>"><code><?php echo esc_html( $sel ); ?></code></button></td>
								<td><?php echo esc_html( self::note( $b, $sel ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</section>
		<?php endforeach; ?>
		<p class="sppjm-axs-none" hidden><?php esc_html_e( 'Nothing matches that search.', 'axiomsoftware-easy-sidebars-per-page' ); ?></p>
		<?php
	}

	public static function note( $block, $sel ) {
		if ( isset( $block['notes'][ $sel ] ) ) {
			return $block['notes'][ $sel ];
		}
		/* translators: %s: name of the part of the page */
		return sprintf( __( 'Part of: %s', 'axiomsoftware-easy-sidebars-per-page' ), $block['title'] );
	}

	public static function texts() {
		return array(
			'card'   => array(
				'title' => __( 'Block box', 'axiomsoftware-easy-sidebars-per-page' ),
				'where' => __( 'Each sidebar block, when it has a background or border', 'axiomsoftware-easy-sidebars-per-page' ),
				'desc'  => __( 'The box around a block: its background, border, room inside and corners. The values come from the Design tab and each page\'s own design.', 'axiomsoftware-easy-sidebars-per-page' ),
				'hints' => array(
					__( 'Add box-shadow: 0 4px 14px rgba(0,0,0,.08); to the first rule for a soft shadow.', 'axiomsoftware-easy-sidebars-per-page' ),
					__( 'Change border-radius to 0 for square boxes everywhere.', 'axiomsoftware-easy-sidebars-per-page' ),
				),
				'sel'   => array(
					'.sppjm-look.sppjm-has-bg'     => __( 'A block with a background color', 'axiomsoftware-easy-sidebars-per-page' ),
					'.sppjm-look.sppjm-has-border' => __( 'A block with a border', 'axiomsoftware-easy-sidebars-per-page' ),
					'.sppjm-look.sppjm-has-bg > :last-child' => __( 'The last thing inside a boxed block (no gap at the bottom)', 'axiomsoftware-easy-sidebars-per-page' ),
					'.sppjm-look.sppjm-has-border > :last-child' => __( 'The last thing inside a bordered block', 'axiomsoftware-easy-sidebars-per-page' ),
				),
			),
			'text'   => array(
				'title' => __( 'Text and links', 'axiomsoftware-easy-sidebars-per-page' ),
				'where' => __( 'Text and links inside sidebar blocks', 'axiomsoftware-easy-sidebars-per-page' ),
				'desc'  => __( 'Only applies when a text or link color is set (or comes from a color theme).', 'axiomsoftware-easy-sidebars-per-page' ),
				'hints' => array(
					__( 'Add text-decoration: none; to the links rule to remove underlines.', 'axiomsoftware-easy-sidebars-per-page' ),
				),
				'sel'   => array(
					'.sppjm-look.sppjm-has-fg'               => __( 'Block text color', 'axiomsoftware-easy-sidebars-per-page' ),
					'.sppjm-look.sppjm-has-fg p'             => __( 'Paragraphs in a block', 'axiomsoftware-easy-sidebars-per-page' ),
					'.sppjm-look.sppjm-has-fg li'            => __( 'List items in a block', 'axiomsoftware-easy-sidebars-per-page' ),
					'.sppjm-look.sppjm-has-link a'           => __( 'Links in a block', 'axiomsoftware-easy-sidebars-per-page' ),
					'.sppjm-look.sppjm-has-link a:visited'   => __( 'Visited links in a block', 'axiomsoftware-easy-sidebars-per-page' ),
					'.sppjm-look.sppjm-has-link a:hover'     => __( 'Links on mouse-over', 'axiomsoftware-easy-sidebars-per-page' ),
					'.sppjm-look.sppjm-has-link a:focus'     => __( 'Links when picked with the keyboard', 'axiomsoftware-easy-sidebars-per-page' ),
				),
			),
			'titles' => array(
				'title' => __( 'Block titles', 'axiomsoftware-easy-sidebars-per-page' ),
				'where' => __( 'The title at the top of each block', 'axiomsoftware-easy-sidebars-per-page' ),
				'desc'  => __( 'Title color and the four title styles: plain, underlined, side bar and filled.', 'axiomsoftware-easy-sidebars-per-page' ),
				'hints' => array(
					__( 'Change the 2px in the underlined rule for a thicker or thinner line.', 'axiomsoftware-easy-sidebars-per-page' ),
					__( 'Add text-transform: uppercase; to the first rule for capital-letter titles.', 'axiomsoftware-easy-sidebars-per-page' ),
				),
				'sel'   => array(
					'.sppjm-look.sppjm-has-title .sppjm-title'   => __( 'A title, when a title color is set', 'axiomsoftware-easy-sidebars-per-page' ),
					'.sppjm-look.sppjm-has-title .sppjm-title a' => __( 'A link inside a title', 'axiomsoftware-easy-sidebars-per-page' ),
					'.sppjm-look.sppjm-ts-plain .sppjm-title'    => __( 'Plain titles', 'axiomsoftware-easy-sidebars-per-page' ),
					'.sppjm-look.sppjm-ts-underline .sppjm-title' => __( 'Underlined titles', 'axiomsoftware-easy-sidebars-per-page' ),
					'.sppjm-look.sppjm-ts-bar .sppjm-title'      => __( 'Titles with a bar on the left', 'axiomsoftware-easy-sidebars-per-page' ),
					'.sppjm-look.sppjm-ts-filled .sppjm-title'   => __( 'Filled titles', 'axiomsoftware-easy-sidebars-per-page' ),
					'.sppjm-look.sppjm-ts-filled .sppjm-title a' => __( 'A link inside a filled title', 'axiomsoftware-easy-sidebars-per-page' ),
				),
			),
			'spacing' => array(
				'title' => __( 'Space between blocks', 'axiomsoftware-easy-sidebars-per-page' ),
				'where' => __( 'The gap under each block', 'axiomsoftware-easy-sidebars-per-page' ),
				'desc'  => __( 'Only applies when the Design tab sets a space other than Theme.', 'axiomsoftware-easy-sidebars-per-page' ),
				'hints' => array(),
				'sel'   => array(
					'.sppjm-look.sppjm-has-gap' => __( 'The space under a block', 'axiomsoftware-easy-sidebars-per-page' ),
				),
			),
			'lists'  => array(
				'title' => __( 'Menus in a box', 'axiomsoftware-easy-sidebars-per-page' ),
				'where' => __( 'Menu blocks', 'axiomsoftware-easy-sidebars-per-page' ),
				'desc'  => __( 'Menus lose their bullets and get thin lines between items when the block has a box.', 'axiomsoftware-easy-sidebars-per-page' ),
				'hints' => array(
					__( 'Delete the border-bottom line to remove the lines between menu items.', 'axiomsoftware-easy-sidebars-per-page' ),
				),
				'sel'   => array(
					'.sppjm-look .sppjm-menu ul'                       => __( 'The menu list', 'axiomsoftware-easy-sidebars-per-page' ),
					'.sppjm-look.sppjm-has-bg ul.menu'                  => __( 'The menu list in a boxed block', 'axiomsoftware-easy-sidebars-per-page' ),
					'.sppjm-look.sppjm-has-bg .sppjm-menu li'           => __( 'Each menu item in a boxed block', 'axiomsoftware-easy-sidebars-per-page' ),
					'.sppjm-look.sppjm-has-border .sppjm-menu li'       => __( 'Each menu item in a bordered block', 'axiomsoftware-easy-sidebars-per-page' ),
					'.sppjm-look.sppjm-has-bg .sppjm-menu li:last-child' => __( 'The last menu item (no line under it)', 'axiomsoftware-easy-sidebars-per-page' ),
					'.sppjm-look.sppjm-has-border .sppjm-menu li:last-child' => __( 'The last menu item in a bordered block', 'axiomsoftware-easy-sidebars-per-page' ),
				),
			),
			'finetune' => array(
				'title' => __( 'Fine-tune extras', 'axiomsoftware-easy-sidebars-per-page' ),
				'where' => __( 'Shadows, title size and weight, capital-letter titles and text size (Pro Fine-tune)', 'axiomsoftware-easy-sidebars-per-page' ),
				'desc'  => __( 'These only apply when the matching Fine-tune setting is used.', 'axiomsoftware-easy-sidebars-per-page' ),
				'hints' => array(),
				'sel'   => array(
					'.sppjm-look.sppjm-ft-shadow'               => __( 'A block with a shadow', 'axiomsoftware-easy-sidebars-per-page' ),
					'.sppjm-look.sppjm-ft-tsize .sppjm-title'   => __( 'Titles with a set size', 'axiomsoftware-easy-sidebars-per-page' ),
					'.sppjm-look.sppjm-ft-tweight .sppjm-title' => __( 'Titles with a set weight', 'axiomsoftware-easy-sidebars-per-page' ),
					'.sppjm-look.sppjm-ft-upper .sppjm-title'   => __( 'Titles in capital letters', 'axiomsoftware-easy-sidebars-per-page' ),
					'.sppjm-look.sppjm-ft-text'                 => __( 'A block with a set text size', 'axiomsoftware-easy-sidebars-per-page' ),
				),
			),
			'manual' => array(
				'title' => __( 'Sidebars placed by hand', 'axiomsoftware-easy-sidebars-per-page' ),
				'where' => __( 'The Page Sidebar block, the shortcode and the template tag', 'axiomsoftware-easy-sidebars-per-page' ),
				'desc'  => __( 'The wrapper around a sidebar you placed yourself.', 'axiomsoftware-easy-sidebars-per-page' ),
				'hints' => array(),
				'sel'   => array(
					'.sppjm-sidebar > .sppjm-block + .sppjm-block' => __( 'Every block after the first in a placed sidebar', 'axiomsoftware-easy-sidebars-per-page' ),
				),
			),
		);
	}
}
