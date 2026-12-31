<?php

class DB_driver_test_Stringable {

	public function __toString()
	{
		return 'stringable';
	}
}

if ( ! function_exists('db_driver_test_call'))
{
	function db_driver_test_call()
	{
		return implode('|', func_get_args());
	}
}

class DB_driver_test_Loader {

	public $helpers = array();

	public function helper($name)
	{
		$this->helpers[] = $name;
		require_once SYSTEM_PATH.'helpers/'.$name.'_helper.php';
	}
}

class DB_driver_test_URI {

	public $segments = array();

	public function segment($n)
	{
		return isset($this->segments[$n]) ? $this->segments[$n] : FALSE;
	}
}

class DB_driver_test_Fake_Result {

	public $rows = array();
	public $fields = array();
	public $row_object = NULL;
	public $num_rows_value = NULL;

	public function __construct($driver)
	{
		$this->rows = $driver->test_rows;
		$this->fields = $driver->test_fields;
		$this->row_object = $driver->test_row_object;
		$this->num_rows_value = $driver->test_num_rows;
	}

	public function result_array()
	{
		return $this->rows;
	}

	public function num_rows()
	{
		return $this->num_rows_value === NULL ? count($this->rows) : $this->num_rows_value;
	}

	public function row()
	{
		return $this->row_object;
	}

	public function field_data()
	{
		return $this->fields;
	}
}

class DB_driver_test_Base_Driver extends CI_DB_driver {

	public $connect_sequence = array();
	public $connect_default = TRUE;
	public $connect_calls = array();
	public $display_errors = array();
	public $execute_result = TRUE;
	public $executed = array();
	public $trans_begin_result = TRUE;
	public $trans_commit_result = TRUE;
	public $trans_rollback_result = TRUE;
	public $version_sql = 'SELECT VERSION() AS ver';
	public $list_tables_sql = 'SHOW TABLES';
	public $list_columns_sql = 'SHOW COLUMNS FROM table';
	public $field_data_sql = 'DESCRIBE table';
	public $charset_result = TRUE;
	public $test_rows = array();
	public $test_fields = array();
	public $test_row_object = NULL;
	public $test_num_rows = NULL;
	public $result_class = 'DB_driver_test_Fake_Result';
	public $qb_aliased_tables = array();

	public function __construct($params = array())
	{
		parent::__construct($params);
	}

	public function db_connect($persistent = FALSE)
	{
		$this->connect_calls[] = $persistent;
		if (count($this->connect_sequence) > 0)
		{
			return array_shift($this->connect_sequence);
		}

		return $this->connect_default;
	}

	protected function _db_set_charset($charset)
	{
		return $this->charset_result;
	}

	protected function _execute($sql)
	{
		$this->executed[] = $sql;
		return $this->execute_result;
	}

	protected function _trans_begin()
	{
		return $this->trans_begin_result;
	}

	protected function _trans_commit()
	{
		return $this->trans_commit_result;
	}

	protected function _trans_rollback()
	{
		return $this->trans_rollback_result;
	}

	protected function _version()
	{
		return $this->version_sql;
	}

	protected function _list_tables($prefix_limit = FALSE)
	{
		return $this->list_tables_sql;
	}

	protected function _list_columns($table = '')
	{
		return $this->list_columns_sql;
	}

	protected function _field_data($table)
	{
		return $this->field_data_sql;
	}

	public function load_rdriver()
	{
		if ($this->result_class !== NULL)
		{
			return $this->result_class;
		}

		return parent::load_rdriver();
	}

	public function display_error($error = '', $swap = '', $native = FALSE)
	{
		$this->display_errors[] = array($error, $swap, $native);
		return is_array($error) ? 'display_error:array' : 'display_error:'.$error;
	}

	public function set_escape_char($char)
	{
		$this->_escape_char = $char;
	}
}

class DB_driver_test_Backslash_Driver extends DB_driver_test_Base_Driver {

	public function __construct($params = array())
	{
		parent::__construct($params);
		$this->conn_id = TRUE;
	}

	protected function _escape_str($str)
	{
		return str_replace(
			array('\\', "'", "\0", "\n", "\r"),
			array('\\\\', "\\'", '\\0', '\\n', '\\r'),
			(string) $str
		);
	}
}

class DB_driver_test_Plain_Driver extends CI_DB_driver {

	public function default_version_sql()
	{
		return $this->_version();
	}
}

class DB_driver_test_Null_Escape_Driver extends CI_DB_driver {

	public function __construct($params = array())
	{
		parent::__construct($params);
	}

	protected function _escape_str($str)
	{
		return NULL;
	}
}

class DB_driver_test_Operator_Driver extends CI_DB_driver {

	public function __construct($like_escape_str = " ESCAPE '%s' ", $like_escape_chr = '!')
	{
		parent::__construct(array());
		$this->_like_escape_str = $like_escape_str;
		$this->_like_escape_chr = $like_escape_chr;
	}

	public function get_operator($str)
	{
		return $this->_get_operator($str);
	}
}

class DB_driver_test extends CI_TestCase {

	protected $_cache_dirs = array();

	public function set_up()
	{
		$this->helper('file');
		$this->ci_instance_var('load', new DB_driver_test_Loader());
		$this->ci_instance_var('uri', new DB_driver_test_URI());
	}

	protected function _get_db()
	{
		$db = Mock_Database_Schema_Skeleton::init(DB_DRIVER);

		Mock_Database_Schema_Skeleton::create_tables();
		Mock_Database_Schema_Skeleton::create_data();

		return $db;
	}

	// --------------------------------------------------------------------

	public function tear_down()
	{
		if (Mock_Database_Schema_Skeleton::$db)
		{
			Mock_Database_Schema_Skeleton::$db->close();
		}
		Mock_Database_Schema_Skeleton::$db = NULL;
		Mock_Database_Schema_Skeleton::$forge = NULL;
		Mock_Database_Schema_Skeleton::$driver = NULL;

		foreach ($this->_cache_dirs as $dir)
		{
			if (is_dir($dir))
			{
				delete_files($dir, TRUE, FALSE);
				@rmdir($dir);
			}
		}
		$this->_cache_dirs = array();
		$this->ci_instance()->load = NULL;
		$this->ci_instance()->uri = NULL;
	}

	// --------------------------------------------------------------------

	protected function _cache_dir()
	{
		$dir = rtrim(sys_get_temp_dir(), '/\\').DIRECTORY_SEPARATOR.'ci_db_driver_cache_'.uniqid('', TRUE);
		if ( ! mkdir($dir, 0777, TRUE))
		{
			throw new RuntimeException('Unable to create temporary DB cache directory.');
		}

		$real = realpath($dir);
		$this->_cache_dirs[] = $real;
		return rtrim($real, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
	}

	// --------------------------------------------------------------------

	public function test_initialize()
	{
		$config = Mock_Database_DB::config(DB_DRIVER);
		sscanf(DB_DRIVER, '%[^/]/', $driver_name);
		$driver = $this->{$driver_name}($config[DB_DRIVER]);

		$this->assertTrue($driver->initialize());
	}

	protected function _load_postgre_driver()
	{
		if ( ! class_exists('CI_DB', FALSE))
		{
			class_exists('Mock_Database_DB_Driver');
		}

		require_once SYSTEM_PATH.'database/drivers/postgre/postgre_driver.php';
	}

	// --------------------------------------------------------------------

	protected function _load_oci8_driver()
	{
		if ( ! class_exists('CI_DB', FALSE))
		{
			class_exists('Mock_Database_DB_Driver');
		}

		if ( ! defined('OCI_COMMIT_ON_SUCCESS'))
		{
			define('OCI_COMMIT_ON_SUCCESS', 32);
		}

		require_once SYSTEM_PATH.'database/drivers/oci8/oci8_driver.php';
	}

	// --------------------------------------------------------------------

	public function test_oci8_numeric_port_no_deprecation()
	{
		$this->_load_oci8_driver();
		$config = array(
			'hostname' => 'localhost',
			'port' => 1521,
			'dsn' => '',
			'database' => 'ORCL',
			'username' => 'user',
			'password' => 'pass',
			'dbdriver' => 'oci8'
		);

		$errors = array();
		set_error_handler(function ($severity, $message, $file, $line) use (&$errors)
		{
			$errors[] = array($severity, $message, $file, $line);
			return TRUE;
		});

		try
		{
			$driver = new CI_DB_oci8_driver($config);
		}
		catch (Exception $e)
		{
			restore_error_handler();
			throw $e;
		}

		restore_error_handler();

		$this->assertSame(array(), $errors);
		$this->assertSame('localhost:1521/ORCL', $driver->dsn);
	}

	// --------------------------------------------------------------------

	public function test_postgre_build_dsn_numeric_port_no_deprecation()
	{
		$this->_load_postgre_driver();
		$config = Mock_Database_DB::config('pgsql');
		$config['pgsql']['port'] = 5432;

		$driver = new CI_DB_postgre_driver($config['pgsql']);
		$method = new ReflectionMethod($driver, '_build_dsn');
		if (PHP_VERSION_ID < 80100) { $method->setAccessible(TRUE); }

		$errors = array();
		set_error_handler(function ($severity, $message, $file, $line) use (&$errors)
		{
			$errors[] = array($severity, $message, $file, $line);
			return TRUE;
		});

		try
		{
			$method->invoke($driver);
		}
		catch (Exception $e)
		{
			restore_error_handler();
			throw $e;
		}

		restore_error_handler();

		$this->assertSame(array(), $errors);
		$this->assertStringContains('port=5432', $driver->dsn);
		$this->assertStringContains('host=localhost', $driver->dsn);
	}

	// --------------------------------------------------------------------

	public function test_postgre_build_dsn_string_port()
	{
		$this->_load_postgre_driver();
		$config = Mock_Database_DB::config('pgsql');
		$config['pgsql']['port'] = '5432';

		$driver = new CI_DB_postgre_driver($config['pgsql']);
		$method = new ReflectionMethod($driver, '_build_dsn');
		if (PHP_VERSION_ID < 80100) { $method->setAccessible(TRUE); }
		$method->invoke($driver);

		$this->assertStringContains('port=5432', $driver->dsn);
	}

	// --------------------------------------------------------------------

	public function test_escape_value_types()
	{
		$db = $this->_get_db();

		$escaped_true = $db->escape(TRUE);
		$escaped_false = $db->escape(FALSE);

		$this->assertSame('NULL', $db->escape(NULL));
		$this->assertTrue($escaped_false === 0 OR $escaped_false === 'FALSE');
		$this->assertTrue($escaped_true === 1 OR $escaped_true === 'TRUE');
		$this->assertSame(42, $db->escape(42));
		$this->assertSame(4.5, $db->escape(4.5));
		$this->assertSame("'Developer'", $db->escape('Developer'));
		$this->assertSame("'stringable'", $db->escape(new DB_driver_test_Stringable()));

		$this->assertSame(
			array("'Developer'", 'NULL', $escaped_true, $escaped_false),
			$db->escape(array('Developer', NULL, TRUE, FALSE))
		);
	}

	// --------------------------------------------------------------------

	public function test_insert_and_update_string()
	{
		$db = $this->_get_db();

		$insert = $db->insert_string('job', array(
			'id' => 90,
			'name' => 'DB Driver',
			'description' => 'insert_string test'
		));
		$this->assertStringContains('INSERT INTO', $insert);
		$this->assertTrue($db->query($insert));

		$row = $db->where('id', 90)->get('job')->row();
		$this->assertNotNull($row);
		$this->assertSame('DB Driver', $row->name);

		$update = $db->update_string('job', array('name' => 'DB Driver Updated'), array('id' => 90));
		$this->assertStringContains('UPDATE', $update);
		$this->assertTrue($db->query($update));

		$row = $db->where('id', 90)->get('job')->row();
		$this->assertSame('DB Driver Updated', $row->name);

		$this->assertFalse($db->update_string('job', array('name' => 'Ignored'), ''));

		$invalid = $this->ci_call_without_php_errors(function () use ($db)
		{
			return array(
				'insert_empty' => $db->insert_string('job', array()),
				'insert_scalar' => $db->insert_string('job', 'not-an-array'),
				'insert_null' => $db->insert_string('job', NULL),
				'update_empty_data' => $db->update_string('job', array(), array('id' => 90)),
				'update_scalar_data' => $db->update_string('job', 'not-an-array', array('id' => 90)),
				'update_null_data' => $db->update_string('job', NULL, array('id' => 90))
			);
		});

		$this->assertSame(
			array(
				'insert_empty' => FALSE,
				'insert_scalar' => FALSE,
				'insert_null' => FALSE,
				'update_empty_data' => FALSE,
				'update_scalar_data' => FALSE,
				'update_null_data' => FALSE
			),
			$invalid
		);
	}

	// --------------------------------------------------------------------

	public function test_table_and_field_metadata()
	{
		$db = $this->_get_db();

		$this->assertTrue(in_array('job', $db->list_tables(), TRUE));
		$this->assertTrue($db->table_exists('job'));
		$this->assertFalse($db->table_exists('missing_table'));
		$this->assertSame(array('id', 'name', 'description'), $db->list_fields('job'));
		$this->assertSame('id', $db->primary('job'));
		$this->assertTrue($db->field_exists('name', 'job'));
		$this->assertFalse($db->field_exists('missing_field', 'job'));

		$fields = $db->field_data('job');
		$this->assertCount(3, $fields);
		$this->assertSame('id', $fields[0]->name);
		$this->assertSame('name', $fields[1]->name);
		$this->assertSame('description', $fields[2]->name);
	}

	// --------------------------------------------------------------------

	public function test_protect_identifiers_prefix_and_swap_prefix()
	{
		$driver = clone $this->_get_db();
		$driver->set_dbprefix('ci_');
		$driver->swap_pre = 'old_';

		$prefixed = $driver->escape_identifiers('ci_users.id');
		$this->assertSame($prefixed, $driver->protect_identifiers('users.id'));
		$this->assertSame($prefixed, $driver->protect_identifiers('ci_users.id'));
		$this->assertSame($prefixed, $driver->protect_identifiers('old_users.id'));
		$this->assertSame($driver->escape_identifiers('ci_name'), $driver->protect_identifiers('name', TRUE));

		$aliased = $driver->escape_identifiers('ci_users.name')
			.' AS '.$driver->escape_identifiers('username');
		$this->assertSame($aliased, $driver->protect_identifiers('users.name AS username'));
	}

	// --------------------------------------------------------------------

	public function test_transactions_commit_and_rollback()
	{
		$db = $this->_get_db();

		$this->assertTrue($db->trans_begin());
		$this->assertTrue($db->trans_active());
		$this->assertTrue($db->insert('job', array('id' => 90, 'name' => 'Rollback', 'description' => 'test')));
		$this->assertTrue($db->trans_rollback());
		$this->assertFalse($db->trans_active());
		$this->assertNull($db->where('id', 90)->get('job')->row());

		$this->assertTrue($db->trans_begin());
		$this->assertTrue($db->insert('job', array('id' => 91, 'name' => 'Commit', 'description' => 'test')));
		$this->assertTrue($db->trans_commit());
		$row = $db->where('id', 91)->get('job')->row();
		$this->assertNotNull($row);
		$this->assertSame('Commit', $row->name);

		$this->assertTrue($db->trans_start(TRUE));
		$this->assertTrue($db->insert('job', array('id' => 92, 'name' => 'Test mode', 'description' => 'test')));
		$this->assertFalse($db->trans_complete());
		$this->assertFalse($db->trans_active());
		$this->assertNull($db->where('id', 92)->get('job')->row());
	}

	// --------------------------------------------------------------------

	public function test_compile_binds_and_write_type()
	{
		$db = $this->_get_db();

		$this->assertSame(
			"SELECT * FROM job WHERE id = 1 AND name = 'Developer'",
			$db->compile_binds('SELECT * FROM job WHERE id = ? AND name = ?', array(1, 'Developer'))
		);
		$this->assertSame(
			"SELECT '?' AS marker, id FROM job WHERE id = 1",
			$db->compile_binds("SELECT '?' AS marker, id FROM job WHERE id = ?", array(1))
		);
		$this->assertSame(
			'SELECT * FROM job WHERE id = ? AND name = ?',
			$db->compile_binds('SELECT * FROM job WHERE id = ? AND name = ?', array(1))
		);

		$this->assertTrue($db->is_write_type('INSERT INTO job VALUES (1)'));
		$this->assertTrue($db->is_write_type('  UPDATE job SET name = \'x\''));
		$this->assertTrue($db->is_write_type('DELETE FROM job'));
		$this->assertTrue($db->is_write_type('REPLACE INTO job VALUES (1)'));
		$this->assertTrue($db->is_write_type('CREATE TABLE job (id INT)'));
		$this->assertTrue($db->is_write_type('ALTER TABLE job ADD COLUMN name VARCHAR(10)'));
		$this->assertFalse($db->is_write_type('SELECT * FROM job'));
	}

	// --------------------------------------------------------------------

	protected function pdo($config)
	{
		return new Mock_Database_Drivers_PDO($config);
	}

	protected function mysql($config)
	{
		return new Mock_Database_Drivers_Mysql($config);
	}

	protected function mysqli($config)
	{
		return new Mock_Database_Drivers_Mysqli($config);
	}

	protected function sqlite($config)
	{
		return new Mock_Database_Drivers_Sqlite($config);
	}

	protected function pgsql($config)
	{
		return new Mock_Database_Drivers_Postgre($config);
	}

	// --------------------------------------------------------------------

	protected function _query_with_suppressed_errors($db, $sql)
	{
		set_error_handler(function () { return TRUE; });
		try
		{
			$result = $db->query($sql);
		}
		catch (Exception $e)
		{
			restore_error_handler();
			throw $e;
		}

		restore_error_handler();
		return $result;
	}

	// --------------------------------------------------------------------

	public function test_affected_rows_and_insert_id_on_auto_increment_table()
	{
		$db = $this->_get_db();
		$forge = Mock_Database_Schema_Skeleton::$forge;
		$table = 'db_driver_auto_inc';

		$forge->drop_table($table, TRUE);
		$forge->add_field(array(
			'id' => array('type' => 'INTEGER', 'constraint' => 9, 'auto_increment' => TRUE),
			'label' => array('type' => 'VARCHAR', 'constraint' => 40)
		));
		$forge->add_key('id', TRUE);
		$this->assertTrue($forge->create_table($table, TRUE));

		$this->assertTrue($db->insert($table, array('label' => 'first')));
		$this->assertSame(1, (int) $db->affected_rows());
		$first_id = $db->insert_id();
		$this->assertTrue($first_id > 0);

		$this->assertTrue($db->insert($table, array('label' => 'second')));
		$second_id = $db->insert_id();
		$this->assertTrue($second_id > $first_id);

		$this->assertTrue($db->where('label', 'first')->update($table, array('label' => 'updated')));
		$this->assertSame(1, (int) $db->affected_rows());

		$this->assertTrue($db->where('label', 'missing')->update($table, array('label' => 'none')));
		$this->assertSame(0, (int) $db->affected_rows());

		$this->assertTrue($db->where('label', 'updated')->delete($table));
		$this->assertSame(1, (int) $db->affected_rows());

		$forge->drop_table($table, TRUE);
	}

	// --------------------------------------------------------------------

	public function test_bound_query_and_simple_query()
	{
		$db = $this->_get_db();

		$result = $db->query('SELECT id, name FROM job WHERE id = ? AND name = ?', array(2, 'Politician'));
		$this->assertTrue($result !== FALSE);
		$this->assertSame(1, $result->num_rows());
		$this->assertSame('Politician', $result->row()->name);

		$select = $db->simple_query("SELECT id, name FROM job WHERE id = 1");
		$this->assertTrue($select !== FALSE);

		$update = $db->simple_query("UPDATE job SET name = 'Developer' WHERE id = 1");
		$this->assertTrue($update !== FALSE);
		$this->assertSame('Developer', $db->where('id', 1)->get('job')->row()->name);
	}

	// --------------------------------------------------------------------

	public function test_empty_query_and_failed_query_without_debug()
	{
		$db = $this->_get_db();

		$this->assertFalse($db->query(''));

		$fail = $this->_query_with_suppressed_errors($db, 'SELECT * FROM missing_table_for_db_driver_test');
		$this->assertFalse($fail);
		$this->assertTrue($db->trans_status());
	}

	// --------------------------------------------------------------------

	public function test_transaction_failure_strict_and_non_strict()
	{
		$db = $this->_get_db();
		$db->trans_strict(TRUE);

		$this->assertTrue($db->trans_begin());
		$this->assertTrue($db->insert('job', array('id' => 95, 'name' => 'Strict', 'description' => 'rollback')));
		$fail = $this->_query_with_suppressed_errors($db, 'SELECT * FROM missing_table_for_strict_transaction');
		$this->assertFalse($fail);
		$this->assertFalse($db->trans_status());
		$this->assertFalse($db->trans_complete());
		$this->assertNull($db->where('id', 95)->get('job')->row());

		$db->trans_strict(FALSE);
		$this->assertTrue($db->trans_begin());
		$this->assertTrue($db->insert('job', array('id' => 96, 'name' => 'Non-strict', 'description' => 'rollback')));
		$fail = $this->_query_with_suppressed_errors($db, 'SELECT * FROM missing_table_for_non_strict_transaction');
		$this->assertFalse($fail);
		$this->assertFalse($db->trans_status());
		$this->assertFalse($db->trans_complete());
		$this->assertTrue($db->trans_status());
		$this->assertNull($db->where('id', 96)->get('job')->row());

		$db->trans_strict(TRUE);
	}

	// --------------------------------------------------------------------

	public function test_transaction_disabled_and_successful_trans_start()
	{
		$db = $this->_get_db();

		$db->trans_strict('not a boolean');
		$this->assertTrue($db->trans_strict);
		$db->trans_strict(FALSE);
		$this->assertFalse($db->trans_strict);

		$db->trans_off();
		$this->assertFalse($db->trans_start());
		$this->assertFalse($db->trans_begin());
		$this->assertFalse($db->trans_complete());
		$this->assertFalse($db->trans_commit());
		$this->assertFalse($db->trans_rollback());
		$this->assertFalse($db->trans_active());
		$db->trans_enabled = TRUE;
		$db->trans_strict(TRUE);

		$this->assertTrue($db->trans_start());
		$this->assertTrue($db->trans_active());
		$this->assertTrue($db->trans_status());
		$this->assertTrue($db->insert('job', array('id' => 97, 'name' => 'Trans complete', 'description' => 'commit')));
		$this->assertTrue($db->trans_complete());
		$this->assertFalse($db->trans_active());
		$this->assertNotNull($db->where('id', 97)->get('job')->row());
	}

	// --------------------------------------------------------------------

	public function test_dbprefix_helpers()
	{
		$db = $this->_get_db();

		$this->assertSame('', $db->dbprefix);
		$this->assertSame('ci_', $db->set_dbprefix('ci_'));
		$this->assertSame('ci_', $db->dbprefix);
		$this->assertSame('ci_job', $db->dbprefix('job'));
		$this->assertSame('', $db->set_dbprefix(''));
		$this->assertSame('job', $db->dbprefix('job'));
	}

	// --------------------------------------------------------------------

	public function test_call_function_wrapper()
	{
		$db = $this->_get_db();
		$original = $db->dbdriver;
		$db->dbdriver = 'db_driver_test';

		$with_args = $db->call_function('call', 'first', 'second');
		$without_args = $db->call_function('call');
		$missing = $db->call_function('missing_function');

		$db->dbdriver = $original;

		$this->assertSame('first|second', $with_args);
		$this->assertSame('', $without_args);
		$this->assertFalse($missing);
	}

	// --------------------------------------------------------------------

	public function test_save_queries_and_query_times()
	{
		$db = $this->_get_db();
		$db->queries = array();
		$db->query_times = array();
		$count = $db->query_count;

		$db->save_queries = TRUE;
		$this->assertTrue($db->query('SELECT id FROM job WHERE id = 1') !== FALSE);
		$this->assertCount(1, $db->queries);
		$this->assertSame('SELECT id FROM job WHERE id = 1', $db->queries[0]);
		$this->assertCount(1, $db->query_times);
		$this->assertSame($count + 1, $db->query_count);

		$db->save_queries = FALSE;
		$this->assertTrue($db->query('SELECT id FROM job WHERE id = 2') !== FALSE);
		$this->assertCount(1, $db->queries);
		$this->assertCount(1, $db->query_times);
		$this->assertSame($count + 2, $db->query_count);

		$db->save_queries = TRUE;
	}

	// --------------------------------------------------------------------

	public function test_count_all_empty_table_name_returns_zero()
	{
		$db = $this->_get_db();

		$this->assertSame(0, $db->count_all(''));
		$this->assertSame(4, (int) $db->count_all('job'));
	}

	// --------------------------------------------------------------------

	public function test_cache_methods_and_query_cache_lifecycle()
	{
		$db = $this->_get_db();
		$dir = $this->_cache_dir();

		$db->cache_set_path($dir);
		$this->assertSame($dir, $db->cachedir);
		$this->assertTrue($db->cache_on());
		$this->assertTrue($db->cache_on);

		$sql = 'SELECT id, name FROM job WHERE id = 1';
		$result = $db->query($sql);
		$this->assertInstanceOf('CI_DB_result', $result);
		$this->assertSame('Developer', $result->row()->name);

		$default_file = $db->cachedir.'default+index/'.md5($sql);
		$this->assertTrue(is_file($default_file));

		$this->assertTrue($db->query("UPDATE job SET name = 'Changed' WHERE id = 1") !== FALSE);

		$cached = $db->query($sql);
		$this->assertInstanceOf('CI_DB_result', $cached);
		$this->assertSame('Developer', $cached->row()->name);

		$db->cache_delete();
		$this->assertFalse(is_file($default_file));

		$fresh = $db->query($sql);
		$this->assertSame('Changed', $fresh->row()->name);
		$this->assertTrue(is_file($default_file));

		$this->ci_instance()->uri->segments = array(1 => 'jobs', 2 => 'view');
		$sql_two = 'SELECT id, name FROM job WHERE id = 2';
		$db->query($sql_two);
		$jobs_file = $db->cachedir.'jobs+view/'.md5($sql_two);
		$this->assertTrue(is_file($jobs_file));

		$this->ci_instance()->uri->segments = array(1 => 'other', 2 => 'item');
		$sql_three = 'SELECT id, name FROM job WHERE id = 3';
		$db->query($sql_three);
		$other_file = $db->cachedir.'other+item/'.md5($sql_three);
		$this->assertTrue(is_file($other_file));

		$db->cache_delete('jobs', 'view');
		$this->assertFalse(is_file($jobs_file));
		$this->assertTrue(is_file($other_file));

		$db->cache_delete_all();
		$this->assertFalse(is_file($other_file));
		$this->assertFalse(is_file($default_file));

		$this->assertFalse($db->cache_off());
		$this->assertFalse($db->cache_on);
	}

	// --------------------------------------------------------------------

	public function test_query_cache_autodeletes_on_write()
	{
		$db = $this->_get_db();
		$dir = $this->_cache_dir();

		$db->cache_set_path($dir);
		$db->cache_on();
		$db->cache_autodel = TRUE;

		$sql = 'SELECT id, name FROM job WHERE id = 4';
		$first = $db->query($sql);
		$this->assertSame('Musician', $first->row()->name);

		$file = $db->cachedir.'default+index/'.md5($sql);
		$this->assertTrue(is_file($file));

		$this->assertTrue($db->query("UPDATE job SET name = 'Lead' WHERE id = 4") !== FALSE);
		$this->assertFalse(is_file($file));

		$fresh = $db->query($sql);
		$this->assertSame('Lead', $fresh->row()->name);

		$db->cache_autodel = FALSE;
		$db->cache_off();
	}

	// --------------------------------------------------------------------

	public function test_base_driver_connection_failover_charset_and_version()
	{
		$driver = new DB_driver_test_Base_Driver(array('dbdriver' => 'base_test'));
		$this->assertTrue($driver->initialize());
		$this->assertSame(array(FALSE), $driver->connect_calls);
		$this->assertTrue($driver->initialize());
		$this->assertSame(array(FALSE), $driver->connect_calls);
		$this->assertTrue($driver->db_pconnect());
		$this->assertSame(TRUE, $driver->connect_calls[1]);
		$this->assertTrue($driver->db_select());
		$this->assertNull($driver->reconnect());
		$this->assertSame(array('code' => NULL, 'message' => NULL), $driver->error());
		$this->assertSame('base_test', $driver->platform());

		$driver->conn_id = TRUE;
		$driver->close();
		$this->assertFalse($driver->conn_id);
		$driver->close();
		$this->assertFalse($driver->conn_id);

		$charset = new DB_driver_test_Base_Driver(array(
			'dbdriver' => 'base_test',
			'char_set' => 'latin1',
			'db_debug' => FALSE
		));
		$charset->charset_result = FALSE;
		$this->assertFalse($charset->initialize());
		$charset->db_debug = TRUE;
		$this->assertFalse($charset->db_set_charset('utf8'));
		$this->assertSame(
			array(array('db_unable_to_set_charset', 'utf8', FALSE)),
			$charset->display_errors
		);

		$version = new DB_driver_test_Base_Driver(array('dbdriver' => 'base_test'));
		$version->version_sql = FALSE;
		$this->assertFalse($version->version());
		$version->db_debug = TRUE;
		$this->assertSame('display_error:db_unsupported_function', $version->version());
		$version->db_debug = FALSE;
		$version->version_sql = 'SELECT VERSION() AS ver';
		$version->test_row_object = (object) array('ver' => '5.7-test');
		$this->assertSame('5.7-test', $version->version());
		$this->assertSame('5.7-test', $version->version());
		$this->assertCount(1, $version->executed);

		$failover = new DB_driver_test_Base_Driver(array(
			'dbdriver' => 'primary',
			'hostname' => 'primary-host',
			'pconnect' => TRUE,
			'failover' => array(array(
				'dbdriver' => 'secondary',
				'hostname' => 'secondary-host'
			))
		));
		$failover->connect_sequence = array(FALSE, TRUE);
		$this->assertTrue($failover->initialize());
		$this->assertSame('secondary-host', $failover->hostname);
		$this->assertSame('secondary', $failover->dbdriver);
		$this->assertSame(array(TRUE, TRUE), $failover->connect_calls);

		$failed = new DB_driver_test_Base_Driver(array(
			'dbdriver' => 'base_test',
			'failover' => array(array('hostname' => 'still-down')),
			'db_debug' => TRUE
		));
		$failed->connect_default = FALSE;
		$this->assertFalse($failed->initialize());
		$this->assertSame('db_unable_to_connect', $failed->display_errors[0][0]);

		$silent = new DB_driver_test_Base_Driver(array('dbdriver' => 'base_test'));
		$silent->connect_default = FALSE;
		$this->assertFalse($silent->initialize());
		$this->assertSame(array(), $silent->display_errors);
	}

	// --------------------------------------------------------------------

	public function test_base_driver_query_swap_prefix_failure_and_transaction_rollback()
	{
		$driver = new DB_driver_test_Base_Driver(array(
			'dbdriver' => 'base_test',
			'dbprefix' => 'ci_',
			'swap_pre' => 'old_'
		));
		$this->assertTrue($driver->query('UPDATE old_users SET old_name = ?', array('x')));
		$this->assertSame("UPDATE ci_users SET ci_name = 'x'", $driver->queries[0]);
		$this->assertSame("UPDATE ci_users SET ci_name = 'x'", $driver->last_query());
		$this->assertSame(1, $driver->total_queries());
		$this->assertSame(number_format($driver->benchmark, 2), $driver->elapsed_time(2));

		$driver->db_debug = TRUE;
		$this->assertSame('display_error:db_invalid_query', $driver->query(''));
		$this->assertSame('db_invalid_query', $driver->display_errors[0][0]);
		$driver->db_debug = FALSE;
		$driver->execute_result = FALSE;
		$this->assertFalse($driver->query('SELECT 1'));
		$this->assertSame($driver->query_times[count($driver->query_times) - 1], 0);

		$rollback = new DB_driver_test_Base_Driver(array(
			'dbdriver' => 'base_test',
			'db_debug' => TRUE
		));
		$rollback->execute_result = FALSE;
		$this->assertTrue($rollback->trans_begin());
		$this->assertTrue($rollback->trans_active());
		$this->assertSame('display_error:array', $rollback->query('SELECT * FROM missing_table'));
		$this->assertFalse($rollback->trans_active());
		$this->assertTrue(is_array($rollback->display_errors[0][0]));
		$this->assertSame('SELECT * FROM missing_table', $rollback->display_errors[0][0][2]);

		$stuck = new DB_driver_test_Base_Driver(array(
			'dbdriver' => 'base_test',
			'db_debug' => TRUE
		));
		$stuck->execute_result = FALSE;
		$stuck->trans_rollback_result = FALSE;
		$this->assertTrue($stuck->trans_begin());
		$this->assertSame('display_error:array', $stuck->query('SELECT * FROM still_missing'));
		$this->assertTrue($stuck->trans_active());

		$simple_fail = new DB_driver_test_Base_Driver(array('dbdriver' => 'base_test'));
		$simple_fail->connect_default = FALSE;
		$this->assertFalse($simple_fail->simple_query('UPDATE x SET y = 1'));

		$simple_ok = new DB_driver_test_Base_Driver(array('dbdriver' => 'base_test'));
		$this->assertTrue($simple_ok->simple_query('UPDATE x SET y = 1'));
		$this->assertSame(array('UPDATE x SET y = 1'), $simple_ok->executed);
	}

	// --------------------------------------------------------------------

	public function test_base_driver_nested_transactions_and_failure_return_paths()
	{
		$driver = new DB_driver_test_Base_Driver(array('dbdriver' => 'base_test'));
		$this->assertTrue($driver->trans_begin());
		$this->assertTrue($driver->trans_begin());
		$this->assertTrue($driver->trans_commit());
		$this->assertTrue($driver->trans_rollback());
		$this->assertFalse($driver->trans_active());

		$driver->trans_begin_result = FALSE;
		$this->assertFalse($driver->trans_begin());

		$driver->trans_begin_result = TRUE;
		$this->assertTrue($driver->trans_begin());
		$driver->trans_commit_result = FALSE;
		$this->assertFalse($driver->trans_commit());
		$driver->trans_rollback_result = FALSE;
		$this->assertFalse($driver->trans_rollback());
		$driver->trans_rollback_result = TRUE;
		$this->assertTrue($driver->trans_rollback());
		$this->assertFalse($driver->trans_active());
	}

	// --------------------------------------------------------------------

	public function test_base_driver_compile_binds_and_escape_variants()
	{
		$driver = new DB_driver_test_Base_Driver(array('dbdriver' => 'base_test'));
		$driver->bind_marker = '';
		$this->assertSame('SELECT ?', $driver->compile_binds('SELECT ?', 1));
		$driver->bind_marker = '?';
		$this->assertSame('SELECT 5', $driver->compile_binds('SELECT ?', 5));
		$this->assertSame(
			'SELECT * FROM t WHERE id IN (1,2)',
			$driver->compile_binds('SELECT * FROM t WHERE id IN ?', array(array(1, 2)))
		);
		$this->assertSame(
			"SELECT * FROM t WHERE id IN (1,'a')",
			$driver->compile_binds('SELECT * FROM t WHERE id IN ?', array(array(1, 'a')))
		);

		$this->assertSame(
			array("a''b", 'c!_d'),
			$driver->escape_str(array("a'b", 'c_d'), TRUE)
		);
		$this->assertSame('a!!b!%c!_d', $driver->escape_like_str('a!b%c_d'));
		$this->assertSame("'plain'", $driver->escape('plain'));
		$this->assertSame('COUNT(*)', $driver->escape_identifiers('COUNT(*)'));
		$this->assertSame('123', $driver->escape_identifiers('123'));
		$this->assertSame("'literal'", $driver->escape_identifiers("'literal'"));
		$this->assertSame('"table".*', $driver->escape_identifiers('table.*'));
		$this->assertSame(array('"a"', '"b"'), $driver->escape_identifiers(array('a', 'b')));
	}

	// --------------------------------------------------------------------

	public function test_base_driver_compile_binds_ignores_markers_in_backslash_escaped_strings()
	{
		$sql = "SELECT 'it\\'s ?' AS a, ? AS b";
		$expected = "SELECT 'it\\'s ?' AS a, 'x' AS b";

		$drivers = array(
			array('dbdriver' => 'mysqli'),
			array('dbdriver' => 'mysql'),
			array('dbdriver' => 'cubrid'),
			array('dbdriver' => 'pdo', 'subdriver' => 'mysql'),
			array('dbdriver' => 'pdo', 'subdriver' => 'cubrid')
		);

		foreach ($drivers as $params)
		{
			$driver = new DB_driver_test_Backslash_Driver($params + array('char_set' => 'utf8'));
			$this->assertSame($expected, $driver->compile_binds($sql, array('x')));
		}

		$driver = new DB_driver_test_Backslash_Driver(array(
			'dbdriver' => 'mysqli',
			'char_set' => 'utf8'
		));
		$this->assertSame(
			'SELECT "say \\"hi ?\\"" AS a, \'x\' AS b',
			$driver->compile_binds('SELECT "say \\"hi ?\\"" AS a, ? AS b', array('x'))
		);
		$this->assertSame(
			'SELECT \'C:\\\\\' AS a, \'x\' AS b',
			$driver->compile_binds('SELECT \'C:\\\\\' AS a, ? AS b', array('x'))
		);
	}

	// --------------------------------------------------------------------

	public function test_base_driver_compile_binds_keeps_backslash_fallback_for_unsupported_cases()
	{
		// A marker after an escaped quote is only ignored when the driver and charset
		// support the backslash-aware string pattern.
		$sql = "SELECT 'it\\' ? s' AS a, ? AS b";

		$big5 = new DB_driver_test_Backslash_Driver(array(
			'dbdriver' => 'mysqli',
			'char_set' => 'Big5'
		));
		$this->assertSame($sql, $big5->compile_binds($sql, array('x')));

		$no_connection = new DB_driver_test_Backslash_Driver(array(
			'dbdriver' => 'mysqli',
			'char_set' => 'utf8'
		));
		$no_connection->conn_id = FALSE;
		$this->assertSame($sql, $no_connection->compile_binds($sql, array('x')));

		$doubled_quotes = new DB_driver_test_Base_Driver(array(
			'dbdriver' => 'mysqli',
			'char_set' => 'utf8'
		));
		$doubled_quotes->conn_id = TRUE;
		$this->assertSame($sql, $doubled_quotes->compile_binds($sql, array('x')));
	}

	// --------------------------------------------------------------------

	public function test_base_driver_escape_identifiers_numeric_integer_without_deprecation()
	{
		$driver = new DB_driver_test_Base_Driver(array('dbdriver' => 'base_test'));

		$errors = array();
		set_error_handler(function ($severity, $message) use (&$errors)
		{
			$errors[] = $severity.': '.$message;
			return TRUE;
		});

		try
		{
			$escaped = $driver->escape_identifiers(123);
		}
		catch (Exception $e)
		{
			restore_error_handler();
			throw $e;
		}

		restore_error_handler();

		$this->assertSame(123, $escaped);
		$this->assertSame(array(), $errors);
	}

	// --------------------------------------------------------------------

	public function test_base_driver_null_escape_and_identifier_inputs_are_normalized()
	{
		$null_escape = new DB_driver_test_Null_Escape_Driver(array('dbdriver' => 'null_escape'));
		$plain = new DB_driver_test_Base_Driver(array('dbdriver' => 'base_test'));
		$prefixed = new DB_driver_test_Base_Driver(array(
			'dbdriver' => 'base_test',
			'dbprefix' => 'ci_'
		));

		$results = $this->ci_call_without_php_errors(function () use ($null_escape, $plain, $prefixed)
		{
			return array(
				$null_escape->escape_str('value'),
				$null_escape->escape_str('value', TRUE),
				$null_escape->escape_str(array('first', 'second'), TRUE),
				$plain->protect_identifiers(NULL),
				$plain->protect_identifiers(123),
				$prefixed->protect_identifiers(123, TRUE)
			);
		});

		$this->assertSame(
			array('', '', array('', ''), '', '123', '"ci_123"'),
			$results
		);
	}

	// --------------------------------------------------------------------

	public function test_base_driver_metadata_queries_and_protect_identifiers()
	{
		$driver = new DB_driver_test_Base_Driver(array(
			'dbdriver' => 'base_test',
			'dbprefix' => 'ci_',
			'swap_pre' => 'old_'
		));

		$driver->data_cache = array();
		$driver->list_tables_sql = FALSE;
		$this->assertFalse($driver->list_tables());
		$this->assertFalse($driver->table_exists('items'));
		$driver->db_debug = TRUE;
		$this->assertSame('display_error:db_unsupported_function', $driver->list_tables());
		$driver->db_debug = FALSE;
		$driver->list_tables_sql = 'SHOW TABLES';

		$driver->test_rows = array(array('table_name' => 'lower_table'));
		$this->assertSame(array('lower_table'), $driver->list_tables());

		$driver->data_cache = array();
		$driver->test_rows = array(array('TABLE_NAME' => 'upper_table'));
		$this->assertSame(array('upper_table'), $driver->list_tables());

		$driver->data_cache = array();
		$driver->test_rows = array(array('table_col' => 'custom_table'));
		$this->assertSame(array('custom_table'), $driver->list_tables());

		$driver->data_cache['table_names'] = array('cached_table');
		$this->assertSame(array('cached_table'), $driver->list_tables());

		$driver->list_columns_sql = FALSE;
		$this->assertFalse($driver->list_fields('items'));
		$this->assertFalse($driver->field_exists('name', 'items'));
		$driver->db_debug = TRUE;
		$this->assertSame('display_error:db_unsupported_function', $driver->list_fields('items'));
		$driver->db_debug = FALSE;
		$driver->list_columns_sql = 'SHOW COLUMNS FROM items';

		$driver->test_rows = array(
			array('column_name' => 'lower_col'),
			array('column_name' => 'second_col')
		);
		$this->assertSame(array('lower_col', 'second_col'), $driver->list_fields('items'));

		$driver->test_rows = array(array('COLUMN_NAME' => 'upper_col'));
		$this->assertSame(array('upper_col'), $driver->list_fields('items'));

		$driver->test_rows = array(array('Field' => 'custom_col'));
		$this->assertSame(array('custom_col'), $driver->list_fields('items'));

		$field = (object) array('name' => 'id');
		$driver->test_fields = array($field);
		$this->assertSame(array($field), $driver->field_data('items'));
		$driver->execute_result = FALSE;
		$this->assertFalse($driver->field_data('items'));
		$driver->data_cache = array();
		$results = $this->ci_call_without_php_errors(function () use ($driver)
		{
			return array($driver->list_tables(), $driver->list_fields('items'));
		});
		$this->assertSame(array(FALSE, FALSE), $results);
		$this->assertSame(array(), $driver->data_cache);
		$driver->execute_result = TRUE;

		$driver->test_num_rows = 0;
		$driver->test_rows = array();
		$driver->test_row_object = NULL;
		$this->assertSame(0, $driver->count_all('items'));
		$this->assertStringContains('COUNT(*)', $driver->last_query());

		$driver->test_num_rows = NULL;
		$driver->test_rows = array(array('numrows' => 4));
		$driver->test_row_object = (object) array('numrows' => '4');
		$this->assertSame(4, $driver->count_all('items'));

		$driver->test_rows = array();
		$driver->test_row_object = NULL;
		$this->assertTrue($driver->query('UPDATE old_items SET name = \'x\''));
		$this->assertStringContains('UPDATE ci_items', $driver->last_query());

		$array_identifiers = $driver->protect_identifiers(array(
			'id' => 'items.id',
			'name' => 'items.name AS item_name'
		));
		$this->assertSame('"ci_items"."id"', $array_identifiers['"id"']);
		$this->assertSame('"ci_items"."name" AS "item_name"', $array_identifiers['"name"']);

		$this->assertSame(
			'"host"."db"."ci_table"."column"',
			$driver->protect_identifiers('host.db.table.column', FALSE, TRUE, TRUE)
		);
		$this->assertSame(
			'"db"."ci_table"."column"',
			$driver->protect_identifiers('db.table.column', FALSE, TRUE, TRUE)
		);
		$this->assertSame(
			'"table"."ci_column"',
			$driver->protect_identifiers('table.column', FALSE, TRUE, FALSE)
		);
		$this->assertSame(
			'"ci_table"',
			$driver->protect_identifiers('old_table')
		);

		$plain = new DB_driver_test_Base_Driver(array('dbdriver' => 'base_test'));
		$this->assertSame(
			'name AS alias',
			$plain->protect_identifiers('name AS alias', FALSE, FALSE)
		);
		$this->assertSame(
			'name alias',
			$plain->protect_identifiers('name alias', FALSE, FALSE)
		);
		$this->assertSame(
			'"name" AS "alias"',
			$plain->protect_identifiers('name AS alias', FALSE, TRUE)
		);
		$plain->qb_aliased_tables = array('u');
		$this->assertSame('"u"."id"', $plain->protect_identifiers('u.id', FALSE, TRUE));
		$this->assertSame('u.id', $plain->protect_identifiers('u.id', FALSE, FALSE));
		$this->assertSame('"name" "alias"', $plain->protect_identifiers('name alias', FALSE, TRUE));
		$this->assertSame('COUNT(*)', $plain->protect_identifiers('COUNT(*)'));
		$plain->set_escape_char('');
		$this->assertSame('plain', $plain->escape_identifiers('plain'));
		$default_version = new DB_driver_test_Plain_Driver(array('dbdriver' => 'plain_test'));
		$this->assertSame('SELECT VERSION() AS ver', $default_version->default_version_sql());
	}

	// --------------------------------------------------------------------

	public function test_base_driver_array_escape_characters_via_subprocess()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<'PHP'
define('BASEPATH', '/tmp/not-the-project/');
define('APPPATH', '/tmp/not-the-project/application/');
function log_message($level, $message) { return TRUE; }
require __PROJECT_BASE__.'system/database/DB_driver.php';
class DB_escape_driver extends CI_DB_driver {
	public function __construct() { parent::__construct(array()); $this->_escape_char = array('[', ']'); }
	public function escape_it($item) { return $this->escape_identifiers($item); }
}
$driver = new DB_escape_driver();
echo $driver->escape_it('a.b');
PHP;
		$script = str_replace('__PROJECT_BASE__', $project_base, $script);

		$result = $this->run_php_cli($script);
		$this->assertNotFalse($result);
		$this->assertSame(0, $result['exit_code']);
		$this->assertSame('[a].[b]', $result['output']);
	}

	public function test_base_driver_escape_identifiers_switches_escape_char_via_subprocess()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<'PHP'
define('BASEPATH', '/tmp/not-the-project/');
define('APPPATH', '/tmp/not-the-project/application/');
function log_message($level, $message) { return TRUE; }
require __PROJECT_BASE__.'system/database/DB_driver.php';
class DB_escape_switch_driver extends CI_DB_driver {
	public function __construct($char) { parent::__construct(array()); $this->_escape_char = $char; }
	public function escape_it($item) { return $this->escape_identifiers($item); }
}
$backtick = new DB_escape_switch_driver('`');
$double_quote = new DB_escape_switch_driver('"');
$brackets = new DB_escape_switch_driver(array('[', ']'));
echo $backtick->escape_it('a.b'), '|';
echo $double_quote->escape_it('a.b'), '|';
echo $brackets->escape_it('a.b'), '|';
echo $backtick->escape_it('a.b');
PHP;
		$script = str_replace('__PROJECT_BASE__', $project_base, $script);

		$result = $this->run_php_cli($script);
		$this->assertNotFalse($result);
		$this->assertSame(0, $result['exit_code']);
		$this->assertSame('`a`.`b`|"a"."b"|[a].[b]|`a`.`b`', $result['output']);
	}

	public function test_base_driver_operator_cache_is_isolated_between_instances()
	{
		$default = new DB_driver_test_Operator_Driver();
		$odbc = new DB_driver_test_Operator_Driver(" {escape '%s'} ");

		$this->assertSame(
			" LIKE 'foo'\nESCAPE '!'",
			$default->get_operator("name LIKE 'foo'\nESCAPE '!'")
		);
		$this->assertSame(
			" LIKE 'foo'\n{escape '!'}",
			$odbc->get_operator("name LIKE 'foo'\n{escape '!'}")
		);
	}

	public function test_base_driver_display_error_outputs_and_exits_via_subprocess()
	{
		$project_base = var_export(PROJECT_BASE, TRUE);
		$script = <<<'PHP'
date_default_timezone_set('UTC');
define('BASEPATH', '/tmp/not-the-project/');
define('APPPATH', '/tmp/not-the-project/application/');
function log_message($level, $message) { return TRUE; }
class DB_display_test_Lang {
	public function load($file) { return TRUE; }
	public function line($key) { return $key === 'db_error_heading' ? 'Database Error' : 'Database message: '.$key; }
}
class DB_display_test_Exceptions {
	public function show_error($heading, $message, $template) { return $heading.'|'.$template.'|'.implode('||', $message); }
}
$GLOBALS['db_display_objects'] = array();
function &load_class($class, $directory = 'libraries', $param = NULL)
{
	if ( ! isset($GLOBALS['db_display_objects'][$class]))
	{
		$name = 'DB_display_test_'.$class;
		$GLOBALS['db_display_objects'][$class] = new $name();
	}
	return $GLOBALS['db_display_objects'][$class];
}
require __PROJECT_BASE__.'system/database/DB_driver.php';
class DB_display_driver extends CI_DB_driver {
	public function run_display($error, $swap = '', $native = FALSE) { return $this->display_error($error, $swap, $native); }
}
$driver = new DB_display_driver(array());
if (isset($argv[1]) && $argv[1] === 'native')
{
	$driver->run_display(array('native one', 'native two'), '', TRUE);
}
else
{
	$driver->run_display(array('localized one', 'localized two'));
}
PHP;
		$script = str_replace('__PROJECT_BASE__', $project_base, $script);

		$localized = $this->run_php_cli($script);
		$this->assertNotFalse($localized);
		$this->assertSame(8, $localized['exit_code']);
		$this->assertStringContains('Database Error|error_db|localized one||localized two', $localized['output']);
		$this->assertStringContains('Filename:', $localized['output']);
		$this->assertStringContains('Line Number:', $localized['output']);

		$native = $this->run_php_cli($script, array('native'));
		$this->assertNotFalse($native);
		$this->assertSame(8, $native['exit_code']);
		$this->assertStringContains('Database Error|error_db|native one||native two', $native['output']);
	}

}
