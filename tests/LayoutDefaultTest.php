<?php
/**
 * Default de layout: `layout` ausente continua legacy, mas o filtro
 * `lknwp_radio_default_layout` permite opt-in por modern sem tocar nos
 * shortcodes existentes. O atributo explícito sempre vence.
 *
 * @package Lkn\LKNWP_Radio_Browser\Tests
 */

namespace Lkn\LKNWP_Radio_Browser\Tests;

use WP_UnitTestCase;

class LayoutDefaultTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		$_GET['lrt_radio'] = 'https://example.org/stream.mp3';
		$_GET['lrt_name']  = 'Test FM';
	}

	public function tear_down() {
		unset( $_GET['lrt_radio'], $_GET['lrt_name'] );
		remove_all_filters( 'lknwp_radio_default_layout' );
		parent::tear_down();
	}

	private function render_player( $shortcode = '[radio_browser_player]' ) {
		return do_shortcode( $shortcode );
	}

	public function test_absent_layout_still_renders_legacy_by_default() {
		$html = $this->render_player();

		$this->assertStringContainsString( 'lkp-player-wrapper', $html, 'O player precisa renderizar.' );
		$this->assertStringNotContainsString( 'lkp-v2', $html, 'Sem filtro, layout ausente continua legacy.' );
	}

	public function test_filter_can_opt_in_to_modern_as_default() {
		add_filter( 'lknwp_radio_default_layout', static function () {
			return 'modern';
		} );

		$html = $this->render_player();

		$this->assertStringContainsString( 'lkp-v2', $html, 'Com o filtro em modern, layout ausente usa o moderno.' );
	}

	public function test_explicit_layout_attribute_wins_over_filter() {
		add_filter( 'lknwp_radio_default_layout', static function () {
			return 'modern';
		} );

		$html = $this->render_player( '[radio_browser_player layout="legacy"]' );

		$this->assertStringNotContainsString( 'lkp-v2', $html, 'layout="legacy" explícito vence o filtro.' );
	}

	public function test_invalid_filter_value_falls_back_to_legacy_without_notice() {
		add_filter( 'lknwp_radio_default_layout', static function () {
			return 'nonsense';
		} );

		wp_set_current_user( 0 );
		$html = $this->render_player();

		$this->assertStringNotContainsString( 'lkp-v2', $html, 'Valor inválido no filtro cai no legacy.' );
		$this->assertStringNotContainsString( 'lknwp-radio-layout-notice', $html, 'O filtro não gera aviso de layout inválido.' );
	}
}
