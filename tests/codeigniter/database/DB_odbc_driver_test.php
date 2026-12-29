<?php

if ( ! class_exists('CI_DB', FALSE))
{
	class_exists('Mock_Database_DB_Driver');
}

require_once SYSTEM_PATH.'database/drivers/odbc/odbc_driver.php';

class DB_odbc_driver_test_Driver extends CI_DB_odbc_driver {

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

	public function field_data_sql($table)
	{
		return $this->_field_data($table);
	}

	public function escape_str_raw($str)
	{
		return $this->_escape_str($str);
	}
}

class DB_odbc_driver_test extends CI_TestCase {

	protected function _driver($params = array())
	{
		return new DB_odbc_driver_test_Driver(array_merge(array(
			'dbdriver' => 'odbc',
			'dbprefix' => 'ci_',
			'db_debug' => FALSE
		), $params));
	}

	// --------------------------------------------------------------------

	public function test_constructor_uses_legacy_dsn_from_hostname()
	{
		$driver = $this->_driver(array('hostname' => 'legacy_dsn'));
		$this->assertSame('legacy_dsn', $driver->dsn);

		$driver = $this->_driver(array('dsn' => 'explicit_dsn', 'hostname' => 'ignored'));
		$this->assertSame('explicit_dsn', $driver->dsn);
	}

	// --------------------------------------------------------------------

	public function test_metadata_queries_and_prefix_escaping()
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

		$this->assertSame('SHOW COLUMNS FROM items', $driver->list_columns_sql('items'));
		$this->assertSame('SELECT TOP 1 FROM items', $driver->field_data_sql('items'));
	}

	// --------------------------------------------------------------------

	public function test_returning_statements_are_not_write_types()
	{
		$driver = $this->_driver();

		$this->assertFalse($driver->is_write_type('INSERT INTO items (name) VALUES (\'a\') RETURNING id'));
		$this->assertFalse($driver->is_write_type('UPDATE items SET name = \'b\' RETURNING name, id'));
		$this->assertTrue($driver->is_write_type('INSERT INTO items (name) VALUES (\'a\')'));
		$this->assertFalse($driver->is_write_type('SELECT * FROM items'));
	}

	// --------------------------------------------------------------------

	public function test_escape_str_reports_unsupported_and_returns_string()
	{
		$driver = $this->_driver();

		$this->assertSame('', $driver->escape_str_raw('value'));
		$this->assertSame(array('db_unsupported_feature'), $driver->display_errors);
	}

	// --------------------------------------------------------------------

	public function test_insert_id_reports_unsupported_when_debug_enabled()
	{
		$driver = $this->_driver();
		$this->assertFalse($driver->insert_id());

		$driver->db_debug = TRUE;
		$this->assertSame('display_error:db_unsupported_feature', $driver->insert_id());
	}
}
