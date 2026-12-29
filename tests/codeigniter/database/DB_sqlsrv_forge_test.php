<?php

if ( ! class_exists('CI_DB_forge', FALSE))
{
	require_once SYSTEM_PATH.'database/DB_forge.php';
}

require_once SYSTEM_PATH.'database/drivers/pdo/pdo_forge.php';
require_once SYSTEM_PATH.'database/drivers/sqlsrv/sqlsrv_forge.php';
require_once SYSTEM_PATH.'database/drivers/pdo/subdrivers/pdo_sqlsrv_forge.php';

class DB_sqlsrv_forge_test_Fake_Db {

	public $db_debug = FALSE;
	public $dbprefix = '';
	public $dbcollat = '';
	public $database = '';
	public $queries = array();
	public $query_result = TRUE;
	public $display_errors = array();
	public $table_exists_result = FALSE;

	public function query($sql)
	{
		$this->queries[] = $sql;
		return $this->query_result;
	}

	public function display_error($error = '')
	{
		$this->display_errors[] = $error;
		return 'display_error:'.$error;
	}

	public function escape($str)
	{
		if (is_array($str))
		{
			foreach ($str as $key => $value)
			{
				$str[$key] = $this->escape($value);
			}
			return $str;
		}

		if ($str === NULL)
		{
			return 'NULL';
		}

		return "'".str_replace("'", "''", (string) $str)."'";
	}

	public function escape_identifiers($item)
	{
		if (is_array($item))
		{
			foreach ($item as $key => $value)
			{
				$item[$key] = $this->escape_identifiers($value);
			}
			return $item;
		}

		return '"'.$item.'"';
	}

	public function table_exists($table)
	{
		return $this->table_exists_result;
	}
}

class DB_sqlsrv_forge_test_Forge extends CI_DB_sqlsrv_forge {

	public function process_fields($create_table = FALSE)
	{
		return $this->_process_fields($create_table);
	}

	public function process_column($field)
	{
		return $this->_process_column($field);
	}

	public function alter_table($alter_type, $table, $field)
	{
		return $this->_alter_table($alter_type, $table, $field);
	}

	public function create_table_sql($table, $if_not_exists, $attributes = array())
	{
		return $this->_create_table($table, $if_not_exists, $attributes);
	}

	public function drop_table_sql($table, $if_exists)
	{
		return $this->_drop_table($table, $if_exists);
	}
}

class DB_sqlsrv_forge_test_Pdo_Forge extends CI_DB_pdo_sqlsrv_forge {

	public function process_fields($create_table = FALSE)
	{
		return $this->_process_fields($create_table);
	}

	public function process_column($field)
	{
		return $this->_process_column($field);
	}

	public function alter_table($alter_type, $table, $field)
	{
		return $this->_alter_table($alter_type, $table, $field);
	}

	public function create_table_sql($table, $if_not_exists, $attributes = array())
	{
		return $this->_create_table($table, $if_not_exists, $attributes);
	}

	public function drop_table_sql($table, $if_exists)
	{
		return $this->_drop_table($table, $if_exists);
	}
}

class DB_sqlsrv_forge_test extends CI_TestCase {

	protected function _forge($class)
	{
		$db = new DB_sqlsrv_forge_test_Fake_Db();
		return array(new $class($db), $db);
	}

	protected function _classes()
	{
		return array('DB_sqlsrv_forge_test_Forge', 'DB_sqlsrv_forge_test_Pdo_Forge');
	}

	// --------------------------------------------------------------------

	public function test_forges_map_types_and_suppress_integer_constraints()
	{
		foreach ($this->_classes() as $class)
		{
			list($forge) = $this->_forge($class);
			$forge->add_field(array(
				'a' => array('type' => 'MEDIUMINT', 'constraint' => 8),
				'b' => array('type' => 'INTEGER', 'constraint' => 11),
				'c' => array('type' => 'REAL', 'constraint' => 10),
				'd' => array('type' => 'SMALLINT', 'unsigned' => TRUE),
				'e' => array('type' => 'TINYINT', 'unsigned' => TRUE)
			));

			$fields = $forge->process_fields(TRUE);
			$this->assertSame('"a" INTEGER NOT NULL', $forge->process_column($fields[0]), $class);
			$this->assertSame('"b" INT NOT NULL', $forge->process_column($fields[1]), $class);
			$this->assertSame('"c" REAL(10) NOT NULL', $forge->process_column($fields[2]), $class);
			$this->assertSame('"d" INT NOT NULL', $forge->process_column($fields[3]), $class);
			$this->assertSame('"e" SMALLINT NOT NULL', $forge->process_column($fields[4]), $class);
		}
	}

	// --------------------------------------------------------------------

	public function test_forges_emit_identity_for_integer_auto_increment_only()
	{
		foreach ($this->_classes() as $class)
		{
			list($forge) = $this->_forge($class);
			$forge->add_field(array(
				'id' => array('type' => 'INT', 'auto_increment' => TRUE, 'null' => FALSE),
				'label' => array('type' => 'VARCHAR', 'constraint' => 20, 'auto_increment' => TRUE)
			));

			$fields = $forge->process_fields(TRUE);
			$this->assertSame('"id" INT NOT NULL IDENTITY(1,1)', $forge->process_column($fields[0]), $class);
			$this->assertSame('"label" VARCHAR(20) NOT NULL', $forge->process_column($fields[1]), $class);
			$this->assertSame('', $fields[1]['auto_increment'], $class);
		}
	}

	// --------------------------------------------------------------------

	public function test_forges_alter_column_sql()
	{
		foreach ($this->_classes() as $class)
		{
			list($forge, $db) = $this->_forge($class);

			$this->assertTrue($forge->modify_column('items', array(
				'id' => array('type' => 'INTEGER', 'constraint' => 11, 'null' => FALSE)
			)), $class);
			$this->assertSame(
				array('ALTER TABLE "items" ALTER COLUMN "id" INT NOT NULL'),
				$db->queries,
				$class
			);

			$db->queries = array();
			$this->assertTrue($forge->add_column('items', array(
				'note' => array('type' => 'VARCHAR', 'constraint' => 30)
			)), $class);
			$this->assertSame(
				array('ALTER TABLE "items" ADD "note" VARCHAR(30)'),
				$db->queries,
				$class
			);

			$db->queries = array();
			$this->assertTrue($forge->drop_column('items', 'note'), $class);
			$this->assertSame(
				array('ALTER TABLE "items" DROP COLUMN "note"'),
				$db->queries,
				$class
			);
		}
	}

	// --------------------------------------------------------------------

	public function test_forges_create_and_drop_table_if_exists_sql()
	{
		foreach ($this->_classes() as $class)
		{
			list($forge) = $this->_forge($class);
			$forge->add_field(array(
				'id' => array('type' => 'INT', 'null' => FALSE)
			));

			$create = $forge->create_table_sql('items', TRUE, array());
			$this->assertStringContains(
				"IF NOT EXISTS (SELECT * FROM sysobjects WHERE ID = object_id(N'\"items\"') AND OBJECTPROPERTY(id, N'IsUserTable') = 1)\nCREATE TABLE \"items\"",
				$create,
				$class
			);
			$this->assertStringContains("\n\t\"id\" INT NOT NULL", $create, $class);

			$this->assertSame(
				"IF EXISTS (SELECT * FROM sysobjects WHERE ID = object_id(N'\"items\"') AND OBJECTPROPERTY(id, N'IsUserTable') = 1)\nDROP TABLE \"items\"",
				$forge->drop_table_sql('items', TRUE),
				$class
			);
			$this->assertSame('DROP TABLE "items"', $forge->drop_table_sql('items', FALSE), $class);
		}
	}
}
