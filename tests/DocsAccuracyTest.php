<?php
/**
 * Docs de plugin: o que a listagem do WordPress.org e a ajuda do admin
 * afirmam sobre serviços externos, banda e compatibilidade precisa bater
 * com o que o código faz.
 *
 * @package Lkn\LKNWP_Radio_Browser\Tests
 */

namespace Lkn\LKNWP_Radio_Browser\Tests;

use WP_UnitTestCase;

class DocsAccuracyTest extends WP_UnitTestCase {

	private function readme_txt() {
		return file_get_contents( dirname( __DIR__ ) . '/README.txt' );
	}

	private function readme_md() {
		return file_get_contents( dirname( __DIR__ ) . '/README.md' );
	}

	private function help_page() {
		return file_get_contents( dirname( __DIR__ ) . '/Includes/assets/templates/admin-help-page.php' );
	}

	private function external_section( $readme ) {
		$start = strpos( $readme, '== External Service Documentation ==' );
		$this->assertNotFalse( $start, 'README.txt deve ter a seção External Service Documentation.' );
		$rest = substr( $readme, $start );
		$end  = strpos( $rest, "\n== ", 10 );
		return $end === false ? $rest : substr( $rest, 0, $end );
	}

	public function test_readme_txt_tested_upto_covers_wp_72() {
		preg_match( '/^Tested up to:\s*([0-9.]+)/m', $this->readme_txt(), $m );
		$this->assertNotEmpty( $m, 'README.txt deve declarar Tested up to.' );
		$this->assertTrue( version_compare( $m[1], '7.2', '>=' ), "Tested up to está em {$m[1]}; o WordPress atual é 7.2." );
	}

	public function test_readme_md_tested_upto_covers_wp_72() {
		preg_match( '/\*\*Tested up to:\*\*\s*([0-9.]+)/', $this->readme_md(), $m );
		$this->assertNotEmpty( $m, 'README.md deve declarar Tested up to.' );
		$this->assertTrue( version_compare( $m[1], '7.2', '>=' ), "Tested up to no README.md está em {$m[1]}." );
	}

	public function test_external_service_section_discloses_proxy_and_third_parties() {
		$section = $this->external_section( $this->readme_txt() );

		$this->assertStringNotContainsString(
			'Audio streams are played directly from the radio station servers via the URLs provided by the API.',
			$section,
			'A seção não pode afirmar que todo stream toca direto: stream HTTP em página HTTPS sai pelo proxy do site.'
		);
		foreach ( array( 'proxy', 'bandwidth', 'Radio-Browser.info', 'iTunes', 'corsproxy.io', 'allorigins' ) as $term ) {
			$this->assertStringContainsStringIgnoringCase( $term, $section, "External Service Documentation deve citar {$term}." );
		}
	}

	public function test_readme_txt_faq_explains_proxy_bandwidth() {
		$readme = $this->readme_txt();
		$start  = strpos( $readme, '= Are there any bandwidth costs for streaming? =' );
		$this->assertNotFalse( $start, 'README.txt deve manter a pergunta de banda.' );
		$faq = substr( $readme, $start, 900 );

		$this->assertStringContainsStringIgnoringCase( 'server', $faq );
		$this->assertStringContainsStringIgnoringCase( 'proxy', $faq );
		$this->assertStringContainsStringIgnoringCase( 'worker', $faq );
	}

	public function test_readme_txt_requirements_mention_curl() {
		$readme = $this->readme_txt();
		$start  = strpos( $readme, '== Minimum Requirements ==' );
		$this->assertNotFalse( $start );
		$req = substr( $readme, $start, 600 );

		$this->assertStringContainsStringIgnoringCase( 'cURL', $req, 'cURL é requisito do proxy e precisa estar nas Minimum Requirements.' );
	}

	public function test_readme_md_has_external_service_documentation() {
		$md = $this->readme_md();
		$this->assertStringContainsStringIgnoringCase( 'External Service', $md, 'README.md deve documentar os serviços externos como o README.txt.' );
		foreach ( array( 'proxy', 'iTunes', 'corsproxy.io', 'allorigins' ) as $term ) {
			$this->assertStringContainsStringIgnoringCase( $term, $md, "README.md deve citar {$term}." );
		}
	}

	public function test_docs_point_owners_to_register_their_station() {
		$readme = $this->readme_txt();
		$this->assertStringContainsString( 'radio-browser.info/add', $readme, 'README.txt deve dizer onde cadastrar a própria emissora.' );

		$help = $this->help_page();
		$this->assertStringContainsString( 'radio-browser.info/add', $help, 'Ajuda do admin deve explicar como cadastrar a própria emissora.' );
	}

	public function test_admin_help_faq_explains_stream_bandwidth() {
		$help = $this->help_page();

		$this->assertStringContainsStringIgnoringCase( 'bandwidth', $help, 'A FAQ do admin deve avisar que o proxy usa a banda do servidor.' );
		$this->assertStringContainsStringIgnoringCase( 'third-party', $help, 'A FAQ do admin deve explicar os serviços de terceiros (Radio-Browser.info, iTunes).' );
	}
}
