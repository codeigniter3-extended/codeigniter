<?php

if ( ! class_exists('CI_DB_forge', FALSE))
{
	require_once SYSTEM_PATH.'database/DB_forge.php';
}

require_once SYSTEM_PATH.'database/drivers/ibase/ibase_forge.php';

class DB_ibase_forge_test_Fake_Db {

	public $db_debug = FALSE;
	public $dbprefix = '';
	public $char_set = 'UTF8';
	public $dbcollat = '';
	public $database = '/tmp/test.fdb';
	public $hostname = '';
	public $conn_id = NULL;
	public $data_cache = array();
	public $queries = array();
	public $query_result = TRUE;
	public $display_errors = array();
	public $table_exists_result = FALSE;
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

		if (is_bool($str))
		{
			return ($str === FALSE) ? 0 : 1;
		}
		elseif ($str === NULL)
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

class DB_ibase_forge_test_Forge extends CI_DB_ibase_forge {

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

	public function supports_alter_not_null()
	{
		return $this->_supports_alter_not_null();
	}
}

class DB_ibase_forge_test extends CI_TestCase {

	protected function _forge()
	{
		$db = new DB_ibase_forge_test_Fake_Db();
		return array(new DB_ibase_forge_test_Forge($db), $db);
	}

	// --------------------------------------------------------------------

	public function test_create_database_quotes_path_and_hostname()
	{
		list($forge, $db) = $this->_forge();

		$this->assertTrue($forge->create_database('/data/sample.fdb'));
		$this->assertSame(
			array('CREATE DATABASE \'/data/sample.fdb\''),
			$db->queries
		);

		$db->hostname = 'db.example';
		$this->assertTrue($forge->create_database('/data/quote\'s.fdb'));
		$this->assertSame(
			'CREATE DATABASE \'db.example:/data/quote\'\'s.fdb\'',
			$db->queries[1]
		);
	}

	// --------------------------------------------------------------------

	public function test_create_database_updates_existing_name_cache()
	{
		list($forge, $db) = $this->_forge();
		$db->data_cache['db_names'] = array('existing');

		$this->assertTrue($forge->create_database('/data/sample.fdb'));
		$this->assertSame(array('existing', '/data/sample.fdb'), $db->data_cache['db_names']);

		list($forge, $db) = $this->_forge();
		$this->assertTrue($forge->create_database('/data/sample.fdb'));
		$this->assertFalse(isset($db->data_cache['db_names']));
	}

	// --------------------------------------------------------------------

	public function test_create_database_failure_returns_error()
	{
		list($forge, $db) = $this->_forge();
		$db->query_result = FALSE;

		$this->assertFalse($forge->create_database('/data/sample.fdb'));
		$this->assertSame(array(), $db->display_errors);

		$db->db_debug = TRUE;
		$this->assertSame(
			'display_error:db_unable_to_create',
			$forge->create_database('/data/sample.fdb')
		);
		$this->assertSame(array('db_unable_to_create'), $db->display_errors);
	}

	// --------------------------------------------------------------------

	public function test_drop_database_success_failure_and_cache_cleanup()
	{
		if ( ! function_exists('ibase_drop_db'))
		{
			function ibase_drop_db($conn_id)
			{
				return isset($GLOBALS['ci_test_ibase_drop_db_result'])
					? $GLOBALS['ci_test_ibase_drop_db_result']
					: TRUE;
			}
		}

		$ibase_drop_db = new ReflectionFunction('ibase_drop_db');
		if ($ibase_drop_db->isInternal())
		{
			$this->markTestSkipped('The Interbase/Firebird extension is loaded, so drop calls cannot be stubbed.');
		}

		list($forge, $db) = $this->_forge();
		$db->database = '/data/sample.fdb';
		$db->data_cache['db_names'] = array('/Other.fdb', '/data/sample.fdb');
		$GLOBALS['ci_test_ibase_drop_db_result'] = TRUE;

		$this->assertTrue($forge->drop_database('ignored'));
		$this->assertSame(array(0 => '/Other.fdb'), $db->data_cache['db_names']);

		$GLOBALS['ci_test_ibase_drop_db_result'] = FALSE;
		$db->db_debug = FALSE;
		$this->assertFalse($forge->drop_database('ignored'));

		$db->db_debug = TRUE;
		$this->assertSame('display_error:db_unable_to_drop', $forge->drop_database('ignored'));
		unset($GLOBALS['ci_test_ibase_drop_db_result']);
	}

	// --------------------------------------------------------------------

	public function test_process_column_orders_default_before_not_null()
	{
		list($forge) = $this->_forge();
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

	public function test_type_mappings()
	{
		list($forge) = $this->_forge();
		$forge->add_field(array(
			'a' => array('type' => 'TINYINT'),
			'b' => array('type' => 'MEDIUMINT'),
			'c' => array('type' => 'INT'),
			'd' => array('type' => 'BIGINT'),
			'e' => array('type' => 'INTEGER', 'unsigned' => TRUE),
			'f' => array('type' => 'FLOAT', 'unsigned' => TRUE)
		));

		$fields = $forge->process_fields(TRUE);
		$this->assertSame('"a" SMALLINT NOT NULL', $forge->process_column($fields[0]));
		$this->assertSame('"b" INTEGER NOT NULL', $forge->process_column($fields[1]));
		$this->assertSame('"c" INTEGER NOT NULL', $forge->process_column($fields[2]));
		$this->assertSame('"d" INT64 NOT NULL', $forge->process_column($fields[3]));
		$this->assertSame('"e" INT64 NOT NULL', $forge->process_column($fields[4]));
		$this->assertSame('"f" DOUBLE PRECISION NOT NULL', $forge->process_column($fields[5]));
	}

	// --------------------------------------------------------------------

	public function test_modify_column_emits_type_default_null_and_rename_in_order()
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

	public function test_modify_column_drops_not_null_on_firebird_3_plus()
	{
		list($forge, $db) = $this->_forge();

		$this->assertTrue($forge->supports_alter_not_null());
		$this->assertTrue($forge->modify_column('items', array(
			'title' => array('null' => TRUE)
		)));

		$this->assertSame(
			array('ALTER TABLE "items" ALTER COLUMN "title" DROP NOT NULL'),
			$db->queries
		);
	}

	// --------------------------------------------------------------------

	public function test_modify_column_uses_system_table_before_firebird_3()
	{
		list($forge, $db) = $this->_forge();
		$db->version = 'WI-V2.5.9 Firebird 2.5';

		$this->assertFalse($forge->supports_alter_not_null());
		$this->assertTrue($forge->modify_column('items', array(
			'title' => array('null' => FALSE)
		)));
		$this->assertTrue($forge->modify_column('items', array(
			'note' => array('null' => TRUE)
		)));

		$this->assertSame(
			array(
				'UPDATE "RDB$RELATION_FIELDS" SET "RDB$NULL_FLAG" = 1 WHERE "RDB$FIELD_NAME" = \'title\' AND "RDB$RELATION_NAME" = \'items\'',
				'UPDATE "RDB$RELATION_FIELDS" SET "RDB$NULL_FLAG" = NULL WHERE "RDB$FIELD_NAME" = \'note\' AND "RDB$RELATION_NAME" = \'items\''
			),
			$db->queries
		);
	}

	// --------------------------------------------------------------------

	public function test_alter_table_rejects_literal_modify_and_supports_add_drop()
	{
		list($forge, $db) = $this->_forge();

		$this->assertFalse($forge->alter_table('MODIFY', 'items', array(
			array('_literal' => '1')
		)));

		$this->assertTrue($forge->add_column('items', array(
			'note' => array('type' => 'VARCHAR', 'constraint' => 20)
		)));
		$this->assertSame(
			array('ALTER TABLE "items" ADD "note" VARCHAR(20)'),
			$db->queries
		);
		$db->queries = array();

		$this->assertTrue($forge->drop_column('items', 'note'));
		$this->assertSame(
			array('ALTER TABLE "items" DROP COLUMN "note"'),
			$db->queries
		);
	}

	// --------------------------------------------------------------------

	public function test_supports_alter_not_null_requires_firebird_version()
	{
		list($forge, $db) = $this->_forge();

		$db->version = FALSE;
		$this->assertFalse($forge->supports_alter_not_null());

		$db->version = 'LI-V3.0.12 Firebird 3.0';
		$this->assertTrue($forge->supports_alter_not_null());

		$db->version = 'Firebird 2.5';
		$this->assertFalse($forge->supports_alter_not_null());
	}
}
