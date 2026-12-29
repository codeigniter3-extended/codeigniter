<?php

if ( ! class_exists('CI_DB', FALSE))
{
	class_exists('Mock_Database_DB_Driver');
}

require_once SYSTEM_PATH.'database/drivers/pdo/pdo_driver.php';
require_once SYSTEM_PATH.'database/drivers/pdo/pdo_forge.php';
require_once SYSTEM_PATH.'database/drivers/pdo/subdrivers/pdo_firebird_forge.php';

class DB_pdo_firebird_forge_test_Fake_Db {

	public $db_debug = FALSE;
	public $dbprefix = '';
	public $queries = array();
	public $query_result = TRUE;
	public $version = 'LI-V3.0.12 Firebird 3.0';

	public function version()
	{
		return $this->version;
	}

	public function query($sql)
	{
		$this->queries[] = $sql;
		return $this->query_result;
	}

	public function escape($str)
	{
		return "'".str_replace("'", "''", $str)."'";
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

	public function display_error($error = '')
	{
		return 'display_error:'.$error;
	}
}

class DB_pdo_firebird_forge_test_Forge extends CI_DB_pdo_firebird_forge {

	public function process_fields($create_table = FALSE)
	{
		return $this->_process_fields($create_table);
	}

	public function process_column($field)
	{
		return $this->_process_column($field);
	}
}

class DB_pdo_firebird_forge_test extends CI_TestCase {

	protected function _forge()
	{
		$db = new DB_pdo_firebird_forge_test_Fake_Db();
		return array(new DB_pdo_firebird_forge_test_Forge($db), $db);
	}

	// --------------------------------------------------------------------

	public function test_process_column_orders_default_before_not_null()
	{
		list($forge, $db) = $this->_forge();
		$forge->add_field(array(
			'id' => array('type' => 'INTEGER', 'null' => FALSE),
			'status' => array('type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active', 'null' => FALSE),
			'note' => array('type' => 'VARCHAR', 'constraint' => 40, 'null' => TRUE)
		));

		$fields = $forge->process_fields(TRUE);
		$this->assertSame('"id" INTEGER NOT NULL', $forge->process_column($fields[0]));
		$this->assertSame('"status" VARCHAR(20) DEFAULT \'active\' NOT NULL', $forge->process_column($fields[1]));
		$this->assertSame('"note" VARCHAR(40)', $forge->process_column($fields[2]));
	}

	// --------------------------------------------------------------------

	public function test_process_column_omits_null_default_without_null_constraint()
	{
		list($forge) = $this->_forge();
		$forge->add_field(array(
			'note' => array('type' => 'VARCHAR', 'constraint' => 40, 'default' => NULL)
		));

		$fields = $forge->process_fields(TRUE);
		$this->assertSame('"note" VARCHAR(40)', $forge->process_column($fields[0]));
	}

	// --------------------------------------------------------------------

	public function test_drop_column_uses_firebird_syntax()
	{
		list($forge, $db) = $this->_forge();

		$this->assertTrue($forge->drop_column('items', 'old_column'));
		$this->assertSame(array('ALTER TABLE "items" DROP "old_column"'), $db->queries);
	}

	// --------------------------------------------------------------------

	public function test_modify_column_skips_identical_rename()
	{
		list($forge, $db) = $this->_forge();

		$this->assertTrue($forge->modify_column('items', array(
			'title' => array('name' => 'title', 'type' => 'VARCHAR', 'constraint' => 100)
		)));
		$this->assertSame(
			array('ALTER TABLE "items" ALTER COLUMN "title" TYPE VARCHAR(100)'),
			$db->queries
		);
	}

	// --------------------------------------------------------------------

	public function test_modify_column_renames_when_name_changes()
	{
		list($forge, $db) = $this->_forge();

		$this->assertTrue($forge->modify_column('items', array(
			'title' => array('name' => 'label')
		)));
		$this->assertSame(
			array('ALTER TABLE "items" ALTER COLUMN "title" TO "label"'),
			$db->queries
		);
	}

	// --------------------------------------------------------------------

	public function test_modify_column_updates_nullability_flags()
	{
		list($forge, $db) = $this->_forge();

		$this->assertTrue($forge->modify_column('items', array(
			'title' => array('null' => FALSE)
		)));
		$this->assertTrue($forge->modify_column('items', array(
			'title' => array('null' => TRUE)
		)));

		$this->assertSame(
			array(
				'ALTER TABLE "items" ALTER COLUMN "title" SET NOT NULL',
				'ALTER TABLE "items" ALTER COLUMN "title" DROP NOT NULL'
			),
			$db->queries
		);
	}

	// --------------------------------------------------------------------

	public function test_modify_column_emits_combined_changes_in_order()
	{
		list($forge, $db) = $this->_forge();

		$this->assertTrue($forge->modify_column('items', array(
			'title' => array(
				'name' => 'label',
				'type' => 'VARCHAR',
				'constraint' => 80,
				'default' => 'untitled',
				'null' => FALSE
			)
		)));

		$this->assertSame(
			array(
				'ALTER TABLE "items" ALTER COLUMN "title" TYPE VARCHAR(80)',
				'ALTER TABLE "items" ALTER COLUMN "title" SET DEFAULT \'untitled\'',
				'ALTER TABLE "items" ALTER COLUMN "title" SET NOT NULL',
				'ALTER TABLE "items" ALTER COLUMN "title" TO "label"'
			),
			$db->queries
		);
	}

	// --------------------------------------------------------------------

	public function test_create_and_drop_database_are_unsupported()
	{
		list($forge, $db) = $this->_forge();

		$this->assertFalse($forge->create_database('sample'));
		$this->assertFalse($forge->drop_database('sample'));
		$this->assertSame(array(), $db->queries);

		$db->db_debug = TRUE;
		$this->assertSame('display_error:db_unsupported_feature', $forge->create_database('sample'));
		$this->assertSame('display_error:db_unsupported_feature', $forge->drop_database('sample'));
		$this->assertSame(array(), $db->queries);
	}

	// --------------------------------------------------------------------

	public function test_modify_column_uses_alter_syntax_on_firebird_4()
	{
		list($forge, $db) = $this->_forge();
		$db->version = 'LI-V4.0.0 Firebird 4.0';

		$this->assertTrue($forge->modify_column('items', array(
			'title' => array('null' => FALSE)
		)));

		$this->assertSame(
			array('ALTER TABLE "items" ALTER COLUMN "title" SET NOT NULL'),
			$db->queries
		);
	}

	// --------------------------------------------------------------------

	public function test_modify_column_uses_system_table_fallback_before_firebird_3()
	{
		list($forge, $db) = $this->_forge();
		$db->version = 'WI-V2.5.9 Firebird 2.5';

		$this->assertTrue($forge->modify_column('items', array(
			'title' => array('null' => FALSE)
		)));

		$this->assertSame(
			array(
				'UPDATE "RDB$RELATION_FIELDS" SET "RDB$NULL_FLAG" = 1 WHERE "RDB$FIELD_NAME" = \'title\' AND "RDB$RELATION_NAME" = \'items\''
			),
			$db->queries
		);
	}

	// --------------------------------------------------------------------

	public function test_modify_column_falls_back_for_drop_not_null_before_firebird_3()
	{
		list($forge, $db) = $this->_forge();
		$db->version = 'WI-V2.5.9 Firebird 2.5';

		$this->assertTrue($forge->modify_column('items', array(
			'title' => array('null' => TRUE)
		)));

		$this->assertSame(
			array(
				'UPDATE "RDB$RELATION_FIELDS" SET "RDB$NULL_FLAG" = NULL WHERE "RDB$FIELD_NAME" = \'title\' AND "RDB$RELATION_NAME" = \'items\''
			),
			$db->queries
		);
	}
}
