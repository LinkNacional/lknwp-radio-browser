<?php
/**
 * Cores configuráveis (CSS vars) e player fixo no rodapé.
 * Sem configuração, nada é impresso (site existente não muda).
 *
 * @package Lkn\LKNWP_Radio_Browser\Tests
 */

namespace Lkn\LKNWP_Radio_Browser\Tests;

use Lkn\LKNWP_Radio_Browser\Includes\Lknwp_Radio_Browser;
use WP_UnitTestCase;

class AppearanceFooterTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		remove_action( 'wp_footer', 'the_block_template_skip_link' );
		delete_option( 'lknwp_radio_settings' );
		delete_transient( 'lknwp_radio_station_' . md5( 'test fm' ) );
	}

	public function tear_down() {
		delete_option( 'lknwp_radio_settings' );
		delete_transient( 'lknwp_radio_station_' . md5( 'test fm' ) );
		remove_all_filters( 'pre_http_request' );
		parent::tear_down();
	}

	private function head_html() {
		ob_start();
		do_action( 'wp_head' );
		return ob_get_clean();
	}

	private function footer_html() {
		ob_start();
		do_action( 'wp_footer' );
		return ob_get_clean();
	}

	private function mock_station( $return_station = true ) {
		add_filter(
			'pre_http_request',
			function ( $preempt, $args, $url ) use ( $return_station ) {
				if ( strpos( $url, '/json/stations/search' ) === false ) {
					return $preempt;
				}
				$stations = array();
				if ( $return_station ) {
					$stations[] = array(
						'stationuuid'  => 'uuid-1',
						'name'         => 'Test FM',
						'url_resolved' => 'http://example.org/live.mp3',
						'url'          => 'http://example.org/live.mp3',
						'favicon'      => 'https://example.org/logo.png',
						'tags'         => 'news',
						'country'      => 'Brazil',
						'countrycode'  => 'BR',
						'codec'        => 'MP3',
						'bitrate'      => 128,
						'votes'        => 1,
						'clickcount'   => 2,
					);
				}
				return array(
					'headers'  => array(),
					'body'     => wp_json_encode( $stations ),
					'response' => array( 'code' => 200, 'message' => 'OK' ),
					'cookies'  => array(),
					'filename' => null,
				);
			},
			10,
			3
		);
	}

	public function test_nothing_is_printed_without_settings() {
		$this->assertStringNotContainsString( 'lknwp-radio-accent-css', $this->head_html() );
		$this->assertStringNotContainsString( 'lknwp-radio-footer', $this->footer_html() );
	}

	public function test_accent_color_emits_css_variables_for_player_list_and_footer() {
		update_option(
			'lknwp_radio_settings',
			array( 'accent' => '#00A86B', 'footer_enabled' => '0', 'footer_station' => '' )
		);

		$head = $this->head_html();

		$this->assertStringContainsString( 'id="lknwp-radio-accent-css"', $head );
		$this->assertStringContainsString( '--lkn-accent: #00A86B;', $head );
		$this->assertStringContainsString( '--purple: #00A86B;', $head );
		$this->assertStringContainsString( '.lrt-radio-wrap', $head );
		$this->assertStringContainsString( '.lrt-player-dock', $head );
		$this->assertStringContainsString( '.lknwp-radio-footer', $head );
	}

	public function test_invalid_accent_color_is_discarded() {
		$this->assertSame( '', Lknwp_Radio_Browser::sanitize_settings( array( 'accent' => 'javascript:alert(1)' ) )['accent'] );
		$this->assertSame( '', Lknwp_Radio_Browser::sanitize_settings( array( 'accent' => 'rgb(1,2,3)' ) )['accent'] );
		$this->assertSame( '#00A86B', Lknwp_Radio_Browser::sanitize_settings( array( 'accent' => '#00A86B' ) )['accent'] );

		$settings = Lknwp_Radio_Browser::sanitize_settings(
			array(
				'accent'         => 'nope',
				'footer_enabled' => '1',
				'footer_station' => '  <b>Test FM</b>  ',
			)
		);
		$this->assertSame( '', $settings['accent'] );
		$this->assertSame( '1', $settings['footer_enabled'] );
		$this->assertSame( 'Test FM', $settings['footer_station'] );

		$cleared = Lknwp_Radio_Browser::sanitize_settings( array( 'accent' => '#00A86B', 'accent_clear' => '1' ) );
		$this->assertSame( '', $cleared['accent'], '"Use default color" deve limpar a cor escolhida.' );
	}

	public function test_footer_player_renders_bar_with_station_and_proxy_data() {
		$this->mock_station( true );
		update_option(
			'lknwp_radio_settings',
			array( 'accent' => '', 'footer_enabled' => '1', 'footer_station' => 'Test FM' )
		);

		$html = $this->footer_html();

		$this->assertStringContainsString( 'id="lknwp-radio-footer"', $html );
		$this->assertStringContainsString( 'Test FM', $html );
		$this->assertStringContainsString( 'data-stream-url="http://example.org/live.mp3"', $html );
		$this->assertStringContainsString( 'id="lknwp-radio-footer-audio"', $html );
		$this->assertStringContainsString( 'id="lknwp-radio-footer-toggle"', $html );
	}

	public function test_footer_player_does_not_render_when_station_is_not_found() {
		$this->mock_station( false );
		update_option(
			'lknwp_radio_settings',
			array( 'accent' => '', 'footer_enabled' => '1', 'footer_station' => 'Test FM' )
		);

		$this->assertStringNotContainsString( 'id="lknwp-radio-footer"', $this->footer_html() );
	}

	public function test_footer_assets_are_enqueued_outside_shortcode_pages() {
		update_option(
			'lknwp_radio_settings',
			array( 'accent' => '#00A86B', 'footer_enabled' => '1', 'footer_station' => 'Test FM' )
		);

		do_action( 'wp_enqueue_scripts' );

		$this->assertTrue( wp_script_is( 'lknwp-radio-footer', 'enqueued' ), 'O JS da barra fixa precisa carregar em páginas sem shortcode.' );
		$this->assertTrue( wp_style_is( $this->get_public_style_handle(), 'enqueued' ), 'O CSS base precisa carregar junto da barra fixa.' );
	}

	private function get_public_style_handle() {
		return 'lknwp-radio-browser';
	}
}
