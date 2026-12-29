<?php

if ( ! class_exists('CI_DB', FALSE))
{
	class_exists('Mock_Database_DB_Driver');
}

require_once SYSTEM_PATH.'database/drivers/pdo/pdo_driver.php';
require_once SYSTEM_PATH.'database/drivers/pdo/subdrivers/pdo_odbc_driver.php';

class DB_pdo_odbc_driver_test_Driver extends CI_DB_pdo_odbc_driver {

	public $display_errors = array();

	public function display_error($error = '', $swap = '', $native = FALSE)
	{
		$this->display_errors[] = $error;
		return 'display_error:'.$error;
	}

	public function list_tables_sql($prefix_limit = FALSE)
	{
		return $this->_list_tables($prefix_limit);
	}

	public function list_columns_sql($table = '')
	{
		return $this->_list_columns($table);
	}

	public function escape_str_raw($str)
	{
		return $this->_escape_str($str);
	}
}

class DB_pdo_odbc_driver_test extends CI_TestCase {

	protected function _driver($params = array())
	{
		return new DB_pdo_odbc_driver_test_Driver(array_merge(array(
			'dbdriver' => 'pdo',
			'dbprefix' => 'ci_',
			'db_debug' => FALSE
		), $params));
	}

	// --------------------------------------------------------------------

	public function test_dsn_keeps_preconfigured_string()
	{
		$driver = $this->_driver(array('dsn' => 'odbc:DSN=Existing'));
		$this->assertSame('odbc:DSN=Existing', $driver->dsn);
	}

	// --------------------------------------------------------------------

	public function test_dsn_predefined_name_from_database_or_dsn_property()
	{
		$driver = $this->_driver(array('database' => 'MyDSN'));
		$this->assertSame('odbc:DSN=MyDSN', $driver->dsn);

		$driver = $this->_driver(array('DSN' => 'NamedDSN', 'database' => 'Ignored'));
		$this->assertSame('odbc:DSN=NamedDSN', $driver->dsn);
	}

	// --------------------------------------------------------------------

	public function test_dsn_builds_default_ibm_db2_string()
	{
		$driver = $this->_driver(array(
			'hostname' => 'db.example',
			'database' => 'sample'
		));

		$this->assertSame(
			'odbc:DRIVER={IBM DB2 ODBC DRIVER};DATABASE=sample;HOSTNAME=db.example;PROTOCOL=TCPIP;',
			$driver->dsn
		);
	}

	// --------------------------------------------------------------------

	public function test_dsn_uses_uppercase_and_lowercase_overrides()
	{
		$driver = $this->_driver(array(
			'HOSTNAME' => 'upper.example',
			'DATABASE' => 'upperdb',
			'PORT' => '50000',
			'DRIVER' => 'Custom Driver',
			'PROTOCOL' => 'TCPIP'
		));
		$this->assertSame(
			'odbc:DRIVER={Custom Driver};DATABASE=upperdb;HOSTNAME=upper.example;PORT=50000;PROTOCOL=TCPIP;',
			$driver->dsn
		);

		$driver = $this->_driver(array(
			'hostname' => 'db.example',
			'port' => '50001',
			'database' => 'sample'
		));
		$this->assertSame(
			'odbc:DRIVER={IBM DB2 ODBC DRIVER};DATABASE=sample;HOSTNAME=db.example;PORT=50001;PROTOCOL=TCPIP;',
			$driver->dsn
		);

		$driver = $this->_driver(array(
			'hostname' => 'db.example',
			'PORT' => '50002'
		));
		$this->assertStringContains('HOSTNAME=db.example;PORT=50002;', $driver->dsn);
		$this->assertFalse(strpos($driver->dsn, 'PORT=;') !== FALSE);
	}

	// --------------------------------------------------------------------

	public function test_metadata_queries_and_unquoted_escape_character()
	{
		$driver = $this->_driver(array('schema' => 'sales'));

		$this->assertSame(
			"SELECT table_name FROM information_schema.tables WHERE table_schema = 'sales'",
			$driver->list_tables_sql()
		);

		$sql = $driver->list_tables_sql(TRUE);
		$this->assertStringContains("table_schema = 'sales'", $sql);
		$this->assertStringContains("table_name LIKE '%'", $sql);
		$this->assertStringContains("{escape '!'}", $sql);

		$this->assertSame(
			"SELECT column_name FROM information_schema.columns WHERE table_name = ''",
			$driver->list_columns_sql('items')
		);
	}

	// --------------------------------------------------------------------

	public function test_returning_statements_and_unsupported_escape()
	{
		$driver = $this->_driver();

		$this->assertFalse($driver->is_write_type('INSERT INTO items (name) VALUES (\'a\') RETURNING id'));
		$this->assertFalse($driver->is_write_type('UPDATE items SET name = \'b\' RETURNING name'));
		$this->assertTrue($driver->is_write_type('INSERT INTO items (name) VALUES (\'a\')'));

		$this->assertSame('', $driver->escape_str_raw('value'));
		$this->assertSame(array('db_unsupported_feature'), $driver->display_errors);
	}
}
