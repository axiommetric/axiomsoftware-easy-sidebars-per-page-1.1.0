<?php
/**
 * The "Page Sidebar" block, for block themes and the Site Editor.
 *
 * @package SidebarsPerPage
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and renders the Page Sidebar block.
 */
class SPPJM_Block {

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Register the block from its block.json.
	 */
	public static function register() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}
		register_block_type(
			SPPJM_DIR . 'blocks/page-sidebar',
			array(
				'render_callback' => array( __CLASS__, 'render' ),
			)
		);
	}

	/**
	 * Front-end output: the current page's blocks for the chosen side.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public static function render( $attributes ) {
		$side = ( isset( $attributes['side'] ) && 'left' === $attributes['side'] ) ? 'left' : 'right';
		$html = SPPJM_Frontend::shortcode( array( 'side' => $side ) );

		if ( '' === $html ) {
			return '';
		}

		return '<div ' . get_block_wrapper_attributes( array( 'class' => 'sppjm-page-sidebar sppjm-page-sidebar-' . $side ) ) . '>' . $html . '</div>';
	}
}
