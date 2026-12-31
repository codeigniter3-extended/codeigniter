<?php

/**
 * Runtime integration tests for the ODBC and PDO ODBC database drivers.
 *
 * These tests live outside the default unit suite because they require the
 * odbc or pdo_odbc extension plus a SQLite3 ODBC driver configured in
 * unixODBC. They use temporary SQLite databases so no external database
 * service is required. Run them with tests/travis/external.phpunit.xml.
 */
class Database_odbc_external_drivers_test extends CI_TestCase {

	protected $files = array();
	protected $connections = array();

	public function set_up()
	{
		if ( ! class_exists('CI_DB', FALSE))
		{
			class_exists('Mock_Database_DB_Driver');
		}

		require_once SYSTEM_PATH.'database/DB_forge.php';
		require_once SYSTEM_PATH.'database/DB_result.php';
		require_once SYSTEM_PATH.'database/drivers/odbc/odbc_result.php';
		require_once SYSTEM_PATH.'database/drivers/odbc/odbc_driver.php';
		require_once SYSTEM_PATH.'database/drivers/odbc/odbc_forge.php';
		require_once SYSTEM_PATH.'database/drivers/pdo/pdo_result.php';
		require_once SYSTEM_PATH.'database/drivers/pdo/pdo_driver.php';
		require_once SYSTEM_PATH.'database/drivers/pdo/subdrivers/pdo_odbc_driver.php';
		require_once SYSTEM_PATH.'database/drivers/pdo/subdrivers/pdo_odbc_forge.php';

		$this->files = array();
		$this->connections = array();
	}

	// --------------------------------------------------------------------

	public function tear_down()
	{
		foreach ($this->connections as $connection)
		{
			$connection->close();
		}
		$this->connections = array();

		foreach ($this->files as $file)
		{
			if (is_file($file))
			{
				@unlink($file);
			}
		}
		$this->files = array();
	}

	// --------------------------------------------------------------------

	public function test_legacy_odbc_driver_runtime_paths()
	{
		$db = $this->_legacy_driver();
		$table = $this->_table('legacy');
		$forge = new CI_DB_odbc_forge($db);

		$this->_create_table($forge, $table);
		$this->assertSame('odbc', $db->platform());

		$this->assertTrue($db->query(
			'INSERT INTO '.$table.' (id, priority, name, note) VALUES (?, ?, ?, ?)',
			array(1, 10, "O'Reilly", 'first')
		));
		$this->assertTrue($db->query(
			'INSERT INTO '.$table." (id, priority, name, note) VALUES (2, 20, 'Beta', NULL)"
		));
		$this->assertTrue($db->query(
			'UPDATE '.$table.' SET name = ?, note = ? WHERE id = ?',
			array("O'Reilly Updated", 'changed', 1)
		));

		$query = $db->query('SELECT id, priority, name, note FROM '.$table.' ORDER BY id ASC');
		$this->assertSame(4, $query->num_fields());
		$this->assertSame(array('id', 'priority', 'name', 'note'), $query->list_fields());

		$fields = $query->field_data();
		$this->assertCount(4, $fields);
		$this->assertSame('id', $fields[0]->name);
		$this->assertSame('INTEGER', $fields[0]->type);
		$this->assertSame('name', $fields[2]->name);
		$this->assertSame('VARCHAR', $fields[2]->type);
		$this->assertSame(40, (int) $fields[2]->max_length);

		$rows = $query->result_object();
		$this->assertCount(2, $rows);
		$this->assertSame("O'Reilly Updated", $rows[0]->name);
		$this->assertSame('changed', $rows[0]->note);
		$this->assertSame('Beta', $rows[1]->name);
		$this->assertNull($rows[1]->note);

		$row_array = $db->query(
			'SELECT id, name FROM '.$table.' WHERE id = 1'
		)->row_array();
		$this->assertSame("O'Reilly Updated", $row_array['name']);

		$row = $db->query(
			'SELECT id, name FROM '.$table.' WHERE id = 2'
		)->row();
		$this->assertSame('Beta', $row->name);

		$custom = $db->query(
			'SELECT id, name FROM '.$table.' ORDER BY id ASC'
		)->custom_result_object('stdClass');
		$this->assertCount(2, $custom);
		$this->assertSame("O'Reilly Updated", $custom[0]->name);
		$this->assertSame('Beta', $custom[1]->name);

		$count = $db->query('SELECT COUNT(*) AS total FROM '.$table)->row();
		$this->assertSame(2, (int) $count->total);
		$this->assertFalse($db->insert_id());

		set_error_handler(array($this, '_ignore_query_warning'));
		try
		{
			$result = $db->query('SELECT * FROM missing_table');
		}
		catch (Exception $e)
		{
			restore_error_handler();
			throw $e;
		}
		restore_error_handler();

		$this->assertFalse($result);
		$error = $db->error();
		$this->assertNotSame('', $error['code']);
		$this->assertTrue(strpos($error['message'], 'missing_table') !== FALSE);

		$this->assertTrue($db->trans_begin());
		$this->assertTrue($db->query(
			'INSERT INTO '.$table." (id, priority, name, note) VALUES (4, 40, 'Delta', 'rollback')"
		));
		$this->assertTrue($db->trans_rollback());
		$this->assertSame(array(1, 2), $this->_ids($db, $table));

		$this->assertTrue($db->trans_begin());
		$this->assertTrue($db->query(
			'INSERT INTO '.$table." (id, priority, name, note) VALUES (5, 50, 'Epsilon', 'commit')"
		));
		$this->assertTrue($db->trans_commit());
		$this->assertSame(array(1, 2, 5), $this->_ids($db, $table));

		$this->assertTrue($forge->drop_table($table));
	}

	// --------------------------------------------------------------------

	public function test_pdo_odbc_driver_runtime_paths()
	{
		$db = $this->_pdo_driver();
		$table = $this->_table('pdo');
		$forge = new CI_DB_pdo_odbc_forge($db);

		$this->_create_table($forge, $table);
		$this->assertSame('pdo', $db->platform());

		$this->assertTrue($db->query(
			'INSERT INTO '.$table." (id, priority, name, note) VALUES (1, 10, 'O''Reilly', 'first')"
		));
		$this->assertTrue($db->query(
			'INSERT INTO '.$table." (id, priority, name, note) VALUES (2, 20, 'Beta', NULL)"
		));
		$this->assertTrue($db->query(
			'INSERT INTO '.$table." (id, priority, name, note) VALUES (3, 30, 'Gamma', 'third')"
		));

		$query = $db->from($table)->order_by('id', 'ASC')->get();
		try
		{
			$probe = @$query->result_id->getColumnMeta(0);
			$supports_column_metadata = is_array($probe);
		}
		catch (Exception $e)
		{
			$supports_column_metadata = FALSE;
		}

		if ($supports_column_metadata)
		{
			$this->assertSame(array('id', 'priority', 'name', 'note'), $query->list_fields());

			$fields = $query->field_data();
			$this->assertCount(4, $fields);
			$this->assertSame('name', $fields[2]->name);
			$this->assertSame(40, (int) $fields[2]->max_length);
		}
		else
		{
			// PDO_ODBC::getColumnMeta() is only available on PHP 8.1+.
			$this->assertSame(array(NULL, NULL, NULL, NULL), $query->list_fields());
			$this->assertFalse($query->field_data());
		}

		$rows = $query->result_array();
		$this->assertCount(3, $rows);
		$this->assertSame("O'Reilly", $rows[0]['name']);
		$this->assertNull($rows[1]['note']);
		$this->assertSame('third', $rows[2]['note']);
		$this->assertSame(3, $query->num_rows());
		$this->assertSame(4, $query->num_fields());

		$row_array = $db->from($table)->where('id', 1)->get()->row_array();
		$this->assertSame("O'Reilly", $row_array['name']);

		$row = $db->from($table)->where('id', 2)->get()->row();
		$this->assertSame('Beta', $row->name);

		$custom = $db->from($table)->order_by('id', 'ASC')->get()->custom_result_object('stdClass');
		$this->assertCount(3, $custom);
		$this->assertSame('Gamma', $custom[2]->name);

		$this->assertSame(3, $db->count_all($table));
		$this->assertSame(2, $db->from($table)->where('id >', 1)->count_all_results());

		$this->assertTrue($db->where('id', 2)->update($table, array('priority' => 25)));
		$this->assertSame(1, $db->affected_rows());
		$this->assertEquals(25, $db->from($table)->where('id', 2)->get()->row()->priority);

		$this->assertTrue($db->where('id', 3)->delete($table));
		$this->assertSame(1, $db->affected_rows());
		$this->assertSame(array(1, 2), $this->_ids($db, $table));

		$limited = $db->from($table)->order_by('id', 'ASC')->limit(1)->get()->result_array();
		$this->assertCount(1, $limited);
		$this->assertEquals(1, $limited[0]['id']);

		$this->assertSame(array('code' => '00000', 'message' => ''), $db->error());

		set_error_handler(array($this, '_ignore_query_warning'));
		try
		{
			$result = $db->query('SELECT * FROM missing_table');
		}
		catch (Exception $e)
		{
			restore_error_handler();
			throw $e;
		}
		restore_error_handler();

		$this->assertFalse($result);
		$error = $db->error();
		$this->assertNotSame('00000', $error['code']);
		$this->assertTrue(strpos($error['message'], 'missing_table') !== FALSE);

		$this->assertTrue($db->trans_begin());
		$this->assertTrue($db->query(
			'INSERT INTO '.$table." (id, priority, name, note) VALUES (4, 40, 'Delta', 'rollback')"
		));
		$this->assertTrue($db->trans_rollback());
		$this->assertSame(array(1, 2), $this->_ids($db, $table));

		$this->assertTrue($db->trans_begin());
		$this->assertTrue($db->query(
			'INSERT INTO '.$table." (id, priority, name, note) VALUES (5, 50, 'Epsilon', 'commit')"
		));
		$this->assertTrue($db->trans_commit());
		$this->assertSame(array(1, 2, 5), $this->_ids($db, $table));

		$this->assertTrue($forge->drop_table($table));
	}

	// --------------------------------------------------------------------

	public function _ignore_query_warning()
	{
		return TRUE;
	}

	// --------------------------------------------------------------------

	protected function _legacy_driver()
	{
		if ( ! extension_loaded('odbc'))
		{
			$this->markTestSkipped('ODBC extension is not loaded.');
		}

		$file = $this->_sqlite_file();
		$db = new CI_DB_odbc_driver(array(
			'dsn' => 'DRIVER=SQLite3;Database='.$file,
			'username' => '',
			'password' => '',
			'dbdriver' => 'odbc',
			'char_set' => 'utf8',
			'db_debug' => FALSE,
			'pconnect' => FALSE,
			'dbprefix' => '',
			'swap_pre' => ''
		));

		$this->assertTrue($db->initialize(), 'Failed to connect to SQLite3 ODBC: '.json_encode($db->error()));
		$this->connections[] = $db;

		return $db;
	}

	// --------------------------------------------------------------------

	protected function _pdo_driver()
	{
		if ( ! class_exists('PDO', FALSE) OR ! in_array('odbc', PDO::getAvailableDrivers(), TRUE))
		{
			$this->markTestSkipped('PDO ODBC driver is not available.');
		}

		$file = $this->_sqlite_file();
		$db = new CI_DB_pdo_odbc_driver(array(
			'dsn' => 'odbc:DRIVER=SQLite3;Database='.$file,
			'username' => '',
			'password' => '',
			'dbdriver' => 'pdo',
			'subdriver' => 'odbc',
			'char_set' => 'utf8',
			'db_debug' => FALSE,
			'pconnect' => FALSE,
			'dbprefix' => '',
			'swap_pre' => ''
		));

		$this->assertTrue($db->initialize(), 'Failed to connect to SQLite3 PDO ODBC: '.json_encode($db->error()));
		$this->connections[] = $db;

		return $db;
	}

	// --------------------------------------------------------------------

	protected function _sqlite_file()
	{
		$file = sys_get_temp_dir().'/ci_odbc_'.getmypid().'_'.substr(md5(uniqid('', TRUE)), 0, 8).'.sqlite';
		@unlink($file);
		$this->files[] = $file;

		return $file;
	}

	// --------------------------------------------------------------------

	protected function _table($suffix)
	{
		return 'ci_odbc_'.$suffix.'_'.substr(md5(uniqid('', TRUE)), 0, 8);
	}

	// --------------------------------------------------------------------

	protected function _create_table($forge, $table)
	{
		$forge->add_field(array(
			'id' => array('type' => 'INTEGER', 'null' => FALSE),
			'priority' => array('type' => 'INTEGER', 'null' => TRUE),
			'name' => array('type' => 'VARCHAR', 'constraint' => 40, 'null' => FALSE),
			'note' => array('type' => 'VARCHAR', 'constraint' => 80, 'null' => TRUE)
		));
		$forge->add_key('id', TRUE);

		$this->assertTrue($forge->create_table($table));
	}

	// --------------------------------------------------------------------

	protected function _ids($db, $table)
	{
		$rows = $db->query('SELECT id FROM '.$table.' ORDER BY id ASC')->result_object();
		$ids = array();
		foreach ($rows as $row)
		{
			$ids[] = (int) $row->id;
		}

		return $ids;
	}
}
