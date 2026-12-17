<?php
/**
 * A "Sidebar" column in the Pages, Posts and Products lists (and any post type with the
 * builder), so you can see at a glance which ones have their own sidebar.
 *
 * @package SidebarsPerPage
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SPPJM_Columns {

	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'hook' ) );
	}

	public static function hook() {
		foreach ( SPPJM_Settings::post_types() as $type ) {
			add_filter( 'manage_' . $type . '_posts_columns', array( __CLASS__, 'columns' ), 20 );
			add_action( 'manage_' . $type . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		}
		add_action( 'admin_head-edit.php', array( __CLASS__, 'css' ) );
	}

	public static function columns( $cols ) {
		$out = array();
		foreach ( $cols as $k => $v ) {
			if ( 'date' === $k ) {
				$out['sppjm_sidebar'] = __( 'Sidebar', 'axiomsoftware-easy-sidebars-per-page' );
			}
			$out[ $k ] = $v;
		}
		if ( ! isset( $out['sppjm_sidebar'] ) ) {
			$out['sppjm_sidebar'] = __( 'Sidebar', 'axiomsoftware-easy-sidebars-per-page' );
		}
		return $out;
	}

	/** Short text describing a post's sidebar. */
	public static function describe( $post_id ) {
		$data  = SPPJM_Sidebars::get_page_data( $post_id );
		$parts = array();
		foreach ( SPPJM_Sidebars::SIDES as $side ) {
			$n = count( $data[ $side ]['blocks'] );
			if ( 'hide' === $data[ $side ]['mode'] ) {
				/* translators: %s: Left or Right */
				$parts[] = sprintf( __( '%s: hidden', 'axiomsoftware-easy-sidebars-per-page' ), 'left' === $side ? __( 'Left', 'axiomsoftware-easy-sidebars-per-page' ) : __( 'Right', 'axiomsoftware-easy-sidebars-per-page' ) );
			} elseif ( $n ) {
				/* translators: 1: Left or Right, 2: number of blocks */
				$parts[] = sprintf( _n( '%1$s: %2$d block', '%1$s: %2$d blocks', $n, 'axiomsoftware-easy-sidebars-per-page' ), 'left' === $side ? __( 'Left', 'axiomsoftware-easy-sidebars-per-page' ) : __( 'Right', 'axiomsoftware-easy-sidebars-per-page' ), $n );
			}
		}
		if ( SPPJM_Style::is_set( $data['design'] ) ) {
			$parts[] = __( 'own look', 'axiomsoftware-easy-sidebars-per-page' );
		}
		$text = $parts ? implode( ' · ', $parts ) : '';

		/**
		 * Filters the Sidebar column text (Pro adds library sidebars and categories).
		 *
		 * @param string $text    Text ('' = theme's sidebar).
		 * @param int    $post_id Post ID.
		 */
		return (string) apply_filters( 'sppjm_column_text', $text, $post_id );
	}

	public static function column( $col, $post_id ) {
		if ( 'sppjm_sidebar' !== $col ) {
			return;
		}
		$text = self::describe( $post_id );
		echo '' === $text ? '<span class="sppjm-col-none" aria-label="' . esc_attr__( 'Theme\'s sidebar', 'axiomsoftware-easy-sidebars-per-page' ) . '">—</span>' : '<span class="sppjm-col">' . esc_html( $text ) . '</span>';
	}

	public static function css() {
		echo '<style>.column-sppjm_sidebar{width:150px}.sppjm-col{display:inline-block;font-size:12px;line-height:1.4;padding:2px 7px;border-radius:4px;background:#eef3ff;color:#03002e}.sppjm-col-none{color:#a7aaad}</style>';
	}
}
