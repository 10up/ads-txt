<?php
/**
 * Helper functions for Ads.txt.
 *
 * @package Ads_Txt_Manager
 */

namespace AdsTxt;

/**
 * Display the contents of /ads.txt when requested.
 *
 * @return void
 */
function display_ads_txt() {
	$request = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : false;

	$files = array(
		'/ads.txt'     => array( 'adstxt', ADS_TXT_MANAGER_POST_OPTION, 'ads_txt_content' ),
		'/app-ads.txt' => array( 'app-adstxt', APP_ADS_TXT_MANAGER_POST_OPTION, 'app_ads_txt_content' ),
	);

	foreach ( $files as $path => $file ) {
		if ( $path === $request || str_starts_with( $request, $path . '?' ) ) {
			list( $post_type, $option, $filter ) = $file;

			// Set custom header for ads-txt
			header( 'X-Ads-Txt-Generator: https://wordpress.org/plugins/ads-txt/' );

			$content = get_served_content( $post_type, $option, $filter );

			// Will fall through if there is no published file to serve, likely to a 404.
			if ( null === $content ) {
				return;
			}

			header( 'Content-Type: text/plain' );
			header( 'X-Content-Type-Options: nosniff' );

			// The file is served as plain text, so the content is output exactly as saved.
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain-text endpoint; HTML escaping would corrupt characters such as & in the file contents.
			echo $content;
			die();
		}
	}
}

/**
 * Get the content to serve for a file type.
 *
 * @param string $post_type Post type storing the file.
 * @param string $option    Option pointing at the stored post.
 * @param string $filter    Filter to apply to the stored content.
 * @return string|null The filtered content, or null when there is no published file to serve.
 */
function get_served_content( $post_type, $option, $filter ) {
	$post_id = get_option( $option );

	if ( empty( $post_id ) ) {
		return null;
	}

	$post = get_post( $post_id );

	// Only serve the plugin's own post, and only while it is published.
	if ( ! $post instanceof \WP_Post || $post_type !== $post->post_type || 'publish' !== $post->post_status ) {
		return null;
	}

	/**
	 * Filter the ads.txt content.
	 *
	 * @since 1.2.0
	 *
	 * @param string $adstxt The existing ads.txt content.
	 */
	/**
	 * Filter the app-ads.txt content.
	 *
	 * @since 1.3.0
	 *
	 * @param string $app_adstxt The existing app-ads.txt content.
	 */
	return (string) apply_filters( $filter, $post->post_content );
}
add_action( 'init', __NAMESPACE__ . '\display_ads_txt' );

/**
 * Add custom capabilities.
 *
 * @return void
 */
function add_capabilities() {
	$role = get_role( 'administrator' );

	// Bail early if the administrator role doesn't exist.
	if ( null === $role ) {
		return;
	}

	if ( ! $role->has_cap( ADS_TXT_MANAGE_CAPABILITY ) ) {
		$role->add_cap( ADS_TXT_MANAGE_CAPABILITY );
	}
}
add_action( 'admin_init', __NAMESPACE__ . '\add_capabilities' );
register_activation_hook( __FILE__, __NAMESPACE__ . '\add_capabilities' );

/**
 * Remove custom capabilities when deactivating the plugin.
 *
 * @return void
 */
function remove_capabilities() {
	$role = get_role( 'administrator' );

	// Bail early if the administrator role doesn't exist.
	if ( null === $role ) {
		return;
	}

	$role->remove_cap( ADS_TXT_MANAGE_CAPABILITY );
}
register_deactivation_hook( __FILE__, __NAMESPACE__ . '\remove_capabilities' );

/**
 * Add a query var to detect when ads.txt has been saved.
 *
 * @param array $qvars Array of query vars.
 *
 * @return array Array of query vars.
 */
function add_query_vars( $qvars ) {
	$qvars[] = 'ads_txt_saved';
	return $qvars;
}
add_filter( 'query_vars', __NAMESPACE__ . '\add_query_vars' );
