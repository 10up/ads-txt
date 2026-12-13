<?php
/**
 * Tests the plain-text output served at /ads.txt and /app-ads.txt.
 *
 * @package Ads_Txt_Manager
 */

namespace AdsTxt\Tests\Integration;

use WP_UnitTestCase;

/**
 * The served files are plain text, so their contents are served exactly as saved.
 */
class DisplayContentTest extends WP_UnitTestCase {

	/**
	 * The files served by the plugin.
	 *
	 * @return array[]
	 */
	public function data_file_types(): array {
		return array(
			'ads.txt'     => array( 'adstxt', 'adstxt_post', 'ads_txt_content' ),
			'app-ads.txt' => array( 'app-adstxt', 'app_adstxt_post', 'app_ads_txt_content' ),
		);
	}

	/**
	 * Create a published file post and point its option at it.
	 *
	 * @param string $post_type Post type.
	 * @param string $option    Option name.
	 * @return void
	 */
	private function set_up_file( string $post_type, string $option ): void {
		// Save as an administrator, like the real settings screen does, so the
		// content is stored exactly as entered instead of being encoded on save.
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		$post_id = self::factory()->post->create(
			array(
				'post_type'    => $post_type,
				'post_status'  => 'publish',
				'post_content' => "# Tom & Jerry <3\nCONTACT=ads&tracking@example.com",
			)
		);

		update_option( $option, $post_id );
	}

	/**
	 * Ampersands and angle brackets are not entity-encoded in the served content.
	 *
	 * @dataProvider data_file_types
	 *
	 * @param string $post_type Post type.
	 * @param string $option    Option name.
	 * @param string $filter    Content filter name.
	 * @return void
	 */
	public function test_served_content_is_not_html_escaped( string $post_type, string $option, string $filter ): void {
		$this->set_up_file( $post_type, $option );

		$content = \AdsTxt\get_served_content( $post_type, $option, $filter );

		$this->assertSame( "# Tom & Jerry <3\nCONTACT=ads&tracking@example.com", $content );
		$this->assertStringNotContainsString( '&amp;', $content );
	}

	/**
	 * Nothing is served for a file that is not published.
	 *
	 * @dataProvider data_file_types
	 *
	 * @param string $post_type Post type.
	 * @param string $option    Option name.
	 * @param string $filter    Content filter name.
	 * @return void
	 */
	public function test_served_content_is_null_for_unpublished_file( string $post_type, string $option, string $filter ): void {
		$post_id = self::factory()->post->create(
			array(
				'post_type'    => $post_type,
				'post_status'  => 'draft',
				'post_content' => '# Draft',
			)
		);

		update_option( $option, $post_id );

		$this->assertNull( \AdsTxt\get_served_content( $post_type, $option, $filter ) );
	}
}
