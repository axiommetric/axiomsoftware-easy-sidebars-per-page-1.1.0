<?php
/**
 * AxioStyle design engine.
 *
 * A "design" is a small array of choices (color theme, colors, title style, spacing...).
 * There is one sitewide design (Settings → Easy Sidebars per Page → Design) and each page,
 * post or product can have its own, which is laid over the sitewide one.
 *
 * Nothing is restyled until a design is chosen: with the default "Your theme's look" and no
 * colors, the blocks keep the theme's own widget styling.
 *
 * Output: each sidebar block gets a scope class (sppjm-d-xxxx) plus feature classes
 * (sppjm-look, sppjm-has-bg, sppjm-ts-bar...). The scope class carries the colors as CSS
 * custom properties (--sppjm-*), printed once per scope in a small <style> tag. The rules
 * that use them live in assets/front.css, split into @axiostyle blocks.
 *
 * @package SidebarsPerPage
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SPPJM_Style {

	const OPTION = 'sppjm_style';

	private static $cache   = null;
	private static $printed = array();
	private static $enqueued = false;

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register' ) );
	}

	/* ------------------------------------------------------------------ */
	/* Settings                                                           */
	/* ------------------------------------------------------------------ */

	/** Sitewide design defaults: nothing restyled. */
	public static function defaults() {
		return array(
			'theme'       => 'none',
			'bg'          => '',
			'fg'          => '',
			'title'       => '',
			'link'        => '',
			'accent'      => '',
			'border'      => '',
			'title_style' => 'theme',
			'pad'         => 'm',
			'gap'         => 'theme',
			'corners'     => 'm',
		);
	}

	/** Keys a single page, post or product can set in free. Empty means "use the sitewide design". */
	public static function page_keys() {
		return (array) apply_filters( 'sppjm_page_design_keys', array( 'theme', 'bg', 'fg', 'title', 'link', 'title_style' ) );
	}

	/** Color keys, and whether "none" (transparent) is allowed. */
	public static function color_keys() {
		return (array) apply_filters(
			'sppjm_design_color_keys',
			array(
				'bg'     => true,
				'fg'     => false,
				'title'  => false,
				'link'   => false,
				'accent' => false,
				'border' => true,
			)
		);
	}

	public static function choices() {
		return (array) apply_filters(
			'sppjm_design_choices',
			array(
				'theme'       => array_merge( array( 'none' ), array_keys( self::themes() ) ),
				'title_style' => array( 'theme', 'plain', 'underline', 'bar', 'filled' ),
				'pad'         => array( 's', 'm', 'l' ),
				'gap'         => array( 'theme', 's', 'm', 'l' ),
				'corners'     => array( 'none', 's', 'm', 'l' ),
			)
		);
	}

	/**
	 * Color themes: label, background, text, title, accent, link, border.
	 */
	public static function themes() {
		return array(
			'navy'      => array( __( 'Navy & electric blue', 'axiomsoftware-easy-sidebars-per-page' ), '#f1f4ff', '#1f2a44', '#03002e', '#2f7bff', '#1f51ff', '#d9e0f5' ),
			'navy-dark' => array( __( 'Midnight navy', 'axiomsoftware-easy-sidebars-per-page' ), '#03002e', '#dfe5ff', '#ffffff', '#2f7bff', '#8fb4ff', '' ),
			'blue'      => array( __( 'Electric blue', 'axiomsoftware-easy-sidebars-per-page' ), '#eef4ff', '#0b1f4d', '#0b3fb3', '#2f7bff', '#1f51ff', '#d3e1ff' ),
			'crimson'   => array( __( 'Crimson', 'axiomsoftware-easy-sidebars-per-page' ), '#fff1f3', '#5c0716', '#b3122e', '#e11d48', '#b3122e', '#f6cdd4' ),
			'forest'    => array( __( 'Forest green', 'axiomsoftware-easy-sidebars-per-page' ), '#effcf3', '#0b2e19', '#14532d', '#22c55e', '#15803d', '#c9efd6' ),
			'charcoal'  => array( __( 'Charcoal & gold', 'axiomsoftware-easy-sidebars-per-page' ), '#1f2937', '#e5e7eb', '#ffffff', '#d4a72c', '#f3d27a', '' ),
			'purple'    => array( __( 'Royal purple', 'axiomsoftware-easy-sidebars-per-page' ), '#f5f3ff', '#2e1065', '#4c1d95', '#8b5cf6', '#6d28d9', '#e0d9fb' ),
			'light'     => array( __( 'Clean white', 'axiomsoftware-easy-sidebars-per-page' ), '#ffffff', '#1f2937', '#03002e', '#2f7bff', '#1f51ff', '#e2e5ec' ),
		);
	}

	public static function theme_label( $key ) {
		if ( 'none' === $key ) {
			return __( 'Your theme\'s look', 'axiomsoftware-easy-sidebars-per-page' );
		}
		$t = self::themes();
		return isset( $t[ $key ] ) ? $t[ $key ][0] : $key;
	}

	/** The sitewide design, merged with defaults. */
	public static function get( $key = null ) {
		if ( null === self::$cache ) {
			$saved       = get_option( self::OPTION, array() );
			self::$cache = self::clean( array_replace( self::defaults(), is_array( $saved ) ? $saved : array() ), false );
		}
		if ( null === $key ) {
			return self::$cache;
		}
		return isset( self::$cache[ $key ] ) ? self::$cache[ $key ] : null;
	}

	public static function flush() {
		self::$cache = null;
	}

	/**
	 * Clean a design array.
	 *
	 * @param array $in      Submitted or stored values.
	 * @param bool  $partial True for a page design: only known keys, empty values kept as "use sitewide".
	 * @return array
	 */
	public static function clean( $in, $partial = true ) {
		$in      = is_array( $in ) ? $in : array();
		$out     = array();
		$colors  = self::color_keys();
		$choices = self::choices();
		$keys    = $partial ? self::page_keys() : array_keys( self::defaults() );
		foreach ( $keys as $k ) {
			$v = isset( $in[ $k ] ) ? $in[ $k ] : '';
			if ( isset( $colors[ $k ] ) ) {
				$out[ $k ] = self::color( $v, $colors[ $k ] );
			} elseif ( isset( $choices[ $k ] ) ) {
				$v         = sanitize_key( (string) $v );
				$out[ $k ] = in_array( $v, $choices[ $k ], true ) ? $v : ( $partial ? '' : self::defaults()[ $k ] );
			}
		}
		/**
		 * Lets add-ons (Pro) keep their own design keys.
		 *
		 * @param array $out     Clean values.
		 * @param array $in      Raw values.
		 * @param bool  $partial Page design (true) or the sitewide design (false).
		 */
		return (array) apply_filters( 'sppjm_design_clean', $out, $in, $partial );
	}

	/** Whether a page design sets anything at all. */
	public static function is_set( $design ) {
		if ( ! is_array( $design ) ) {
			return false;
		}
		foreach ( $design as $v ) {
			if ( is_array( $v ) ? ! empty( array_filter( $v ) ) : '' !== (string) $v ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Lay one or more page designs over the sitewide design.
	 * A layer that picks a color theme drops the colors of the layers under it.
	 *
	 * @param array ...$layers Page designs, lowest first.
	 * @return array
	 */
	public static function merge( ...$layers ) {
		$d      = self::get();
		$colors = array_keys( self::color_keys() );
		foreach ( $layers as $layer ) {
			if ( ! is_array( $layer ) ) {
				continue;
			}
			if ( ! empty( $layer['theme'] ) ) {
				foreach ( $colors as $c ) {
					$d[ $c ] = '';
				}
			}
			foreach ( $layer as $k => $v ) {
				if ( is_array( $v ) ) {
					$d[ $k ] = array_replace( isset( $d[ $k ] ) && is_array( $d[ $k ] ) ? $d[ $k ] : array(), array_filter( $v, 'strlen' ) );
				} elseif ( '' !== (string) $v ) {
					$d[ $k ] = $v;
				}
			}
		}
		return $d;
	}

	/* ------------------------------------------------------------------ */
	/* Colors                                                             */
	/* ------------------------------------------------------------------ */

	/**
	 * Read a color typed as #hex, hex, rgb(r, g, b) or "r, g, b".
	 *
	 * @return string #rrggbb, "transparent" or "".
	 */
	public static function color( $value, $allow_none = false ) {
		$value = strtolower( trim( (string) $value ) );
		if ( '' === $value ) {
			return '';
		}
		if ( in_array( $value, array( 'transparent', 'none' ), true ) ) {
			return $allow_none ? 'transparent' : '';
		}
		if ( preg_match( '/^(?:rgba?\s*\()?\s*(\d{1,3})\s*[,\s]\s*(\d{1,3})\s*[,\s]\s*(\d{1,3})\s*(?:[,\/]\s*[\d.]+%?\s*)?\)?$/', $value, $m ) ) {
			$hex = '#';
			for ( $i = 1; $i <= 3; $i++ ) {
				$hex .= str_pad( dechex( min( 255, (int) $m[ $i ] ) ), 2, '0', STR_PAD_LEFT );
			}
			return $hex;
		}
		$h = ltrim( $value, '#' );
		if ( preg_match( '/^[0-9a-f]{3}$/', $h ) ) {
			$h = $h[0] . $h[0] . $h[1] . $h[1] . $h[2] . $h[2];
		}
		return preg_match( '/^[0-9a-f]{6}$/', $h ) ? '#' . $h : '';
	}

	private static function rgb( $hex ) {
		$h = ltrim( (string) $hex, '#' );
		if ( 6 !== strlen( $h ) ) {
			return array( 0, 0, 0 );
		}
		return array( hexdec( substr( $h, 0, 2 ) ), hexdec( substr( $h, 2, 2 ) ), hexdec( substr( $h, 4, 2 ) ) );
	}

	public static function mix( $a, $b, $t ) {
		$x   = self::rgb( $a );
		$y   = self::rgb( $b );
		$out = '#';
		for ( $i = 0; $i < 3; $i++ ) {
			$out .= str_pad( dechex( (int) round( $x[ $i ] + ( $y[ $i ] - $x[ $i ] ) * $t ) ), 2, '0', STR_PAD_LEFT );
		}
		return $out;
	}

	private static function lum( $hex ) {
		$sum = 0;
		foreach ( self::rgb( $hex ) as $i => $v ) {
			$v    = $v / 255;
			$v    = $v <= 0.03928 ? $v / 12.92 : pow( ( $v + 0.055 ) / 1.055, 2.4 );
			$sum += $v * array( 0.2126, 0.7152, 0.0722 )[ $i ];
		}
		return $sum;
	}

	public static function contrast( $a, $b ) {
		$l1 = self::lum( $a );
		$l2 = self::lum( $b );
		return ( max( $l1, $l2 ) + 0.05 ) / ( min( $l1, $l2 ) + 0.05 );
	}

	public static function best_on( $hex ) {
		return self::contrast( $hex, '#ffffff' ) >= self::contrast( $hex, '#111827' ) ? '#ffffff' : '#111827';
	}

	/* ------------------------------------------------------------------ */
	/* Output                                                             */
	/* ------------------------------------------------------------------ */

	/**
	 * The values a design ends up with: custom properties and feature classes.
	 *
	 * @param array $d A full design (see merge()).
	 * @return array { vars: array, classes: string[] }
	 */
	public static function compile( $d ) {
		$v       = array();
		$classes = array();
		$themes  = self::themes();

		$col = array(
			'bg'     => '',
			'fg'     => '',
			'title'  => '',
			'accent' => '',
			'link'   => '',
			'border' => '',
		);
		if ( ! empty( $d['theme'] ) && isset( $themes[ $d['theme'] ] ) ) {
			list( , $col['bg'], $col['fg'], $col['title'], $col['accent'], $col['link'], $col['border'] ) = $themes[ $d['theme'] ];
		}
		foreach ( array_keys( $col ) as $k ) {
			if ( ! empty( $d[ $k ] ) ) {
				$col[ $k ] = $d[ $k ];
			}
		}
		// A background picked without a text color gets a readable one.
		if ( ! empty( $d['bg'] ) && 'transparent' !== $d['bg'] && empty( $d['fg'] ) ) {
			$col['fg'] = self::best_on( $d['bg'] );
			if ( empty( $d['title'] ) ) {
				$col['title'] = $col['fg'];
			}
			if ( empty( $d['link'] ) && $col['link'] && self::contrast( $col['link'], $d['bg'] ) < 3 ) {
				$col['link'] = $col['fg'];
			}
		}
		if ( '' !== $col['bg'] && 'transparent' !== $col['bg'] ) {
			$v['--sppjm-bg'] = $col['bg'];
			$classes[]       = 'sppjm-has-bg';
		}
		if ( '' !== $col['border'] && 'transparent' !== $col['border'] ) {
			$v['--sppjm-border'] = $col['border'];
			$classes[]           = 'sppjm-has-border';
		}
		if ( '' !== $col['fg'] ) {
			$v['--sppjm-fg'] = $col['fg'];
			$classes[]       = 'sppjm-has-fg';
		}
		if ( '' !== $col['link'] ) {
			$v['--sppjm-link'] = $col['link'];
			$classes[]         = 'sppjm-has-link';
		}
		if ( '' !== $col['title'] ) {
			$v['--sppjm-title'] = $col['title'];
			$classes[]          = 'sppjm-has-title';
		}
		$accent = '' !== $col['accent'] ? $col['accent'] : ( '' !== $col['title'] ? $col['title'] : '' );
		if ( '' !== $accent ) {
			$v['--sppjm-accent']    = $accent;
			$v['--sppjm-accent-on'] = self::best_on( $accent );
		}

		$ts = isset( $d['title_style'] ) ? $d['title_style'] : 'theme';
		if ( $ts && 'theme' !== $ts ) {
			$classes[] = 'sppjm-ts-' . $ts;
		}
		$boxed = in_array( 'sppjm-has-bg', $classes, true ) || in_array( 'sppjm-has-border', $classes, true );
		if ( $boxed ) {
			$pads = array(
				's' => '10px 12px',
				'm' => '16px 18px',
				'l' => '22px 24px',
			);
			$v['--sppjm-pad'] = isset( $pads[ $d['pad'] ] ) ? $pads[ $d['pad'] ] : $pads['m'];
			$radius           = array(
				'none' => '0px',
				's'    => '4px',
				'm'    => '10px',
				'l'    => '18px',
			);
			$v['--sppjm-radius'] = isset( $radius[ $d['corners'] ] ) ? $radius[ $d['corners'] ] : $radius['m'];
		}
		$gaps = array(
			's' => '12px',
			'm' => '22px',
			'l' => '34px',
		);
		if ( isset( $d['gap'] ) && isset( $gaps[ $d['gap'] ] ) ) {
			$v['--sppjm-gap'] = $gaps[ $d['gap'] ];
			$classes[]        = 'sppjm-has-gap';
		}
		if ( $v || $classes ) {
			array_unshift( $classes, 'sppjm-look' );
		}

		/**
		 * Lets add-ons (Pro) add values: Fine-tune numbers, gradients, phone sizes...
		 *
		 * @param array $out { vars, classes, media } media = [ query => vars ].
		 * @param array $d   The design.
		 */
		$out = (array) apply_filters(
			'sppjm_design_compile',
			array(
				'vars'    => $v,
				'classes' => array_values( array_unique( $classes ) ),
				'media'   => array(),
				'css'     => '',
			),
			$d
		);
		if ( ( ! empty( $out['vars'] ) || ! empty( $out['classes'] ) || ! empty( $out['media'] ) ) && ! in_array( 'sppjm-look', (array) $out['classes'], true ) ) {
			array_unshift( $out['classes'], 'sppjm-look' );
		}
		return $out;
	}

	/**
	 * A scope for a design: the classes to put on each block, and the CSS that goes with them.
	 *
	 * @param array $d Full design.
	 * @return array { class: string, css: string } (both empty when the design changes nothing).
	 */
	public static function scope( $d ) {
		$c = self::compile( $d );
		if ( empty( $c['vars'] ) && empty( $c['classes'] ) && empty( $c['css'] ) ) {
			return array(
				'class' => '',
				'css'   => '',
			);
		}
		$id  = 'sppjm-d-' . substr( md5( wp_json_encode( $c ) ), 0, 8 );
		$sel = '.' . $id;
		$css = '';
		if ( $c['vars'] ) {
			$css .= $sel . '{' . self::decl( $c['vars'] ) . '}';
		}
		foreach ( (array) $c['media'] as $query => $vars ) {
			if ( $vars ) {
				$css .= '@media ' . $query . '{' . $sel . '{' . self::decl( $vars ) . '}}';
			}
		}
		if ( ! empty( $c['css'] ) ) {
			$css .= str_replace( '{{scope}}', $sel, (string) $c['css'] );
		}
		return array(
			'class' => trim( $id . ' ' . implode( ' ', $c['classes'] ) ),
			'css'   => $css,
			'id'    => $id,
		);
	}

	private static function decl( $vars ) {
		$out = '';
		foreach ( $vars as $p => $val ) {
			$val  = str_replace( array( '<', '>', '{', '}', ';' ), '', (string) $val );
			$out .= $p . ':' . $val . ';';
		}
		return $out;
	}

	/**
	 * The <style> for a scope, once per page view.
	 *
	 * @param array $scope From scope().
	 * @return string
	 */
	public static function style_tag( $scope ) {
		if ( empty( $scope['css'] ) || isset( self::$printed[ $scope['id'] ] ) ) {
			return '';
		}
		self::$printed[ $scope['id'] ] = 1;
		self::enqueue();
		return '<style id="' . esc_attr( $scope['id'] ) . '">' . wp_strip_all_tags( $scope['css'] ) . '</style>';
	}

	public static function register() {
		wp_register_style( 'sppjm-front', SPPJM_URL . 'assets/front.css', array(), SPPJM_VERSION );
	}

	/** Load front.css (also works when the sidebar prints after the head). */
	public static function enqueue() {
		if ( self::$enqueued ) {
			return;
		}
		self::$enqueued = true;
		if ( ! wp_style_is( 'sppjm-front', 'registered' ) ) {
			self::register();
		}
		wp_enqueue_style( 'sppjm-front' );
	}

	/**
	 * Put classes on the first tag of a piece of markup (the theme's before_widget or before_title).
	 */
	public static function add_class( $html, $class ) {
		$class = trim( (string) $class );
		if ( '' === $class ) {
			return $html;
		}
		if ( preg_match( '/^(\s*<[a-z0-9-]+)([^>]*)>/i', $html, $m ) ) {
			$attrs = $m[2];
			if ( preg_match( '/\sclass\s*=\s*(["\'])(.*?)\1/i', $attrs, $cm ) ) {
				$attrs = str_replace( $cm[0], ' class=' . $cm[1] . trim( $cm[2] . ' ' . $class ) . $cm[1], $attrs );
			} else {
				$attrs .= ' class="' . esc_attr( $class ) . '"';
			}
			return $m[1] . $attrs . '>' . substr( $html, strlen( $m[0] ) );
		}
		return $html;
	}

	/* ------------------------------------------------------------------ */
	/* Saving the sitewide design                                         */
	/* ------------------------------------------------------------------ */

	public static function save( $in ) {
		$clean = self::clean( array_replace( self::defaults(), is_array( $in ) ? $in : array() ), false );
		update_option( self::OPTION, $clean, true );
		self::flush();
		return $clean;
	}
}
