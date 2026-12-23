<?php
/**
 * Política de stream: a URL não é mais reescrita de http para https.
 * Streams que só existem em HTTP continuam com a URL original; o proxy
 * same-origin cuida de tocar em páginas HTTPS.
 *
 * @package Lkn\LKNWP_Radio_Browser\Tests
 */

namespace Lkn\LKNWP_Radio_Browser\Tests;

use WP_UnitTestCase;

class StreamPolicyTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		$_GET['lrt_radio'] = 'http://example.org/stream.mp3';
		$_GET['lrt_name']  = 'Test FM';
	}

	public function tear_down() {
		unset( $_GET['lrt_radio'], $_GET['lrt_name'] );
		remove_all_filters( 'pre_http_request' );
		parent::tear_down();
	}

	public function test_http_stream_is_not_rewritten_to_https_in_modern_preview() {
		$html = do_shortcode( '[radio_browser_player layout="modern"]' );

		$this->assertStringContainsString( 'src="http://example.org/stream.mp3"', $html, 'A URL http do stream precisa ser preservada.' );
		$this->assertStringNotContainsString( 'src="https://example.org/stream.mp3"', $html, 'Nada de trocar http por https na força.' );
	}

	public function test_http_stream_is_not_rewritten_in_legacy_layout() {
		$html = do_shortcode( '[radio_browser_player layout="legacy"]' );

		$this->assertStringContainsString( 'src="http://example.org/stream.mp3"', $html );
		$this->assertStringNotContainsString( 'src="https://example.org/stream.mp3"', $html );
	}

	public function test_http_stream_is_preserved_when_station_is_loaded_by_name() {
		add_filter(
			'pre_http_request',
			static function ( $preempt, $args, $url ) {
				if ( strpos( $url, '/json/stations/search' ) !== false ) {
					$body = wp_json_encode(
						array(
							array(
								'stationuuid'  => 'uuid-br-1',
								'name'         => 'Rádio Antena 1',
								'url_resolved' => 'http://example.org/radio-http.mp3',
								'url'          => 'http://example.org/radio-http.mp3',
								'favicon'      => '',
								'tags'         => 'adult',
								'country'      => 'Brazil',
								'countrycode'  => 'BR',
								'codec'        => 'MP3',
								'homepage'     => 'https://example.org',
								'bitrate'      => 128,
								'votes'        => 1,
								'clickcount'   => 2,
							),
						)
					);
					return array( 'headers' => array(), 'body' => $body, 'response' => array( 'code' => 200, 'message' => 'OK' ), 'cookies' => array(), 'filename' => null );
				}
				return $preempt;
			},
			10,
			3
		);

		set_query_var( 'radio_name', 'Rádio%20Antena%201' );
		$html = do_shortcode( '[radio_browser_player layout="modern"]' );
		set_query_var( 'radio_name', '' );

		$this->assertStringContainsString( 'src="http://example.org/radio-http.mp3"', $html );
	}

	public function test_https_page_renders_the_same_origin_proxy_as_audio_src() {
		$_SERVER['HTTPS'] = 'on';

		$html = do_shortcode( '[radio_browser_player layout="modern"]' );

		unset( $_SERVER['HTTPS'] );

		$this->assertStringContainsString( 'action=lknwp_radio_stream', $html, 'Em página HTTPS o src do áudio já deve sair pelo proxy same-origin.' );
		$this->assertStringContainsString( 'data-stream-url="http://example.org/stream.mp3"', $html, 'A URL original fica preservada em data-stream-url.' );
	}
}
