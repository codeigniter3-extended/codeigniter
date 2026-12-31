<?php

if ( ! class_exists('CI_DB', FALSE))
{
	class_exists('Mock_Database_DB_Driver');
}

require_once SYSTEM_PATH.'database/drivers/pdo/pdo_driver.php';
require_once SYSTEM_PATH.'database/drivers/pdo/subdrivers/pdo_sqlite_driver.php';
require_once SYSTEM_PATH.'database/drivers/pdo/subdrivers/pdo_dblib_driver.php';
require_once SYSTEM_PATH.'database/drivers/pdo/subdrivers/pdo_ibm_driver.php';

class DB_pdo_subdrivers_test_Result {

	public function result_object()
	{
		return array();
	}
}

class DB_pdo_subdrivers_test_Fake_Pdo {

	public function quote($str)
	{
		return FALSE;
	}
}

class DB_pdo_subdrivers_test_Ibm_Driver extends CI_DB_pdo_ibm_driver {

	public $queries = array();

	protected function _escape_str($str)
	{
		return str_replace("'", "''", (string) $str);
	}

	public function query($sql, $binds = FALSE, $return_object = NULL)
	{
		$this->queries[] = $sql;
		return new DB_pdo_subdrivers_test_Result();
	}
}

class DB_pdo_subdrivers_test extends CI_TestCase {

	protected function _sqlite($params = array())
	{
		return new CI_DB_pdo_sqlite_driver(array_merge(array(
			'dbdriver' => 'pdo',
			'db_debug' => FALSE
		), $params));
	}

	protected function _dblib($params = array())
	{
		return new CI_DB_pdo_dblib_driver(array_merge(array(
			'dbdriver' => 'pdo',
			'db_debug' => FALSE
		), $params));
	}

	protected function _ibm($params = array())
	{
		return new CI_DB_pdo_ibm_driver(array_merge(array(
			'dbdriver' => 'pdo',
			'db_debug' => FALSE
		), $params));
	}

	// --------------------------------------------------------------------

	public function test_pdo_sqlite_builds_dsn_from_database_or_hostname()
	{
		$driver = $this->_sqlite(array('database' => '/tmp/application.sqlite'));
		$this->assertSame('sqlite:/tmp/application.sqlite', $driver->dsn);
		$this->assertSame('/tmp/application.sqlite', $driver->database);

		$driver = $this->_sqlite(array('hostname' => '/tmp/host.sqlite'));
		$this->assertSame('sqlite:/tmp/host.sqlite', $driver->dsn);
		$this->assertSame('/tmp/host.sqlite', $driver->database);

		$driver = $this->_sqlite();
		$this->assertSame('sqlite::memory:', $driver->dsn);
		$this->assertSame(':memory:', $driver->database);

		$driver = $this->_sqlite(array('dsn' => 'sqlite::memory:'));
		$this->assertSame('sqlite::memory:', $driver->dsn);
	}

	// --------------------------------------------------------------------

	public function test_pdo_escape_str_handles_quote_failure_without_php_errors()
	{
		$driver = $this->_sqlite();
		$driver->conn_id = new DB_pdo_subdrivers_test_Fake_Pdo();

		$escaped = $this->ci_call_without_php_errors(function () use ($driver)
		{
			return $driver->escape_str('value');
		});

		$this->assertSame('', $escaped);
	}

	// --------------------------------------------------------------------

	public function test_pdo_dblib_uses_normalized_subdriver_for_dsn()
	{
		foreach (array('mssql', 'sybase') as $alias)
		{
			$driver = $this->_dblib(array(
				'subdriver' => $alias,
				'hostname' => 'db.example',
				'port' => 1433,
				'database' => 'app',
				'char_set' => 'UTF-8'
			));

			$port_separator = DIRECTORY_SEPARATOR === '\\' ? ',' : ':';
			$this->assertSame('dblib', $driver->subdriver, $alias);
			$this->assertSame(
				'dblib:host=db.example'.$port_separator.'1433;dbname=app;charset=UTF-8',
				$driver->dsn,
				$alias
			);
		}

		$driver = $this->_dblib();
		$this->assertSame('dblib:host=127.0.0.1;charset=utf8', $driver->dsn);
	}

	// --------------------------------------------------------------------

	public function test_pdo_ibm_dsn_uses_configured_port_without_extra_separator()
	{
		$driver = $this->_ibm(array(
			'hostname' => 'db.example',
			'database' => 'sample'
		));
		$this->assertSame(
			'ibm:DRIVER={IBM DB2 ODBC DRIVER};DATABASE=sample;HOSTNAME=db.example;PROTOCOL=TCPIP;',
			$driver->dsn
		);

		$driver = $this->_ibm(array(
			'hostname' => 'db.example',
			'port' => '50001',
			'database' => 'sample'
		));
		$this->assertSame(
			'ibm:DRIVER={IBM DB2 ODBC DRIVER};DATABASE=sample;HOSTNAME=db.example;PORT=50001;PROTOCOL=TCPIP;',
			$driver->dsn
		);

		$driver = $this->_ibm(array(
			'hostname' => 'db.example',
			'PORT' => '50002',
			'port' => '50003'
		));
		$this->assertStringContains('HOSTNAME=db.example;PORT=50002;PROTOCOL=TCPIP;', $driver->dsn);
		$this->assertFalse(strpos($driver->dsn, 'PORT=;') !== FALSE);
		$this->assertFalse(strpos($driver->dsn, 'PORT=50003') !== FALSE);
	}

	// --------------------------------------------------------------------

	public function test_pdo_ibm_field_data_marks_non_key_columns_using_is_null()
	{
		$driver = new DB_pdo_subdrivers_test_Ibm_Driver(array(
			'dbdriver' => 'pdo',
			'dsn' => 'ibm:DSN=test',
			'database' => 'sample',
			'db_debug' => FALSE
		));

		$driver->field_data('items');

		$this->assertCount(1, $driver->queries);
		$this->assertStringContains(
			'CASE WHEN "keyseq" IS NULL THEN 0 ELSE 1 END AS "primary_key"',
			$driver->queries[0]
		);
		$this->assertFalse(strpos($driver->queries[0], 'WHEN NULL') !== FALSE);
	}
}
