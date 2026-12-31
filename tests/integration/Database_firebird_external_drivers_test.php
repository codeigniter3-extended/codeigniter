<?php

/**
 * Runtime integration tests for the PDO Firebird database driver.
 *
 * These tests live outside the default unit suite because they require the
 * pdo_firebird extension and a running Firebird server with a writable test
 * database. Run them with tests/travis/external.phpunit.xml.
 */
class Database_firebird_external_drivers_test extends CI_TestCase {

	protected $prefix;
	protected $tables = array();
	protected $connections = array();

	public function set_up()
	{
		if ( ! class_exists('CI_DB', FALSE))
		{
			class_exists('Mock_Database_DB_Driver');
		}

		require_once SYSTEM_PATH.'database/DB_result.php';
		require_once SYSTEM_PATH.'database/drivers/pdo/pdo_result.php';

		$this->prefix = 'fb_'.substr(md5(uniqid('', TRUE)), 0, 8);
		$this->tables = array();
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

		if (empty($this->tables))
		{
			return;
		}

		$db = new CI_DB_pdo_firebird_driver($this->_firebird_config());
		if ( ! $db->initialize())
		{
			return;
		}

		foreach ($this->tables as $table)
		{
			if ($db->table_exists($table))
			{
				$db->query('DROP TABLE '.$db->escape_identifiers($table));
			}
		}

		$db->close();
	}

	// --------------------------------------------------------------------

	public function test_connection_forge_and_metadata()
	{
		$db = $this->_driver();
		$table = $this->_table('meta');

		$this->assertTrue(stripos($db->version(), 'firebird') !== FALSE);
		$this->assertSame(array('code' => '00000', 'message' => ''), $db->error());

		$forge = $this->_create_table($db, $table);

		$this->assertTrue($db->table_exists($table));
		$this->assertContains($table, $db->list_tables());
		$this->assertSame(array('id', 'name', 'note', 'status'), $db->list_fields($table));
		$this->assertTrue($db->field_exists('name', $table));
		$this->assertFalse($db->field_exists('missing', $table));

		$tables = $db->list_tables();
		foreach ($tables as $listed_table)
		{
			$this->assertSame(trim($listed_table), $listed_table);
			$this->assertFalse(stripos($listed_table, 'SEC$') === 0);
		}

		$prefixed = $this->_driver();
		$prefixed->dbprefix = $this->prefix.'_';
		$prefixed_tables = $prefixed->list_tables(TRUE);
		$this->assertContains($table, $prefixed_tables);
		foreach ($prefixed_tables as $listed_table)
		{
			$this->assertSame(0, strpos($listed_table, $this->prefix.'_'));
		}

		$fields = $db->field_data($table);
		$this->assertCount(4, $fields);
		$this->assertSame('id', $fields[0]->name);
		$this->assertSame('INTEGER', $fields[0]->type);
		$this->assertSame('name', $fields[1]->name);
		$this->assertSame('VARCHAR', $fields[1]->type);
		$this->assertTrue((int) $fields[1]->max_length >= 40);
		$this->assertSame('note', $fields[2]->name);
		$this->assertSame('status', $fields[3]->name);

		$this->assertTrue($forge->drop_table($table));
		$this->assertFalse($db->table_exists($table));
	}

	// --------------------------------------------------------------------

	public function test_query_builder_crud_escaping_limits_and_truncate()
	{
		$db = $this->_driver();
		$table = $this->_table('crud');
		$this->_create_table($db, $table);

		$this->assertTrue($db->insert($table, array(
			'id' => 1,
			'name' => 'Alpha',
			'note' => "O'Reilly",
			'status' => 'active'
		)));
		$this->assertSame(1, $db->affected_rows());
		$this->assertTrue($db->insert($table, array(
			'id' => 2,
			'name' => 'Beta',
			'note' => NULL,
			'status' => 'pending'
		)));
		$this->assertTrue($db->insert($table, array(
			'id' => 3,
			'name' => 'Gamma',
			'note' => 'third',
			'status' => 'active'
		)));

		$rows = $db->from($table)->order_by('id', 'ASC')->get()->result_array();
		$this->assertCount(3, $rows);
		$this->assertSame("O'Reilly", $rows[0]['note']);
		$this->assertSame(array(1, 2, 3), array_map(function ($row) { return (int) $row['id']; }, $rows));

		$limited = $db->from($table)->order_by('id', 'ASC')->limit(2, 1)->get()->result_array();
		$this->assertSame(array(2, 3), array_map(function ($row) { return (int) $row['id']; }, $limited));

		$row = $db->from($table)->where('id', 2)->get()->row_array();
		$this->assertSame('Beta', $row['name']);
		$this->assertNull($row['note']);

		$this->assertSame(2, $db->from($table)->where('id >', 1)->count_all_results());
		$this->assertSame(3, $db->count_all($table));

		$this->assertTrue($db->from($table)->where('id', 2)->update($table, array(
			'name' => 'Beta Updated',
			'note' => 'changed'
		)));
		$this->assertSame(1, $db->affected_rows());
		$this->assertSame(
			'Beta Updated',
			$db->from($table)->select('name')->where('id', 2)->get()->row()->name
		);

		$this->assertTrue($db->from($table)->where('id', 3)->delete($table));
		$this->assertSame(1, $db->affected_rows());
		$this->assertSame(2, $db->count_all($table));
		$this->assertSame("'O''Reilly'", $db->escape("O'Reilly"));

		$this->assertTrue($db->truncate($table));
		$this->assertSame(0, $db->count_all($table));
	}

	// --------------------------------------------------------------------

	public function test_forge_column_alterations_preserve_data()
	{
		$db = $this->_driver();
		$table = $this->_table('alter');
		$forge = $this->_create_table($db, $table);

		$this->assertTrue($db->insert($table, array(
			'id' => 1,
			'name' => 'Alpha',
			'note' => "O'Reilly",
			'status' => 'active'
		)));

		$this->assertTrue($forge->add_column($table, array(
			'code' => array('type' => 'SMALLINT', 'default' => 1, 'null' => FALSE)
		)));
		$this->assertSame(
			array('id', 'name', 'note', 'status', 'code'),
			$db->list_fields($table)
		);

		$this->assertTrue($forge->modify_column($table, array(
			'name' => array('name' => 'name', 'type' => 'VARCHAR', 'constraint' => 80)
		)));
		$this->assertTrue($db->insert($table, array(
			'id' => 2,
			'name' => str_repeat('x', 70),
			'note' => NULL,
			'status' => 'pending',
			'code' => 2
		)));
		$this->assertSame(
			'Alpha',
			$db->from($table)->select('name')->where('id', 1)->get()->row()->name
		);

		$this->assertTrue($forge->modify_column($table, array(
			'note' => array('name' => 'details', 'type' => 'VARCHAR', 'constraint' => 120)
		)));
		$this->assertSame(
			array('id', 'name', 'details', 'status', 'code'),
			$db->list_fields($table)
		);
		$this->assertSame(
			"O'Reilly",
			$db->from($table)->select('details')->where('id', 1)->get()->row()->details
		);

		$this->assertTrue(
			$forge->modify_column($table, array('status' => array('null' => FALSE))),
			'Failed to make status NOT NULL: '.json_encode($db->error())
		);
		$this->assertTrue($forge->drop_column($table, 'code'));
		$this->assertSame(
			array('id', 'name', 'details', 'status'),
			$db->list_fields($table)
		);

		$row = $db->from($table)->where('id', 1)->get()->row_array();
		$this->assertSame('Alpha', $row['name']);
		$this->assertSame("O'Reilly", $row['details']);
		$this->assertSame('active', $row['status']);
	}

	// --------------------------------------------------------------------

	public function test_forge_modify_column_combined_changes()
	{
		$db = $this->_driver();
		$table = $this->_table('combined');
		$forge = $this->_create_table($db, $table);

		$this->assertTrue($db->insert($table, array(
			'id' => 1,
			'name' => 'Alpha',
			'note' => 'initial',
			'status' => 'active'
		)));

		$this->assertTrue(
			$forge->modify_column($table, array(
				'note' => array(
					'name' => 'details',
					'type' => 'VARCHAR',
					'constraint' => 120,
					'default' => 'none',
					'null' => FALSE
				)
			)),
			'Failed to modify column: '.json_encode($db->error())
		);

		$this->assertSame(
			array('id', 'name', 'details', 'status'),
			$db->list_fields($table)
		);
		$this->assertSame(
			'initial',
			$db->from($table)->select('details')->where('id', 1)->get()->row()->details
		);

		$this->assertTrue($db->insert($table, array(
			'id' => 2,
			'name' => 'Beta',
			'status' => 'pending'
		)));
		$this->assertSame(
			'none',
			$db->from($table)->select('details')->where('id', 2)->get()->row()->details
		);

		$this->assertFalse($db->insert($table, array(
			'id' => 3,
			'name' => 'Gamma',
			'details' => NULL,
			'status' => 'active'
		)));
		$this->assertSame(2, $db->count_all($table));
	}

	// --------------------------------------------------------------------

	public function test_forge_column_nullability_can_be_dropped_and_restored()
	{
		$db = $this->_driver();
		$table = $this->_table('nullable');
		$forge = $this->_create_table($db, $table);

		$this->assertTrue($db->insert($table, array(
			'id' => 1,
			'name' => 'Alpha',
			'note' => NULL,
			'status' => 'active'
		)));

		$this->assertTrue(
			$forge->modify_column($table, array('status' => array('null' => TRUE))),
			'Failed to drop NOT NULL: '.json_encode($db->error())
		);
		$this->assertTrue($db->insert($table, array(
			'id' => 2,
			'name' => 'Beta',
			'note' => NULL,
			'status' => NULL
		)));
		$this->assertNull(
			$db->from($table)->select('status')->where('id', 2)->get()->row()->status
		);

		$this->assertTrue($db->from($table)->where('id', 2)->update($table, array(
			'status' => 'active'
		)));
		$this->assertTrue(
			$forge->modify_column($table, array('status' => array('null' => FALSE))),
			'Failed to set NOT NULL: '.json_encode($db->error())
		);
		$this->assertFalse($db->insert($table, array(
			'id' => 3,
			'name' => 'Gamma',
			'note' => NULL,
			'status' => NULL
		)));
		$this->assertSame(2, $db->count_all($table));

		$this->assertTrue($db->insert($table, array(
			'id' => 4,
			'name' => 'Delta',
			'note' => NULL,
			'status' => 'pending'
		)));
		$this->assertSame(3, $db->count_all($table));
	}

	// --------------------------------------------------------------------

	public function test_transactions_commit_rollback_and_failure()
	{
		$db = $this->_driver();
		$table = $this->_table('tx');
		$this->_create_table($db, $table);

		$this->assertTrue($db->insert($table, array(
			'id' => 1,
			'name' => 'Baseline',
			'note' => NULL,
			'status' => 'active'
		)));

		$this->assertTrue($db->trans_start());
		$this->assertTrue($db->trans_active());
		$this->assertTrue($db->insert($table, array(
			'id' => 10,
			'name' => 'Committed',
			'note' => NULL,
			'status' => 'active'
		)));
		$this->assertSame(1, $db->from($table)->where('id', 10)->count_all_results());

		$outside = $this->_driver();
		$this->assertSame(0, $outside->from($table)->where('id', 10)->count_all_results());
		$outside->close();

		$this->assertTrue($db->trans_complete());
		$this->assertFalse($db->trans_active());

		$committed = $this->_driver();
		$this->assertSame(1, $committed->from($table)->where('id', 10)->count_all_results());
		$committed->close();

		$this->assertTrue($db->trans_start());
		$this->assertTrue($db->insert($table, array(
			'id' => 11,
			'name' => 'Rolled Back',
			'note' => NULL,
			'status' => 'active'
		)));
		$this->assertTrue($db->trans_rollback());
		$this->assertFalse($db->trans_active());
		$this->assertSame(0, $db->from($table)->where('id', 11)->count_all_results());

		$rolled_back = $this->_driver();
		$this->assertSame(0, $rolled_back->from($table)->where('id', 11)->count_all_results());
		$rolled_back->close();

		$this->assertTrue($db->trans_start(TRUE));
		$this->assertTrue($db->insert($table, array(
			'id' => 12,
			'name' => 'Test Mode',
			'note' => NULL,
			'status' => 'active'
		)));
		$this->assertFalse($db->trans_complete());
		$this->assertFalse($db->trans_active());
		$this->assertSame(0, $db->from($table)->where('id', 12)->count_all_results());

		$this->assertTrue($db->trans_begin());
		$this->assertTrue($db->trans_begin());
		$this->assertTrue($db->insert($table, array(
			'id' => 13,
			'name' => 'Nested',
			'note' => NULL,
			'status' => 'active'
		)));
		$this->assertTrue($db->trans_rollback());
		$this->assertTrue($db->trans_active());
		$this->assertSame(1, $db->from($table)->where('id', 13)->count_all_results());
		$this->assertTrue($db->trans_commit());
		$this->assertFalse($db->trans_active());

		$nested = $this->_driver();
		$this->assertSame(1, $nested->from($table)->where('id', 13)->count_all_results());
		$nested->close();

		$this->assertTrue($db->trans_begin());
		$this->assertFalse($db->insert($table, array(
			'id' => 1,
			'name' => 'Duplicate',
			'note' => NULL,
			'status' => 'active'
		)));
		$this->assertFalse($db->trans_complete());
		$this->assertFalse($db->trans_active());
		$this->assertSame(1, $db->from($table)->where('id', 1)->count_all_results());

		$this->assertTrue($db->trans_start());
		$this->assertTrue($db->insert($table, array(
			'id' => 14,
			'name' => 'After Failure',
			'note' => NULL,
			'status' => 'active'
		)));
		$this->assertTrue($db->trans_complete());

		$after_failure = $this->_driver();
		$this->assertSame(1, $after_failure->from($table)->where('id', 14)->count_all_results());
		$after_failure->close();
	}

	// --------------------------------------------------------------------

	protected function _driver()
	{
		$this->_require_firebird();

		$db = new CI_DB_pdo_firebird_driver($this->_firebird_config());
		$this->assertTrue($db->initialize());
		$this->connections[] = $db;

		return $db;
	}

	// --------------------------------------------------------------------

	protected function _table($suffix)
	{
		return $this->prefix.'_'.$suffix;
	}

	// --------------------------------------------------------------------

	protected function _create_table($db, $table)
	{
		$this->tables[] = $table;

		$forge = new CI_DB_pdo_firebird_forge($db);
		$forge->add_field(array(
			'id' => array('type' => 'INTEGER', 'null' => FALSE),
			'name' => array('type' => 'VARCHAR', 'constraint' => 40, 'null' => FALSE),
			'note' => array('type' => 'VARCHAR', 'constraint' => 80, 'null' => TRUE),
			'status' => array('type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active', 'null' => FALSE)
		));
		$forge->add_key('id', TRUE);
		$this->assertTrue($forge->create_table($table));

		return $forge;
	}

	// --------------------------------------------------------------------

	protected function _firebird_settings()
	{
		$host = getenv('CI_FIREBIRD_HOST');
		$host = ($host === FALSE OR $host === '') ? '127.0.0.1' : $host;
		$port = getenv('CI_FIREBIRD_PORT');
		$port = ($port === FALSE OR $port === '') ? 3050 : (int) $port;
		$database = getenv('CI_FIREBIRD_DATABASE');
		$database = ($database === FALSE OR $database === '')
			? '/var/lib/firebird/data/ci_test.fdb'
			: $database;
		$username = getenv('CI_FIREBIRD_USERNAME');
		$username = ($username === FALSE OR $username === '') ? 'SYSDBA' : $username;
		$password = getenv('CI_FIREBIRD_PASSWORD');
		$password = ($password === FALSE OR $password === '') ? 'masterkey' : $password;
		$charset = getenv('CI_FIREBIRD_CHARSET');
		$charset = ($charset === FALSE OR $charset === '') ? 'UTF8' : $charset;

		return array($host, $port, $database, $username, $password, $charset);
	}

	// --------------------------------------------------------------------

	protected function _firebird_config()
	{
		list($host, $port, $database, $username, $password, $charset) = $this->_firebird_settings();

		return array(
			'dsn' => 'firebird:dbname='.$host.'/'.$port.':'.$database.';charset='.$charset,
			'username' => $username,
			'password' => $password,
			'dbdriver' => 'pdo',
			'subdriver' => 'firebird',
			'char_set' => 'utf8',
			'db_debug' => FALSE,
			'pconnect' => FALSE,
			'dbprefix' => '',
			'swap_pre' => ''
		);
	}

	// --------------------------------------------------------------------

	protected function _require_firebird()
	{
		if ( ! class_exists('PDO') OR ! in_array('firebird', PDO::getAvailableDrivers(), TRUE))
		{
			$this->markTestSkipped('PDO Firebird driver is not available.');
		}

		list($host, $port) = $this->_firebird_settings();

		$socket = @fsockopen($host, $port, $errno, $errstr, 1.0);
		if ( ! is_resource($socket))
		{
			$this->markTestSkipped('Firebird server is not reachable at '.$host.':'.$port.'.');
		}
		fclose($socket);
	}
}
