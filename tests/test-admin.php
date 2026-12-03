<?php
/**
 * Tests for admin notices.
 *
 * @package church-fse
 */

use ChurchFSE\Admin;
use ChurchFSE\Assets_Manager;
use ChurchFSE\Constants;

/**
 * Test welcome notice assets.
 */
class Test_Admin extends WP_UnitTestCase {

	/**
	 * The notice declares its dependencies on both supported screens.
	 *
	 * @return void
	 */
	public function test_welcome_notice_declares_script_dependencies() {
		global $wp_scripts, $wp_styles, $current_screen;

		$saved_scripts = $wp_scripts;
		$saved_styles  = $wp_styles;
		$saved_screen  = $current_screen;
		$saved_user    = get_current_user_id();
		$admin         = new Admin();
		$handle        = Assets_Manager::ASSETS_SLUGS['welcome-notice'];

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		update_option( 'active_plugins', array() );
		delete_option( Constants::CACHE_KEYS['dismissed-welcome-notice'] );
		update_option( 'church_fse_install', time() );

		try {
			foreach ( array( 'dashboard', 'themes' ) as $screen ) {
				set_current_screen( $screen );
				$wp_scripts = new WP_Scripts();
				$wp_styles  = new WP_Styles();

				ob_start();
				$admin->render_welcome_notice();
				$notice = ob_get_clean();

				$this->assertStringContainsString( 'church-fse-install-wpfp', $notice );
				$this->assertTrue( wp_script_is( $handle, 'enqueued' ), $screen );
				$this->assertContains( 'updates', $wp_scripts->registered[ $handle ]->deps, $screen );
				$this->assertContains( 'jquery', $wp_scripts->registered[ $handle ]->deps, $screen );
				$this->assertTrue( $wp_scripts->all_deps( array( $handle ) ), $screen );
				$this->assertLessThan( array_search( $handle, $wp_scripts->to_do, true ), array_search( 'updates', $wp_scripts->to_do, true ), $screen );
				$this->assertLessThan( array_search( $handle, $wp_scripts->to_do, true ), array_search( 'jquery', $wp_scripts->to_do, true ), $screen );
			}
		} finally {
			$wp_scripts     = $saved_scripts;
			$wp_styles      = $saved_styles;
			$current_screen = $saved_screen;
			wp_set_current_user( $saved_user );
		}
	}
}
