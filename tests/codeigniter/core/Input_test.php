<?php

class Input_test extends CI_TestCase {

	protected $input;

	public function set_up()
	{
		// Set server variable to GET as default, since this will leave unset in STDIN env
		$_SERVER['REQUEST_METHOD'] = 'GET';

		// Set config for Input class
		$this->ci_set_config('allow_get_array',	TRUE);
		$this->ci_set_config('global_xss_filtering', FALSE);
		$this->ci_set_config('csrf_protection', FALSE);

		$security = new Mock_Core_Security();

		$this->ci_set_config('charset', 'UTF-8');
		$utf8 = new Mock_Core_Utf8();

		$this->input = new Mock_Core_Input($security, $utf8);
	}

	// --------------------------------------------------------------------

	public function tear_down()
	{
		$_POST = array();
		$_GET = array();
		$_COOKIE = array();
	}

	// --------------------------------------------------------------------

	public function test_get_not_exists()
	{
		$this->assertSame(array(), $this->input->get());
		$this->assertNull($this->input->get('foo'));
	}

	// --------------------------------------------------------------------

	public function test_get_exist()
	{
		$_SERVER['REQUEST_METHOD'] = 'GET';
		$_GET['foo'] = 'bar';

		$this->assertArrayHasKey('foo', $this->input->get());
		$this->assertEquals('bar', $this->input->get('foo'));
	}

	// --------------------------------------------------------------------

	public function test_get_exist_with_xss_clean()
	{
		$_SERVER['REQUEST_METHOD'] = 'GET';
		$_GET['harm'] = "Hello, i try to <script>alert('Hack');</script> your site";

		$this->assertArrayHasKey('harm', $this->input->get());
		$this->assertEquals("Hello, i try to <script>alert('Hack');</script> your site", $this->input->get('harm'));
		$this->assertEquals("Hello, i try to [removed]alert&#40;'Hack'&#41;;[removed] your site", $this->input->get('harm', TRUE));
	}

	// --------------------------------------------------------------------

	public function test_post_not_exists()
	{
		$this->assertSame(array(), $this->input->post());
		$this->assertNull($this->input->post('foo'));
	}

	// --------------------------------------------------------------------

	public function test_post_exist()
	{
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$_POST['foo'] = 'bar';

		$this->assertArrayHasKey('foo', $this->input->post());
		$this->assertEquals('bar', $this->input->post('foo'));
	}

	// --------------------------------------------------------------------

	public function test_post_exist_with_xss_clean()
	{
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$_POST['harm'] = "Hello, i try to <script>alert('Hack');</script> your site";

		$this->assertArrayHasKey('harm', $this->input->post());
		$this->assertEquals("Hello, i try to <script>alert('Hack');</script> your site", $this->input->post('harm'));
		$this->assertEquals("Hello, i try to [removed]alert&#40;'Hack'&#41;;[removed] your site", $this->input->post('harm', TRUE));
	}

	// --------------------------------------------------------------------

	public function test_post_get()
	{
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$_POST['foo'] = 'bar';

		$this->assertEquals('bar', $this->input->post_get('foo'));
	}

	// --------------------------------------------------------------------

	public function test_get_post()
	{
		$_SERVER['REQUEST_METHOD'] = 'GET';
		$_GET['foo'] = 'bar';

		$this->assertEquals('bar', $this->input->get_post('foo'));
	}

	// --------------------------------------------------------------------

	public function test_cookie()
	{
		$_COOKIE['foo'] = 'bar';
		$this->assertEquals('bar', $this->input->cookie('foo'));
		$this->assertNull($this->input->cookie('bar'));
	}

	// --------------------------------------------------------------------

	public function test_server()
	{
		$this->assertEquals('GET', $this->input->server('REQUEST_METHOD'));
	}

	// --------------------------------------------------------------------

	public function test_fetch_from_array()
	{
		$data = array(
			'foo' => 'bar',
			'harm' => 'Hello, i try to <script>alert(\'Hack\');</script> your site',
		);

		$foo = $this->input->fetch_from_array($data, 'foo');
		$harm = $this->input->fetch_from_array($data, 'harm');
		$harmless = $this->input->fetch_from_array($data, 'harm', TRUE);

		$this->assertEquals('bar', $foo);
		$this->assertEquals("Hello, i try to <script>alert('Hack');</script> your site", $harm);
		$this->assertEquals("Hello, i try to [removed]alert&#40;'Hack'&#41;;[removed] your site", $harmless);

		$_SERVER['REQUEST_METHOD'] = 'POST';
		$_POST['foo'] = array('bar' => 'baz');
		$barArray = array('bar' => 'baz');

		$this->assertEquals('baz', $this->input->post('foo[bar]'));
		$this->assertEquals($barArray, $this->input->post('foo[]'));
		$this->assertNull($this->input->post('foo[baz]'));
	}

	// --------------------------------------------------------------------

	public function test_valid_ip()
	{
		$this->assertTrue($this->input->valid_ip('192.18.0.1'));
		$this->assertTrue($this->input->valid_ip('192.18.0.1', 'ipv4'));
		$this->assertFalse($this->input->valid_ip('555.0.0.0'));
		$this->assertFalse($this->input->valid_ip('2001:db8:0:85a3::ac1f:8001', 'ipv4'));

		// v6 tests
		$this->assertFalse($this->input->valid_ip('192.18.0.1', 'ipv6'));

		$ip_v6 = array(
			'2001:0db8:0000:85a3:0000:0000:ac1f:8001',
			'2001:db8:0:85a3:0:0:ac1f:8001',
			'2001:db8:0:85a3::ac1f:8001'
		);

		foreach ($ip_v6 as $ip)
		{
			$this->assertTrue($this->input->valid_ip($ip));
			$this->assertTrue($this->input->valid_ip($ip, 'ipv6'));
		}

		$this->assertTrue($this->input->valid_ip('192.168.1.1', 'invalid'));
		$this->assertTrue($this->input->valid_ip('2001:db8::1', 'invalid'));
	}

	// --------------------------------------------------------------------

	public function test_method()
	{
		$_SERVER['REQUEST_METHOD'] = 'GET';
		$this->assertEquals('get', $this->input->method());
		$this->assertEquals('GET', $this->input->method(TRUE));
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$this->assertEquals('post', $this->input->method());
		$this->assertEquals('POST', $this->input->method(TRUE));
	}

	// --------------------------------------------------------------------

	public function test_method_without_request_method_without_deprecation()
	{
		unset($_SERVER['REQUEST_METHOD']);

		$errors = array();
		set_error_handler(function ($severity, $message) use (&$errors)
		{
			$errors[] = $severity.': '.$message;
			return TRUE;
		});

		try
		{
			$lower = $this->input->method();
			$upper = $this->input->method(TRUE);
		}
		catch (Exception $e)
		{
			restore_error_handler();
			$_SERVER['REQUEST_METHOD'] = 'GET';
			throw $e;
		}

		restore_error_handler();
		$_SERVER['REQUEST_METHOD'] = 'GET';

		$this->assertSame('', $lower);
		$this->assertSame('', $upper);
		$this->assertSame(array(), $errors);
	}

	// --------------------------------------------------------------------

	public function test_is_ajax_request()
	{
		$this->assertFalse($this->input->is_ajax_request());
		$_SERVER['HTTP_X_REQUESTED_WITH'] = 'test';
		$this->assertFalse($this->input->is_ajax_request());
		$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
		$this->assertTrue($this->input->is_ajax_request());
	}

	// --------------------------------------------------------------------

	public function test_input_stream()
	{
		$raw = new ReflectionProperty($this->input, '_raw_input_stream');
		if (PHP_VERSION_ID < 80100) { $raw->setAccessible(TRUE); }
		$raw->setValue($this->input, 'foo=bar&baz=qux&list[]=one&list[]=two&harm=Hello%2C+i+try+to+%3Cscript%3Ealert%28Hack%29%3B%3C%2Fscript%3E+your+site');

		$parsed = new ReflectionProperty($this->input, '_input_stream');
		if (PHP_VERSION_ID < 80100) { $parsed->setAccessible(TRUE); }
		$parsed->setValue($this->input, NULL);

		$this->assertSame('bar', $this->input->input_stream('foo'));
		$this->assertSame('qux', $this->input->input_stream('baz'));
		$this->assertSame(array('one', 'two'), $this->input->input_stream('list'));
		$this->assertNull($this->input->input_stream('missing'));
		$this->assertSame(
			'Hello, i try to <script>alert(Hack);</script> your site',
			$this->input->input_stream('harm')
		);
		$this->assertSame(
			'Hello, i try to [removed]alert&#40;Hack&#41;;[removed] your site',
			$this->input->input_stream('harm', TRUE)
		);
		$this->assertSame(
			array(
				'foo' => 'bar',
				'baz' => 'qux',
				'list' => array('one', 'two'),
				'harm' => 'Hello, i try to <script>alert(Hack);</script> your site'
			),
			$this->input->input_stream()
		);
	}

	// --------------------------------------------------------------------

	protected function _run_set_cookie_script($body, $legacy = FALSE)
	{
		$project_base = PROJECT_BASE;
		$config_source = "<?php\n\$config = array(\n"
			."    'allow_get_array' => TRUE,\n"
			."    'global_xss_filtering' => FALSE,\n"
			."    'csrf_protection' => FALSE,\n"
			."    'standardize_newlines' => FALSE,\n"
			."    'charset' => 'UTF-8',\n"
			."    'cookie_prefix' => 'cfg_',\n"
			."    'cookie_path' => '/',\n"
			."    'cookie_domain' => '',\n"
			."    'cookie_secure' => FALSE,\n"
			."    'cookie_httponly' => FALSE,\n"
			."    'cookie_samesite' => '',\n"
			."    'log_path' => '',\n"
			."    'log_threshold' => 0\n"
			.");";
		$legacy_stub = $legacy ? "function is_php(\$version) { return FALSE; }\n" : '';
		$script = <<<PHP
ini_set('display_errors', '1');
error_reporting(E_ALL);
{$legacy_stub}\$project_base = %s;
\$app_path = rtrim(sys_get_temp_dir(), '/\\\\').'/ci_input_'.uniqid('', TRUE);
mkdir(\$app_path.'/config', 0777, TRUE);
file_put_contents(\$app_path.'/config/config.php', %s);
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
\$input = new CI_Input();
{$body}
unlink(\$app_path.'/config/config.php');
rmdir(\$app_path.'/config');
is_dir(\$app_path.'/logs') && rmdir(\$app_path.'/logs');
rmdir(\$app_path);
PHP;
		$script = sprintf($script, var_export($project_base, TRUE), var_export($config_source, TRUE));
		return $this->run_php_cgi($script, array('REQUEST_METHOD' => 'GET'));
	}

	// --------------------------------------------------------------------

	public function test_set_cookie()
	{
		$response = $this->_run_set_cookie_script(<<<'PHP'
header('Set-Cookie: prior=1');
$input->set_cookie(array(
	'name' => 'foo',
	'value' => 'bar baz',
	'expire' => 3600,
	'path' => '/foo/bar',
	'domain' => 'example.com',
	'httponly' => TRUE,
	'samesite' => 'Strict'
));
$input->set_cookie('second', 'two');
PHP
		);

		if ($response === FALSE)
		{
			$this->markTestSkipped('php-cgi is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr'].$response['body']);
		$this->assertArrayHasKey('set-cookie', $response['headers']);
		$cookies = $response['headers']['set-cookie'];
		$this->assertCount(3, $cookies);
		$this->assertSame('prior=1', $cookies[0]);
		// PHP 7.3 encodes spaces as '+', while PHP 7.4+ uses rawurlencode() ('%20').
		$this->assertSame(1, preg_match('/^cfg_foo=bar(?:%20|\+)baz;/', $cookies[1]));
		$cookie = strtolower($cookies[1]);
		$this->assertStringContains('path=/foo/bar', $cookie);
		$this->assertStringContains('domain=example.com', $cookie);
		$this->assertStringContains('httponly', $cookie);
		$this->assertStringContains('samesite=strict', $cookie);
		$this->assertStringStartsWith('cfg_second=two;', $cookies[2]);
	}

	// --------------------------------------------------------------------

	public function test_set_cookie_null_value_without_deprecation()
	{
		$response = $this->_run_set_cookie_script(<<<'PHP'
$errors = array();
set_error_handler(function ($severity, $message) use (&$errors)
{
	$errors[] = $severity.': '.$message;
	return TRUE;
}, E_DEPRECATED);

$input->set_cookie('null_cookie', NULL);
$input->set_cookie(array(
	'name' => 'null_array_cookie',
	'value' => NULL,
	'expire' => 0,
	'path' => '/'
));

restore_error_handler();
echo json_encode($errors);
PHP
		);

		if ($response === FALSE)
		{
			$this->markTestSkipped('php-cgi is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr'].$response['body']);
		$this->assertSame('[]', trim($response['body']));
		$this->assertArrayHasKey('set-cookie', $response['headers']);
		$this->assertCount(2, $response['headers']['set-cookie']);
	}

	// --------------------------------------------------------------------

	public function test_set_cookie_prefix_and_cookie_array_order()
	{
		$response = $this->_run_set_cookie_script(<<<'PHP'
$input->set_cookie(array(
	'value' => 'value',
	'expire' => 0,
	'path' => '/',
	'prefix' => 'arr_',
	'samesite' => 'None',
	'secure' => TRUE,
	'httponly' => TRUE,
	'name' => 'ordered'
));
$input->set_cookie('auto', 'value');
PHP
		);

		if ($response === FALSE)
		{
			$this->markTestSkipped('php-cgi is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr'].$response['body']);
		$cookies = $response['headers']['set-cookie'];
		$this->assertCount(2, $cookies);
		$this->assertStringStartsWith('arr_ordered=value;', $cookies[0]);
		$this->assertStringContains('secure', strtolower($cookies[0]));
		$this->assertStringContains('HttpOnly', $cookies[0]);
		$this->assertStringContains('SameSite=None', $cookies[0]);
		$this->assertStringStartsWith('cfg_auto=value;', $cookies[1]);
	}

	// --------------------------------------------------------------------

	public function test_set_cookie_legacy_headers_and_array_order()
	{
		$response = $this->_run_set_cookie_script(<<<'PHP'
header('Set-Cookie: prior=1');
$input->set_cookie(array(
	'name' => 'foo',
	'value' => 'bar baz',
	'expire' => 3600,
	'path' => '/foo/bar',
	'domain' => 'example.com',
	'prefix' => 'leg_',
	'httponly' => TRUE,
	'samesite' => 'Strict'
));
$input->set_cookie('second', 'two');
PHP
		, TRUE);

		if ($response === FALSE)
		{
			$this->markTestSkipped('php-cgi is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr'].$response['body']);
		$cookies = $response['headers']['set-cookie'];
		$this->assertCount(3, $cookies);
		$this->assertSame('prior=1', $cookies[0]);
		$this->assertStringStartsWith('leg_foo=bar%20baz; Expires=', $cookies[1]);
		$this->assertStringContains('; Max-Age=', $cookies[1]);
		$this->assertStringContains('; Path=/foo/bar', $cookies[1]);
		$this->assertStringContains('; Domain=example.com', $cookies[1]);
		$this->assertStringContains('; HttpOnly', $cookies[1]);
		$this->assertStringEndsWith('; SameSite=Strict', $cookies[1]);
		$this->assertStringStartsWith('cfg_second=two; Expires=', $cookies[2]);
		$this->assertStringEndsWith('; SameSite=Lax', $cookies[2]);
	}

	// --------------------------------------------------------------------

	public function test_get_request_header()
	{
		$headers = new ReflectionProperty($this->input, 'headers');
		if (PHP_VERSION_ID < 80100) { $headers->setAccessible(TRUE); }
		$headers->setValue($this->input, array(
			'Content-Type' => 'application/json',
			'X-Custom-Header' => 'custom-value',
			'X-Untrusted' => "Hello <script>alert('Hack');</script>"
		));

		$this->assertSame('application/json', $this->input->get_request_header('Content-Type'));
		$this->assertSame('custom-value', $this->input->get_request_header('X-Custom-Header'));
		$this->assertSame('custom-value', $this->input->get_request_header('x-custom-header'));
		$this->assertNull($this->input->get_request_header('X-Missing'));
		$this->assertSame(
			"Hello <script>alert('Hack');</script>",
			$this->input->get_request_header('X-Untrusted')
		);
		$cleaned = $this->input->get_request_header('X-Untrusted', TRUE);
		$this->assertTrue(is_string($cleaned));
		$this->assertFalse(strpos($cleaned, '<script>') !== FALSE);
		$this->assertTrue(strpos($cleaned, '[removed]') !== FALSE);
	}

	// --------------------------------------------------------------------

	public function test_ip_address()
	{
		$this->input->ip_address = '127.0.0.1';
		$this->assertEquals('127.0.0.1', $this->input->ip_address());

		// 127.0.0.1 is set in our Bootstrap file
		$this->input->ip_address = FALSE;
		$this->assertEquals('127.0.0.1', $this->input->ip_address());

		// Invalid
		$_SERVER['REMOTE_ADDR'] = 'invalid_ip_address';
		$this->input->ip_address = FALSE; // reset cached value
		$this->assertEquals('0.0.0.0', $this->input->ip_address());

		$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

		// Proxy_ips tests
		$this->input->ip_address = FALSE;
		$this->ci_set_config('proxy_ips', '127.0.0.3, 127.0.0.4, 127.0.0.2');
		$_SERVER['HTTP_CLIENT_IP'] = '127.0.0.2';
		$this->assertEquals('127.0.0.1', $this->input->ip_address());

		// Invalid spoof
		$this->input->ip_address = FALSE;
		$this->ci_set_config('proxy_ips', 'invalid_ip_address');
		$_SERVER['HTTP_CLIENT_IP'] = 'invalid_ip_address';
		$this->assertEquals('127.0.0.1', $this->input->ip_address());

		$this->input->ip_address = FALSE;
		$this->ci_set_config('proxy_ips', 'http://foo/bar/baz, 127.0.0.1/1');
		$_SERVER['HTTP_CLIENT_IP'] = '127.0.0.1';
		$this->assertEquals('127.0.0.1', $this->input->ip_address());

		$this->input->ip_address = FALSE;
		$this->ci_set_config('proxy_ips', 'http://foo/bar/baz, 127.0.0.2');
		$_SERVER['HTTP_CLIENT_IP'] = '127.0.0.2';
		$_SERVER['REMOTE_ADDR'] = '127.0.0.2';
		$this->assertEquals('127.0.0.2', $this->input->ip_address());

		//IPv6
		$this->input->ip_address = FALSE;
		$this->ci_set_config('proxy_ips', 'FE80:0000:0000:0000:0202:B3FF:FE1E:8329/1, FE80:0000:0000:0000:0202:B3FF:FE1E:8300/2');
		$_SERVER['HTTP_CLIENT_IP'] = 'FE80:0000:0000:0000:0202:B3FF:FE1E:8300';
		$_SERVER['REMOTE_ADDR'] = 'FE80:0000:0000:0000:0202:B3FF:FE1E:8329';
		$this->assertEquals('FE80:0000:0000:0000:0202:B3FF:FE1E:8300', $this->input->ip_address());

		$this->input->ip_address = FALSE;
		$this->ci_set_config('proxy_ips', '0::/32');
		$_SERVER['HTTP_CLIENT_IP'] = '127.0.0.7';
		$_SERVER['REMOTE_ADDR'] = '0000:0000:0000:0000:0000:0000:0000:0001';
		$this->assertEquals('127.0.0.7', $this->input->ip_address());

		$this->input->ip_address = FALSE;
		$_SERVER['REMOTE_ADDR'] = '127.0.0.1'; // back to reality
	}

	// --------------------------------------------------------------------

	public function test_user_agent()
	{
		$_SERVER['HTTP_USER_AGENT'] = 'test';
		$this->assertEquals('test', $this->input->user_agent());

		$_SERVER['HTTP_USER_AGENT'] = "Hello, i try to <script>alert('Hack');</script> your site";
		$this->assertSame(
			"Hello, i try to [removed]alert&#40;'Hack'&#41;;[removed] your site",
			$this->input->user_agent(TRUE)
		);
		unset($_SERVER['HTTP_USER_AGENT']);
	}

	// --------------------------------------------------------------------

	public function test_clean_input_keys()
	{
		$method = new ReflectionMethod($this->input, '_clean_input_keys');
		if (PHP_VERSION_ID < 80100) { $method->setAccessible(TRUE); }

		$this->assertFalse($method->invoke($this->input, 'bad key'));
		$this->assertFalse($method->invoke($this->input, 'bad[key]'));
		$this->assertSame('valid-key_1:/a|b', $method->invoke($this->input, 'valid-key_1:/a|b'));
	}

	// --------------------------------------------------------------------

	public function test_clean_input_keys_disallowed_exits()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
ini_set('display_errors', '1');
error_reporting(E_ALL);
define('BASEPATH', {$project_base}.'system/');
define('APPPATH', {$project_base}.'application/');
define('SYSTEM_PATH', BASEPATH);
define('VIEWPATH', APPPATH.'views/');
define('ENVIRONMENT', 'testing');
require BASEPATH.'core/Common.php';
require BASEPATH.'core/Input.php';
class Input_test_Key_Cleaner extends CI_Input {
	public function __construct() {}
	public function clean(\$key, \$fatal) { return \$this->_clean_input_keys(\$key, \$fatal); }
}
\$input = new Input_test_Key_Cleaner();
\$input->clean('bad key', FALSE);
PHP;

		$response = $this->run_php_cgi($script);
		if ($response === FALSE)
		{
			$this->markTestSkipped('php-cgi is not available.');
		}

		$this->assertSame(7, $response['exit_code'], $response['stderr'].$response['body']);
		$this->assertSame(503, $response['status'], $response['raw'].$response['stderr']);
		$this->assertSame('Disallowed Key Characters.', $response['body']);
	}

	// --------------------------------------------------------------------

	public function test_magic_get()
	{
		$raw = new ReflectionProperty($this->input, '_raw_input_stream');
		if (PHP_VERSION_ID < 80100) { $raw->setAccessible(TRUE); }
		$raw->setValue($this->input, 'raw-data');

		$this->assertSame('raw-data', $this->input->raw_input_stream);

		$this->input->ip_address = '203.0.113.5';
		$this->assertSame('203.0.113.5', $this->input->ip_address);
		$this->assertNull($this->input->undefined_property);
	}

	// --------------------------------------------------------------------

	public function test_request_headers()
	{
		$_SERVER['CONTENT_TYPE'] = 'application/json';
		$_SERVER['HTTP_X_CUSTOM_HEADER'] = 'custom-value';
		$_SERVER['HTTP_X_HARM'] = "Hello, i try to <script>alert('Hack');</script> your site";

		$headers = $this->input->request_headers();

		$this->assertSame('application/json', $headers['Content-Type']);
		$this->assertSame('custom-value', $headers['X-Custom-Header']);
		$this->assertSame("Hello, i try to <script>alert('Hack');</script> your site", $headers['X-Harm']);

		$filtered = $this->input->request_headers(TRUE);
		$this->assertSame(
			"Hello, i try to [removed]alert&#40;'Hack'&#41;;[removed] your site",
			$filtered['X-Harm']
		);

		// Headers are cached after the first request_headers() call.
		$_SERVER['HTTP_X_CUSTOM_HEADER'] = 'changed-value';
		$cached = $this->input->request_headers();
		$this->assertSame('custom-value', $cached['X-Custom-Header']);

		unset($_SERVER['CONTENT_TYPE'], $_SERVER['HTTP_X_CUSTOM_HEADER'], $_SERVER['HTTP_X_HARM']);
	}

	// --------------------------------------------------------------------

	protected function _run_is_cli_request_script()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		return <<<PHP
ini_set('display_errors', '1');
error_reporting(E_ALL);
define('BASEPATH', {$project_base}.'system/');
define('APPPATH', {$project_base}.'application/');
define('SYSTEM_PATH', BASEPATH);
define('VIEWPATH', APPPATH.'views/');
define('ENVIRONMENT', 'testing');
require BASEPATH.'core/Common.php';
require BASEPATH.'core/Input.php';
class Input_test_Cli_Request extends CI_Input {
	public function __construct() {}
}
\$input = new Input_test_Cli_Request();
echo \$input->is_cli_request() ? 'cli' : 'web';
PHP;
	}

	// --------------------------------------------------------------------

	public function test_is_cli_request_cli()
	{
		$script = $this->_run_is_cli_request_script();
		$response = $this->run_php_cli($script);

		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$this->assertSame('cli', $response['output']);
	}

	// --------------------------------------------------------------------

	public function test_is_cli_request_web()
	{
		$script = $this->_run_is_cli_request_script();
		$response = $this->run_php_cgi($script);

		if ($response === FALSE)
		{
			$this->markTestSkipped('php-cgi is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr'].$response['body']);
		$this->assertSame('web', $response['body']);
	}

	// --------------------------------------------------------------------

	public function test_valid_ip_null_which_and_request_header_null_index()
	{
		$input = $this->input;

		$valid = $this->ci_call_without_php_errors(function () use ($input)
		{
			return $input->valid_ip('127.0.0.1', NULL);
		});
		$header = $this->ci_call_without_php_errors(function () use ($input)
		{
			return $input->get_request_header(NULL);
		});

		$this->assertTrue($valid);
		$this->assertNull($header);
	}

	// --------------------------------------------------------------------

	public function test_set_cookie_ignores_null_and_empty_names()
	{
		$response = $this->_run_set_cookie_script(<<<'PHP'
header('Set-Cookie: prior=1');
$input->set_cookie(NULL);
$input->set_cookie('');
$input->set_cookie(array('name' => NULL, 'value' => 'null_name'));
$input->set_cookie(array('name' => '', 'value' => 'empty_name'));
PHP
		);

		if ($response === FALSE)
		{
			$this->markTestSkipped('php-cgi is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr'].$response['body']);
		$this->assertSame('', (string) $response['body']);
		$this->assertArrayHasKey('set-cookie', $response['headers']);
		$this->assertSame(array('prior=1'), $response['headers']['set-cookie']);
	}

	// --------------------------------------------------------------------

	public function test_scalar_values_are_normalized_without_php_errors()
	{
		$input = $this->input;

		$result = $this->ci_call_without_php_errors(function () use ($input)
		{
			return array(
				'ipv4_flag' => $input->valid_ip('127.0.0.1', 123),
				'ipv6_flag' => $input->valid_ip('::1', 'IPv6'),
				'header_int' => $input->get_request_header(123),
				'header_false' => $input->get_request_header(FALSE),
				'header_zero' => $input->get_request_header(0)
			);
		});

		$this->assertTrue($result['ipv4_flag']);
		$this->assertTrue($result['ipv6_flag']);
		$this->assertNull($result['header_int']);
		$this->assertNull($result['header_false']);
		$this->assertNull($result['header_zero']);
	}

}
