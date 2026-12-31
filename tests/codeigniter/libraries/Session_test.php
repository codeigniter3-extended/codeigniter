<?php

/**
 * Session driver library unit test
 */
class Session_test extends CI_TestCase {

	protected $session;
	protected $session_backup = array();
	protected $cookie_backup = array();

	/**
	 * Set up test framework
	 */
	public function set_up()
	{
		$this->session_backup = isset($_SESSION) ? $_SESSION : array();
		$this->cookie_backup = $_COOKIE;
		$_SESSION = array();
		$_COOKIE = array();

		$this->ci_set_config('subclass_prefix', 'Mock_Libraries_');
		$this->session = new Mock_Libraries_Session();
	}

	/**
	 * Tear down test framework
	 */
	public function tear_down()
	{
		$_SESSION = $this->session_backup;
		$_COOKIE = $this->cookie_backup;
	}

	// --------------------------------------------------------------------

	public function test_set_userdata_scalar_and_array()
	{
		$this->assertNull($this->session->userdata('missing'));

		$this->session->set_userdata('name', 'CodeIgniter');
		$this->session->set_userdata(array(
			'one' => 'first',
			'two' => 'second'
		));

		$this->assertSame('CodeIgniter', $this->session->userdata('name'));
		$this->assertSame('first', $this->session->userdata('one'));
		$this->assertSame('second', $this->session->userdata('two'));
		$this->assertSame(array(
			'name' => 'CodeIgniter',
			'one' => 'first',
			'two' => 'second'
		), $this->session->userdata());
	}

	// --------------------------------------------------------------------

	public function test_has_userdata_and_get_userdata_reference()
	{
		$this->session->set_userdata('present', 'value');

		$this->assertTrue($this->session->has_userdata('present'));
		$this->assertFalse($this->session->has_userdata('missing'));

		$userdata =& $this->session->get_userdata();
		$userdata['added'] = 'through-reference';
		$this->assertSame('through-reference', $this->session->userdata('added'));
	}

	// --------------------------------------------------------------------

	public function test_all_userdata_excludes_flash_and_temp_data()
	{
		$this->session->set_userdata('regular', 'visible');
		$this->session->set_flashdata('flash', 'one-request');
		$this->session->set_tempdata('temp', 'short-lived', 60);

		$this->assertSame(array('regular' => 'visible'), $this->session->all_userdata());
		$this->assertSame(array('regular' => 'visible'), $this->session->userdata());
		$this->assertSame('one-request', $this->session->flashdata('flash'));
		$this->assertSame('short-lived', $this->session->tempdata('temp'));
	}

	// --------------------------------------------------------------------

	public function test_unset_userdata_scalar_and_array()
	{
		$this->session->set_userdata(array(
			'one' => 1,
			'two' => 2,
			'three' => 3,
			'four' => 4
		));

		$this->session->unset_userdata('one');
		$this->assertFalse($this->session->has_userdata('one'));

		$this->session->unset_userdata(array('two', 'three'));
		$this->assertFalse($this->session->has_userdata('two'));
		$this->assertFalse($this->session->has_userdata('three'));
		$this->assertTrue($this->session->has_userdata('four'));
	}

	// --------------------------------------------------------------------

	public function test_flashdata_lifecycle()
	{
		$this->session->set_flashdata('notice', 'hello');
		$this->assertSame('hello', $this->session->flashdata('notice'));
		$this->assertSame(array('notice' => 'hello'), $this->session->flashdata());
		$this->assertSame(array('notice'), $this->session->get_flash_keys());

		// First request after setting the data keeps it as old flashdata.
		$this->session->reload();
		$this->assertSame('hello', $this->session->flashdata('notice'));
		$this->assertSame(array('notice' => 'hello'), $this->session->flashdata());

		// Second request removes it.
		$this->session->reload();
		$this->assertNull($this->session->flashdata('notice'));
		$this->assertSame(array(), $this->session->flashdata());
		$this->assertSame(array(), $this->session->get_flash_keys());
		$this->assertFalse($this->session->has_userdata('notice'));
	}

	// --------------------------------------------------------------------

	public function test_flashdata_array_and_keep_flashdata()
	{
		$data = array(
			'one' => 'first',
			'two' => 'second',
			'three' => 'third'
		);

		$this->session->set_flashdata($data);
		$this->session->reload();
		$this->assertSame($data, $this->session->flashdata());
		$this->assertSame(array('one', 'two', 'three'), $this->session->get_flash_keys());

		$this->session->keep_flashdata(array('one', 'three'));
		$this->session->keep_flashdata('two');
		$this->session->reload();
		$this->assertSame($data, $this->session->flashdata());

		$this->session->reload();
		$this->assertSame(array(), $this->session->flashdata());
	}

	// --------------------------------------------------------------------

	public function test_mark_flash_and_unmark_flash()
	{
		$this->session->set_userdata('marked', 'value');

		$this->assertTrue($this->session->mark_as_flash('marked'));
		$this->assertSame('value', $this->session->flashdata('marked'));

		$this->session->unmark_flash('marked');
		$this->assertNull($this->session->flashdata('marked'));
		$this->assertSame('value', $this->session->userdata('marked'));

		$this->assertFalse($this->session->mark_as_flash('missing'));
	}

	// --------------------------------------------------------------------

	public function test_tempdata_lifecycle_and_expiration()
	{
		$this->session->set_tempdata('token', 'abc123', 60);

		$this->assertSame('abc123', $this->session->tempdata('token'));
		$this->assertSame(array('token' => 'abc123'), $this->session->tempdata());
		$this->assertSame(array('token'), $this->session->get_temp_keys());

		$this->session->reload();
		$this->assertSame('abc123', $this->session->tempdata('token'));

		// Simulate expiration without sleeping.
		$_SESSION['__ci_vars']['token'] = time() - 1;
		$this->session->reload();
		$this->assertNull($this->session->tempdata('token'));
		$this->assertSame(array(), $this->session->tempdata());
		$this->assertFalse($this->session->has_userdata('token'));
	}

	// --------------------------------------------------------------------

	public function test_tempdata_array_mark_and_unset()
	{
		$this->session->set_tempdata(array(
			'one' => 'first',
			'two' => 'second'
		), NULL, 60);

		$this->assertSame(array(
			'one' => 'first',
			'two' => 'second'
		), $this->session->tempdata());
		$this->assertSame(array('one', 'two'), $this->session->get_temp_keys());

		$this->session->set_userdata('three', 'third');
		$this->assertTrue($this->session->mark_as_temp(array(
			'one' => 5,
			'three' => 60
		)));
		$this->assertSame(array('one', 'two', 'three'), $this->session->get_temp_keys());

		$this->session->unset_tempdata('one');
		$this->assertNull($this->session->tempdata('one'));
		$this->assertSame('first', $this->session->userdata('one'));

		$this->session->unset_tempdata(array('three'));
		$this->assertNull($this->session->tempdata('three'));
		$this->assertSame(array('two'), $this->session->get_temp_keys());

		$this->assertFalse($this->session->mark_as_temp('missing'));
	}

	// --------------------------------------------------------------------

	public function test_session_corrupt_markers_and_invalid_keys_are_safe()
	{
		$this->session->set_userdata('valid', 'ok');
		$_SESSION['__ci_vars'] = 'corrupt';

		$this->assertSame(array(), $this->session->get_flash_keys());
		$this->assertSame(array(), $this->session->get_temp_keys());
		$this->assertSame(array(), $this->session->flashdata());
		$this->assertNull($this->session->flashdata('valid'));
		$this->assertSame(array(), $this->session->tempdata());
		$this->assertNull($this->session->tempdata('valid'));

		$this->session->reload();
		$this->assertFalse(isset($_SESSION['__ci_vars']));

		// Invalid marker values are discarded, while valid markers still work.
		$_SESSION['__ci_vars'] = array(
			'valid' => array('corrupt'),
			'later' => 'new',
			'expired' => 'old',
			'stale' => time() - 1
		);
		$_SESSION['later'] = 'later-value';
		$_SESSION['expired'] = 'expired-value';
		$_SESSION['stale'] = 'stale-value';
		$this->session->reload();
		$this->assertArrayNotHasKey('valid', $_SESSION['__ci_vars']);
		$this->assertSame('old', $_SESSION['__ci_vars']['later']);
		$this->assertFalse(isset($_SESSION['expired']));
		$this->assertFalse(isset($_SESSION['stale']));

		// Non-array markers can be replaced safely by new markings.
		$_SESSION['__ci_vars'] = 'corrupt';
		$this->assertTrue($this->session->mark_as_flash('valid'));
		$this->assertSame('ok', $this->session->flashdata('valid'));

		$_SESSION['__ci_vars'] = 'corrupt';
		$this->assertTrue($this->session->mark_as_temp('valid', 60));
		$this->assertSame('ok', $this->session->tempdata('valid'));

		// Invalid keys must not cause PHP warnings or TypeErrors.
		$this->assertFalse($this->session->mark_as_flash(array(array('nested'))));
		$this->assertFalse($this->session->mark_as_temp(array(array('nested'))));
		$this->assertNull($this->session->userdata(array('invalid')));
		$this->assertFalse($this->session->has_userdata(array('invalid')));
		$this->session->unset_userdata(array(array('invalid')));
		$this->session->unset_tempdata(array(array('invalid')));
		$this->assertSame('ok', $this->session->userdata('valid'));

		$this->session->__set(array('invalid'), 'ignored');
		$this->assertNull($this->session->__get(array('invalid')));
		$this->assertFalse($this->session->__isset(array('invalid')));
		$this->assertSame('ok', $this->session->__get('valid'));
	}

	// --------------------------------------------------------------------

	public function test_magic_accessors_and_session_id_isset()
	{
		$this->session->{'dynamic'} = 'value';
		$this->assertSame('value', $this->session->{'dynamic'});
		$this->assertTrue(isset($this->session->{'dynamic'}));
		$this->assertFalse(isset($this->session->{'missing'}));

		$this->assertSame(session_id(), $this->session->session_id);
		$this->assertFalse(isset($this->session->session_id));
	}

	// --------------------------------------------------------------------

	public function test_sess_regenerate_and_destroy_with_active_session()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
ini_set('display_errors', '1');
error_reporting(E_ALL);
define('BASEPATH', {$project_base}.'system/');
function is_php(\$version) { return version_compare(PHP_VERSION, \$version, '>='); }
require BASEPATH.'libraries/Session/Session.php';
class Session_legacy_test_proxy extends CI_Session {
	public function __construct() { \$this->userdata =& \$_SESSION; }
}
\$base = rtrim(sys_get_temp_dir(), '/\\\\').DIRECTORY_SEPARATOR.'ci_session_'.uniqid('', TRUE);
mkdir(\$base, 0777, TRUE);
session_save_path(\$base);
session_start();
\$session = new Session_legacy_test_proxy();
\$session->set_userdata('foo', 'bar');
\$old_id = session_id();
\$session->sess_regenerate(FALSE);
\$new_id = session_id();
\$result = array(
	'regenerated' => (\$new_id !== '' && \$new_id !== \$old_id),
	'data_kept' => \$session->userdata('foo'),
	'last_regenerate_set' => isset(\$_SESSION['__ci_last_regenerate']),
	'session_id_magic' => isset(\$session->session_id)
);
\$session->sess_destroy();
\$result['destroyed'] = function_exists('session_status')
	? (session_status() === PHP_SESSION_NONE)
	: (session_id() === '');
foreach (glob(\$base.DIRECTORY_SEPARATOR.'*') as \$file) { @unlink(\$file); }
@rmdir(\$base);
echo json_encode(\$result);
PHP;
		$response = $this->run_php_cli($script);

		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr']);
		$data = json_decode($response['output'], TRUE);
		$this->assertTrue(is_array($data), $response['output'].$response['stderr']);
		$this->assertTrue($data['regenerated']);
		$this->assertSame('bar', $data['data_kept']);
		$this->assertTrue($data['last_regenerate_set']);
		$this->assertTrue($data['session_id_magic']);
		$this->assertTrue($data['destroyed']);
	}

	// --------------------------------------------------------------------

	public function test_configure_sid_length_no_deprecation()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<PHP
ini_set('display_errors', '1');
error_reporting(E_ALL);
define('BASEPATH', {$project_base}.'system/');
\$errors = array();
set_error_handler(function (\$severity, \$message) use (&\$errors)
{
	\$errors[] = \$severity.': '.\$message;
	return TRUE;
});
require BASEPATH.'libraries/Session/Session.php';
class Session_test_sid_length extends CI_Session {
	public function __construct() {}
	public function configure()
	{
		\$this->_configure_sid_length();
	}
	public function regexp()
	{
		return \$this->_sid_regexp;
	}
}
\$initial = PHP_VERSION_ID >= 70100 ? ini_get('session.sid_length') : NULL;
\$session = new Session_test_sid_length();
\$session->configure();
\$actual = PHP_VERSION_ID >= 70100 ? ini_get('session.sid_length') : NULL;
\$bits = (int) ini_get(PHP_VERSION_ID >= 70100 ? 'session.sid_bits_per_character' : 'session.hash_bits_per_character');
echo json_encode(array(
	'errors' => \$errors,
	'initial' => \$initial,
	'actual' => \$actual,
	'regexp' => \$session->regexp(),
	'bits' => \$bits
));
PHP;

		$response = $this->run_php_cli($script, array(), array(
			'display_errors' => 'stderr'
		));

		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['output']."\n".$response['stderr']);
		$data = json_decode($response['output'], TRUE);
		$this->assertTrue(is_array($data), $response['output']."\n".$response['stderr']);
		$this->assertSame(array(), $data['errors']);

		switch ($data['bits'])
		{
			case 4:
				$pattern = '[0-9a-f]';
				break;
			case 5:
				$pattern = '[0-9a-v]';
				break;
			case 6:
				$pattern = '[0-9a-zA-Z,-]';
				break;
			default:
				$pattern = '';
				break;
		}

		if (PHP_VERSION_ID >= 70100)
		{
			$this->assertSame($pattern.'{'.$data['actual'].'}', $data['regexp']);
		}
		else
		{
			$this->assertStringStartsWith($pattern.'{', $data['regexp']);
		}

		if (PHP_VERSION_ID >= 80400)
		{
			$this->assertSame($data['initial'], $data['actual']);
		}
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
		$session_id = '0123456789abcdef0123456789abcdef';
		$script = <<<PHP
ini_set('display_errors', '1');
error_reporting(E_ALL);
if (PHP_VERSION_ID < 70100)
{
	ini_set('session.hash_bits_per_character', '5');
}
elseif (PHP_VERSION_ID < 80400)
{
	ini_set('session.sid_length', '32');
	ini_set('session.sid_bits_per_character', '5');
}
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
		if (PHP_VERSION_ID < 80100) { $config->setAccessible(TRUE); }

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
	if (PHP_VERSION_ID < 80100) { $config_property->setAccessible(TRUE); }
	$config = $config_property->getValue($driver);
	$open = $driver->open('3;600;'.$base.'/', 'ci_session');
	$file_path_property = $reflection->getProperty('_file_path');
	if (PHP_VERSION_ID < 80100) { $file_path_property->setAccessible(TRUE); }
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
if (PHP_VERSION_ID < 80100) { $config_property->setAccessible(TRUE); }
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

	public function test_files_driver_write_failure_returns_failure()
	{
		$script = str_replace('__PROJECT_BASE__', var_export(PROJECT_BASE, TRUE), <<<'PHP'
define('BASEPATH', __PROJECT_BASE__.'system/');
function is_php($version) { return version_compare(PHP_VERSION, $version, '>='); }
$GLOBALS['logs'] = array();
function log_message($level, $message)
{
	$GLOBALS['logs'][] = $level.':'.$message;
	return TRUE;
}
function norm($value)
{
	if ($value === TRUE || $value === 0) { return 'success'; }
	if ($value === FALSE || $value === -1) { return 'failure'; }
	return 'other';
}
class Session_test_Failing_Stream {

	public $context;

	public function stream_open($path, $mode, $options, &$opened_path)
	{
		return TRUE;
	}

	public function stream_write($data)
	{
		return FALSE;
	}

	public function stream_flush()
	{
		return TRUE;
	}

	public function stream_lock($operation)
	{
		return TRUE;
	}

	public function stream_close()
	{
	}

	public function stream_eof()
	{
		return TRUE;
	}
}
stream_wrapper_register('session-test-fail', 'Session_test_Failing_Stream');
$errors = array();
set_error_handler(function ($severity, $message) use (&$errors)
{
	$errors[] = $severity.': '.$message;
	return TRUE;
});
require_once BASEPATH.'libraries/Session/CI_Session_driver_interface.php';
require_once BASEPATH.'libraries/Session/Session_driver.php';
require_once BASEPATH.'libraries/Session/drivers/Session_files_driver.php';
$params = array(
	'save_path' => 'session-test-fail://cache',
	'match_ip' => FALSE,
	'cookie_name' => 'ci_session',
	'_sid_regexp' => '/^[a-zA-Z0-9,-]{22,256}$/'
);
$driver = new CI_Session_files_driver($params);
$reflection = new ReflectionClass($driver);
$state = array(
	'_file_handle' => fopen('session-test-fail://file', 'c+b'),
	'_file_new' => TRUE,
	'_session_id' => 'sessionid',
	'_fingerprint' => md5('')
);
foreach ($state as $name => $value)
{
	$property = $reflection->getProperty($name);
	if (PHP_VERSION_ID < 80100) { $property->setAccessible(TRUE); }
	$property->setValue($driver, $value);
}
$write = $driver->write('sessionid', 'data');
$fingerprint = $property = $reflection->getProperty('_fingerprint');
if (PHP_VERSION_ID < 80100) { $property->setAccessible(TRUE); }
$fingerprint = $property->getValue($driver);
$close = $driver->close();
echo json_encode(array(
	'write' => norm($write),
	'fingerprint' => $fingerprint,
	'close' => norm($close),
	'logs' => $GLOBALS['logs'],
	'errors' => $errors
));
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
		$this->assertSame('failure', $data['write']);
		$this->assertSame(md5(''), $data['fingerprint']);
		$this->assertSame('success', $data['close']);
		$this->assertSame(array('error:Session: Unable to write data.'), $data['logs']);
		$this->assertSame(array(), $data['errors']);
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

	public function test_redis_driver_accepts_case_insensitive_tcp_scheme()
	{
		$config = $this->_redis_driver_config('TCP://127.0.0.1:6380?auth=secret&prefix=ci:');

		$this->assertSame('127.0.0.1', $config['save_path']['host']);
		$this->assertSame(6380, $config['save_path']['port']);
		$this->assertSame('secret', $config['save_path']['password']);
	}

	// --------------------------------------------------------------------

	public function test_redis_driver_accepts_tls_and_ssl_schemes()
	{
		foreach (array('tls', 'ssl', 'TLS', 'SSL') as $scheme)
		{
			$config = $this->_redis_driver_config($scheme.'://redis.example:6380?auth=secret&database=2&timeout=1.5&prefix=ci:');

			$this->assertSame(strtolower($scheme).'://redis.example', $config['save_path']['host'], $scheme);
			$this->assertSame(6380, $config['save_path']['port'], $scheme);
			$this->assertSame('secret', $config['save_path']['password'], $scheme);
			$this->assertSame(2, $config['save_path']['database'], $scheme);
			$this->assertSame(1.5, $config['save_path']['timeout'], $scheme);
		}
	}

	// --------------------------------------------------------------------

	public function test_redis_driver_accepts_integer_timeout()
	{
		$config = $this->_redis_driver_config('tcp://127.0.0.1:6380?timeout=5');

		$this->assertSame(5.0, $config['save_path']['timeout']);
		$this->assertTrue(is_float($config['save_path']['timeout']));
	}

	// --------------------------------------------------------------------

	public function test_redis_driver_parses_tls_stream_options()
	{
		$config = $this->_redis_driver_config('tls://redis.example:6380?auth=secret&stream[cafile]=/etc/ssl/private-ca.pem&stream[verify_peer_name]=0&prefix=ci:');

		$this->assertSame('tls://redis.example', $config['save_path']['host']);
		$this->assertSame(6380, $config['save_path']['port']);
		$this->assertSame('secret', $config['save_path']['password']);
		$this->assertSame(
			array('stream' => array('cafile' => '/etc/ssl/private-ca.pem', 'verify_peer_name' => '0')),
			$config['save_path']['context']
		);
	}

	// --------------------------------------------------------------------

	public function test_redis_driver_parses_stream_option_values()
	{
		$config = $this->_redis_driver_config('tls://redis.example?stream[cafile]=/etc/ssl/a%26b.pem&stream[allow_self_signed]=false&stream[verify_peer]=TRUE&stream[peer_fingerprint][sha256]=abc&stream[]=x&stream[0]=y');

		$this->assertSame(
			array(
				'cafile' => '/etc/ssl/a&b.pem',
				'allow_self_signed' => FALSE,
				'verify_peer' => TRUE,
				'peer_fingerprint' => array('sha256' => 'abc')
			),
			$config['save_path']['context']['stream']
		);
	}

	// --------------------------------------------------------------------

	public function test_redis_driver_omits_context_without_stream_options()
	{
		foreach (array('tls://redis.example:6380?auth=secret', 'tcp://127.0.0.1?stream=1', 'tls://redis.example?stream[]=x', '127.0.0.1') as $save_path)
		{
			$config = $this->_redis_driver_config($save_path);
			$this->assertArrayNotHasKey('context', $config['save_path'], $save_path);
		}
	}

	// --------------------------------------------------------------------

	public function test_redis_driver_accepts_bracketed_ipv6_hosts()
	{
		$config = $this->_redis_driver_config('tcp://[::1]:6379?auth=secret&database=2&prefix=ci:');
		$this->assertSame('[::1]', $config['save_path']['host']);
		$this->assertSame(6379, $config['save_path']['port']);
		$this->assertSame('secret', $config['save_path']['password']);
		$this->assertSame(2, $config['save_path']['database']);

		$config = $this->_redis_driver_config('[::1]:6380');
		$this->assertSame('[::1]', $config['save_path']['host']);
		$this->assertSame(6380, $config['save_path']['port']);
		$this->assertSame(0.0, $config['save_path']['timeout']);

		$config = $this->_redis_driver_config('tls://[2001:db8::1]:6381?timeout=2');
		$this->assertSame('tls://[2001:db8::1]', $config['save_path']['host']);
		$this->assertSame(6381, $config['save_path']['port']);
		$this->assertSame(2.0, $config['save_path']['timeout']);
	}

	// --------------------------------------------------------------------

	public function test_redis_driver_rejects_malformed_or_unsupported_save_paths()
	{
		foreach (array(':6379', '?foo', '127.0.0.1:abc', 'redis://127.0.0.1:6379', 'tcp://[::1:6379', 'tcp://[zzzz]:6379') as $save_path)
		{
			$config = $this->_redis_driver_config($save_path);
			$this->assertNull($config['save_path'], $save_path);
		}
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
	if (PHP_VERSION_ID < 80100) { $property->setAccessible(TRUE); }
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

$GLOBALS['logs'] = array();
$context = make_driver(array('save_path' => 'tls://redis.example:6380?stream[cafile]=/etc/ssl/ca.pem'));
$context_config = prop_value($context, '_config');
$results['context_parsed'] = isset($context_config['save_path']['context']);
$results['open_context_old_redis'] = norm($context->open('', 'name'));
$results['open_context_old_redis_log'] = has_log('need phpredis 5.3 or later');

$_SERVER['REMOTE_ADDR'] = '10.1.2.3';
$ip_driver = make_driver(array('save_path' => '127.0.0.1:6379', 'match_ip' => TRUE));
$results['match_ip_prefix'] = prop_value($ip_driver, '_key_prefix');
$ip_config = prop_value($ip_driver, '_config');
$results['match_ip_save_path'] = $ip_config['save_path'];
$results['match_ip_timeout_is_float'] = is_float($ip_config['save_path']['timeout']);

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
		$this->assertTrue($data['context_parsed']);
		$this->assertSame('failure', $data['open_context_old_redis']);
		$this->assertTrue($data['open_context_old_redis_log']);
		$this->assertSame('ci_session:10.1.2.3:', $data['match_ip_prefix']);
		$this->assertSame(array(
			'host' => '127.0.0.1',
			'port' => 6379,
			'password' => NULL,
			'database' => NULL,
			'timeout' => 0
		), $data['match_ip_save_path']);
		$this->assertTrue($data['match_ip_timeout_is_float']);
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

	// --------------------------------------------------------------------

	public function test_database_driver_read_handles_null_data_no_deprecation()
	{
		$script = str_replace('__PROJECT_BASE__', var_export(PROJECT_BASE, TRUE), <<<'PHP'
define('BASEPATH', __PROJECT_BASE__.'system/');
function log_message($level, $message) { return TRUE; }
require_once BASEPATH.'libraries/Session/CI_Session_driver_interface.php';
require_once BASEPATH.'libraries/Session/Session_driver.php';
require_once BASEPATH.'libraries/Session/drivers/Session_database_driver.php';
class Session_database_null_test_DB {
	public $row;
	public function __construct($row) { $this->row = $row; }
	public function reset_query() {}
	public function select($fields) { return $this; }
	public function from($table) { return $this; }
	public function where($field, $value) { return $this; }
	public function get() { return $this; }
	public function row() { return $this->row; }
}
class Session_database_null_test_Driver extends CI_Session_database_driver {
	public function __construct($db, $platform)
	{
		$this->_db = $db;
		$this->_platform = $platform;
		$this->_config = array('match_ip' => FALSE, 'save_path' => 'ci_sessions');
		$this->_lock = FALSE;
		$this->_success = TRUE;
		$this->_failure = FALSE;
	}
	protected function _get_lock($session_id) { return TRUE; }
	public function fingerprint() { return $this->_fingerprint; }
}
$errors = array();
set_error_handler(function ($severity, $message) use (&$errors)
{
	$errors[] = $severity.': '.$message;
	return TRUE;
});
$out = array();
foreach (array('mysql', 'postgre') as $platform)
{
	$db = new Session_database_null_test_DB((object) array('data' => NULL));
	$driver = new Session_database_null_test_Driver($db, $platform);
	$out[$platform] = array($driver->read('abc'), $driver->fingerprint());
}
$out['errors'] = $errors;
echo json_encode($out);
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
		$this->assertNull($data['mysql'][0]);
		$this->assertSame(md5(''), $data['mysql'][1]);
		$this->assertSame('', $data['postgre'][0]);
		$this->assertSame(md5(''), $data['postgre'][1]);
		$this->assertSame(array(), $data['errors']);
	}

	// --------------------------------------------------------------------

	public function test_files_driver_handles_null_save_path_no_deprecation()
	{
		$script = str_replace('__PROJECT_BASE__', var_export(PROJECT_BASE, TRUE), <<<'PHP'
define('BASEPATH', __PROJECT_BASE__.'system/');
function is_php($version) { return version_compare(PHP_VERSION, $version, '>='); }
function log_message($level, $message) { return TRUE; }
function norm($value)
{
	if ($value === TRUE || $value === 0) { return 'success'; }
	if ($value === FALSE || $value === -1) { return 'failure'; }
	return 'other';
}
$errors = array();
set_error_handler(function ($severity, $message) use (&$errors)
{
	if (strpos($message, 'mkdir()') === FALSE)
	{
		$errors[] = $severity.': '.$message;
	}
	return TRUE;
});
require_once BASEPATH.'libraries/Session/CI_Session_driver_interface.php';
require_once BASEPATH.'libraries/Session/Session_driver.php';
require_once BASEPATH.'libraries/Session/drivers/Session_files_driver.php';
$params = array(
	'save_path' => '',
	'match_ip' => FALSE,
	'cookie_name' => 'ci_session',
	'_sid_regexp' => '/^[a-zA-Z0-9,-]{22,256}$/'
);
$driver = new CI_Session_files_driver($params);
$method = new ReflectionMethod($driver, '_normalize_save_path');
if (PHP_VERSION_ID < 80100) { $method->setAccessible(TRUE); }
$normalized = $method->invoke($driver, NULL);
$open = $driver->open(NULL, 'ci_session');
echo json_encode(array(
	'normalized' => $normalized,
	'open' => norm($open),
	'errors' => $errors
));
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
		$this->assertSame('', $data['normalized']);
		$this->assertSame('failure', $data['open']);
		$this->assertSame(array(), $data['errors']);
	}

	// --------------------------------------------------------------------

	public function test_memcached_driver_fake_client_lifecycle()
	{
		if (extension_loaded('memcached') OR extension_loaded('memcache'))
		{
			$this->markTestSkipped('Memcache extension is loaded, so client calls cannot be stubbed.');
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
function norm($value)
{
	if ($value === TRUE || $value === 0) { return 'success'; }
	if ($value === FALSE || $value === -1) { return 'failure'; }
	return 'other';
}
class Memcached {

	const OPT_BINARY_PROTOCOL = 1;
	const RES_SUCCESS = 0;
	const RES_NOTFOUND = 16;

	public static $instance;
	public static $server_list = array();
	public static $fail_add_server = FALSE;

	public $data = array();
	public $calls = array();
	public $result_code = self::RES_SUCCESS;
	public $behavior = array();

	public function __construct()
	{
		self::$instance = $this;
	}

	public function setOption($option, $value)
	{
		$this->calls[] = array('setOption', $option, $value);
		return TRUE;
	}

	public function getServerList()
	{
		$this->calls[] = array('getServerList');
		return self::$server_list;
	}

	public function addServer($host, $port, $weight = 0)
	{
		$this->calls[] = array('addServer', $host, $port, $weight);
		return self::$fail_add_server ? FALSE : TRUE;
	}

	public function get($key)
	{
		$this->calls[] = array('get', $key);
		if (array_key_exists($key, $this->data))
		{
			$this->result_code = self::RES_SUCCESS;
			return $this->data[$key];
		}

		$this->result_code = self::RES_NOTFOUND;
		return FALSE;
	}

	public function replace($key, $value, $ttl)
	{
		$this->calls[] = array('replace', $key, $ttl);
		if ( ! empty($this->behavior['replace_false']))
		{
			$this->result_code = isset($this->behavior['replace_result_code'])
				? $this->behavior['replace_result_code']
				: self::RES_SUCCESS;
			return FALSE;
		}

		$this->data[$key] = $value;
		$this->result_code = self::RES_SUCCESS;
		return TRUE;
	}

	public function set($key, $value, $ttl = 0)
	{
		$this->calls[] = array('set', $key, $ttl);
		if ( ! empty($this->behavior['set_false']))
		{
			return FALSE;
		}

		$this->data[$key] = $value;
		$this->result_code = self::RES_SUCCESS;
		return TRUE;
	}

	public function add($key, $value, $ttl = 0)
	{
		$this->calls[] = array('add', $key, $ttl);
		if ( ! empty($this->behavior['add_false']))
		{
			return FALSE;
		}

		$this->data[$key] = $value;
		$this->result_code = self::RES_SUCCESS;
		return TRUE;
	}

	public function touch($key, $ttl)
	{
		$this->calls[] = array('touch', $key, $ttl);
		if ( ! empty($this->behavior['touch_false']))
		{
			$this->result_code = isset($this->behavior['touch_result_code'])
				? $this->behavior['touch_result_code']
				: self::RES_NOTFOUND;
			return FALSE;
		}

		return TRUE;
	}

	public function delete($key)
	{
		$this->calls[] = array('delete', $key);
		if ( ! empty($this->behavior['delete_false']))
		{
			$this->result_code = isset($this->behavior['delete_result_code'])
				? $this->behavior['delete_result_code']
				: self::RES_SUCCESS;
			return FALSE;
		}

		if (array_key_exists($key, $this->data))
		{
			unset($this->data[$key]);
			$this->result_code = self::RES_SUCCESS;
			return TRUE;
		}

		$this->result_code = self::RES_NOTFOUND;
		return FALSE;
	}

	public function quit()
	{
		$this->calls[] = array('quit');
		return empty($this->behavior['quit_false']);
	}

	public function getResultCode()
	{
		return $this->result_code;
	}
}
function reset_client()
{
	Memcached::$server_list = array();
	Memcached::$fail_add_server = FALSE;
}
require_once BASEPATH.'libraries/Session/CI_Session_driver_interface.php';
require_once BASEPATH.'libraries/Session/Session_driver.php';
require_once BASEPATH.'libraries/Session/drivers/Session_memcached_driver.php';
function make_driver($overrides = array())
{
	$params = array(
		'save_path' => '127.0.0.1:11211',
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
	return new CI_Session_memcached_driver($params);
}
function prop_value($object, $name)
{
	$reflection = new ReflectionClass($object);
	$property = $reflection->getProperty($name);
	if (PHP_VERSION_ID < 80100) { $property->setAccessible(TRUE); }
	return $property->getValue($object);
}
$results = array();

$GLOBALS['logs'] = array();
$empty = make_driver(array('save_path' => ''));
$results['empty_construct_log'] = has_log('No Memcached save path configured');
$GLOBALS['logs'] = array();
$results['open_empty'] = norm($empty->open('', 'name'));

$GLOBALS['logs'] = array();
$invalid = make_driver(array('save_path' => 'invalid'));
$results['open_invalid'] = norm($invalid->open('', 'name'));
$results['open_invalid_log'] = has_log('Invalid Memcached save path format: invalid');

$results['invalid_paths'] = array();
foreach (array(
	'127.0.0.1:11211junk',
	'127.0.0.1:999999',
	'127.0.0.1:0',
	'127.0.0.1:70000',
	'127.0.0.1:11211,bad',
	'127.0.0.1:11211,',
	',127.0.0.1:11211',
	'127.0.0.1:11211:2:3'
) as $path)
{
	reset_client();
	$GLOBALS['logs'] = array();
	$driver = make_driver(array('save_path' => $path));
	$results['invalid_paths'][$path] = array(
		'open' => norm($driver->open('', 'name')),
		'log' => has_log('Invalid Memcached save path format')
	);
}

$_SERVER['REMOTE_ADDR'] = '10.1.2.3';
$ip_driver = make_driver(array('save_path' => '127.0.0.1:11211', 'match_ip' => TRUE));
$results['match_ip_prefix'] = prop_value($ip_driver, '_key_prefix');

reset_client();
$GLOBALS['logs'] = array();
$driver = make_driver(array('save_path' => '127.0.0.1:11211:2,127.0.0.1:11212'));
$results['open_success'] = norm($driver->open('', 'name'));
$client = Memcached::$instance;
$results['open_calls'] = $client->calls;

reset_client();
Memcached::$server_list = array(array('host' => '127.0.0.1', 'port' => 11211));
$GLOBALS['logs'] = array();
$existing = make_driver();
$results['open_existing'] = norm($existing->open('', 'name'));
$results['existing_calls'] = Memcached::$instance->calls;
$results['existing_log'] = has_log('already has 127.0.0.1:11211');

reset_client();
Memcached::$fail_add_server = TRUE;
$GLOBALS['logs'] = array();
$add_fail = make_driver();
$results['open_add_server_fail'] = norm($add_fail->open('', 'name'));
$results['add_server_fail_log'] = has_log('Could not add 127.0.0.1:11211 to Memcached server pool.');
$results['empty_pool_log'] = has_log('Memcached server pool is empty.');
reset_client();

$client->data['ci_session:abc'] = 'foo|s:3:"bar";';
$results['read_existing'] = $driver->read('abc');
$results['read_existing_again'] = $driver->read('abc');
$results['write_same'] = norm($driver->write('abc', 'foo|s:3:"bar";'));
$results['write_changed'] = norm($driver->write('abc', 'changed'));
$results['written_data'] = $client->data['ci_session:abc'];

$client->behavior = array('touch_false' => TRUE, 'touch_result_code' => Memcached::RES_NOTFOUND);
$results['write_same_touch_fallback'] = norm($driver->write('abc', 'changed'));
$client->behavior = array('touch_false' => TRUE, 'touch_result_code' => Memcached::RES_SUCCESS);
$results['write_same_touch_fail'] = norm($driver->write('abc', 'changed'));

$client->behavior = array('set_false' => TRUE);
$results['write_set_fail'] = norm($driver->write('abc', 'changed-again'));
$client->behavior = array();

$GLOBALS['logs'] = array();
$client->behavior = array('delete_false' => TRUE, 'delete_result_code' => Memcached::RES_SUCCESS);
$results['write_regenerate_release_fail'] = norm($driver->write('newid', 'changed'));
$results['release_fail_log'] = has_log('Error while trying to free lock');
$client->behavior = array();
$results['write_regenerate_success'] = norm($driver->write('newid', 'changed'));
$results['newid_data'] = $client->data['ci_session:newid'];

$results['update_timestamp'] = $driver->updateTimestamp('abc', 'unused');
$client->behavior = array('touch_false' => TRUE);
$results['update_timestamp_fail'] = $driver->updateTimestamp('abc', 'unused');
$client->behavior = array();
$results['validate_existing'] = $driver->validateId('newid');
$results['validate_missing'] = $driver->validateId('does-not-exist');

$no_client = make_driver();
$results['write_no_client'] = norm($no_client->write('abc', 'data'));
$results['destroy_no_client'] = norm($no_client->destroy('abc'));
$results['close_no_client'] = norm($no_client->close());
$results['gc'] = norm($driver->gc(60));
$results['destroy_existing'] = norm($driver->destroy('newid'));
$results['destroyed_key_exists'] = array_key_exists('ci_session:newid', $client->data);

reset_client();
$lock_fail = make_driver();
$lock_fail->open('', 'name');
$lock_fail_client = Memcached::$instance;
$lock_fail_client->behavior = array('add_false' => TRUE);
$GLOBALS['logs'] = array();
$results['lock_fail'] = norm($lock_fail->read('locked'));
$results['lock_fail_log'] = has_log('Error while trying to obtain lock');

reset_client();
$close_fail = make_driver();
$close_fail->open('', 'name');
$close_fail_client = Memcached::$instance;
$close_fail_client->behavior = array('quit_false' => TRUE);
$results['close_fail'] = norm($close_fail->close());

reset_client();
$GLOBALS['logs'] = array();
$close_lock = make_driver();
$close_lock->open('', 'name');
$close_lock->read('close-session');
$close_lock_client = Memcached::$instance;
$close_lock_client->behavior = array('delete_false' => TRUE, 'delete_result_code' => Memcached::RES_SUCCESS);
$results['close_release_fail'] = norm($close_lock->close());
$results['close_release_fail_log'] = has_log('Error while trying to free lock');

reset_client();
$close_ok = make_driver();
$close_ok->open('', 'name');
$results['close_success'] = norm($close_ok->close());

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
		$this->assertSame('failure', $data['open_invalid']);
		$this->assertTrue($data['open_invalid_log']);
		foreach ($data['invalid_paths'] as $path => $result)
		{
			$this->assertSame('failure', $result['open'], $path);
			$this->assertTrue($result['log'], $path);
		}
		$this->assertSame('ci_session:10.1.2.3:', $data['match_ip_prefix']);
		$this->assertSame('success', $data['open_success']);
		$this->assertSame(
			array(
				array('setOption', 1, TRUE),
				array('getServerList'),
				array('addServer', '127.0.0.1', 11211, 2),
				array('addServer', '127.0.0.1', 11212, 0)
			),
			$data['open_calls']
		);
		$this->assertSame('success', $data['open_existing']);
		$this->assertSame(
			array(
				array('setOption', 1, TRUE),
				array('getServerList')
			),
			$data['existing_calls']
		);
		$this->assertTrue($data['existing_log']);
		$this->assertSame('failure', $data['open_add_server_fail']);
		$this->assertTrue($data['add_server_fail_log']);
		$this->assertTrue($data['empty_pool_log']);
		$this->assertSame('foo|s:3:"bar";', $data['read_existing']);
		$this->assertSame('foo|s:3:"bar";', $data['read_existing_again']);
		$this->assertSame('success', $data['write_same']);
		$this->assertSame('success', $data['write_changed']);
		$this->assertSame('changed', $data['written_data']);
		$this->assertSame('success', $data['write_same_touch_fallback']);
		$this->assertSame('failure', $data['write_same_touch_fail']);
		$this->assertSame('failure', $data['write_set_fail']);
		$this->assertSame('failure', $data['write_regenerate_release_fail']);
		$this->assertTrue($data['release_fail_log']);
		$this->assertSame('success', $data['write_regenerate_success']);
		$this->assertSame('changed', $data['newid_data']);
		$this->assertTrue($data['update_timestamp']);
		$this->assertFalse($data['update_timestamp_fail']);
		$this->assertTrue($data['validate_existing']);
		$this->assertFalse($data['validate_missing']);
		$this->assertSame('failure', $data['write_no_client']);
		$this->assertSame('failure', $data['destroy_no_client']);
		$this->assertSame('failure', $data['close_no_client']);
		$this->assertSame('success', $data['gc']);
		$this->assertSame('success', $data['destroy_existing']);
		$this->assertFalse($data['destroyed_key_exists']);
		$this->assertSame('failure', $data['lock_fail']);
		$this->assertTrue($data['lock_fail_log']);
		$this->assertSame('failure', $data['close_fail']);
		$this->assertSame('success', $data['close_release_fail']);
		$this->assertTrue($data['close_release_fail_log']);
		$this->assertSame('success', $data['close_success']);
	}

	// --------------------------------------------------------------------

	public function test_memcached_driver_handles_null_save_path_no_deprecation()
	{
		if (extension_loaded('memcached') OR extension_loaded('memcache'))
		{
			$this->markTestSkipped('Memcache extension is loaded, so client calls cannot be stubbed.');
		}

		$script = str_replace('__PROJECT_BASE__', var_export(PROJECT_BASE, TRUE), <<<'PHP'
define('BASEPATH', __PROJECT_BASE__.'system/');
function is_php($version) { return version_compare(PHP_VERSION, $version, '>='); }
function log_message($level, $message) { return TRUE; }
function norm($value)
{
	if ($value === TRUE || $value === 0) { return 'success'; }
	if ($value === FALSE || $value === -1) { return 'failure'; }
	return 'other';
}
class Memcached {
	const OPT_BINARY_PROTOCOL = 1;
	public function setOption($key, $value) { return TRUE; }
	public function getServerList() { return array(); }
	public function addServer($host, $port, $weight = 0) { return TRUE; }
}
$errors = array();
set_error_handler(function ($severity, $message) use (&$errors)
{
	$errors[] = $severity.': '.$message;
	return TRUE;
});
require_once BASEPATH.'libraries/Session/CI_Session_driver_interface.php';
require_once BASEPATH.'libraries/Session/Session_driver.php';
require_once BASEPATH.'libraries/Session/drivers/Session_memcached_driver.php';
$params = array('save_path' => NULL, 'match_ip' => FALSE, 'cookie_name' => 'ci_session');
$driver = new CI_Session_memcached_driver($params);
$open = $driver->open('', 'name');
echo json_encode(array('open' => norm($open), 'errors' => $errors));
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
		$this->assertSame('failure', $data['open']);
		$this->assertSame(array(), $data['errors']);
	}
}
