<?php

namespace cybot\cookiebot\tests\integration\addons;

use cybot\cookiebot\addons\controller\addons\official_facebook_pixel\Official_Facebook_Pixel;
use cybot\cookiebot\lib\buffer\Buffer_Output;
use cybot\cookiebot\lib\Cookie_Consent;
use cybot\cookiebot\lib\script_loader_tag\Script_Loader_Tag;
use cybot\cookiebot\lib\Settings_Service;
use PHPUnit\Framework\ExpectationFailedException;
use SebastianBergmann\RecursionContext\InvalidArgumentException;
use WP_UnitTestCase;

class Test_Official_Facebook_Pixel extends WP_UnitTestCase {

	/**
	 * @covers \cybot\cookiebot\addons\controller\addons\official_facebook_pixel\Official_Facebook_Pixel
	 * @throws ExpectationFailedException
	 * @throws InvalidArgumentException
	 * @throws \Exception
	 */
	public function test_official_facebook_pixel_pageview() {
		$content = Official_Facebook_Pixel::get_svn_file_content( 'core/class-facebookpixel.php' );
		$snippet = <<<'TEXT'
<!-- Meta Pixel Code -->
<script type='text/javascript'>
!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;
n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;
t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,
document,'script','https://connect.facebook.net/en_US/fbevents.js');
</script>
<!-- End Meta Pixel Code -->
TEXT;

		$this->assertNotFalse( strpos( $content, $snippet ) );
	}

	/**
	 * The addon holds the server side events with this filter.
	 *
	 * @covers \cybot\cookiebot\addons\controller\addons\official_facebook_pixel\Official_Facebook_Pixel
	 * @throws ExpectationFailedException
	 * @throws InvalidArgumentException
	 * @throws \Exception
	 */
	public function test_official_facebook_pixel_signals_held_filter() {
		$content = Official_Facebook_Pixel::get_svn_file_content( 'core/class-facebooksignalstate.php' );

		$this->assert_upstream_code_matches( "/apply_filters\(\s*'facebook_signals_held',/", $content );
		$this->assert_upstream_code_matches( '/return\s+self::is_held\(\)\s*&&/', $content );
	}

	/**
	 * Server side events are queued instead of sent while the signals are held.
	 *
	 * @covers \cybot\cookiebot\addons\controller\addons\official_facebook_pixel\Official_Facebook_Pixel
	 * @throws ExpectationFailedException
	 * @throws InvalidArgumentException
	 * @throws \Exception
	 */
	public function test_official_facebook_pixel_server_events_respect_signals_hold() {
		$content = Official_Facebook_Pixel::get_svn_file_content( 'core/class-facebooktrackingfacade.php' );

		$this->assert_upstream_code_matches(
			'/if\s*\(\s*FacebookSignalState::should_suppress_frontend_send\(\)\s*\)\s*\{\s*foreach\s*\([^)]*\)\s*\{\s*FacebookSignalState::queue_event\(/',
			$content
		);
	}

	/**
	 * The integrations send their events through this method, which hands them to the server side events above.
	 *
	 * @covers \cybot\cookiebot\addons\controller\addons\official_facebook_pixel\Official_Facebook_Pixel
	 * @throws ExpectationFailedException
	 * @throws InvalidArgumentException
	 * @throws \Exception
	 */
	public function test_official_facebook_pixel_trackable_integration_base() {
		$content = Official_Facebook_Pixel::get_svn_file_content( 'integration/class-trackableintegrationbase.php' );

		$this->assert_upstream_code_matches( '/protected\s+function\s+deliver\(/', $content );
		$this->assert_upstream_code_matches( '/\$this->signals->track_server_event\(/', $content );
	}

	/**
	 * @return array
	 */
	public static function integration_provider() {
		return array(
			'contact_form_7'         => array( 'class-facebookwordpresscontactform7.php', 'FacebookWordpressContactForm7' ),
			'easy_digital_downloads' => array( 'class-facebookwordpresseasydigitaldownloads.php', 'FacebookWordpressEasyDigitalDownloads' ),
			'formidable_form'        => array( 'class-facebookwordpressformidableform.php', 'FacebookWordpressFormidableForm' ),
			'mailchimp_for_wp'       => array( 'class-facebookwordpressmailchimpforwp.php', 'FacebookWordpressMailchimpForWp' ),
			'ninja_forms'            => array( 'class-facebookwordpressninjaforms.php', 'FacebookWordpressNinjaForms' ),
			'woocommerce'            => array( 'class-facebookwordpresswoocommerce.php', 'FacebookWordpressWooCommerce' ),
			'wp_forms'               => array( 'class-facebookwordpresswpforms.php', 'FacebookWordpressWPForms' ),
		);
	}

	/**
	 * Each integration extends the trackable base and sends its events through deliver().
	 *
	 * @dataProvider integration_provider
	 * @covers \cybot\cookiebot\addons\controller\addons\official_facebook_pixel\Official_Facebook_Pixel
	 *
	 * @param string $file       Integration file name in the upstream integration folder.
	 * @param string $class_name Integration class name.
	 *
	 * @throws ExpectationFailedException
	 * @throws InvalidArgumentException
	 * @throws \Exception
	 */
	public function test_official_facebook_pixel_integration( $file, $class_name ) {
		$content = Official_Facebook_Pixel::get_svn_file_content( 'integration/' . $file );

		$this->assert_upstream_code_matches(
			'/class\s+' . $class_name . '\s+extends\s+Trackable(LeadForm)?IntegrationBase\b/',
			$content
		);
		$this->assert_upstream_code_matches( '/\$this->deliver\(/', $content );
	}

	/**
	 * @covers \cybot\cookiebot\addons\controller\addons\official_facebook_pixel\Official_Facebook_Pixel
	 * @throws ExpectationFailedException
	 * @throws InvalidArgumentException
	 * @throws \Exception
	 */
	public function test_official_facebook_pixel_integration_base() {
		$content = Official_Facebook_Pixel::get_svn_file_content( 'integration/class-facebookwordpressintegrationbase.php' );

		$snippet = <<<'TEXT'
add_action(
            'wp_footer',
            $hook_wp_footer,
            11
        );
TEXT;

		$this->assertNotFalse( strpos( $content, $snippet ) );
	}

	/**
	 * @covers \cybot\cookiebot\addons\controller\addons\official_facebook_pixel\Official_Facebook_Pixel::hold_signals_without_consent
	 * @throws ExpectationFailedException
	 * @throws InvalidArgumentException
	 * @throws \Exception
	 */
	public function test_official_facebook_pixel_holds_signals_without_consent() {
		$this->load_addon_configuration( '0' );

		$this->assertTrue( $this->apply_signals_held_filter( false ) );
	}

	/**
	 * @covers \cybot\cookiebot\addons\controller\addons\official_facebook_pixel\Official_Facebook_Pixel::hold_signals_without_consent
	 * @throws ExpectationFailedException
	 * @throws InvalidArgumentException
	 * @throws \Exception
	 */
	public function test_official_facebook_pixel_holds_signals_with_partial_consent() {
		$this->load_addon_configuration( '{"necessary":"true","preferences":"true","statistics":"true","marketing":"false"}' );

		$this->assertTrue( $this->apply_signals_held_filter( false ) );
	}

	/**
	 * @covers \cybot\cookiebot\addons\controller\addons\official_facebook_pixel\Official_Facebook_Pixel::hold_signals_without_consent
	 * @throws ExpectationFailedException
	 * @throws InvalidArgumentException
	 * @throws \Exception
	 */
	public function test_official_facebook_pixel_does_not_hold_signals_with_consent() {
		$this->load_addon_configuration( '-1' );

		$this->assertFalse( $this->apply_signals_held_filter( false ) );
		$this->assertTrue( $this->apply_signals_held_filter( true ) );
	}

	/**
	 * @param string $pattern Regular expression the upstream code must match.
	 * @param string $content Upstream file content.
	 *
	 * @throws ExpectationFailedException
	 * @throws InvalidArgumentException
	 */
	private function assert_upstream_code_matches( $pattern, $content ) {
		$this->assertSame( 1, preg_match( $pattern, $content ), 'Upstream code does not match ' . $pattern );
	}

	/**
	 * @param string $consent_cookie Value of the CookieConsent cookie.
	 *
	 * @throws \Exception
	 */
	private function load_addon_configuration( $consent_cookie ) {
		$addon = Official_Facebook_Pixel::get_instance(
			new Settings_Service( null ),
			new Script_Loader_Tag(),
			new Cookie_Consent( $consent_cookie ),
			new Buffer_Output()
		);

		$addon->load_addon_configuration();
	}

	/**
	 * @param bool $held Whether Meta Pixel already holds its signals.
	 *
	 * @return bool
	 */
	private function apply_signals_held_filter( $held ) {
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Meta Pixel hook, not ours.
		return apply_filters( 'facebook_signals_held', $held );
	}
}
