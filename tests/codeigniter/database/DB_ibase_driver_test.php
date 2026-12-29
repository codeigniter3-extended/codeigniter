<?php

if ( ! class_exists('CI_DB', FALSE))
{
	class_exists('Mock_Database_DB_Driver');
}

require_once SYSTEM_PATH.'database/drivers/ibase/ibase_driver.php';

class DB_ibase_driver_test_Result {

	public $rows = array();

	public function result_object()
	{
		return $this->rows;
	}
}

class DB_ibase_driver_test_Driver extends CI_DB_ibase_driver {

	public $version_value = 'LI-V3.0.12 Firebird 3.0';
	public $queries = array();
	public $rows = array();
	public $query_result = TRUE;
	public $display_errors = array();

	public function version()
	{
		return $this->version_value;
	}

	public function query($sql, $binds = FALSE, $return_object = NULL)
	{
		$this->queries[] = $sql;
		if ($this->query_result === FALSE)
		{
			return FALSE;
		}

		$result = new DB_ibase_driver_test_Result();
		$result->rows = $this->rows;
		return $result;
	}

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

	public function truncate_sql($table)
	{
		return $this->_truncate($table);
	}

	public function limit_sql($sql, $limit, $offset = NULL)
	{
		$this->qb_limit = $limit;
		$this->qb_offset = $offset;
		return $this->_limit($sql);
	}

	public function insert_batch_sql($table, $keys, $values)
	{
		return $this->_insert_batch($table, $keys, $values);
	}
}

class DB_ibase_driver_test extends CI_TestCase {

	protected function _driver()
	{
		return new DB_ibase_driver_test_Driver(array(
			'dbdriver' => 'ibase',
			'dbprefix' => 'ci_',
			'db_debug' => FALSE
		));
	}

	// --------------------------------------------------------------------

	public function test_list_tables_excludes_system_tables_and_escapes_prefix()
	{
		$driver = $this->_driver();

		$sql = $driver->list_tables_sql();
		$this->assertStringContains("NOT LIKE 'RDB$%'", $sql);
		$this->assertStringContains("NOT LIKE 'MON$%'", $sql);
		$this->assertStringContains("NOT LIKE 'SEC$%'", $sql);

		$sql = $driver->list_tables_sql(TRUE);
		$this->assertStringContains("AND TRIM(\"RDB\$RELATION_NAME\") LIKE 'ci!_%'", $sql);
		$this->assertStringContains("ESCAPE '!'", $sql);
		$this->assertFalse(strpos($sql, 'AS TABLE_NAME LIKE') !== FALSE);
	}

	// --------------------------------------------------------------------

	public function test_list_columns_and_field_data_queries()
	{
		$driver = $this->_driver();

		$this->assertSame(
			'SELECT TRIM("RDB$FIELD_NAME") AS COLUMN_NAME FROM "RDB$RELATION_FIELDS" WHERE "RDB$RELATION_NAME" = \'items\'',
			$driver->list_columns_sql('items')
		);
		$this->assertStringContains(
			'WHERE "RDB$RELATION_NAME" = NULL',
			$driver->list_columns_sql(NULL)
		);

		$row = new stdClass();
		$row->name = 'id';
		$driver->rows = array($row);
		$this->assertSame(array($row), $driver->field_data('items'));
		$this->assertCount(1, $driver->queries);
		$this->assertStringContains('WHERE "rfields"."RDB$RELATION_NAME" = \'items\'', $driver->queries[0]);
		$this->assertStringContains('ORDER BY "rfields"."RDB$FIELD_POSITION"', $driver->queries[0]);

		$driver->query_result = FALSE;
		$this->assertFalse($driver->field_data('items'));
	}

	// --------------------------------------------------------------------

	public function test_truncate_uses_delete()
	{
		$driver = $this->_driver();
		$this->assertSame('DELETE FROM items', $driver->truncate_sql('items'));
	}

	// --------------------------------------------------------------------

	public function test_limit_uses_firebird_and_interbase_syntax()
	{
		$driver = $this->_driver();
		$sql = 'SELECT * FROM items';

		$this->assertSame('SELECT FIRST 10 * FROM items', $driver->limit_sql($sql, 10));
		$this->assertSame('SELECT FIRST 10 SKIP 5 * FROM items', $driver->limit_sql($sql, 10, 5));

		$driver->version_value = 'LI-V6.0.0.1 InterBase 6.0';
		$this->assertSame('SELECT ROWS 10 * FROM items', $driver->limit_sql($sql, 10));
		$this->assertSame('SELECT ROWS 5 TO 15 * FROM items', $driver->limit_sql($sql, 10, 5));
	}

	// --------------------------------------------------------------------

	public function test_insert_batch_is_unsupported()
	{
		$driver = $this->_driver();

		$this->assertFalse($driver->insert_batch_sql('items', array('a'), array(array(1))));
		$this->assertSame(array(), $driver->display_errors);

		$driver->db_debug = TRUE;
		$this->assertSame(
			'display_error:db_unsupported_feature',
			$driver->insert_batch_sql('items', array('a'), array(array(1)))
		);
		$this->assertSame(array('db_unsupported_feature'), $driver->display_errors);
	}
}
