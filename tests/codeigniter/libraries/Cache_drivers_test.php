<?php

class Cache_drivers_test extends CI_TestCase {

	public function set_up()
	{
		require_once SYSTEM_PATH.'libraries/Driver.php';
	}

	// --------------------------------------------------------------------

	public function test_apc_driver_operations()
	{
		if (extension_loaded('apc'))
		{
			$this->markTestSkipped('APC extension is loaded; cannot stub extension functions.');
		}

		$script = str_replace('__PROJECT_BASE__', var_export(PROJECT_BASE, TRUE), <<<'PHP'
define('BASEPATH', __PROJECT_BASE__.'system/');
define('ENVIRONMENT', 'development');
function log_message($level, $message)
{
    return TRUE;
}
$GLOBALS['apc_data'] = array();
$GLOBALS['apc_store_calls'] = array();
$GLOBALS['apc_cache_info_result'] = FALSE;
function apc_fetch($key, &$success = NULL)
{
    if (array_key_exists($key, $GLOBALS['apc_data']))
    {
        $success = TRUE;
        return $GLOBALS['apc_data'][$key];
    }

    $success = FALSE;
    return FALSE;
}
function apc_store($key, $value, $ttl = 0)
{
    $GLOBALS['apc_store_calls'][] = array($key, $value, $ttl);
    $GLOBALS['apc_data'][$key] = $value;
    return TRUE;
}
function apc_delete($key)
{
    if (array_key_exists($key, $GLOBALS['apc_data']))
    {
        unset($GLOBALS['apc_data'][$key]);
        return TRUE;
    }

    return FALSE;
}
function apc_inc($key, $step = 1)
{
    $GLOBALS['apc_data'][$key] = (isset($GLOBALS['apc_data'][$key]) ? $GLOBALS['apc_data'][$key] : 0) + $step;
    return $GLOBALS['apc_data'][$key];
}
function apc_dec($key, $step = 1)
{
    $GLOBALS['apc_data'][$key] = (isset($GLOBALS['apc_data'][$key]) ? $GLOBALS['apc_data'][$key] : 0) - $step;
    return $GLOBALS['apc_data'][$key];
}
function apc_clear_cache($type = '')
{
    $GLOBALS['apc_clear_type'] = $type;
    $GLOBALS['apc_data'] = array();
    return TRUE;
}
function apc_cache_info($type = '', $limited = FALSE)
{
    $GLOBALS['apc_cache_info_args'] = array($type, $limited);
    return $GLOBALS['apc_cache_info_result'];
}
require BASEPATH.'libraries/Driver.php';
require BASEPATH.'libraries/Cache/drivers/Cache_apc.php';
$driver = new CI_Cache_apc();
$results = array();
$results['get_missing'] = $driver->get('missing');
$results['save'] = $driver->save('key', array('a' => 1), 120);
$results['store_calls'] = $GLOBALS['apc_store_calls'];
$results['get_existing'] = $driver->get('key');
$results['delete_existing'] = $driver->delete('key');
$results['delete_missing'] = $driver->delete('key');
$results['increment'] = $driver->increment('counter', 3);
$results['decrement'] = $driver->decrement('counter', 1);
$results['clean'] = $driver->clean();
$results['clear_type'] = $GLOBALS['apc_clear_type'];
$results['cache_info_false'] = $driver->cache_info('user');
$results['cache_info_args'] = $GLOBALS['apc_cache_info_args'];
$GLOBALS['apc_cache_info_result'] = array('cache_list' => array());
$results['metadata_empty'] = $driver->get_metadata('key');
$GLOBALS['apc_cache_info_result'] = array('cache_list' => array(
    array('info' => 'other', 'ttl' => 10, 'mtime' => 100),
    array('info' => 'key', 'ttl' => 60, 'mtime' => 1000)
));
$GLOBALS['apc_data']['key'] = 'value';
$results['metadata'] = $driver->get_metadata('key');
unset($GLOBALS['apc_data']['key']);
$results['metadata_fetch_fail'] = $driver->get_metadata('key');
$results['is_supported'] = $driver->is_supported();
echo json_encode($results);
PHP
);

		$response = $this->_run_script($script);
		$data = json_decode($response['output'], TRUE);
		$this->assertTrue(is_array($data), $response['output'].$response['stderr']);

		$this->assertFalse($data['get_missing']);
		$this->assertTrue($data['save']);
		$this->assertSame(array(array('key', array('a' => 1), 120)), $data['store_calls']);
		$this->assertSame(array('a' => 1), $data['get_existing']);
		$this->assertTrue($data['delete_existing']);
		$this->assertFalse($data['delete_missing']);
		$this->assertSame(3, $data['increment']);
		$this->assertSame(2, $data['decrement']);
		$this->assertTrue($data['clean']);
		$this->assertSame('user', $data['clear_type']);
		$this->assertFalse($data['cache_info_false']);
		$this->assertSame(array('user', FALSE), $data['cache_info_args']);
		$this->assertFalse($data['metadata_empty']);
		$this->assertSame(array('expire' => 1060, 'mtime' => 60, 'data' => 'value'), $data['metadata']);
		$this->assertFalse($data['metadata_fetch_fail']);
		$this->assertFalse($data['is_supported']);
	}

	// --------------------------------------------------------------------

	public function test_wincache_driver_operations()
	{
		if (extension_loaded('wincache'))
		{
			$this->markTestSkipped('WinCache extension is loaded; cannot stub extension functions.');
		}

		$script = str_replace('__PROJECT_BASE__', var_export(PROJECT_BASE, TRUE), <<<'PHP'
define('BASEPATH', __PROJECT_BASE__.'system/');
define('ENVIRONMENT', 'development');
function log_message($level, $message)
{
    return TRUE;
}
$GLOBALS['wincache_data'] = array();
$GLOBALS['wincache_set_calls'] = array();
$GLOBALS['wincache_info_calls'] = array();
$GLOBALS['wincache_cache_info'] = array('summary' => TRUE);
$GLOBALS['wincache_metadata'] = array();
function wincache_ucache_get($key, &$success = NULL)
{
    if (array_key_exists($key, $GLOBALS['wincache_data']))
    {
        $success = TRUE;
        return $GLOBALS['wincache_data'][$key];
    }

    $success = FALSE;
    return FALSE;
}
function wincache_ucache_set($key, $value, $ttl = 0)
{
    $GLOBALS['wincache_set_calls'][] = array($key, $value, $ttl);
    $GLOBALS['wincache_data'][$key] = $value;
    return TRUE;
}
function wincache_ucache_delete($key)
{
    if (array_key_exists($key, $GLOBALS['wincache_data']))
    {
        unset($GLOBALS['wincache_data'][$key]);
        return TRUE;
    }

    return FALSE;
}
function wincache_ucache_inc($key, $step = 1, &$success = NULL)
{
    if ( ! array_key_exists($key, $GLOBALS['wincache_data']))
    {
        $success = FALSE;
        return FALSE;
    }

    $GLOBALS['wincache_data'][$key] += $step;
    $success = TRUE;
    return $GLOBALS['wincache_data'][$key];
}
function wincache_ucache_dec($key, $step = 1, &$success = NULL)
{
    if ( ! array_key_exists($key, $GLOBALS['wincache_data']))
    {
        $success = FALSE;
        return FALSE;
    }

    $GLOBALS['wincache_data'][$key] -= $step;
    $success = TRUE;
    return $GLOBALS['wincache_data'][$key];
}
function wincache_ucache_clear()
{
    $GLOBALS['wincache_data'] = array();
    return TRUE;
}
function wincache_ucache_info($summary = FALSE, $key = NULL)
{
    $GLOBALS['wincache_info_calls'][] = array($summary, $key);

    if ($summary === TRUE)
    {
        return $GLOBALS['wincache_cache_info'];
    }

    if ($key !== NULL && isset($GLOBALS['wincache_metadata'][$key]))
    {
        return $GLOBALS['wincache_metadata'][$key];
    }

    return FALSE;
}
require BASEPATH.'libraries/Driver.php';
require BASEPATH.'libraries/Cache/drivers/Cache_wincache.php';
$driver = new CI_Cache_wincache();
$results = array();
$results['get_missing'] = $driver->get('missing');
$results['save'] = $driver->save('key', 'value', 90);
$results['set_calls'] = $GLOBALS['wincache_set_calls'];
$results['get_existing'] = $driver->get('key');
$results['delete_existing'] = $driver->delete('key');
$results['delete_missing'] = $driver->delete('key');
$driver->save('num', 5, 60);
$results['increment'] = $driver->increment('num', 3);
$results['decrement'] = $driver->decrement('num', 2);
$results['increment_missing'] = $driver->increment('missing_num', 1);
$results['decrement_missing'] = $driver->decrement('missing_num', 1);
$results['get_num'] = $driver->get('num');
$results['clean'] = $driver->clean();
$results['get_after_clean'] = $driver->get('num');
$results['cache_info'] = $driver->cache_info();
$GLOBALS['wincache_metadata']['ok'] = array(
    'ucache_entries' => array(
        array(),
        array('age_seconds' => 5, 'ttl_seconds' => 60, 'hitcount' => 3)
    )
);
$results['metadata'] = $driver->get_metadata('ok');
$results['metadata_missing'] = $driver->get_metadata('missing');
$results['info_calls'] = $GLOBALS['wincache_info_calls'];
$results['is_supported'] = $driver->is_supported();
echo json_encode($results);
PHP
);

		$response = $this->_run_script($script);
		$data = json_decode($response['output'], TRUE);
		$this->assertTrue(is_array($data), $response['output'].$response['stderr']);

		$this->assertFalse($data['get_missing']);
		$this->assertTrue($data['save']);
		$this->assertSame(array(array('key', 'value', 90)), $data['set_calls']);
		$this->assertSame('value', $data['get_existing']);
		$this->assertTrue($data['delete_existing']);
		$this->assertFalse($data['delete_missing']);
		$this->assertSame(8, $data['increment']);
		$this->assertSame(6, $data['decrement']);
		$this->assertFalse($data['increment_missing']);
		$this->assertFalse($data['decrement_missing']);
		$this->assertSame(6, $data['get_num']);
		$this->assertTrue($data['clean']);
		$this->assertFalse($data['get_after_clean']);
		$this->assertSame(array('summary' => TRUE), $data['cache_info']);
		$this->assertSame(array('expire' => 55, 'hitcount' => 3, 'age' => 5, 'ttl' => 60), $data['metadata']);
		$this->assertFalse($data['metadata_missing']);
		$this->assertSame(
			array(
				array(TRUE, NULL),
				array(FALSE, 'ok'),
				array(FALSE, 'missing')
			),
			$data['info_calls']
		);
		$this->assertFalse($data['is_supported']);
	}

	// --------------------------------------------------------------------

	public function test_memcached_driver_operations()
	{
		if (extension_loaded('memcached') || extension_loaded('memcache'))
		{
			$this->markTestSkipped('Memcache extension is loaded; cannot stub client classes.');
		}

		$script = str_replace('__PROJECT_BASE__', var_export(PROJECT_BASE, TRUE), <<<'PHP'
define('BASEPATH', __PROJECT_BASE__.'system/');
define('ENVIRONMENT', 'development');
function log_message($level, $message)
{
    return TRUE;
}
class Memcached
{
    public $store = array();
    public $servers = array();
    public $set_calls = array();
    public $flushed = 0;
    public $closed = FALSE;

    public function addServer($host, $port, $weight = 1)
    {
        $this->servers[] = array($host, $port, $weight);
        return TRUE;
    }

    public function get($key)
    {
        return array_key_exists($key, $this->store) ? $this->store[$key] : FALSE;
    }

    public function set($key, $value, $ttl = 0)
    {
        $this->set_calls[] = array($key, $value, $ttl);
        $this->store[$key] = $value;
        return TRUE;
    }

    public function delete($key)
    {
        if (array_key_exists($key, $this->store))
        {
            unset($this->store[$key]);
            return TRUE;
        }

        return FALSE;
    }

    public function increment($key, $offset = 1)
    {
        if ( ! isset($this->store[$key]) || ! is_int($this->store[$key]))
        {
            return FALSE;
        }

        $this->store[$key] += $offset;
        return $this->store[$key];
    }

    public function decrement($key, $offset = 1)
    {
        if ( ! isset($this->store[$key]) || ! is_int($this->store[$key]))
        {
            return FALSE;
        }

        $this->store[$key] -= $offset;
        return $this->store[$key];
    }

    public function add($key, $value = 0)
    {
        $this->store[$key] = $value;
        return TRUE;
    }

    public function flush()
    {
        $this->store = array();
        $this->flushed++;
        return TRUE;
    }

    public function getStats()
    {
        return array('server' => 'stats');
    }

    public function quit()
    {
        $this->closed = TRUE;
    }
}
class Cache_test_memcached_config
{
    public $config = array('memcached' => array());

    public function load($file, $use_sections = FALSE, $fail_gracefully = FALSE)
    {
        $GLOBALS['memcached_config_load'] = array($file, $use_sections, $fail_gracefully);
        return FALSE;
    }
}
function &get_instance()
{
    static $ci;
    if ( ! is_object($ci))
    {
        $ci = new stdClass();
        $ci->config = new Cache_test_memcached_config();
    }

    return $ci;
}
require BASEPATH.'libraries/Driver.php';
require BASEPATH.'libraries/Cache/drivers/Cache_memcached.php';
$driver = new CI_Cache_memcached();
$reflection = new ReflectionClass('CI_Cache_memcached');
$property = $reflection->getProperty('_memcached');
if (PHP_VERSION_ID < 80100) { $property->setAccessible(TRUE); }
$client = $property->getValue($driver);
$results = array();
$results['config_load'] = $GLOBALS['memcached_config_load'];
$results['servers'] = $client->servers;
$results['get_missing'] = $driver->get('missing');
$results['save_array'] = $driver->save('array_data', array('a' => 1), 90);
$results['get_array'] = $driver->get('array_data');
$results['save_raw'] = $driver->save('raw_data', 'raw_value', 60, TRUE);
$results['get_raw'] = $driver->get('raw_data');
$results['delete_existing'] = $driver->delete('raw_data');
$results['delete_missing'] = $driver->delete('raw_data');
$results['increment_missing'] = $driver->increment('counter', 3);
$results['increment_existing'] = $driver->increment('counter', 2);
$results['get_counter'] = $driver->get('counter');
$results['decrement_missing'] = $driver->decrement('dec_counter', 2);
$results['decrement_existing'] = $driver->decrement('dec_counter', 1);
$results['get_dec_counter'] = $driver->get('dec_counter');
$results['clean'] = $driver->clean();
$results['flushed'] = $client->flushed;
$results['cache_info'] = $driver->cache_info();
$before = time();
$results['save_meta'] = $driver->save('meta', 'meta_value', 120);
$metadata = $driver->get_metadata('meta');
$results['metadata'] = $metadata;
$results['metadata_time_ok'] = is_array($metadata)
    && $metadata['data'] === 'meta_value'
    && $metadata['mtime'] >= $before
    && $metadata['expire'] === $metadata['mtime'] + 120;
$results['metadata_missing'] = $driver->get_metadata('missing');
$driver->save('raw_meta', 'raw_value', 60, TRUE);
$results['metadata_raw_scalar'] = $driver->get_metadata('raw_meta');
$results['is_supported'] = $driver->is_supported();
echo json_encode($results);
PHP
);

		$response = $this->_run_script($script);
		$data = json_decode($response['output'], TRUE);
		$this->assertTrue(is_array($data), $response['output'].$response['stderr']);

		$this->assertSame(array('memcached', TRUE, TRUE), $data['config_load']);
		$this->assertSame(array(array('127.0.0.1', 11211, 1)), $data['servers']);
		$this->assertFalse($data['get_missing']);
		$this->assertTrue($data['save_array']);
		$this->assertSame(array('a' => 1), $data['get_array']);
		$this->assertTrue($data['save_raw']);
		$this->assertSame('raw_value', $data['get_raw']);
		$this->assertTrue($data['delete_existing']);
		$this->assertFalse($data['delete_missing']);
		$this->assertSame(3, $data['increment_missing']);
		$this->assertSame(5, $data['increment_existing']);
		$this->assertSame(5, $data['get_counter']);
		$this->assertSame(0, $data['decrement_missing']);
		$this->assertSame(-1, $data['decrement_existing']);
		$this->assertSame(-1, $data['get_dec_counter']);
		$this->assertTrue($data['clean']);
		$this->assertSame(1, $data['flushed']);
		$this->assertSame(array('server' => 'stats'), $data['cache_info']);
		$this->assertTrue($data['save_meta']);
		$this->assertTrue($data['metadata_time_ok']);
		$this->assertFalse($data['metadata_missing']);
		$this->assertFalse($data['metadata_raw_scalar']);
		$this->assertFalse($data['is_supported']);
	}

	// --------------------------------------------------------------------

	public function test_memcache_driver_operations_with_legacy_client()
	{
		if (extension_loaded('memcached') || extension_loaded('memcache'))
		{
			$this->markTestSkipped('Memcache extension is loaded; cannot stub client classes.');
		}

		$script = str_replace('__PROJECT_BASE__', var_export(PROJECT_BASE, TRUE), <<<'PHP'
define('BASEPATH', __PROJECT_BASE__.'system/');
define('ENVIRONMENT', 'development');
function log_message($level, $message)
{
    return TRUE;
}
class Memcache
{
    public $store = array();
    public $servers = array();
    public $set_calls = array();
    public $flushed = 0;
    public $closed = FALSE;

    public function addServer($host, $port = 11211, $persistent = TRUE, $weight = 1)
    {
        $this->servers[] = array($host, $port, $persistent, $weight);
        return TRUE;
    }

    public function get($key)
    {
        return array_key_exists($key, $this->store) ? $this->store[$key] : FALSE;
    }

    public function set($key, $value, $flag = 0, $ttl = 0)
    {
        $this->set_calls[] = array($key, $value, $flag, $ttl);
        $this->store[$key] = $value;
        return TRUE;
    }

    public function delete($key)
    {
        if (array_key_exists($key, $this->store))
        {
            unset($this->store[$key]);
            return TRUE;
        }

        return FALSE;
    }

    public function increment($key, $offset = 1)
    {
        if ( ! isset($this->store[$key]) || ! is_int($this->store[$key]))
        {
            return FALSE;
        }

        $this->store[$key] += $offset;
        return $this->store[$key];
    }

    public function decrement($key, $offset = 1)
    {
        if ( ! isset($this->store[$key]) || ! is_int($this->store[$key]))
        {
            return FALSE;
        }

        $this->store[$key] -= $offset;
        return $this->store[$key];
    }

    public function add($key, $value = 0)
    {
        $this->store[$key] = $value;
        return TRUE;
    }

    public function flush()
    {
        $this->store = array();
        $this->flushed++;
        return TRUE;
    }

    public function getStats()
    {
        return array('legacy' => 'stats');
    }

    public function close()
    {
        $this->closed = TRUE;
    }
}
class Cache_test_memcache_config
{
    public $config = array('memcached' => array(
        array('hostname' => 'cache.local', 'port' => 11212)
    ));

    public function load($file, $use_sections = FALSE, $fail_gracefully = FALSE)
    {
        return TRUE;
    }
}
function &get_instance()
{
    static $ci;
    if ( ! is_object($ci))
    {
        $ci = new stdClass();
        $ci->config = new Cache_test_memcache_config();
    }

    return $ci;
}
require BASEPATH.'libraries/Driver.php';
require BASEPATH.'libraries/Cache/drivers/Cache_memcached.php';
$driver = new CI_Cache_memcached();
$reflection = new ReflectionClass('CI_Cache_memcached');
$property = $reflection->getProperty('_memcached');
if (PHP_VERSION_ID < 80100) { $property->setAccessible(TRUE); }
$client = $property->getValue($driver);
$results = array();
$results['servers'] = $client->servers;
$results['get_missing'] = $driver->get('missing');
$results['save'] = $driver->save('key', 'value', 90);
$results['set_calls'] = $client->set_calls;
$results['get_existing'] = $driver->get('key');
$results['delete_existing'] = $driver->delete('key');
$results['delete_missing'] = $driver->delete('key');
$results['increment_missing'] = $driver->increment('counter', 3);
$results['increment_existing'] = $driver->increment('counter', 2);
$results['decrement_missing'] = $driver->decrement('dec_counter', 2);
$results['decrement_existing'] = $driver->decrement('dec_counter', 1);
$results['clean'] = $driver->clean();
$results['flushed'] = $client->flushed;
$results['cache_info'] = $driver->cache_info();
$before = time();
$driver->save('meta', 'meta_value', 120);
$metadata = $driver->get_metadata('meta');
$results['metadata_time_ok'] = is_array($metadata)
    && $metadata['data'] === 'meta_value'
    && $metadata['mtime'] >= $before
    && $metadata['expire'] === $metadata['mtime'] + 120;
$results['metadata_missing'] = $driver->get_metadata('missing');
$results['is_supported'] = $driver->is_supported();
unset($driver);
$results['closed'] = $client->closed;
echo json_encode($results);
PHP
);

		$response = $this->_run_script($script);
		$data = json_decode($response['output'], TRUE);
		$this->assertTrue(is_array($data), $response['output'].$response['stderr']);

		$this->assertSame(array(array('cache.local', 11212, TRUE, 1)), $data['servers']);
		$this->assertFalse($data['get_missing']);
		$this->assertTrue($data['save']);
		$this->assertSame(
			array(array('key', array('value', $data['set_calls'][0][1][1], 90), 0, 90)),
			$data['set_calls']
		);
		$this->assertSame('value', $data['get_existing']);
		$this->assertTrue($data['delete_existing']);
		$this->assertFalse($data['delete_missing']);
		$this->assertSame(3, $data['increment_missing']);
		$this->assertSame(5, $data['increment_existing']);
		$this->assertSame(0, $data['decrement_missing']);
		$this->assertSame(-1, $data['decrement_existing']);
		$this->assertTrue($data['clean']);
		$this->assertSame(1, $data['flushed']);
		$this->assertSame(array('legacy' => 'stats'), $data['cache_info']);
		$this->assertTrue($data['metadata_time_ok']);
		$this->assertFalse($data['metadata_missing']);
		$this->assertFalse($data['is_supported']);
		$this->assertTrue($data['closed']);
	}

	// --------------------------------------------------------------------

	public function test_redis_driver_operations_with_fake_client()
	{
		if (extension_loaded('redis'))
		{
			$this->markTestSkipped('Redis extension is loaded; constructor would attempt a connection.');
		}

		if ( ! class_exists('Cache_test_redis_client', FALSE))
		{
			eval('class Cache_test_redis_client {
				public $data = array();
				public $sets = array();
				public $serialized = array();
				public $flush_count = 0;
				public $info = array("redis_version" => "test");
				public $closed = FALSE;

				public function get($key)
				{
					return array_key_exists($key, $this->data) ? $this->data[$key] : FALSE;
				}

				public function set($key, $value, $ttl = 0)
				{
					$this->sets[] = array($key, $value, $ttl);
					$this->data[$key] = $value;
					return TRUE;
				}

				public function sIsMember($set, $key)
				{
					return isset($this->serialized[$key]);
				}

				public function sAdd($set, $key)
				{
					$this->serialized[$key] = TRUE;
					return TRUE;
				}

				public function delete($key)
				{
					if (array_key_exists($key, $this->data))
					{
						unset($this->data[$key]);
						return 1;
					}

					return 0;
				}

				public function sRem($set, $key)
				{
					unset($this->serialized[$key]);
					return 1;
				}

				public function sRemove($set, $key)
				{
					return $this->sRem($set, $key);
				}

				public function del($key)
				{
					return $this->delete($key);
				}

				public function incrBy($key, $offset)
				{
					$this->data[$key] = (isset($this->data[$key]) ? $this->data[$key] : 0) + $offset;
					return $this->data[$key];
				}

				public function decrBy($key, $offset)
				{
					$this->data[$key] = (isset($this->data[$key]) ? $this->data[$key] : 0) - $offset;
					return $this->data[$key];
				}

				public function flushDB()
				{
					$this->data = array();
					$this->serialized = array();
					$this->flush_count++;
					return TRUE;
				}

				public function info()
				{
					return $this->info;
				}

				public function ttl($key)
				{
					return 30;
				}

				public function close()
				{
					$this->closed = TRUE;
				}
			}');
		}

		$driver = new CI_Cache_redis();
		$client = new Cache_test_redis_client();
		$reflection = new ReflectionClass('CI_Cache_redis');

		$redis = $reflection->getProperty('_redis');
		if (PHP_VERSION_ID < 80100) { $redis->setAccessible(TRUE); }
		$redis->setValue($driver, $client);

		$delete_name = $reflection->getProperty('_delete_name');
		if (PHP_VERSION_ID < 80100) { $delete_name->setAccessible(TRUE); }
		$delete_name->setValue(NULL, 'delete');
		$remove_name = $reflection->getProperty('_sRemove_name');
		if (PHP_VERSION_ID < 80100) { $remove_name->setAccessible(TRUE); }
		$remove_name->setValue(NULL, 'sRem');

		$this->assertFalse($driver->get('missing'));

		$this->assertTrue($driver->save('array_key', array('a' => 1), 60));
		$this->assertSame(array('a' => 1), $driver->get('array_key'));
		$this->assertSame(serialize(array('a' => 1)), $client->data['array_key']);

		$object = new stdClass();
		$object->value = 'object-value';
		$this->assertTrue($driver->save('object_key', $object, 60));
		$this->assertEquals($object, $driver->get('object_key'));

		$this->assertTrue($driver->save('scalar_key', 'scalar-value', 60));
		$this->assertSame('scalar-value', $driver->get('scalar_key'));
		$this->assertSame('scalar-value', $client->data['scalar_key']);

		$this->assertTrue($driver->delete('scalar_key'));
		$this->assertFalse($driver->get('scalar_key'));
		$this->assertFalse($driver->delete('scalar_key'));

		$this->assertSame(5, $driver->increment('counter', 5));
		$this->assertSame(3, $driver->decrement('counter', 2));
		$this->assertSame(3, $driver->get('counter'));

		$this->assertTrue($driver->clean());
		$this->assertSame(1, $client->flush_count);
		$this->assertFalse($driver->get('counter'));

		$this->assertSame(array('redis_version' => 'test'), $driver->cache_info('user'));

		$this->assertTrue($driver->save('meta_key', 'meta_value', 60));
		$before = time();
		$metadata = $driver->get_metadata('meta_key');
		$this->assertTrue(is_array($metadata));
		$this->assertSame('meta_value', $metadata['data']);
		$this->assertTrue($metadata['expire'] >= $before + 30);
		$this->assertTrue($metadata['expire'] <= time() + 30);
		$this->assertFalse($driver->get_metadata('missing'));

		$this->assertFalse($driver->is_supported());

		unset($driver);
		$this->assertTrue($client->closed);
	}

	// --------------------------------------------------------------------

	protected function _run_script($script)
	{
		$response = $this->run_php_cli($script);
		if ($response === FALSE)
		{
			$this->markTestSkipped('PHP CLI binary is not available.');
		}

		$this->assertSame(0, $response['exit_code'], $response['stderr']);

		return $response;
	}

}
