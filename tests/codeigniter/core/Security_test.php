<?php

class Security_test extends CI_TestCase {

	protected $security;

	public function set_up()
	{
		// Set cookie for security test
		$_COOKIE['ci_csrf_cookie'] = md5(uniqid(mt_rand(), TRUE));

		// Set config for Security class
		$this->ci_set_config('csrf_protection', TRUE);
		$this->ci_set_config('csrf_token_name', 'ci_csrf_token');
		$this->ci_set_config('csrf_cookie_name', 'ci_csrf_cookie');

		$this->security = new Mock_Core_Security();
	}

	// --------------------------------------------------------------------

	public function tear_down()
	{
		$_POST = array();
		$_GET = array();
		$_COOKIE = array();
	}

	// --------------------------------------------------------------------

	public function test_csrf_verify()
	{
		$_SERVER['REQUEST_METHOD'] = 'GET';

		$this->assertInstanceOf('CI_Security', $this->security->csrf_verify());
	}

	// --------------------------------------------------------------------

	public function test_csrf_verify_invalid()
	{
		// Without issuing $_POST[csrf_token_name], this request will triggering CSRF error
		$_SERVER['REQUEST_METHOD'] = 'POST';

		$this->setExpectedException('RuntimeException', 'CI Error: The action you have requested is not allowed');

		$this->security->csrf_verify();
	}

	// --------------------------------------------------------------------

	public function test_csrf_verify_valid()
	{
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$_POST[$this->security->csrf_token_name] = $this->security->csrf_hash;

		$this->assertInstanceOf('CI_Security', $this->security->csrf_verify());
	}

	// --------------------------------------------------------------------

	public function test_get_csrf_hash()
	{
		$this->assertEquals($this->security->csrf_hash, $this->security->get_csrf_hash());
	}

	// --------------------------------------------------------------------

	public function test_get_csrf_token_name()
	{
		$this->assertEquals('ci_csrf_token', $this->security->get_csrf_token_name());
	}

	// --------------------------------------------------------------------

	public function test_csrf_config_applies_cookie_prefix_and_reuses_cookie()
	{
		$hash = str_repeat('a', 32);
		$_COOKIE['pref_csrf_cookie'] = $hash;
		$this->ci_set_config(array(
			'csrf_protection' => TRUE,
			'csrf_expire' => 1800,
			'csrf_token_name' => 'custom_csrf_token',
			'csrf_cookie_name' => 'csrf_cookie',
			'cookie_prefix' => 'pref_',
			'charset' => 'utf-8'
		));

		$security = new Mock_Core_Security();

		$this->assertSame('pref_csrf_cookie', $security->csrf_cookie_name);
		$this->assertSame('custom_csrf_token', $security->get_csrf_token_name());
		$this->assertSame(1800, $security->csrf_expire);
		$this->assertSame($hash, $security->get_csrf_hash());
		$this->assertSame('UTF-8', $security->charset);

		unset($_COOKIE['pref_csrf_cookie']);
	}

	// --------------------------------------------------------------------

	public function test_csrf_hash_ignores_invalid_cookie()
	{
		$_COOKIE['ci_csrf_cookie'] = 'not-a-valid-hash';
		$invalid_string = new Mock_Core_Security();
		$string_hash = $invalid_string->get_csrf_hash();

		$_COOKIE['ci_csrf_cookie'] = array('not', 'a', 'string');
		$invalid_array = new Mock_Core_Security();
		$array_hash = $invalid_array->get_csrf_hash();

		$this->assertTrue(is_string($string_hash));
		$this->assertSame(1, preg_match('#^[0-9a-f]{32}$#iS', $string_hash));
		$this->assertNotSame('not-a-valid-hash', $string_hash);
		$this->assertTrue(is_string($array_hash));
		$this->assertSame(1, preg_match('#^[0-9a-f]{32}$#iS', $array_hash));
		$this->assertNotSame($string_hash, $array_hash);
	}

	// --------------------------------------------------------------------

	public function test_csrf_verify_regenerates_hash()
	{
		$this->ci_set_config('csrf_regenerate', TRUE);
		$_SERVER['REQUEST_METHOD'] = 'POST';

		$old_hash = $this->security->get_csrf_hash();
		$_POST[$this->security->get_csrf_token_name()] = $old_hash;

		$this->assertSame($this->security, $this->security->csrf_verify());
		$this->assertNotSame($old_hash, $this->security->get_csrf_hash());
		$this->assertFalse(isset($_POST[$this->security->get_csrf_token_name()]));
		$this->assertFalse(isset($_COOKIE['ci_csrf_cookie']));
	}

	// --------------------------------------------------------------------

	public function test_csrf_verify_keeps_hash_when_regenerate_disabled()
	{
		$this->ci_set_config('csrf_regenerate', FALSE);
		$_SERVER['REQUEST_METHOD'] = 'POST';

		$old_hash = $this->security->get_csrf_hash();
		$_POST[$this->security->get_csrf_token_name()] = $old_hash;

		$this->assertSame($this->security, $this->security->csrf_verify());
		$this->assertSame($old_hash, $this->security->get_csrf_hash());
		$this->assertFalse(isset($_POST[$this->security->get_csrf_token_name()]));
		$this->assertSame($old_hash, $_COOKIE['ci_csrf_cookie']);
	}

	// --------------------------------------------------------------------

	public function test_csrf_verify_mismatched_token()
	{
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$_POST[$this->security->get_csrf_token_name()] = $this->security->get_csrf_hash().'x';

		$this->setExpectedException('RuntimeException', 'CI Error: The action you have requested is not allowed');

		$this->security->csrf_verify();
	}

	// --------------------------------------------------------------------

	public function test_csrf_verify_rejects_non_string_token()
	{
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$_POST[$this->security->get_csrf_token_name()] = array($this->security->get_csrf_hash());

		$this->setExpectedException('RuntimeException', 'CI Error: The action you have requested is not allowed');

		$this->security->csrf_verify();
	}

	// --------------------------------------------------------------------

	public function test_xss_clean()
	{
		$harm_string = "Hello, i try to <script>alert('Hack');</script> your site";

		$harmless_string = $this->security->xss_clean($harm_string);

		$this->assertEquals("Hello, i try to [removed]alert&#40;'Hack'&#41;;[removed] your site", $harmless_string);
	}

	// --------------------------------------------------------------------

	public function test_xss_clean_string_array()
	{
		$harm_strings = array(
			"Hello, i try to <script>alert('Hack');</script> your site",
			"Simple clean string",
			"Hello, i try to <script>alert('Hack');</script> your site"
		);

		$harmless_strings = $this->security->xss_clean($harm_strings);

		$this->assertEquals("Hello, i try to [removed]alert&#40;'Hack'&#41;;[removed] your site", $harmless_strings[0]);
		$this->assertEquals("Simple clean string", $harmless_strings[1]);
		$this->assertEquals("Hello, i try to [removed]alert&#40;'Hack'&#41;;[removed] your site", $harmless_strings[2]);
	}

	// --------------------------------------------------------------------

	public function test_xss_clean_image_valid()
	{
		$harm_string = '<img src="test.png">';

		$xss_clean_return = $this->security->xss_clean($harm_string, TRUE);

		$this->assertTrue($xss_clean_return);
	}

	// --------------------------------------------------------------------

	public function test_xss_clean_image_invalid()
	{
		$harm_string = '<img src=javascript:alert(String.fromCharCode(88,83,83))>';

		$xss_clean_return = $this->security->xss_clean($harm_string, TRUE);

		$this->assertFalse($xss_clean_return);
	}

	// --------------------------------------------------------------------

	public function test_xss_clean_entity_double_encoded()
	{
		$input = '<a href="&#38&#35&#49&#48&#54&#38&#35&#57&#55&#38&#35&#49&#49&#56&#38&#35&#57&#55&#38&#35&#49&#49&#53&#38&#35&#57&#57&#38&#35&#49&#49&#52&#38&#35&#49&#48&#53&#38&#35&#49&#49&#50&#38&#35&#49&#49&#54&#38&#35&#53&#56&#38&#35&#57&#57&#38&#35&#49&#49&#49&#38&#35&#49&#49&#48&#38&#35&#49&#48&#50&#38&#35&#49&#48&#53&#38&#35&#49&#49&#52&#38&#35&#49&#48&#57&#38&#35&#52&#48&#38&#35&#52&#57&#38&#35&#52&#49">Clickhere</a>';
		$this->assertEquals('<a>Clickhere</a>', $this->security->xss_clean($input));
	}

	// --------------------------------------------------------------------

	public function test_xss_clean_js_link_removal()
	{
		// This one is to prevent a false positive
		$this->assertEquals(
			"<a href=\"javascrip\n<t\n:alert\n&#40;1&#41;\">",
			$this->security->xss_clean("<a href=\"javascrip\n<t\n:alert\n(1)\"\n>")
		);
	}

	// --------------------------------------------------------------------

	public function test_xss_clean_js_img_removal()
	{
		$input = '<img src="&#38&#35&#49&#48&#54&#38&#35&#57&#55&#38&#35&#49&#49&#56&#38&#35&#57&#55&#38&#35&#49&#49&#53&#38&#35&#57&#57&#38&#35&#49&#49&#52&#38&#35&#49&#48&#53&#38&#35&#49&#49&#50&#38&#35&#49&#49&#54&#38&#35&#53&#56&#38&#35&#57&#57&#38&#35&#49&#49&#49&#38&#35&#49&#49&#48&#38&#35&#49&#48&#50&#38&#35&#49&#48&#53&#38&#35&#49&#49&#52&#38&#35&#49&#48&#57&#38&#35&#52&#48&#38&#35&#52&#57&#38&#35&#52&#49">Clickhere';
		$this->assertEquals('<img>', $this->security->xss_clean($input));
	}

	// --------------------------------------------------------------------

	public function test_xss_clean_encodes_tag_function_delimiters()
	{
		$this->assertSame('alert&#96;test&#96;', $this->security->xss_clean('alert`test`'));
		$this->assertSame('system&#40;test&#41;', $this->security->xss_clean('system(test)'));
	}

	// --------------------------------------------------------------------

	public function test_xss_clean_sanitize_naughty_html_tags()
	{
		$this->assertEquals('&lt;unclosedTag', $this->security->xss_clean('<unclosedTag'));
		$this->assertEquals('&lt;blink&gt;', $this->security->xss_clean('<blink>'));
		$this->assertEquals('<fubar>', $this->security->xss_clean('<fubar>'));

		$this->assertEquals(
			'<img svg=""> src="x">',
			$this->security->xss_clean('<img <svg=""> src="x">')
		);

		$this->assertEquals(
			'<img src="b on=">on=">"x onerror="alert&#40;1&#41;">',
			$this->security->xss_clean('<img src="b on="<x">on=">"x onerror="alert(1)">')
		);

		$this->assertEquals(
			"\n>&lt;!-\n<b d=\"'e><iframe onload=alert&#40;1&#41; src=x>\n<a HREF=\">\n",
			$this->security->xss_clean("\n><!-\n<b\n<c d=\"'e><iframe onload=alert(1) src=x>\n<a HREF=\"\">\n")
		);
	}

	// --------------------------------------------------------------------

	public function test_xss_clean_sanitize_naughty_html_attributes()
	{
		$this->assertEquals('<foo xss=removed>', $this->security->xss_clean('<foo onAttribute="bar">'));
		$this->assertEquals('<foo xss=removed>', $this->security->xss_clean('<foo onAttributeNoQuotes=bar>'));
		$this->assertEquals('<foo xss=removed>', $this->security->xss_clean('<foo onAttributeWithSpaces = bar>'));
		$this->assertEquals('<foo prefixOnAttribute="bar">', $this->security->xss_clean('<foo prefixOnAttribute="bar">'));
		$this->assertEquals('<foo>onOutsideOfTag=test</foo>', $this->security->xss_clean('<foo>onOutsideOfTag=test</foo>'));
		$this->assertEquals('onNoTagAtAll = true', $this->security->xss_clean('onNoTagAtAll = true'));
		$this->assertEquals('<foo xss=removed>', $this->security->xss_clean('<foo fscommand=case-insensitive>'));
		$this->assertEquals('<foo xss=removed>', $this->security->xss_clean('<foo seekSegmentTime=whatever>'));

		$this->assertEquals(
			'<foo bar=">" baz=\'>\' xss=removed>',
			$this->security->xss_clean('<foo bar=">" baz=\'>\' onAfterGreaterThan="quotes">')
		);
		$this->assertEquals(
			'<foo bar=">" baz=\'>\' xss=removed>',
			$this->security->xss_clean('<foo bar=">" baz=\'>\' onAfterGreaterThan=noQuotes>')
		);

		$this->assertEquals(
			'<img src="x" on=""> on=&lt;svg&gt; onerror=alert&#40;1&#41;>',
			$this->security->xss_clean('<img src="x" on=""> on=<svg> onerror=alert(1)>')
		);

		$this->assertEquals(
			'<img src="on=\'">"&lt;svg&gt; onerror=alert&#40;1&#41; onmouseover=alert&#40;1&#41;>',
			$this->security->xss_clean('<img src="on=\'">"<svg> onerror=alert(1) onmouseover=alert(1)>')
		);

		$this->assertEquals(
			'<img src="x"> on=\'x\' onerror=``,alert&#40;1&#41;>',
			$this->security->xss_clean('<img src="x"> on=\'x\' onerror=``,alert(1)>')
		);

		$this->assertEquals(
			'<a xss=removed>',
			$this->security->xss_clean('<a< onmouseover="alert(1)">')
		);

		$this->assertEquals(
			'<img src="x"> on=\'x\' onerror=,xssm()>',
			$this->security->xss_clean('<img src="x"> on=\'x\' onerror=,xssm()>')
		);

		$this->assertEquals(
			'<image src="<>" xss=removed>',
			$this->security->xss_clean('<image src="<>" onerror=\'alert(1)\'>')
		);

		$this->assertEquals(
			'<b xss=removed>',
			$this->security->xss_clean('<b "=<= onmouseover=alert(1)>')
		);

		$this->assertEquals(
			'<b xss=removed xss=removed>1">',
			$this->security->xss_clean('<b a=<=" onmouseover="alert(1),1>1">')
		);

		$this->assertEquals(
			'<b x=" onmouseover=alert&#40;1&#41;//">',
			$this->security->xss_clean('<b "="< x=" onmouseover=alert(1)//">')
		);
	}

	// --------------------------------------------------------------------

	/**
	 * @depends test_xss_clean_sanitize_naughty_html_tags
	 * @depends test_xss_clean_sanitize_naughty_html_attributes
	 */
	public function test_naughty_html_plus_evil_attributes()
	{
		$this->assertEquals(
			'&lt;svg<img src="x" xss=removed>',
			$this->security->xss_clean('<svg<img > src="x" onerror="location=/javascript/.source+/:alert/.source+/(1)/.source">')
		);
	}

	// --------------------------------------------------------------------

	public function test_xss_hash()
	{
		$this->assertEmpty($this->security->xss_hash);

		// Perform hash
		$this->security->xss_hash();

		$assertRegExp = class_exists('PHPUnit_Runner_Version')
			? 'assertRegExp'
			: 'assertMatchesRegularExpression';
		$this->$assertRegExp('#^[0-9a-f]{32}$#iS', $this->security->xss_hash);
	}

	// --------------------------------------------------------------------

	public function test_get_random_bytes()
	{
		$length = "invalid";
		$this->assertFalse($this->security->get_random_bytes($length));

		$length = 10;
		$this->assertNotEmpty($this->security->get_random_bytes($length));
		$this->assertFalse($this->security->get_random_bytes(0));
	}

	// --------------------------------------------------------------------

	public function test_entity_decode()
	{
		$encoded = '&lt;div&gt;Hello &lt;b&gt;Booya&lt;/b&gt;&lt;/div&gt;';
		$decoded = $this->security->entity_decode($encoded);

		$this->assertEquals('<div>Hello <b>Booya</b></div>', $decoded);

		$this->assertEquals('colon:',    $this->security->entity_decode('colon&colon;'));
		$this->assertEquals("NewLine\n", $this->security->entity_decode('NewLine&NewLine;'));
		$this->assertEquals("Tab\t",     $this->security->entity_decode('Tab&Tab;'));
		$this->assertEquals("lpar(",     $this->security->entity_decode('lpar&lpar;'));
		$this->assertEquals("rpar)",     $this->security->entity_decode('rpar&rpar;'));

		// Issue #3057 (https://github.com/bcit-ci/CodeIgniter/issues/3057)
		$this->assertEquals(
			'&foo should not include a semicolon',
			$this->security->entity_decode('&foo should not include a semicolon')
		);

		$this->assertSame('plain text', $this->security->entity_decode('plain text'));
		$this->assertSame('A & B', $this->security->entity_decode('A &amp B'));
		$this->assertSame('< ', $this->security->entity_decode('&lt '));
	}

	// --------------------------------------------------------------------

	public function test_sanitize_filename()
	{
		$filename = './<!--foo-->';
		$safe_filename = $this->security->sanitize_filename($filename);

		$this->assertEquals('foo', $safe_filename);

		$this->assertSame('secret/file.txt', $this->security->sanitize_filename('../secret/file.txt', TRUE));
		$this->assertSame('secretfile.txt', $this->security->sanitize_filename('../secret/file.txt'));
		$this->assertSame('dirfile.txt', $this->security->sanitize_filename("dir\\file.txt", TRUE));
	}

	// --------------------------------------------------------------------

	public function test_strip_image_tags()
	{
		$imgtags = array(
			'<img src="smiley.gif" alt="Smiley face" height="42" width="42">',
			'<img alt="Smiley face" height="42" width="42" src="smiley.gif">',
			'<img src="http://www.w3schools.com/images/w3schools_green.jpg">',
			'<img src="/img/sunset.gif" height="100%" width="100%">',
			'<img src="mdn-logo-sm.png" alt="MD Logo" srcset="mdn-logo-HD.png 2x, mdn-logo-small.png 15w, mdn-banner-HD.png 100w 2x" />',
			'<img sqrc="/img/sunset.gif" height="100%" width="100%">',
			'<img srqc="/img/sunset.gif" height="100%" width="100%">',
			'<img srcq="/img/sunset.gif" height="100%" width="100%">',
			'<img src=non-quoted.attribute foo="bar">'
		);

		$urls = array(
			'smiley.gif',
			'smiley.gif',
			'http://www.w3schools.com/images/w3schools_green.jpg',
			'/img/sunset.gif',
			'mdn-logo-sm.png',
			'<img sqrc="/img/sunset.gif" height="100%" width="100%">',
			'<img srqc="/img/sunset.gif" height="100%" width="100%">',
			'<img srcq="/img/sunset.gif" height="100%" width="100%">',
			'non-quoted.attribute'
		);

		for ($i = 0; $i < count($imgtags); $i++)
		{
			$this->assertEquals($urls[$i], $this->security->strip_image_tags($imgtags[$i]));
		}
	}

	// --------------------------------------------------------------------

	public function test_csrf_set_hash()
	{
		// Set cookie for security test
		$_COOKIE['ci_csrf_cookie'] = md5(uniqid(mt_rand(), TRUE));

		// Set config for Security class
		$this->ci_set_config('csrf_protection', TRUE);
		$this->ci_set_config('csrf_token_name', 'ci_csrf_token');

		// leave csrf_cookie_name as blank to test _csrf_set_hash function
		$this->ci_set_config('csrf_cookie_name', '');

		$this->security = new Mock_Core_Security();

		$this->assertNotEmpty($this->security->get_csrf_hash());
	}

	// --------------------------------------------------------------------

	public function test_xss_clean_decodes_nested_percent_encoded_spaces()
	{
		$this->assertSame('hello world', $this->security->xss_clean('hello%25%32%30world'));
		$this->assertSame('hello world', $this->security->xss_clean('hello%25%32%20%30world'));

		$cleaned = $this->security->xss_clean('%3Cscript%3Ealert(1)%3C/script%3E');
		$this->assertFalse(strpos($cleaned, '<script>') !== FALSE);
		$this->assertTrue(strpos($cleaned, '[removed]') !== FALSE);
	}

	// --------------------------------------------------------------------

	public function test_xss_clean_preserves_percent_before_words()
	{
		$this->assertSame('60% acqua', $this->security->xss_clean('60% acqua'));
		$this->assertSame('90% cars', $this->security->xss_clean('90% cars'));
		$this->assertSame('50% a day', $this->security->xss_clean('50% a day'));
		$this->assertSame('100% discount', $this->security->xss_clean('100% discount'));
	}

	// --------------------------------------------------------------------

	public function test_xss_clean_decodes_space_obfuscated_percent_encoding()
	{
		$payload = '<map name="x"><area shape="rect" coords="0,0,1000,1000" href="data:x,% 3 c script % 3 ealert(1)% 3 c /script % 3 e"></map><img src="x" usemap="#x">';
		$cleaned = $this->security->xss_clean($payload);
		$this->assertFalse(strpos($cleaned, '<script') !== FALSE);
		$this->assertTrue(strpos($cleaned, 'alert&#40;1&#41;') !== FALSE);

		$this->assertSame('hello world', $this->security->xss_clean('hello% 2 5 % 3 2 % 2 0 % 3 0world'));
	}

	// --------------------------------------------------------------------

	public function test_hash_fallbacks_when_random_bytes_unavailable()
	{
		unset($_COOKIE['ci_csrf_cookie']);
		$security = new Security_test_Fallback_Security();

		$csrf_hash = $security->get_csrf_hash();
		$xss_hash = $security->xss_hash();

		$this->assertSame(1, preg_match('#^[0-9a-f]{32}$#iS', $csrf_hash));
		$this->assertSame(1, preg_match('#^[0-9a-f]{32}$#iS', $xss_hash));
		$this->assertSame($xss_hash, $security->xss_hash());
	}

	// --------------------------------------------------------------------

	protected function _run_csrf_cookie_script(array $config, $legacy = FALSE, array $env = array())
	{
		$config += array('log_path' => '', 'log_threshold' => 0);
		$project_base = var_export(PROJECT_BASE, TRUE);
		$config_export = var_export($config, TRUE);
		$legacy_stub = $legacy ? "function is_php(\$version) { return FALSE; }\n" : '';
		$script = <<<PHP
ini_set('display_errors', '1');
error_reporting(E_ALL);
$legacy_stub\$project_base = $project_base;
\$config = $config_export;
\$app_path = rtrim(sys_get_temp_dir(), '/\\\\').'/ci_csrf_'.uniqid('', TRUE);
mkdir(\$app_path.'/config', 0777, TRUE);
file_put_contents(\$app_path.'/config/config.php', '<?php \$config = '.var_export(\$config, TRUE).';');
define('BASEPATH', \$project_base.'system/');
define('APPPATH', \$app_path.'/');
define('SYSTEM_PATH', BASEPATH);
define('VIEWPATH', APPPATH.'views/');
define('ENVIRONMENT', 'development');
defined('MB_ENABLED') OR define('MB_ENABLED', FALSE);
defined('ICONV_ENABLED') OR define('ICONV_ENABLED', FALSE);
defined('UTF8_ENABLED') OR define('UTF8_ENABLED', FALSE);
require_once BASEPATH.'core/Common.php';
require_once BASEPATH.'core/Security.php';
header('Set-Cookie: prior=1');
\$security = new CI_Security();
\$result = \$security->csrf_set_cookie();
unlink(\$app_path.'/config/config.php');
rmdir(\$app_path.'/config');
is_dir(\$app_path.'/logs') && rmdir(\$app_path.'/logs');
rmdir(\$app_path);
echo 'result='.(is_object(\$result) ? get_class(\$result) : var_export(\$result, TRUE));
PHP;
		return $this->run_php_cgi($script, array_merge(array('REQUEST_METHOD' => 'GET'), $env));
	}

	// --------------------------------------------------------------------

	public function test_csrf_set_cookie_path_and_preserve_headers()
	{
		$response = $this->_run_csrf_cookie_script(array(
			'csrf_protection' => TRUE,
			'csrf_expire' => 7200,
			'csrf_token_name' => 'ci_csrf_token',
			'csrf_cookie_name' => 'ci_csrf_cookie',
			'cookie_prefix' => '',
			'cookie_path' => '/foo/bar',
			'cookie_domain' => 'example.com',
			'cookie_secure' => FALSE,
			'cookie_httponly' => TRUE,
			'charset' => 'UTF-8'
		));

		if ($response === FALSE)
		{
			$this->markTestSkipped('php-cgi is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr'].$response['body']);
		$this->assertSame('result=CI_Security', $response['body']);

		$this->assertArrayHasKey('set-cookie', $response['headers']);
		$cookies = $response['headers']['set-cookie'];
		$this->assertCount(2, $cookies);
		$this->assertSame('prior=1', $cookies[0]);
		$this->assertStringStartsWith('ci_csrf_cookie=', $cookies[1]);
		$cookie = strtolower($cookies[1]);
		$this->assertStringContains('path=/foo/bar', $cookie);
		$this->assertStringContains('domain=example.com', $cookie);
		$this->assertStringContains('httponly', $cookie);
		$this->assertStringContains('samesite=strict', $cookie);
	}

	// --------------------------------------------------------------------

	public function test_csrf_set_cookie_legacy_path_encoding_and_preserve_headers()
	{
		$response = $this->_run_csrf_cookie_script(array(
			'csrf_protection' => TRUE,
			'csrf_expire' => 7200,
			'csrf_token_name' => 'ci_csrf_token',
			'csrf_cookie_name' => 'ci_csrf_cookie',
			'cookie_prefix' => '',
			'cookie_path' => '/foo/bar baz',
			'cookie_domain' => 'example.com',
			'cookie_secure' => FALSE,
			'cookie_httponly' => TRUE,
			'charset' => 'UTF-8'
		), TRUE);

		if ($response === FALSE)
		{
			$this->markTestSkipped('php-cgi is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr'].$response['body']);
		$this->assertSame('result=CI_Security', $response['body']);

		$this->assertArrayHasKey('set-cookie', $response['headers']);
		$cookies = $response['headers']['set-cookie'];
		$this->assertCount(2, $cookies);
		$this->assertSame('prior=1', $cookies[0]);
		$this->assertStringStartsWith('ci_csrf_cookie=', $cookies[1]);
		$this->assertStringContains('; Path=/foo/bar%20baz;', $cookies[1]);
		$this->assertStringContains('; Domain=example.com', $cookies[1]);
		$this->assertStringContains('; HttpOnly;', $cookies[1]);
		$this->assertStringEndsWith('; SameSite=Strict', $cookies[1]);
	}

	// --------------------------------------------------------------------

	protected function _run_csrf_show_error_script()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
ini_set('display_errors', '1');
error_reporting(E_ALL);
define('BASEPATH', {$project_base}.'system/');
define('APPPATH', {$project_base}.'application/');
function config_item(\$item) { return NULL; }
function log_message(\$level, \$message) {}
function show_error(\$message, \$status_code = 500, \$heading = 'An Error Was Encountered')
{
	echo json_encode(array('message' => \$message, 'status_code' => \$status_code, 'heading' => \$heading));
}
require BASEPATH.'core/Security.php';
\$security = new CI_Security();
\$security->csrf_show_error();
PHP;

		return $this->run_php_cli($script);
	}

	// --------------------------------------------------------------------

	public function test_csrf_show_error()
	{
		$response = $this->_run_csrf_show_error_script();

		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$this->assertSame(
			array(
				'message' => 'The action you have requested is not allowed.',
				'status_code' => 403,
				'heading' => 'An Error Was Encountered'
			),
			json_decode($response['output'], TRUE)
		);
	}

	// --------------------------------------------------------------------

	protected function _run_csrf_exclude_uri_script($request_uri, array $exclude_uris)
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$request_uri_export = var_export($request_uri, TRUE);
		$exclude_uris_export = var_export($exclude_uris, TRUE);
		$script = <<<PHP
ini_set('display_errors', '1');
error_reporting(E_ALL);
define('BASEPATH', {$project_base}.'system/');
define('APPPATH', {$project_base}.'application/');
define('SYSTEM_PATH', BASEPATH);
define('ENVIRONMENT', 'testing');
defined('UTF8_ENABLED') OR define('UTF8_ENABLED', FALSE);
\$GLOBALS['config'] = array(
	'csrf_protection' => TRUE,
	'csrf_token_name' => 'ci_csrf_token',
	'csrf_cookie_name' => 'ci_csrf_cookie',
	'csrf_exclude_uris' => {$exclude_uris_export},
	'charset' => 'UTF-8'
);
function config_item(\$item)
{
	return isset(\$GLOBALS['config'][\$item]) ? \$GLOBALS['config'][\$item] : NULL;
}
function is_php(\$version)
{
	return version_compare(PHP_VERSION, \$version, '>=');
}
function log_message(\$level, \$message) {}
function show_error(\$message, \$status_code = 500, \$heading = 'An Error Was Encountered')
{
	echo json_encode(array('error' => array('message' => \$message, 'status_code' => \$status_code)));
	exit(0);
}
class Security_test_Exclude_URI {
	public \$uri_string = '';
	public function __construct()
	{
		\$this->uri_string = {$request_uri_export};
	}
	public function uri_string()
	{
		return \$this->uri_string;
	}
}
function load_class(\$class, \$directory = 'libraries', \$param = NULL)
{
	return new Security_test_Exclude_URI();
}
require BASEPATH.'core/Security.php';
class Security_test_Exclude_Security extends CI_Security {
	public function csrf_set_cookie() { return \$this; }
}
\$security = new Security_test_Exclude_Security();
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$result = \$security->csrf_verify();
echo json_encode(array('matched' => (\$result === \$security)));
PHP;

		return $this->run_php_cli($script);
	}

	// --------------------------------------------------------------------

	public function test_csrf_verify_excludes_configured_uris()
	{
		$matched = $this->_run_csrf_exclude_uri_script('api/v1/users', array('API/V1/.*'));
		$exact = $this->_run_csrf_exclude_uri_script('api/v1/users', array('api/v1/users'));
		$unmatched = $this->_run_csrf_exclude_uri_script('admin/users', array('API/V1/.*'));

		if ($matched === FALSE OR $exact === FALSE OR $unmatched === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$this->assertSame(0, $matched['exit_code'], $matched['stderr']);
		$this->assertSame(array('matched' => TRUE), json_decode($matched['output'], TRUE));
		$this->assertSame(0, $exact['exit_code'], $exact['stderr']);
		$this->assertSame(array('matched' => TRUE), json_decode($exact['output'], TRUE));
		$this->assertSame(0, $unmatched['exit_code'], $unmatched['stderr']);
		$this->assertSame(
			array(
				'error' => array(
					'message' => 'The action you have requested is not allowed.',
					'status_code' => 403
				)
			),
			json_decode($unmatched['output'], TRUE)
		);
	}

	// --------------------------------------------------------------------

	public function test_csrf_set_cookie_requires_https_when_secure()
	{
		$response = $this->_run_csrf_cookie_script(array(
			'csrf_protection' => TRUE,
			'csrf_expire' => 7200,
			'csrf_token_name' => 'ci_csrf_token',
			'csrf_cookie_name' => 'ci_csrf_cookie',
			'cookie_prefix' => '',
			'cookie_path' => '/',
			'cookie_domain' => '',
			'cookie_secure' => TRUE,
			'cookie_httponly' => TRUE,
			'charset' => 'UTF-8'
		));

		if ($response === FALSE)
		{
			$this->markTestSkipped('php-cgi is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr'].$response['body']);
		$this->assertSame('result=false', $response['body']);
		$this->assertSame(array('prior=1'), $response['headers']['set-cookie']);
	}

	// --------------------------------------------------------------------

	public function test_csrf_set_cookie_secure_over_https()
	{
		$response = $this->_run_csrf_cookie_script(array(
			'csrf_protection' => TRUE,
			'csrf_expire' => 7200,
			'csrf_token_name' => 'ci_csrf_token',
			'csrf_cookie_name' => 'ci_csrf_cookie',
			'cookie_prefix' => '',
			'cookie_path' => '/',
			'cookie_domain' => '',
			'cookie_secure' => TRUE,
			'cookie_httponly' => TRUE,
			'charset' => 'UTF-8'
		), FALSE, array('HTTPS' => 'on'));

		if ($response === FALSE)
		{
			$this->markTestSkipped('php-cgi is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr'].$response['body']);
		$this->assertSame('result=CI_Security', $response['body']);

		$cookies = $response['headers']['set-cookie'];
		$this->assertCount(2, $cookies);
		$this->assertSame('prior=1', $cookies[0]);
		$this->assertStringStartsWith('ci_csrf_cookie=', $cookies[1]);
		$cookie = strtolower($cookies[1]);
		$this->assertStringContains('; secure', $cookie);
		$this->assertStringContains('; httponly', $cookie);
		$this->assertStringEndsWith('; samesite=strict', $cookie);
	}

	// --------------------------------------------------------------------

	public function test_entity_decode_and_strip_image_tags_handle_null()
	{
		$security = $this->security;

		$decoded = $this->ci_call_without_php_errors(function () use ($security)
		{
			return $security->entity_decode(NULL);
		});
		$stripped = $this->ci_call_without_php_errors(function () use ($security)
		{
			return $security->strip_image_tags(NULL);
		});

		$this->assertSame('', $decoded);
		$this->assertSame('', $stripped);
	}

	// --------------------------------------------------------------------

	public function test_entity_decode_and_strip_image_tags_handle_scalars()
	{
		$security = $this->security;

		$result = $this->ci_call_without_php_errors(function () use ($security)
		{
			return array(
				'entity_int' => $security->entity_decode(123),
				'entity_zero' => $security->entity_decode(0),
				'entity_false' => $security->entity_decode(FALSE),
				'strip_int' => $security->strip_image_tags(123),
				'strip_false' => $security->strip_image_tags(FALSE),
				'strip_true' => $security->strip_image_tags(TRUE),
				'strip_img' => $security->strip_image_tags('<img src="image.png" alt="x">')
			);
		});

		$this->assertSame('123', $result['entity_int']);
		$this->assertSame('0', $result['entity_zero']);
		$this->assertSame('', $result['entity_false']);
		$this->assertSame('123', $result['strip_int']);
		$this->assertSame('', $result['strip_false']);
		$this->assertSame('1', $result['strip_true']);
		$this->assertSame('image.png', $result['strip_img']);
	}
}

class Security_test_Fallback_Security extends CI_Security {

	public function get_random_bytes($length)
	{
		return FALSE;
	}

}
