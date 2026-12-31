<?php

if ( ! class_exists('CI_DB_result', FALSE))
{
	require_once SYSTEM_PATH.'database/DB_result.php';
}

require_once SYSTEM_PATH.'database/drivers/mysqli/mysqli_result.php';

class DB_mysqli_result_test_Row {

	public $id;
	public $name;
}

class DB_mysqli_result_test_Fake_Result {

	public $num_rows = 2;
	public $field_count = 3;
	public $field_names = array('id', 'name', 'email');
	public $field_objects = array();
	public $rows = array();
	public $field_pointer = 0;
	public $field_seek_calls = array();
	public $row_pointer = 0;
	public $data_seek_calls = array();
	public $free_calls = 0;

	public function __construct()
	{
		$this->rows = array(
			array('id' => 1, 'name' => 'Alice'),
			array('id' => 2, 'name' => 'Bob')
		);
	}

	public function field_seek($offset)
	{
		$this->field_seek_calls[] = $offset;
		$this->field_pointer = $offset;
		return TRUE;
	}

	public function fetch_field()
	{
		if ($this->field_pointer >= count($this->field_names))
		{
			return FALSE;
		}

		$field = new stdClass();
		$field->name = $this->field_names[$this->field_pointer];
		$this->field_pointer++;
		return $field;
	}

	public function fetch_fields()
	{
		return $this->field_objects;
	}

	public function free()
	{
		$this->free_calls++;
	}

	public function data_seek($n)
	{
		$this->data_seek_calls[] = $n;
		if ($n < 0 OR $n >= count($this->rows))
		{
			return FALSE;
		}

		$this->row_pointer = $n;
		return TRUE;
	}

	public function fetch_assoc()
	{
		if ($this->row_pointer >= count($this->rows))
		{
			return NULL;
		}

		$row = $this->rows[$this->row_pointer];
		$this->row_pointer++;
		return $row;
	}

	public function fetch_object($class_name = 'stdClass')
	{
		if ($this->row_pointer >= count($this->rows))
		{
			return NULL;
		}

		$row = $this->rows[$this->row_pointer];
		$this->row_pointer++;
		if ($class_name === 'stdClass')
		{
			return (object) $row;
		}

		$object = new $class_name();
		foreach ($row as $key => $value)
		{
			$object->$key = $value;
		}
		return $object;
	}
}

class DB_mysqli_result_test_Exposed_Result extends CI_DB_mysqli_result {

	public function fetch_assoc()
	{
		return $this->_fetch_assoc();
	}

	public function fetch_object($class_name = 'stdClass')
	{
		return $this->_fetch_object($class_name);
	}
}

class DB_mysqli_result_test extends CI_TestCase {

	protected function _result($fake = NULL)
	{
		if ( ! extension_loaded('mysqli'))
		{
			$this->markTestSkipped('The mysqli extension is not available.');
		}

		require_once SYSTEM_PATH.'database/drivers/mysqli/mysqli_result.php';
		$fake = ($fake === NULL) ? new DB_mysqli_result_test_Fake_Result() : $fake;
		$driver = new stdClass();
		$driver->conn_id = 'connection';
		$driver->result_id = $fake;

		return array(new DB_mysqli_result_test_Exposed_Result($driver), $fake);
	}

	// --------------------------------------------------------------------

	public function test_num_rows_num_fields_and_list_fields()
	{
		list($result, $fake) = $this->_result();

		$this->assertSame(2, $result->num_rows());
		$fake->num_rows = 5;
		$this->assertSame(2, $result->num_rows());
		$this->assertSame(3, $result->num_fields());
		$this->assertSame(array('id', 'name', 'email'), $result->list_fields());
		$this->assertSame(array(0), $fake->field_seek_calls);
	}

	// --------------------------------------------------------------------

	public function test_field_data_maps_metadata_and_primary_key()
	{
		list($result, $fake) = $this->_result();

		$id = new stdClass();
		$id->name = 'id';
		$id->type = MYSQLI_TYPE_LONG;
		$id->max_length = 11;
		$id->flags = MYSQLI_PRI_KEY_FLAG;
		$id->def = NULL;

		$name = new stdClass();
		$name->name = 'name';
		$name->type = MYSQLI_TYPE_VAR_STRING;
		$name->max_length = 50;
		$name->flags = 0;
		$name->def = 'guest';

		$created = new stdClass();
		$created->name = 'created_at';
		$created->type = MYSQLI_TYPE_DATETIME;
		$created->max_length = 19;
		$created->flags = 0;
		$created->def = NULL;

		$fake->field_objects = array($id, $name, $created);
		$fields = $result->field_data();
		$this->assertCount(3, $fields);
		$this->assertSame('id', $fields[0]->name);
		$this->assertSame('int', $fields[0]->type);
		$this->assertSame(11, $fields[0]->max_length);
		$this->assertSame((int) MYSQLI_PRI_KEY_FLAG, $fields[0]->primary_key);
		$this->assertNull($fields[0]->default);
		$this->assertSame('name', $fields[1]->name);
		$this->assertSame('varchar', $fields[1]->type);
		$this->assertSame(50, $fields[1]->max_length);
		$this->assertSame(0, $fields[1]->primary_key);
		$this->assertSame('guest', $fields[1]->default);
		$this->assertSame('created_at', $fields[2]->name);
		$this->assertSame('datetime', $fields[2]->type);

		$fake->field_objects = array();
		$this->assertSame(array(), $result->field_data());
	}

	// --------------------------------------------------------------------

	public function test_result_conversions_data_seek_and_fetch_helpers()
	{
		list($result, $fake) = $this->_result();

		$this->assertSame(
			array(
				array('id' => 1, 'name' => 'Alice'),
				array('id' => 2, 'name' => 'Bob')
			),
			$result->result_array()
		);
		$this->assertSame(array(), $fake->data_seek_calls);

		list($objects_result, $objects_fake) = $this->_result();
		$objects = $objects_result->result_object();
		$this->assertCount(2, $objects);
		$this->assertInstanceOf('stdClass', $objects[0]);
		$this->assertSame('Alice', $objects[0]->name);
		$this->assertSame(2, $objects_fake->row_pointer);
		$this->assertSame(array(), $objects_fake->data_seek_calls);

		list($custom_result) = $this->_result();
		$custom = $custom_result->custom_result_object('DB_mysqli_result_test_Row');
		$this->assertCount(2, $custom);
		$this->assertInstanceOf('DB_mysqli_result_test_Row', $custom[1]);
		$this->assertSame('Bob', $custom[1]->name);

		list($helpers_result, $helpers_fake) = $this->_result();
		$first = $helpers_result->fetch_assoc();
		$this->assertSame(array('id' => 1, 'name' => 'Alice'), $first);
		$second = $helpers_result->fetch_assoc();
		$this->assertSame(array('id' => 2, 'name' => 'Bob'), $second);
		$this->assertNull($helpers_result->fetch_assoc());

		$helpers_fake->row_pointer = 0;
		$object = $helpers_result->fetch_object();
		$this->assertInstanceOf('stdClass', $object);
		$this->assertSame(1, $object->id);
		$custom_object = $helpers_result->fetch_object('DB_mysqli_result_test_Row');
		$this->assertInstanceOf('DB_mysqli_result_test_Row', $custom_object);
		$this->assertSame('Bob', $custom_object->name);
		$this->assertNull($helpers_result->fetch_object());
	}

	// --------------------------------------------------------------------

	public function test_data_seek_success_failure_and_free_result_idempotence()
	{
		list($result, $fake) = $this->_result();

		$this->assertTrue($result->data_seek(1));
		$this->assertFalse($result->data_seek(99));
		$this->assertSame(array(1, 99), $fake->data_seek_calls);
		$this->assertSame(array('id' => 2, 'name' => 'Bob'), $result->fetch_assoc());
		$this->assertNull($result->fetch_object());

		$result->free_result();
		$this->assertSame(1, $fake->free_calls);
		$this->assertFalse($result->result_id);
		$result->free_result();
		$this->assertSame(1, $fake->free_calls);
	}
}
