<?php

if ( ! class_exists('CI_DB_forge', FALSE))
{
	require_once SYSTEM_PATH.'database/DB_forge.php';
}

require_once SYSTEM_PATH.'database/drivers/pdo/pdo_forge.php';
require_once SYSTEM_PATH.'database/drivers/odbc/odbc_forge.php';
require_once SYSTEM_PATH.'database/drivers/pdo/subdrivers/pdo_odbc_forge.php';

class DB_odbc_forge_test_Fake_Db {

	public $db_debug = FALSE;
	public $dbprefix = '';
	public $dbcollat = '';
	public $database = '';
	public $queries = array();
	public $table_exists_result = FALSE;
	public $data_cache = array();

	public function query($sql)
	{
		$this->queries[] = $sql;
		return TRUE;
	}

	public function display_error($error = '')
	{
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

class DB_odbc_forge_test_Forge extends CI_DB_odbc_forge {

	public function process_fields($create_table = FALSE)
	{
		return $this->_process_fields($create_table);
	}

	public function process_column($field)
	{
		return $this->_process_column($field);
	}
}

class DB_odbc_forge_test_Pdo_Forge extends CI_DB_pdo_odbc_forge {

	public function process_fields($create_table = FALSE)
	{
		return $this->_process_fields($create_table);
	}

	public function process_column($field)
	{
		return $this->_process_column($field);
	}
}

class DB_odbc_forge_test extends CI_TestCase {

	public function test_odbc_forges_ignore_unsigned_and_auto_increment()
	{
		$classes = array(
			'CI_DB_odbc_forge' => 'DB_odbc_forge_test_Forge',
			'CI_DB_pdo_odbc_forge' => 'DB_odbc_forge_test_Pdo_Forge'
		);

		foreach ($classes as $label => $class)
		{
			$db = new DB_odbc_forge_test_Fake_Db();
			$forge = new $class($db);
			$forge->add_field(array(
				'id' => array(
					'type' => 'INT',
					'constraint' => 11,
					'unsigned' => TRUE,
					'auto_increment' => TRUE
				),
				'name' => array('type' => 'VARCHAR', 'constraint' => 20, 'null' => TRUE)
			));

			$fields = $forge->process_fields(TRUE);
			$this->assertSame('"id" INT(11) NOT NULL', $forge->process_column($fields[0]), $label);
			$this->assertSame('"name" VARCHAR(20)', $forge->process_column($fields[1]), $label);
			$this->assertSame('', $fields[0]['unsigned'], $label);
			$this->assertSame('', $fields[0]['auto_increment'], $label);
		}
	}
}
