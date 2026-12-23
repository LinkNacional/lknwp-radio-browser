<?php
/**
 * Sinal de parada do proxy de áudio: pausar/sair da página marca o token e o
 * servidor encerra o cURL (libera o worker PHP). Retomar limpa a marca.
 *
 * @package Lkn\LKNWP_Radio_Browser\Tests
 */

namespace Lkn\LKNWP_Radio_Browser\Tests;

use WP_UnitTestCase;

class StreamStateTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		$die = static function () {
			return static function () {
				throw new \WPDieException( 'die' );
			};
		};
		add_filter( 'wp_die_ajax_handler', $die );
		add_filter( 'wp_die_handler', $die );
		add_filter( '__return_true', '__return_true' );
		add_filter( 'wp_doing_ajax', '__return_true' );
	}

	public function tear_down() {
		unset( $_GET['nonce'], $_GET['token'], $_GET['state'], $_REQUEST['nonce'], $_REQUEST['token'], $_REQUEST['state'] );
		remove_filter( 'wp_doing_ajax', '__return_true' );
		parent::tear_down();
	}

	private function call_state( $nonce, $token, $state ) {
		$_GET['nonce'] = $nonce;
		$_GET['token'] = $token;
		$_GET['state'] = $state;
		$_REQUEST      = $_GET;

		ob_start();
		try {
			do_action( 'wp_ajax_nopriv_lknwp_radio_stream_state' );
		} catch ( \WPDieException $e ) {
			// wp_send_json encerra via wp_die; esperado.
		}
		return ob_get_clean();
	}

	public function test_stop_sets_the_flag_and_start_clears_it() {
		$nonce = wp_create_nonce( 'lknwp_radio_stream' );
		$token = 'abc12345def67890';
		$key   = 'lknwp_radio_stop_' . md5( $token );

		$this->call_state( $nonce, $token, 'stop' );
		$this->assertNotFalse( get_transient( $key ), 'stop deve marcar o token.' );

		$this->call_state( $nonce, $token, 'start' );
		$this->assertFalse( get_transient( $key ), 'start deve limpar a marca do token.' );
	}

	public function test_invalid_nonce_is_rejected() {
		$token = 'abc12345def67890';
		$this->call_state( 'invalid-nonce', $token, 'stop' );

		$this->assertFalse( get_transient( 'lknwp_radio_stop_' . md5( $token ) ), 'Nonce inválido não marca token.' );
	}

	public function test_invalid_token_is_rejected() {
		$nonce = wp_create_nonce( 'lknwp_radio_stream' );
		$this->call_state( $nonce, 'bad token!', 'stop' );

		$this->assertFalse( get_transient( 'lknwp_radio_stop_' . md5( 'bad token!' ) ), 'Token fora do formato não marca nada.' );
	}
}
