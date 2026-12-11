<?php
/**
 * Tests for inherited theme styles.
 *
 * @package church-fse
 */

use ChurchFSE\Assets_Manager;
use ChurchFSE\Neve_Mods;

/**
 * Test inherited style output.
 */
class Test_Assets_Manager extends WP_UnitTestCase {
	/**
	 * Saved Neve font combinations and their inherited CSS.
	 *
	 * @return array<string, array{array<string, string>, string}>
	 */
	public function inherited_font_settings() {
		return array(
			'distinct fonts'      => array(
				array(
					'neve_body_font_family'     => 'Inter',
					'neve_headings_font_family' => 'Outfit',
				),
				':root{--neve-font-family-body:Inter;--neve-font-family-heading:Outfit;}',
			),
			'body only'           => array( array( 'neve_body_font_family' => 'Inter' ), ':root{--neve-font-family-body:Inter;--neve-font-family-heading:Inter;}' ),
			'default heading'     => array(
				array(
					'neve_body_font_family'     => 'Inter',
					'neve_headings_font_family' => 'default',
				),
				':root{--neve-font-family-body:Inter;--neve-font-family-heading:Inter;}',
			),
			'unsupported heading' => array(
				array(
					'neve_body_font_family'     => 'Inter',
					'neve_headings_font_family' => 'Roboto',
				),
				':root{--neve-font-family-body:Inter;--neve-font-family-heading:Inter;}',
			),
			'heading only'        => array( array( 'neve_headings_font_family' => 'Outfit' ), ':root{--neve-font-family-heading:Outfit;}' ),
			'unsupported body'    => array(
				array(
					'neve_body_font_family'     => 'Roboto',
					'neve_headings_font_family' => 'Outfit',
				),
				':root{--neve-font-family-heading:Outfit;}',
			),
			'unsupported fonts'   => array(
				array(
					'neve_body_font_family'     => 'Roboto',
					'neve_headings_font_family' => 'Roboto',
				),
				'',
			),
			'default fonts'       => array(
				array(
					'neve_body_font_family'     => 'default',
					'neve_headings_font_family' => 'default',
				),
				'',
			),
			'no saved settings'   => array( array(), '' ),
		);
	}

	/**
	 * Keep explicit font choices separate while preserving the body fallback.
	 *
	 * @dataProvider inherited_font_settings
	 * @param array<string, string> $mods Saved Neve settings.
	 * @param string                $expected Expected inherited CSS.
	 * @return void
	 */
	public function test_inherited_font_families( $mods, $expected ) {
		update_option( 'theme_mods_neve', $mods );
		Neve_Mods::$instance = null;

		$this->assertSame( $expected, Assets_Manager::get_inherited_style_values() );
	}

	/**
	 * Body and heading styles consume their corresponding inherited variables.
	 *
	 * @return void
	 */
	public function test_theme_styles_use_separate_font_variables() {
		WP_Theme_JSON_Resolver::clean_cached_data();
		$theme = WP_Theme_JSON_Resolver::get_theme_data()->get_raw_data();

		$this->assertStringStartsWith( 'var(--neve-font-family-body,', $theme['styles']['typography']['fontFamily'] );
		$this->assertStringStartsWith( 'var(--neve-font-family-heading,', $theme['styles']['elements']['heading']['typography']['fontFamily'] );
	}

	/**
	 * Every inherited font has matching faces backed by bundled font files.
	 *
	 * @return void
	 */
	public function test_inherited_fonts_have_bundled_font_faces() {
		WP_Theme_JSON_Resolver::clean_cached_data();
		$theme = WP_Theme_JSON_Resolver::get_theme_data()->get_raw_data();
		$fonts = array_column( $theme['settings']['typography']['fontFamilies']['theme'], null, 'name' );

		foreach ( Assets_Manager::AVAILABLE_THEME_FONTS as $family ) {
			$this->assertArrayHasKey( $family, $fonts );
			$this->assertNotEmpty( $fonts[ $family ]['fontFace'], $family );
			foreach ( $fonts[ $family ]['fontFace'] as $face ) {
				$this->assertSame( $family, $face['fontFamily'] );
				$this->assertNotEmpty( $face['src'], $family );
				foreach ( $face['src'] as $source ) {
					$this->assertStringStartsWith( 'file:./', $source );
					$this->assertFileExists( dirname( __DIR__ ) . '/' . substr( $source, strlen( 'file:./' ) ), $source );
				}
			}
		}
	}

	/**
	 * Restore the inherited-mod cache after each test.
	 *
	 * @return void
	 */
	public function tearDown() {
		Neve_Mods::$instance = null;
		delete_option( 'theme_mods_neve' );
		wp_dequeue_style( 'church-fse-test-style' );
		wp_deregister_style( 'church-fse-test-style' );

		parent::tearDown();
	}

	/**
	 * Inherited values should not add markup to an inline style block.
	 *
	 * @return void
	 */
	public function test_inherited_style_values_strip_markup() {
		update_option(
			'theme_mods_neve',
			array(
				'neve_typeface_general' => array(
					'fontWeight' => '<em>700</em>',
				),
			)
		);

		Neve_Mods::$instance = null;
		Assets_Manager::enqueue_style( 'church-fse-test-style', 'style' );

		$inline_styles = wp_styles()->get_data( 'church-fse-test-style', 'after' );
		$inline_style  = implode( "\n", $inline_styles );

		$this->assertStringContainsString( '--neve-font-weight-body:700;', $inline_style );
		$this->assertStringNotContainsString( '<em>', $inline_style );
		$this->assertStringNotContainsString( '</em>', $inline_style );
	}
}
