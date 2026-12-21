<?php
/**
 * Busca da estação pelo nome (URL amigável do player): a mesma rádio não deve
 * consultar a API de novo a cada visita.
 *
 * @package Lkn\LKNWP_Radio_Browser\Tests
 */

namespace Lkn\LKNWP_Radio_Browser\Tests;

use WP_UnitTestCase;

class StationLookupCacheTest extends WP_UnitTestCase {

	private $calls = 0;

	public function set_up() {
		parent::set_up();
		$this->calls = 0;
		add_filter( 'pre_http_request', array( $this, 'mock_http' ), 10, 3 );
	}

	public function tear_down() {
		remove_filter( 'pre_http_request', array( $this, 'mock_http' ), 10 );
		remove_all_filters( 'lknwp_radio_station_cache_ttl' );
		set_query_var( 'radio_name', '' );
		parent::tear_down();
	}

	public function mock_http( $preempt, $args, $url ) {
		if ( strpos( $url, '/json/stations/search' ) !== false ) {
			$this->calls++;
			$body = wp_json_encode(
				array(
					array(
						'stationuuid'  => 'uuid-br-1',
						'name'         => 'Rádio Antena 1',
						'url_resolved' => 'https://example.org/antena.mp3',
						'url'          => 'https://example.org/antena.mp3',
						'favicon'      => '',
						'tags'         => 'adult',
						'country'      => 'Brazil',
						'countrycode'  => 'BR',
						'codec'        => 'MP3',
						'bitrate'      => 128,
						'votes'        => 1,
						'clickcount'   => 2,
						'homepage'     => 'https://example.org',
					),
				)
			);
			return array( 'headers' => array(), 'body' => $body, 'response' => array( 'code' => 200, 'message' => 'OK' ), 'cookies' => array(), 'filename' => null );
		}
		return $preempt;
	}

	private function render_station() {
		set_query_var( 'radio_name', 'Rádio%20Antena%201' );
		return do_shortcode( '[radio_browser_player layout="modern"]' );
	}

	public function test_second_visit_to_the_same_station_does_not_hit_the_api() {
		$first = $this->render_station();
		$calls_after_first = $this->calls;
		$second = $this->render_station();

		$this->assertStringContainsString( 'Rádio Antena 1', $first );
		$this->assertSame( $calls_after_first, $this->calls, 'A segunda visita deve usar o cache da estação.' );
		$this->assertSame( $first, $second );
	}

	public function test_station_cache_ttl_can_be_filtered() {
		$ttl = null;
		add_filter(
			'lknwp_radio_station_cache_ttl',
			static function ( $value ) use ( &$ttl ) {
				$ttl = $value;
				return 60;
			}
		);

		$this->render_station();

		$this->assertSame( 12 * HOUR_IN_SECONDS, $ttl, 'O TTL padrão da estação deve ser 12 horas.' );
	}
}
