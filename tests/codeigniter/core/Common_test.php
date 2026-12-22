<?php

class Common_test extends CI_TestCase {

	public function test_is_php()
	{
		$this->assertTrue(is_php('1.2.0'));
		$this->assertFalse(is_php('9999.9.9'));
	}

	// ------------------------------------------------------------------------

	public function test_stringify_attributes()
	{
		$this->assertEquals(' class="foo" id="bar"', _stringify_attributes(array('class' => 'foo', 'id' => 'bar')));

		$atts = new stdClass;
		$atts->class = 'foo';
		$atts->id = 'bar';
		$this->assertEquals(' class="foo" id="bar"', _stringify_attributes($atts));

		$atts = new stdClass;
		$this->assertEquals('', _stringify_attributes($atts));

		$this->assertEquals(' class="foo" id="bar"', _stringify_attributes('class="foo" id="bar"'));

		$this->assertEquals('', _stringify_attributes(array()));
	}

	// ------------------------------------------------------------------------

	public function test_stringify_js_attributes()
	{
		$this->assertEquals('width=800,height=600', _stringify_attributes(array('width' => '800', 'height' => '600'), TRUE));

		$atts = new stdClass;
		$atts->width = 800;
		$atts->height = 600;
		$this->assertEquals('width=800,height=600', _stringify_attributes($atts, TRUE));
	}

	// ------------------------------------------------------------------------

	public function test_html_escape()
	{
		$this->assertEquals(
			html_escape('Here is a string containing "quoted" text.'),
			'Here is a string containing &quot;quoted&quot; text.'
		);

		$this->assertEquals(
			html_escape(array('associative' => 'and', array('multi' => 'dimentional'))),
			array('associative' => 'and', array('multi' => 'dimentional'))
		);
	}

	// ------------------------------------------------------------------------

	public function test_remove_invisible_characters()
	{
		$raw_string = 'Here is a string containing invisible'.chr(0x08).' text %0e.';
		$removed_string = 'Here is a string containing invisible text %0e.';
		$this->assertEquals($removed_string, remove_invisible_characters($raw_string, FALSE));

		$raw_string = 'Here is a string %0econtaining url_encoded invisible%1F text.';
		$removed_string = 'Here is a string containing url_encoded invisible text.';
		$this->assertEquals($removed_string, remove_invisible_characters($raw_string));
	}

	// ------------------------------------------------------------------------

	public function test_set_status_header_additional_codes()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = "ini_set('display_errors', '0');"
			."error_reporting(E_ALL & ~E_DEPRECATED);"
			."define('BASEPATH', {$project_base}.'system/');"
			."define('APPPATH', {$project_base}.'application/');"
			."define('SYSTEM_PATH', BASEPATH);"
			."require BASEPATH.'core/Common.php';"
			."\$code = (int) getenv('CI_TEST_STATUS');"
			."set_status_header(\$code);"
			."echo 'ok';";

		$codes = array(
			103 => 'Early Hints',
			207 => 'Multi-Status',
			308 => 'Permanent Redirect',
			421 => 'Misdirected Request',
			451 => 'Unavailable For Legal Reasons'
		);

		foreach ($codes as $code => $text)
		{
			$response = $this->run_php_cgi($script, array('CI_TEST_STATUS' => (string) $code));
			if ($response === FALSE)
			{
				$this->markTestSkipped('php-cgi is not available.');
			}

			$this->assertSame($code, $response['status'], $response['raw'].$response['stderr']);
			$this->assertSame('ok', $response['body']);
			$this->assertArrayHasKey('status', $response['headers']);
			$this->assertSame($code.' '.$text, $response['headers']['status'][0]);
		}
	}

	// ------------------------------------------------------------------------

	public function test_is_https()
	{
		$keys = array('HTTPS', 'HTTP_X_FORWARDED_PROTO', 'HTTP_FRONT_END_HTTPS');
		$original = array();
		foreach ($keys as $key)
		{
			$original[$key] = isset($_SERVER[$key]) ? $_SERVER[$key] : NULL;
			unset($_SERVER[$key]);
		}

		$this->assertFalse(is_https());

		$_SERVER['HTTPS'] = 'on';
		$this->assertTrue(is_https());
		$_SERVER['HTTPS'] = '1';
		$this->assertTrue(is_https());
		$_SERVER['HTTPS'] = 'off';
		$this->assertFalse(is_https());
		unset($_SERVER['HTTPS']);

		$_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https';
		$this->assertTrue(is_https());
		$_SERVER['HTTP_X_FORWARDED_PROTO'] = 'HTTPS';
		$this->assertTrue(is_https());
		$_SERVER['HTTP_X_FORWARDED_PROTO'] = 'http';
		$this->assertFalse(is_https());
		unset($_SERVER['HTTP_X_FORWARDED_PROTO']);

		$_SERVER['HTTP_FRONT_END_HTTPS'] = 'on';
		$this->assertTrue(is_https());
		$_SERVER['HTTP_FRONT_END_HTTPS'] = 'off';
		$this->assertFalse(is_https());
		unset($_SERVER['HTTP_FRONT_END_HTTPS']);

		foreach ($original as $key => $value)
		{
			if ($value !== NULL)
			{
				$_SERVER[$key] = $value;
			}
		}
	}

	// ------------------------------------------------------------------------

	public function test_is_really_writable()
	{
		$dir = rtrim(sys_get_temp_dir(), '/\\').'/ci_common_'.uniqid('', TRUE);
		mkdir($dir, 0777, TRUE);
		$file = $dir.'/writable.txt';
		file_put_contents($file, 'test');

		$dir_writable = is_really_writable($dir);
		$file_writable = is_really_writable($file);
		$missing_writable = is_really_writable($dir.'/missing.txt');

		@unlink($file);
		@rmdir($dir);

		$this->assertTrue($dir_writable);
		$this->assertTrue($file_writable);
		$this->assertFalse($missing_writable);
	}

	// ------------------------------------------------------------------------

	public function test_function_usable()
	{
		$this->assertTrue(function_usable('strlen'));
		$this->assertFalse(function_usable('ci_test_function_that_does_not_exist'));
	}

}
