<?php
/**
 * Card "Tocando agora": o layout precisa responder à largura do componente
 * (tema com coluna curta e canvas do Gutenberg ficam com ~340px mesmo no
 * desktop), não só à viewport. No editor o botão "Abrir player" não navega.
 *
 * @package Lkn\LKNWP_Radio_Browser\Tests
 */

namespace Lkn\LKNWP_Radio_Browser\Tests;

use WP_UnitTestCase;

class NowPlayingLayoutTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		// O handle é o mesmo no editor e no front; limpa o registro entre testes
		// para não herdar o inline script do preview.
		foreach ( array( 'lknwp-radio-list', 'lknwp-radio-player' ) as $handle ) {
			wp_dequeue_script( $handle );
			wp_deregister_script( $handle );
		}
	}

	private function list_css() {
		return file_get_contents( dirname( __DIR__ ) . '/Public/css/lknwp-radio-browser-list.css' );
	}

	private function preview_blocks() {
		$core   = new \Lkn\LKNWP_Radio_Browser\Includes\Lknwp_Radio_Browser();
		$public = new \Lkn\LKNWP_Radio_Browser\PublicView\Lknwp_Radio_Browser_Public( 'lknwp-radio-browser', LKNWP_RADIO_BROWSER_VERSION );

		return new \Lkn\LKNWP_Radio_Browser\Includes\Lknwp_Radio_Browser_Blocks( $core, $public );
	}

	public function test_now_playing_card_stacks_by_container_width() {
		$css = $this->list_css();

		$this->assertMatchesRegularExpression(
			'/\.lrt-now\s*\{[^}]*container-type:\s*inline-size/s',
			$css,
			'O card precisa decidir o layout pela largura do componente.'
		);
		$this->assertMatchesRegularExpression(
			'/@container[^{]*\{[^{}]*\.lrt-now__card\s*\{[^}]*flex-direction:\s*column/s',
			$css,
			'Em container estreito o card deve empilhar (corpo + ações) em vez de espremer.'
		);
	}

	public function test_editor_preview_disables_the_open_player_link() {
		wp_dequeue_script( 'lknwp-radio-list' );
		$this->preview_blocks()->enqueue_preview_assets( 'modern' );

		$after = wp_scripts()->get_data( 'lknwp-radio-list', 'after' );
		$this->assertNotEmpty( $after, 'O preview do editor precisa do bloqueio de navegação.' );

		$js = implode( "\n", (array) $after );
		$this->assertStringContainsString( '.lrt-now__open', $js, 'O botão "Abrir player" deve ser bloqueado no editor.' );
		$this->assertStringContainsString( 'preventDefault', $js, 'O clique não pode navegar no editor.' );
	}

	public function test_frontend_does_not_get_the_editor_link_block() {
		$post_id = self::factory()->post->create(
			array( 'post_content' => '<!-- wp:lknwp-radio-browser/radio-list /-->' )
		);
		$this->go_to( get_permalink( $post_id ) );

		do_action( 'wp_enqueue_scripts' );

		$after = wp_scripts()->get_data( 'lknwp-radio-list', 'after' );
		$this->assertEmpty( $after, 'No front-end o botão "Abrir player" continua funcionando.' );
	}
}
