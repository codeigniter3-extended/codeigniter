<?php

class Input_extra_test extends CI_TestCase {

	protected $input;

	public function set_up()
	{
		$_SERVER['REQUEST_METHOD'] = 'GET';
		$_SERVER['PHP_SELF'] = '/index.php';

		$this->ci_set_config('allow_get_array', TRUE);
		$this->ci_set_config('global_xss_filtering', FALSE);
		$this->ci_set_config('csrf_protection', FALSE);
		$this->ci_set_config('standardize_newlines', FALSE);
		$this->ci_set_config('charset', 'UTF-8');

		$this->input = new Mock_Core_Input(new Mock_Core_Security(), new Mock_Core_Utf8());
	}

	// --------------------------------------------------------------------

	public function tear_down()
	{
		$_POST = array();
		$_GET = array();
		$_COOKIE = array();
		$_SERVER['PHP_SELF'] = '/index.php';
	}

	// --------------------------------------------------------------------

	public function test_sanitize_globals_cleans_get_post_cookie_and_php_self()
	{
		$_GET = array('get-key' => "a\x00b", 'nested' => array('inner' => "one\r\ntwo"));
		$_COOKIE = array(
			'$Version' => '1',
			'$Path' => '/',
			'$Domain' => 'example.com',
			'good-cookie' => "ok\x08",
			'bad key' => 'remove-me'
		);
		$_SERVER['PHP_SELF'] = '<b>/index.php</b>';

		$standardize = new ReflectionProperty($this->input, '_standardize_newlines');
		if (PHP_VERSION_ID < 80100) { $standardize->setAccessible(TRUE); }
		$standardize->setValue($this->input, TRUE);

		$sanitize = new ReflectionMethod($this->input, '_sanitize_globals');
		if (PHP_VERSION_ID < 80100) { $sanitize->setAccessible(TRUE); }
		$sanitize->invoke($this->input);

		$this->assertSame('ab', $_GET['get-key']);
		$this->assertSame('one'.PHP_EOL.'two', $_GET['nested']['inner']);
		$this->assertArrayNotHasKey('$Version', $_COOKIE);
		$this->assertArrayNotHasKey('$Path', $_COOKIE);
		$this->assertArrayNotHasKey('$Domain', $_COOKIE);
		$this->assertArrayNotHasKey('bad key', $_COOKIE);
		$this->assertSame('ok', $_COOKIE['good-cookie']);
		$this->assertSame('/index.php', $_SERVER['PHP_SELF']);

		$standardize->setValue($this->input, FALSE);
		$allow = new ReflectionProperty($this->input, '_allow_get_array');
		if (PHP_VERSION_ID < 80100) { $allow->setAccessible(TRUE); }
		$allow->setValue($this->input, FALSE);
		$_GET = array('foo' => 'bar');
		$sanitize->invoke($this->input);
		$this->assertSame(array(), $_GET);
	}

	// --------------------------------------------------------------------

	public function test_clean_input_data_handles_nested_arrays_and_newlines()
	{
		$standardize = new ReflectionProperty($this->input, '_standardize_newlines');
		if (PHP_VERSION_ID < 80100) { $standardize->setAccessible(TRUE); }
		$standardize->setValue($this->input, TRUE);

		$clean = new ReflectionMethod($this->input, '_clean_input_data');
		if (PHP_VERSION_ID < 80100) { $clean->setAccessible(TRUE); }

		$result = $clean->invoke($this->input, array(
			'plain' => "line1\r\nline2\rline3\nline4",
			'nested' => array('inner-key' => "a\x00b\r\nc")
		));

		$this->assertSame('line1'.PHP_EOL.'line2'.PHP_EOL.'line3'.PHP_EOL.'line4', $result['plain']);
		$this->assertSame('ab'.PHP_EOL.'c', $result['nested']['inner-key']);

		$standardize->setValue($this->input, FALSE);
		$cleanString = new ReflectionMethod($this->input, '_clean_input_data');
		if (PHP_VERSION_ID < 80100) { $cleanString->setAccessible(TRUE); }
		$this->assertSame('ab', $cleanString->invoke($this->input, "a\x00b"));
	}

	// --------------------------------------------------------------------

	public function test_request_headers_and_get_request_header_xss_clean()
	{
		$headers = new ReflectionProperty($this->input, 'headers');
		if (PHP_VERSION_ID < 80100) { $headers->setAccessible(TRUE); }
		$headers->setValue($this->input, array(
			'Content-Type' => "Hello <script>alert('Hack');</script>",
			'X-Custom-Header' => '<img src=x onerror=alert(1)>'
		));

		$filtered = $this->input->request_headers(TRUE);
		$this->assertFalse(strpos($filtered['Content-Type'], '<script>') !== FALSE);
		$this->assertTrue(strpos($filtered['Content-Type'], '[removed]') !== FALSE);
	}

	// --------------------------------------------------------------------

	protected function _run_constructor_script()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$config = var_export(array(
			'allow_get_array' => FALSE,
			'global_xss_filtering' => TRUE,
			'csrf_protection' => FALSE,
			'standardize_newlines' => TRUE,
			'charset' => 'UTF-8',
			'cookie_prefix' => 'cfg_',
			'cookie_path' => '/',
			'cookie_domain' => '',
			'cookie_secure' => FALSE,
			'cookie_httponly' => FALSE,
			'cookie_samesite' => '',
			'log_path' => '',
			'log_threshold' => 0
		), TRUE);

		$script = <<<PHP
ini_set('display_errors', '1');
error_reporting(E_ALL);
\$project_base = {$project_base};
\$app_path = rtrim(sys_get_temp_dir(), '/\\\\').'/ci_input_ctor_'.uniqid('', TRUE);
mkdir(\$app_path.'/config', 0777, TRUE);
register_shutdown_function(function () use (\$app_path) {
	@unlink(\$app_path.'/config/config.php');
	@rmdir(\$app_path.'/config');
	@rmdir(\$app_path);
});
file_put_contents(\$app_path.'/config/config.php', '<?php \$config = '.var_export({$config}, TRUE).';');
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
require_once BASEPATH.'core/Input.php';
\$_GET = array('getkey' => 'getval');
\$_POST = array(
	'harm' => "Hello, <script>alert('x')</script>",
	'multi' => array('line' => "a\\r\\nb")
);
\$_COOKIE = array(
	'\$Version' => '1',
	'bad key' => 'drop',
	'good-cookie' => "ok\\x08"
);
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['PHP_SELF'] = '<b>/index.php</b>';
\$input = new CI_Input();
\$allow = new ReflectionProperty('CI_Input', '_allow_get_array');
if (PHP_VERSION_ID < 80100) { \$allow->setAccessible(TRUE); }
\$xss = new ReflectionProperty('CI_Input', '_enable_xss');
if (PHP_VERSION_ID < 80100) { \$xss->setAccessible(TRUE); }
\$standardize = new ReflectionProperty('CI_Input', '_standardize_newlines');
if (PHP_VERSION_ID < 80100) { \$standardize->setAccessible(TRUE); }
\$security = new ReflectionProperty('CI_Input', 'security');
if (PHP_VERSION_ID < 80100) { \$security->setAccessible(TRUE); }
echo json_encode(array(
	'get' => \$_GET,
	'harm' => \$input->post('harm'),
	'multi' => \$input->post('multi'),
	'cookie' => \$_COOKIE,
	'php_self' => \$_SERVER['PHP_SELF'],
	'allow' => \$allow->getValue(\$input),
	'xss' => \$xss->getValue(\$input),
	'standardize' => \$standardize->getValue(\$input),
	'security' => is_object(\$security->getValue(\$input))
));
PHP;

		return $this->run_php_cgi($script, array('REQUEST_METHOD' => 'POST'));
	}

	// --------------------------------------------------------------------

	public function test_constructor_flags_and_sanitization_in_web_request()
	{
		$response = $this->_run_constructor_script();
		if ($response === FALSE)
		{
			$this->markTestSkipped('php-cgi is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr'].$response['body']);
		$data = json_decode($response['body'], TRUE);
		$this->assertTrue(is_array($data), $response['body'].$response['stderr']);
		$this->assertSame(array(), $data['get']);
		$this->assertTrue(strpos($data['harm'], '[removed]') !== FALSE);
		$this->assertSame('a'.PHP_EOL.'b', $data['multi']['line']);
		$this->assertArrayNotHasKey('$Version', $data['cookie']);
		$this->assertArrayNotHasKey('bad key', $data['cookie']);
		$this->assertSame('ok', $data['cookie']['good-cookie']);
		$this->assertSame('/index.php', $data['php_self']);
		$this->assertFalse($data['allow']);
		$this->assertTrue($data['xss']);
		$this->assertTrue($data['standardize']);
		$this->assertTrue($data['security']);
	}

}
