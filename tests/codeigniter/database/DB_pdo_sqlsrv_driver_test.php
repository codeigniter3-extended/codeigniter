<?php

if ( ! class_exists('CI_DB', FALSE))
{
	class_exists('Mock_Database_DB_Driver');
}

require_once SYSTEM_PATH.'database/drivers/pdo/pdo_driver.php';
require_once SYSTEM_PATH.'database/drivers/pdo/subdrivers/pdo_sqlsrv_driver.php';

class DB_pdo_sqlsrv_driver_test_Driver extends CI_DB_pdo_sqlsrv_driver {

	public $format_decimals_attribute = NULL;

	protected function _format_decimals_attribute()
	{
		return $this->format_decimals_attribute;
	}
}

class DB_pdo_sqlsrv_driver_test_Base_Driver extends CI_DB_pdo_sqlsrv_driver {

	public function format_decimals_attribute()
	{
		return $this->_format_decimals_attribute();
	}
}

class DB_pdo_sqlsrv_driver_test extends CI_TestCase {

	protected function _driver($attribute)
	{
		$driver = new DB_pdo_sqlsrv_driver_test_Driver(array(
			'dsn' => 'invalid:',
			'char_set' => 'latin1',
			'db_debug' => FALSE
		));
		$driver->format_decimals_attribute = $attribute;

		return $driver;
	}

	// --------------------------------------------------------------------

	public function test_db_connect_sets_format_decimals_attribute()
	{
		$driver = $this->_driver(12345);
		$driver->db_connect();

		$this->assertArrayHasKey(12345, $driver->options);
		$this->assertTrue($driver->options[12345]);
	}

	// --------------------------------------------------------------------

	public function test_db_connect_omits_format_decimals_attribute_when_unavailable()
	{
		$driver = $this->_driver(NULL);
		$driver->db_connect();

		if (defined('PDO::SQLSRV_ATTR_FORMAT_DECIMALS'))
		{
			$this->assertArrayNotHasKey(constant('PDO::SQLSRV_ATTR_FORMAT_DECIMALS'), $driver->options);
		}

		$this->assertArrayNotHasKey(12345, $driver->options);
	}

	// --------------------------------------------------------------------

	public function test_format_decimals_attribute_detection()
	{
		$driver = new DB_pdo_sqlsrv_driver_test_Base_Driver(array(
			'dsn' => 'invalid:',
			'char_set' => 'latin1',
			'db_debug' => FALSE
		));

		if (defined('PDO::SQLSRV_ATTR_FORMAT_DECIMALS'))
		{
			$this->assertSame(constant('PDO::SQLSRV_ATTR_FORMAT_DECIMALS'), $driver->format_decimals_attribute());
		}
		else
		{
			$this->assertNull($driver->format_decimals_attribute());
		}
	}
}
