<?php

class DB_forge_test_Fake_Db {

	public $db_debug = FALSE;
	public $dbprefix = '';
	public $char_set = 'utf8';
	public $dbcollat = 'utf8_general_ci';
	public $database = 'test_db';
	public $conn_id = NULL;
	public $data_cache = array();
	public $queries = array();
	public $query_result = TRUE;
	public $display_errors = array();
	public $display_error_swaps = array();
	public $table_exists_result = FALSE;
	public $version = '9.1';
	public $closed = 0;

	public function version()
	{
		return $this->version;
	}

	public function close()
	{
		$this->closed++;
	}

	public function query($sql)
	{
		$this->queries[] = $sql;
		return $this->query_result;
	}

	public function display_error($error = '', $swap = '')
	{
		$this->display_errors[] = $error;
		$this->display_error_swaps[] = $swap;
		return 'display_error:'.$error;
	}

	public function escape_identifiers($item)
	{
		if (is_array($item))
		{
			foreach ($item as $key => $value)
			{
				$item[$key] = $this->escape_identifiers($value);
			}
			return $item;
		}

		return '"'.$item.'"';
	}

	public function escape($str)
	{
		if (is_array($str))
		{
			return array_map(array($this, 'escape'), $str);
		}

		return "'".$str."'";
	}

	public function table_exists($table)
	{
		return $this->table_exists_result;
	}
}

class DB_forge_test_Forge extends CI_DB_forge {

	public function set_property($name, $value)
	{
		$this->$name = $value;
	}

	public function process_fields($create_table = FALSE)
	{
		return $this->_process_fields($create_table);
	}

	public function process_column($field)
	{
		return $this->_process_column($field);
	}

	public function create_table_sql($table, $if_not_exists, $attributes)
	{
		return $this->_create_table($table, $if_not_exists, $attributes);
	}

	public function process_indexes($table)
	{
		return $this->_process_indexes($table);
	}
}

class DB_forge_test_Unsupported_Forge extends DB_forge_test_Forge {

	protected function _alter_table($alter_type, $table, $field)
	{
		return FALSE;
	}
}

class DB_forge_test_Inline_Forge extends DB_forge_test_Forge {

	protected function _process_indexes($table)
	{
		return "\n\tKEY `idx` (`name`)";
	}
}

class DB_forge_test_No_Create_Forge extends DB_forge_test_Forge {

	protected function _create_table($table, $if_not_exists, $attributes)
	{
		return FALSE;
	}
}

class DB_forge_test_Ibase_Forge extends CI_DB_ibase_forge {

	public $conn_id = NULL;
}

class DB_forge_test_Firebird_Forge extends CI_DB_pdo_firebird_forge {

	public $conn_id = NULL;
}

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
		if (PHP_VERSION_ID < 80100) { $method->setAccessible(TRUE); }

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
		if (PHP_VERSION_ID < 80100) { $default->setAccessible(TRUE); }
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
		if (PHP_VERSION_ID < 80100) { $method->setAccessible(TRUE); }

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
		if (PHP_VERSION_ID < 80100) { $create->setAccessible(TRUE); }
		$drop = new ReflectionProperty($this->forge, '_drop_database');
		if (PHP_VERSION_ID < 80100) { $drop->setAccessible(TRUE); }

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
	// --------------------------------------------------------------------

	protected function _assert_forge_error($message, $callback)
	{
		try
		{
			$callback();
			$this->fail('Expected RuntimeException was not thrown.');
		}
		catch (RuntimeException $e)
		{
			$this->assertSame('CI Error: '.$message, $e->getMessage());
		}
	}

	// --------------------------------------------------------------------

	public function test_stub_database_create_drop_and_rename_branches()
	{
		$db = new DB_forge_test_Fake_Db();
		$forge = new DB_forge_test_Forge($db);

		$db->query_result = FALSE;
		$this->assertFalse($forge->create_database('new_db'));
		$db->db_debug = TRUE;
		$this->assertSame('display_error:db_unable_to_create', $forge->create_database('new_db'));
		$swaps = $db->display_error_swaps;
		$this->assertSame('new_db', end($swaps));

		$db->db_debug = FALSE;
		$db->query_result = TRUE;
		$db->queries = array();
		$db->data_cache['db_names'] = array('old_db');
		$this->assertTrue($forge->create_database('new_db'));
		$this->assertSame(array('old_db', 'new_db'), $db->data_cache['db_names']);
		$this->assertSame('CREATE DATABASE "new_db"', $db->queries[0]);

		$db->data_cache['db_names'] = array('Old_Db', 'keep');
		$db->queries = array();
		$this->assertTrue($forge->drop_database('old_db'));
		$this->assertSame(array(1 => 'keep'), $db->data_cache['db_names']);
		$this->assertSame('DROP DATABASE "old_db"', $db->queries[0]);

		$db->query_result = FALSE;
		$this->assertFalse($forge->drop_database('missing_db'));
		$db->db_debug = TRUE;
		$this->assertSame('display_error:db_unable_to_drop', $forge->drop_database('missing_db'));

		$unsupported = new DB_forge_test_Forge($db);
		$unsupported->set_property('_create_database', FALSE);
		$unsupported->set_property('_drop_database', FALSE);
		$db->db_debug = FALSE;
		$this->assertFalse($unsupported->create_database('nope'));
		$this->assertFalse($unsupported->drop_database('nope'));
		$db->db_debug = TRUE;
		$this->assertSame('display_error:db_unsupported_feature', $unsupported->create_database('nope'));
		$this->assertSame('display_error:db_unsupported_feature', $unsupported->drop_database('nope'));

		$db->db_debug = FALSE;
		$db->query_result = TRUE;
		$db->data_cache['table_names'] = array('items', 'keep');
		$db->queries = array();
		$this->assertTrue($forge->rename_table('items', 'jobs'));
		$this->assertSame('ALTER TABLE "items" RENAME TO "jobs";', $db->queries[0]);
		$this->assertSame(array('jobs', 'keep'), $db->data_cache['table_names']);

		$forge->set_property('_rename_table', FALSE);
		$this->assertFalse($forge->rename_table('items', 'jobs'));
		$db->db_debug = TRUE;
		$this->assertSame('display_error:db_unsupported_feature', $forge->rename_table('items', 'jobs'));
	}

	// --------------------------------------------------------------------

	public function test_stub_database_drop_table_and_guard_errors()
	{
		$db = new DB_forge_test_Fake_Db();
		$forge = new DB_forge_test_Forge($db);

		$this->_assert_forge_error(
			'Field information is required for that operation.',
			function () use ($forge) { $forge->add_field('missing_definition'); }
		);

		$this->_assert_forge_error(
			'A table name is required for that operation.',
			function () use ($forge) { $forge->create_table(''); }
		);

		$this->_assert_forge_error(
			'Field information is required.',
			function () use ($forge) { $forge->create_table('items'); }
		);

		$this->_assert_forge_error(
			'A table name is required for that operation.',
			function () use ($forge) { $forge->rename_table('', 'new_name'); }
		);

		$this->_assert_forge_error(
			'Field information is required.',
			function () use ($forge) { $forge->modify_column('items', array()); }
		);

		$db->query_result = FALSE;
		$this->assertFalse($forge->drop_table('missing'));
		$db->db_debug = TRUE;
		$this->assertSame('display_error:db_table_name_required', $forge->drop_table(''));

		$db->db_debug = FALSE;
		$db->query_result = TRUE;
		$forge->set_property('_drop_table_if', FALSE);
		$db->table_exists_result = FALSE;
		$this->assertTrue($forge->drop_table('missing', TRUE));

		$db->queries = array();
		$db->table_exists_result = TRUE;
		$this->assertTrue($forge->drop_table('items', TRUE));
		$this->assertSame('DROP TABLE "items"', $db->queries[0]);

		$db->queries = array();
		$db->data_cache['table_names'] = array('Items', 'keep');
		$this->assertTrue($forge->drop_table('items'));
		$this->assertSame(array(1 => 'keep'), $db->data_cache['table_names']);

		$db->dbprefix = 'ci_';
		$db->data_cache['table_names'] = array('ci_items', 'keep');
		$db->queries = array();
		$forge->set_property('_drop_table_if', 'DROP TABLE IF EXISTS');
		$this->assertTrue($forge->drop_table('items', TRUE));
		$this->assertStringContains('DROP TABLE IF EXISTS "ci_items"', $db->queries[0]);
		$this->assertSame(array(1 => 'keep'), $db->data_cache['table_names']);
	}

	// --------------------------------------------------------------------

	public function test_stub_database_create_table_attributes_indexes_and_fallbacks()
	{
		$db = new DB_forge_test_Fake_Db();
		$forge = new DB_forge_test_Forge($db);
		$forge->add_field(array(
			'id' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => TRUE, 'auto_increment' => TRUE),
			'name' => array('type' => 'VARCHAR', 'constraint' => 50, 'default' => 'x')
		));
		$forge->add_field('created DATETIME');
		$forge->add_key('id', TRUE);
		$forge->add_key('name');
		$db->data_cache['table_names'] = array('existing');

		$this->assertTrue($forge->create_table('items', TRUE, array('ENGINE' => 'InnoDB', 0 => 'ignored')));
		$this->assertCount(2, $db->queries);
		$sql = $db->queries[0];
		$this->assertStringContains('CREATE TABLE IF NOT EXISTS "items" (', $sql);
		$this->assertStringContains('"id" INT(11) UNSIGNED NOT NULL AUTO_INCREMENT', $sql);
		$this->assertStringContains('"name" VARCHAR(50) DEFAULT \'x\' NOT NULL', $sql);
		$this->assertStringContains("\n\tcreated DATETIME", $sql);
		$this->assertStringContains('CONSTRAINT "pk_items" PRIMARY KEY("id")', $sql);
		$this->assertStringContains(') ENGINE InnoDB', $sql);
		$this->assertSame('CREATE INDEX "items_name" ON "items" ("name");', $db->queries[1]);
		$this->assertSame(array('existing', 'items'), $db->data_cache['table_names']);
		$this->assertSame(array(), $forge->fields);
		$this->assertSame(array(), $forge->keys);
		$this->assertSame(array(), $forge->primary_keys);

		$fallback = new DB_forge_test_Forge($db);
		$fallback->set_property('_create_table_if', FALSE);
		$fallback->add_field(array('id' => array('type' => 'INT')));
		$db->queries = array();
		$db->table_exists_result = FALSE;
		$this->assertTrue($fallback->create_table('items', TRUE));
		$this->assertStringContains('CREATE TABLE "items"', $db->queries[0]);
		$this->assertFalse(strpos($db->queries[0], 'IF NOT EXISTS') !== FALSE);

		$existing = new DB_forge_test_Forge($db);
		$existing->set_property('_create_table_if', FALSE);
		$existing->add_field(array('id' => array('type' => 'INT')));
		$existing->add_key('id');
		$db->table_exists_result = TRUE;
		$db->queries = array();
		$this->assertTrue($existing->create_table('items', TRUE));
		$this->assertSame(array(), $db->queries);
		$this->assertSame(array(), $existing->fields);
		$this->assertSame(array(), $existing->keys);

		$inline = new DB_forge_test_Inline_Forge($db);
		$inline->set_property('_create_table_keys', TRUE);
		$inline->add_field(array('id' => array('type' => 'INT'), 'name' => array('type' => 'VARCHAR', 'constraint' => 20)));
		$inline->add_key('name');
		$inline_sql = $inline->create_table_sql('items', FALSE, array());
		$this->assertStringContains('KEY `idx` (`name`)', $inline_sql);

		$no_create = new DB_forge_test_No_Create_Forge($db);
		$no_create->add_field(array('id' => array('type' => 'INT')));
		$db->db_debug = FALSE;
		$this->assertFalse($no_create->create_table('blocked'));
		$no_create->add_field(array('id' => array('type' => 'INT')));
		$db->db_debug = TRUE;
		$this->assertSame('display_error:db_unsupported_feature', $no_create->create_table('blocked'));
	}

	// --------------------------------------------------------------------

	public function test_postgre_forge_sets_create_table_if_property()
	{
		if ( ! class_exists('CI_DB_pdo_forge', FALSE))
		{
			require_once SYSTEM_PATH.'database/drivers/pdo/pdo_forge.php';
		}
		require_once SYSTEM_PATH.'database/drivers/postgre/postgre_forge.php';
		require_once SYSTEM_PATH.'database/drivers/pdo/subdrivers/pdo_pgsql_forge.php';

		$db = new DB_forge_test_Fake_Db();
		$postgre = new CI_DB_postgre_forge($db);
		$pdo_pgsql = new CI_DB_pdo_pgsql_forge($db);

		$postgre_property = new ReflectionProperty($postgre, '_create_table_if');
		if (PHP_VERSION_ID < 80100) { $postgre_property->setAccessible(TRUE); }
		$pdo_property = new ReflectionProperty($pdo_pgsql, '_create_table_if');
		if (PHP_VERSION_ID < 80100) { $pdo_property->setAccessible(TRUE); }

		$this->assertSame('CREATE TABLE IF NOT EXISTS', $postgre_property->getValue($postgre));
		$this->assertSame('CREATE TABLE IF NOT EXISTS', $pdo_property->getValue($pdo_pgsql));
		$this->assertFalse(property_exists($postgre, 'create_table_if'));
		$this->assertFalse(property_exists($pdo_pgsql, 'create_table_if'));
	}

	// --------------------------------------------------------------------

	public function test_postgre_forge_comments_renamed_columns()
	{
		if ( ! class_exists('CI_DB_pdo_forge', FALSE))
		{
			require_once SYSTEM_PATH.'database/drivers/pdo/pdo_forge.php';
		}
		require_once SYSTEM_PATH.'database/drivers/postgre/postgre_forge.php';
		require_once SYSTEM_PATH.'database/drivers/pdo/subdrivers/pdo_pgsql_forge.php';

		foreach (array('CI_DB_postgre_forge', 'CI_DB_pdo_pgsql_forge') as $forge_class)
		{
			$db = new DB_forge_test_Fake_Db();
			$forge = new $forge_class($db);

			$this->assertTrue($forge->modify_column('users', array(
				'old_name' => array('name' => 'new_name', 'comment' => 'Renamed column')
			)));
			$this->assertSame(array(
				'ALTER TABLE "users" RENAME COLUMN "old_name" TO "new_name"',
				'COMMENT ON COLUMN "users"."new_name" IS \'Renamed column\''
			), $db->queries);

			$db = new DB_forge_test_Fake_Db();
			$forge = new $forge_class($db);
			$this->assertTrue($forge->modify_column('users', array(
				'name' => array('comment' => 'Kept name')
			)));
			$this->assertSame(array(
				'COMMENT ON COLUMN "users"."name" IS \'Kept name\''
			), $db->queries);
		}
	}

	// --------------------------------------------------------------------

	public function test_stub_database_field_attributes_and_unsigned_variants()
	{
		$db = new DB_forge_test_Fake_Db();
		$forge = new DB_forge_test_Forge($db);
		$forge->set_property('_null', 'NULL');
		$forge->set_property('_unsigned', TRUE);
		$forge->add_field(array(
			'note' => array(
				'type' => 'varchar',
				'constraint' => array(10, 2),
				'unsigned' => TRUE,
				'comment' => 'hello',
				'null' => FALSE
			),
			'choice' => array('type' => 'ENUM', 'constraint' => array('a', 'b'), 'default' => NULL),
			'status' => array('type' => 'SET', 'constraint' => 'one,two', 'null' => TRUE, 'default' => 'one'),
			'plain' => array('type' => 'TEXT'),
			'after_col' => array('type' => 'INT', 'after' => 'note'),
			'first_col' => array('type' => 'INT', 'first' => TRUE),
			'no_type' => array('null' => TRUE)
		));

		$fields = $forge->process_fields(FALSE);
		$this->assertCount(7, $fields);
		$by_name = array();
		foreach ($fields as $field)
		{
			$by_name[$field['name']] = $field;
		}

		$this->assertSame('(10,2)', $by_name['note']['length']);
		$this->assertSame(' UNSIGNED', $by_name['note']['unsigned']);
		$this->assertSame(' NOT NULL', $by_name['note']['null']);
		$this->assertSame("'hello'", $by_name['note']['comment']);
		$this->assertSame("('a','b')", $by_name['choice']['length']);
		$this->assertSame(' DEFAULT NULL', $by_name['choice']['default']);
		$this->assertSame(' NULL', $by_name['choice']['null']);
		$this->assertSame("('one,two')", $by_name['status']['length']);
		$this->assertSame(" DEFAULT 'one'", $by_name['status']['default']);
		$this->assertSame(' NULL', $by_name['status']['null']);
		$this->assertSame('note', $by_name['after_col']['after']);
		$this->assertTrue($by_name['first_col']['first']);
		$this->assertSame('"note" varchar(10,2) UNSIGNED NOT NULL', $forge->process_column($by_name['note']));

		$create_fields = $forge->process_fields(TRUE);
		$this->assertCount(6, $create_fields);
		foreach ($create_fields as $field)
		{
			$this->assertNotSame('no_type', $field['name']);
		}

		$array_forge = new DB_forge_test_Forge($db);
		$array_forge->set_property('_unsigned', array('INT', 'BIGINT' => 'INT64'));
		$array_forge->add_field(array(
			'a' => array('type' => 'int', 'unsigned' => TRUE),
			'b' => array('type' => 'BIGINT', 'unsigned' => TRUE),
			'c' => array('type' => 'DECIMAL', 'unsigned' => TRUE)
		));
		$array_fields = $array_forge->process_fields(FALSE);
		$this->assertSame(' UNSIGNED', $array_fields[0]['unsigned']);
		$this->assertSame('INT64', $array_fields[1]['type']);
		$this->assertSame('', $array_fields[1]['unsigned']);
		$this->assertSame('', $array_fields[2]['unsigned']);

		$false_forge = new DB_forge_test_Forge($db);
		$false_forge->set_property('_unsigned', FALSE);
		$false_forge->add_field(array('id' => array('type' => 'INT', 'unsigned' => TRUE)));
		$false_fields = $false_forge->process_fields(FALSE);
		$this->assertSame('', $false_fields[0]['unsigned']);

		$auto_forge = new DB_forge_test_Forge($db);
		$auto_forge->add_field(array(
			'id' => array('type' => 'INT', 'auto_increment' => TRUE, 'unique' => TRUE),
			'label' => array('type' => 'VARCHAR', 'auto_increment' => TRUE)
		));
		$auto_fields = $auto_forge->process_fields(FALSE);
		$this->assertSame(' AUTO_INCREMENT', $auto_fields[0]['auto_increment']);
		$this->assertSame(' UNIQUE', $auto_fields[0]['unique']);
		$this->assertSame('', $auto_fields[1]['auto_increment']);
	}

	// --------------------------------------------------------------------

	public function test_stub_database_column_alter_paths_and_failures()
	{
		$db = new DB_forge_test_Fake_Db();
		$forge = new DB_forge_test_Forge($db);
		$db->queries = array();
		$this->assertTrue($forge->add_column(
			'items',
			array('note' => array('type' => 'VARCHAR', 'constraint' => 20)),
			'id'
		));
		$this->assertCount(1, $db->queries);
		$this->assertStringContains('ALTER TABLE "items" ADD', $db->queries[0]);
		$this->assertSame(array(), $forge->fields);

		$this->assertTrue($forge->add_column('items', 'legacy TEXT'));
		$this->assertStringContains('ALTER TABLE "items" ADD legacy TEXT', $db->queries[1]);

		$this->assertTrue($forge->modify_column('items', array(
			'note' => array('type' => 'VARCHAR', 'constraint' => 50, 'first' => TRUE)
		)));
		$this->assertStringContains('ALTER TABLE "items" CHANGE COLUMN', $db->queries[2]);

		$db->query_result = FALSE;
		$this->assertFalse($forge->add_column('items', array('note' => array('type' => 'TEXT'))));
		$this->assertFalse($forge->modify_column('items', array('note' => array('type' => 'TEXT'))));
		$db->query_result = TRUE;
		$db->queries = array();
		$this->assertTrue($forge->drop_column('items', 'note'));
		$this->assertSame('ALTER TABLE "items" DROP COLUMN "note"', $db->queries[0]);

		$unsupported = new DB_forge_test_Unsupported_Forge($db);
		$db->db_debug = FALSE;
		$this->assertFalse($unsupported->add_column('items', array('note' => array('type' => 'TEXT'))));
		$this->assertFalse($unsupported->drop_column('items', 'note'));
		$this->assertFalse($unsupported->modify_column('items', array('note' => array('type' => 'TEXT'))));
		$db->db_debug = TRUE;
		$this->assertSame('display_error:db_unsupported_feature', $unsupported->add_column('items', array('note' => array('type' => 'TEXT'))));
		$this->assertSame('display_error:db_unsupported_feature', $unsupported->drop_column('items', 'note'));
		$this->assertSame('display_error:db_unsupported_feature', $unsupported->modify_column('items', array('note' => array('type' => 'TEXT'))));
	}

	// --------------------------------------------------------------------

	public function test_drop_database_with_null_name_and_cache_entry_no_deprecation()
	{
		$db = new DB_forge_test_Fake_Db();
		$db->data_cache['db_names'] = array(NULL, 'Other');
		$forge = new DB_forge_test_Forge($db);

		$result = $this->ci_call_without_php_errors(function () use ($forge)
		{
			return $forge->drop_database(NULL);
		});

		$this->assertTrue($result);
		$this->assertSame('DROP DATABASE ""', $db->queries[0]);
		$this->assertSame(array(1 => 'Other'), $db->data_cache['db_names']);
	}

	// --------------------------------------------------------------------

	public function test_file_forges_handle_null_database_no_deprecation()
	{
		require_once SYSTEM_PATH.'database/drivers/sqlite/sqlite_forge.php';
		require_once SYSTEM_PATH.'database/drivers/sqlite3/sqlite3_forge.php';
		require_once SYSTEM_PATH.'database/drivers/pdo/pdo_forge.php';
		require_once SYSTEM_PATH.'database/drivers/pdo/subdrivers/pdo_sqlite_forge.php';
		require_once SYSTEM_PATH.'database/drivers/ibase/ibase_forge.php';
		require_once SYSTEM_PATH.'database/drivers/pdo/subdrivers/pdo_firebird_forge.php';

		$classes = array(
			'CI_DB_sqlite_forge',
			'CI_DB_sqlite3_forge',
			'CI_DB_pdo_sqlite_forge'
		);

		$results = $this->ci_call_without_php_errors(function () use ($classes)
		{
			$out = array();
			foreach ($classes as $class)
			{
				$db = new DB_forge_test_Fake_Db();
				$db->database = NULL;
				$db->db_debug = FALSE;
				$db->data_cache['db_names'] = array(NULL, 'Other');
				$forge = new $class($db);
				$out[$class] = $forge->drop_database('ignored');
			}
			return $out;
		});

		foreach ($classes as $class)
		{
			$this->assertFalse($results[$class], $class);
		}

		if ( ! function_exists('ibase_drop_db'))
		{
			function ibase_drop_db($conn_id)
			{
				return isset($GLOBALS['ci_test_ibase_drop_db_result'])
					? $GLOBALS['ci_test_ibase_drop_db_result']
					: TRUE;
			}
		}

		$ibase_drop_db = new ReflectionFunction('ibase_drop_db');
		if ($ibase_drop_db->isInternal())
		{
			$this->markTestSkipped('The Interbase/Firebird extension is loaded, so drop calls cannot be stubbed.');
		}

		$db = new DB_forge_test_Fake_Db();
		$db->database = NULL;
		$db->data_cache['db_names'] = array(NULL, 'Other');
		$firebird_db = clone $db;

		$results = $this->ci_call_without_php_errors(function () use ($db, $firebird_db)
		{
			$ibase = new DB_forge_test_Ibase_Forge($db);
			$firebird = new DB_forge_test_Firebird_Forge($firebird_db);
			return array(
				$ibase->drop_database(NULL),
				$firebird->drop_database(NULL)
			);
		});

		$this->assertTrue($results[0]);
		$this->assertFalse($results[1]);
		$this->assertSame(array(1 => 'Other'), $db->data_cache['db_names']);
		$this->assertSame(array(0 => NULL, 1 => 'Other'), $firebird_db->data_cache['db_names']);
	}

	// --------------------------------------------------------------------

	public function test_file_forges_drop_database_with_null_cache_entry_no_deprecation()
	{
		require_once SYSTEM_PATH.'database/drivers/sqlite/sqlite_forge.php';
		require_once SYSTEM_PATH.'database/drivers/sqlite3/sqlite3_forge.php';
		require_once SYSTEM_PATH.'database/drivers/pdo/pdo_forge.php';
		require_once SYSTEM_PATH.'database/drivers/pdo/subdrivers/pdo_sqlite_forge.php';

		$classes = array(
			'CI_DB_sqlite_forge',
			'CI_DB_sqlite3_forge',
			'CI_DB_pdo_sqlite_forge'
		);

		$files = array();
		$databases = array();
		$results = $this->ci_call_without_php_errors(function () use ($classes, &$files, &$databases)
		{
			$out = array();
			foreach ($classes as $class)
			{
				$file = tempnam(sys_get_temp_dir(), 'ci_sqlite_drop_');
				$files[$class] = $file;

				$db = new DB_forge_test_Fake_Db();
				$db->database = $file;
				$db->db_debug = FALSE;
				$db->data_cache['db_names'] = array(NULL, $file, 'Other');
				$databases[$class] = $db;
				$forge = new $class($db);
				$out[$class] = $forge->drop_database('ignored');
			}
			return $out;
		});

		foreach ($classes as $class)
		{
			$file = $files[$class];
			$this->assertTrue($results[$class], $class);
			$this->assertFalse(file_exists($file), $class);
			$this->assertSame(
				array(0 => NULL, 2 => 'Other'),
				$databases[$class]->data_cache['db_names'],
				$class
			);
			@unlink($file);
		}
	}

}
