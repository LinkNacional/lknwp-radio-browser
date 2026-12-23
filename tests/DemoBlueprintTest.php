<?php
/**
 * Demo pública no WordPress Playground: o blueprint precisa instalar o plugin
 * publicado, criar as duas páginas com os shortcodes e abrir a lista.
 *
 * @package Lkn\LKNWP_Radio_Browser\Tests
 */

namespace Lkn\LKNWP_Radio_Browser\Tests;

use WP_UnitTestCase;

class DemoBlueprintTest extends WP_UnitTestCase {

	private function blueprint_path() {
		return dirname( __DIR__ ) . '/blueprints/radio-demo.json';
	}

	private function blueprint() {
		$path = $this->blueprint_path();
		$this->assertFileExists( $path, 'blueprints/radio-demo.json deve existir.' );
		$data = json_decode( file_get_contents( $path ), true );
		$this->assertIsArray( $data, 'Blueprint deve ser um JSON válido.' );
		return $data;
	}

	public function test_blueprint_installs_published_plugin_and_opens_the_list() {
		$bp = $this->blueprint();
		$this->assertSame( '/radio-list/', $bp['landingPage'], 'Demo deve abrir a página da lista.' );
		$this->assertSame( '8.2', $bp['preferredVersions']['php'], 'Plugin exige PHP 8.2.' );

		$install = null;
		foreach ( $bp['steps'] as $step ) {
			if ( 'installPlugin' === $step['step'] ) {
				$install = $step;
			}
		}
		$this->assertNotNull( $install, 'Blueprint deve instalar o plugin.' );
		$this->assertSame( 'wordpress.org/plugins', $install['pluginData']['resource'], 'Demo pública deve usar o plugin do WordPress.org.' );
		$this->assertSame( 'lknwp-radio-browser', $install['pluginData']['slug'] );
		$this->assertTrue( $install['options']['activate'] );
	}

	public function test_blueprint_creates_player_and_list_pages_with_modern_shortcodes() {
		$bp = $this->blueprint();
		$code = '';
		foreach ( $bp['steps'] as $step ) {
			if ( 'runPHP' === $step['step'] ) {
				$code .= $step['code'];
			}
		}
		$this->assertStringContainsString( 'radio-list', $code, 'Blueprint deve criar a página da lista.' );
		$this->assertStringContainsString( 'radio-player', $code, 'Blueprint deve criar a página do player.' );
		$this->assertStringContainsString( '[radio_browser_list layout="modern"', $code );
		$this->assertStringContainsString( '[radio_browser_player layout="modern"', $code );
		$this->assertStringContainsString( 'flush_rewrite_rules', $code, 'Regras do player precisam ser gravadas após criar as páginas.' );
		$this->assertStringContainsString( '/%postname%/', $code, 'Permalinks precisam ser amigáveis para /radio-list/ abrir.' );
		$this->assertStringContainsString( "delete_option('lknwp_player_rewrite_rules')", $code, 'Cache de rewrite rules precisa cair depois de criar a página do player.' );
	}
}
