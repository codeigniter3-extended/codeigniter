<?php

class DB_result_test_Row {
	public $id;
	public $name;
}

class DB_result_test_Base_Result extends CI_DB_result {
	public function fetch_assoc()
	{
		return $this->_fetch_assoc();
	}

	public function fetch_object($class_name = 'stdClass')
	{
		return $this->_fetch_object($class_name);
	}
}

class DB_result_test extends CI_TestCase {

	/**
	 * @var object Database/Query Builder holder
	 */
	protected $db;

	public function set_up()
	{
		$this->db = Mock_Database_Schema_Skeleton::init(DB_DRIVER);

		Mock_Database_Schema_Skeleton::create_tables();
		Mock_Database_Schema_Skeleton::create_data();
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

	// ------------------------------------------------------------------------

	public function test_num_rows_and_result_conversions()
	{
		$result = $this->db->order_by('id', 'asc')->get('job');

		$this->assertInstanceOf('CI_DB_result', $result);
		$this->assertSame(4, $result->num_rows());

		$arrays = $result->result_array();
		$this->assertCount(4, $arrays);
		$this->assertSame('Developer', $arrays[0]['name']);

		$objects = $result->result('object');
		$this->assertCount(4, $objects);
		$this->assertInstanceOf('stdClass', $objects[0]);
		$this->assertSame('Developer', $objects[0]->name);

		$this->assertSame($arrays, $result->result('array'));
	}

	// ------------------------------------------------------------------------

	public function test_result_field_metadata()
	{
		$result = $this->db->select('id, name')->from('job')->order_by('id', 'asc')->get();

		$this->assertSame(2, $result->num_fields());
		$this->assertSame(array('id', 'name'), $result->list_fields());

		$fields = $result->field_data();
		$this->assertCount(2, $fields);
		$this->assertSame('id', $fields[0]->name);
		$this->assertSame('name', $fields[1]->name);
	}

	// ------------------------------------------------------------------------

	public function test_row_by_column_name_and_index()
	{
		$result = $this->db->select('id, name')->from('job')->order_by('id', 'asc')->get();

		$this->assertSame('Developer', $result->row('name'));
		$this->assertEquals('1', $result->row('id'));
		$this->assertNull($result->row('missing_column'));

		$row = $result->row(2, 'array');
		$this->assertSame('Accountant', $row['name']);

		$object = $result->row(3, 'object');
		$this->assertInstanceOf('stdClass', $object);
		$this->assertSame('Musician', $object->name);
	}

	// ------------------------------------------------------------------------

	public function test_row_navigation()
	{
		$result = $this->db->select('id')->from('job')->order_by('id', 'asc')->get();

		$first = $result->first_row('array');
		$this->assertEquals('1', $first['id']);

		$last = $result->last_row('array');
		$this->assertEquals('4', $last['id']);

		$next = $result->next_row('array');
		$this->assertEquals('2', $next['id']);

		$next = $result->next_row('array');
		$this->assertEquals('3', $next['id']);

		$previous = $result->previous_row('array');
		$this->assertEquals('2', $previous['id']);

		$first_object = $result->first_row();
		$this->assertInstanceOf('stdClass', $first_object);
		$this->assertEquals('1', $first_object->id);
	}

	// ------------------------------------------------------------------------

	public function test_custom_result_objects()
	{
		$result = $this->db->select('id, name')->from('job')->order_by('id', 'asc')->get();

		$rows = $result->result('DB_result_test_Row');
		$this->assertCount(4, $rows);
		$this->assertInstanceOf('DB_result_test_Row', $rows[0]);
		$this->assertSame('Developer', $rows[0]->name);

		$row = $result->row(1, 'DB_result_test_Row');
		$this->assertInstanceOf('DB_result_test_Row', $row);
		$this->assertSame('Politician', $row->name);

		$again = $result->custom_row_object(2, 'DB_result_test_Row');
		$this->assertSame('Accountant', $again->name);
	}

	// ------------------------------------------------------------------------

	public function test_set_row()
	{
		$result = $this->db->select('id, name')->from('job')->order_by('id', 'asc')->get();

		$result->set_row('name', 'Updated');
		$this->assertSame('Updated', $result->row('name'));

		$result->set_row(array('id' => 99, 'name' => 'Batch'));
		$this->assertEquals('99', $result->row('id'));
		$this->assertSame('Batch', $result->row('name'));

		$result->set_row('', 'Ignored');
		$result->set_row('new_column', NULL);
		$this->assertNull($result->row('new_column'));
	}

	// ------------------------------------------------------------------------

	public function test_unbuffered_row()
	{
		$result = $this->db->select('id, name')->from('job')->order_by('id', 'asc')->get();

		$row = $result->unbuffered_row('array');
		$this->assertSame('Developer', $row['name']);

		$object = $result->unbuffered_row('object');
		$this->assertInstanceOf('stdClass', $object);
		$this->assertSame('Politician', $object->name);
	}

	// ------------------------------------------------------------------------

	public function test_empty_result_helpers()
	{
		$result = $this->db->where('id', 999)->get('job');

		// PDO_SQLite may report the previous statement's change count from
		// rowCount() for an empty SELECT result, so skip that assertion there.
		if ($this->db->dbdriver !== 'pdo' OR $this->db->subdriver !== 'sqlite')
		{
			$this->assertSame(0, $result->num_rows());
		}
		$this->assertSame(array(), $result->result_array());
		$this->assertSame(array(), $result->result_object());
		$this->assertNull($result->row());
		$this->assertNull($result->row(0, 'array'));
		$this->assertNull($result->first_row());
		$this->assertNull($result->last_row('array'));
		$this->assertNull($result->next_row());
		$this->assertNull($result->previous_row());
	}

	// ------------------------------------------------------------------------

	public function test_data_seek_behavior_by_driver()
	{
		$result = $this->db->select('id')->from('job')->order_by('id', 'asc')->get();
		$this->assertSame(4, $result->num_rows());

		if ($this->db->dbdriver === 'sqlite3')
		{
			$this->assertTrue($result->data_seek(0));
			$this->assertFalse($result->data_seek(1));
		}
		elseif ($this->db->dbdriver === 'pdo')
		{
			$this->assertFalse($result->data_seek(0));
			$this->assertFalse($result->data_seek(1));
		}
		else
		{
			$this->assertTrue($result->data_seek(0));
			$this->assertTrue($result->data_seek(2));
			$row = $result->unbuffered_row('array');
			$this->assertEquals('3', $row['id']);
		}
	}

	// ------------------------------------------------------------------------

	public function test_free_result_state()
	{
		$result = $this->db->select('id')->from('job')->order_by('id', 'asc')->get();
		$this->assertTrue(is_object($result->result_id) OR is_resource($result->result_id));

		$result->free_result();

		if ($this->db->dbdriver === 'sqlite3')
		{
			$this->assertNull($result->result_id);
		}
		else
		{
			$this->assertFalse($result->result_id);
		}
	}

	// ------------------------------------------------------------------------

	public function test_base_result_seek_free_and_empty_row_helpers()
	{
		$db = $this->db;
		$base = new CI_DB_result($db);
		$base->result_id = 'dummy';
		$this->assertFalse($base->data_seek(0));
		$base->free_result();
		$this->assertFalse($base->result_id);

		$result = $this->db->select('id, name')->from('job')->order_by('id', 'asc')->get();

		$first = $result->row_array();
		$this->assertSame('Developer', $first['name']);
		$third = $result->row_array(2);
		$this->assertSame('Accountant', $third['name']);
		$this->assertSame(2, $result->current_row);

		$current_object = $result->row_object(2);
		$this->assertInstanceOf('stdClass', $current_object);
		$this->assertSame('Accountant', $current_object->name);
		$this->assertSame(2, $result->current_row);

		$first_object = $result->row_object();
		$this->assertSame('Developer', $first_object->name);
		$this->assertSame(0, $result->current_row);

		$second_object = $result->row_object(1);
		$this->assertSame('Politician', $second_object->name);
		$this->assertSame(1, $result->current_row);

		$empty = $this->db->where('id', 999)->get('job');
		$this->assertNull($empty->row_array());
		$this->assertNull($empty->row_object());
	}

	// ------------------------------------------------------------------------

	public function test_custom_result_object_direct_and_from_cached_arrays()
	{
		$result = $this->db->select('id, name')->from('job')->order_by('id', 'asc')->get();

		$rows = $result->custom_result_object('DB_result_test_Row');
		$this->assertCount(4, $rows);
		$this->assertInstanceOf('DB_result_test_Row', $rows[0]);
		$this->assertSame('Developer', $rows[0]->name);
		$this->assertSame($rows, $result->custom_result_object('DB_result_test_Row'));

		$from_arrays = $this->db->select('id, name')->from('job')->order_by('id', 'asc')->get();
		$this->assertCount(4, $from_arrays->result_array());

		$array_rows = $from_arrays->custom_result_object('DB_result_test_Row');
		$this->assertCount(4, $array_rows);
		$this->assertInstanceOf('DB_result_test_Row', $array_rows[1]);
		$this->assertSame('Politician', $array_rows[1]->name);

		$empty = $this->db->where('id', 999)->get('job');
		$this->assertSame(array(), $empty->custom_result_object('DB_result_test_Row'));
	}

	// ------------------------------------------------------------------------

	public function test_out_of_range_row_indexes_return_null_without_changing_current_row()
	{
		$result = $this->db->select('id, name')->from('job')->order_by('id', 'asc')->get();

		$row = $result->row_array(2);
		$this->assertSame('Accountant', $row['name']);
		$this->assertNull($result->row_array(99));
		$this->assertNull($result->row_array(-1));
		$this->assertNull($result->row(99, 'array'));
		$this->assertSame(2, $result->current_row);
		$row = $result->row_array(2);
		$this->assertSame('Accountant', $row['name']);

		$object = $result->row_object(1);
		$this->assertSame('Politician', $object->name);
		$this->assertNull($result->row_object(4));
		$this->assertNull($result->row_object(-1));
		$this->assertNull($result->row(99));
		$this->assertSame(1, $result->current_row);
		$object = $result->row_object(1);
		$this->assertSame('Politician', $object->name);

		$custom = $result->custom_row_object(3, 'DB_result_test_Row');
		$this->assertSame('Musician', $custom->name);
		$this->assertNull($result->custom_row_object(4, 'DB_result_test_Row'));
		$this->assertNull($result->custom_row_object(-1, 'DB_result_test_Row'));
		$this->assertNull($result->row(99, 'DB_result_test_Row'));
		$this->assertSame(3, $result->current_row);
		$custom = $result->custom_row_object(3, 'DB_result_test_Row');
		$this->assertSame('Musician', $custom->name);
	}
	// ------------------------------------------------------------------------

	public function test_base_result_cached_counts_empty_custom_and_default_hooks()
	{
		$driver = new stdClass();
		$driver->conn_id = 'connection';
		$driver->result_id = 'resource';

		$base = new DB_result_test_Base_Result($driver);
		$this->assertSame('connection', $base->conn_id);
		$this->assertSame('resource', $base->result_id);
		$this->assertSame(0, $base->num_rows());

		$base->num_rows = 7;
		$this->assertSame(7, $base->num_rows());

		$arrays = new CI_DB_result($driver);
		$arrays->result_array = array(array('id' => 1), array('id' => 2));
		$this->assertSame(2, $arrays->num_rows());

		$objects = new CI_DB_result($driver);
		$objects->result_object = array((object) array('id' => 1));
		$this->assertSame(1, $objects->num_rows());

		$cached = new CI_DB_result($driver);
		$cached->result_object = array((object) array('id' => 3, 'name' => 'Cached'));
		$custom = $cached->custom_result_object('DB_result_test_Row');
		$this->assertCount(1, $custom);
		$this->assertInstanceOf('DB_result_test_Row', $custom[0]);
		$this->assertSame('Cached', $custom[0]->name);

		$empty_driver = new stdClass();
		$empty_driver->conn_id = NULL;
		$empty_driver->result_id = NULL;
		$empty = new CI_DB_result($empty_driver);
		$this->assertSame(array(), $empty->custom_result_object('DB_result_test_Row'));
		$this->assertNull($empty->custom_row_object(0, 'DB_result_test_Row'));

		$zero = new CI_DB_result($driver);
		$zero->num_rows = 0;
		$this->assertSame(array(), $zero->custom_result_object('DB_result_test_Row'));

		$this->assertSame(array(), $base->fetch_assoc());
		$object = $base->fetch_object();
		$this->assertInstanceOf('stdClass', $object);
		$custom_object = $base->fetch_object('DB_result_test_Row');
		$this->assertInstanceOf('DB_result_test_Row', $custom_object);
		$this->assertInstanceOf('DB_result_test_Row', $base->unbuffered_row('DB_result_test_Row'));

		$this->assertSame(0, $base->num_fields());
		$this->assertSame(array(), $base->list_fields());
		$this->assertSame(array(), $base->field_data());
	}

	// ------------------------------------------------------------------------

	public function test_mysqli_result_interval_type_mapping_when_available()
	{
		if ( ! extension_loaded('mysqli'))
		{
			$this->markTestSkipped('The mysqli extension is not available.');
		}

		require_once SYSTEM_PATH.'database/drivers/mysqli/mysqli_result.php';
		$method = new ReflectionMethod('CI_DB_mysqli_result', '_get_field_type');
		if (PHP_VERSION_ID < 80100) { $method->setAccessible(TRUE); }

		if (defined('MYSQLI_TYPE_INTERVAL'))
		{
			$this->assertSame('interval', $method->invoke(NULL, constant('MYSQLI_TYPE_INTERVAL')));
		}
		else
		{
			// PHP 8.4 removed MYSQLI_TYPE_INTERVAL, which was an alias for
			// MYSQLI_TYPE_ENUM, so enum fields continue to be mapped.
			$this->assertSame('enum', $method->invoke(NULL, MYSQLI_TYPE_ENUM));
		}

		$this->assertSame(999999, $method->invoke(NULL, 999999));
	}

}
