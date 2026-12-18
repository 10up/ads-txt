<?php
/**
 * Post Type functionality for Ads.txt.
 *
 * @package Ads_Txt_Manager
 */

namespace Adstxt;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the `adstxt` custom post type.
 *
 * @return void
 */
function register() {
	$args = array(
		'public'           => false,
		'hierarchical'     => false,
		'rewrite'          => false,
		'query_var'        => false,
		'delete_with_user' => false,
		'supports'         => array( 'revisions' ),
		'map_meta_cap'     => true,
		'capabilities'     => array(
			'create_posts'           => ADS_TXT_MANAGE_CAPABILITY,
			'delete_others_posts'    => ADS_TXT_MANAGE_CAPABILITY,
			'delete_posts'           => ADS_TXT_MANAGE_CAPABILITY,
			'delete_private_posts'   => ADS_TXT_MANAGE_CAPABILITY,
			'delete_published_posts' => ADS_TXT_MANAGE_CAPABILITY,
			'edit_others_posts'      => ADS_TXT_MANAGE_CAPABILITY,
			'edit_posts'             => ADS_TXT_MANAGE_CAPABILITY,
			'edit_private_posts'     => ADS_TXT_MANAGE_CAPABILITY,
			'edit_published_posts'   => ADS_TXT_MANAGE_CAPABILITY,
			'publish_posts'          => ADS_TXT_MANAGE_CAPABILITY,
			'read'                   => 'read',
			'read_private_posts'     => ADS_TXT_MANAGE_CAPABILITY,
		),
	);

	register_post_type(
		'adstxt',
		array_merge(
			array(
				'labels' => array(
					'name'          => esc_html_x( 'Ads.txt', 'post type general name', 'ads-txt' ),
					'singular_name' => esc_html_x( 'Ads.txt', 'post type singular name', 'ads-txt' ),
				),
			),
			$args
		)
	);

	register_post_type(
		'app-adstxt',
		array_merge(
			array(
				'labels' => array(
					'name'          => esc_html_x( 'App-ads.txt', 'post type general name', 'ads-txt' ),
					'singular_name' => esc_html_x( 'App-ads.txt', 'post type singular name', 'ads-txt' ),
				),
			),
			$args
		)
	);
}

add_action( 'init', __NAMESPACE__ . '\register' );
