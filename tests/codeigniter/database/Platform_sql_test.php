<?php

// Load the shared mock bootstrap that defines CI_DB for driver subclasses
class_exists('Mock_Database_DB_Driver', TRUE);

class Platform_sql_test_Fake_Db {

	public $db_debug = FALSE;
	public $dbprefix = '';
	public $char_set = 'utf8';
	public $dbcollat = 'utf8_general_ci';
	public $database = 'ci_test';
	public $data_cache = array();
	public $queries = array();
	public $query_result = NULL;
	public $display_errors = array();
	public $table_exists_result = FALSE;
	public $version = '13.0';
	public $escape_char = '"';
	public $list_tables = array();

	public function version()
	{
		return $this->version;
	}

	public function query($sql)
	{
		$this->queries[] = $sql;

		if ($this->query_result === NULL)
		{
			return new Platform_sql_test_Result(array());
		}

		return $this->query_result;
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
		elseif (is_string($str) OR (is_object($str) && method_exists($str, '__toString')))
		{
			return "'".str_replace("'", "''", $str)."'";
		}
		elseif (is_bool($str))
		{
			return ($str) ? 'TRUE' : 'FALSE';
		}
		elseif ($str === NULL)
		{
			return 'NULL';
		}

		return $str;
	}

	public function table_exists($table)
	{
		return $this->table_exists_result;
	}

	public function display_error($error = '')
	{
		$this->display_errors[] = $error;
		return 'display_error:'.$error;
	}

	public function list_tables()
	{
		return $this->list_tables;
	}

}

class Platform_sql_test_Result {

	protected $rows;

	public function __construct($rows)
	{
		$this->rows = $rows;
	}

	public function result_array()
	{
		return $this->rows;
	}

}

class Platform_sql_test_Mysqli_Driver extends CI_DB_mysqli_driver {

	public function __construct()
	{
		parent::__construct(array(
			'hostname' => 'localhost',
			'username' => 'user',
			'password' => 'pass',
			'database' => 'ci_test',
			'dbprefix' => '',
			'db_debug' => FALSE,
			'char_set' => 'utf8',
			'dbcollat' => 'utf8_general_ci'
		));
	}

	protected function _escape_str($str)
	{
		return addslashes($str);
	}

	public function list_tables_sql($prefix_limit = FALSE)
	{
		return $this->_list_tables($prefix_limit);
	}

	public function list_columns_sql($table = '')
	{
		return $this->_list_columns($table);
	}

	public function prep_query_sql($sql)
	{
		return $this->_prep_query($sql);
	}

	public function from_tables_sql()
	{
		return $this->_from_tables();
	}

	public function set_qb_state($from, $join)
	{
		$this->qb_from = $from;
		$this->qb_join = $join;
	}

}

class Platform_sql_test_Postgre_Driver extends CI_DB_postgre_driver {

	public function __construct()
	{
		parent::__construct(array(
			'hostname' => 'localhost',
			'username' => 'user',
			'password' => 'pass',
			'database' => 'ci_test',
			'dbprefix' => '',
			'db_debug' => FALSE,
			'char_set' => 'utf8',
			'dbcollat' => 'utf8_general_ci'
		));
	}

	protected function _escape_str($str)
	{
		return str_replace("'", "''", $str);
	}

	public function escape($str)
	{
		if (is_bool($str))
		{
			return ($str) ? 'TRUE' : 'FALSE';
		}
		elseif (is_array($str))
		{
			foreach ($str as $key => $value)
			{
				$str[$key] = $this->escape($value);
			}
			return $str;
		}
		elseif (is_string($str) OR (is_object($str) && method_exists($str, '__toString')))
		{
			return "'".$this->escape_str($str)."'";
		}
		elseif ($str === NULL)
		{
			return 'NULL';
		}

		return $str;
	}

	public function list_tables_sql($prefix_limit = FALSE)
	{
		return $this->_list_tables($prefix_limit);
	}

	public function list_columns_sql($table = '')
	{
		return $this->_list_columns($table);
	}

	public function limit_sql($sql, $limit, $offset = 0)
	{
		$this->qb_limit = $limit;
		$this->qb_offset = $offset;
		return $this->_limit($sql);
	}

	public function update_batch_sql($table, $values, $index)
	{
		return $this->_update_batch($table, $values, $index);
	}

}

class Platform_sql_test_Pdo_Mysql_Driver extends CI_DB_pdo_mysql_driver {

	public function __construct()
	{
		parent::__construct(array(
			'dsn' => '',
			'hostname' => 'db.example',
			'port' => 3307,
			'username' => 'user',
			'password' => 'pass',
			'database' => 'ci_test',
			'dbprefix' => '',
			'db_debug' => FALSE,
			'char_set' => 'utf8',
			'dbcollat' => 'utf8_general_ci'
		));
	}

	protected function _escape_str($str)
	{
		return addslashes($str);
	}

	public function list_tables_sql($prefix_limit = FALSE)
	{
		return $this->_list_tables($prefix_limit);
	}

	public function truncate_sql($table)
	{
		return $this->_truncate($table);
	}

	public function from_tables_sql()
	{
		return $this->_from_tables();
	}

	public function set_qb_state($from, $join)
	{
		$this->qb_from = $from;
		$this->qb_join = $join;
	}

}

class Platform_sql_test_Pdo_Pgsql_Driver extends CI_DB_pdo_pgsql_driver {

	public function __construct()
	{
		parent::__construct(array(
			'dsn' => '',
			'hostname' => 'db.example',
			'port' => 5433,
			'username' => 'user',
			'password' => 'pass',
			'database' => 'ci_test',
			'dbprefix' => '',
			'db_debug' => FALSE,
			'char_set' => 'utf8',
			'dbcollat' => 'utf8_general_ci'
		));
	}

	protected function _escape_str($str)
	{
		return str_replace("'", "''", $str);
	}

	public function escape($str)
	{
		if (is_bool($str))
		{
			return ($str) ? 'TRUE' : 'FALSE';
		}
		elseif (is_array($str))
		{
			foreach ($str as $key => $value)
			{
				$str[$key] = $this->escape($value);
			}
			return $str;
		}
		elseif (is_string($str) OR (is_object($str) && method_exists($str, '__toString')))
		{
			return "'".$this->escape_str($str)."'";
		}
		elseif ($str === NULL)
		{
			return 'NULL';
		}

		return $str;
	}

	public function list_tables_sql($prefix_limit = FALSE)
	{
		return $this->_list_tables($prefix_limit);
	}

	public function limit_sql($sql, $limit, $offset = 0)
	{
		$this->qb_limit = $limit;
		$this->qb_offset = $offset;
		return $this->_limit($sql);
	}

	public function update_batch_sql($table, $values, $index)
	{
		return $this->_update_batch($table, $values, $index);
	}

}

class Platform_sql_test_Mysqli_Forge extends CI_DB_mysqli_forge {

	public function create_table_sql($table, $if_not_exists, $attributes = array())
	{
		return $this->_create_table($table, $if_not_exists, $attributes);
	}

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

	public function alter_table_sql($alter_type, $table, $field)
	{
		return $this->_alter_table($alter_type, $table, $field);
	}

}

class Platform_sql_test_Mysql_Forge extends CI_DB_mysql_forge {

	public function create_table_sql($table, $if_not_exists, $attributes = array())
	{
		return $this->_create_table($table, $if_not_exists, $attributes);
	}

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

	public function alter_table_sql($alter_type, $table, $field)
	{
		return $this->_alter_table($alter_type, $table, $field);
	}

}

class Platform_sql_test_Pdo_Mysql_Forge extends CI_DB_pdo_mysql_forge {

	public function create_table_sql($table, $if_not_exists, $attributes = array())
	{
		return $this->_create_table($table, $if_not_exists, $attributes);
	}

}

class Platform_sql_test_Postgre_Forge extends CI_DB_postgre_forge {

	public function create_table_sql($table, $if_not_exists, $attributes = array())
	{
		return $this->_create_table($table, $if_not_exists, $attributes);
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

	public function alter_table_sql($alter_type, $table, $field)
	{
		return $this->_alter_table($alter_type, $table, $field);
	}

}

class Platform_sql_test_Oci8_Forge extends CI_DB_oci8_forge {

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

class Platform_sql_test_Pdo_Pgsql_Forge extends CI_DB_pdo_pgsql_forge {

	public function create_table_sql($table, $if_not_exists, $attributes = array())
	{
		return $this->_create_table($table, $if_not_exists, $attributes);
	}

}

class Platform_sql_test extends CI_TestCase {

	protected function _mysql_config()
	{
		return array(
			'hostname' => 'localhost',
			'username' => 'user',
			'password' => 'pass',
			'database' => 'ci_test',
			'dbprefix' => '',
			'db_debug' => FALSE
		);
	}

	// --------------------------------------------------------------------

	protected function _compact_sql($sql)
	{
		return preg_replace('/\s+/', ' ', trim($sql));
	}

	// --------------------------------------------------------------------

	public function test_mysql_and_postgre_identifier_escaping()
	{
		$mysql = new Platform_sql_test_Mysqli_Driver();
		$pdo_mysql = new Platform_sql_test_Pdo_Mysql_Driver();
		$postgre = new Platform_sql_test_Postgre_Driver();
		$pdo_pgsql = new Platform_sql_test_Pdo_Pgsql_Driver();

		foreach (array($mysql, $pdo_mysql) as $driver)
		{
			$this->assertSame('`jobs`.`id`', $driver->escape_identifiers('jobs.id'));
			$this->assertSame('`jobs`.`name` AS `label`', $driver->protect_identifiers('jobs.name AS label'));
		}

		foreach (array($postgre, $pdo_pgsql) as $driver)
		{
			$this->assertSame('"jobs"."id"', $driver->escape_identifiers('jobs.id'));
			$this->assertSame('"jobs"."name" AS "label"', $driver->protect_identifiers('jobs.name AS label'));
		}
	}

	// --------------------------------------------------------------------

	public function test_mysql_query_builder_sql_generation()
	{
		$db = new Platform_sql_test_Mysqli_Driver();

		$select = $db->select('id, name')
			->from('jobs')
			->where('status', 'active')
			->where('id >', 10)
			->order_by('id', 'DESC')
			->limit(5, 10)
			->get_compiled_select();

		$this->assertSame(
			"SELECT `id`, `name` FROM `jobs` WHERE `status` = 'active' AND `id` > 10 ORDER BY `id` DESC LIMIT 10, 5",
			$this->_compact_sql($select)
		);

		$random = $db->order_by('id', 'RANDOM')->get_compiled_select('jobs');
		$this->assertStringContains('ORDER BY RAND()', $random);

		$insert = $db->set('name', "O'Reilly")->get_compiled_insert('jobs');
		$this->assertSame("INSERT INTO `jobs` (`name`) VALUES ('O\\'Reilly')", $insert);

		$update = $db->set('name', 'Updated')
			->where('id', 1)
			->order_by('id', 'DESC')
			->limit(1)
			->get_compiled_update('jobs');
		$this->assertStringContains('UPDATE `jobs` SET `name` = \'Updated\'', $update);
		$this->assertStringContains('WHERE `id` = 1', $update);
		$this->assertStringContains('ORDER BY `id` DESC', $update);
		$this->assertStringContains('LIMIT 1', $update);

		$delete = $db->where('id', 1)->limit(1)->get_compiled_delete('jobs');
		$this->assertSame('DELETE FROM `jobs` WHERE `id` = 1 LIMIT 1', $this->_compact_sql($delete));

		$db->delete_hack = TRUE;
		$this->assertSame('DELETE FROM jobs WHERE 1=1', $db->prep_query_sql('DELETE FROM jobs'));
	}

	// --------------------------------------------------------------------

	public function test_postgre_query_builder_sql_generation()
	{
		$db = new Platform_sql_test_Postgre_Driver();

		$select = $db->select('id, name')
			->from('jobs')
			->where('status', 'active')
			->where('id >', 10)
			->order_by('id', 'DESC')
			->limit(5, 10)
			->get_compiled_select();

		$this->assertSame(
			"SELECT \"id\", \"name\" FROM \"jobs\" WHERE \"status\" = 'active' AND \"id\" > 10 ORDER BY \"id\" DESC LIMIT 5 OFFSET 10",
			$this->_compact_sql($select)
		);

		$random = $db->order_by('id', 'RANDOM')->get_compiled_select('jobs');
		$this->assertStringContains('ORDER BY RANDOM()', $random);

		$insert = $db->set('name', "O'Reilly")->get_compiled_insert('jobs');
		$this->assertSame('INSERT INTO "jobs" ("name") VALUES (\'O\'\'Reilly\')', $insert);

		$update = $db->set('name', 'Updated')
			->where('id', 1)
			->order_by('id', 'DESC')
			->limit(1)
			->get_compiled_update('jobs');
		$this->assertSame('UPDATE "jobs" SET "name" = \'Updated\' WHERE "id" = 1', $this->_compact_sql($update));

		$delete = $db->where('id', 1)->limit(1)->get_compiled_delete('jobs');
		$this->assertSame('DELETE FROM "jobs" WHERE "id" = 1', $this->_compact_sql($delete));

		$this->assertTrue($db->escape(TRUE) === 'TRUE');
		$this->assertTrue($db->escape(FALSE) === 'FALSE');
		$this->assertStringContains('LIMIT 5 OFFSET 10', $db->limit_sql('SELECT 1', 5, 10));

		$batch = $db->update_batch_sql('jobs', array(
			array(
				'id' => array('field' => 'id', 'value' => 1),
				'name' => array('field' => 'name', 'value' => "'One'")
			),
			array(
				'id' => array('field' => 'id', 'value' => 2),
				'name' => array('field' => 'name', 'value' => "'Two'")
			)
		), 'id');
		$this->assertStringContains('UPDATE jobs SET name = (CASE id', $batch);
		$this->assertStringContains('WHEN 1 THEN \'One\'', $batch);
		$this->assertStringContains('WHEN 2 THEN \'Two\'', $batch);
		$this->assertStringContains('WHERE id IN(1,2)', $batch);

		$postgre = new Platform_sql_test_Postgre_Driver();
		$pgsql = new Platform_sql_test_Pdo_Pgsql_Driver();
		$mixed = array(
			array(
				'id' => array('field' => 'id', 'value' => 1),
				'name' => array('field' => 'name', 'value' => "'One'")
			),
			array(
				'id' => array('field' => 'id', 'value' => 2)
			)
		);
		$index_only = array(
			array(
				'id' => array('field' => 'id', 'value' => 3)
			)
		);

		$sql = $this->ci_call_without_php_errors(function () use ($postgre, $pgsql, $mixed, $index_only)
		{
			$postgre->reset_query();
			$postgre_mixed = $postgre->update_batch_sql('jobs', $mixed, 'id');
			$postgre->reset_query();
			$postgre_empty = $postgre->update_batch_sql('jobs', $index_only, 'id');

			$pgsql->reset_query();
			$pgsql_mixed = $pgsql->update_batch_sql('jobs', $mixed, 'id');
			$pgsql->reset_query();
			$pgsql_empty = $pgsql->update_batch_sql('jobs', $index_only, 'id');

			return array($postgre_mixed, $postgre_empty, $pgsql_mixed, $pgsql_empty);
		});

		foreach (array($sql[0], $sql[2]) as $mixed_sql)
		{
			$this->assertStringContains('WHEN 1 THEN', $mixed_sql);
			$this->assertStringContains('WHERE id IN(1)', $mixed_sql);
			$this->assertFalse(strpos($mixed_sql, '2') !== FALSE);
		}
		$this->assertSame('', $sql[1]);
		$this->assertSame('', $sql[3]);
	}

	// --------------------------------------------------------------------

	public function test_pdo_mysql_and_pgsql_platform_details()
	{
		$mysql = new Platform_sql_test_Pdo_Mysql_Driver();
		$this->assertSame('mysql:host=db.example;port=3307;dbname=ci_test;charset=utf8', $mysql->dsn);
		$this->assertSame('`ci_test`', $mysql->escape_identifiers('ci_test'));
		$this->assertSame('TRUNCATE jobs', $mysql->truncate_sql('jobs'));
		$this->assertSame('SHOW TABLES FROM `ci_test`', $mysql->list_tables_sql());
		$mysql->dbprefix = 'pre_';
		$this->assertSame('SHOW TABLES FROM `ci_test` LIKE \'pre!_%\'', $mysql->list_tables_sql(TRUE));

		$pgsql = new Platform_sql_test_Pdo_Pgsql_Driver();
		$this->assertSame(
			'pgsql:host=db.example;port=5433;dbname=ci_test;user=user;password=pass',
			$pgsql->dsn
		);
		$this->assertSame('"ci_test"', $pgsql->escape_identifiers('ci_test'));
		$this->assertTrue($pgsql->escape(TRUE) === 'TRUE');
		$this->assertTrue($pgsql->escape(FALSE) === 'FALSE');
		$this->assertSame('SELECT 1 LIMIT 5 OFFSET 10', $pgsql->limit_sql('SELECT 1', 5, 10));
		$this->assertStringContains('"table_schema" = \'public\'', $pgsql->list_tables_sql());
		$this->assertStringContains('information_schema', $pgsql->list_tables_sql(TRUE));
	}

	// --------------------------------------------------------------------

	public function test_mysql_driver_metadata_and_from_table_sql()
	{
		$db = new Platform_sql_test_Mysqli_Driver();
		$db->database = 'ci_test';
		$db->dbprefix = 'pre_';

		$this->assertSame('SHOW TABLES FROM `ci_test`', $db->list_tables_sql());
		$this->assertSame(
			'SHOW TABLES FROM `ci_test` LIKE \'pre!_%\'',
			$db->list_tables_sql(TRUE)
		);
		$this->assertSame('SHOW COLUMNS FROM `pre_jobs`', $db->list_columns_sql('jobs'));
		$this->assertSame('`pre_jobs`', $db->escape_identifiers('pre_jobs'));
		$this->assertSame('`jobs`', $db->protect_identifiers('jobs'));
		$this->assertSame('`pre_jobs`', $db->protect_identifiers('jobs', TRUE));

		$db->set_qb_state(array('jobs', 'users'), array());
		$this->assertSame('jobs, users', $db->from_tables_sql());
		$db->set_qb_state(array('jobs', 'users'), array('users' => array('users.id = jobs.id', 'INNER')));
		$this->assertSame('(jobs, users)', $db->from_tables_sql());

		$pdo = new Platform_sql_test_Pdo_Mysql_Driver();
		$pdo->database = 'ci_test';
		$pdo->dbprefix = 'pre_';
		$pdo->set_qb_state(array('jobs', 'users'), array());
		$this->assertSame('jobs, users', $pdo->from_tables_sql());
		$pdo->set_qb_state(array('jobs', 'users'), array('users' => array('users.id = jobs.id', 'INNER')));
		$this->assertSame('(jobs, users)', $pdo->from_tables_sql());
	}

	// --------------------------------------------------------------------

	public function test_postgre_driver_metadata_sql()
	{
		$db = new Platform_sql_test_Postgre_Driver();
		$db->dbprefix = 'pre_';

		$this->assertSame(
			'SELECT "table_name" FROM "information_schema"."tables" WHERE "table_schema" = \'public\'',
			$db->list_tables_sql()
		);
		$prefixed = $db->list_tables_sql(TRUE);
		$this->assertStringContains('"table_name" LIKE \'pre!_%\'', $prefixed);
		$this->assertStringContains('ESCAPE \'!\'', $prefixed);

		$columns = $db->list_columns_sql('Users');
		$this->assertStringContains('FROM "information_schema"."columns"', $columns);
		$this->assertStringContains('"table_schema" = \'public\'', $columns);
		$this->assertStringContains('LOWER("table_name") = \'users\'', $columns);
	}

	// --------------------------------------------------------------------

	public function test_postgre_order_by_null_arguments_without_deprecation()
	{
		$errors = array();
		set_error_handler(function ($severity, $message) use (&$errors)
		{
			$errors[] = $severity.': '.$message;
			return TRUE;
		});

		try
		{
			foreach (array(new Platform_sql_test_Postgre_Driver(), new Platform_sql_test_Pdo_Pgsql_Driver()) as $db)
			{
				$random_sql = $db->order_by(NULL, 'RANDOM')->get_compiled_select('jobs');
				$direction_sql = $db->order_by('id', NULL)->get_compiled_select('jobs');
				$empty_sql = $db->order_by(NULL, NULL)->get_compiled_select('jobs');

				$this->assertStringContains('ORDER BY', $random_sql);
				$this->assertStringContains('ORDER BY', $direction_sql);
				$this->assertFalse(strpos($empty_sql, 'ORDER BY') !== FALSE);
			}
		}
		catch (Exception $e)
		{
			restore_error_handler();
			throw $e;
		}

		restore_error_handler();

		$this->assertSame(array(), $errors);
	}

	// --------------------------------------------------------------------

	public function test_mysql_forge_create_database_and_alter_sql()
	{
		$fake = new Platform_sql_test_Fake_Db();
		$fake->escape_char = '`';
		$forge = new Platform_sql_test_Mysqli_Forge($fake);

		$forge->add_field(array(
			'id' => array('type' => 'INT', 'constraint' => 11, 'auto_increment' => TRUE),
			'name' => array('type' => 'VARCHAR', 'constraint' => 50, 'null' => FALSE),
			'status' => array('type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active')
		));
		$forge->add_key('id', TRUE);
		$forge->add_key('name');

		$create = $forge->create_table_sql('jobs', TRUE, array('ENGINE' => 'InnoDB'));
		$this->assertStringContains('CREATE TABLE IF NOT EXISTS `jobs`', $create);
		$this->assertStringContains('`id` INT(11) NOT NULL AUTO_INCREMENT', $create);
		$this->assertStringContains("`name` VARCHAR(50) NOT NULL", $create);
		$this->assertStringContains("`status` VARCHAR(20) NOT NULL DEFAULT 'active'", $create);
		$this->assertStringContains('CONSTRAINT `pk_jobs` PRIMARY KEY(`id`)', $create);
		$this->assertStringContains('KEY `name` (`name`)', $create);
		$this->assertStringContains('ENGINE = InnoDB', $create);
		$this->assertStringContains('DEFAULT CHARACTER SET = utf8', $create);
		$this->assertStringContains('COLLATE = utf8_general_ci', $create);

		$alter_forge = new Platform_sql_test_Mysqli_Forge($fake);
		$alter_forge->add_field(array('note' => array('type' => 'VARCHAR', 'constraint' => 20)));
		$alter = $alter_forge->alter_table_sql('ADD', 'jobs', $alter_forge->process_fields(TRUE));
		$this->assertTrue(is_array($alter));
		$this->assertStringContains('ALTER TABLE `jobs`', $alter[0]);
		$this->assertStringContains('ADD `note` VARCHAR(20)', $alter[0]);

		$pdo_fake = new Platform_sql_test_Fake_Db();
		$pdo_mysql = new Platform_sql_test_Pdo_Mysql_Forge($pdo_fake);
		$pdo_mysql->add_field(array(
			'id' => array('type' => 'INT', 'constraint' => 11, 'auto_increment' => TRUE),
			'name' => array('type' => 'VARCHAR', 'constraint' => 50)
		));
		$pdo_mysql->add_key('id', TRUE);
		$pdo_mysql->add_key('name');
		$pdo_sql = $pdo_mysql->create_table_sql('jobs', TRUE, array('ENGINE' => 'InnoDB'));
		$this->assertStringContains('CREATE TABLE IF NOT EXISTS "jobs"', $pdo_sql);
		$this->assertStringContains('PRIMARY KEY("id")', $pdo_sql);
		$this->assertStringContains('KEY "name" ("name")', $pdo_sql);
	}

	// --------------------------------------------------------------------

	public function test_postgre_forge_create_and_alter_sql()
	{
		$fake = new Platform_sql_test_Fake_Db();
		$forge = new Platform_sql_test_Postgre_Forge($fake);

		$forge->add_field(array(
			'id' => array('type' => 'INT', 'constraint' => 11, 'auto_increment' => TRUE),
			'name' => array('type' => 'VARCHAR', 'constraint' => 50, 'null' => FALSE),
			'notes' => array('type' => 'TEXT', 'null' => TRUE)
		));
		$forge->add_key('id', TRUE);
		$forge->add_key('name');

		$create = $forge->create_table_sql('jobs', TRUE, array());
		$this->assertStringContains('CREATE TABLE IF NOT EXISTS "jobs"', $create);
		$this->assertStringContains('"name" VARCHAR(50) NOT NULL', $create);
		$this->assertFalse(strpos($create, 'KEY "name"'));
		$this->assertStringContains('CONSTRAINT "pk_jobs" PRIMARY KEY("id")', $create);

		$indexes = $forge->process_indexes('jobs');
		$this->assertTrue(is_array($indexes));
		$this->assertSame(
			'CREATE INDEX "jobs_name" ON "jobs" ("name");',
			$indexes[0]
		);

		$alter_forge = new Platform_sql_test_Postgre_Forge($fake);
		$alter_forge->add_field(array(
			'name' => array('type' => 'VARCHAR', 'constraint' => 100, 'null' => TRUE, 'default' => 'fallback', 'name' => 'full_name'),
			'notes' => array('type' => 'TEXT', 'null' => FALSE, 'comment' => 'a note')
		));
		$alter = $alter_forge->alter_table_sql('CHANGE', 'jobs', $alter_forge->process_fields());
		$this->assertTrue(is_array($alter));
		$alter_sql = $this->_compact_sql(implode("\n", $alter));
		$this->assertStringContains('ALTER TABLE "jobs" ALTER COLUMN "name" TYPE VARCHAR(100)', $alter_sql);
		$this->assertStringContains('ALTER TABLE "jobs" ALTER COLUMN "name" SET DEFAULT \'fallback\'', $alter_sql);
		$this->assertStringContains('ALTER TABLE "jobs" ALTER COLUMN "name" DROP NOT NULL', $alter_sql);
		$this->assertStringContains('ALTER TABLE "jobs" RENAME COLUMN "name" TO "full_name"', $alter_sql);
		$this->assertStringContains('ALTER TABLE "jobs" ALTER COLUMN "notes" TYPE TEXT', $alter_sql);
		$this->assertStringContains('ALTER TABLE "jobs" ALTER COLUMN "notes" SET NOT NULL', $alter_sql);
		$this->assertStringContains('COMMENT ON COLUMN "jobs"."notes" IS \'a note\'', $alter_sql);

		$add_forge = new Platform_sql_test_Postgre_Forge($fake);
		$add_forge->add_field(array(
			'note' => array('type' => 'VARCHAR', 'constraint' => 20)
		));
		$this->assertSame(
			array('ALTER TABLE "jobs" ADD "note" VARCHAR(20)'),
			$add_forge->alter_table_sql('ADD', 'jobs', $add_forge->process_fields())
		);

		$pdo_fake = new Platform_sql_test_Fake_Db();
		$pdo = new Platform_sql_test_Pdo_Pgsql_Forge($pdo_fake);
		$pdo->add_field(array('id' => array('type' => 'INT', 'constraint' => 11, 'auto_increment' => TRUE)));
		$pdo_sql = $pdo->create_table_sql('jobs', TRUE, array());
		$this->assertStringContains('CREATE TABLE IF NOT EXISTS "jobs"', $pdo_sql);
		$this->assertStringContains('"id" SERIAL', $pdo_sql);
	}

	// --------------------------------------------------------------------

	public function test_mysql_and_postgre_utility_sql()
	{
		$fake = new Platform_sql_test_Fake_Db();
		$fake->escape_char = '`';
		$result = array(array('Table' => 'ci_test.jobs', 'Op' => 'optimize', 'Msg_type' => 'status', 'Msg_text' => 'OK'));
		$fake->query_result = new Platform_sql_test_Result($result);
		$mysql = new CI_DB_mysqli_utility($fake);

		$this->assertTrue(is_array($mysql->optimize_table('jobs')));
		$this->assertSame('OPTIMIZE TABLE `jobs`', $fake->queries[count($fake->queries) - 1]);
		$this->assertTrue(is_array($mysql->repair_table('jobs')));
		$this->assertSame('REPAIR TABLE `jobs`', $fake->queries[count($fake->queries) - 1]);

		$fake->query_result = new Platform_sql_test_Result(array(array('Database' => 'ci_test')));
		$fake->data_cache = array();
		$this->assertSame(array('ci_test'), $mysql->list_databases());
		$this->assertSame('SHOW DATABASES', $fake->queries[count($fake->queries) - 1]);

		$fake = new Platform_sql_test_Fake_Db();
		$pgsql = new CI_DB_postgre_utility($fake);
		$fake->query_result = new Platform_sql_test_Result(array(array('datname' => 'ci_test')));
		$this->assertSame(array('ci_test'), $pgsql->list_databases());
		$this->assertSame('SELECT datname FROM pg_database', $fake->queries[0]);

		$fake->query_result = new Platform_sql_test_Result(array(array('Table' => 'jobs', 'Op' => 'reindex', 'Msg_type' => 'status', 'Msg_text' => 'OK')));
		$this->assertTrue(is_array($pgsql->optimize_table('jobs')));
		$this->assertSame('REINDEX TABLE "jobs"', $fake->queries[1]);
		$this->assertFalse($pgsql->repair_table('jobs'));
	}

	// --------------------------------------------------------------------

	public function test_mysql_and_mysqli_forge_attribute_column_and_alter_edge_paths()
	{
		foreach (array('Platform_sql_test_Mysql_Forge', 'Platform_sql_test_Mysqli_Forge') as $class)
		{
			$fake = new Platform_sql_test_Fake_Db();
			$fake->escape_char = '`';
			$forge = new $class($fake);

			$this->assertSame(
				' ENGINE = InnoDB DEFAULT CHARACTER SET = utf8 COLLATE = utf8_general_ci',
				$forge->create_table_attr(array('ENGINE' => 'InnoDB', 0 => 'ignored')),
				$class
			);
			$this->assertSame(
				' CHARACTER SET = utf8mb4 COLLATE = utf8mb4_bin',
				$forge->create_table_attr(array(
					'CHARACTER SET' => 'utf8mb4',
					'COLLATE' => 'utf8mb4_bin'
				)),
				$class
			);

			$fake->char_set = '';
			$fake->dbcollat = '';
			$this->assertSame('', $forge->create_table_attr(array()), $class);

			$fake->char_set = 'utf8';
			$fake->dbcollat = 'utf8_general_ci';
			$forge->add_field(array(
				'note' => array(
					'type' => 'VARCHAR',
					'constraint' => 20,
					'comment' => 'hello',
					'after' => 'id'
				),
				'fresh' => array('type' => 'INT', 'first' => TRUE),
				'renamed' => array('name' => 'new_name', 'type' => 'INT')
			));

			$fields = $forge->process_fields();
			$this->assertSame("`note` VARCHAR(20) COMMENT 'hello' AFTER `id`", $forge->process_column($fields[0]), $class);
			$this->assertSame('`fresh` INT FIRST', $forge->process_column($fields[1]), $class);
			$this->assertSame('`renamed` `new_name` INT', $forge->process_column($fields[2]), $class);

			$this->assertSame(
				array("ALTER TABLE `items`\n\tADD `note` VARCHAR(20) COMMENT 'hello' AFTER `id`"),
				$forge->alter_table_sql('ADD', 'items', array($fields[0])),
				$class
			);
			$this->assertSame(
				array("ALTER TABLE `items`\n\tCHANGE `renamed` `new_name` INT"),
				$forge->alter_table_sql('MODIFY', 'items', array($fields[2])),
				$class
			);
			$this->assertSame(
				array("ALTER TABLE `items`\n\tMODIFY `fresh` INT FIRST"),
				$forge->alter_table_sql('MODIFY', 'items', array($fields[1])),
				$class
			);
			$this->assertSame(
				array("ALTER TABLE `items`\n\tADD legacy TEXT"),
				$forge->alter_table_sql('ADD', 'items', array(array('_literal' => 'legacy TEXT'))),
				$class
			);
			$this->assertSame(
				array("ALTER TABLE `items`\n\tMODIFY legacy TEXT"),
				$forge->alter_table_sql('MODIFY', 'items', array(array('_literal' => 'legacy TEXT'))),
				$class
			);
			$this->assertSame(
				'ALTER TABLE `items` DROP COLUMN `note`',
				$forge->alter_table_sql('DROP', 'items', 'note'),
				$class
			);

			$forge = new $class($fake);
			$forge->add_field(array(
				'id' => array('type' => 'INT'),
				'name' => array('type' => 'VARCHAR', 'constraint' => 20),
				'email' => array('type' => 'VARCHAR', 'constraint' => 50)
			));
			$forge->add_key(array('name', 'email'));
			$forge->add_key('missing');
			$forge->add_key(array('name', 'missing'));

			$this->assertSame(
				",\n\tKEY `name_email` (`name`, `email`),\n\tKEY `name` (`name`)",
				$forge->process_indexes('items'),
				$class
			);
			$this->assertSame(array(), $forge->keys, $class);
		}
	}

	// --------------------------------------------------------------------

	public function test_postgre_forge_literal_and_legacy_version_alter_paths()
	{
		$fake = new Platform_sql_test_Fake_Db();
		$forge = new Platform_sql_test_Postgre_Forge($fake);

		$this->assertFalse($forge->alter_table_sql('CHANGE', 'items', array(
			array('_literal' => 'legacy TEXT')
		)));

		$fake = new Platform_sql_test_Fake_Db();
		$fake->version = '7.4';
		$legacy = new Platform_sql_test_Postgre_Forge($fake);
		$legacy->add_field(array(
			'name' => array('type' => 'VARCHAR', 'constraint' => 80, 'null' => TRUE)
		));
		$sqls = $legacy->alter_table_sql('CHANGE', 'jobs', $legacy->process_fields());
		$this->assertSame(
			array('ALTER TABLE "jobs" ALTER COLUMN "name" DROP NOT NULL'),
			$sqls
		);
	}

	// --------------------------------------------------------------------

	public function test_postgre_forge_type_mappings_and_auto_increment_types()
	{
		$fake = new Platform_sql_test_Fake_Db();
		$forge = new Platform_sql_test_Postgre_Forge($fake);
		$forge->add_field(array(
			'a' => array('type' => 'TINYINT', 'constraint' => 4),
			'b' => array('type' => 'MEDIUMINT', 'constraint' => 9),
			'c' => array('type' => 'INTEGER', 'constraint' => 11),
			'd' => array('type' => 'NUMERIC', 'auto_increment' => TRUE, 'null' => FALSE),
			'e' => array('type' => 'INT', 'auto_increment' => TRUE, 'null' => FALSE)
		));

		$fields = $forge->process_fields(TRUE);
		$this->assertSame('"a" SMALLINT NOT NULL', $forge->process_column($fields[0]));
		$this->assertSame('"b" INTEGER NOT NULL', $forge->process_column($fields[1]));
		$this->assertSame('"c" INTEGER NOT NULL', $forge->process_column($fields[2]));
		$this->assertSame('"d" BIGSERIAL NOT NULL', $forge->process_column($fields[3]));
		$this->assertSame('"e" SERIAL NOT NULL', $forge->process_column($fields[4]));
	}

	// --------------------------------------------------------------------

	public function test_oci8_forge_alter_columns_and_unsupported_database_operations()
	{
		$fake = new Platform_sql_test_Fake_Db();
		$fake->escape_char = '"';
		$fake->version = '12.1.0';
		$fake->query_result = TRUE;
		$forge = new Platform_sql_test_Oci8_Forge($fake);

		$this->assertTrue($forge->add_column('items', array(
			'note' => array('type' => 'VARCHAR2', 'constraint' => 50, 'null' => FALSE)
		)));
		$this->assertSame(
			array("ALTER TABLE \"items\" ADD \n\t\n\t\"note\" VARCHAR2(50) NOT NULL"),
			$fake->queries
		);

		$fake->queries = array();
		$this->assertTrue($forge->add_column('items', array(
			'title' => array('type' => 'VARCHAR2', 'constraint' => 20),
			'qty' => array('type' => 'NUMBER', 'constraint' => 5)
		)));
		$this->assertSame(
			array("ALTER TABLE \"items\" ADD (\n\t\n\t\"title\" VARCHAR2(20),\n\t\n\t\"qty\" NUMBER(5))"),
			$fake->queries
		);

		$fake->queries = array();
		$this->assertTrue($forge->modify_column('items', array(
			'title' => array(
				'name' => 'label',
				'type' => 'VARCHAR2',
				'constraint' => 80,
				'default' => 'untitled',
				'null' => FALSE,
				'comment' => 'hello'
			)
		)));
		$this->assertCount(3, $fake->queries);
		$this->assertSame(
			"ALTER TABLE \"items\" MODIFY \n\t\n\t\"title\" VARCHAR2(80) DEFAULT 'untitled' NOT NULL",
			$fake->queries[0]
		);
		$this->assertSame('COMMENT ON COLUMN "items"."title" IS \'hello\'', $fake->queries[1]);
		$this->assertSame('ALTER TABLE "items" RENAME COLUMN "title" TO "label"', $fake->queries[2]);

		$fake->queries = array();
		$this->assertTrue($forge->modify_column('items', array(
			'first' => array('type' => 'VARCHAR2', 'constraint' => 10),
			'second' => array('type' => 'NUMBER', 'constraint' => 5)
		)));
		$this->assertSame(
			array("ALTER TABLE \"items\" MODIFY (\n\t\n\t\"first\" VARCHAR2(10),\n\t\n\t\"second\" NUMBER(5))"),
			$fake->queries
		);

		$this->assertSame(
			array("ALTER TABLE \"items\" ADD \n\tlegacy TEXT"),
			$forge->alter_table_sql('ADD', 'items', array(array('_literal' => 'legacy TEXT')))
		);
		$this->assertSame(
			array("ALTER TABLE \"items\" MODIFY \n\tlegacy TEXT"),
			$forge->alter_table_sql('MODIFY', 'items', array(array('_literal' => 'legacy TEXT')))
		);

		$fake->queries = array();
		$this->assertTrue($forge->drop_column('items', 'old_column'));
		$this->assertSame(
			array('ALTER TABLE "items" DROP COLUMN "old_column"'),
			$fake->queries
		);

		$forge->add_field(array(
			'a' => array('type' => 'TINYINT'),
			'b' => array('type' => 'MEDIUMINT'),
			'c' => array('type' => 'INT'),
			'd' => array('type' => 'BIGINT'),
			'e' => array('type' => 'VARCHAR2', 'constraint' => 20),
			'id' => array('type' => 'INT', 'auto_increment' => TRUE, 'null' => FALSE)
		));
		$fields = $forge->process_fields(TRUE);
		$this->assertSame('"a" NUMBER NOT NULL', $forge->process_column($fields[0]));
		$this->assertSame('"b" NUMBER NOT NULL', $forge->process_column($fields[1]));
		$this->assertSame('"c" NUMBER NOT NULL', $forge->process_column($fields[2]));
		$this->assertSame('"d" NUMBER NOT NULL', $forge->process_column($fields[3]));
		$this->assertSame('"e" VARCHAR2(20) NOT NULL', $forge->process_column($fields[4]));
		$this->assertSame('"id" NUMBER GENERATED ALWAYS AS IDENTITY NOT NULL', $forge->process_column($fields[5]));

		$fake->queries = array();
		$this->assertFalse($forge->create_database('sample'));
		$this->assertFalse($forge->drop_database('sample'));
		$this->assertSame(array(), $fake->queries);

		$fake->db_debug = TRUE;
		$this->assertSame('display_error:db_unsupported_feature', $forge->create_database('sample'));
		$this->assertSame('display_error:db_unsupported_feature', $forge->drop_database('sample'));
	}

}
