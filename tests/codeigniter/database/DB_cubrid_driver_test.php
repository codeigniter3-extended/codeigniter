<?php

if ( ! class_exists('CI_DB', FALSE))
{
	class_exists('Mock_Database_DB_Driver');
}

require_once SYSTEM_PATH.'database/drivers/cubrid/cubrid_driver.php';
require_once SYSTEM_PATH.'database/drivers/pdo/pdo_driver.php';
require_once SYSTEM_PATH.'database/drivers/pdo/subdrivers/pdo_cubrid_driver.php';

class DB_cubrid_driver_test_Result {

	public $rows = array();

	public function result_object()
	{
		return $this->rows;
	}
}

class DB_cubrid_driver_test_Native extends CI_DB_cubrid_driver {

	public $queries = array();
	public $rows = array();
	public $query_result = TRUE;

	protected function _escape_str($str)
	{
		return str_replace("'", "''", $str);
	}

	public function query($sql, $binds = FALSE, $return_object = NULL)
	{
		$this->queries[] = $sql;
		if ($this->query_result === FALSE)
		{
			return FALSE;
		}

		$result = new DB_cubrid_driver_test_Result();
		$result->rows = $this->rows;
		return $result;
	}

	public function list_tables_sql($prefix_limit = FALSE)
	{
		return $this->_list_tables($prefix_limit);
	}

	public function list_columns_sql($table = '')
	{
		return $this->_list_columns($table);
	}

	public function truncate_sql($table)
	{
		return $this->_truncate($table);
	}
}

class DB_cubrid_driver_test_Pdo extends CI_DB_pdo_cubrid_driver {

	public $queries = array();
	public $rows = array();
	public $query_result = TRUE;

	protected function _escape_str($str)
	{
		return str_replace("'", "''", $str);
	}

	public function query($sql, $binds = FALSE, $return_object = NULL)
	{
		$this->queries[] = $sql;
		if ($this->query_result === FALSE)
		{
			return FALSE;
		}

		$result = new DB_cubrid_driver_test_Result();
		$result->rows = $this->rows;
		return $result;
	}

	public function list_tables_sql($prefix_limit = FALSE)
	{
		return $this->_list_tables($prefix_limit);
	}

	public function list_columns_sql($table = '')
	{
		return $this->_list_columns($table);
	}

	public function truncate_sql($table)
	{
		return $this->_truncate($table);
	}
}

class DB_cubrid_driver_test extends CI_TestCase {

	protected function _native()
	{
		return new DB_cubrid_driver_test_Native(array(
			'dbdriver' => 'cubrid',
			'dbprefix' => 'ci_',
			'db_debug' => FALSE
		));
	}

	protected function _pdo()
	{
		return new DB_cubrid_driver_test_Pdo(array(
			'dbdriver' => 'pdo',
			'subdriver' => 'cubrid',
			'dbprefix' => 'ci_',
			'db_debug' => FALSE
		));
	}

	// --------------------------------------------------------------------

	public function test_cubrid_metadata_queries_for_native_and_pdo()
	{
		foreach (array($this->_native(), $this->_pdo()) as $driver)
		{
			$class = get_class($driver);
			$this->assertSame('SHOW TABLES', $driver->list_tables_sql(), $class);
			$this->assertSame("SHOW TABLES LIKE 'ci!_%'", $driver->list_tables_sql(TRUE), $class);
			$this->assertSame('SHOW COLUMNS FROM `ci_items`', $driver->list_columns_sql('items'), $class);
			$this->assertSame('TRUNCATE `items`', $driver->truncate_sql('`items`'), $class);
		}
	}

	// --------------------------------------------------------------------

	public function test_cubrid_field_data_parses_column_metadata()
	{
		$row = new stdClass();
		$row->Field = 'id';
		$row->Type = 'int(11)';
		$row->Default = NULL;
		$row->Key = 'PRI';

		$name = new stdClass();
		$name->Field = 'name';
		$name->Type = 'varchar(50)';
		$name->Default = 'guest';
		$name->Key = '';

		foreach (array($this->_native(), $this->_pdo()) as $driver)
		{
			$class = get_class($driver);
			$driver->rows = array($row, $name);
			$data = $driver->field_data('items');

			$this->assertCount(2, $data, $class);
			$this->assertSame('id', $data[0]->name, $class);
			$this->assertSame('int', $data[0]->type, $class);
			$this->assertSame(11, $data[0]->max_length, $class);
			$this->assertSame(1, $data[0]->primary_key, $class);
			$this->assertSame('name', $data[1]->name, $class);
			$this->assertSame('varchar', $data[1]->type, $class);
			$this->assertSame(50, $data[1]->max_length, $class);
			$this->assertSame('guest', $data[1]->default, $class);
			$this->assertSame(0, $data[1]->primary_key, $class);
			$this->assertSame('SHOW COLUMNS FROM `ci_items`', $driver->queries[0], $class);

			$driver->query_result = FALSE;
			$this->assertFalse($driver->field_data('items'), $class);
		}
	}
}
