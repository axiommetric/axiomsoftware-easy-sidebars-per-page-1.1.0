<?php
/**
 * WooCommerce support (free).
 *
 * - The sidebar builder is on products out of the box.
 * - The Shop page's own sidebar shows on the shop. (WooCommerce shows the Shop page as a
 *   product archive, so a sidebar set on it would otherwise never appear.)
 * - Shop pages can use a different widget area: many themes have a separate "Shop" sidebar
 *   for WooCommerce pages. Auto-detect finds it; Settings can pick another one.
 *
 * @package SidebarsPerPage
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SPPJM_Woo {

	public static function init() {
		add_filter( 'sppjm_current_post_id', array( __CLASS__, 'shop_page' ), 5 );
		add_filter( 'sppjm_sidebar_mapping', array( __CLASS__, 'mapping' ), 5 );
		add_action( 'sppjm_builder_notes', array( __CLASS__, 'notes' ) );
	}

	public static function active() {
		return class_exists( 'WooCommerce' ) && function_exists( 'wc_get_page_id' );
	}

	/** The Shop page's ID, or 0. */
	public static function shop_id() {
		if ( ! self::active() ) {
			return 0;
		}
		$id = (int) wc_get_page_id( 'shop' );
		return $id > 0 ? $id : 0;
	}

	/** On the shop, use the Shop page's own sidebar. */
	public static function shop_page( $id ) {
		if ( $id || ! self::active() || ! function_exists( 'is_shop' ) || ! is_shop() ) {
			return $id;
		}
		if ( ! in_array( 'page', SPPJM_Settings::post_types(), true ) ) {
			return $id;
		}
		return self::shop_id();
	}

	/**
	 * Is this request (or, in the admin, the screen being edited) a WooCommerce page?
	 */
	public static function is_shop_context() {
		if ( ! self::active() ) {
			return false;
		}
		if ( is_admin() ) {
			if ( ! function_exists( 'get_current_screen' ) ) {
				return false;
			}
			$screen = get_current_screen();
			if ( ! $screen ) {
				return false;
			}
			if ( 'product' === $screen->post_type ) {
				return true;
			}
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read only: which post is open in the editor.
			$post = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
			return $post && $post === self::shop_id();
		}
		return did_action( 'wp' ) && function_exists( 'is_woocommerce' ) && is_woocommerce();
	}

	/** A widget area that looks like the theme's shop sidebar, or ''. */
	public static function detect_shop_area() {
		$skip = array( 'footer', 'header', 'top', 'bottom', 'below', 'above', 'mobile', 'off-canvas', 'offcanvas', 'menu' );
		foreach ( SPPJM_Sidebars::get_registered() as $id => $name ) {
			$hay = strtolower( $id . ' ' . $name );
			if ( false === strpos( $hay, 'shop' ) && false === strpos( $hay, 'woocommerce' ) && false === strpos( $hay, 'product' ) ) {
				continue;
			}
			foreach ( $skip as $w ) {
				if ( false !== strpos( $hay, $w ) ) {
					continue 2;
				}
			}
			return (string) $id;
		}
		return '';
	}

	/**
	 * The widget area WooCommerce pages use, from Settings: '' = same as other pages.
	 */
	public static function shop_area() {
		$set = SPPJM_Settings::get();
		$val = isset( $set['shop_area'] ) ? $set['shop_area'] : 'auto';
		if ( 'same' === $val ) {
			return '';
		}
		if ( 'auto' === $val ) {
			return self::detect_shop_area();
		}
		return isset( SPPJM_Sidebars::get_registered()[ $val ] ) ? $val : '';
	}

	/** On WooCommerce pages, the side the theme's main sidebar is on uses the shop widget area. */
	public static function mapping( $map ) {
		if ( ! self::is_shop_context() ) {
			return $map;
		}
		$area = self::shop_area();
		if ( '' === $area ) {
			return $map;
		}
		$side = 'widget' === $map['right']['status'] ? 'right' : ( 'widget' === $map['left']['status'] ? 'left' : '' );
		if ( '' === $side ) {
			return $map;
		}
		$other = 'right' === $side ? 'left' : 'right';
		if ( 'widget' === $map[ $other ]['status'] && $map[ $other ]['id'] === $area ) {
			return $map; // Already one of the sides.
		}
		$map[ $side ] = array(
			'status' => 'widget',
			'id'     => $area,
			'name'   => SPPJM_Sidebars::get_registered()[ $area ],
			'auto'   => $map[ $side ]['auto'],
		);
		return $map;
	}

	/** A note at the top of the builder on the Shop page. */
	public static function notes( $post ) {
		if ( ! self::active() || (int) $post->ID !== self::shop_id() ) {
			return;
		}
		echo '<div class="sppjm-notice is-info"><p><strong>' . esc_html__( 'This is your Shop page.', 'axiomsoftware-easy-sidebars-per-page' ) . '</strong> ' . esc_html__( 'The sidebar you build here shows on your shop.', 'axiomsoftware-easy-sidebars-per-page' );
		if ( ! SPPJM_Sidebars::has_pro() ) {
			echo ' ' . esc_html__( 'Sidebars for product categories and tags come with Pro.', 'axiomsoftware-easy-sidebars-per-page' );
		}
		echo '</p></div>';
	}
}
