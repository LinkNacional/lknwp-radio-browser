<?php

namespace Lkn\LKNWP_Radio_Browser\Includes;

use Lkn\LKNWP_Radio_Browser\PublicView\Lknwp_Radio_Browser_Public;

/**
 * Gutenberg block "Radio Browser Stations".
 *
 * Dynamic block: the editor stores only the attributes and the server renders
 * the same `.lrt-radio-wrap` container produced by the `[radio_browser_list]`
 * shortcode, through the same renderer.
 */
class Lknwp_Radio_Browser_Blocks {

	/**
	 * Plugin core (shortcode renderer).
	 *
	 * @var Lknwp_Radio_Browser
	 */
	private $core;

	/**
	 * Public assets enqueuer.
	 *
	 * @var Lknwp_Radio_Browser_Public
	 */
	private $public;

	public function __construct( Lknwp_Radio_Browser $core, Lknwp_Radio_Browser_Public $public ) {
		$this->core   = $core;
		$this->public = $public;
	}

	/**
	 * Register the block from its block.json metadata.
	 * Hook: init.
	 */
	public function register_blocks() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		$blocks = array(
			'lknwp-radio-browser/radio-list'   => array(
				'dir'    => 'Includes/block',
				'render' => array( $this, 'render_block' ),
			),
			'lknwp-radio-browser/radio-player' => array(
				'dir'    => 'Includes/block-player',
				'render' => array( $this, 'render_player_block' ),
			),
		);

		foreach ( $blocks as $name => $config ) {
			$metadata_dir = LKNWP_RADIO_BROWSER_PLUGIN_PATH . $config['dir'];

			if ( ! file_exists( $metadata_dir . '/block.json' ) ) {
				continue;
			}

			register_block_type(
				$metadata_dir,
				array( 'render_callback' => $config['render'] )
			);

			if ( function_exists( 'wp_set_script_translations' ) ) {
				wp_set_script_translations(
					generate_block_asset_handle( $name, 'editorScript' ),
					'lknwp-radio-browser',
					LKNWP_RADIO_BROWSER_PLUGIN_PATH . 'Languages'
				);
			}
		}
	}

	/**
	 * Render the player block through the shortcode renderer.
	 *
	 * The `station` attribute is only for the editor preview: on the front-end
	 * the player reads the station from the page URL (`radio_name` query var).
	 *
	 * @param array  $attributes Block attributes.
	 * @param string $content    Saved content (unused: dynamic block).
	 * @param mixed  $block      Block instance (unused).
	 * @return string
	 */
	public function render_player_block( $attributes, $content = '', $block = null ) {
		$attributes = is_array( $attributes ) ? $attributes : array();

		$layout = isset( $attributes['layout'] ) ? sanitize_key( (string) $attributes['layout'] ) : 'modern';
		$layout = in_array( $layout, array( 'modern', 'legacy' ), true ) ? $layout : 'modern';

		$station = isset( $attributes['station'] ) ? sanitize_text_field( (string) $attributes['station'] ) : '';
		$restore = false;
		$previous = get_query_var( 'radio_name' );
		if ( '' !== $station && ( '' === $previous || null === $previous ) ) {
			set_query_var( 'radio_name', $station );
			$restore = true;
		}

		$output = $this->core->radio_browser_player_shortcode( array( 'layout' => $layout ) );

		if ( $restore ) {
			set_query_var( 'radio_name', $previous );
		}

		return $output;
	}

	/**
	 * Render the block through the shortcode renderer.
	 *
	 * @param array  $attributes Block attributes.
	 * @param string $content    Saved content (unused: dynamic block).
	 * @param mixed  $block      Block instance (unused).
	 * @return string
	 */
	public function render_block( $attributes, $content = '', $block = null ) {
		$attributes = is_array( $attributes ) ? $attributes : array();

		$layout = isset( $attributes['layout'] ) ? sanitize_key( (string) $attributes['layout'] ) : 'modern';
		$layout = in_array( $layout, array( 'modern', 'legacy' ), true ) ? $layout : 'modern';

		$countrycode = isset( $attributes['countrycode'] ) ? strtoupper( sanitize_text_field( (string) $attributes['countrycode'] ) ) : '';
		if ( '' !== $countrycode && ! preg_match( '/^[A-Z]{2}$/', $countrycode ) ) {
			$countrycode = '';
		}

		$player_page = isset( $attributes['playerPage'] ) ? sanitize_title( (string) $attributes['playerPage'] ) : 'player';

		$sort = isset( $attributes['sort'] ) ? sanitize_key( (string) $attributes['sort'] ) : 'clickcount';
		if ( ! in_array( $sort, array( 'clickcount', 'name', 'random', 'bitrate' ), true ) ) {
			$sort = 'clickcount';
		}

		$genre = isset( $attributes['genre'] ) ? sanitize_text_field( (string) $attributes['genre'] ) : 'all';

		$atts = array(
			'layout'           => $layout,
			'countrycode'      => $countrycode,
			'limit'            => isset( $attributes['limit'] ) ? max( 1, absint( $attributes['limit'] ) ) : 20,
			'player_page'      => '' !== $player_page ? $player_page : 'player',
			'sort'             => $sort,
			'reverse'          => ! empty( $attributes['reverse'] ) ? '1' : '0',
			'genre'            => '' !== $genre ? $genre : 'all',
			'hide_search'      => ! empty( $attributes['hideSearch'] ) ? 'yes' : 'no',
			'hide_country'     => ! empty( $attributes['hideCountry'] ) ? 'yes' : 'no',
			'hide_genre'       => ! empty( $attributes['hideGenre'] ) ? 'yes' : 'no',
			'hide_sort'        => ! empty( $attributes['hideSort'] ) ? 'yes' : 'no',
			'hide_order'       => ! empty( $attributes['hideOrder'] ) ? 'yes' : 'no',
			'hide_all_filters' => ! empty( $attributes['hideAllFilters'] ) ? 'yes' : 'no',
		);

		return $this->core->radio_browser_list_shortcode( $atts );
	}

	/**
	 * Enqueue the public assets inside the block editor canvas.
	 *
	 * Hook: enqueue_block_assets. Core renders the iframed editor canvas with
	 * `should_load_block_editor_scripts_and_styles` forced to false, which is
	 * how this detects the canvas without loading on every admin screen.
	 */
	public function enqueue_editor_preview_assets() {
		if ( ! is_admin() ) {
			return;
		}
		if ( ! has_filter( 'should_load_block_editor_scripts_and_styles', '__return_false' ) ) {
			return;
		}
		$this->enqueue_preview_assets();
		$this->enqueue_player_preview_assets();
	}

	/**
	 * Enqueue the same CSS/JS used by the shortcode list.
	 *
	 * @param string $layout Block layout ("modern" or "legacy").
	 */
	public function enqueue_preview_assets( $layout = 'modern' ) {
		$this->public->enqueue_list_assets( $layout );
		$this->disable_editor_preview_navigation();
	}

	/**
	 * Editor preview only: the "Abrir player" link must not navigate.
	 *
	 * In the canvas a plain link would leave the editor (navigate the iframe to
	 * the player page). The click is cancelled in the capture phase so keyboard
	 * activation (Enter fires click) is covered too, while hover and visuals
	 * stay untouched. The front-end keeps the link working.
	 */
	private function disable_editor_preview_navigation() {
		$handle = 'lknwp-radio-list';

		if ( ! wp_script_is( $handle, 'enqueued' ) ) {
			return;
		}

		$script = "(function(){document.addEventListener('click',function(e){if(!e.target||!e.target.closest){return;}var link=e.target.closest('.lknwp-radio-block-editor .lrt-now__open');if(link){e.preventDefault();}},true);})();";

		wp_add_inline_script( $handle, $script, 'after' );
	}

	/**
	 * Enqueue the same CSS/JS used by the shortcode player.
	 *
	 * @param string $layout Block layout ("modern" or "legacy").
	 */
	public function enqueue_player_preview_assets( $layout = 'modern' ) {
		$this->public->enqueue_player_assets( $layout );
	}
}
