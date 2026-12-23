<?php
/**
 * Cache da listagem: a mesma consulta renderizada duas vezes deve usar o
 * transient e não voltar à API. Consulta diferente busca de novo.
 *
 * @package Lkn\LKNWP_Radio_Browser\Tests
 */

namespace Lkn\LKNWP_Radio_Browser\Tests;

use WP_UnitTestCase;

class ListCacheTest extends WP_UnitTestCase {

	private $calls = 0;

	public function set_up() {
		parent::set_up();
		$this->calls = 0;
		delete_transient( 'lknwp_radio_tags' );
		add_filter( 'pre_http_request', array( $this, 'mock_http' ), 10, 3 );
	}

	public function tear_down() {
		remove_filter( 'pre_http_request', array( $this, 'mock_http' ), 10 );
		remove_all_filters( 'lknwp_radio_list_cache_ttl' );
		delete_transient( 'lknwp_radio_tags' );
		parent::tear_down();
	}

	public function mock_http( $preempt, $args, $url ) {
		if ( strpos( $url, '/json/stations/search' ) !== false ) {
			$this->calls++;
			$body = wp_json_encode(
				array(
					array(
						'stationuuid' => 'uuid-' . $this->calls,
						'name'        => 'Test FM ' . $this->calls,
						'url_resolved' => 'https://example.org/stream-' . $this->calls . '.mp3',
						'url'         => 'https://example.org/stream-' . $this->calls . '.mp3',
						'favicon'     => '',
						'tags'        => 'news',
						'country'     => 'Brazil',
						'countrycode' => 'BR',
						'codec'       => 'MP3',
						'bitrate'     => 128,
						'votes'       => 1,
						'clickcount'  => 2,
					),
				)
			);
			return array( 'headers' => array(), 'body' => $body, 'response' => array( 'code' => 200, 'message' => 'OK' ), 'cookies' => array(), 'filename' => null );
		}
		if ( strpos( $url, '/json/tags' ) !== false ) {
			return array( 'headers' => array(), 'body' => '[]', 'response' => array( 'code' => 200, 'message' => 'OK' ), 'cookies' => array(), 'filename' => null );
		}
		return $preempt;
	}

	private function render_list( $country = 'BR' ) {
		return do_shortcode( '[radio_browser_list layout="modern" countrycode="' . $country . '" limit="5"]' );
	}

	public function test_same_query_is_fetched_once_from_the_api() {
		$first  = $this->render_list();
		$second = $this->render_list();

		$this->assertSame( 1, $this->calls, 'A segunda renderização da mesma lista deve vir do cache.' );
		$this->assertStringContainsString( 'Test FM 1', $second );
		$this->assertSame( $first, $second, 'O HTML cacheado deve ser idêntico ao da primeira renderização.' );
	}

	public function test_different_query_hits_the_api_again() {
		$this->render_list( 'BR' );
		$this->render_list( 'US' );

		$this->assertSame( 2, $this->calls, 'Consultas diferentes não compartilham cache.' );
	}

	public function test_cache_ttl_can_be_filtered() {
		$ttl = null;
		add_filter(
			'lknwp_radio_list_cache_ttl',
			static function ( $value ) use ( &$ttl ) {
				$ttl = $value;
				return 60;
			}
		);

		$this->render_list();

		$this->assertSame( 900, $ttl, 'O TTL padrão do cache deve ser 15 minutos (900s).' );
	}

	public function test_failed_response_is_not_cached() {
		remove_filter( 'pre_http_request', array( $this, 'mock_http' ), 10 );
		$fail = static function ( $preempt, $args, $url ) {
			if ( strpos( $url, '/json/stations/search' ) !== false ) {
				return new \WP_Error( 'http_request_failed', 'timeout' );
			}
			return array( 'headers' => array(), 'body' => '[]', 'response' => array( 'code' => 200, 'message' => 'OK' ), 'cookies' => array(), 'filename' => null );
		};
		add_filter( 'pre_http_request', $fail, 10, 3 );

		$this->render_list();

		remove_filter( 'pre_http_request', $fail, 10 );
		add_filter( 'pre_http_request', array( $this, 'mock_http' ), 10, 3 );
		$html = $this->render_list();

		$this->assertSame( 1, $this->calls, 'Falha da API não deve ficar presa no cache.' );
		$this->assertStringContainsString( 'Test FM 1', $html );
	}
}
