<?php

if ( ! class_exists('CI_DB_forge', FALSE))
{
	require_once SYSTEM_PATH.'database/DB_forge.php';
}

require_once SYSTEM_PATH.'database/drivers/pdo/pdo_forge.php';
require_once SYSTEM_PATH.'database/drivers/pdo/subdrivers/pdo_4d_forge.php';
require_once SYSTEM_PATH.'database/drivers/pdo/subdrivers/pdo_dblib_forge.php';
require_once SYSTEM_PATH.'database/drivers/pdo/subdrivers/pdo_firebird_forge.php';
require_once SYSTEM_PATH.'database/drivers/pdo/subdrivers/pdo_ibm_forge.php';
require_once SYSTEM_PATH.'database/drivers/pdo/subdrivers/pdo_informix_forge.php';
require_once SYSTEM_PATH.'database/drivers/pdo/subdrivers/pdo_mysql_forge.php';
require_once SYSTEM_PATH.'database/drivers/pdo/subdrivers/pdo_pgsql_forge.php';
require_once SYSTEM_PATH.'database/drivers/pdo/subdrivers/pdo_sqlite_forge.php';

class DB_pdo_subdrivers_forge_test_Fake_Db {

	public $db_debug = FALSE;
	public $dbprefix = '';
	public $dbcollat = '';
	public $char_set = 'utf8';
	public $escape_char = '"';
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

		return $this->escape_char.$item.$this->escape_char;
	}

	public function table_exists($table)
	{
		return $this->table_exists_result;
	}
}

class DB_pdo_subdrivers_forge_test_4d_Forge extends CI_DB_pdo_4d_forge {

	public function process_fields($create_table = FALSE)
	{
		return $this->_process_fields($create_table);
	}

	public function process_column($field)
	{
		return $this->_process_column($field);
	}
}

class DB_pdo_subdrivers_forge_test_Dblib_Forge extends CI_DB_pdo_dblib_forge {

	public function process_fields($create_table = FALSE)
	{
		return $this->_process_fields($create_table);
	}

	public function process_column($field)
	{
		return $this->_process_column($field);
	}
}

class DB_pdo_subdrivers_forge_test_Ibm_Forge extends CI_DB_pdo_ibm_forge {

	public function process_fields($create_table = FALSE)
	{
		return $this->_process_fields($create_table);
	}

	public function process_column($field)
	{
		return $this->_process_column($field);
	}
}

class DB_pdo_subdrivers_forge_test_Informix_Forge extends CI_DB_pdo_informix_forge {

	public function process_fields($create_table = FALSE)
	{
		return $this->_process_fields($create_table);
	}

	public function process_column($field)
	{
		return $this->_process_column($field);
	}
}

class DB_pdo_subdrivers_forge_test_Sqlite_Forge extends CI_DB_pdo_sqlite_forge {

	public function process_fields($create_table = FALSE)
	{
		return $this->_process_fields($create_table);
	}

	public function process_column($field)
	{
		return $this->_process_column($field);
	}
}

class DB_pdo_subdrivers_forge_test_Mysql_Forge extends CI_DB_pdo_mysql_forge {

	public function create_table_attr($attributes)
	{
		return $this->_create_table_attr($attributes);
	}

	public function process_fields($create_table = FALSE)
	{
		return $this->_process_fields($create_table);
	}

	public function process_column($field)
	{
		return $this->_process_column($field);
	}

	public function process_indexes($table)
	{
		return $this->_process_indexes($table);
	}
}

class DB_pdo_subdrivers_forge_test_Pgsql_Forge extends CI_DB_pdo_pgsql_forge {

	public function process_fields($create_table = FALSE)
	{
		return $this->_process_fields($create_table);
	}

	public function process_column($field)
	{
		return $this->_process_column($field);
	}

	public function alter_table_sql($alter_type, $table, $field)
	{
		return $this->_alter_table($alter_type, $table, $field);
	}
}

class DB_pdo_subdrivers_forge_test_Firebird_Forge extends CI_DB_pdo_firebird_forge {

	public function process_fields($create_table = FALSE)
	{
		return $this->_process_fields($create_table);
	}

	public function process_column($field)
	{
		return $this->_process_column($field);
	}

	public function alter_table_sql($alter_type, $table, $field)
	{
		return $this->_alter_table($alter_type, $table, $field);
	}
}

class DB_pdo_subdrivers_forge_test extends CI_TestCase {

	// --------------------------------------------------------------------

	public function test_4d_type_mappings_unique_auto_increment_and_defaults()
	{
		$db = new DB_pdo_subdrivers_forge_test_Fake_Db();
		$forge = new DB_pdo_subdrivers_forge_test_4d_Forge($db);
		$forge->add_field(array(
			'tiny' => array('type' => 'TINYINT', 'unsigned' => TRUE),
			'medium' => array('type' => 'MEDIUMINT', 'unsigned' => TRUE),
			'integer' => array('type' => 'INTEGER'),
			'big' => array('type' => 'BIGINT'),
			'uuid' => array('type' => 'UUID', 'auto_increment' => TRUE),
			'text' => array('type' => 'TEXT', 'auto_increment' => TRUE),
			'unique_col' => array('type' => 'VARCHAR', 'constraint' => 10, 'unique' => TRUE, 'null' => TRUE),
			'defaulted' => array('type' => 'INT', 'default' => '5')
		));

		$fields = $forge->process_fields(TRUE);
		$this->assertSame('SMALLINT', $fields[0]['type']);
		$this->assertSame('', $fields[0]['unsigned']);
		$this->assertSame('INTEGER', $fields[1]['type']);
		$this->assertSame('', $fields[1]['unsigned']);
		$this->assertSame('INT', $fields[2]['type']);
		$this->assertSame('INT64', $fields[3]['type']);

		$this->assertSame('"tiny" SMALLINT NOT NULL', $forge->process_column($fields[0]));
		$this->assertSame('"medium" INTEGER NOT NULL', $forge->process_column($fields[1]));
		$this->assertSame('"integer" INT NOT NULL', $forge->process_column($fields[2]));
		$this->assertSame('"big" INT64 NOT NULL', $forge->process_column($fields[3]));
		$this->assertSame('"uuid" UUID NOT NULL AUTO_GENERATE', $forge->process_column($fields[4]));
		$this->assertSame('"text" TEXT NOT NULL', $forge->process_column($fields[5]));
		$this->assertSame('"unique_col" VARCHAR(10) NOT NULL UNIQUE', $forge->process_column($fields[6]));
		$this->assertSame('"defaulted" INT NOT NULL', $forge->process_column($fields[7]));
	}

	// --------------------------------------------------------------------

	public function test_4d_create_table_alter_and_database_operations()
	{
		$db = new DB_pdo_subdrivers_forge_test_Fake_Db();
		$forge = new DB_pdo_subdrivers_forge_test_4d_Forge($db);

		$forge->add_field(array(
			'id' => array('type' => 'INT', 'auto_increment' => TRUE),
			'label' => array('type' => 'VARCHAR', 'constraint' => 20, 'unique' => TRUE)
		));
		$this->assertTrue($forge->create_table('users'));
		$this->assertSame(
			"CREATE TABLE \"users\" (\n\t\"id\" INT NOT NULL AUTO_INCREMENT,\n\t\"label\" VARCHAR(20) NOT NULL UNIQUE\n)",
			$db->queries[0]
		);

		$db->queries = array();
		$this->assertTrue($forge->add_column('users', array(
			'note' => array('type' => 'VARCHAR', 'constraint' => 40)
		)));
		$this->assertSame(array('ALTER TABLE "users" ADD "note" VARCHAR(40)'), $db->queries);

		$db->queries = array();
		$this->assertTrue($forge->drop_column('users', 'note'));
		$this->assertSame(array('ALTER TABLE "users" DROP COLUMN "note"'), $db->queries);

		$this->assertFalse($forge->modify_column('users', array(
			'note' => array('type' => 'TEXT')
		)));
		$db->db_debug = TRUE;
		$this->assertSame('display_error:db_unsupported_feature', $forge->modify_column('users', array(
			'note' => array('type' => 'TEXT')
		)));
		$this->assertSame('display_error:db_unsupported_feature', $forge->rename_table('users', 'people'));

		$db->db_debug = FALSE;
		$db->queries = array();
		$db->data_cache['db_names'] = array('existing');
		$this->assertTrue($forge->create_database('sample'));
		$this->assertSame(array('CREATE SCHEMA "sample"'), $db->queries);
		$this->assertSame(array('existing', 'sample'), $db->data_cache['db_names']);

		$db->queries = array();
		$this->assertTrue($forge->drop_database('sample'));
		$this->assertSame(array('DROP SCHEMA "sample"'), $db->queries);
		$this->assertSame(array('existing'), $db->data_cache['db_names']);

		$db->query_result = FALSE;
		$this->assertFalse($forge->create_database('sample'));
		$this->assertFalse($forge->drop_database('sample'));
		$db->db_debug = TRUE;
		$this->assertSame('display_error:db_unable_to_create', $forge->create_database('sample'));
		$this->assertSame('display_error:db_unable_to_drop', $forge->drop_database('sample'));
	}

	// --------------------------------------------------------------------

	public function test_dblib_type_mappings_create_and_alter()
	{
		$db = new DB_pdo_subdrivers_forge_test_Fake_Db();
		$forge = new DB_pdo_subdrivers_forge_test_Dblib_Forge($db);
		$forge->add_field(array(
			'id' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE, 'auto_increment' => TRUE),
			'integer' => array('type' => 'INTEGER'),
			'medium' => array('type' => 'MEDIUMINT', 'unsigned' => TRUE),
			'tiny' => array('type' => 'TINYINT', 'unsigned' => TRUE),
			'small' => array('type' => 'SMALLINT', 'unsigned' => TRUE),
			'real' => array('type' => 'REAL', 'unsigned' => TRUE),
			'label' => array('type' => 'VARCHAR', 'constraint' => 20, 'default' => 'x', 'null' => TRUE, 'unique' => TRUE, 'auto_increment' => TRUE)
		));

		$fields = $forge->process_fields(TRUE);
		$this->assertSame('BIGINT', $fields[0]['type']);
		$this->assertSame('', $fields[0]['length']);
		$this->assertSame('INT', $fields[1]['type']);
		$columns = array();
		for ($i = 0, $c = count($fields); $i < $c; $i++)
		{
			$columns[] = $forge->process_column($fields[$i]);
		}

		$this->assertSame('"id" BIGINT NOT NULL IDENTITY(1,1)', $columns[0]);
		$this->assertSame('"integer" INT NOT NULL', $columns[1]);
		$this->assertSame('"medium" INTEGER NOT NULL', $columns[2]);
		$this->assertSame('"tiny" SMALLINT NOT NULL', $columns[3]);
		$this->assertSame('"small" INT NOT NULL', $columns[4]);
		$this->assertSame('"real" FLOAT NOT NULL', $columns[5]);
		$this->assertSame('"label" VARCHAR(20) DEFAULT \'x\' UNIQUE', $columns[6]);

		$forge->add_field('id INT');
		$this->assertTrue($forge->create_table('items', TRUE));
		$this->assertStringContains(
			'IF NOT EXISTS (SELECT * FROM sysobjects WHERE ID = object_id(N\'"items"\') AND OBJECTPROPERTY(id, N\'IsUserTable\') = 1)',
			$db->queries[0]
		);
		$this->assertStringContains('CREATE TABLE "items"', $db->queries[0]);

		$db->queries = array();
		$forge->add_field('id INT');
		$this->assertTrue($forge->create_table('items'));
		$this->assertSame(
			"CREATE TABLE \"items\" (\n\tid INT\n)",
			$db->queries[0]
		);

		$db->queries = array();
		$this->assertTrue($forge->drop_table('items', TRUE));
		$this->assertStringContains(
			'IF EXISTS (SELECT * FROM sysobjects WHERE ID = object_id(N\'"items"\') AND OBJECTPROPERTY(id, N\'IsUserTable\') = 1)',
			$db->queries[0]
		);
		$this->assertStringContains('DROP TABLE "items"', $db->queries[0]);

		$db->queries = array();
		$this->assertTrue($forge->modify_column('items', array(
			'note' => array('type' => 'VARCHAR', 'constraint' => 50),
			'qty' => array('type' => 'INT')
		)));
		$this->assertSame(
			array(
				'ALTER TABLE "items" ALTER COLUMN "note" VARCHAR(50)',
				'ALTER TABLE "items" ALTER COLUMN "qty" INT'
			),
			$db->queries
		);

		$db->queries = array();
		$this->assertTrue($forge->add_column('items', array(
			'note' => array('type' => 'VARCHAR', 'constraint' => 20)
		)));
		$this->assertSame(array('ALTER TABLE "items" ADD "note" VARCHAR(20)'), $db->queries);

		$db->queries = array();
		$this->assertTrue($forge->drop_column('items', 'note'));
		$this->assertSame(array('ALTER TABLE "items" DROP COLUMN "note"'), $db->queries);

		$db->queries = array();
		$this->assertTrue($forge->rename_table('items', 'things'));
		$this->assertSame(array('ALTER TABLE "items" RENAME TO "things";'), $db->queries);
	}

	// --------------------------------------------------------------------

	public function test_ibm_type_mappings_unique_auto_increment_and_alter()
	{
		$db = new DB_pdo_subdrivers_forge_test_Fake_Db();
		$forge = new DB_pdo_subdrivers_forge_test_Ibm_Forge($db);
		$forge->add_field(array(
			'small' => array('type' => 'SMALLINT', 'unsigned' => TRUE),
			'intcol' => array('type' => 'INT', 'unsigned' => TRUE),
			'integer' => array('type' => 'INTEGER', 'unsigned' => TRUE),
			'tiny' => array('type' => 'TINYINT', 'unsigned' => TRUE),
			'medium' => array('type' => 'MEDIUMINT', 'unsigned' => TRUE),
			'id' => array('type' => 'INT', 'auto_increment' => TRUE),
			'code' => array('type' => 'VARCHAR', 'constraint' => 10, 'unique' => TRUE, 'null' => TRUE, 'default' => 'x')
		));

		$fields = $forge->process_fields(TRUE);
		$this->assertSame('INTEGER', $fields[0]['type']);
		$this->assertSame('BIGINT', $fields[1]['type']);
		$this->assertSame('BIGINT', $fields[2]['type']);
		$this->assertSame('SMALLINT', $fields[3]['type']);
		$this->assertSame('', $fields[3]['unsigned']);
		$this->assertSame('INTEGER', $fields[4]['type']);
		$this->assertSame('', $fields[4]['unsigned']);
		$this->assertSame('', $fields[5]['auto_increment']);
		$this->assertSame('', $fields[6]['default']);

		$columns = array();
		for ($i = 0, $c = count($fields); $i < $c; $i++)
		{
			$columns[] = $forge->process_column($fields[$i]);
		}

		$this->assertSame('"small" INTEGER NOT NULL', $columns[0]);
		$this->assertSame('"intcol" BIGINT NOT NULL', $columns[1]);
		$this->assertSame('"integer" BIGINT NOT NULL', $columns[2]);
		$this->assertSame('"tiny" SMALLINT NOT NULL', $columns[3]);
		$this->assertSame('"medium" INTEGER NOT NULL', $columns[4]);
		$this->assertSame('"id" INT NOT NULL', $columns[5]);
		$this->assertSame('"code" VARCHAR(10) NOT NULL UNIQUE', $columns[6]);

		$db->queries = array();
		$alter_forge = new DB_pdo_subdrivers_forge_test_Ibm_Forge($db);
		$this->assertTrue($alter_forge->modify_column('items', array(
			'note' => array('type' => 'VARCHAR', 'constraint' => 40)
		)));
		$this->assertSame(array('ALTER TABLE "items" MODIFY COLUMN "note" VARCHAR(40)'), $db->queries);

		$db->queries = array();
		$db->data_cache['table_names'] = array('old_items', 'keep');
		$this->assertTrue($alter_forge->rename_table('old_items', 'new_items'));
		$this->assertSame(array('RENAME TABLE "old_items" TO "new_items"'), $db->queries);
		$this->assertSame(array('new_items', 'keep'), $db->data_cache['table_names']);

		$db->queries = array();
		$this->assertTrue($alter_forge->add_column('items', 'legacy TEXT'));
		$this->assertSame(array('ALTER TABLE "items" ADD legacy TEXT'), $db->queries);
	}

	// --------------------------------------------------------------------

	public function test_informix_type_mappings_unique_defaults_and_alter()
	{
		$db = new DB_pdo_subdrivers_forge_test_Fake_Db();
		$forge = new DB_pdo_subdrivers_forge_test_Informix_Forge($db);
		$forge->add_field(array(
			'small' => array('type' => 'SMALLINT', 'unsigned' => TRUE),
			'intcol' => array('type' => 'INT', 'unsigned' => TRUE),
			'integer' => array('type' => 'INTEGER', 'unsigned' => TRUE),
			'real' => array('type' => 'REAL', 'unsigned' => TRUE),
			'smallfloat' => array('type' => 'SMALLFLOAT', 'unsigned' => TRUE),
			'tiny' => array('type' => 'TINYINT', 'unsigned' => TRUE),
			'medium' => array('type' => 'MEDIUMINT', 'unsigned' => TRUE),
			'byte' => array('type' => 'BYTE', 'unique' => TRUE, 'default' => 'x'),
			'text' => array('type' => 'text', 'unique' => TRUE, 'default' => 'x'),
			'blob' => array('type' => 'Blob', 'unique' => TRUE, 'default' => 'x'),
			'clob' => array('type' => 'CLOB', 'unique' => TRUE, 'default' => 'x'),
			'code' => array('type' => 'VARCHAR', 'constraint' => 10, 'unique' => TRUE, 'null' => TRUE),
			'status' => array('type' => 'VARCHAR', 'constraint' => 10, 'default' => 'new'),
			'id' => array('type' => 'INT', 'auto_increment' => TRUE)
		));

		$fields = $forge->process_fields(TRUE);
		$this->assertSame('INTEGER', $fields[0]['type']);
		$this->assertSame('BIGINT', $fields[1]['type']);
		$this->assertSame('BIGINT', $fields[2]['type']);
		$this->assertSame('DOUBLE PRECISION', $fields[3]['type']);
		$this->assertSame('DOUBLE PRECISION', $fields[4]['type']);
		$this->assertSame('SMALLINT', $fields[5]['type']);
		$this->assertSame('', $fields[5]['unsigned']);
		$this->assertSame('INTEGER', $fields[6]['type']);
		$this->assertSame('', $fields[6]['unsigned']);

		$columns = array();
		for ($i = 0, $c = count($fields); $i < $c; $i++)
		{
			$columns[] = $forge->process_column($fields[$i]);
		}

		$this->assertSame('"small" INTEGER NOT NULL', $columns[0]);
		$this->assertSame('"intcol" BIGINT NOT NULL', $columns[1]);
		$this->assertSame('"integer" BIGINT NOT NULL', $columns[2]);
		$this->assertSame('"real" DOUBLE PRECISION NOT NULL', $columns[3]);
		$this->assertSame('"smallfloat" DOUBLE PRECISION NOT NULL', $columns[4]);
		$this->assertSame('"tiny" SMALLINT NOT NULL', $columns[5]);
		$this->assertSame('"medium" INTEGER NOT NULL', $columns[6]);
		$this->assertSame('"byte" BYTE NOT NULL', $columns[7]);
		$this->assertSame('"text" text NOT NULL', $columns[8]);
		$this->assertSame('"blob" Blob NOT NULL', $columns[9]);
		$this->assertSame('"clob" CLOB NOT NULL', $columns[10]);
		$this->assertSame('"code" VARCHAR(10) UNIQUE CONSTRAINT "code"', $columns[11]);
		$this->assertSame('"status" VARCHAR(10), \'new\' NOT NULL', $columns[12]);
		$this->assertSame('"id" INT NOT NULL', $columns[13]);

		$db->queries = array();
		$alter_forge = new DB_pdo_subdrivers_forge_test_Informix_Forge($db);
		$this->assertTrue($alter_forge->modify_column('items', array(
			'note' => array('type' => 'VARCHAR', 'constraint' => 40)
		)));
		$this->assertSame(array('ALTER TABLE "items" MODIFY COLUMN "note" VARCHAR(40)'), $db->queries);

		$db->queries = array();
		$db->data_cache['table_names'] = array('old_items');
		$this->assertTrue($alter_forge->rename_table('old_items', 'new_items'));
		$this->assertSame(array('RENAME TABLE "old_items" TO "new_items"'), $db->queries);
		$this->assertSame(array('new_items'), $db->data_cache['table_names']);

		$db->queries = array();
		$this->assertTrue($alter_forge->drop_column('items', 'note'));
		$this->assertSame(array('ALTER TABLE "items" DROP COLUMN "note"'), $db->queries);
	}

	// --------------------------------------------------------------------

	public function test_sqlite_version_before_3_3_disables_if_exists_clauses()
	{
		$db = new DB_pdo_subdrivers_forge_test_Fake_Db();
		$db->version = '3.2.8';
		$forge = new DB_pdo_subdrivers_forge_test_Sqlite_Forge($db);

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

	public function test_sqlite_supports_if_exists_clauses_for_newer_versions()
	{
		$db = new DB_pdo_subdrivers_forge_test_Fake_Db();
		$forge = new DB_pdo_subdrivers_forge_test_Sqlite_Forge($db);

		$forge->add_field('id INT');
		$this->assertTrue($forge->create_table('items', TRUE));
		$this->assertSame(
			"CREATE TABLE IF NOT EXISTS \"items\" (\n\tid INT\n)",
			$db->queries[0]
		);

		$db->queries = array();
		$this->assertTrue($forge->drop_table('items', TRUE));
		$this->assertSame(array('DROP TABLE IF EXISTS "items"'), $db->queries);
	}

	// --------------------------------------------------------------------

	public function test_sqlite_type_mapping_auto_increment_and_primary_key_reset()
	{
		$db = new DB_pdo_subdrivers_forge_test_Fake_Db();
		$forge = new DB_pdo_subdrivers_forge_test_Sqlite_Forge($db);
		$forge->add_field(array(
			'id' => array('type' => 'INT', 'auto_increment' => TRUE),
			'status' => array('type' => 'ENUM', 'constraint' => array('a', 'b')),
			'flags' => array('type' => 'SET'),
			'uuid' => array('type' => 'UUID', 'auto_increment' => TRUE),
			'label' => array('type' => 'VARCHAR', 'constraint' => 20, 'null' => TRUE, 'unique' => TRUE, 'default' => 'x')
		));
		$forge->add_key('id', TRUE);

		$fields = $forge->process_fields(TRUE);
		$this->assertSame('INTEGER PRIMARY KEY', $fields[0]['type']);
		$this->assertSame(' AUTOINCREMENT', $fields[0]['auto_increment']);
		$this->assertSame('', $fields[0]['default']);
		$this->assertSame('', $fields[0]['null']);
		$this->assertSame('', $fields[0]['unique']);
		$this->assertSame(array(), $forge->primary_keys);

		$this->assertSame('"id" INTEGER PRIMARY KEY AUTOINCREMENT', $forge->process_column($fields[0]));
		$this->assertSame('TEXT', $fields[1]['type']);
		$this->assertSame('(a,b)', $fields[1]['length']);
		$this->assertSame('"status" TEXT NOT NULL', $forge->process_column($fields[1]));
		$this->assertSame('TEXT', $fields[2]['type']);
		$this->assertSame('"flags" TEXT NOT NULL', $forge->process_column($fields[2]));
		$this->assertSame('UUID', $fields[3]['type']);
		$this->assertSame('', $fields[3]['auto_increment']);
		$this->assertSame('"uuid" UUID NOT NULL', $forge->process_column($fields[3]));
		$this->assertSame('"label" VARCHAR NULL UNIQUE DEFAULT \'x\'', $forge->process_column($fields[4]));

		$db->queries = array();
		$create_forge = new DB_pdo_subdrivers_forge_test_Sqlite_Forge($db);
		$create_forge->add_field(array(
			'id' => array('type' => 'INT', 'auto_increment' => TRUE),
			'name' => array('type' => 'VARCHAR', 'constraint' => 20)
		));
		$create_forge->add_key('id', TRUE);
		$this->assertTrue($create_forge->create_table('items'));
		$this->assertSame(
			"CREATE TABLE \"items\" (\n\t\"id\" INTEGER PRIMARY KEY AUTOINCREMENT,\n\t\"name\" VARCHAR NOT NULL\n)",
			$db->queries[0]
		);
	}

	// --------------------------------------------------------------------

	public function test_sqlite_create_database_and_alter_limitations()
	{
		$db = new DB_pdo_subdrivers_forge_test_Fake_Db();
		$forge = new DB_pdo_subdrivers_forge_test_Sqlite_Forge($db);

		$this->assertTrue($forge->create_database('ignored'));
		$this->assertSame(array(), $db->queries);

		$this->assertTrue($forge->add_column('items', array(
			'note' => array('type' => 'VARCHAR', 'constraint' => 20, 'null' => FALSE)
		)));
		$this->assertSame(
			array('ALTER TABLE "items" ADD "note" VARCHAR NOT NULL'),
			$db->queries
		);

		$db->queries = array();
		$db->query_result = FALSE;
		$this->assertFalse($forge->add_column('items', array(
			'note' => array('type' => 'TEXT')
		)));

		$db->query_result = TRUE;
		$db->db_debug = FALSE;
		$this->assertFalse($forge->drop_column('items', 'note'));
		$this->assertFalse($forge->modify_column('items', array(
			'note' => array('type' => 'TEXT')
		)));

		$db->db_debug = TRUE;
		$this->assertSame('display_error:db_unsupported_feature', $forge->drop_column('items', 'note'));
		$this->assertSame('display_error:db_unsupported_feature', $forge->modify_column('items', array(
			'note' => array('type' => 'TEXT')
		)));
		$this->assertSame(
			array('db_unsupported_feature', 'db_unsupported_feature'),
			$db->display_errors
		);
	}

	// --------------------------------------------------------------------

	public function test_sqlite_drop_database_missing_failure_and_success_paths()
	{
		$db = new DB_pdo_subdrivers_forge_test_Fake_Db();
		$forge = new DB_pdo_subdrivers_forge_test_Sqlite_Forge($db);

		$missing = sys_get_temp_dir().'/ci_pdo_sqlite_forge_missing_'.uniqid('', TRUE);
		$db->database = $missing;
		$db->db_debug = FALSE;
		$this->assertFalse($forge->drop_database('ignored'));
		$this->assertSame(0, $db->close_calls);

		$db->db_debug = TRUE;
		$this->assertSame('display_error:db_unable_to_drop', $forge->drop_database('ignored'));
		$this->assertSame(0, $db->close_calls);
		$this->assertSame(array('db_unable_to_drop'), $db->display_errors);

		$file = tempnam(sys_get_temp_dir(), 'ci_pdo_sqlite_forge_');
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

		$this->assertTrue($drop_result);
		$this->assertFalse($file_exists);
		$this->assertSame(1, $db->close_calls);
		$this->assertSame(array(1 => 'Other'), $db->data_cache['db_names']);

		$dir = sys_get_temp_dir().'/ci_pdo_sqlite_forge_dir_'.uniqid('', TRUE);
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

		$this->assertFalse($unlink_failure);
		$this->assertSame('display_error:db_unable_to_drop', $unlink_failure_debug);
		$this->assertTrue($dir_exists);
		$this->assertSame(3, $db->close_calls);
		$this->assertSame(
			array('db_unable_to_drop'),
			$db->display_errors
		);
	}

	// --------------------------------------------------------------------

	public function test_pdo_mysql_forge_attributes_columns_alter_and_indexes()
	{
		$db = new DB_pdo_subdrivers_forge_test_Fake_Db();
		$db->escape_char = '`';
		$db->dbcollat = 'utf8_general_ci';
		$db->version = '8.0';
		$forge = new DB_pdo_subdrivers_forge_test_Mysql_Forge($db);

		$this->assertSame(
			' ENGINE = InnoDB DEFAULT CHARACTER SET = utf8 COLLATE = utf8_general_ci',
			$forge->create_table_attr(array('ENGINE' => 'InnoDB', 0 => 'ignored'))
		);
		$this->assertSame(
			' CHARACTER SET = utf8mb4 COLLATE = utf8mb4_bin',
			$forge->create_table_attr(array(
				'CHARACTER SET' => 'utf8mb4',
				'COLLATE' => 'utf8mb4_bin'
			))
		);
		$db->char_set = '';
		$db->dbcollat = '';
		$this->assertSame('', $forge->create_table_attr(array()));

		$db->char_set = 'utf8';
		$db->dbcollat = 'utf8_general_ci';
		$forge->add_field(array(
			'note' => array('type' => 'VARCHAR', 'constraint' => 20, 'comment' => 'hello', 'after' => 'id'),
			'fresh' => array('type' => 'INT', 'first' => TRUE),
			'renamed' => array('name' => 'new_name', 'type' => 'INT')
		));
		$fields = $forge->process_fields();
		$this->assertSame("`note` VARCHAR(20) COMMENT 'hello' AFTER `id`", $forge->process_column($fields[0]));
		$this->assertSame('`fresh` INT FIRST', $forge->process_column($fields[1]));
		$this->assertSame('`renamed` `new_name` INT', $forge->process_column($fields[2]));

		$alter_forge = new DB_pdo_subdrivers_forge_test_Mysql_Forge($db);
		$db->queries = array();
		$this->assertTrue($alter_forge->add_column('items', array(
			'note' => array('type' => 'VARCHAR', 'constraint' => 20)
		)));
		$this->assertSame(array("ALTER TABLE `items`\n\tADD `note` VARCHAR(20)"), $db->queries);

		$db->queries = array();
		$this->assertTrue($alter_forge->add_column('items', 'legacy TEXT'));
		$this->assertSame(array("ALTER TABLE `items`\n\tADD legacy TEXT"), $db->queries);

		$db->queries = array();
		$this->assertTrue($alter_forge->modify_column('items', array(
			'note' => array('type' => 'VARCHAR', 'constraint' => 40)
		)));
		$this->assertSame(array("ALTER TABLE `items`\n\tMODIFY `note` VARCHAR(40)"), $db->queries);

		$db->queries = array();
		$this->assertTrue($alter_forge->modify_column('items', array(
			'old_name' => array('name' => 'new_name', 'type' => 'INT')
		)));
		$this->assertSame(array("ALTER TABLE `items`\n\tCHANGE `old_name` `new_name` INT"), $db->queries);

		$db->queries = array();
		$this->assertTrue($alter_forge->modify_column('items', 'legacy TEXT'));
		$this->assertSame(array("ALTER TABLE `items`\n\tMODIFY legacy TEXT"), $db->queries);

		$db->queries = array();
		$this->assertTrue($alter_forge->drop_column('items', 'note'));
		$this->assertSame(array('ALTER TABLE `items` DROP COLUMN `note`'), $db->queries);

		$index_forge = new DB_pdo_subdrivers_forge_test_Mysql_Forge($db);
		$index_forge->add_field(array(
			'id' => array('type' => 'INT'),
			'name' => array('type' => 'VARCHAR', 'constraint' => 20),
			'email' => array('type' => 'VARCHAR', 'constraint' => 50)
		));
		$index_forge->add_key(array('name', 'email'));
		$index_forge->add_key('missing');
		$index_forge->add_key(array('name', 'missing'));
		$this->assertSame(
			",\n\tKEY `name_email` (`name`, `email`),\n\tKEY `name` (`name`)",
			$index_forge->process_indexes('items')
		);
		$this->assertSame(array(), $index_forge->keys);
	}

	// --------------------------------------------------------------------

	public function test_pdo_pgsql_forge_mappings_alter_and_column_operations()
	{
		$db = new DB_pdo_subdrivers_forge_test_Fake_Db();
		$db->version = '13.0';
		$forge = new DB_pdo_subdrivers_forge_test_Pgsql_Forge($db);
		$forge->add_field(array(
			'tiny' => array('type' => 'TINYINT', 'constraint' => 4, 'unsigned' => TRUE),
			'medium' => array('type' => 'MEDIUMINT', 'constraint' => 9, 'unsigned' => TRUE),
			'intcol' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE),
			'num' => array('type' => 'NUMERIC', 'auto_increment' => TRUE, 'null' => FALSE),
			'intpk' => array('type' => 'INT', 'auto_increment' => TRUE, 'null' => FALSE),
			'real' => array('type' => 'REAL', 'unsigned' => TRUE)
		));

		$fields = $forge->process_fields(TRUE);
		$columns = array();
		for ($i = 0, $c = count($fields); $i < $c; $i++)
		{
			$columns[] = $forge->process_column($fields[$i]);
		}

		$this->assertSame('"tiny" SMALLINT NOT NULL', $columns[0]);
		$this->assertSame('"medium" INTEGER NOT NULL', $columns[1]);
		$this->assertSame('"intcol" BIGINT NOT NULL', $columns[2]);
		$this->assertSame('"num" BIGSERIAL NOT NULL', $columns[3]);
		$this->assertSame('"intpk" SERIAL NOT NULL', $columns[4]);
		$this->assertSame('"real" DOUBLE PRECISION NOT NULL', $columns[5]);
		$this->assertSame('', $fields[0]['unsigned']);
		$this->assertSame('', $fields[1]['unsigned']);

		$alter_forge = new DB_pdo_subdrivers_forge_test_Pgsql_Forge($db);
		$alter_forge->add_field(array(
			'name' => array(
				'type' => 'VARCHAR',
				'constraint' => 100,
				'null' => TRUE,
				'default' => 'fallback',
				'name' => 'full_name',
				'comment' => 'hello'
			),
			'notes' => array('type' => 'TEXT', 'null' => FALSE)
		));
		$sqls = $alter_forge->alter_table_sql('CHANGE', 'jobs', $alter_forge->process_fields());
		$this->assertCount(7, $sqls);
		$this->assertSame('ALTER TABLE "jobs" ALTER COLUMN "name" TYPE VARCHAR(100)', $sqls[0]);
		$this->assertSame('ALTER TABLE "jobs" ALTER COLUMN "name" SET  DEFAULT \'fallback\'', $sqls[1]);
		$this->assertSame('ALTER TABLE "jobs" ALTER COLUMN "name" DROP NOT NULL', $sqls[2]);
		$this->assertSame('ALTER TABLE "jobs" RENAME COLUMN "name" TO "full_name"', $sqls[3]);
		$this->assertSame('COMMENT ON COLUMN "jobs"."full_name" IS \'hello\'', $sqls[4]);
		$this->assertSame('ALTER TABLE "jobs" ALTER COLUMN "notes" TYPE TEXT', $sqls[5]);
		$this->assertSame('ALTER TABLE "jobs" ALTER COLUMN "notes" SET NOT NULL', $sqls[6]);

		$this->assertFalse($alter_forge->alter_table_sql('CHANGE', 'jobs', array(
			array('_literal' => 'legacy TEXT')
		)));

		$column_forge = new DB_pdo_subdrivers_forge_test_Pgsql_Forge($db);
		$db->queries = array();
		$this->assertTrue($column_forge->add_column('jobs', array(
			'note' => array('type' => 'VARCHAR', 'constraint' => 20, 'null' => FALSE)
		)));
		$this->assertSame(array('ALTER TABLE "jobs" ADD "note" VARCHAR(20) NOT NULL'), $db->queries);

		$db->queries = array();
		$this->assertTrue($column_forge->drop_column('jobs', 'note'));
		$this->assertSame(array('ALTER TABLE "jobs" DROP COLUMN "note"'), $db->queries);

		$legacy_db = new DB_pdo_subdrivers_forge_test_Fake_Db();
		$legacy_db->version = '7.4';
		$legacy = new DB_pdo_subdrivers_forge_test_Pgsql_Forge($legacy_db);
		$legacy->add_field(array(
			'name' => array('type' => 'VARCHAR', 'constraint' => 80, 'null' => TRUE)
		));
		$this->assertSame(
			array('ALTER TABLE "jobs" ALTER COLUMN "name" DROP NOT NULL'),
			$legacy->alter_table_sql('CHANGE', 'jobs', $legacy->process_fields())
		);
	}

	// --------------------------------------------------------------------

	public function test_pdo_firebird_forge_mappings_alter_and_unsupported_operations()
	{
		$db = new DB_pdo_subdrivers_forge_test_Fake_Db();
		$db->version = 'Firebird 3.0.12';
		$forge = new DB_pdo_subdrivers_forge_test_Firebird_Forge($db);
		$forge->add_field(array(
			'tiny' => array('type' => 'TINYINT', 'unsigned' => TRUE),
			'medium' => array('type' => 'MEDIUMINT', 'unsigned' => TRUE),
			'intcol' => array('type' => 'INT', 'unsigned' => TRUE),
			'big' => array('type' => 'BIGINT', 'unsigned' => TRUE),
			'small' => array('type' => 'SMALLINT', 'unsigned' => TRUE),
			'floatcol' => array('type' => 'FLOAT', 'unsigned' => TRUE),
			'id' => array('type' => 'INT', 'auto_increment' => TRUE),
			'label' => array('type' => 'VARCHAR', 'constraint' => 20, 'default' => 'x', 'null' => TRUE, 'unique' => TRUE)
		));

		$fields = $forge->process_fields(TRUE);
		$columns = array();
		for ($i = 0, $c = count($fields); $i < $c; $i++)
		{
			$columns[] = $forge->process_column($fields[$i]);
		}

		$this->assertSame('"tiny" SMALLINT NOT NULL', $columns[0]);
		$this->assertSame('"medium" INTEGER NOT NULL', $columns[1]);
		$this->assertSame('"intcol" INT64 NOT NULL', $columns[2]);
		$this->assertSame('"big" INT64 NOT NULL', $columns[3]);
		$this->assertSame('"small" INTEGER NOT NULL', $columns[4]);
		$this->assertSame('"floatcol" DOUBLE PRECISION NOT NULL', $columns[5]);
		$this->assertSame('"id" INTEGER NOT NULL', $columns[6]);
		$this->assertSame('"label" VARCHAR(20) DEFAULT \'x\' UNIQUE', $columns[7]);

		$db->queries = array();
		$alter_forge = new DB_pdo_subdrivers_forge_test_Firebird_Forge($db);
		$this->assertTrue($alter_forge->add_column('items', array(
			'note' => array('type' => 'VARCHAR', 'constraint' => 20)
		)));
		$this->assertSame(array('ALTER TABLE "items" ADD "note" VARCHAR(20)'), $db->queries);

		$db->queries = array();
		$this->assertTrue($alter_forge->drop_column('items', 'note'));
		$this->assertSame(array('ALTER TABLE "items" DROP "note"'), $db->queries);

		$change = new DB_pdo_subdrivers_forge_test_Firebird_Forge($db);
		$change->add_field(array(
			'name' => array(
				'type' => 'VARCHAR',
				'constraint' => 80,
				'null' => TRUE,
				'default' => 'fallback',
				'name' => 'full_name'
			),
			'notes' => array('type' => 'TEXT', 'null' => FALSE)
		));
		$sqls = $change->alter_table_sql('CHANGE', 'items', $change->process_fields());
		$this->assertSame(
			array(
				'ALTER TABLE "items" ALTER COLUMN "name" TYPE VARCHAR(80)',
				'ALTER TABLE "items" ALTER COLUMN "name" SET DEFAULT \'fallback\'',
				'ALTER TABLE "items" ALTER COLUMN "name" DROP NOT NULL',
				'ALTER TABLE "items" ALTER COLUMN "name" TO "full_name"',
				'ALTER TABLE "items" ALTER COLUMN "notes" TYPE TEXT',
				'ALTER TABLE "items" ALTER COLUMN "notes" SET NOT NULL'
			),
			$sqls
		);
		$this->assertFalse($change->alter_table_sql('CHANGE', 'items', array(
			array('_literal' => 'legacy TEXT')
		)));

		$legacy_db = new DB_pdo_subdrivers_forge_test_Fake_Db();
		$legacy_db->version = 'Firebird 2.5.9';
		$legacy = new DB_pdo_subdrivers_forge_test_Firebird_Forge($legacy_db);
		$legacy->add_field(array(
			'name' => array('type' => 'VARCHAR', 'constraint' => 80, 'null' => TRUE),
			'notes' => array('type' => 'TEXT', 'null' => FALSE)
		));
		$this->assertSame(
			array(
				'ALTER TABLE "items" ALTER COLUMN "name" TYPE VARCHAR(80)',
				'UPDATE "RDB$RELATION_FIELDS" SET "RDB$NULL_FLAG" = NULL WHERE "RDB$FIELD_NAME" = \'name\' AND "RDB$RELATION_NAME" = \'items\'',
				'ALTER TABLE "items" ALTER COLUMN "notes" TYPE TEXT',
				'UPDATE "RDB$RELATION_FIELDS" SET "RDB$NULL_FLAG" = 1 WHERE "RDB$FIELD_NAME" = \'notes\' AND "RDB$RELATION_NAME" = \'items\''
			),
			$legacy->alter_table_sql('CHANGE', 'items', $legacy->process_fields())
		);

		$db->db_debug = FALSE;
		$this->assertFalse($forge->create_database('sample'));
		$this->assertFalse($forge->drop_database('sample'));
		$this->assertFalse($forge->rename_table('items', 'things'));

		$db->db_debug = TRUE;
		$this->assertSame('display_error:db_unsupported_feature', $forge->create_database('sample'));
		$this->assertSame('display_error:db_unsupported_feature', $forge->drop_database('sample'));
		$this->assertSame('display_error:db_unsupported_feature', $forge->rename_table('items', 'things'));
	}
}
