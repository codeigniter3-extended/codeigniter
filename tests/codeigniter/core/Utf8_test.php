<?php

class Utf8_test extends CI_TestCase {

	protected $utf8;

	public function set_up()
	{
		$this->ci_set_config('charset', 'UTF-8');
		$this->utf8 = new Mock_Core_Utf8();
		$this->ci_instance_var('utf8', $this->utf8);
	}

	// --------------------------------------------------------------------

	/**
	 * __construct() test
	 *
	 * @covers	CI_Utf8::__construct
	 */
	public function test___construct()
	{
		if (defined('PREG_BAD_UTF8_ERROR') && (ICONV_ENABLED === TRUE OR MB_ENABLED === TRUE) && strtoupper(config_item('charset')) === 'UTF-8')
		{
			$this->assertTrue(UTF8_ENABLED);
		}
		else
		{
			$this->assertFalse(UTF8_ENABLED);
		}
	}

	// --------------------------------------------------------------------

	/**
	 * is_ascii() test
	 *
	 * Note: DO NOT move this below test_clean_string()
	 */
	public function test_is_ascii()
	{
		$this->assertTrue($this->utf8->is_ascii('foo bar'));
		$this->assertFalse($this->utf8->is_ascii('тест'));
	}

	// --------------------------------------------------------------------

	/**
	 * clean_string() test
	 *
	 * @depends	test_is_ascii
	 * @covers	CI_Utf8::clean_string
	 */
	public function test_clean_string()
	{
		$this->assertEquals('foo bar', $this->utf8->clean_string('foo bar'));

		$illegal_utf8 = "\xc0тест";
		if (MB_ENABLED)
		{
			$this->assertEquals('тест', $this->utf8->clean_string($illegal_utf8));
		}
		elseif (ICONV_ENABLED)
		{
			// This is a known issue, iconv doesn't always work with //IGNORE
			$this->assertContains($this->utf8->clean_string($illegal_utf8), array('тест', ''));
		}
		else
		{
			$this->assertEquals($illegal_utf8, $this->utf8->clean_string($illegal_utf8));
		}
	}

	// --------------------------------------------------------------------

	/**
	 * convert_to_utf8() test
	 *
	 * @covers	CI_Utf8::convert_to_utf8
	 */
	public function test_convert_to_utf8()
	{
		if (MB_ENABLED OR ICONV_ENABLED)
		{
			$this->assertEquals('тест', $this->utf8->convert_to_utf8('����', 'WINDOWS-1251'));
		}
		else
		{
			$this->assertFalse($this->utf8->convert_to_utf8('����', 'WINDOWS-1251'));
		}
	}


	// --------------------------------------------------------------------

	/**
	 * safe_ascii_for_xml() test
	 *
	 * @covers	CI_Utf8::safe_ascii_for_xml
	 */
	public function test_safe_ascii_for_xml()
	{
		$raw = "text\x00with\x08invisible\x7Fchars\x0Bhere";
		$this->assertSame('textwithinvisiblecharshere', $this->utf8->safe_ascii_for_xml($raw));

		// Unlike remove_invisible_characters(), URL-encoded characters are kept.
		$this->assertSame('keep %0e encoded', $this->utf8->safe_ascii_for_xml('keep %0e encoded'));
	}


	// --------------------------------------------------------------------

	public function test_iconv_fallbacks_for_clean_and_convert()
	{
		if ( ! extension_loaded('iconv'))
		{
			$this->markTestSkipped('The iconv extension is not available.');
		}

		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
define('BASEPATH', {$project_base}.'system/');
define('APPPATH', {$project_base}.'application/');
function log_message(\$level, \$message) { return TRUE; }
function config_item(\$item) { return \$item === 'charset' ? 'UTF-8' : NULL; }
define('MB_ENABLED', FALSE);
define('ICONV_ENABLED', TRUE);
require BASEPATH.'core/Common.php';
require BASEPATH.'core/Utf8.php';
\$utf8 = new CI_Utf8();
\$cleaned = \$utf8->clean_string("caf\\xC3\\xA9");
\$converted = \$utf8->convert_to_utf8("\xF2\xE5\xF1\xF2", 'WINDOWS-1251');
echo json_encode(array(
	'utf8_enabled' => UTF8_ENABLED,
	'cleaned' => bin2hex(\$cleaned),
	'converted' => bin2hex(\$converted)
));
PHP;

		$response = $this->run_php_cli($script);
		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$data = json_decode($response['output'], TRUE);
		$this->assertTrue(is_array($data), $response['output'].$response['stderr']);
		$this->assertTrue($data['utf8_enabled']);
		// iconv's //IGNORE behavior varies between implementations (it may return FALSE).
		$this->assertTrue(in_array($data['cleaned'], array('', '636166c3a9'), TRUE));
		$this->assertSame('d182d0b5d181d182', $data['converted']);
	}

	// --------------------------------------------------------------------

	public function test_constructor_disabled_and_convert_fallback()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
define('BASEPATH', {$project_base}.'system/');
define('APPPATH', {$project_base}.'application/');
function log_message(\$level, \$message) { return TRUE; }
function config_item(\$item) { return \$item === 'charset' ? 'ISO-8859-1' : NULL; }
define('MB_ENABLED', FALSE);
define('ICONV_ENABLED', FALSE);
require BASEPATH.'core/Utf8.php';
\$utf8 = new CI_Utf8();
echo json_encode(array(
	'utf8_enabled' => UTF8_ENABLED,
	'convert' => \$utf8->convert_to_utf8('abc', 'UTF-8')
));
PHP;

		$response = $this->run_php_cli($script);
		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$this->assertSame(
			array('utf8_enabled' => FALSE, 'convert' => FALSE),
			json_decode($response['output'], TRUE)
		);
	}

}
