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

	// --------------------------------------------------------------------

	public function test_drop_column_driver_support()
	{
		$table = 'forge_column_drop';
		$db = Mock_Database_Schema_Skeleton::$db;
		$this->forge->drop_table($table, TRUE);

		$this->forge->add_field(array(
			'id' => array('type' => 'INTEGER', 'constraint' => 9),
			'keep_col' => array('type' => 'VARCHAR', 'constraint' => 20),
			'drop_col' => array('type' => 'VARCHAR', 'constraint' => 20)
		));
		$this->assertTrue($this->forge->create_table($table, TRUE));

		if (strpos(DB_DRIVER, 'sqlite') !== FALSE)
		{
			$this->assertFalse($this->forge->drop_column($table, 'drop_col'));
			$this->assertTrue($db->field_exists('drop_col', $table));
		}
		else
		{
			$this->assertTrue($this->forge->drop_column($table, 'drop_col'));
			$this->assertFalse($db->field_exists('drop_col', $table));
			$this->assertTrue($db->field_exists('keep_col', $table));
		}

		$this->forge->drop_table($table, TRUE);
	}

	// --------------------------------------------------------------------

	public function test_modify_column_driver_support()
	{
		$table = 'forge_column_modify';
		$db = Mock_Database_Schema_Skeleton::$db;
		$this->forge->drop_table($table, TRUE);

		$this->forge->add_field(array(
			'id' => array('type' => 'INTEGER', 'constraint' => 9),
			'title' => array('type' => 'VARCHAR', 'constraint' => 20)
		));
		$this->assertTrue($this->forge->create_table($table, TRUE));

		if (strpos(DB_DRIVER, 'sqlite') !== FALSE)
		{
			$this->assertFalse($this->forge->modify_column($table, array(
				'title' => array('type' => 'VARCHAR', 'constraint' => 100)
			)));
			$this->assertTrue($db->field_exists('title', $table));
		}
		else
		{
			$this->assertTrue($db->insert($table, array('id' => 1, 'title' => 'short')));

			$this->assertTrue($this->forge->modify_column($table, array(
				'title' => array('type' => 'VARCHAR', 'constraint' => 100)
			)));

			$row = $db->where('id', 1)->get($table)->row();
			$this->assertSame('short', $row->title);
			$this->assertTrue($db->insert($table, array('id' => 2, 'title' => str_repeat('x', 80))));

			if (strpos(DB_DRIVER, 'pgsql') !== FALSE OR strpos(DB_DRIVER, 'postgre') !== FALSE)
			{
				$this->assertFalse($this->forge->modify_column($table, 'title VARCHAR(50)'));
			}
		}

		$this->forge->drop_table($table, TRUE);
	}

	// --------------------------------------------------------------------

	public function test_process_indexes_base_and_mysql_shapes()
	{
		$db = Mock_Database_Schema_Skeleton::$db;
		$table = 'forge_indexed';
		$this->forge->fields = array(
			'id' => array('type' => 'INT'),
			'name' => array('type' => 'VARCHAR', 'constraint' => 40)
		);
		$this->forge->keys = array(
			'name',
			'missing_column',
			array('id', 'missing_column'),
			array('id', 'name')
		);

		$result = $this->_invoke_forge('_process_indexes', array($table));
		$escaped_columns = implode(', ', $db->escape_identifiers(array('id', 'name')));

		if (in_array(DB_DRIVER, array('mysql', 'mysqli', 'pdo/mysql'), TRUE))
		{
			$this->assertTrue(is_string($result));
			$this->assertStringContains('KEY '.$db->escape_identifiers('name'), $result);
			$this->assertStringContains('KEY '.$db->escape_identifiers('id').' ('.$db->escape_identifiers('id').')', $result);
			$this->assertStringContains('KEY '.$db->escape_identifiers('id_name').' ('.$escaped_columns.')', $result);
			$this->assertTrue(strpos($result, 'missing_column') === FALSE);
			$this->assertSame(array(), $this->forge->keys);
		}
		else
		{
			$this->assertTrue(is_array($result));
			$this->assertCount(3, $result);
			$this->assertSame(
				'CREATE INDEX '.$db->escape_identifiers($table.'_name')
					.' ON '.$db->escape_identifiers($table)
					.' ('.$db->escape_identifiers('name').');',
				$result[0]
			);
			$this->assertSame(
				'CREATE INDEX '.$db->escape_identifiers($table.'_id')
					.' ON '.$db->escape_identifiers($table)
					.' ('.$db->escape_identifiers('id').');',
				$result[1]
			);
			$this->assertSame(
				'CREATE INDEX '.$db->escape_identifiers($table.'_id_name')
					.' ON '.$db->escape_identifiers($table)
					.' ('.$escaped_columns.');',
				$result[2]
			);
			$this->assertCount(3, $this->forge->keys);
		}

		$this->forge->fields = array();
		$this->forge->keys = array();
	}

	// --------------------------------------------------------------------

	public function test_database_lifecycle_for_sqlite_drivers()
	{
		if (strpos(DB_DRIVER, 'sqlite') === FALSE)
		{
			return;
		}

		$path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'ci_forge_'.uniqid().'.sqlite';
		@unlink($path);

		$current_db = Mock_Database_Schema_Skeleton::$db;
		$config = Mock_Database_DB::config(DB_DRIVER);
		$config = $config[DB_DRIVER];
		$config['database'] = $path;
		$config['db_debug'] = FALSE;
		if ($current_db->dbdriver === 'pdo')
		{
			$config['dsn'] = 'sqlite:'.$path;
		}

		$driver_class = 'CI_DB_'.$current_db->dbdriver
			.(empty($current_db->subdriver) ? '' : '_'.$current_db->subdriver).'_driver';
		$db = new $driver_class($config);
		$this->assertTrue($db->initialize());

		$forge_class = 'CI_DB_'.$current_db->dbdriver
			.(empty($current_db->subdriver) ? '' : '_'.$current_db->subdriver).'_forge';
		$forge = new $forge_class($db);

		$this->assertTrue($forge->create_database('ignored_name'));
		$this->assertTrue($db->query('CREATE TABLE lifecycle_check (id INTEGER)') !== FALSE);
		$this->assertTrue(file_exists($path));

		$db->data_cache['db_names'] = array($path, 'other_db');
		$this->assertTrue($forge->drop_database('ignored_name'));
		$this->assertFalse(file_exists($path));
		$this->assertSame(array(1 => 'other_db'), $db->data_cache['db_names']);
		$this->assertFalse($forge->drop_database('ignored_name'));
	}

	// --------------------------------------------------------------------

	public function test_database_guard_paths_for_non_sqlite_drivers()
	{
		if (strpos(DB_DRIVER, 'sqlite') !== FALSE)
		{
			return;
		}

		$create = new ReflectionProperty($this->forge, '_create_database');
		$create->setAccessible(TRUE);
		$drop = new ReflectionProperty($this->forge, '_drop_database');
		$drop->setAccessible(TRUE);

		$original_create = $create->getValue($this->forge);
		$original_drop = $drop->getValue($this->forge);

		try
		{
			$create->setValue($this->forge, FALSE);
			$drop->setValue($this->forge, FALSE);

			$this->assertFalse($this->forge->create_database('guard_db'));
			$this->assertFalse($this->forge->drop_database('guard_db'));
		}
		catch (Exception $e)
		{
			$create->setValue($this->forge, $original_create);
			$drop->setValue($this->forge, $original_drop);
			throw $e;
		}

		$create->setValue($this->forge, $original_create);
		$drop->setValue($this->forge, $original_drop);
	}

	// --------------------------------------------------------------------

	public function test_version_caching_and_field_metadata()
	{
		$db = Mock_Database_Schema_Skeleton::$db;
		Mock_Database_Schema_Skeleton::create_tables();

		$version = $db->version();
		$this->assertTrue(is_string($version) && $version !== '');
		$this->assertSame($version, $db->version());

		$fields = $db->field_data('job');
		$names = array();
		foreach ($fields as $field)
		{
			$names[] = $field->name;
		}
		$this->assertSame(array('id', 'name', 'description'), $names);
	}
}
