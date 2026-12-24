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
ini_set('display_errors', '1');
error_reporting(E_ALL);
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
		$this->assertStringContains('; Max-Age=-1; Path=/foo/bar; Domain=example.com; Secure; HttpOnly; SameSite=Strict', $cookies[1]);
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
		$this->assertStringContains('path=/foo/bar', $cookies[1]);
		$this->assertStringContains('domain=example.com', $cookies[1]);
		$this->assertStringContains('secure', strtolower($cookies[1]));
		$this->assertStringContains('HttpOnly', $cookies[1]);
		$this->assertStringContains('SameSite=Strict', $cookies[1]);
	}

	// --------------------------------------------------------------------

	public function test_session_constructor_legacy_cookie_header_preserves_headers()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$session_id = '0123456789abcdef0123456789abcdef01234567';
		$script = <<<PHP
ini_set('display_errors', '1');
error_reporting(E_ALL);
function is_php(\$version)
{
	if (\$version === '7.3' && version_compare(PHP_VERSION, '7.3', '>='))
	{
		return FALSE;
	}
	if (\$version === '8.0' && version_compare(PHP_VERSION, '8.0', '>='))
	{
		return FALSE;
	}
	return version_compare(PHP_VERSION, \$version, '>=');
}
\$project_base = {$project_base};
\$app_path = rtrim(sys_get_temp_dir(), '/\\\\').'/ci_session_'.uniqid('', TRUE);
function ci_session_test_cleanup(\$path)
{
	if ( ! is_dir(\$path))
	{
		return;
	}
	foreach (scandir(\$path) as \$entry)
	{
		if (\$entry === '.' OR \$entry === '..')
		{
			continue;
		}
		\$entry_path = \$path.DIRECTORY_SEPARATOR.\$entry;
		if (is_dir(\$entry_path))
		{
			ci_session_test_cleanup(\$entry_path);
		}
		else
		{
			unlink(\$entry_path);
		}
	}
	rmdir(\$path);
}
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
ci_session_test_cleanup(\$app_path);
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
				$this->assertStringContains('; Path=/foo/bar', $cookie);
				$this->assertStringContains('; Domain=example.com', $cookie);
				$this->assertStringContains('; HttpOnly; SameSite=Strict', $cookie);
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

	public function test_files_driver_accepts_prefixed_save_path()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<'PHP'
ini_set('display_errors', '1');
error_reporting(E_ALL);
define('BASEPATH', __PROJECT_BASE__.'system/');
function is_php($version) { return version_compare(PHP_VERSION, $version, '>='); }
function log_message($level, $message) { return TRUE; }
require_once BASEPATH.'libraries/Session/CI_Session_driver_interface.php';
require_once BASEPATH.'libraries/Session/Session_driver.php';
require_once BASEPATH.'libraries/Session/drivers/Session_files_driver.php';
$base = rtrim(sys_get_temp_dir(), '/\\').DIRECTORY_SEPARATOR.'ci_session_'.uniqid('', TRUE);
$output = array();
foreach (array('3;600;'.$base.'/', '2;'.$base.'/', $base.'/') as $save_path)
{
	$params = array(
		'save_path' => $save_path,
		'match_ip' => FALSE,
		'cookie_name' => 'ci_session',
		'_sid_regexp' => '/^[a-zA-Z0-9,-]{22,256}$/'
	);
	$driver = new CI_Session_files_driver($params);
	$reflection = new ReflectionClass($driver);
	$config_property = $reflection->getProperty('_config');
	$config_property->setAccessible(TRUE);
	$config = $config_property->getValue($driver);
	$open = $driver->open('3;600;'.$base.'/', 'ci_session');
	$file_path_property = $reflection->getProperty('_file_path');
	$file_path_property->setAccessible(TRUE);
	$output[] = implode('|', array(
		$config['save_path'],
		ini_get('session.save_path'),
		($open === TRUE OR $open === 0) ? 'ok' : 'fail',
		$file_path_property->getValue($driver)
	));
}
ini_set('session.save_path', '3;600;'.$base.'/');
$params = array('match_ip' => FALSE, 'cookie_name' => 'ci_session', '_sid_regexp' => '/^[a-zA-Z0-9,-]{22,256}$/');
$driver = new CI_Session_files_driver($params);
$reflection = new ReflectionClass($driver);
$config_property = $reflection->getProperty('_config');
$config_property->setAccessible(TRUE);
$config = $config_property->getValue($driver);
$output[] = $config['save_path'];
if (is_dir($base)) { rmdir($base); }
echo json_encode($output);
PHP;
		$script = str_replace('__PROJECT_BASE__', $project_base, $script);

		$response = $this->run_php_cli($script);
		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$base = '';
		$lines = json_decode($response['output'], TRUE);
		$this->assertTrue(is_array($lines), $response['output'].$response['stderr']);
		$this->assertCount(4, $lines);
		foreach (array_slice($lines, 0, 3) as $line)
		{
			$parts = explode('|', $line);
			$this->assertCount(4, $parts);
			$base = $parts[0];
			$this->assertSame($base, $parts[1]);
			$this->assertSame('ok', $parts[2]);
			$this->assertSame($base.DIRECTORY_SEPARATOR.'ci_session', $parts[3]);
		}
		$this->assertSame($base, $lines[3]);
	}

	// --------------------------------------------------------------------

	public function test_redis_driver_timeout_defaults_to_float()
	{
		$config = $this->_redis_driver_config('tcp://127.0.0.1?database=1&prefix=ci:');

		$this->assertSame('127.0.0.1', $config['save_path']['host']);
		$this->assertSame(6379, $config['save_path']['port']);
		$this->assertTrue(is_int($config['save_path']['port']));
		$this->assertSame(1, $config['save_path']['database']);
		$this->assertSame(0.0, $config['save_path']['timeout']);
		$this->assertTrue(is_float($config['save_path']['timeout']));
	}

	// --------------------------------------------------------------------

	public function test_redis_driver_unix_socket_default_port_and_timeout()
	{
		$config = $this->_redis_driver_config('/var/run/redis/redis.sock?prefix=ci:');

		$this->assertSame('/var/run/redis/redis.sock', $config['save_path']['host']);
		$this->assertSame(0, $config['save_path']['port']);
		$this->assertTrue(is_int($config['save_path']['port']));
		$this->assertSame(0.0, $config['save_path']['timeout']);
		$this->assertTrue(is_float($config['save_path']['timeout']));
	}

	// --------------------------------------------------------------------

	public function test_redis_driver_explicit_timeout_is_float()
	{
		$config = $this->_redis_driver_config('tcp://127.0.0.1:6380?timeout=1.5&prefix=ci:');

		$this->assertSame(6380, $config['save_path']['port']);
		$this->assertTrue(is_int($config['save_path']['port']));
		$this->assertSame(1.5, $config['save_path']['timeout']);
		$this->assertTrue(is_float($config['save_path']['timeout']));
	}

	// --------------------------------------------------------------------

	public function test_redis_driver_invalid_save_path_is_cleared()
	{
		$config = $this->_redis_driver_config(':::');

		$this->assertNull($config['save_path']);
	}

	// --------------------------------------------------------------------

	public function test_redis_driver_fake_client_lifecycle()
	{
		if (extension_loaded('redis'))
		{
			$this->markTestSkipped('Redis extension is loaded; cannot stub the Redis class.');
		}

		$script = str_replace('__PROJECT_BASE__', var_export(PROJECT_BASE, TRUE), <<<'PHP'
ini_set('display_errors', '1');
error_reporting(E_ALL);
define('BASEPATH', __PROJECT_BASE__.'system/');
function is_php($version) { return version_compare(PHP_VERSION, $version, '>='); }
$GLOBALS['logs'] = array();
function log_message($level, $message)
{
	$GLOBALS['logs'][] = $level.':'.$message;
	return TRUE;
}
class RedisException extends Exception {}
class Redis {

	public static $instance;
	public static $calls = array();
	public $data = array();

	public function __construct()
	{
		self::$instance = $this;
	}

	protected function behavior($name, $default)
	{
		return isset($GLOBALS['redis_behavior'][$name]) ? $GLOBALS['redis_behavior'][$name] : $default;
	}

	public function connect($host, $port, $timeout)
	{
		self::$calls[] = array('connect', $host, $port, $timeout);
		return $this->behavior('connect', TRUE);
	}

	public function auth($password)
	{
		self::$calls[] = array('auth', $password);
		return $this->behavior('auth', TRUE);
	}

	public function select($database)
	{
		self::$calls[] = array('select', $database);
		return $this->behavior('select', TRUE);
	}

	public function get($key)
	{
		self::$calls[] = array('get', $key);
		return array_key_exists($key, $this->data) ? $this->data[$key] : FALSE;
	}

	public function set($key, $value, $ttl = NULL)
	{
		self::$calls[] = array('set', $key, is_array($ttl) ? 'options' : $ttl);
		if (is_array($ttl))
		{
			return $this->behavior('set_nx', TRUE);
		}

		if ( ! $this->behavior('set', TRUE))
		{
			return FALSE;
		}

		$this->data[$key] = $value;
		return TRUE;
	}

	public function setex($key, $ttl, $value)
	{
		self::$calls[] = array('setex', $key, $ttl);
		if ( ! $this->behavior('setex', TRUE))
		{
			return FALSE;
		}

		$this->data[$key] = $value;
		return TRUE;
	}

	public function setTimeout($key, $ttl)
	{
		self::$calls[] = array('expire', $key, $ttl);
		return $this->behavior('expire', TRUE);
	}

	public function expire($key, $ttl)
	{
		return $this->setTimeout($key, $ttl);
	}

	public function delete($key)
	{
		self::$calls[] = array('delete', $key);
		return $this->behavior('delete', 1);
	}

	public function del($key)
	{
		return $this->delete($key);
	}

	public function ttl($key)
	{
		self::$calls[] = array('ttl', $key);
		return $this->behavior('ttl', -2);
	}

	public function exists($key)
	{
		self::$calls[] = array('exists', $key);
		return isset($this->data[$key]) ? 1 : 0;
	}

	public function ping()
	{
		self::$calls[] = array('ping');
		if ($this->behavior('ping_throw', FALSE))
		{
			throw new RedisException('connection lost');
		}

		return $this->behavior('ping', '+PONG');
	}

	public function close()
	{
		self::$calls[] = array('close');
		return $this->behavior('close', TRUE);
	}
}
require BASEPATH.'libraries/Session/CI_Session_driver_interface.php';
require BASEPATH.'libraries/Session/Session_driver.php';
require BASEPATH.'libraries/Session/drivers/Session_redis_driver.php';
function make_driver($overrides = array())
{
	$params = array(
		'save_path' => 'tcp://127.0.0.1:6379?auth=secret&database=2&timeout=1.5&prefix=ci:',
		'match_ip' => FALSE,
		'expiration' => 7200,
		'cookie_name' => 'ci_session',
		'cookie_path' => '/',
		'cookie_domain' => '',
		'cookie_secure' => FALSE,
		'cookie_samesite' => 'Lax'
	);
	foreach ($overrides as $key => $value)
	{
		$params[$key] = $value;
	}
	return new CI_Session_redis_driver($params);
}
function prop_value($object, $name)
{
	$reflection = new ReflectionClass($object);
	$property = $reflection->getProperty($name);
	$property->setAccessible(TRUE);
	return $property->getValue($object);
}
function norm($value)
{
	if ($value === TRUE || $value === 0)
	{
		return 'success';
	}
	if ($value === FALSE || $value === -1)
	{
		return 'failure';
	}
	return 'other';
}
function has_log($needle)
{
	foreach ($GLOBALS['logs'] as $line)
	{
		if (strpos($line, $needle) !== FALSE)
		{
			return TRUE;
		}
	}
	return FALSE;
}
$GLOBALS['redis_behavior'] = array();
$results = array();

$GLOBALS['logs'] = array();
$empty = make_driver(array('save_path' => ''));
$results['empty_construct_log'] = has_log('No Redis save path configured');
$results['open_empty'] = norm($empty->open('', 'name'));

$GLOBALS['logs'] = array();
$invalid = make_driver(array('save_path' => ':::'));
$results['invalid_construct_log'] = has_log('Invalid Redis save path format');
$invalid_config = prop_value($invalid, '_config');
$results['invalid_config_save_path'] = $invalid_config['save_path'];
$results['open_invalid'] = norm($invalid->open('', 'name'));

$_SERVER['REMOTE_ADDR'] = '10.1.2.3';
$ip_driver = make_driver(array('save_path' => '127.0.0.1:6379', 'match_ip' => TRUE));
$results['match_ip_prefix'] = prop_value($ip_driver, '_key_prefix');

$parsed = make_driver();
$config = prop_value($parsed, '_config');
$results['parsed'] = $config['save_path'];
$results['prefix'] = prop_value($parsed, '_key_prefix');

$GLOBALS['redis_behavior'] = array('connect' => FALSE);
$GLOBALS['logs'] = array();
$connect_fail = make_driver();
$results['open_connect_fail'] = norm($connect_fail->open('', 'name'));
$results['connect_fail_log'] = has_log('Unable to connect to Redis');

$GLOBALS['redis_behavior'] = array('auth' => FALSE);
$GLOBALS['logs'] = array();
$auth_fail = make_driver();
$results['open_auth_fail'] = norm($auth_fail->open('', 'name'));
$results['auth_fail_log'] = has_log('Unable to authenticate');

$GLOBALS['redis_behavior'] = array('select' => FALSE);
$GLOBALS['logs'] = array();
$select_fail = make_driver();
$results['open_select_fail'] = norm($select_fail->open('', 'name'));
$results['select_fail_log'] = has_log('Unable to select Redis database with index 2');

$GLOBALS['redis_behavior'] = array();
Redis::$calls = array();
$driver = make_driver();
$results['open_success'] = norm($driver->open('', 'name'));
$results['open_calls'] = Redis::$calls;
$redis = Redis::$instance;

$redis->data['ci:abc'] = 'foo|s:3:"bar";';
$results['read_existing'] = $driver->read('abc');
$results['read_existing_again'] = $driver->read('abc');
$results['read_missing'] = $driver->read('missing');
$driver->read('abc');
$results['write_same'] = norm($driver->write('abc', 'foo|s:3:"bar";'));
$results['write_changed'] = norm($driver->write('abc', 'changed'));
$results['written_data'] = $redis->data['ci:abc'];
$GLOBALS['redis_behavior']['set'] = FALSE;
$results['write_set_fail'] = norm($driver->write('abc', 'changed-again'));
$GLOBALS['redis_behavior']['set'] = TRUE;
$GLOBALS['logs'] = array();
$GLOBALS['redis_behavior']['delete'] = 0;
$results['write_regenerate_release_fail'] = norm($driver->write('newid', 'changed'));
$results['release_fail_log'] = has_log('Error while trying to free lock');
$GLOBALS['redis_behavior']['delete'] = 1;
$results['write_regenerate_success'] = norm($driver->write('newid', 'changed'));
$results['newid_data'] = $redis->data['ci:newid'];

$results['update_timestamp'] = $driver->updateTimestamp('abc', 'unused');
$GLOBALS['redis_behavior']['expire'] = FALSE;
$results['update_timestamp_fail'] = $driver->updateTimestamp('abc', 'unused');
$GLOBALS['redis_behavior']['expire'] = TRUE;
$results['validate_existing'] = $driver->validateId('abc');
$results['validate_missing'] = $driver->validateId('does-not-exist');

$no_redis = make_driver();
$results['write_no_redis'] = norm($no_redis->write('abc', 'data'));
$results['destroy_no_redis'] = norm($no_redis->destroy('abc'));
$results['close_no_redis'] = norm($no_redis->close());
$results['gc'] = norm($driver->gc(60));
$GLOBALS['logs'] = array();
$results['destroy_existing'] = norm($driver->destroy('newid'));
$GLOBALS['redis_behavior']['delete'] = 0;
$GLOBALS['logs'] = array();
$results['destroy_missing_result'] = norm($driver->destroy('newid'));
$results['destroy_missing_log'] = has_log('expected to return 1');
$GLOBALS['redis_behavior']['delete'] = 1;

$GLOBALS['redis_behavior'] = array('setex' => FALSE);
$GLOBALS['logs'] = array();
$lock_driver = make_driver();
$lock_driver->open('', 'name');
$results['lock_fail'] = norm($lock_driver->read('locked'));
$results['lock_fail_log'] = has_log('Error while trying to obtain lock');
$GLOBALS['redis_behavior']['setex'] = TRUE;
$GLOBALS['redis_behavior']['ttl'] = -1;
$GLOBALS['logs'] = array();
$results['lock_override'] = $lock_driver->read('overridden');
$results['lock_override_log'] = has_log('had no TTL, overriding');
$GLOBALS['redis_behavior']['ttl'] = -2;

$GLOBALS['redis_behavior'] = array('close' => FALSE);
$close_fail = make_driver();
$close_fail->open('', 'name');
$results['close_fail'] = norm($close_fail->close());
$GLOBALS['redis_behavior'] = array('ping' => '-ERR');
$close_ping = make_driver();
$close_ping->open('', 'name');
$results['close_bad_ping'] = norm($close_ping->close());
$GLOBALS['redis_behavior'] = array('ping_throw' => TRUE);
$GLOBALS['logs'] = array();
$close_throw = make_driver();
$close_throw->open('', 'name');
$results['close_exception'] = norm($close_throw->close());
$results['close_exception_log'] = has_log('Got RedisException on close()');

$GLOBALS['redis_behavior'] = array();
$GLOBALS['logs'] = array();
$close_lock = make_driver();
$close_lock->open('', 'name');
$close_lock->read('close-session');
$GLOBALS['redis_behavior']['delete'] = 0;
$results['close_release_fail'] = norm($close_lock->close());
$results['close_release_fail_log'] = has_log('Error while trying to free lock');

$GLOBALS['redis_behavior'] = array();
$GLOBALS['logs'] = array();
$results['close_success'] = norm($lock_driver->close());
$results['ping_log_after_close'] = has_log('Got RedisException');

echo json_encode($results);
PHP
);

		$response = $this->run_php_cli($script);
		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$data = json_decode($response['output'], TRUE);
		$this->assertTrue(is_array($data), $response['output'].$response['stderr']);

		$this->assertTrue($data['empty_construct_log']);
		$this->assertSame('failure', $data['open_empty']);
		$this->assertTrue($data['invalid_construct_log']);
		$this->assertNull($data['invalid_config_save_path']);
		$this->assertSame('failure', $data['open_invalid']);
		$this->assertSame('ci_session:10.1.2.3:', $data['match_ip_prefix']);
		$this->assertSame(array(
			'host' => '127.0.0.1',
			'port' => 6379,
			'password' => 'secret',
			'database' => 2,
			'timeout' => 1.5
		), $data['parsed']);
		$this->assertSame('ci:', $data['prefix']);
		$this->assertSame('failure', $data['open_connect_fail']);
		$this->assertTrue($data['connect_fail_log']);
		$this->assertSame('failure', $data['open_auth_fail']);
		$this->assertTrue($data['auth_fail_log']);
		$this->assertSame('failure', $data['open_select_fail']);
		$this->assertTrue($data['select_fail_log']);
		$this->assertSame('success', $data['open_success']);
		$this->assertSame(
			array(
				array('connect', '127.0.0.1', 6379, 1.5),
				array('auth', 'secret'),
				array('select', 2)
			),
			$data['open_calls']
		);
		$this->assertSame('foo|s:3:"bar";', $data['read_existing']);
		$this->assertSame('foo|s:3:"bar";', $data['read_existing_again']);
		$this->assertSame('', $data['read_missing']);
		$this->assertSame('success', $data['write_same']);
		$this->assertSame('success', $data['write_changed']);
		$this->assertSame('changed', $data['written_data']);
		$this->assertSame('failure', $data['write_set_fail']);
		$this->assertSame('failure', $data['write_regenerate_release_fail']);
		$this->assertTrue($data['release_fail_log']);
		$this->assertSame('success', $data['write_regenerate_success']);
		$this->assertSame('changed', $data['newid_data']);
		$this->assertTrue($data['update_timestamp']);
		$this->assertFalse($data['update_timestamp_fail']);
		$this->assertTrue($data['validate_existing']);
		$this->assertFalse($data['validate_missing']);
		$this->assertSame('failure', $data['write_no_redis']);
		$this->assertSame('failure', $data['destroy_no_redis']);
		$this->assertSame('success', $data['close_no_redis']);
		$this->assertSame('success', $data['gc']);
		$this->assertSame('success', $data['destroy_existing']);
		$this->assertSame('success', $data['destroy_missing_result']);
		$this->assertTrue($data['destroy_missing_log']);
		$this->assertSame('failure', $data['lock_fail']);
		$this->assertTrue($data['lock_fail_log']);
		$this->assertSame('', $data['lock_override']);
		$this->assertTrue($data['lock_override_log']);
		$this->assertSame('failure', $data['close_fail']);
		$this->assertSame('success', $data['close_bad_ping']);
		$this->assertSame('success', $data['close_exception']);
		$this->assertTrue($data['close_exception_log']);
		$this->assertSame('success', $data['close_release_fail']);
		$this->assertTrue($data['close_release_fail_log']);
		$this->assertSame('success', $data['close_success']);
		$this->assertFalse($data['ping_log_after_close']);
	}

	// --------------------------------------------------------------------

	public function test_database_driver_mysql_lock_queries_handle_missing_results()
	{
		$script = str_replace('__PROJECT_BASE__', var_export(PROJECT_BASE, TRUE), <<<'PHP'
ini_set('display_errors', '1');
error_reporting(E_ALL);
define('BASEPATH', __PROJECT_BASE__.'system/');
require_once BASEPATH.'libraries/Session/CI_Session_driver_interface.php';
require_once BASEPATH.'libraries/Session/Session_driver.php';
require_once BASEPATH.'libraries/Session/drivers/Session_database_driver.php';
class Session_database_test_Result {
	public $row;
	public function __construct($row) { $this->row = $row; }
	public function row() { return $this->row; }
}
class Session_database_test_DB {
	public $result;
	public function query($sql) { return $this->result; }
}
class Session_database_test_Driver extends CI_Session_database_driver {
	public function __construct($db)
	{
		$this->_platform = 'mysql';
		$this->_db = $db;
		$this->_config = array('match_ip' => FALSE, 'save_path' => 'ci_sessions');
		$this->_lock = FALSE;
		$this->_success = TRUE;
		$this->_failure = FALSE;
	}
	public function get_lock($id) { return $this->_get_lock($id); }
	public function release_lock() { return $this->_release_lock(); }
	public function set_lock_value($lock) { $this->_lock = $lock; }
	public function lock_value() { return $this->_lock; }
}
$db = new Session_database_test_DB();
$cases = array(
	'false' => FALSE,
	'null_row' => new Session_database_test_Result(NULL),
	'missing_property' => new Session_database_test_Result(new stdClass()),
	'zero' => new Session_database_test_Result((object) array('ci_session_lock' => '0')),
	'one' => new Session_database_test_Result((object) array('ci_session_lock' => '1'))
);
foreach ($cases as $name => $result)
{
	$db->result = $result;
	$driver = new Session_database_test_Driver($db);
	$data['get_'.$name] = $driver->get_lock('session-id');
	$data['get_lock_'.$name] = $driver->lock_value();

	$driver = new Session_database_test_Driver($db);
	$driver->set_lock_value('lock-id');
	$data['release_'.$name] = $driver->release_lock();
	$data['release_lock_'.$name] = $driver->lock_value();
}
echo json_encode($data);
PHP
);

		$response = $this->run_php_cli($script);
		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$data = json_decode($response['output'], TRUE);
		$this->assertTrue(is_array($data), $response['output'].$response['stderr']);

		foreach (array('false', 'null_row', 'missing_property', 'zero') as $name)
		{
			$this->assertFalse($data['get_'.$name]);
			$this->assertFalse($data['get_lock_'.$name]);
			$this->assertFalse($data['release_'.$name]);
			$this->assertSame('lock-id', $data['release_lock_'.$name]);
		}

		$this->assertTrue($data['get_one']);
		$this->assertSame(md5('session-id'), $data['get_lock_one']);
		$this->assertTrue($data['release_one']);
		$this->assertFalse($data['release_lock_one']);
	}
}
