<?php

namespace cybot\cookiebot\tests\integration\addons;

use cybot\cookiebot\addons\controller\addons\embed_autocorrect\Embed_Autocorrect;
use cybot\cookiebot\lib\buffer\Buffer_Output;
use cybot\cookiebot\lib\Cookie_Consent;
use cybot\cookiebot\lib\Dependency_Container;
use cybot\cookiebot\lib\script_loader_tag\Script_Loader_Tag;
use cybot\cookiebot\lib\Settings_Service;
use WP_UnitTestCase;

class Test_Embed_Autocorrect extends WP_UnitTestCase {

	const CUSTOM_REGEX = '/<iframe[^>]* src=("|\').*example\.com.*<\/iframe>/mi';

	public function tear_down() {
		delete_option( Settings_Service::OPTION_NAME );
		parent::tear_down();
	}

	/**
	 * Saves the given regex like the settings form does and returns the
	 * regex textarea content and the Reset button state of the settings page.
	 * A null regex saves no regex key at all.
	 *
	 * @param string|null $regex
	 *
	 * @return array
	 * @throws \Exception
	 */
	private function render_regex_options( $regex ) {
		$addon_settings = array();
		if ( null !== $regex ) {
			$addon_settings['regex'] = $regex;
		}
		update_option(
			Settings_Service::OPTION_NAME,
			array( Embed_Autocorrect::OPTION_NAME => $addon_settings )
		);

		$container = new Dependency_Container();
		$addon     = Embed_Autocorrect::get_instance(
			new Settings_Service( $container ),
			new Script_Loader_Tag(),
			new Cookie_Consent(),
			new Buffer_Output()
		);
		$html      = $addon->get_extra_addon_options_html();

		preg_match( '#<textarea[^>]*>(.*?)</textarea>#s', $html, $textarea );
		preg_match( '#<button\s+id="btn_default_embed_regex"\s+class="([^"]*)"#s', $html, $reset_button );

		return array(
			'textarea'        => $textarea[1],
			'reset_is_hidden' => false !== strpos( $reset_button[1], 'hidden' ),
		);
	}

	/**
	 * @covers \cybot\cookiebot\addons\controller\addons\embed_autocorrect\Embed_Autocorrect::get_extra_addon_options_html
	 * @throws \Exception
	 */
	public function test_missing_regex_shows_default() {
		$view = $this->render_regex_options( null );

		$this->assertNotSame( '', $view['textarea'] );
		$this->assertTrue( $view['reset_is_hidden'] );
	}

	/**
	 * A regex saved as empty by an older version must not reach preg_match_all.
	 *
	 * @covers \cybot\cookiebot\addons\controller\addons\embed_autocorrect\Embed_Autocorrect::get_extra_addon_options_html
	 * @throws \Exception
	 */
	public function test_empty_regex_falls_back_to_default() {
		$default = $this->render_regex_options( null );
		$view    = $this->render_regex_options( '' );

		$this->assertSame( $default['textarea'], $view['textarea'] );
		$this->assertTrue( $view['reset_is_hidden'] );
	}

	/**
	 * @covers \cybot\cookiebot\addons\controller\addons\embed_autocorrect\Embed_Autocorrect::get_extra_addon_options_html
	 * @throws \Exception
	 */
	public function test_whitespace_only_regex_falls_back_to_default() {
		$default = $this->render_regex_options( null );
		$view    = $this->render_regex_options( " \n\t " );

		$this->assertSame( $default['textarea'], $view['textarea'] );
		$this->assertTrue( $view['reset_is_hidden'] );
	}

	/**
	 * @covers \cybot\cookiebot\addons\controller\addons\embed_autocorrect\Embed_Autocorrect::get_extra_addon_options_html
	 * @throws \Exception
	 */
	public function test_custom_regex_is_kept() {
		$view = $this->render_regex_options( self::CUSTOM_REGEX );

		$this->assertSame( esc_textarea( self::CUSTOM_REGEX ), $view['textarea'] );
		$this->assertFalse( $view['reset_is_hidden'] );
	}
}
