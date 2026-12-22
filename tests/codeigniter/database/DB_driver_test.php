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

	public function test_postgre_build_dsn_numeric_port_no_deprecation()
	{
		$this->_load_postgre_driver();
		$config = Mock_Database_DB::config('pgsql');
		$config['pgsql']['port'] = 5432;

		$driver = new CI_DB_postgre_driver($config['pgsql']);
		$method = new ReflectionMethod($driver, '_build_dsn');
		$method->setAccessible(TRUE);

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
		$method->setAccessible(TRUE);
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

}
