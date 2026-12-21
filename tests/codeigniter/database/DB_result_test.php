<?php

class DB_result_test_Row {
	public $id;
	public $name;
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
}
