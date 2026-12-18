<?php

class DB_driver_test extends CI_TestCase {

	public function test_initialize()
	{
		$config = Mock_Database_DB::config(DB_DRIVER);
		sscanf(DB_DRIVER, '%[^/]/', $driver_name);
		$driver = $this->{$driver_name}($config[DB_DRIVER]);

		$this->assertTrue($driver->initialize());
	}

	protected function _load_postgre_driver()
	{
		if ( ! class_exists('CI_DB', FALSE))
		{
			class_exists('Mock_Database_DB_Driver');
		}

		require_once SYSTEM_PATH.'database/drivers/postgre/postgre_driver.php';
	}

	// --------------------------------------------------------------------

	public function test_postgre_build_dsn_numeric_port_no_deprecation()
	{
		$this->_load_postgre_driver();
		$config = Mock_Database_DB::config('pgsql');
		$config['pgsql']['port'] = 5432;

		$driver = new CI_DB_postgre_driver($config['pgsql']);
		$method = new ReflectionMethod($driver, '_build_dsn');
		$method->setAccessible(TRUE);

		$errors = array();
		set_error_handler(function ($severity, $message, $file, $line) use (&$errors)
		{
			$errors[] = array($severity, $message, $file, $line);
			return TRUE;
		});

		try
		{
			$method->invoke($driver);
		}
		catch (Exception $e)
		{
			restore_error_handler();
			throw $e;
		}

		restore_error_handler();

		$this->assertSame(array(), $errors);
		$this->assertStringContains('port=5432', $driver->dsn);
		$this->assertStringContains('host=localhost', $driver->dsn);
	}

	// --------------------------------------------------------------------

	public function test_postgre_build_dsn_string_port()
	{
		$this->_load_postgre_driver();
		$config = Mock_Database_DB::config('pgsql');
		$config['pgsql']['port'] = '5432';

		$driver = new CI_DB_postgre_driver($config['pgsql']);
		$method = new ReflectionMethod($driver, '_build_dsn');
		$method->setAccessible(TRUE);
		$method->invoke($driver);

		$this->assertStringContains('port=5432', $driver->dsn);
	}

	// --------------------------------------------------------------------

	protected function pdo($config)
	{
		return new Mock_Database_Drivers_PDO($config);
	}

	protected function mysql($config)
	{
		return new Mock_Database_Drivers_Mysql($config);
	}

	protected function mysqli($config)
	{
		return new Mock_Database_Drivers_Mysqli($config);
	}

	protected function sqlite($config)
	{
		return new Mock_Database_Drivers_Sqlite($config);
	}

	protected function pgsql($config)
	{
		return new Mock_Database_Drivers_Postgre($config);
	}

}