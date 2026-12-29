<?php

/**
 * Runtime integration tests for session drivers backed by external services.
 *
 * These tests live outside the default unit suite because they require PHP
 * extensions and running Redis/Memcached services. Run them with
 * tests/travis/external.phpunit.xml against dedicated services.
 */
class Session_external_drivers_test extends CI_TestCase {

	public function set_up()
	{
		require_once SYSTEM_PATH.'libraries/Session/CI_Session_driver_interface.php';
		require_once SYSTEM_PATH.'libraries/Session/Session_driver.php';
	}

	// --------------------------------------------------------------------

	public function test_redis_session_driver_lifecycle()
	{
		list($host, $port) = $this->_require_redis();
		require_once SYSTEM_PATH.'libraries/Session/drivers/Session_redis_driver.php';

		$prefix = 'ci_session_integration_'.uniqid().':';
		$save_path = 'tcp://'.$host.':'.$port.'?database=15&timeout=1.5&prefix='.$prefix;
		$id = md5(uniqid('', TRUE));
		$data = 'foo|s:3:"bar";';
		$session_key = $prefix.$id;
		$lock_key = $session_key.':lock';

		$probe = $this->_redis_probe($host, $port, 15);
		$db0 = $this->_redis_probe($host, $port, 0);

		$driver = $this->_redis_driver($save_path);
		$this->_assert_session_success($driver->open('', 'ci_session'));
		$this->assertFalse($driver->validateId($id));
		$this->assertSame('', $driver->read($id));
		$this->assertSame(1, (int) $probe->exists($lock_key));
		$this->assertGreaterThan(0, $probe->ttl($lock_key));

		$this->_assert_session_success($driver->write($id, $data));
		$this->assertSame(1, (int) $probe->exists($session_key));
		$this->assertSame(0, (int) $db0->exists($session_key));
		$this->assertSame($data, $driver->read($id));
		$this->_assert_session_success($driver->updateTimestamp($id, ''));
		$this->assertGreaterThan(0, $probe->ttl($session_key));
		$this->_assert_session_success($driver->write($id, $data));
		$this->_assert_session_success($driver->close());
		$this->assertSame(0, (int) $probe->exists($lock_key));

		$driver = $this->_redis_driver($save_path);
		$this->_assert_session_success($driver->open('', 'ci_session'));
		$this->assertTrue($driver->validateId($id));
		$this->assertSame($data, $driver->read($id));

		$updated = 'foo|s:7:"updated";';
		$this->_assert_session_success($driver->write($id, $updated));
		$this->assertSame($updated, $probe->get($session_key));

		$new_id = md5(uniqid('', TRUE));
		$new_key = $prefix.$new_id;
		$new_lock = $new_key.':lock';
		$new_data = 'bar|s:3:"new";';
		$this->_assert_session_success($driver->write($new_id, $new_data));
		$this->assertSame(0, (int) $probe->exists($lock_key));
		$this->assertSame(1, (int) $probe->exists($new_lock));
		$this->assertSame($new_data, $probe->get($new_key));

		$this->assertSame(1, (int) $probe->del($session_key));
		$this->_assert_session_success($this->_destroy_session($driver, $new_id));
		$this->assertFalse($driver->validateId($new_id));
		$this->assertSame(0, (int) $probe->exists($new_key));
		$this->_assert_session_success($driver->close());
		$this->assertSame(0, (int) $probe->exists($new_lock));

		$probe->close();
		$db0->close();
	}

	// --------------------------------------------------------------------

	public function test_redis_session_driver_expiration()
	{
		list($host, $port) = $this->_require_redis();
		require_once SYSTEM_PATH.'libraries/Session/drivers/Session_redis_driver.php';

		$prefix = 'ci_session_integration_'.uniqid().':';
		$save_path = 'tcp://'.$host.':'.$port.'?database=15&timeout=1.5&prefix='.$prefix;
		$id = md5(uniqid('', TRUE));
		$session_key = $prefix.$id;

		$probe = $this->_redis_probe($host, $port, 15);

		$driver = $this->_redis_driver($save_path, 1);
		$this->_assert_session_success($driver->open('', 'ci_session'));
		$this->assertSame('', $driver->read($id));
		$this->_assert_session_success($driver->write($id, 'foo|s:3:"bar";'));
		$this->_assert_session_success($driver->close());
		$this->assertSame(1, (int) $probe->exists($session_key));

		sleep(2);

		$this->assertSame(0, (int) $probe->exists($session_key));
		$driver = $this->_redis_driver($save_path, 1);
		$this->_assert_session_success($driver->open('', 'ci_session'));
		$this->assertFalse($driver->validateId($id));
		$this->assertSame('', $driver->read($id));
		$this->_assert_session_success($driver->close());

		$probe->close();
	}

	// --------------------------------------------------------------------

	public function test_redis_session_driver_waits_for_existing_lock()
	{
		list($host, $port) = $this->_require_redis();
		require_once SYSTEM_PATH.'libraries/Session/drivers/Session_redis_driver.php';

		$prefix = 'ci_session_integration_'.uniqid().':';
		$save_path = 'tcp://'.$host.':'.$port.'?database=15&timeout=1.5&prefix='.$prefix;
		$id = md5(uniqid('', TRUE));
		$lock_key = $prefix.$id.':lock';

		$probe = $this->_redis_probe($host, $port, 15);
		$this->assertTrue($probe->set($lock_key, time(), 1));

		$driver = $this->_redis_driver($save_path);
		$this->_assert_session_success($driver->open('', 'ci_session'));
		$this->assertSame('', $driver->read($id));
		$this->assertSame(1, (int) $probe->exists($lock_key));
		$this->_assert_session_success($driver->close());
		$this->assertSame(0, (int) $probe->exists($lock_key));

		$probe->close();
	}

	// --------------------------------------------------------------------

	public function test_memcached_session_driver_lifecycle()
	{
		list($host, $port) = $this->_require_memcached();
		require_once SYSTEM_PATH.'libraries/Session/drivers/Session_memcached_driver.php';

		$prefix = 'ci_session:';
		$id = md5(uniqid('', TRUE));
		$data = 'foo|s:3:"bar";';
		$session_key = $prefix.$id;
		$lock_key = $session_key.':lock';

		$probe = $this->_memcached_probe($host, $port);

		$driver = $this->_memcached_driver($host.':'.$port);
		$this->_assert_session_success($driver->open('', 'ci_session'));
		$this->assertFalse($driver->validateId($id));
		$this->assertSame('', $driver->read($id));
		$this->assertTrue($probe->get($lock_key) !== FALSE);

		$this->_assert_session_success($driver->write($id, $data));
		$this->assertSame(1, $this->_memcachedExists($probe, $session_key));
		$this->assertSame($data, $driver->read($id));
		$this->_assert_session_success($driver->updateTimestamp($id, ''));
		$this->_assert_session_success($driver->write($id, $data));
		$this->assertTrue($driver->validateId($id));
		$this->_assert_session_success($driver->close());
		$this->assertFalse($probe->get($lock_key));

		$driver = $this->_memcached_driver($host.':'.$port);
		$this->_assert_session_success($driver->open('', 'ci_session'));
		$this->assertTrue($driver->validateId($id));
		$this->assertSame($data, $driver->read($id));

		$updated = 'foo|s:7:"updated";';
		$this->_assert_session_success($driver->write($id, $updated));
		$this->assertSame($updated, $probe->get($session_key));

		$new_id = md5(uniqid('', TRUE));
		$new_key = $prefix.$new_id;
		$new_lock = $new_key.':lock';
		$new_data = 'bar|s:3:"new";';
		$this->_assert_session_success($driver->write($new_id, $new_data));
		$this->assertFalse($probe->get($lock_key));
		$this->assertTrue($probe->get($new_lock) !== FALSE);
		$this->assertSame($new_data, $probe->get($new_key));

		$probe->delete($session_key);
		$this->_assert_session_success($this->_destroy_session($driver, $new_id));
		$this->assertFalse($driver->validateId($new_id));
		$this->assertFalse($probe->get($new_key));
		$this->_assert_session_success($driver->close());
		$this->assertFalse($probe->get($new_lock));

		$this->_memcachedQuit($probe);
	}

	// --------------------------------------------------------------------

	public function test_memcached_session_driver_expiration()
	{
		list($host, $port) = $this->_require_memcached();
		require_once SYSTEM_PATH.'libraries/Session/drivers/Session_memcached_driver.php';

		$id = md5(uniqid('', TRUE));
		$session_key = 'ci_session:'.$id;

		$probe = $this->_memcached_probe($host, $port);

		$driver = $this->_memcached_driver($host.':'.$port, 1);
		$this->_assert_session_success($driver->open('', 'ci_session'));
		$this->assertSame('', $driver->read($id));
		$this->_assert_session_success($driver->write($id, 'foo|s:3:"bar";'));
		$this->_assert_session_success($driver->close());
		$this->assertSame(1, $this->_memcachedExists($probe, $session_key));

		sleep(2);

		$this->assertSame(0, $this->_memcachedExists($probe, $session_key));
		$driver = $this->_memcached_driver($host.':'.$port, 1);
		$this->_assert_session_success($driver->open('', 'ci_session'));
		$this->assertFalse($driver->validateId($id));
		$this->assertSame('', $driver->read($id));
		$this->_assert_session_success($driver->close());

		$this->_memcachedQuit($probe);
	}

	// --------------------------------------------------------------------

	public function test_memcached_session_driver_waits_for_existing_lock()
	{
		list($host, $port) = $this->_require_memcached();
		require_once SYSTEM_PATH.'libraries/Session/drivers/Session_memcached_driver.php';

		$id = md5(uniqid('', TRUE));
		$lock_key = 'ci_session:'.$id.':lock';

		$probe = $this->_memcached_probe($host, $port);
		$this->assertTrue($probe->add($lock_key, time(), 1));

		$driver = $this->_memcached_driver($host.':'.$port);
		$this->_assert_session_success($driver->open('', 'ci_session'));
		$this->assertSame('', $driver->read($id));
		$this->assertTrue($probe->get($lock_key) !== FALSE);
		$this->_assert_session_success($driver->close());
		$this->assertFalse($probe->get($lock_key));

		$this->_memcachedQuit($probe);
	}

	// --------------------------------------------------------------------

	protected function _redis_driver($save_path, $expiration = 7200)
	{
		$params = array(
			'save_path' => $save_path,
			'match_ip' => FALSE,
			'expiration' => $expiration,
			'cookie_name' => 'ci_session',
			'cookie_path' => '/',
			'cookie_domain' => '',
			'cookie_secure' => FALSE,
			'cookie_samesite' => 'Lax'
		);

		return new CI_Session_redis_driver($params);
	}

	// --------------------------------------------------------------------

	protected function _memcached_driver($save_path, $expiration = 7200)
	{
		$params = array(
			'save_path' => $save_path,
			'match_ip' => FALSE,
			'expiration' => $expiration,
			'cookie_name' => 'ci_session',
			'cookie_path' => '/',
			'cookie_domain' => '',
			'cookie_secure' => FALSE,
			'cookie_samesite' => 'Lax'
		);

		return new CI_Session_memcached_driver($params);
	}

	// --------------------------------------------------------------------

	protected function _redis_probe($host, $port, $database)
	{
		$redis = new Redis();
		$this->assertTrue($redis->connect($host, $port, 1.5));
		$this->assertTrue($redis->select($database));
		return $redis;
	}

	// --------------------------------------------------------------------

	protected function _memcached_probe($host, $port)
	{
		$memcached = new Memcached();
		$memcached->setOption(Memcached::OPT_BINARY_PROTOCOL, TRUE);
		$memcached->addServer($host, $port);
		return $memcached;
	}

	// --------------------------------------------------------------------

	protected function _memcachedExists($probe, $key)
	{
		$probe->get($key);
		return ($probe->getResultCode() === Memcached::RES_SUCCESS) ? 1 : 0;
	}

	// --------------------------------------------------------------------

	protected function _memcachedQuit($probe)
	{
		if (method_exists($probe, 'quit'))
		{
			$probe->quit();
		}
	}

	// --------------------------------------------------------------------

	protected function _destroy_session($driver, $id)
	{
		$errors = array();
		set_error_handler(function ($severity, $message) use (&$errors)
		{
			// destroy() sends an expired session cookie; CLI output may already exist.
			if (strpos($message, 'Cannot modify header information') !== FALSE)
			{
				return TRUE;
			}

			if (error_reporting() & $severity)
			{
				$errors[] = $severity.': '.$message;
			}
			return TRUE;
		});

		$result = $driver->destroy($id);
		restore_error_handler();
		$this->assertSame(array(), $errors);

		return $result;
	}

	// --------------------------------------------------------------------

	protected function _assert_session_success($result)
	{
		$this->assertTrue($result === TRUE OR $result === 0);
	}

	// --------------------------------------------------------------------

	protected function _require_redis()
	{
		if ( ! extension_loaded('redis'))
		{
			$this->markTestSkipped('Redis extension is not loaded.');
		}

		$host = getenv('CI_REDIS_HOST');
		$host = ($host === FALSE OR $host === '') ? '127.0.0.1' : $host;
		$port = getenv('CI_REDIS_PORT');
		$port = ($port === FALSE OR $port === '') ? 6379 : (int) $port;

		$socket = @fsockopen($host, $port, $errno, $errstr, 1.0);
		if ( ! is_resource($socket))
		{
			$this->markTestSkipped('Redis server is not reachable at '.$host.':'.$port.'.');
		}
		fclose($socket);

		return array($host, $port);
	}

	// --------------------------------------------------------------------

	protected function _require_memcached()
	{
		if ( ! extension_loaded('memcached'))
		{
			$this->markTestSkipped('Memcached extension is not loaded.');
		}

		$host = getenv('CI_MEMCACHED_HOST');
		$host = ($host === FALSE OR $host === '') ? '127.0.0.1' : $host;
		$port = getenv('CI_MEMCACHED_PORT');
		$port = ($port === FALSE OR $port === '') ? 11211 : (int) $port;

		$socket = @fsockopen($host, $port, $errno, $errstr, 1.0);
		if ( ! is_resource($socket))
		{
			$this->markTestSkipped('Memcached server is not reachable at '.$host.':'.$port.'.');
		}
		fclose($socket);

		return array($host, $port);
	}

}
