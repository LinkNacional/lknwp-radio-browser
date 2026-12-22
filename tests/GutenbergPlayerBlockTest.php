<?php
/**
 * Bloco Gutenberg do player de rádio.
 *
 * O plugin tem dois shortcodes: `[radio_browser_list]` e
 * `[radio_browser_player]`. O bloco `lknwp-radio-browser/radio-player` é o
 * segundo componente no Gutenberg: dinâmico, renderiza pelo mesmo
 * `radio_browser_player_shortcode()` e mantém o link amigável do player.
 *
 * @package Lkn\LKNWP_Radio_Browser\Tests
 */

namespace Lkn\LKNWP_Radio_Browser\Tests;

use WP_Block_Type_Registry;
use WP_UnitTestCase;

class GutenbergPlayerBlockTest extends WP_UnitTestCase {

	const BLOCK_NAME = 'lknwp-radio-browser/radio-player';

	public function set_up() {
		parent::set_up();
		add_filter( 'pre_http_request', array( $this, 'mock_http' ), 10, 3 );
	}

	public function tear_down() {
		remove_filter( 'pre_http_request', array( $this, 'mock_http' ), 10 );
		set_query_var( 'radio_name', '' );
		delete_option( 'lknwp_player_rewrite_rules' );
		parent::tear_down();
	}

	public function mock_http( $preempt, $args, $url ) {
		if ( strpos( $url, '/json/stations/search' ) !== false ) {
			$body = wp_json_encode(
				array(
					array(
						'stationuuid'  => 'uuid-player-1',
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
			return array(
				'headers'  => array(),
				'body'     => $body,
				'response' => array( 'code' => 200, 'message' => 'OK' ),
				'cookies'  => array(),
				'filename' => null,
			);
		}
		return $preempt;
	}

	private function render_block( $layout = 'modern' ) {
		set_query_var( 'radio_name', 'Rádio%20Antena%201' );

		return do_blocks(
			'<!-- wp:' . self::BLOCK_NAME . ' ' . wp_json_encode( array( 'layout' => $layout ) ) . ' /-->'
		);
	}

	public function test_player_block_type_is_registered_as_dynamic() {
		$registered = WP_Block_Type_Registry::get_instance()->get_registered( self::BLOCK_NAME );

		$this->assertNotNull( $registered, 'O bloco do player deve estar registrado.' );
		$this->assertTrue( $registered->is_dynamic(), 'O bloco do player deve renderizar no servidor.' );
	}

	public function test_player_block_renders_the_player_component() {
		$html = $this->render_block( 'modern' );

		$this->assertStringContainsString( 'lkp-player-wrapper', $html, 'O bloco deve renderizar o componente do player.' );
		$this->assertStringContainsString( 'lkp-v2', $html, 'Layout modern deve chegar ao markup.' );
		$this->assertStringContainsString( 'Rádio Antena 1', $html, 'O bloco deve trazer a estação resolvida pelo servidor.' );
	}

	public function test_player_block_layout_reaches_the_markup() {
		$legacy = $this->render_block( 'legacy' );

		$this->assertStringContainsString( 'lkp-player-wrapper', $legacy, 'O bloco deve renderizar o componente do player.' );
		$this->assertStringNotContainsString( 'lkp-v2', $legacy, 'layout legacy não deve usar o markup moderno.' );
	}

	public function test_player_block_matches_shortcode_output() {
		set_query_var( 'radio_name', 'Rádio%20Antena%201' );
		$from_shortcode = do_shortcode( '[radio_browser_player layout="modern"]' );
		$from_block     = do_blocks(
			'<!-- wp:' . self::BLOCK_NAME . ' {"layout":"modern"} /-->'
		);

		$this->assertSame( trim( $from_shortcode ), trim( $from_block ) );
	}

	public function test_player_block_assets_are_enqueued_on_the_frontend() {
		$post_id = self::factory()->post->create(
			array(
				'post_content' => '<!-- wp:' . self::BLOCK_NAME . ' {"layout":"modern"} /-->',
			)
		);
		$this->go_to( get_permalink( $post_id ) );

		wp_dequeue_style( 'lknwp-radio-player' );
		wp_dequeue_script( 'lknwp-radio-player' );
		do_action( 'wp_enqueue_scripts' );

		$this->assertTrue( wp_style_is( 'lknwp-radio-player', 'enqueued' ), 'O CSS do player deve ser enfileirado em páginas com o bloco.' );
		$this->assertTrue( wp_script_is( 'lknwp-radio-player', 'enqueued' ), 'O JS do player deve ser enfileirado em páginas com o bloco.' );
	}

	public function test_player_block_does_not_enqueue_player_assets_on_other_pages() {
		$post_id = self::factory()->post->create( array( 'post_content' => 'Just text.' ) );
		$this->go_to( get_permalink( $post_id ) );

		wp_dequeue_style( 'lknwp-radio-player' );
		wp_dequeue_script( 'lknwp-radio-player' );
		do_action( 'wp_enqueue_scripts' );

		$this->assertFalse( wp_style_is( 'lknwp-radio-player', 'enqueued' ), 'Sem o bloco, o CSS do player não deve entrar.' );
		$this->assertFalse( wp_script_is( 'lknwp-radio-player', 'enqueued' ), 'Sem o bloco, o JS do player não deve entrar.' );
	}

	public function test_player_block_example_feeds_the_inserter_preview() {
		$registered = WP_Block_Type_Registry::get_instance()->get_registered( self::BLOCK_NAME );

		$this->assertNotEmpty( $registered->example, 'O bloco do player precisa de "example" no block.json.' );
		$this->assertIsArray( $registered->example['attributes'] ?? null, 'O exemplo deve declarar attributes.' );
	}

	public function test_player_block_editor_script_uses_server_side_render_and_translations() {
		$registered = WP_Block_Type_Registry::get_instance()->get_registered( self::BLOCK_NAME );
		if ( empty( $registered->editor_script_handles ) ) {
			$this->fail( 'O bloco do player deve registrar o script do editor.' );
		}
		$handle = $registered->editor_script_handles[0];
		$script = wp_scripts()->registered[ $handle ];

		$this->assertContains( 'wp-server-side-render', $script->deps, 'O preview do editor deve usar ServerSideRender.' );
		$this->assertSame( 'lknwp-radio-browser', $script->textdomain, 'O script do editor deve usar o text domain do plugin.' );
		$this->assertStringContainsString( 'Languages', (string) $script->translations_path, 'As traduções devem apontar para a pasta Languages do plugin.' );
	}

	public function test_page_with_player_block_gets_the_friendly_player_rewrite_rule() {
		self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_name'    => 'radio-player-block',
				'post_content' => '<!-- wp:' . self::BLOCK_NAME . ' {"layout":"modern"} /-->',
			)
		);
		delete_option( 'lknwp_player_rewrite_rules' );

		$core = new \Lkn\LKNWP_Radio_Browser\Includes\Lknwp_Radio_Browser();
		$core->register_player_rewrite_rules();

		$rules = get_option( 'lknwp_player_rewrite_rules' );
		$this->assertIsArray( $rules );
		$regexes = wp_list_pluck( $rules, 'regex' );
		$this->assertContains( '^radio-player-block/([^/]+)/?$', $regexes, 'A página com o bloco do player deve receber a regra amigável.' );
	}
}
