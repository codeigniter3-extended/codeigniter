<?php

if ( ! class_exists('CI_DB', FALSE))
{
	class_exists('Mock_Database_DB_Driver');
}

require_once SYSTEM_PATH.'database/drivers/pdo/pdo_driver.php';
require_once SYSTEM_PATH.'database/drivers/pdo/pdo_result.php';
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

	public $error_info = array('00000', NULL, NULL);

	public function quote($str)
	{
		return FALSE;
	}

	public function errorInfo()
	{
		return $this->error_info;
	}
}

class DB_pdo_subdrivers_test_Meta_Statement {

	public $columns;
	public $metadata;

	public function __construct($columns, $metadata)
	{
		$this->columns = $columns;
		$this->metadata = $metadata;
	}

	public function columnCount()
	{
		return $this->columns;
	}

	public function getColumnMeta($index)
	{
		if ($this->metadata === FALSE)
		{
			trigger_error('Driver does not support metadata', E_USER_WARNING);
			return FALSE;
		}

		return $this->metadata[$index];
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

	// --------------------------------------------------------------------

	public function test_pdo_result_handles_unsupported_column_metadata_without_php_errors()
	{
		$driver = new stdClass();
		$driver->conn_id = NULL;
		$driver->result_id = new DB_pdo_subdrivers_test_Meta_Statement(2, FALSE);

		$result = new CI_DB_pdo_result($driver);

		$this->assertSame(
			array(NULL, NULL),
			$this->ci_call_without_php_errors(function () use ($result)
			{
				return $result->list_fields();
			})
		);
		$this->assertFalse(
			$this->ci_call_without_php_errors(function () use ($result)
			{
				return $result->field_data();
			})
		);
	}

	// --------------------------------------------------------------------

	public function test_pdo_error_treats_success_sqlstate_as_clean_even_with_driver_message()
	{
		$driver = $this->_sqlite();
		$driver->conn_id = new DB_pdo_subdrivers_test_Fake_Pdo();
		$driver->conn_id->error_info = array('00000', NULL, ' ((null)[0] at (null):0)');

		$this->assertSame(
			array('code' => '00000', 'message' => ''),
			$driver->error()
		);

		$driver->conn_id->error_info = array('IM001', 0, 'driver does not support this function');
		$this->assertSame(
			array('code' => 'IM001/0', 'message' => 'driver does not support this function'),
			$driver->error()
		);
	}

	// --------------------------------------------------------------------

	public function test_pdo_result_maps_supported_column_metadata()
	{
		$driver = new stdClass();
		$driver->conn_id = NULL;
		$driver->result_id = new DB_pdo_subdrivers_test_Meta_Statement(2, array(
			array('name' => 'id', 'native_type' => 'INTEGER', 'len' => 4, 'flags' => array('primary_key')),
			array('name' => 'name', 'native_type' => 'VARCHAR', 'len' => 40)
		));

		$result = new CI_DB_pdo_result($driver);

		$this->assertSame(array('id', 'name'), $result->list_fields());
		$fields = $result->field_data();
		$this->assertCount(2, $fields);
		$this->assertSame('id', $fields[0]->name);
		$this->assertSame('INTEGER', $fields[0]->type);
		$this->assertSame(4, $fields[0]->max_length);
		$this->assertSame(1, $fields[0]->primary_key);
		$this->assertSame('name', $fields[1]->name);
		$this->assertSame('VARCHAR', $fields[1]->type);
		$this->assertSame(40, $fields[1]->max_length);
		$this->assertSame(0, $fields[1]->primary_key);
	}
}
