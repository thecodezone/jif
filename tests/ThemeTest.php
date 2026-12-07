<?php
/**
 * Theme test
 *
 * @package JifTheme
 */

namespace JifTheme\Tests;

use JifTheme\Theme;
use JifTheme\Helpers\Vite;
use Brain\Monkey\Functions;

/**
 * Theme test class
 */
class ThemeTest extends TestCase {
	/**
	 * Create a Vite helper mock for injecting into Theme.
	 *
	 * @return Vite
	 */
	private function make_vite_mock() {
		return \Mockery::mock( Vite::class );
	}

	/**
	 * Test that the constructor registers hooks and attempts migration.
	 */
	public function test_constructor_registers_hooks() {
		Functions\expect( 'get_stylesheet' )->andReturn( 'child-theme' );
		Functions\expect( 'get_template' )->andReturn( 'parent-theme' );
		$wp_theme = \Mockery::mock( 'WP_Theme' );
		$wp_theme->shouldReceive( 'get_stylesheet' )->andReturn( 'child-theme' );
		Functions\expect( 'wp_get_theme' )->andReturn( $wp_theme );

		Functions\expect( 'get_option' )
			->with( 'jif_theme_mods_migrated' )
			->andReturn( 1 );

		Functions\expect( 'add_action' )
			->once()
			->with( 'after_switch_theme', \Mockery::type( 'array' ) );
		Functions\expect( 'add_action' )
			->once()
			->with( 'wp_enqueue_scripts', \Mockery::type( 'array' ) );
		Functions\expect( 'add_action' )
			->once()
			->with( 'wp_head', \Mockery::type( 'array' ), 1 );
		Functions\expect( 'add_action' )
			->once()
			->with( 'enqueue_block_assets', \Mockery::type( 'array' ) );

		new Theme( $this->make_vite_mock() );
	}

	/**
	 * Test enqueue_styles method.
	 */
	public function test_enqueue_styles() {
		Functions\expect( 'get_stylesheet' )->andReturn( 'child-theme' );
		Functions\expect( 'get_template' )->andReturn( 'parent-theme' );
		$wp_theme = \Mockery::mock( 'WP_Theme' );
		$wp_theme->shouldReceive( 'get_stylesheet' )->andReturn( 'child-theme' );
		$wp_theme->shouldReceive( 'get' )->with( 'Version' )->andReturn( '1.0.0' );
		Functions\expect( 'wp_get_theme' )->andReturn( $wp_theme );

		Functions\expect( 'get_option' )
			->with( 'jif_theme_mods_migrated' )
			->andReturn( 1 );
		Functions\expect( 'add_action' )->andReturnNull();

		$vite = $this->make_vite_mock();
		$vite->shouldReceive( 'enqueue' )
			->once()
			->with( 'resources/js/app.js', \Mockery::type( 'array' ) );
		$vite->shouldReceive( 'inline_css' )
			->once()
			->with( 'resources/css/critical.css' )
			->andReturn( 'body{color:red}' );

		$theme = new Theme( $vite );

		Functions\expect( 'get_template_directory_uri' )->once()->andReturn( 'https://example.com/parent' );
		Functions\expect( 'get_stylesheet_directory_uri' )->once()->andReturn( 'https://example.com/child' );

		Functions\expect( 'wp_enqueue_style' )
			->once()
			->with( 'blocksy-style', 'https://example.com/parent/style.css' );

		Functions\expect( 'wp_enqueue_style' )
			->once()
			->with(
				'jif-theme-style',
				'https://example.com/child/style.css',
				array( 'blocksy-style' ),
				'1.0.0'
			);

		// The brand frame ring is pure CSS, so no asset URL is handed to the script.
		Functions\expect( 'wp_localize_script' )->never();

		$theme->enqueue_styles();
	}

	/**
	 * Test maybe_migrate_mods method.
	 */
	public function test_maybe_migrate_mods() {
		Functions\when( 'get_stylesheet' )->justReturn( 'child-theme' );
		Functions\when( 'get_template' )->justReturn( 'parent-theme' );
		Functions\expect( 'add_action' )->andReturnNull();

		$wp_theme = \Mockery::mock( 'WP_Theme' );
		$wp_theme->shouldReceive( 'get_stylesheet' )->andReturn( 'child-theme' );
		Functions\when( 'wp_get_theme' )->justReturn( $wp_theme );

		// Case: Not migrated, perform migration during instantiation.
		Functions\expect( 'get_option' )
			->once()
			->with( 'jif_theme_mods_migrated' )
			->andReturn( false );

		Functions\expect( 'get_option' )
			->once()
			->with( 'theme_mods_parent-theme' )
			->andReturn( array( 'color' => 'red' ) );

		Functions\expect( 'update_option' )
			->once()
			->with( 'theme_mods_child-theme', array( 'color' => 'red' ) );

		Functions\expect( 'update_option' )
			->once()
			->with( 'jif_theme_mods_migrated', 1 );

		new Theme( $this->make_vite_mock() );
	}

	/**
	 * Test maybe_migrate_mods does nothing when not a child theme.
	 */
	public function test_maybe_migrate_mods_no_child_theme() {
		Functions\when( 'get_stylesheet' )->justReturn( 'parent-theme' );
		Functions\when( 'get_template' )->justReturn( 'parent-theme' );
		Functions\expect( 'add_action' )->andReturnNull();

		$wp_theme = \Mockery::mock( 'WP_Theme' );
		$wp_theme->shouldReceive( 'get_stylesheet' )->andReturn( 'parent-theme' );
		Functions\when( 'wp_get_theme' )->justReturn( $wp_theme );

		Functions\expect( 'get_option' )
			->never()
			->with( 'jif_theme_mods_migrated' );

		Functions\expect( 'update_option' )
			->never()
			->with( 'jif_theme_mods_migrated', 1 );

		new Theme( $this->make_vite_mock() );
	}

	/**
	 * Test maybe_migrate_mods does nothing when current theme does not match stylesheet.
	 */
	public function test_maybe_migrate_mods_mismatched_theme() {
		Functions\when( 'get_stylesheet' )->justReturn( 'child-theme' );
		Functions\when( 'get_template' )->justReturn( 'parent-theme' );
		Functions\expect( 'add_action' )->andReturnNull();

		$wp_theme = \Mockery::mock( 'WP_Theme' );
		$wp_theme->shouldReceive( 'get_stylesheet' )->andReturn( 'other-theme' );
		Functions\when( 'wp_get_theme' )->justReturn( $wp_theme );

		Functions\expect( 'get_option' )
			->never()
			->with( 'jif_theme_mods_migrated' );

		new Theme( $this->make_vite_mock() );
	}

	/**
	 * Test maybe_migrate_mods does nothing if already migrated.
	 */
	public function test_maybe_migrate_mods_already_migrated() {
		Functions\when( 'get_stylesheet' )->justReturn( 'child-theme' );
		Functions\when( 'get_template' )->justReturn( 'parent-theme' );
		Functions\expect( 'add_action' )->andReturnNull();

		$wp_theme = \Mockery::mock( 'WP_Theme' );
		$wp_theme->shouldReceive( 'get_stylesheet' )->andReturn( 'child-theme' );
		Functions\when( 'wp_get_theme' )->justReturn( $wp_theme );

		Functions\expect( 'get_option' )
			->once()
			->with( 'jif_theme_mods_migrated' )
			->andReturn( 1 );

		Functions\expect( 'get_option' )
			->never()
			->with( 'theme_mods_parent-theme' );

		new Theme( $this->make_vite_mock() );
	}

	/**
	 * Test maybe_migrate_mods when parent mods do not exist.
	 * Even if parent mods do not exist, the flag should be set and child mods updated with false.
	 */
	public function test_maybe_migrate_mods_no_parent_mods() {
		Functions\when( 'get_stylesheet' )->justReturn( 'child-theme' );
		Functions\when( 'get_template' )->justReturn( 'parent-theme' );
		Functions\expect( 'add_action' )->andReturnNull();

		$wp_theme = \Mockery::mock( 'WP_Theme' );
		$wp_theme->shouldReceive( 'get_stylesheet' )->andReturn( 'child-theme' );
		Functions\when( 'wp_get_theme' )->justReturn( $wp_theme );

		Functions\expect( 'get_option' )
			->once()
			->with( 'jif_theme_mods_migrated' )
			->andReturn( false );

		Functions\expect( 'get_option' )
			->once()
			->with( 'theme_mods_parent-theme' )
			->andReturn( false );

		Functions\expect( 'update_option' )
			->once()
			->with( 'theme_mods_child-theme', false );

		Functions\expect( 'update_option' )
			->once()
			->with( 'jif_theme_mods_migrated', 1 );

		new Theme( $this->make_vite_mock() );
	}

	/**
	 * Build a Theme without running the constructor's hooks.
	 *
	 * @return Theme
	 */
	private function make_theme_without_hooks() {
		$reflection = new \ReflectionClass( Theme::class );
		return $reflection->newInstanceWithoutConstructor();
	}

	/**
	 * Test that a brand-frame block is wrapped in the ring markup.
	 */
	public function test_wrap_brand_frame_wraps_brand_frame_blocks() {
		$theme = $this->make_theme_without_hooks();
		$html  = '<div class="stk-block-image brand-frame"><img src="a.jpg"></div>';

		$result = $theme->wrap_brand_frame( $html, array( 'attrs' => array( 'className' => 'is-style-x brand-frame' ) ) );

		$this->assertStringStartsWith( '<div class="brand-frame-wrap">' . $html, $result );
		$this->assertStringContainsString( '<span class="brand-frame-wrap__frame" aria-hidden="true"><span class="brand-frame-wrap__spin">', $result );
		$this->assertSame( 10, substr_count( $result, 'brand-frame-wrap__piece' ) );
	}

	/**
	 * Test that other blocks pass through untouched.
	 */
	public function test_wrap_brand_frame_ignores_other_blocks() {
		$theme = $this->make_theme_without_hooks();
		$html  = '<p class="brand-frame-ish">Hello</p>';

		$this->assertSame( $html, $theme->wrap_brand_frame( $html, array( 'attrs' => array( 'className' => 'brand-frame-ish' ) ) ) );
		$this->assertSame( $html, $theme->wrap_brand_frame( $html, array( 'attrs' => array() ) ) );
	}
}
