<?php

if ( ! class_exists('CI_DB_forge', FALSE))
{
	require_once SYSTEM_PATH.'database/DB_forge.php';
}

require_once SYSTEM_PATH.'database/drivers/sqlite/sqlite_forge.php';
require_once SYSTEM_PATH.'database/drivers/sqlite3/sqlite3_forge.php';

class DB_sqlite_forge_test_Fake_Db {

	public $db_debug = FALSE;
	public $dbprefix = '';
	public $dbcollat = '';
	public $char_set = '';
	public $database = '';
	public $version = '3.30.1';
	public $queries = array();
	public $query_result = TRUE;
	public $display_errors = array();
	public $data_cache = array();
	public $table_exists_result = FALSE;
	public $close_calls = 0;

	public function version()
	{
		return $this->version;
	}

	public function query($sql)
	{
		$this->queries[] = $sql;
		return $this->query_result;
	}

	public function close()
	{
		$this->close_calls++;
		return TRUE;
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

class DB_sqlite_forge_test_Exposed_Forge extends CI_DB_sqlite_forge {

	public function process_fields($create_table = FALSE)
	{
		return $this->_process_fields($create_table);
	}

	public function process_column($field)
	{
		return $this->_process_column($field);
	}
}

class DB_sqlite_forge_test_Exposed_Sqlite3_Forge extends CI_DB_sqlite3_forge {

	public function process_fields($create_table = FALSE)
	{
		return $this->_process_fields($create_table);
	}

	public function process_column($field)
	{
		return $this->_process_column($field);
	}
}

class DB_sqlite_forge_test extends CI_TestCase {

	protected function _forges()
	{
		return array(
			'CI_DB_sqlite_forge' => 'DB_sqlite_forge_test_Exposed_Forge',
			'CI_DB_sqlite3_forge' => 'DB_sqlite_forge_test_Exposed_Sqlite3_Forge'
		);
	}

	// --------------------------------------------------------------------

	public function test_sqlite_and_sqlite3_forges_columns_auto_increment_and_alter()
	{
		foreach ($this->_forges() as $label => $class)
		{
			$db = new DB_sqlite_forge_test_Fake_Db();
			$forge = new $class($db);

			$this->assertTrue($forge->create_database('ignored'), $label);
			$this->assertSame(array(), $db->queries, $label);

			$forge->add_field(array(
				'id' => array('type' => 'INT', 'auto_increment' => TRUE),
				'status' => array('type' => 'ENUM', 'constraint' => array('a', 'b')),
				'flags' => array('type' => 'SET'),
				'uuid' => array('type' => 'UUID', 'auto_increment' => TRUE),
				'label' => array(
					'type' => 'VARCHAR',
					'constraint' => 20,
					'null' => TRUE,
					'unique' => TRUE,
					'default' => 'x'
				),
				'notes' => array('type' => 'TEXT', 'null' => FALSE)
			));
			$forge->add_key('id', TRUE);

			$fields = $forge->process_fields(TRUE);
			$this->assertSame('INTEGER PRIMARY KEY', $fields[0]['type'], $label);
			$this->assertSame(' AUTOINCREMENT', $fields[0]['auto_increment'], $label);
			$this->assertSame('', $fields[0]['default'], $label);
			$this->assertSame('', $fields[0]['null'], $label);
			$this->assertSame('', $fields[0]['unique'], $label);
			$this->assertSame(array(), $forge->primary_keys, $label);
			$this->assertSame('TEXT', $fields[1]['type'], $label);
			$this->assertSame('(a,b)', $fields[1]['length'], $label);
			$this->assertSame('TEXT', $fields[2]['type'], $label);
			$this->assertSame('UUID', $fields[3]['type'], $label);
			$this->assertSame('', $fields[3]['auto_increment'], $label);

			$this->assertSame('"id" INTEGER PRIMARY KEY AUTOINCREMENT', $forge->process_column($fields[0]), $label);
			$this->assertSame('"status" TEXT NOT NULL', $forge->process_column($fields[1]), $label);
			$this->assertSame('"flags" TEXT NOT NULL', $forge->process_column($fields[2]), $label);
			$this->assertSame('"uuid" UUID NOT NULL', $forge->process_column($fields[3]), $label);
			$this->assertSame('"label" VARCHAR NULL UNIQUE DEFAULT \'x\'', $forge->process_column($fields[4]), $label);
			$this->assertSame('"notes" TEXT NOT NULL', $forge->process_column($fields[5]), $label);

			$alter_forge = new $class($db);
			$db->queries = array();
			$this->assertTrue($alter_forge->add_column('items', array(
				'note' => array('type' => 'VARCHAR', 'constraint' => 20, 'null' => FALSE)
			)), $label);
			$this->assertSame(
				array('ALTER TABLE "items" ADD "note" VARCHAR NOT NULL'),
				$db->queries,
				$label
			);

			$db->query_result = FALSE;
			$this->assertFalse($alter_forge->add_column('items', array(
				'note' => array('type' => 'TEXT')
			)), $label);
			$db->query_result = TRUE;
			$db->db_debug = FALSE;
			$this->assertFalse($alter_forge->drop_column('items', 'note'), $label);
			$this->assertFalse($alter_forge->modify_column('items', array(
				'note' => array('type' => 'TEXT')
			)), $label);

			$db->db_debug = TRUE;
			$this->assertSame(
				'display_error:db_unsupported_feature',
				$alter_forge->drop_column('items', 'note'),
				$label
			);
			$this->assertSame(
				'display_error:db_unsupported_feature',
				$alter_forge->modify_column('items', array(
					'note' => array('type' => 'TEXT')
				)),
				$label
			);
			$this->assertSame(
				array('db_unsupported_feature', 'db_unsupported_feature'),
				$db->display_errors,
				$label
			);
		}
	}

	// --------------------------------------------------------------------

	public function test_sqlite3_version_before_3_3_disables_if_exists_clauses()
	{
		$db = new DB_sqlite_forge_test_Fake_Db();
		$db->version = '3.2.8';
		$forge = new DB_sqlite_forge_test_Exposed_Sqlite3_Forge($db);

		$forge->add_field('id INT');
		$this->assertTrue($forge->create_table('items', TRUE));
		$this->assertSame(
			"CREATE TABLE \"items\" (\n\tid INT\n)",
			$db->queries[0]
		);

		$db->queries = array();
		$db->table_exists_result = FALSE;
		$this->assertTrue($forge->drop_table('items', TRUE));
		$this->assertSame(array(), $db->queries);

		$db->table_exists_result = TRUE;
		$this->assertTrue($forge->drop_table('items', TRUE));
		$this->assertSame(array('DROP TABLE "items"'), $db->queries);

		$db->queries = array();
		$forge->add_field('id INT');
		$this->assertTrue($forge->create_table('items', TRUE));
		$this->assertSame(array(), $db->queries);
	}

	// --------------------------------------------------------------------

	public function test_sqlite_and_sqlite3_drop_database_missing_failure_and_success()
	{
		foreach ($this->_forges() as $label => $class)
		{
			$db = new DB_sqlite_forge_test_Fake_Db();
			$forge = new $class($db);

			$missing = sys_get_temp_dir().'/ci_sqlite_forge_missing_'.uniqid('', TRUE);
			$db->database = $missing;
			$db->db_debug = FALSE;
			$this->assertFalse($forge->drop_database('ignored'), $label);
			$this->assertSame(0, $db->close_calls, $label);

			$db->db_debug = TRUE;
			$this->assertSame('display_error:db_unable_to_drop', $forge->drop_database('ignored'), $label);
			$this->assertSame(0, $db->close_calls, $label);
			$this->assertSame(array('db_unable_to_drop'), $db->display_errors, $label);

			$file = tempnam(sys_get_temp_dir(), 'ci_sqlite_forge_');
			$db->database = $file;
			$db->db_debug = FALSE;
			$db->display_errors = array();
			$db->data_cache['db_names'] = array(strtoupper($file), 'Other');
			$drop_result = $forge->drop_database('ignored');
			$file_exists = file_exists($file);
			if ($file_exists)
			{
				@unlink($file);
			}

			$expected_close = ($label === 'CI_DB_sqlite3_forge') ? 1 : 0;
			$this->assertTrue($drop_result, $label);
			$this->assertFalse($file_exists, $label);
			$this->assertSame($expected_close, $db->close_calls, $label);
			$this->assertSame(array(1 => 'Other'), $db->data_cache['db_names'], $label);

			$dir = sys_get_temp_dir().'/ci_sqlite_forge_dir_'.uniqid('', TRUE);
			mkdir($dir);
			$sentinel = $dir.'/keep';
			file_put_contents($sentinel, 'x');
			$db->database = $dir;
			$db->db_debug = FALSE;
			$unlink_failure = $forge->drop_database('ignored');
			$db->db_debug = TRUE;
			$unlink_failure_debug = $forge->drop_database('ignored');
			$dir_exists = file_exists($dir);
			@unlink($sentinel);
			@rmdir($dir);

			$expected_close += ($label === 'CI_DB_sqlite3_forge') ? 2 : 0;
			$this->assertFalse($unlink_failure, $label);
			$this->assertSame('display_error:db_unable_to_drop', $unlink_failure_debug, $label);
			$this->assertTrue($dir_exists, $label);
			$this->assertSame($expected_close, $db->close_calls, $label);
			$this->assertSame(array('db_unable_to_drop'), $db->display_errors, $label);
		}
	}
}
