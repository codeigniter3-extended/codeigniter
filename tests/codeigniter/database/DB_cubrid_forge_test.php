<?php

if ( ! class_exists('CI_DB_forge', FALSE))
{
	require_once SYSTEM_PATH.'database/DB_forge.php';
}

require_once SYSTEM_PATH.'database/drivers/pdo/pdo_forge.php';
require_once SYSTEM_PATH.'database/drivers/cubrid/cubrid_forge.php';
require_once SYSTEM_PATH.'database/drivers/pdo/subdrivers/pdo_cubrid_forge.php';

class DB_cubrid_forge_test_Fake_Db {

	public $db_debug = FALSE;
	public $dbprefix = '';
	public $dbcollat = '';
	public $database = 'demodb';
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

		return '`'.$item.'`';
	}

	public function table_exists($table)
	{
		return $this->table_exists_result;
	}
}

class DB_cubrid_forge_test_Forge extends CI_DB_cubrid_forge {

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

	public function alter_table($alter_type, $table, $field)
	{
		return $this->_alter_table($alter_type, $table, $field);
	}
}

class DB_cubrid_forge_test_Pdo_Forge extends CI_DB_pdo_cubrid_forge {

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

	public function alter_table($alter_type, $table, $field)
	{
		return $this->_alter_table($alter_type, $table, $field);
	}
}

class DB_cubrid_forge_test extends CI_TestCase {

	protected function _forge($class)
	{
		$db = new DB_cubrid_forge_test_Fake_Db();
		return array(new $class($db), $db);
	}

	// --------------------------------------------------------------------

	public function test_forges_alter_add_modify_drop_and_literals()
	{
		$classes = array('DB_cubrid_forge_test_Forge', 'DB_cubrid_forge_test_Pdo_Forge');

		foreach ($classes as $class)
		{
			list($forge, $db) = $this->_forge($class);

			$this->assertTrue($forge->add_column('items', array(
				'note' => array('type' => 'VARCHAR', 'constraint' => 20, 'null' => FALSE)
			)), $class);
			$this->assertSame(
				array('ALTER TABLE `items` ADD `note` VARCHAR(20) NOT NULL'),
				$db->queries,
				$class
			);

			$db->queries = array();
			$this->assertTrue($forge->modify_column('items', array(
				'title' => array(
					'name' => 'label',
					'type' => 'VARCHAR',
					'constraint' => 80,
					'default' => 'untitled',
					'null' => FALSE,
					'after' => 'id'
				)
			)), $class);
			$this->assertSame(
				array('ALTER TABLE `items` CHANGE `title` `label` VARCHAR(80) NOT NULL DEFAULT \'untitled\' AFTER `id`'),
				$db->queries,
				$class
			);

			$db->queries = array();
			$this->assertTrue($forge->modify_column('items', array(
				'note' => array('type' => 'TEXT', 'first' => TRUE)
			)), $class);
			$this->assertSame(
				array('ALTER TABLE `items` MODIFY `note` TEXT FIRST'),
				$db->queries,
				$class
			);

			$db->queries = array();
			$this->assertTrue($forge->drop_column('items', 'note'), $class);
			$this->assertSame(
				array('ALTER TABLE `items` DROP COLUMN `note`'),
				$db->queries,
				$class
			);

			$this->assertSame(
				array('ALTER TABLE `items` CHANGE legacy TEXT'),
				$forge->alter_table('CHANGE', 'items', array(array('_literal' => 'legacy TEXT'))),
				$class
			);
		}
	}

	// --------------------------------------------------------------------

	public function test_forges_map_unsigned_types_and_clear_unsigned()
	{
		$classes = array('DB_cubrid_forge_test_Forge', 'DB_cubrid_forge_test_Pdo_Forge');

		foreach ($classes as $class)
		{
			list($forge, $db) = $this->_forge($class);
			$forge->add_field(array(
				'a' => array('type' => 'TINYINT', 'unsigned' => TRUE),
				'b' => array('type' => 'MEDIUMINT', 'unsigned' => TRUE),
				'c' => array('type' => 'LONGTEXT')
			));

			$fields = $forge->process_fields(TRUE);
			$this->assertSame('`a` SMALLINT NOT NULL', $forge->process_column($fields[0]), $class);
			$this->assertSame('`b` INTEGER NOT NULL', $forge->process_column($fields[1]), $class);
			$this->assertSame('`c` STRING NOT NULL', $forge->process_column($fields[2]), $class);
			$this->assertSame('', $fields[0]['unsigned'], $class);
			$this->assertSame('', $fields[1]['unsigned'], $class);
		}
	}

	// --------------------------------------------------------------------

	public function test_forges_process_indexes_and_reset_keys()
	{
		$classes = array('DB_cubrid_forge_test_Forge', 'DB_cubrid_forge_test_Pdo_Forge');

		foreach ($classes as $class)
		{
			list($forge, $db) = $this->_forge($class);
			$forge->add_field(array(
				'id' => array('type' => 'INT'),
				'name' => array('type' => 'VARCHAR', 'constraint' => 20),
				'email' => array('type' => 'VARCHAR', 'constraint' => 50)
			));
			$forge->add_key(array('name', 'email'));
			$forge->add_key('missing');
			$forge->add_key(array('name', 'missing'));

			$sql = $forge->process_indexes('items');
			$this->assertSame(
				",\n\tKEY `name_email` (`name`, `email`),\n\tKEY `name` (`name`)",
				$sql,
				$class
			);
			$this->assertSame(array(), $forge->keys, $class);
		}
	}

	// --------------------------------------------------------------------

	public function test_forges_report_unsupported_database_operations()
	{
		$classes = array('DB_cubrid_forge_test_Forge', 'DB_cubrid_forge_test_Pdo_Forge');

		foreach ($classes as $class)
		{
			list($forge, $db) = $this->_forge($class);

			$this->assertFalse($forge->create_database('sample'), $class);
			$this->assertFalse($forge->drop_database('sample'), $class);
			$this->assertSame(array(), $db->queries, $class);

			$db->db_debug = TRUE;
			$this->assertSame('display_error:db_unsupported_feature', $forge->create_database('sample'), $class);
			$this->assertSame('display_error:db_unsupported_feature', $forge->drop_database('sample'), $class);
			$this->assertSame(array(), $db->queries, $class);
		}
	}
}
