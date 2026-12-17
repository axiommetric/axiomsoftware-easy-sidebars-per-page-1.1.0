<?php
/**
 * Sidebar detection, mapping and per-page data helpers.
 *
 * @package SidebarsPerPage
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Helpers for working with the theme's registered sidebars.
 */
class SPPJM_Sidebars {

	const SIDES = array( 'left', 'right' );

	/**
	 * Allowed per-side display modes.
	 *
	 * @return string[]
	 */
	public static function modes() {
		return array( 'replace', 'before', 'after', 'hide' );
	}

	/**
	 * Allowed block types.
	 *
	 * @return string[]
	 */
	public static function block_types() {
		/**
		 * Filters the block types that can be saved. Add-ons register new types here
		 * and render them with the `sppjm_render_block` filter.
		 *
		 * @param string[] $types Block type keys.
		 */
		return array_values( array_unique( (array) apply_filters( 'sppjm_block_types', array( 'shortcode', 'html', 'menu' ) ) ) );
	}

	/**
	 * Whether the active theme is a block (full site editing) theme.
	 *
	 * @return bool
	 */
	public static function is_block_theme() {
		return function_exists( 'wp_is_block_theme' ) && wp_is_block_theme();
	}

	/**
	 * Widget areas the active theme registers, as id => name.
	 *
	 * @return array
	 */
	public static function get_registered() {
		global $wp_registered_sidebars;

		$out = array();
		if ( empty( $wp_registered_sidebars ) || ! is_array( $wp_registered_sidebars ) ) {
			return $out;
		}
		foreach ( $wp_registered_sidebars as $id => $sidebar ) {
			$out[ $id ] = ! empty( $sidebar['name'] ) ? $sidebar['name'] : $id;
		}
		return $out;
	}

	/**
	 * Guess which registered widget areas are the left and right sidebars.
	 *
	 * Themes don't declare a position for their sidebars, so this looks for
	 * "left" / "right" in the id or name, skips areas that are clearly not
	 * sidebars (footers, headers, etc.), and otherwise treats the first
	 * remaining area as the right sidebar, which is the most common layout.
	 *
	 * @return array { left: string, right: string }
	 */
	public static function detect() {
		// Themes whose sidebar names don't say which side they're on.
		$known      = array(
			'twentyfourteen' => array(
				'left'  => 'sidebar-1',
				'right' => 'sidebar-2',
			),
		);
		$registered = self::get_registered();
		$template   = get_template();
		if ( isset( $known[ $template ] ) ) {
			$guess = $known[ $template ];
			foreach ( $guess as $side => $id ) {
				if ( ! isset( $registered[ $id ] ) ) {
					$guess[ $side ] = '';
				}
			}
			return (array) apply_filters( 'sppjm_detected_sidebars', $guess );
		}

		$skip = array( 'footer', 'header', 'offcanvas', 'off-canvas', 'mobile', 'menu', 'topbar', 'top bar', 'top-bar', 'hero', 'banner', 'shop', 'woocommerce', 'product', 'below', 'above', 'after', 'before', 'bottom' );

		$left       = '';
		$right      = '';
		$candidates = array();

		foreach ( self::get_registered() as $id => $name ) {
			$hay = strtolower( $id . ' ' . $name );

			foreach ( $skip as $word ) {
				if ( false !== strpos( $hay, $word ) ) {
					continue 2;
				}
			}

			if ( '' === $left && false !== strpos( $hay, 'left' ) ) {
				$left = $id;
				continue;
			}
			if ( '' === $right && false !== strpos( $hay, 'right' ) ) {
				$right = $id;
				continue;
			}
			$candidates[] = $id;
		}

		if ( '' === $right && ! empty( $candidates ) ) {
			$right = array_shift( $candidates );
		}

		/**
		 * Filters which widget areas are guessed as the left and right sidebar.
		 *
		 * @param array $guess { left: string, right: string } widget area ids.
		 */
		return (array) apply_filters(
			'sppjm_detected_sidebars',
			array(
				'left'  => $left,
				'right' => $right,
			)
		);
	}

	/**
	 * How each side is resolved, after settings are applied.
	 *
	 * Each side is an array with:
	 * - status: "widget" (tied to a theme widget area), "manual" (shown only
	 *   where the shortcode or template tag is placed) or "inactive".
	 * - id:     the widget area id when status is "widget".
	 * - name:   the widget area name when status is "widget".
	 * - auto:   whether the side was auto-detected.
	 *
	 * @return array { left: array, right: array }
	 */
	public static function get_mapping() {
		$settings   = SPPJM_Settings::get();
		$registered = self::get_registered();
		$detected   = null;
		$map        = array();

		foreach ( self::SIDES as $side ) {
			$value = isset( $settings['map'][ $side ] ) ? $settings['map'][ $side ] : 'auto';
			$auto  = ( 'auto' === $value );

			if ( $auto ) {
				if ( null === $detected ) {
					$detected = self::detect();
				}
				$value = $detected[ $side ];

				// Block themes don't print classic widget areas (any listed are left over from the
				// previous theme), so the sidebar is placed with the Page Sidebar block instead.
				if ( self::is_block_theme() ) {
					$value = 'manual';
				}
			}

			if ( 'manual' === $value ) {
				$map[ $side ] = array(
					'status' => 'manual',
					'id'     => '',
					'name'   => '',
					'auto'   => false,
				);
			} elseif ( '' !== $value && 'none' !== $value && isset( $registered[ $value ] ) ) {
				$map[ $side ] = array(
					'status' => 'widget',
					'id'     => $value,
					'name'   => $registered[ $value ],
					'auto'   => $auto,
				);
			} else {
				$map[ $side ] = array(
					'status' => 'inactive',
					'id'     => '',
					'name'   => '',
					'auto'   => $auto,
				);
			}
		}

		// One widget area can't be both sides.
		if ( 'widget' === $map['left']['status'] && 'widget' === $map['right']['status'] && $map['left']['id'] === $map['right']['id'] ) {
			$map['left'] = array(
				'status' => 'inactive',
				'id'     => '',
				'name'   => '',
				'auto'   => $map['left']['auto'],
			);
		}

		return apply_filters( 'sppjm_sidebar_mapping', $map );
	}

	/**
	 * Saved sidebar data for a post, normalized.
	 *
	 * @param int $post_id Post ID.
	 * @return array
	 */
	public static function get_page_data( $post_id ) {
		$raw = get_post_meta( $post_id, SPPJM_META_KEY, true );
		return self::normalize( is_array( $raw ) ? $raw : array() );
	}

	/**
	 * Whether an add-on (Pro) is active. Upgrade prompts are hidden when it is.
	 *
	 * @return bool
	 */
	public static function has_pro() {
		return (bool) apply_filters( 'sppjm_has_pro', defined( 'SPPJM_PRO_VERSION' ) );
	}

	/**
	 * Normalize stored data into a predictable shape.
	 *
	 * @param array $raw Raw data.
	 * @return array
	 */
	public static function normalize( $raw ) {
		$out = array();

		foreach ( self::SIDES as $side ) {
			$s      = ( isset( $raw[ $side ] ) && is_array( $raw[ $side ] ) ) ? $raw[ $side ] : array();
			$mode   = ( isset( $s['mode'] ) && in_array( $s['mode'], self::modes(), true ) ) ? $s['mode'] : 'replace';
			$blocks = array();

			if ( ! empty( $s['blocks'] ) && is_array( $s['blocks'] ) ) {
				foreach ( $s['blocks'] as $b ) {
					if ( ! is_array( $b ) ) {
						continue;
					}
					// Unknown types are kept (an add-on may be switched off) and simply not shown.
					$type     = isset( $b['type'] ) ? sanitize_key( $b['type'] ) : '';
					$type     = '' === $type ? 'shortcode' : $type;
					$blocks[] = array(
						'uid'     => ! empty( $b['uid'] ) ? sanitize_key( $b['uid'] ) : self::new_uid(),
						'type'    => $type,
						'title'   => isset( $b['title'] ) ? (string) $b['title'] : '',
						'content' => isset( $b['content'] ) ? (string) $b['content'] : '',
						'menu'    => isset( $b['menu'] ) ? absint( $b['menu'] ) : 0,
						'extra'   => ( isset( $b['extra'] ) && is_array( $b['extra'] ) ) ? $b['extra'] : array(),
					);
				}
			}

			$out[ $side ] = array(
				'mode'   => $mode,
				'blocks' => $blocks,
			);
		}

		// This page's own design (empty values = use the sitewide design).
		$out['design'] = SPPJM_Style::clean( isset( $raw['design'] ) ? $raw['design'] : array(), true );
		if ( isset( $raw['design_layers'] ) && is_array( $raw['design_layers'] ) ) {
			$out['design_layers'] = $raw['design_layers'];
		}

		return $out;
	}

	/**
	 * Generate a unique block id.
	 *
	 * @return string
	 */
	public static function new_uid() {
		return 'b' . strtolower( wp_generate_password( 10, false, false ) );
	}
}
