<?php

/**
 * Session driver library unit test
 */
class Session_test extends CI_TestCase {

	protected $settings = array(
		'use_cookies' => 0,
		'use_only_cookies' => 0,
		'cache_limiter' => FALSE
	);
	protected $setting_vals = array();
	protected $cookie_vals;
	protected $session;

	/**
	 * Set up test framework
	 */
	public function set_up()
	{
return;
		// Override settings
		foreach ($this->settings as $name => $value) {
			$this->setting_vals[$name] = ini_get('session.'.$name);
			ini_set('session.'.$name, $value);
		}

		// Start with clean environment
		$this->cookie_vals = $_COOKIE;
		$_COOKIE = array();

		// Set subclass prefix to match our mock
		$this->ci_set_config('subclass_prefix', 'Mock_Libraries_');

		// Establish necessary support classes
		$ci = $this->ci_instance();
		$ldr = $this->ci_core_class('load');
		$ci->load = new $ldr();
		$ci->input = new Mock_Core_Input(NULL, NULL);

		// Make sure string helper is available
		$this->ci_vfs_clone('system/helpers/string_helper.php');

		// Attach session instance locally
		$config = array(
			'sess_encrypt_cookie' => FALSE,
			'sess_use_database' => FALSE,
			'sess_table_name' => '',
			'sess_expiration' => 7200,
			'sess_expire_on_close' => FALSE,
			'sess_match_ip' => FALSE,
			'sess_match_useragent' => TRUE,
			'sess_cookie_name' => 'ci_session',
			'cookie_path' => '',
			'cookie_domain' => '',
			'cookie_secure' => FALSE,
			'cookie_httponly' => FALSE,
			'sess_time_to_update' => 300,
			'time_reference' => 'local',
			'cookie_prefix' => '',
			'encryption_key' => 'foobar'
		);
		$this->session = new Mock_Libraries_Session($config);
	}

	/**
	 * Tear down test framework
	 */
	public function tear_down()
	{
return;
		// Restore environment
		if (session_id()) session_destroy();
		$_SESSION = array();
		$_COOKIE = $this->cookie_vals;

		// Restore settings
		foreach ($this->settings as $name => $value) {
			ini_set('session.'.$name, $this->setting_vals[$name]);
		}
	}

	/**
	 * Test set_userdata() function
	 */
	public function test_set_userdata()
	{
return;
		// Set userdata values for each driver
		$key1 = 'test1';
		$ckey2 = 'test2';
		$nkey2 = 'test3';
		$cmsg1 = 'Some test data';
		$cmsg2 = 42;
		$nmsg1 = 'Other test data';
		$nmsg2 = TRUE;
		$this->session->cookie->set_userdata($key1, $cmsg1);
		$this->session->set_userdata($ckey2, $cmsg2);
		$this->session->native->set_userdata($key1, $nmsg1);
		$this->session->set_userdata($nkey2, $nmsg2);

		// Verify independent messages
		$this->assertEquals($cmsg1, $this->session->cookie->userdata($key1));
		$this->assertEquals($nmsg1, $this->session->native->userdata($key1));

		// Verify pre-selected driver sets
		$this->assertEquals($cmsg2, $this->session->cookie->userdata($ckey2));
		$this->assertEquals($nmsg2, $this->session->native->userdata($nkey2));

		// Verify no crossover
		$this->assertNull($this->session->cookie->userdata($nkey2));
		$this->assertNull($this->session->native->userdata($ckey2));
	}

	/**
	 * Test the has_userdata() function
	 */
	public function test_has_userdata()
	{
return;
		// Set a userdata value for each driver
		$key = 'hastest';
		$cmsg = 'My test data';
		$this->session->cookie->set_userdata($key, $cmsg);
		$nmsg = 'Your test data';
		$this->session->native->set_userdata($key, $nmsg);

		// Verify values exist
		$this->assertTrue($this->session->cookie->has_userdata($key));
		$this->assertTrue($this->session->native->has_userdata($key));

		// Verify non-existent values
		$nokey = 'hasnot';
		$this->assertFalse($this->session->cookie->has_userdata($nokey));
		$this->assertFalse($this->session->native->has_userdata($nokey));
	}

	/**
	 * Test the all_userdata() function
	 */
	public function test_all_userdata()
	{
return;
		// Set a specific series of data for each driver
		$cdata = array(
			'one' => 'first',
			'two' => 'second',
			'three' => 'third',
			'foo' => 'bar',
			'bar' => 'baz'
		);
		$ndata = array(
			'one' => 'gold',
			'two' => 'silver',
			'three' => 'bronze',
			'foo' => 'baz',
			'bar' => 'foo'
		);
		$this->session->cookie->set_userdata($cdata);
		$this->session->native->set_userdata($ndata);

		// Make sure all values are present
		$call = $this->session->cookie->userdata();
		foreach ($cdata as $key => $value) {
			$this->assertEquals($value, $call[$key]);
		}
		$nall = $this->session->native->userdata();
		foreach ($ndata as $key => $value) {
			$this->assertEquals($value, $nall[$key]);
		}
	}

	/**
	 * Test the unset_userdata() function
	 */
	public function test_unset_userdata()
	{
return;
		// Set a userdata message for each driver
		$key = 'untest';
		$cmsg = 'Other test data';
		$this->session->cookie->set_userdata($key, $cmsg);
		$nmsg = 'Sundry test data';
		$this->session->native->set_userdata($key, $nmsg);

		// Verify independent messages
		$this->assertEquals($this->session->cookie->userdata($key), $cmsg);
		$this->assertEquals($this->session->native->userdata($key), $nmsg);

		// Unset them and verify absence
		$this->session->cookie->unset_userdata($key);
		$this->session->native->unset_userdata($key);
		$this->assertNull($this->session->cookie->userdata($key));
		$this->assertNull($this->session->native->userdata($key));
	}

	/**
	 * Test the flashdata() functions
	 */
	public function test_flashdata()
	{
return;
		// Set flashdata message for each driver
		$key = 'fltest';
		$cmsg = 'Some flash data';
		$this->session->cookie->set_flashdata($key, $cmsg);
		$nmsg = 'Other flash data';
		$this->session->native->set_flashdata($key, $nmsg);

		// Simulate page reload
		$this->session->cookie->reload();
		$this->session->native->reload();

		// Verify independent messages
		$this->assertEquals($cmsg, $this->session->cookie->flashdata($key));
		$this->assertEquals($nmsg, $this->session->native->flashdata($key));

		// Simulate next page reload
		$this->session->cookie->reload();
		$this->session->native->reload();

		// Verify absence of messages
		$this->assertNull($this->session->cookie->flashdata($key));
		$this->assertNull($this->session->native->flashdata($key));
	}

	/**
	 * Test the keep_flashdata() function
	 */
	public function test_keep_flashdata()
	{
return;
		// Set flashdata message for each driver
		$key = 'kfltest';
		$cmsg = 'My flash data';
		$this->session->cookie->set_flashdata($key, $cmsg);
		$nmsg = 'Your flash data';
		$this->session->native->set_flashdata($key, $nmsg);

		// Simulate page reload and verify independent messages
		$this->session->cookie->reload();
		$this->session->native->reload();
		$this->assertEquals($cmsg, $this->session->cookie->flashdata($key));
		$this->assertEquals($nmsg, $this->session->native->flashdata($key));

		// Keep messages
		$this->session->cookie->keep_flashdata($key);
		$this->session->native->keep_flashdata($key);

		// Simulate next page reload and verify message persistence
		$this->session->cookie->reload();
		$this->session->native->reload();
		$this->assertEquals($cmsg, $this->session->cookie->flashdata($key));
		$this->assertEquals($nmsg, $this->session->native->flashdata($key));

		// Simulate next page reload and verify absence of messages
		$this->session->cookie->reload();
		$this->session->native->reload();
		$this->assertNull($this->session->cookie->flashdata($key));
		$this->assertNull($this->session->native->flashdata($key));
	}

	public function test_keep_flashdata_with_array()
	{
return;
		// Set flashdata array for each driver
		$cdata = array(
			'one' => 'first',
			'two' => 'second',
			'three' => 'third',
			'foo' => 'bar',
			'bar' => 'baz'
		);
		$ndata = array(
			'one' => 'gold',
			'two' => 'silver',
			'three' => 'bronze',
			'foo' => 'baz',
			'bar' => 'foo'
		);
		$kdata = array(
			'one',
			'two',
			'three',
			'foo',
			'bar'
		);
		$this->session->cookie->set_flashdata($cdata);
		$this->session->native->set_flashdata($ndata);

		// Simulate page reload and verify independent messages
		$this->session->cookie->reload();
		$this->session->native->reload();
		$this->assertEquals($cdata, $this->session->cookie->flashdata());
		$this->assertEquals($ndata, $this->session->native->flashdata());

		// Keep messages
		$this->session->cookie->keep_flashdata($kdata);
		$this->session->native->keep_flashdata($kdata);

		// Simulate next page reload and verify message persistence
		$this->session->cookie->reload();
		$this->session->native->reload();
		$this->assertEquals($cdata, $this->session->cookie->flashdata());
		$this->assertEquals($ndata, $this->session->native->flashdata());

		// Simulate next page reload and verify absence of messages
		$this->session->cookie->reload();
		$this->session->native->reload();
		$this->assertEmpty($this->session->cookie->flashdata());
		$this->assertEmpty($this->session->native->flashdata());
	}

	/**
	 * Test the all_flashdata() function
	 */
	public function test_all_flashdata()
	{
return;
		// Set a specific series of data for each driver
		$cdata = array(
			'one' => 'first',
			'two' => 'second',
			'three' => 'third',
			'foo' => 'bar',
			'bar' => 'baz'
		);
		$ndata = array(
			'one' => 'gold',
			'two' => 'silver',
			'three' => 'bronze',
			'foo' => 'baz',
			'bar' => 'foo'
		);
		$this->session->cookie->set_flashdata($cdata);
		$this->session->native->set_flashdata($ndata);

		// Simulate page reload and make sure all values are present
		$this->session->cookie->reload();
		$this->session->native->reload();
		$this->assertEquals($cdata, $this->session->cookie->flashdata());
		$this->assertEquals($ndata, $this->session->native->flashdata());
	}

	/**
	 * Test the tempdata() functions
	 */
	public function test_set_tempdata()
	{
return;
		// Set tempdata message for each driver - 1 second timeout
		$key = 'tmptest';
		$cmsg = 'Some temp data';
		$this->session->cookie->set_tempdata($key, $cmsg, 1);
		$nmsg = 'Other temp data';
		$this->session->native->set_tempdata($key, $nmsg, 1);

		// Simulate page reload and verify independent messages
		$this->session->cookie->reload();
		$this->session->native->reload();
		$this->assertEquals($cmsg, $this->session->cookie->tempdata($key));
		$this->assertEquals($nmsg, $this->session->native->tempdata($key));

		// Wait 2 seconds, simulate page reload and verify message absence
		sleep(2);
		$this->session->cookie->reload();
		$this->session->native->reload();
		$this->assertNull($this->session->cookie->tempdata($key));
		$this->assertNull($this->session->native->tempdata($key));
	}

	/**
	 * Test the unset_tempdata() function
	 */
	public function test_unset_tempdata()
	{
return;
		// Set tempdata message for each driver - 1 second timeout
		$key = 'utmptest';
		$cmsg = 'My temp data';
		$this->session->cookie->set_tempdata($key, $cmsg, 1);
		$nmsg = 'Your temp data';
		$this->session->native->set_tempdata($key, $nmsg, 1);

		// Verify independent messages
		$this->assertEquals($cmsg, $this->session->cookie->tempdata($key));
		$this->assertEquals($nmsg, $this->session->native->tempdata($key));

		// Unset data and verify message absence
		$this->session->cookie->unset_tempdata($key);
		$this->session->native->unset_tempdata($key);
		$this->assertNull($this->session->cookie->tempdata($key));
		$this->assertNull($this->session->native->tempdata($key));
	}

	/**
	 * Test the sess_regenerate() function
	 */
	public function test_sess_regenerate()
	{
return;
		// Get current session id, regenerate, and compare
		// Cookie driver
		$oldid = $this->session->cookie->userdata('session_id');
		$this->session->cookie->sess_regenerate();
		$newid = $this->session->cookie->userdata('session_id');
		$this->assertNotEquals($oldid, $newid);

		// Native driver - bug #55267 (https://bugs.php.net/bug.php?id=55267) prevents testing this
		// $oldid = session_id();
		// $this->session->native->sess_regenerate();
		// $oldid = session_id();
		// $this->assertNotEquals($oldid, $newid);
	}

	/**
	 * Test the sess_destroy() function
	 */
	public function test_sess_destroy()
	{
return;
		// Set a userdata message, destroy session, and verify absence
		$key = 'dsttest';
		$msg = 'More test data';

		// Cookie driver
		$this->session->cookie->set_userdata($key, $msg);
		$this->assertEquals($msg, $this->session->cookie->userdata($key));
		$this->session->cookie->sess_destroy();
		$this->assertNull($this->session->cookie->userdata($key));

		// Native driver
		$this->session->native->set_userdata($key, $msg);
		$this->assertEquals($msg, $this->session->native->userdata($key));
		$this->session->native->sess_destroy();
		$this->assertNull($this->session->native->userdata($key));
	}

	// --------------------------------------------------------------------

	protected function _run_session_driver_script($legacy = FALSE)
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$legacy_stub = $legacy
			? "function is_php(\$version) { return FALSE; }\n"
			: "function is_php(\$version) { return version_compare(PHP_VERSION, \$version, '>='); }\n";
		$script = <<<PHP
ini_set('display_errors', '0');
error_reporting(E_ALL & ~E_DEPRECATED);
{$legacy_stub}\$project_base = {$project_base};
define('BASEPATH', \$project_base.'system/');
require_once BASEPATH.'libraries/Session/Session_driver.php';
class Test_Session_Cookie_Driver extends CI_Session_driver {
	public function destroy_cookie()
	{
		return \$this->_cookie_destroy();
	}
}
header('Set-Cookie: prior=1');
\$config = array(
	'cookie_name' => 'ci_session',
	'cookie_path' => '/foo/bar',
	'cookie_domain' => 'example.com',
	'cookie_secure' => TRUE,
	'cookie_samesite' => 'Strict'
);
\$driver = new Test_Session_Cookie_Driver(\$config);
\$result = \$driver->destroy_cookie();
echo 'result='.var_export(\$result, TRUE);
PHP;
		return $this->run_php_cgi($script, array('REQUEST_METHOD' => 'GET'));
	}

	// --------------------------------------------------------------------

	public function test_session_driver_cookie_destroy_legacy_preserves_headers()
	{
		$response = $this->_run_session_driver_script(TRUE);

		if ($response === FALSE)
		{
			$this->markTestSkipped('php-cgi is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$this->assertSame('result=NULL', $response['body']);

		$this->assertArrayHasKey('set-cookie', $response['headers']);
		$cookies = $response['headers']['set-cookie'];
		$this->assertCount(2, $cookies);
		$this->assertSame('prior=1', $cookies[0]);
		$this->assertStringStartsWith('ci_session=; Expires=', $cookies[1]);
		$this->assertStringContainsString('; Max-Age=-1; Path=/foo/bar; Domain=example.com; Secure; HttpOnly; SameSite=Strict', $cookies[1]);
	}

	// --------------------------------------------------------------------

	public function test_session_driver_cookie_destroy_modern_preserves_headers()
	{
		$response = $this->_run_session_driver_script(FALSE);

		if ($response === FALSE)
		{
			$this->markTestSkipped('php-cgi is not available.');
		}

		if (version_compare(PHP_VERSION, '7.3.0', '<'))
		{
			$this->markTestSkipped('Array setcookie() requires PHP 7.3+.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$this->assertSame('result=true', strtolower($response['body']));

		$this->assertArrayHasKey('set-cookie', $response['headers']);
		$cookies = $response['headers']['set-cookie'];
		$this->assertCount(2, $cookies);
		$this->assertSame('prior=1', $cookies[0]);
		$this->assertStringStartsWith('ci_session=', $cookies[1]);
		$this->assertStringContainsString('path=/foo/bar', $cookies[1]);
		$this->assertStringContainsString('domain=example.com', $cookies[1]);
		$this->assertStringContainsString('secure', strtolower($cookies[1]));
		$this->assertStringContainsString('HttpOnly', $cookies[1]);
		$this->assertStringContainsString('SameSite=Strict', $cookies[1]);
	}

	// --------------------------------------------------------------------

	public function test_session_constructor_legacy_cookie_header_preserves_headers()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$session_id = '0123456789abcdef0123456789abcdef01234567';
		$script = <<<PHP
ini_set('display_errors', '0');
error_reporting(E_ALL & ~E_DEPRECATED);
function is_php(\$version) { return FALSE; }
\$project_base = {$project_base};
\$app_path = rtrim(sys_get_temp_dir(), '/\\\\').'/ci_session_'.uniqid('', TRUE);
mkdir(\$app_path.'/config', 0777, TRUE);
mkdir(\$app_path.'/sessions', 0777, TRUE);
\$config = array(
	'sess_driver' => 'files',
	'sess_expiration' => 7200,
	'sess_expire_on_close' => FALSE,
	'sess_cookie_name' => 'ci_session',
	'cookie_path' => '/foo/bar',
	'cookie_domain' => 'example.com',
	'cookie_secure' => FALSE,
	'sess_samesite' => 'Strict',
	'sess_match_ip' => FALSE,
	'sess_save_path' => \$app_path.'/sessions',
	'sess_time_to_update' => 0,
	'sess_regenerate_destroy' => FALSE,
	'subclass_prefix' => 'MY_',
	'encryption_key' => '',
	'base_url' => 'http://example.com/',
	'index_page' => 'index.php',
	'log_path' => \$app_path.'/logs/',
	'log_threshold' => 0
);
file_put_contents(\$app_path.'/config/config.php', '<?php \$config = '.var_export(\$config, TRUE).';');
file_put_contents(\$app_path.'/sessions/ci_session{$session_id}', 'foo|s:3:"bar";');
define('BASEPATH', \$project_base.'system/');
define('APPPATH', \$app_path.'/');
define('SYSTEM_PATH', BASEPATH);
define('VIEWPATH', APPPATH.'views/');
define('ENVIRONMENT', 'development');
defined('MB_ENABLED') OR define('MB_ENABLED', FALSE);
defined('ICONV_ENABLED') OR define('ICONV_ENABLED', FALSE);
defined('UTF8_ENABLED') OR define('UTF8_ENABLED', FALSE);
\$_COOKIE['ci_session'] = '{$session_id}';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
require_once BASEPATH.'core/Common.php';
require_once BASEPATH.'libraries/Session/Session.php';
header('Set-Cookie: prior=1');
\$session = new CI_Session();
session_write_close();
unlink(\$app_path.'/sessions/ci_session{$session_id}');
unlink(\$app_path.'/config/config.php');
rmdir(\$app_path.'/config');
rmdir(\$app_path.'/sessions');
rmdir(\$app_path);
echo 'session='.\$session->userdata('foo');
PHP;
		$response = $this->run_php_cgi($script, array(
			'REQUEST_METHOD' => 'GET',
			'HTTP_COOKIE' => 'ci_session='.$session_id,
			'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest'
		));

		if ($response === FALSE)
		{
			$this->markTestSkipped('php-cgi is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$this->assertSame('session=bar', $response['body']);

		$this->assertArrayHasKey('set-cookie', $response['headers']);
		$cookies = $response['headers']['set-cookie'];
		$found = FALSE;
		foreach ($cookies as $cookie)
		{
			if (strpos($cookie, 'ci_session='.$session_id) === 0)
			{
				$found = TRUE;
				$this->assertStringContainsString('; Path=/foo/bar', $cookie);
				$this->assertStringContainsString('; Domain=example.com', $cookie);
				$this->assertStringContainsString('; HttpOnly; SameSite=Strict', $cookie);
			}
		}

		$this->assertTrue($found, implode(' | ', $cookies));
		$this->assertSame('prior=1', $cookies[0]);
	}

	// --------------------------------------------------------------------

	protected function _redis_driver_config($save_path)
	{
		require_once SYSTEM_PATH.'libraries/Session/CI_Session_driver_interface.php';
		require_once SYSTEM_PATH.'libraries/Session/Session_driver.php';
		require_once SYSTEM_PATH.'libraries/Session/drivers/Session_redis_driver.php';

		$params = array('save_path' => $save_path, 'match_ip' => FALSE);
		$driver = new CI_Session_redis_driver($params);
		$reflection = new ReflectionClass($driver);
		$config = $reflection->getProperty('_config');
		$config->setAccessible(TRUE);

		return $config->getValue($driver);
	}

	// --------------------------------------------------------------------

	public function test_redis_driver_timeout_defaults_to_float()
	{
		$config = $this->_redis_driver_config('tcp://127.0.0.1:6379?database=1&prefix=ci:');

		$this->assertSame('127.0.0.1', $config['save_path']['host']);
		$this->assertSame('6379', $config['save_path']['port']);
		$this->assertSame(1, $config['save_path']['database']);
		$this->assertSame(0.0, $config['save_path']['timeout']);
		$this->assertTrue(is_float($config['save_path']['timeout']));
	}

	// --------------------------------------------------------------------

	public function test_redis_driver_explicit_timeout_is_float()
	{
		$config = $this->_redis_driver_config('tcp://127.0.0.1:6379?timeout=1.5&prefix=ci:');

		$this->assertSame(1.5, $config['save_path']['timeout']);
		$this->assertTrue(is_float($config['save_path']['timeout']));
	}
}
