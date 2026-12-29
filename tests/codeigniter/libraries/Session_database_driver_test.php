<?php

require_once SYSTEM_PATH.'libraries/Session/CI_Session_driver_interface.php';
require_once SYSTEM_PATH.'libraries/Session/Session_driver.php';
require_once SYSTEM_PATH.'libraries/Session/drivers/Session_database_driver.php';

class Session_database_driver_test_Driver extends CI_Session_database_driver {

	public $cookie_destroyed = 0;

	protected function _cookie_destroy()
	{
		$this->cookie_destroyed++;
		return TRUE;
	}
}

class Session_database_driver_test extends CI_TestCase {

	protected $_table;

	protected $_remote_addr;

	public function set_up()
	{
		$db = Mock_Database_Schema_Skeleton::init(DB_DRIVER);
		$this->ci_instance_var('db', $db);

		$this->_remote_addr = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : NULL;
		$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
		$this->_table = 'ci_sessions_'.substr(md5(uniqid('', TRUE)), 0, 12);

		$forge = Mock_Database_Schema_Skeleton::$forge;
		$forge->add_field(array(
			'id' => array('type' => 'VARCHAR', 'constraint' => 128),
			'ip_address' => array('type' => 'VARCHAR', 'constraint' => 45),
			'timestamp' => array('type' => 'INTEGER'),
			'data' => array('type' => 'TEXT')
		));
		$forge->add_key('id', TRUE);
		$this->assertTrue($forge->create_table($this->_table, TRUE));
	}

	// --------------------------------------------------------------------

	public function tear_down()
	{
		if (Mock_Database_Schema_Skeleton::$forge !== NULL && $this->_table !== NULL)
		{
			Mock_Database_Schema_Skeleton::$forge->drop_table($this->_table, TRUE);
		}

		if (Mock_Database_Schema_Skeleton::$db !== NULL)
		{
			Mock_Database_Schema_Skeleton::$db->close();
		}

		Mock_Database_Schema_Skeleton::$db = NULL;
		Mock_Database_Schema_Skeleton::$forge = NULL;
		Mock_Database_Schema_Skeleton::$driver = NULL;

		if ($this->_remote_addr === NULL)
		{
			unset($_SERVER['REMOTE_ADDR']);
		}
		else
		{
			$_SERVER['REMOTE_ADDR'] = $this->_remote_addr;
		}
	}

	// --------------------------------------------------------------------

	protected function _success()
	{
		return is_php('7') ? TRUE : 0;
	}

	// --------------------------------------------------------------------

	protected function _failure()
	{
		return is_php('7') ? FALSE : -1;
	}

	// --------------------------------------------------------------------

	protected function _driver($match_ip = FALSE)
	{
		$params = array(
			'save_path' => $this->_table,
			'match_ip' => $match_ip,
			'expiration' => 7200,
			'cookie_name' => 'ci_session',
			'cookie_path' => '/',
			'cookie_domain' => '',
			'cookie_secure' => FALSE,
			'cookie_samesite' => 'Lax'
		);

		return new Session_database_driver_test_Driver($params);
	}

	// --------------------------------------------------------------------

	protected function _row($id)
	{
		return Mock_Database_Schema_Skeleton::$db
			->where('id', $id)
			->get($this->_table)
			->row();
	}

	// --------------------------------------------------------------------

	protected function _stored_data($data)
	{
		$db = Mock_Database_Schema_Skeleton::$db;
		$driver = $db->dbdriver.(empty($db->subdriver) ? '' : '_'.$db->subdriver);

		return in_array($driver, array('postgre', 'pdo_pgsql'), TRUE)
			? base64_encode($data)
			: $data;
	}

	// --------------------------------------------------------------------

	public function test_session_database_driver_lifecycle()
	{
		$driver = $this->_driver();

		$this->assertSame($this->_success(), $driver->open($this->_table, 'ci_session'));
		$this->assertSame('', $driver->read('session-one'));
		$this->assertSame($this->_success(), $driver->write('session-one', 'first-data'));

		$row = $this->_row('session-one');
		$this->assertNotNull($row);
		$this->assertSame($this->_stored_data('first-data'), $row->data);
		$this->assertSame('127.0.0.1', $row->ip_address);

		$first_timestamp = (int) $row->timestamp;
		$this->assertSame('first-data', $driver->read('session-one'));
		$this->assertTrue($driver->validateId('session-one'));
		$this->assertFalse($driver->validateId('missing-session'));

		// Writing unchanged data only refreshes the timestamp.
		$driver->write('session-one', 'first-data');
		$row = $this->_row('session-one');
		$this->assertSame($this->_stored_data('first-data'), $row->data);
		$this->assertTrue((int) $row->timestamp >= $first_timestamp);

		$this->assertSame($this->_success(), $driver->write('session-one', 'updated-data'));
		$this->assertSame($this->_stored_data('updated-data'), $this->_row('session-one')->data);
		$this->assertSame('updated-data', $driver->read('session-one'));

		// ID regeneration inserts a new row while keeping the driver lock.
		$this->assertSame($this->_success(), $driver->write('session-two', 'regenerated-data'));
		$new_row = $this->_row('session-two');
		$this->assertNotNull($new_row);
		$this->assertSame($this->_stored_data('regenerated-data'), $new_row->data);

		$before = (int) $new_row->timestamp;
		$this->assertTrue($driver->updateTimestamp('session-two', 'unused'));
		$after_row = $this->_row('session-two');
		$this->assertSame($this->_stored_data('regenerated-data'), $after_row->data);
		$this->assertTrue((int) $after_row->timestamp >= $before);

		// Garbage collection removes only expired sessions.
		Mock_Database_Schema_Skeleton::$db->insert($this->_table, array(
			'id' => 'expired-session',
			'ip_address' => '127.0.0.1',
			'timestamp' => time() - 7200,
			'data' => 'expired'
		));
		$this->assertSame($this->_success(), $driver->gc(3600));
		$this->assertNull($this->_row('expired-session'));
		$this->assertNotNull($this->_row('session-two'));

		$this->assertSame($this->_success(), $driver->destroy('session-two'));
		$this->assertSame(1, $driver->cookie_destroyed);
		$this->assertNull($this->_row('session-two'));
		$this->assertSame($this->_success(), $driver->close());
		$this->assertSame($this->_failure(), $driver->write('session-two', 'after-close'));
	}

	// --------------------------------------------------------------------

	public function test_session_database_driver_match_ip_isolation()
	{
		$driver = $this->_driver(TRUE);
		$driver->open($this->_table, 'ci_session');
		$this->assertSame('', $driver->read('session-ip'));
		$this->assertSame($this->_success(), $driver->write('session-ip', 'ip-data'));

		$_SERVER['REMOTE_ADDR'] = '10.0.0.5';
		$other = $this->_driver(TRUE);
		$other->open($this->_table, 'ci_session');

		$this->assertSame('', $other->read('session-ip'));
		$this->assertFalse($other->validateId('session-ip'));
		$this->assertSame($this->_stored_data('ip-data'), $this->_row('session-ip')->data);

		// A client with the same IP can update and validate the row.
		$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
		$matching = $this->_driver(TRUE);
		$matching->open($this->_table, 'ci_session');
		$this->assertTrue($matching->validateId('session-ip'));
		$this->assertSame('ip-data', $matching->read('session-ip'));
		$this->assertSame($this->_success(), $matching->write('session-ip', 'updated-ip-data'));
		$this->assertSame($this->_stored_data('updated-ip-data'), $this->_row('session-ip')->data);

		$other->close();
		$matching->close();
		$driver->close();
	}

	// --------------------------------------------------------------------

	public function test_session_database_driver_constructor_validation()
	{
		$params = array('save_path' => $this->_table, 'match_ip' => FALSE);
		$db = Mock_Database_Schema_Skeleton::$db;

		$pconnect = $db->pconnect;
		$cache_on = $db->cache_on;
		$db->pconnect = TRUE;

		try
		{
			$params = array('save_path' => $this->_table, 'match_ip' => FALSE);
			$driver = new CI_Session_database_driver($params);
			$this->fail('Expected persistent connection exception.');
		}
		catch (Exception $e)
		{
			$this->assertSame('Configured database connection is persistent. Aborting.', $e->getMessage());
		}

		$db->pconnect = $pconnect;
		$db->cache_on = TRUE;

		try
		{
			$params = array('save_path' => $this->_table, 'match_ip' => FALSE);
			$driver = new CI_Session_database_driver($params);
			$this->fail('Expected cache enabled exception.');
		}
		catch (Exception $e)
		{
			$this->assertSame('Configured database connection has cache enabled. Aborting.', $e->getMessage());
		}

		$db->cache_on = $cache_on;

		$original_db = $db;
		$this->ci_instance_var('db', new stdClass());

		try
		{
			$params = array('save_path' => $this->_table, 'match_ip' => FALSE);
			$driver = new CI_Session_database_driver($params);
			$this->fail('Expected query builder exception.');
		}
		catch (Exception $e)
		{
			$this->assertSame('Query Builder not enabled for the configured database. Aborting.', $e->getMessage());
		}

		$this->ci_instance_var('db', $original_db);
	}
}
