<?php
/**
 * Bloco Gutenberg da lista de rádios.
 *
 * O bloco é dinâmico: o editor guarda só os atributos e o PHP renderiza o
 * mesmo HTML do shortcode `[radio_browser_list]`, pelo mesmo renderer.
 *
 * @package Lkn\LKNWP_Radio_Browser\Tests
 */

namespace Lkn\LKNWP_Radio_Browser\Tests;

use WP_Block_Type_Registry;
use WP_UnitTestCase;

class GutenbergBlockTest extends WP_UnitTestCase {

	const BLOCK_NAME = 'lknwp-radio-browser/radio-list';

	public function set_up() {
		parent::set_up();
		delete_transient( 'lknwp_radio_tags' );
		add_filter( 'pre_http_request', array( $this, 'mock_http' ), 10, 3 );
	}

	public function tear_down() {
		remove_filter( 'pre_http_request', array( $this, 'mock_http' ), 10 );
		delete_transient( 'lknwp_radio_tags' );
		parent::tear_down();
	}

	public function mock_http( $preempt, $args, $url ) {
		$response = array( 'headers' => array(), 'cookies' => array(), 'filename' => null );
		if ( strpos( $url, '/json/stations/search' ) !== false ) {
			$response['body'] = wp_json_encode(
				array(
					array(
						'stationuuid'  => 'uuid-block-1',
						'name'         => 'Test FM Block',
						'url_resolved' => 'https://example.org/block.mp3',
						'url'          => 'https://example.org/block.mp3',
						'favicon'      => '',
						'tags'         => 'news',
						'country'      => 'Brazil',
						'countrycode'  => 'BR',
						'codec'        => 'MP3',
						'bitrate'      => 128,
						'votes'        => 1,
						'clickcount'   => 2,
					),
				)
			);
			$response['response'] = array( 'code' => 200, 'message' => 'OK' );
			return $response;
		}
		if ( strpos( $url, '/json/tags' ) !== false ) {
			$response['body'] = '[]';
			$response['response'] = array( 'code' => 200, 'message' => 'OK' );
			return $response;
		}
		return $preempt;
	}

	public function test_block_type_is_registered_as_dynamic() {
		$registered = WP_Block_Type_Registry::get_instance()->get_registered( self::BLOCK_NAME );

		$this->assertNotNull( $registered, 'O bloco deve estar registrado.' );
		$this->assertTrue( $registered->is_dynamic(), 'O bloco deve renderizar no servidor.' );
		$this->assertNotEmpty( $registered->attributes, 'O bloco deve expor atributos.' );
	}

	public function test_block_renders_the_radio_list_component() {
		$html = do_blocks( '<!-- wp:' . self::BLOCK_NAME . ' /-->' );

		$this->assertStringContainsString( 'lrt-radio-wrap', $html, 'O bloco deve renderizar o componente da lista.' );
		$this->assertStringContainsString( 'lrt-radio-station', $html, 'O bloco deve renderizar os cards das estações.' );
		$this->assertStringContainsString( 'Test FM Block', $html, 'O bloco deve trazer as estações renderizadas pelo servidor.' );
	}

	public function test_block_attributes_reach_the_frontend_markup() {
		$html = do_blocks(
			'<!-- wp:' . self::BLOCK_NAME . ' {"countrycode":"US","limit":5,"playerPage":"radio-player"} /-->'
		);

		$this->assertStringContainsString( 'value="US" selected', $html, 'O país do bloco deve chegar ao seletor.' );
		$this->assertStringContainsString(
			esc_attr( base64_encode( home_url( '/radio-player/' ) ) ),
			$html,
			'O player_page do bloco deve definir a base dos links do player.'
		);

		$hidden = do_blocks( '<!-- wp:' . self::BLOCK_NAME . ' {"hideAllFilters":true} /-->' );
		$this->assertStringNotContainsString( 'lrt-radio-form', $hidden, 'hideAllFilters deve esconder o formulário de filtros.' );
	}

	public function test_block_matches_shortcode_output_for_the_same_options() {
		$atts = 'layout="modern" countrycode="BR" limit="5" hide_all_filters="yes" player_page="radio-player"';

		$from_shortcode = do_shortcode( '[radio_browser_list ' . $atts . ']' );
		$from_block     = do_blocks(
			'<!-- wp:' . self::BLOCK_NAME . ' {"layout":"modern","countrycode":"BR","limit":5,"hideAllFilters":true,"playerPage":"radio-player"} /-->'
		);

		$this->assertSame( $this->normalize( $from_shortcode ), $this->normalize( $from_block ) );
	}

	public function test_block_assets_are_enqueued_on_the_frontend_for_a_post_with_the_block() {
		$post_id = self::factory()->post->create(
			array(
				'post_content' => '<!-- wp:' . self::BLOCK_NAME . ' {"layout":"modern","countrycode":"BR","limit":5} /-->',
			)
		);
		$this->go_to( get_permalink( $post_id ) );

		wp_dequeue_style( 'lknwp-radio-list' );
		wp_dequeue_script( 'lknwp-radio-list' );
		do_action( 'wp_enqueue_scripts' );

		$this->assertTrue( wp_style_is( 'lknwp-radio-list', 'enqueued' ), 'O CSS da lista deve ser enfileirado em páginas com o bloco.' );
		$this->assertTrue( wp_script_is( 'lknwp-radio-list', 'enqueued' ), 'O JS da lista deve ser enfileirado em páginas com o bloco.' );
	}

	public function test_block_does_not_enqueue_assets_on_pages_without_the_block() {
		$post_id = self::factory()->post->create( array( 'post_content' => 'Just text.' ) );
		$this->go_to( get_permalink( $post_id ) );

		wp_dequeue_style( 'lknwp-radio-list' );
		wp_dequeue_script( 'lknwp-radio-list' );
		do_action( 'wp_enqueue_scripts' );

		$this->assertFalse( wp_style_is( 'lknwp-radio-list', 'enqueued' ), 'Sem o bloco, o CSS da lista não deve entrar.' );
		$this->assertFalse( wp_script_is( 'lknwp-radio-list', 'enqueued' ), 'Sem o bloco, o JS da lista não deve entrar.' );
	}

	public function test_editor_script_depends_on_server_side_render() {
		$registered = WP_Block_Type_Registry::get_instance()->get_registered( self::BLOCK_NAME );
		$this->assertNotEmpty( $registered->editor_script_handles, 'O bloco deve registrar o script do editor.' );

		global $wp_scripts;
		$handle = $registered->editor_script_handles[0];
		$this->assertContains( 'wp-server-side-render', $wp_scripts->registered[ $handle ]->deps, 'O preview do editor deve usar ServerSideRender.' );
	}

	public function test_preview_assets_are_enqueued_for_the_editor_canvas() {
		if ( ! class_exists( '\Lkn\LKNWP_Radio_Browser\Includes\Lknwp_Radio_Browser_Blocks' ) ) {
			$this->fail( 'A classe do bloco deve existir.' );
		}

		$core    = new \Lkn\LKNWP_Radio_Browser\Includes\Lknwp_Radio_Browser();
		$public  = new \Lkn\LKNWP_Radio_Browser\PublicView\Lknwp_Radio_Browser_Public( 'lknwp-radio-browser', LKNWP_RADIO_BROWSER_VERSION );
		$blocks  = new \Lkn\LKNWP_Radio_Browser\Includes\Lknwp_Radio_Browser_Blocks( $core, $public );

		wp_dequeue_style( 'lknwp-radio-list' );
		wp_dequeue_script( 'lknwp-radio-list' );
		$blocks->enqueue_preview_assets( 'modern' );

		$this->assertTrue( wp_style_is( 'lknwp-radio-list', 'enqueued' ), 'O CSS da lista deve entrar no canvas do editor.' );
		$this->assertTrue( wp_script_is( 'lknwp-radio-list', 'enqueued' ), 'O JS da lista deve entrar no canvas do editor.' );
		$data = wp_scripts()->get_data( 'lknwp-radio-list', 'data' );
		$this->assertStringContainsString( 'lknwpRadioTextsList', (string) $data, 'O JS da lista precisa do localize no editor.' );
	}

	public function test_editor_loading_placeholder_and_preview_survive_attribute_changes() {
		$script = file_get_contents( dirname( __DIR__ ) . '/Includes/block/editor.js' );

		$this->assertStringContainsString( 'ServerSideRender', $script, 'O preview deve usar ServerSideRender.' );
		$this->assertStringContainsString( 'LoadingResponsePlaceholder', $script, 'O preview deve ter placeholder de carregamento.' );
		$this->assertStringContainsString( 'lknwp-radio-editor-loading', $script, 'O placeholder deve usar as classes de loading do bloco.' );
	}

	public function test_editor_loading_styles_cover_initial_and_update_states() {
		$css = file_get_contents( dirname( __DIR__ ) . '/Includes/block/editor.css' );

		$this->assertStringContainsString( '.lknwp-radio-editor-loading-box', $css, 'O estado inicial precisa de uma caixa de loading.' );
		$this->assertStringContainsString( '.lknwp-radio-editor-loading-veil', $css, 'A troca de configuração precisa de um véu de loading sobre o preview anterior.' );
	}

	public function test_editor_script_translations_point_to_the_plugin_languages() {
		$registered = WP_Block_Type_Registry::get_instance()->get_registered( self::BLOCK_NAME );
		if ( empty( $registered->editor_script_handles ) ) {
			$this->fail( 'O bloco deve registrar o script do editor.' );
		}
		$handle = $registered->editor_script_handles[0];

		$script = wp_scripts()->registered[ $handle ];
		$this->assertSame( 'lknwp-radio-browser', $script->textdomain, 'O script do editor deve usar o text domain do plugin.' );
		$this->assertStringContainsString( 'Languages', (string) $script->translations_path, 'As traduções devem apontar para a pasta Languages do plugin.' );
	}

	public function test_block_example_feeds_the_inserter_preview() {
		$registered = WP_Block_Type_Registry::get_instance()->get_registered( self::BLOCK_NAME );

		$this->assertNotEmpty(
			$registered->example,
			'O bloco precisa de "example" no block.json para o inseridor mostrar a pré-visualização.'
		);
		$this->assertIsArray( $registered->example['attributes'] ?? null, 'O exemplo deve declarar attributes.' );

		$attrs = wp_json_encode( $registered->example['attributes'] );
		$html  = do_blocks( '<!-- wp:' . self::BLOCK_NAME . ' ' . $attrs . ' /-->' );

		$this->assertStringContainsString( 'lrt-radio-wrap', $html, 'O exemplo deve renderizar o componente da lista.' );
		$this->assertStringContainsString( 'Test FM Block', $html, 'O exemplo deve trazer estações renderizadas.' );
	}

	/**
	 * Remove espaços entre tags para comparar só a estrutura.
	 *
	 * @param string $html
	 * @return string
	 */
	private function normalize( $html ) {
		return trim( preg_replace( '/>\s+</', '><', $html ) );
	}
}
