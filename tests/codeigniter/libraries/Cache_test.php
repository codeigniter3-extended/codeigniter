<?php

class Cache_Test_Cache extends CI_Cache {
	public function __construct() {}
}

class Cache_test_Null_Config {

	public function item($key, $index = '')
	{
		return NULL;
	}
}

class Cache_test extends CI_TestCase {

	protected $cache_dir;

	public function set_up()
	{
		$this->ci_set_config(array(
			'subclass_prefix' => 'MY_',
			'cache_path' => '',
			'base_url' => 'http://example.com/',
			'charset' => 'UTF-8'
		));

		$this->helper('file');

		$loader = $this->getMockBuilder('CI_Loader')
			->setMethods(array('get_package_paths', 'helper'))
			->getMock();
		$loader->expects($this->any())
			->method('get_package_paths')
			->will($this->returnValue(array(APPPATH, SYSTEM_PATH)));
		$loader->expects($this->any())
			->method('helper')
			->will($this->returnValue(TRUE));

		$ci = $this->ci_instance();
		$ci->load = $loader;

		$this->cache_dir = rtrim(sys_get_temp_dir(), '/\\').DIRECTORY_SEPARATOR.'ci_cache_'.uniqid('', TRUE).DIRECTORY_SEPARATOR;
		mkdir($this->cache_dir, 0777, TRUE);
	}

	// --------------------------------------------------------------------

	public function tear_down()
	{
		if (is_dir($this->cache_dir))
		{
			foreach (glob($this->cache_dir.'*') as $file)
			{
				@unlink($file);
			}

			@rmdir($this->cache_dir);
		}
	}

	// --------------------------------------------------------------------

	public function test_get_loaded_driver_default()
	{
		$cache = new Cache_Test_Cache();

		$this->assertSame('dummy', $cache->get_loaded_driver());
	}

	// --------------------------------------------------------------------

	public function test_get_loaded_driver_returns_current_adapter()
	{
		$cache = new Cache_Test_Cache();
		$reflection = new ReflectionClass('CI_Cache');

		$adapter = $reflection->getProperty('_adapter');
		if (PHP_VERSION_ID < 80100) { $adapter->setAccessible(TRUE); }
		$adapter->setValue($cache, 'file');

		$this->assertSame('file', $cache->get_loaded_driver());
	}

	// --------------------------------------------------------------------

	public function test_redis_default_timeout_is_float()
	{
		$reflection = new ReflectionClass('CI_Cache_redis');
		$defaults = $reflection->getProperty('_default_config');
		if (PHP_VERSION_ID < 80100) { $defaults->setAccessible(TRUE); }
		$config = $defaults->getValue();

		$this->assertArrayHasKey('timeout', $config);
		$this->assertSame(0.0, $config['timeout']);
		$this->assertTrue(is_float($config['timeout']));
	}

	// --------------------------------------------------------------------

	public function test_constructor_uses_supported_adapter()
	{
		$this->_ensure_constructible_cache_class();

		$config = array(
			'adapter' => 'cache_test_supported',
			'backup' => 'cache_test_unavailable_backup',
			'key_prefix' => 'prefix_'
		);
		$drivers = array(
			'cache_test_supported' => $this->_mock_support_driver(TRUE),
			'cache_test_unavailable_backup' => $this->_mock_support_driver(FALSE)
		);

		$cache = new Cache_Test_Constructible($config, $drivers);

		$this->assertSame('cache_test_supported', $cache->get_loaded_driver());
		$this->assertSame('prefix_', $cache->key_prefix);
	}

	// --------------------------------------------------------------------

	public function test_constructor_falls_back_to_supported_backup()
	{
		$this->_ensure_constructible_cache_class();

		$config = array(
			'adapter' => 'cache_test_unavailable_primary',
			'backup' => 'cache_test_supported_backup',
			'key_prefix' => 'backup_'
		);
		$drivers = array(
			'cache_test_unavailable_primary' => $this->_mock_support_driver(FALSE),
			'cache_test_supported_backup' => $this->_mock_support_driver(TRUE)
		);

		$cache = new Cache_Test_Constructible($config, $drivers);

		$this->assertSame('cache_test_supported_backup', $cache->get_loaded_driver());
		$this->assertSame('backup_', $cache->key_prefix);
	}

	// --------------------------------------------------------------------

	public function test_constructor_falls_back_to_dummy_when_no_driver_is_supported()
	{
		$this->_ensure_constructible_cache_class();

		$config = array(
			'adapter' => 'cache_test_unavailable_adapter',
			'backup' => 'cache_test_unavailable_backup_two'
		);
		$drivers = array(
			'cache_test_unavailable_adapter' => $this->_mock_support_driver(FALSE),
			'cache_test_unavailable_backup_two' => $this->_mock_support_driver(FALSE)
		);

		$cache = new Cache_Test_Constructible($config, $drivers);

		$this->assertSame('dummy', $cache->get_loaded_driver());
		$this->assertSame('', $cache->key_prefix);
	}

	// --------------------------------------------------------------------

	public function test_default_cache_uses_dummy_driver()
	{
		$cache = new CI_Cache();

		$this->assertSame('dummy', $cache->get_loaded_driver());
		$this->assertInstanceOf('CI_Cache_dummy', $cache->dummy);
		$this->assertFalse($cache->get('key'));
		$this->assertTrue($cache->save('key', 'value', 60));
		$this->assertTrue($cache->delete('key'));
		$this->assertTrue($cache->increment('key'));
		$this->assertTrue($cache->decrement('key'));
		$this->assertTrue($cache->clean());
		$this->assertFalse($cache->cache_info());
		$this->assertFalse($cache->get_metadata('key'));
	}

	// --------------------------------------------------------------------

	public function test_dummy_driver_methods()
	{
		$driver = new CI_Cache_dummy();

		$this->assertFalse($driver->get('key'));
		$this->assertTrue($driver->save('key', 'value', 60, TRUE));
		$this->assertTrue($driver->delete('key'));
		$this->assertTrue($driver->increment('key', 2));
		$this->assertTrue($driver->decrement('key', 2));
		$this->assertTrue($driver->clean());
		$this->assertFalse($driver->cache_info('user'));
		$this->assertFalse($driver->get_metadata('key'));
		$this->assertTrue($driver->is_supported());
	}

	// --------------------------------------------------------------------

	public function test_file_driver_lifecycle_and_manager_prefix()
	{
		$this->ci_set_config('cache_path', $this->cache_dir);

		$cache = new CI_Cache(array('adapter' => 'file', 'key_prefix' => 'pre_'));

		$this->assertSame('file', $cache->get_loaded_driver());
		$this->assertInstanceOf('CI_Cache_file', $cache->file);
		$this->assertFalse($cache->get('missing'));

		$this->assertTrue($cache->save('item', array('value' => 42), 60));
		$this->assertFileExists($this->cache_dir.'pre_item');
		$this->assertSame(array('value' => 42), $cache->get('item'));

		$metadata = $cache->get_metadata('item');
		$this->assertTrue(is_array($metadata));
		$this->assertArrayHasKey('expire', $metadata);
		$this->assertArrayHasKey('mtime', $metadata);
		$this->assertTrue($metadata['expire'] >= time() + 55);
		$this->assertTrue($metadata['expire'] <= time() + 65);
		$this->assertFalse($cache->get_metadata('missing'));

		$this->assertSame(1, $cache->increment('counter'));
		$this->assertSame(5, $cache->increment('counter', 4));
		$this->assertSame(5, $cache->get('counter'));
		$this->assertSame(3, $cache->decrement('counter', 2));
		$this->assertSame(3, $cache->get('counter'));

		$this->assertFalse($cache->increment('item'));
		$this->assertFalse($cache->decrement('item'));

		$this->assertTrue($cache->save('text', 'hello'));
		$this->assertFalse($cache->increment('text'));
		$this->assertFalse($cache->decrement('text'));

		$this->assertTrue($cache->delete('item'));
		$this->assertFalse($cache->get('item'));
		$this->assertFalse($cache->delete('item'));

		$info = $cache->cache_info();
		$this->assertTrue(is_array($info));
		$this->assertTrue(count($info) > 0);

		$this->assertTrue($cache->clean());
		$this->assertFalse($cache->get('counter'));
		$this->assertFalse($cache->get('text'));
	}

	// --------------------------------------------------------------------

	public function test_file_driver_expiration_and_metadata_rules()
	{
		$this->ci_set_config('cache_path', $this->cache_dir);

		$driver = new CI_Cache_file();

		$this->assertTrue($driver->save('forever', 'keep', 0));
		$this->assertSame('keep', $driver->get('forever'));

		$this->assertTrue($driver->save('expired', 'old', 60));
		$file = $this->cache_dir.'expired';
		$data = unserialize(file_get_contents($file));
		$data['time'] = time() - 120;
		file_put_contents($file, serialize($data));

		$this->assertFalse($driver->get('expired'));
		$this->assertFalse(file_exists($file));

		file_put_contents($this->cache_dir.'odd', serialize('not-an-array'));
		$this->assertFalse($driver->get_metadata('odd'));

		file_put_contents($this->cache_dir.'missing_time', serialize(array('ttl' => 60)));
		$this->assertFalse($driver->get_metadata('missing_time'));
	}

	// --------------------------------------------------------------------

	public function test_file_driver_handles_corrupt_cache_records()
	{
		$this->ci_set_config('cache_path', $this->cache_dir);

		$driver = new CI_Cache_file();

		file_put_contents($this->cache_dir.'scalar', serialize('not-an-array'));
		file_put_contents($this->cache_dir.'missing_time', serialize(array('ttl' => 60)));
		file_put_contents($this->cache_dir.'missing_data', serialize(array('ttl' => 60, 'time' => time())));
		file_put_contents($this->cache_dir.'malformed', 'not-serialized');

		$results = $this->ci_call_without_php_errors(function () use ($driver)
		{
			return array(
				$driver->get('scalar'),
				$driver->get('missing_time'),
				$driver->get('missing_data'),
				$driver->get('malformed'),
				$driver->get_metadata('scalar'),
				$driver->get_metadata('missing_time'),
				$driver->get_metadata('malformed'),
				$driver->increment('scalar'),
				$driver->decrement('missing_data')
			);
		});

		$this->assertSame(array(FALSE, FALSE, FALSE, FALSE, FALSE, FALSE, FALSE, 1, -1), $results);

		$this->assertTrue($this->ci_call_without_php_errors(function () use ($driver)
		{
			return $driver->save('null_value', NULL);
		}));
		$this->assertNull($this->ci_call_without_php_errors(function () use ($driver)
		{
			return $driver->get('null_value');
		}));
	}

	// --------------------------------------------------------------------

	public function test_file_driver_operations_fail_for_unavailable_path()
	{
		$this->ci_set_config('cache_path', $this->cache_dir.'missing'.DIRECTORY_SEPARATOR);

		$driver = new CI_Cache_file();

		$this->assertFalse($driver->is_supported());
		$this->assertFalse($driver->save('id', 'data'));
		$this->assertFalse($driver->get('id'));
		$this->assertFalse($driver->delete('id'));
		$this->assertFalse($driver->cache_info());
		$this->assertFalse($driver->clean());
	}

	// --------------------------------------------------------------------

	public function test_file_driver_null_and_empty_inputs()
	{
		$this->ci_set_config('cache_path', $this->cache_dir);

		$driver = new CI_Cache_file();
		$results = $this->ci_call_without_php_errors(function () use ($driver)
		{
			return array(
				$driver->save(NULL, 'x'),
				$driver->save('', 'x'),
				$driver->delete(NULL),
				$driver->delete(''),
				$driver->get_metadata(NULL),
				$driver->get_metadata(''),
				$driver->get(NULL),
				$driver->get('')
			);
		});

		$this->assertSame(array(FALSE, FALSE, FALSE, FALSE, FALSE, FALSE, FALSE, FALSE), $results);

		$this->assertTrue($this->ci_call_without_php_errors(function () use ($driver)
		{
			return $driver->save('0', 'zero');
		}));
		$this->assertSame('zero', $this->ci_call_without_php_errors(function () use ($driver)
		{
			return $driver->get('0');
		}));
		$metadata = $driver->get_metadata('0');
		$this->assertTrue(is_array($metadata));
		$this->assertTrue($driver->delete('0'));
		$this->assertFalse($driver->get('0'));

		$old_config = $this->ci_instance->config;
		$this->ci_instance_var('config', new Cache_test_Null_Config());
		$null_driver = $this->ci_call_without_php_errors(function ()
		{
			return new CI_Cache_file();
		});
		$property = new ReflectionProperty('CI_Cache_file', '_cache_path');
		if (PHP_VERSION_ID < 80100) { $property->setAccessible(TRUE); }
		$this->assertSame(APPPATH.'cache/', $property->getValue($null_driver));

		$this->ci_instance_var('config', $old_config);
		$this->ci_set_config('cache_path', '');
		$empty_driver = $this->ci_call_without_php_errors(function ()
		{
			return new CI_Cache_file();
		});
		$this->assertSame(APPPATH.'cache/', $property->getValue($empty_driver));
	}

	// --------------------------------------------------------------------

	public function test_file_driver_casts_numeric_ids()
	{
		$this->ci_set_config('cache_path', $this->cache_dir);

		$driver = new CI_Cache_file();
		$result = $this->ci_call_without_php_errors(function () use ($driver)
		{
			return array(
				$driver->save(123, 'numeric'),
				$driver->get(123),
				is_array($driver->get_metadata(123)),
				$driver->delete(123),
				$driver->get(123),
				$driver->get_metadata(123),
				$driver->delete(123)
			);
		});

		$this->assertSame(array(TRUE, 'numeric', TRUE, TRUE, FALSE, FALSE, FALSE), $result);
	}

	// --------------------------------------------------------------------

	public function test_file_driver_normalizes_cache_paths()
	{
		$property = new ReflectionProperty('CI_Cache_file', '_cache_path');
		if (PHP_VERSION_ID < 80100) { $property->setAccessible(TRUE); }
		$dir = rtrim($this->cache_dir, '/\\');

		foreach (array($dir, $dir.'///', $dir.'/\\') as $path)
		{
			$this->ci_set_config('cache_path', $path);
			$driver = new CI_Cache_file();
			$this->assertSame($dir.DIRECTORY_SEPARATOR, $property->getValue($driver));
		}
	}

	// --------------------------------------------------------------------

	public function test_file_driver_rejects_parent_segment_and_nul_ids()
	{
		$base = $this->cache_dir;
		$cache_dir = $base.'nested'.DIRECTORY_SEPARATOR;
		$sub_dir = $cache_dir.'sub'.DIRECTORY_SEPARATOR;
		mkdir($sub_dir, 0777, TRUE);

		$outside = $base.'outside.txt';
		$contents = serialize(array('time' => time(), 'ttl' => 0, 'data' => 'secret'));
		file_put_contents($outside, $contents);

		$this->ci_set_config('cache_path', $cache_dir);
		$driver = new CI_Cache_file();

		foreach (array('../outside.txt', 'sub/../../outside.txt', 'sub\\..\\..\\outside.txt', '..') as $id)
		{
			$this->assertFalse($driver->get($id), $id);
			$this->assertFalse($driver->get_metadata($id), $id);
			$this->assertFalse($driver->save($id, 'overwritten'), $id);
			$this->assertFalse($driver->increment($id), $id);
			$this->assertFalse($driver->delete($id), $id);
		}

		$this->assertFalse($driver->save("item\0.php", 'data'));
		$this->assertTrue(file_exists($outside));
		$this->assertSame($contents, file_get_contents($outside));

		foreach (array('item', 'sub/item', 'a..b', 'sub/..item', 'item..') as $id)
		{
			$this->assertTrue($driver->save($id, 'value', 0), $id);
			$this->assertSame('value', $driver->get($id), $id);
			$this->assertTrue(is_array($driver->get_metadata($id)), $id);
			$this->assertTrue($driver->delete($id), $id);
			$this->assertFalse($driver->get($id), $id);
		}

		@unlink($outside);
		@rmdir($sub_dir);
		@rmdir($cache_dir);
	}

	// --------------------------------------------------------------------

	public function test_apc_driver_support_detection()
	{
		$driver = new CI_Cache_apc();
		$expected = extension_loaded('apc') && ini_get('apc.enabled');

		$this->assertSame((bool) $expected, $driver->is_supported());
	}

	// --------------------------------------------------------------------

	public function test_wincache_driver_support_detection()
	{
		$driver = new CI_Cache_wincache();
		$expected = extension_loaded('wincache') && ini_get('wincache.ucenabled');

		$this->assertSame((bool) $expected, $driver->is_supported());
	}

	// --------------------------------------------------------------------

	public function test_memcached_driver_support_detection()
	{
		$this->ci_set_config('memcached', array(
			array('hostname' => '127.0.0.1', 'port' => 11211, 'weight' => 1)
		));

		$driver = new CI_Cache_memcached();
		$expected = extension_loaded('memcached') || extension_loaded('memcache');

		$this->assertSame((bool) $expected, $driver->is_supported());
	}

	// --------------------------------------------------------------------

	public function test_redis_driver_unavailable_by_default()
	{
		if (extension_loaded('redis'))
		{
			$this->markTestSkipped('Redis extension is loaded; constructor would attempt a connection.');
		}

		$driver = new CI_Cache_redis();

		$this->assertFalse($driver->is_supported());
	}

	// --------------------------------------------------------------------

	protected function _mock_support_driver($supported)
	{
		$driver = $this->getMockBuilder('CI_Cache_dummy')
			->setMethods(array('is_supported'))
			->getMock();
		$driver->expects($this->any())
			->method('is_supported')
			->will($this->returnValue($supported));

		return $driver;
	}

	// --------------------------------------------------------------------

	protected function _ensure_constructible_cache_class()
	{
		if (class_exists('Cache_Test_Constructible', FALSE))
		{
			return;
		}

		eval('class Cache_Test_Constructible extends CI_Cache {
			public function __construct($config = array(), $drivers = array())
			{
				foreach ($drivers as $name => $driver)
				{
					$this->$name = $driver;
				}

				parent::__construct($config);
			}
		}');
	}

}
