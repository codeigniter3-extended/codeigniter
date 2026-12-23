<?php

if ( ! class_exists('CI_DB', FALSE))
{
	class_exists('Mock_Database_DB_Driver');
}

require_once SYSTEM_PATH.'database/drivers/sqlsrv/sqlsrv_driver.php';

class DB_sqlsrv_driver_test_Driver extends CI_DB_sqlsrv_driver {

	public $sqlsrv_version = '5.11.1';

	protected function _sqlsrv_version()
	{
		return $this->sqlsrv_version;
	}
}

if ( ! function_exists('sqlsrv_connect'))
{
	$GLOBALS['db_sqlsrv_driver_test_stub'] = TRUE;

	function sqlsrv_connect($hostname, $options = array())
	{
		$GLOBALS['db_sqlsrv_driver_test_options'] = $options;
		return FALSE;
	}
}
else
{
	$GLOBALS['db_sqlsrv_driver_test_stub'] = FALSE;
}

class DB_sqlsrv_driver_test extends CI_TestCase {

	protected function _connect_options($version)
	{
		$driver = new DB_sqlsrv_driver_test_Driver(array(
			'hostname' => 'localhost',
			'username' => 'user',
			'password' => 'pass',
			'database' => 'database',
			'char_set' => 'utf8',
			'db_debug' => FALSE
		));
		$driver->sqlsrv_version = $version;

		$GLOBALS['db_sqlsrv_driver_test_options'] = NULL;
		$driver->db_connect();

		return $GLOBALS['db_sqlsrv_driver_test_options'];
	}

	// --------------------------------------------------------------------

	public function test_db_connect_enables_format_decimals_for_sqlsrv_5_6_or_newer()
	{
		if ( ! $GLOBALS['db_sqlsrv_driver_test_stub'])
		{
			$this->markTestSkipped('The SQLSRV extension is loaded, so connection options cannot be intercepted.');
		}

		$options = $this->_connect_options('5.6.0');
		$this->assertArrayHasKey('FormatDecimals', $options);
		$this->assertSame(1, $options['FormatDecimals']);

		$options = $this->_connect_options('5.11.1');
		$this->assertArrayHasKey('FormatDecimals', $options);
		$this->assertSame(1, $options['FormatDecimals']);
	}

	// --------------------------------------------------------------------

	public function test_db_connect_omits_format_decimals_for_older_sqlsrv_and_unknown_version()
	{
		if ( ! $GLOBALS['db_sqlsrv_driver_test_stub'])
		{
			$this->markTestSkipped('The SQLSRV extension is loaded, so connection options cannot be intercepted.');
		}

		$options = $this->_connect_options('5.5.9');
		$this->assertArrayNotHasKey('FormatDecimals', $options);

		$options = $this->_connect_options(FALSE);
		$this->assertArrayNotHasKey('FormatDecimals', $options);
	}
}
