<?php

class DB_driver_test_Stringable {

	public function __toString()
	{
		return 'stringable';
	}
}

class DB_driver_test extends CI_TestCase {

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

}