<?php

/**
 * Runtime integration tests for cache drivers backed by external services.
 *
 * These tests live outside the default unit suite because they require PHP
 * extensions and running Redis/Memcached services. Run them with
 * tests/travis/external.phpunit.xml against dedicated services.
 */
class Cache_external_drivers_test extends CI_TestCase {

	protected $prefix;

	public function set_up()
	{
		$this->ci_set_config(array(
			'subclass_prefix' => 'MY_',
			'cache_path' => '',
			'base_url' => 'http://example.com/',
			'charset' => 'UTF-8'
		));

		$loader = $this->getMockBuilder('CI_Loader')
			->setMethods(array('get_package_paths'))
			->getMock();
		$loader->expects($this->any())
			->method('get_package_paths')
			->will($this->returnValue(array(APPPATH, SYSTEM_PATH)));

		$ci = $this->ci_instance();
		$ci->load = $loader;

		$this->prefix = 'ci_cache_integration_'.uniqid().'_';
	}

	// --------------------------------------------------------------------

	public function test_redis_cache_driver_lifecycle()
	{
		list($host, $port) = $this->_require_redis();

		$this->ci_set_config('redis', array(
			'host' => $host,
			'port' => $port,
			'timeout' => 1.5
		));

		$cache = new CI_Cache(array('adapter' => 'redis', 'key_prefix' => $this->prefix));

		if ($cache->get_loaded_driver() !== 'redis')
		{
			$this->markTestSkipped('Redis cache driver is not available.');
		}

		$this->assertFalse($cache->get('missing'));

		$this->assertTrue($cache->save('scalar_key', 'scalar-value', 60));
		$this->assertSame('scalar-value', $cache->get('scalar_key'));

		$value = array('one' => 1, 'nested' => array('two' => 2));
		$this->assertTrue($cache->save('array_key', $value, 60));
		$this->assertSame($value, $cache->get('array_key'));

		$object = new stdClass();
		$object->value = 'object-value';
		$this->assertTrue($cache->save('object_key', $object, 60));
		$this->assertEquals($object, $cache->get('object_key'));

		// Exercise the serialized-key set marker transitions.
		$this->assertTrue($cache->save('mixed_key', array('first' => 1), 60));
		$this->assertSame(array('first' => 1), $cache->get('mixed_key'));
		$this->assertTrue($cache->save('mixed_key', 'plain', 60));
		$this->assertSame('plain', $cache->get('mixed_key'));
		$this->assertTrue($cache->save('mixed_key', array('second' => 2), 60));
		$this->assertSame(array('second' => 2), $cache->get('mixed_key'));

		$before = time();
		$this->assertTrue($cache->save('meta_key', 'meta_value', 120));
		$metadata = $cache->get_metadata('meta_key');
		$this->assertTrue(is_array($metadata));
		$this->assertSame('meta_value', $metadata['data']);
		$this->assertTrue($metadata['expire'] >= $before + 110);
		$this->assertTrue($metadata['expire'] <= time() + 120);
		$this->assertFalse($cache->get_metadata('missing'));

		$this->assertSame(5, $cache->increment('counter', 5));
		$this->assertSame(3, $cache->decrement('counter', 2));
		$this->assertEquals(3, $cache->get('counter'));

		$other_prefix = $this->prefix.'other_';
		$other = new CI_Cache(array('adapter' => 'redis', 'key_prefix' => $other_prefix));
		$this->assertSame('redis', $other->get_loaded_driver());
		$this->assertTrue($cache->save('shared_key', 'first-prefix', 60));
		$this->assertFalse($other->get('shared_key'));
		$this->assertTrue($other->save('shared_key', 'second-prefix', 60));
		$this->assertSame('first-prefix', $cache->get('shared_key'));
		$this->assertSame('second-prefix', $other->get('shared_key'));
		$this->assertTrue($other->delete('shared_key'));
		$this->assertSame('first-prefix', $cache->get('shared_key'));
		$this->assertTrue($cache->delete('shared_key'));

		$info = $cache->cache_info();
		$this->assertTrue(is_array($info));
		$this->assertArrayHasKey('redis_version', $info);

		$this->assertTrue($cache->delete('scalar_key'));
		$this->assertFalse($cache->delete('scalar_key'));
		$this->assertFalse($cache->get('scalar_key'));

		$this->assertTrue($cache->clean());
		$this->assertFalse($cache->get('array_key'));
		$this->assertFalse($cache->get('meta_key'));

		// Serialized marker state must still work after a database flush.
		$this->assertTrue($cache->save('after_clean', array('ok' => TRUE), 60));
		$this->assertSame(array('ok' => TRUE), $cache->get('after_clean'));
		$this->assertTrue($cache->clean());
	}

	// --------------------------------------------------------------------

	public function test_redis_cache_driver_expiration()
	{
		list($host, $port) = $this->_require_redis();

		$this->ci_set_config('redis', array(
			'host' => $host,
			'port' => $port,
			'timeout' => 1.5
		));

		$cache = new CI_Cache(array('adapter' => 'redis', 'key_prefix' => $this->prefix));

		if ($cache->get_loaded_driver() !== 'redis')
		{
			$this->markTestSkipped('Redis cache driver is not available.');
		}

		$this->assertTrue($cache->save('expiring', 'value', 1));
		$this->assertSame('value', $cache->get('expiring'));
		sleep(2);

		$this->assertFalse($cache->get('expiring'));
		$this->assertFalse($cache->get_metadata('expiring'));
		$this->assertFalse($cache->delete('expiring'));
	}

	// --------------------------------------------------------------------

	public function test_memcached_cache_driver_lifecycle()
	{
		list($host, $port) = $this->_require_memcached();

		$this->ci_set_config('memcached', array(
			array('hostname' => $host, 'port' => $port, 'weight' => 1)
		));

		$cache = new CI_Cache(array('adapter' => 'memcached', 'key_prefix' => $this->prefix));

		if ($cache->get_loaded_driver() !== 'memcached')
		{
			$this->markTestSkipped('Memcached cache driver is not available.');
		}

		$this->assertFalse($cache->get('missing'));

		$this->assertTrue($cache->save('scalar_key', 'scalar-value', 60));
		$this->assertSame('scalar-value', $cache->get('scalar_key'));

		$value = array('one' => 1, 'nested' => array('two' => 2));
		$this->assertTrue($cache->save('array_key', $value, 60));
		$this->assertSame($value, $cache->get('array_key'));

		$object = new stdClass();
		$object->value = 'object-value';
		$this->assertTrue($cache->save('object_key', $object, 60));
		$this->assertEquals($object, $cache->get('object_key'));

		$this->assertTrue($cache->save('mixed_key', array('first' => 1), 60));
		$this->assertSame(array('first' => 1), $cache->get('mixed_key'));
		$this->assertTrue($cache->save('mixed_key', 'plain', 60));
		$this->assertSame('plain', $cache->get('mixed_key'));

		$before = time();
		$this->assertTrue($cache->save('meta_key', 'meta_value', 120));
		$metadata = $cache->get_metadata('meta_key');
		$this->assertTrue(is_array($metadata));
		$this->assertSame('meta_value', $metadata['data']);
		$this->assertTrue($metadata['mtime'] >= $before);
		$this->assertSame($metadata['mtime'] + 120, $metadata['expire']);
		$this->assertFalse($cache->get_metadata('missing'));

		$this->assertTrue($cache->save('raw_key', 'raw_value', 60, TRUE));
		$this->assertSame('raw_value', $cache->get('raw_key'));
		$this->assertFalse($cache->get_metadata('raw_key'));

		$this->assertSame(3, $cache->increment('counter', 3));
		$this->assertSame(5, $cache->increment('counter', 2));
		$this->assertEquals(5, $cache->get('counter'));

		$this->assertSame(0, $cache->decrement('dec_counter', 2));
		$this->assertSame(0, $cache->decrement('dec_counter', 1));
		$this->assertEquals(0, $cache->get('dec_counter'));

		$other_prefix = $this->prefix.'other_';
		$other = new CI_Cache(array('adapter' => 'memcached', 'key_prefix' => $other_prefix));
		$this->assertSame('memcached', $other->get_loaded_driver());
		$this->assertTrue($cache->save('shared_key', 'first-prefix', 60));
		$this->assertFalse($other->get('shared_key'));
		$this->assertTrue($other->save('shared_key', 'second-prefix', 60));
		$this->assertSame('first-prefix', $cache->get('shared_key'));
		$this->assertSame('second-prefix', $other->get('shared_key'));
		$this->assertTrue($other->delete('shared_key'));
		$this->assertSame('first-prefix', $cache->get('shared_key'));
		$this->assertTrue($cache->delete('shared_key'));

		$info = $cache->cache_info();
		$this->assertTrue(is_array($info));
		$this->assertTrue(count($info) > 0);

		$this->assertTrue($cache->delete('raw_key'));
		$this->assertFalse($cache->delete('raw_key'));
		$this->assertFalse($cache->get('raw_key'));

		$this->assertTrue($cache->clean());
		$this->assertFalse($cache->get('array_key'));
		$this->assertFalse($cache->get('meta_key'));

		$this->assertTrue($cache->save('after_clean', array('ok' => TRUE), 60));
		$this->assertSame(array('ok' => TRUE), $cache->get('after_clean'));
		$this->assertTrue($cache->clean());
	}

	// --------------------------------------------------------------------

	public function test_memcached_cache_driver_expiration()
	{
		list($host, $port) = $this->_require_memcached();

		$this->ci_set_config('memcached', array(
			array('hostname' => $host, 'port' => $port, 'weight' => 1)
		));

		$cache = new CI_Cache(array('adapter' => 'memcached', 'key_prefix' => $this->prefix));

		if ($cache->get_loaded_driver() !== 'memcached')
		{
			$this->markTestSkipped('Memcached cache driver is not available.');
		}

		$this->assertTrue($cache->save('expiring', 'value', 1));
		$this->assertSame('value', $cache->get('expiring'));
		sleep(2);

		$this->assertFalse($cache->get('expiring'));
		$this->assertFalse($cache->get_metadata('expiring'));
		$this->assertFalse($cache->delete('expiring'));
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
		if ( ! extension_loaded('memcached') && ! extension_loaded('memcache'))
		{
			$this->markTestSkipped('Memcached or Memcache extension is not loaded.');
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
