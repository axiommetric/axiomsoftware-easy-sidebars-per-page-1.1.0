<?php
/**
 * Remove plugin data when the plugin is deleted.
 *
 * @package SidebarsPerPage
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'sppjm_settings' );
delete_post_meta_by_key( '_sppjm_sidebars' );
