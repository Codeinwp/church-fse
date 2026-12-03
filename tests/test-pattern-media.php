<?php
/**
 * Tests for bundled pattern images.
 *
 * @package church-fse
 */

/**
 * Test portable media references in pattern content.
 */
class Test_Pattern_Media extends WP_UnitTestCase {

	/**
	 * Pattern files supplied by the theme.
	 *
	 * @return array<string, array{string}>
	 */
	public function pattern_files() {
		$patterns = array();
		foreach ( glob( dirname( __DIR__ ) . '/inc/patterns/*/*.php' ) as $file ) {
			$patterns[ basename( dirname( $file ) ) . '/' . basename( $file ) ] = array( $file );
		}
		return $patterns;
	}

	/**
	 * Bundled images have URLs without site-specific attachment references.
	 *
	 * @dataProvider pattern_files
	 * @param string $file Pattern file.
	 * @return void
	 */
	public function test_pattern_images_have_no_attachment_references( $file ) {
		$pattern = require $file;
		$blocks  = parse_blocks( $pattern['content'] );

		$this->assertSame( 0, preg_match( '/\bwp-image-\d+\b/', $pattern['content'] ) );
		$this->assertStringNotContainsString( 'class=""', $pattern['content'] );

		while ( $blocks ) {
			$block = array_pop( $blocks );
			if ( isset( $block['attrs']['style']['background']['backgroundImage'] ) ) {
				$this->assertArrayNotHasKey( 'id', $block['attrs']['style']['background']['backgroundImage'] );
			}
			if ( in_array( $block['blockName'], array( 'core/image', 'core/cover' ), true ) ) {
				$this->assertArrayNotHasKey( 'id', $block['attrs'] );
				if ( 'core/image' === $block['blockName'] || isset( $block['attrs']['url'] ) ) {
					$this->assertStringContainsString( '/assets/img/', $block['innerHTML'] );
				}
			}
			$blocks = array_merge( $blocks, $block['innerBlocks'] );
		}
	}
}
