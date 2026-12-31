<?php

if ( ! class_exists('CI_DB', FALSE))
{
	class_exists('Mock_Database_DB_Driver');
}

require_once SYSTEM_PATH.'database/drivers/pdo/pdo_driver.php';
require_once SYSTEM_PATH.'database/drivers/pdo/subdrivers/pdo_firebird_driver.php';

class DB_pdo_firebird_driver_test_Fake_Statement {}

class DB_pdo_firebird_driver_test_Fake_PDO {

	public $calls = array();
	public $queries = array();
	public $set_attribute_result = TRUE;
	public $begin_result = TRUE;
	public $commit_result = TRUE;
	public $rollback_result = TRUE;
	public $query_result = NULL;

	public function setAttribute($attribute, $value)
	{
		$this->calls[] = array('setAttribute', $attribute, $value);
		return $this->set_attribute_result;
	}

	public function beginTransaction()
	{
		$this->calls[] = array('beginTransaction');
		return $this->begin_result;
	}

	public function commit()
	{
		$this->calls[] = array('commit');
		return $this->commit_result;
	}

	public function rollBack()
	{
		$this->calls[] = array('rollBack');
		return $this->rollback_result;
	}

	public function query($sql)
	{
		$this->queries[] = $sql;
		return $this->query_result;
	}

	public function quote($str)
	{
		return "'".str_replace("'", "''", $str)."'";
	}

	public function errorInfo()
	{
		return array('00000', NULL, NULL);
	}
}

class DB_pdo_firebird_driver_test_Driver extends CI_DB_pdo_firebird_driver {

	public function begin_transaction()
	{
		return $this->_trans_begin();
	}

	public function commit_transaction()
	{
		return $this->_trans_commit();
	}

	public function rollback_transaction()
	{
		return $this->_trans_rollback();
	}

	public function execute($sql)
	{
		return $this->_execute($sql);
	}

	public function list_tables_sql($prefix_limit = FALSE)
	{
		return $this->_list_tables($prefix_limit);
	}

	public function list_columns_sql($table = '')
	{
		return $this->_list_columns($table);
	}
}

class DB_pdo_firebird_driver_test extends CI_TestCase {

	protected function _driver()
	{
		$driver = new DB_pdo_firebird_driver_test_Driver(array(
			'dsn' => 'firebird:dbname=localhost:/tmp/test.fdb',
			'db_debug' => FALSE
		));
		$driver->conn_id = new DB_pdo_firebird_driver_test_Fake_PDO();

		return $driver;
	}

	// --------------------------------------------------------------------

	public function test_transaction_begin_disables_autocommit_before_begin()
	{
		$driver = $this->_driver();
		$pdo = $driver->conn_id;

		$this->assertTrue($driver->begin_transaction());
		$this->assertSame(
			array(
				array('setAttribute', PDO::ATTR_AUTOCOMMIT, FALSE),
				array('beginTransaction')
			),
			$pdo->calls
		);
	}

	// --------------------------------------------------------------------

	public function test_transaction_begin_propagates_begin_failure()
	{
		$driver = $this->_driver();
		$pdo = $driver->conn_id;
		$pdo->begin_result = FALSE;

		$this->assertFalse($driver->begin_transaction());
		$this->assertSame(
			array(
				array('setAttribute', PDO::ATTR_AUTOCOMMIT, FALSE),
				array('beginTransaction')
			),
			$pdo->calls
		);
	}

	// --------------------------------------------------------------------

	public function test_transaction_begin_stops_when_disabling_autocommit_fails()
	{
		$driver = $this->_driver();
		$pdo = $driver->conn_id;
		$pdo->set_attribute_result = FALSE;

		$this->assertFalse($driver->begin_transaction());
		$this->assertSame(
			array(array('setAttribute', PDO::ATTR_AUTOCOMMIT, FALSE)),
			$pdo->calls
		);
	}

	// --------------------------------------------------------------------

	public function test_transaction_commit_restores_autocommit()
	{
		$driver = $this->_driver();
		$pdo = $driver->conn_id;

		$this->assertTrue($driver->commit_transaction());
		$this->assertSame(
			array(
				array('commit'),
				array('setAttribute', PDO::ATTR_AUTOCOMMIT, TRUE)
			),
			$pdo->calls
		);
	}

	// --------------------------------------------------------------------

	public function test_transaction_commit_failure_keeps_autocommit_disabled()
	{
		$driver = $this->_driver();
		$pdo = $driver->conn_id;
		$pdo->commit_result = FALSE;

		$this->assertFalse($driver->commit_transaction());
		$this->assertSame(array(array('commit')), $pdo->calls);
	}

	// --------------------------------------------------------------------

	public function test_transaction_rollback_restores_autocommit()
	{
		$driver = $this->_driver();
		$pdo = $driver->conn_id;

		$this->assertTrue($driver->rollback_transaction());
		$this->assertSame(
			array(
				array('rollBack'),
				array('setAttribute', PDO::ATTR_AUTOCOMMIT, TRUE)
			),
			$pdo->calls
		);
	}

	// --------------------------------------------------------------------

	public function test_transaction_rollback_failure_keeps_autocommit_disabled()
	{
		$driver = $this->_driver();
		$pdo = $driver->conn_id;
		$pdo->rollback_result = FALSE;

		$this->assertFalse($driver->rollback_transaction());
		$this->assertSame(array(array('rollBack')), $pdo->calls);
	}

	// --------------------------------------------------------------------

	public function test_execute_releases_previous_result_before_querying()
	{
		$driver = $this->_driver();
		$pdo = $driver->conn_id;
		$previous = new DB_pdo_firebird_driver_test_Fake_Statement();
		$current = new DB_pdo_firebird_driver_test_Fake_Statement();

		$driver->result_id = $previous;
		$pdo->query_result = $current;

		$this->assertSame($current, $driver->execute('SELECT 1 FROM RDB$DATABASE'));
		$this->assertNull($driver->result_id);
		$this->assertSame(array('SELECT 1 FROM RDB$DATABASE'), $pdo->queries);
	}

	// --------------------------------------------------------------------

	public function test_list_tables_query_trims_names_and_excludes_security_tables()
	{
		$driver = $this->_driver();

		$this->assertSame(
			'SELECT TRIM("RDB$RELATION_NAME") AS TABLE_NAME FROM "RDB$RELATIONS" WHERE "RDB$RELATION_NAME" NOT LIKE \'RDB$%\' AND "RDB$RELATION_NAME" NOT LIKE \'MON$%\' AND "RDB$RELATION_NAME" NOT LIKE \'SEC$%\'',
			$driver->list_tables_sql()
		);

		$driver->dbprefix = 'ci_';
		$sql = $driver->list_tables_sql(TRUE);
		$this->assertStringContains('AND TRIM("RDB$RELATION_NAME") LIKE \'ci!_%\'', $sql);
		$this->assertStringContains("ESCAPE '!'", $sql);
	}

	// --------------------------------------------------------------------

	public function test_list_columns_query_trims_names_and_aliases_column_name()
	{
		$driver = $this->_driver();

		$this->assertSame(
			'SELECT TRIM("RDB$FIELD_NAME") AS COLUMN_NAME FROM "RDB$RELATION_FIELDS" WHERE "RDB$RELATION_NAME" = \'items\'',
			$driver->list_columns_sql('items')
		);
	}

	// --------------------------------------------------------------------

	public function test_field_data_query_trims_field_names_and_types()
	{
		$driver = $this->_driver();
		$driver->conn_id->query_result = FALSE;

		$this->assertFalse($driver->field_data('items'));
		$this->assertStringContains(
			'SELECT TRIM("rfields"."RDB$FIELD_NAME") AS "name"',
			$driver->conn_id->queries[0]
		);
		$this->assertStringContains(
			'TRIM(CASE "fields"."RDB$FIELD_TYPE"',
			$driver->conn_id->queries[0]
		);
		$this->assertStringContains(
			'END) AS "type"',
			$driver->conn_id->queries[0]
		);
	}
}
