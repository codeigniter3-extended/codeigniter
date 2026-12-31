<?php

require_once SYSTEM_PATH.'libraries/Session/CI_Session_driver_interface.php';
require_once SYSTEM_PATH.'libraries/Session/Session_driver.php';
require_once SYSTEM_PATH.'libraries/Session/drivers/Session_files_driver.php';

class Session_files_driver_test_Driver extends CI_Session_files_driver {

	public $cookie_destroyed = 0;

	protected function _cookie_destroy()
	{
		$this->cookie_destroyed++;
		return TRUE;
	}

	public function file_path()
	{
		return $this->_file_path;
	}

	public function config()
	{
		return $this->_config;
	}

	public function set_file_handle($handle)
	{
		$this->_file_handle = $handle;
	}

	public function set_file_path($path)
	{
		$this->_file_path = $path;
	}
}

class Session_files_driver_test_Close_Fail_Driver extends Session_files_driver_test_Driver {

	public function close()
	{
		return $this->_failure;
	}
}

class Session_files_driver_test extends CI_TestCase {

	protected $base;
	protected $original_save_path;
	protected $original_remote_addr;
	protected $drivers = array();

	public function set_up()
	{
		$this->original_save_path = ini_get('session.save_path');
		$this->original_remote_addr = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : NULL;
		$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

		$this->base = rtrim(sys_get_temp_dir(), '/\\').DIRECTORY_SEPARATOR.'ci_session_files_'.uniqid('', TRUE);
		mkdir($this->base, 0700, TRUE);
	}

	// --------------------------------------------------------------------

	public function tear_down()
	{
		foreach ($this->drivers as $driver)
		{
			$driver->close();
		}
		$this->drivers = array();

		$this->_remove_dir($this->base);

		$this->_ini_set_save_path($this->original_save_path);
		if ($this->original_remote_addr === NULL)
		{
			unset($_SERVER['REMOTE_ADDR']);
		}
		else
		{
			$_SERVER['REMOTE_ADDR'] = $this->original_remote_addr;
		}
	}

	// --------------------------------------------------------------------

	protected function _remove_dir($path)
	{
		if ( ! is_dir($path))
		{
			if (is_file($path))
			{
				@unlink($path);
			}
			return;
		}

		foreach (scandir($path) as $entry)
		{
			if ($entry === '.' OR $entry === '..')
			{
				continue;
			}

			$entry_path = $path.DIRECTORY_SEPARATOR.$entry;
			if (is_dir($entry_path))
			{
				$this->_remove_dir($entry_path);
			}
			else
			{
				@unlink($entry_path);
			}
		}

		@rmdir($path);
	}

	// --------------------------------------------------------------------

	protected function _success()
	{
		return is_php('7') ? TRUE : 0;
	}

	// --------------------------------------------------------------------

	protected function _failure()
	{
		return is_php('7') ? FALSE : -1;
	}

	// --------------------------------------------------------------------

	protected function _ini_set_save_path($value)
	{
		if ( ! headers_sent())
		{
			return ini_set('session.save_path', $value);
		}

		set_error_handler(function ($severity, $message)
		{
			return strpos($message, 'Session ini settings cannot be changed') !== FALSE;
		});
		$result = ini_set('session.save_path', $value);
		restore_error_handler();
		return $result;
	}

	// --------------------------------------------------------------------

	protected function _driver($save_path, $match_ip = FALSE, $class = 'Session_files_driver_test_Driver')
	{
		$params = array(
			'save_path' => $save_path,
			'match_ip' => $match_ip,
			'cookie_name' => 'ci_session',
			'cookie_path' => '/',
			'cookie_domain' => '',
			'cookie_secure' => FALSE,
			'cookie_samesite' => 'Lax',
			'_sid_regexp' => '[a-zA-Z0-9,-]{22,256}'
		);

		if ( ! headers_sent())
		{
			$driver = new $class($params);
		}
		else
		{
			$errors = array();
			set_error_handler(function ($severity, $message) use (&$errors)
			{
				if (strpos($message, 'Session ini settings cannot be changed') !== FALSE)
				{
					return TRUE;
				}

				$errors[] = $severity.': '.$message;
				return TRUE;
			});
			try
			{
				$driver = new $class($params);
			}
			catch (Exception $e)
			{
				restore_error_handler();
				throw $e;
			}
			restore_error_handler();
			$this->assertSame(array(), $errors);
		}

		$this->drivers[] = $driver;
		return $driver;
	}

	// --------------------------------------------------------------------

	public function test_constructor_normalizes_prefixed_and_missing_save_paths()
	{
		$path = $this->base.DIRECTORY_SEPARATOR.'prefixed'.DIRECTORY_SEPARATOR;
		$driver = $this->_driver('3;600;'.$path);
		$config = $driver->config();
		$this->assertSame(rtrim($path, '/\\'), $config['save_path']);
		if ( ! headers_sent())
		{
			$this->assertSame(rtrim($path, '/\\'), ini_get('session.save_path'));
		}

		// Missing save_path falls back to the normalized php.ini value.
		$this->_ini_set_save_path('2;700;'.$this->base.DIRECTORY_SEPARATOR.'ini'.DIRECTORY_SEPARATOR);
		$params = array(
			'match_ip' => FALSE,
			'cookie_name' => 'ci_session',
			'_sid_regexp' => '[a-zA-Z0-9,-]{22,256}'
		);
		$fallback = new Session_files_driver_test_Driver($params);
		$this->drivers[] = $fallback;
		$config = $fallback->config();
		$expected = rtrim(
			preg_replace('/^[0-9]+;(?:[0-9]+;)?/', '', (string) ini_get('session.save_path'), 1),
			'/\\'
		);
		$this->assertSame($expected, $config['save_path']);
	}

	// --------------------------------------------------------------------

	public function test_open_creates_missing_directory_and_builds_match_ip_path()
	{
		$new_dir = $this->base.DIRECTORY_SEPARATOR.'created'.DIRECTORY_SEPARATOR.'nested';
		$driver = $this->_driver($new_dir, TRUE);

		$this->assertSame($this->_success(), $driver->open($new_dir, 'ci_session'));
		$this->assertTrue(is_dir($new_dir));
		$this->assertSame(
			$new_dir.DIRECTORY_SEPARATOR.'ci_session'.md5('127.0.0.1'),
			$driver->file_path()
		);

		// Calling open() on an existing matching directory succeeds.
		$this->assertSame($this->_success(), $driver->open($new_dir, 'ci_session'));

		// A path below a regular file cannot be created.
		$blocker = $this->base.DIRECTORY_SEPARATOR.'blocker';
		file_put_contents($blocker, 'file');
		$failure = $this->_driver($blocker.DIRECTORY_SEPARATOR.'child');
		$errors = array();
		set_error_handler(function ($severity, $message) use (&$errors)
		{
			$errors[] = $message;
			return TRUE;
		});
		$result = $failure->open($blocker.DIRECTORY_SEPARATOR.'child', 'ci_session');
		restore_error_handler();
		$this->assertSame($this->_failure(), $result);
		$this->assertNotEmpty($errors);
	}

	// --------------------------------------------------------------------

	public function test_read_write_lifecycle_and_id_regeneration()
	{
		$driver = $this->_driver($this->base);
		$driver->open($this->base, 'ci_session');

		$this->assertSame('', $driver->read('session-one'));
		$this->assertTrue(is_file($driver->file_path().'session-one'));
		$this->assertSame($this->_success(), $driver->write('session-one', 'first-data'));
		$this->assertTrue($driver->validateId('session-one'));
		$this->assertFalse($driver->validateId('missing-session'));

		// Unchanged data only touches the file (fingerprint branch).
		$before = filemtime($driver->file_path().'session-one');
		$this->assertSame($this->_success(), $driver->write('session-one', 'first-data'));
		$this->assertTrue(filemtime($driver->file_path().'session-one') >= $before);
		$this->assertSame($this->_success(), $driver->close());

		// Reading an existing file sets the non-new flag so updates truncate.
		$second = $this->_driver($this->base);
		$second->open($this->base, 'ci_session');
		$this->assertSame('first-data', $second->read('session-one'));
		// Re-reading an open handle rewinds before reading again.
		$this->assertSame('first-data', $second->read('session-one'));
		$this->assertSame($this->_success(), $second->write('session-one', 'updated-data'));

		// Writing a different session ID closes the old handle and opens a new file.
		$this->assertSame($this->_success(), $second->write('session-two', 'regenerated-data'));
		$this->assertSame($this->_success(), $second->close());
		$this->assertSame($this->_success(), $second->close());

		$third = $this->_driver($this->base);
		$third->open($this->base, 'ci_session');
		$this->assertSame('updated-data', $third->read('session-one'));
		$third->close();

		$fourth = $this->_driver($this->base);
		$fourth->open($this->base, 'ci_session');
		$this->assertSame('regenerated-data', $fourth->read('session-two'));
		$this->assertTrue($fourth->updateTimestamp('session-two', 'unused'));
		$fourth->close();

		// Writing with a failed/closed file handle fails.
		$fourth->set_file_handle(FALSE);
		$this->assertSame($this->_failure(), $fourth->write('session-two', 'after-close'));
	}

	// --------------------------------------------------------------------

	public function test_empty_session_write_and_close_state()
	{
		$driver = $this->_driver($this->base);
		$driver->open($this->base, 'ci_session');

		$this->assertSame('', $driver->read('empty-session'));
		$this->assertSame($this->_success(), $driver->write('empty-session', ''));
		$this->assertSame($this->_success(), $driver->write('empty-session', ''));
		$this->assertSame($this->_success(), $driver->close());
	}

	// --------------------------------------------------------------------

	public function test_destroy_calls_cookie_destroy_and_removes_file()
	{
		$driver = $this->_driver($this->base);
		$driver->open($this->base, 'ci_session');
		$driver->read('destroy-session');
		$driver->write('destroy-session', 'data');
		$file = $driver->file_path().'destroy-session';
		$this->assertTrue(is_file($file));

		$this->assertSame($this->_success(), $driver->destroy('destroy-session'));
		$this->assertSame(1, $driver->cookie_destroyed);
		$this->assertFalse(is_file($file));

		// Destroying an already missing session does not send a cookie.
		$this->assertSame($this->_success(), $driver->destroy('destroy-session'));
		$this->assertSame(1, $driver->cookie_destroyed);

		// A driver that never opened has no matching file and succeeds quietly.
		$unopened = $this->_driver($this->base);
		$this->assertSame($this->_success(), $unopened->destroy('destroy-session'));
		$this->assertSame(0, $unopened->cookie_destroyed);
	}

	// --------------------------------------------------------------------

	public function test_destroy_fallback_when_close_fails()
	{
		$driver = $this->_driver($this->base, FALSE, 'Session_files_driver_test_Close_Fail_Driver');
		$driver->open($this->base, 'ci_session');
		$driver->read('fallback-session');
		$driver->write('fallback-session', 'data');
		$file = $driver->file_path().'fallback-session';

		$this->assertSame($this->_success(), $driver->destroy('fallback-session'));
		$this->assertSame(1, $driver->cookie_destroyed);
		$this->assertFalse(is_file($file));

		$this->assertSame($this->_success(), $driver->destroy('fallback-session'));
		$this->assertSame(1, $driver->cookie_destroyed);

		$unopened = $this->_driver($this->base, FALSE, 'Session_files_driver_test_Close_Fail_Driver');
		$this->assertSame($this->_failure(), $unopened->destroy('fallback-session'));
	}

	// --------------------------------------------------------------------

	public function test_garbage_collector_removes_only_expired_matching_files()
	{
		$driver = $this->_driver($this->base);
		$driver->open($this->base, 'ci_session');
		$prefix = $driver->file_path();

		$expired = $prefix.'0123456789abcdef0123456789abcdef';
		$fresh = $prefix.'11111111111111111111111111111111';
		$invalid = $prefix.'short';
		$foreign = $this->base.DIRECTORY_SEPARATOR.'other0123456789abcdef0123456789abcdef';

		foreach (array($expired, $fresh, $invalid, $foreign) as $file)
		{
			file_put_contents($file, 'x');
		}
		touch($expired, time() - 7200);
		touch($foreign, time() - 7200);
		touch($invalid, time() - 7200);

		// A directory matching the session file pattern is not a session file.
		mkdir($prefix.'22222222222222222222222222222222');

		$this->assertSame($this->_success(), $driver->gc(3600));
		$this->assertFalse(is_file($expired));
		$this->assertTrue(is_file($fresh));
		$this->assertTrue(is_file($invalid));
		$this->assertTrue(is_file($foreign));
		$this->assertTrue(is_dir($prefix.'22222222222222222222222222222222'));

		// Missing save_path fails cleanly.
		$missing = $this->_driver($this->base.DIRECTORY_SEPARATOR.'missing');
		$this->assertSame($this->_failure(), $missing->gc(3600));
	}

	// --------------------------------------------------------------------

	public function test_garbage_collector_match_ip_pattern()
	{
		$driver = $this->_driver($this->base, TRUE);
		$driver->open($this->base, 'ci_session');
		$prefix = $driver->file_path();

		$matching = $prefix.'0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';
		$without_ip = $this->base.DIRECTORY_SEPARATOR.'ci_session0123456789abcdef0123456789abcdef';

		file_put_contents($matching, 'x');
		file_put_contents($without_ip, 'x');
		touch($matching, time() - 7200);
		touch($without_ip, time() - 7200);

		$this->assertSame($this->_success(), $driver->gc(3600));
		$this->assertFalse(is_file($matching));
		$this->assertTrue(is_file($without_ip));
	}

	// --------------------------------------------------------------------

	public function test_read_failure_paths()
	{
		$driver = $this->_driver($this->base);
		$driver->open($this->base, 'ci_session');

		// Closed/failed handle returns the failure value.
		$driver->set_file_handle(FALSE);
		$this->assertSame($this->_failure(), $driver->read('failed-handle'));

		// Failure to open a new file returns the failure value.
		$blocked = $this->_driver($this->base);
		$blocked->set_file_path(
			$this->base.DIRECTORY_SEPARATOR.'missing'.DIRECTORY_SEPARATOR.'ci_session'
		);

		$errors = array();
		set_error_handler(function ($severity, $message) use (&$errors)
		{
			$errors[] = $message;
			return TRUE;
		});
		$result = $blocked->read('blocked-id');
		restore_error_handler();

		$this->assertSame($this->_failure(), $result);
		$this->assertNotEmpty($errors);
	}

}
