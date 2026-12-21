<?php

class DB_forge_test extends CI_TestCase {

	protected $forge;

	public function set_up()
	{
		Mock_Database_Schema_Skeleton::init(DB_DRIVER);
		$this->forge = Mock_Database_Schema_Skeleton::$forge;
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

	protected function _invoke_attr_default(array $attributes, array $field = array())
	{
		$method = new ReflectionMethod($this->forge, '_attr_default');
		$method->setAccessible(TRUE);

		$args = array(&$attributes, &$field);
		$method->invokeArgs($this->forge, $args);

		return array($attributes, $field);
	}

	// --------------------------------------------------------------------

	public function test_attr_default_current_timestamp_whitelisted()
	{
		list($attributes, $field) = $this->_invoke_attr_default(array(
			'TYPE' => 'TIMESTAMP',
			'DEFAULT' => 'CURRENT_TIMESTAMP'
		));

		$this->assertSame(' DEFAULT CURRENT_TIMESTAMP', $field['default']);
		$this->assertArrayNotHasKey('NULL', $attributes);
	}

	// --------------------------------------------------------------------

	public function test_attr_default_date_time_synonyms_whitelisted()
	{
		list($attributes, $field) = $this->_invoke_attr_default(array(
			'TYPE' => 'DATETIME',
			'DEFAULT' => 'SYSTIMESTAMP'
		));
		$this->assertSame(' DEFAULT SYSTIMESTAMP', $field['default']);

		list($attributes, $field) = $this->_invoke_attr_default(array(
			'TYPE' => 'DATE',
			'DEFAULT' => 'CURRENT_DATE'
		));
		$this->assertSame(' DEFAULT CURRENT_DATE', $field['default']);

		list($attributes, $field) = $this->_invoke_attr_default(array(
			'TYPE' => 'TIME',
			'DEFAULT' => 'CURRENT_TIME'
		));
		$this->assertSame(' DEFAULT CURRENT_TIME', $field['default']);
	}

	// --------------------------------------------------------------------

	public function test_attr_default_non_date_field_is_escaped()
	{
		list($attributes, $field) = $this->_invoke_attr_default(array(
			'TYPE' => 'VARCHAR',
			'DEFAULT' => 'CURRENT_TIMESTAMP'
		));

		$this->assertSame(" DEFAULT 'CURRENT_TIMESTAMP'", $field['default']);
	}

	// --------------------------------------------------------------------

	public function test_attr_default_date_field_with_non_date_value_is_escaped()
	{
		list($attributes, $field) = $this->_invoke_attr_default(array(
			'TYPE' => 'TIMESTAMP',
			'DEFAULT' => 'plain value'
		));

		$this->assertSame(" DEFAULT 'plain value'", $field['default']);
	}

	// --------------------------------------------------------------------

	public function test_attr_default_null()
	{
		list($attributes, $field) = $this->_invoke_attr_default(array(
			'TYPE' => 'VARCHAR',
			'DEFAULT' => NULL
		));

		$this->assertSame(' DEFAULT NULL', $field['default']);
		$this->assertTrue($attributes['NULL']);
		$this->assertSame(' NULL', $field['null']);
	}

	// --------------------------------------------------------------------

	public function test_attr_default_without_default_key()
	{
		list($attributes, $field) = $this->_invoke_attr_default(array(
			'TYPE' => 'VARCHAR'
		), array('type' => 'VARCHAR'));

		$this->assertSame(array('type' => 'VARCHAR'), $field);
	}

	// --------------------------------------------------------------------

	public function test_attr_default_disabled()
	{
		$reflection = new ReflectionClass($this->forge);
		$default = $reflection->getProperty('_default');
		$default->setAccessible(TRUE);
		$original = $default->getValue($this->forge);

		try
		{
			$default->setValue($this->forge, FALSE);
			list($attributes, $field) = $this->_invoke_attr_default(array(
				'TYPE' => 'VARCHAR',
				'DEFAULT' => 'value'
			), array('type' => 'VARCHAR'));

			$this->assertSame(array('type' => 'VARCHAR'), $field);
		}
		catch (Exception $e)
		{
			$default->setValue($this->forge, $original);
			throw $e;
		}

		$default->setValue($this->forge, $original);
	}

	// --------------------------------------------------------------------

	protected function _invoke_forge($method_name, array $args = array())
	{
		$method = new ReflectionMethod($this->forge, $method_name);
		$method->setAccessible(TRUE);

		return $method->invokeArgs($this->forge, $args);
	}

	// --------------------------------------------------------------------

	public function test_add_field_id_shorthand_and_literal()
	{
		$this->forge->fields = array();
		$this->forge->keys = array();
		$this->forge->primary_keys = array();

		$this->forge->add_field('id');
		$this->assertSame(
			array('type' => 'INT', 'constraint' => 9, 'auto_increment' => TRUE),
			$this->forge->fields['id']
		);
		$this->assertSame(array('id'), $this->forge->primary_keys);

		$this->forge->add_field('created_at DATETIME');
		$this->assertTrue(in_array('created_at DATETIME', $this->forge->fields, TRUE));

		$this->forge->add_field(array(
			'name' => array('type' => 'VARCHAR', 'constraint' => 40)
		));
		$this->assertSame(
			array('type' => 'VARCHAR', 'constraint' => 40),
			$this->forge->fields['name']
		);
	}

	// --------------------------------------------------------------------

	public function test_add_key_composite_primary_and_regular_index()
	{
		$this->forge->fields = array(
			'a' => array('type' => 'INT'),
			'b' => array('type' => 'INT'),
			'c' => array('type' => 'INT')
		);
		$this->forge->keys = array();
		$this->forge->primary_keys = array();

		$this->forge->add_key(array('a', 'b'), TRUE);
		$this->forge->add_key('c');
		$this->forge->add_key(array('b', 'c'));

		$this->assertSame(array('a', 'b'), $this->forge->primary_keys);
		$this->assertSame(array('c', array('b', 'c')), $this->forge->keys);
	}

	// --------------------------------------------------------------------

	public function test_process_fields_attributes_and_skipped_fields()
	{
		$this->forge->fields = array(
			'name' => array(
				'type' => 'VARCHAR',
				'constraint' => 50,
				'null' => TRUE,
				'default' => 'guest',
				'unique' => TRUE
			),
			'label' => array(
				'type' => 'VARCHAR',
				'constraint' => 30,
				'null' => FALSE
			),
			'created_at' => array(
				'type' => 'DATETIME',
				'default' => 'CURRENT_TIMESTAMP'
			),
			'without_type' => array(
				'constraint' => 10
			),
			0 => 'literal_column INT'
		);

		$fields = $this->_invoke_forge('_process_fields', array(TRUE));

		$by_name = array();
		$literal_found = FALSE;
		foreach ($fields as $field)
		{
			if (isset($field['name']))
			{
				$by_name[$field['name']] = $field;
			}
			elseif (isset($field['_literal']) && $field['_literal'] === 'literal_column INT')
			{
				$literal_found = TRUE;
			}
		}

		$this->assertArrayNotHasKey('without_type', $by_name);
		$this->assertTrue($literal_found);
		$this->assertSame('VARCHAR', $by_name['name']['type']);
		$this->assertSame('(50)', $by_name['name']['length']);
		$this->assertSame(" DEFAULT 'guest'", $by_name['name']['default']);
		$this->assertSame(' UNIQUE', $by_name['name']['unique']);
		$this->assertSame(' NOT NULL', $by_name['label']['null']);
		$this->assertSame(' DEFAULT CURRENT_TIMESTAMP', $by_name['created_at']['default']);
	}

	// --------------------------------------------------------------------

	public function test_process_primary_keys_ignores_unknown_fields()
	{
		$this->forge->fields = array(
			'id' => array('type' => 'INT'),
			'slug' => array('type' => 'VARCHAR', 'constraint' => 40)
		);
		$this->forge->primary_keys = array('id', 'missing', 'slug');

		$sql = $this->_invoke_forge('_process_primary_keys', array('items'));

		$db = Mock_Database_Schema_Skeleton::$db;
		$escaped_columns = $db->escape_identifiers(array('id', 'slug'));
		$expected = ",\n\tCONSTRAINT ".$db->escape_identifiers('pk_items')
			.' PRIMARY KEY('.implode(', ', $escaped_columns).')';

		$this->assertSame($expected, $sql);
	}

	// --------------------------------------------------------------------

	public function test_table_lifecycle_with_keys_and_column()
	{
		$table = 'forge_items';
		$renamed = 'forge_items_renamed';

		$this->forge->drop_table($table, TRUE);
		$this->forge->drop_table($renamed, TRUE);

		$this->forge->add_field(array(
			'id' => array('type' => 'INTEGER', 'constraint' => 10),
			'name' => array('type' => 'VARCHAR', 'constraint' => 50, 'null' => FALSE),
			'status' => array('type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active')
		));
		$this->forge->add_key('id', TRUE);
		$this->forge->add_key('name');

		$this->assertTrue($this->forge->create_table($table, TRUE));

		$db = Mock_Database_Schema_Skeleton::$db;
		$this->assertTrue($db->table_exists($table));
		$this->assertSame(array('id', 'name', 'status'), $db->list_fields($table));

		$this->assertTrue($db->insert($table, array('id' => 1, 'name' => 'Alpha')));
		$row = $db->where('id', 1)->get($table)->row();
		$this->assertNotNull($row);
		$this->assertSame('Alpha', $row->name);
		$this->assertSame('active', $row->status);

		$this->assertTrue($this->forge->add_column($table, array(
			'notes' => array('type' => 'VARCHAR', 'constraint' => 100, 'null' => TRUE)
		)));
		$this->assertTrue($db->field_exists('notes', $table));

		$this->assertTrue($this->forge->rename_table($table, $renamed));
		$this->assertFalse($db->table_exists($table));
		$this->assertTrue($db->table_exists($renamed));

		$this->assertTrue($this->forge->drop_table($renamed));
		$this->assertFalse($db->table_exists($renamed));
	}
}
