<?php

class Cache_test extends CI_TestCase {

	public function test_get_loaded_driver_default()
	{
		$reflection = new ReflectionClass('CI_Cache');
		$cache = $reflection->newInstanceWithoutConstructor();

		$this->assertSame('dummy', $cache->get_loaded_driver());
	}

	// --------------------------------------------------------------------

	public function test_get_loaded_driver_returns_current_adapter()
	{
		$reflection = new ReflectionClass('CI_Cache');
		$cache = $reflection->newInstanceWithoutConstructor();

		$adapter = $reflection->getProperty('_adapter');
		$adapter->setAccessible(TRUE);
		$adapter->setValue($cache, 'file');

		$this->assertSame('file', $cache->get_loaded_driver());
	}

	// --------------------------------------------------------------------

	public function test_redis_default_timeout_is_float()
	{
		$reflection = new ReflectionClass('CI_Cache_redis');
		$defaults = $reflection->getProperty('_default_config');
		$defaults->setAccessible(TRUE);
		$config = $defaults->getValue();

		$this->assertArrayHasKey('timeout', $config);
		$this->assertSame(0.0, $config['timeout']);
		$this->assertTrue(is_float($config['timeout']));
	}
}
