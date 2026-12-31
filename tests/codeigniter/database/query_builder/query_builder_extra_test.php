<?php

class Query_builder_extra_error_driver extends CI_DB_query_builder {

	public $errors = array();

	public function __construct()
	{
		parent::__construct(array('db_debug' => TRUE));
	}

	public function display_error($error = '', $swap = '', $native = FALSE)
	{
		$this->errors[] = array($error, $swap);
		return 'display_error:'.$error;
	}
}

class Query_builder_extra_literal_driver extends CI_DB_query_builder {

	public function __construct($escape_char)
	{
		parent::__construct(array());
		$this->_escape_char = $escape_char;
	}

	public function is_literal($str)
	{
		return $this->_is_literal($str);
	}
}

class Query_builder_extra_test extends CI_TestCase {

	/**
	 * @var object Database/Query Builder holder
	 */
	protected $db;

	public function set_up()
	{
		$this->db = Mock_Database_Schema_Skeleton::init(DB_DRIVER);

		Mock_Database_Schema_Skeleton::create_tables();
		Mock_Database_Schema_Skeleton::create_data();

		$this->db->stop_cache();
		$this->db->reset_query();
		$this->db->flush_cache();
	}

	public function tear_down()
	{
		$this->db->stop_cache();
		$this->db->reset_query();
		$this->db->flush_cache();
	}

	// ------------------------------------------------------------------------

	public function test_is_literal_cache_isolated_between_instances()
	{
		$double_quote = new Query_builder_extra_literal_driver('"');
		$backtick = new Query_builder_extra_literal_driver('`');
		$brackets = new Query_builder_extra_literal_driver(array('[', ']'));

		$this->assertFalse($double_quote->is_literal('"quoted"'));
		$this->assertTrue($double_quote->is_literal("'quoted'"));
		$this->assertTrue($backtick->is_literal('"quoted"'));
		$this->assertTrue($backtick->is_literal("'quoted'"));
		$this->assertTrue($brackets->is_literal('"quoted"'));
		$this->assertTrue($brackets->is_literal("'quoted'"));
	}

	// ------------------------------------------------------------------------

	public function test_cached_select_from_join_where_group_and_order_are_merged()
	{
		// Prime the result driver while the VFS mock files exist for this test.
		$this->db->get('job')->result_array();

		$this->db->start_cache();
		$this->db->select('name')
			->from('job')
			->join('user', 'user.id = job.id', 'LEFT')
			->like('name', 'e')
			->group_by('name')
			->order_by('name', 'ASC');
		$this->db->stop_cache();

		$this->db->select('id');
		$sql = $this->db->get_compiled_select();

		$this->assertStringContains('SELECT', $sql);
		$this->assertStringContains('name', $sql);
		$this->assertStringContains('id', $sql);
		$this->assertStringContains('LEFT JOIN', $sql);
		$this->assertStringContains('LIKE', $sql);
		$this->assertStringContains('GROUP BY', $sql);
		$this->assertStringContains('ORDER BY', $sql);

		// A second compilation of the cached fragments must not fail.
		$sql2 = $this->db->get_compiled_select();
		$this->assertStringContains('GROUP BY', $sql2);
		$this->assertStringContains('ORDER BY', $sql2);

		$this->db->flush_cache();
		$this->db->reset_query();
	}

	// ------------------------------------------------------------------------

	public function test_cached_group_start_end_and_aliased_from_including_comma_list()
	{
		$this->db->start_cache();
		$this->db->group_start()
			->where('id >', 0)
			->group_end();
		$sql = $this->db->get_compiled_select('job AS j, user AS u', FALSE);

		$this->assertStringContains('FROM', $sql);
		$this->assertStringContains('(', $sql);
		$this->assertStringContains(')', $sql);

		$aliases = new ReflectionProperty($this->db, 'qb_aliased_tables');
		if (PHP_VERSION_ID < 80100) { $aliases->setAccessible(TRUE); }
		$tracked = $aliases->getValue($this->db);
		$this->assertContains('j', $tracked);
		$this->assertContains('u', $tracked);

		$cache_aliases = new ReflectionProperty($this->db, 'qb_cache_aliased_tables');
		if (PHP_VERSION_ID < 80100) { $cache_aliases->setAccessible(TRUE); }
		$this->assertContains('j', $cache_aliases->getValue($this->db));

		$this->db->flush_cache();
		$this->db->reset_query();
	}

	// ------------------------------------------------------------------------

	public function test_track_aliases_handles_arrays_and_duplicates()
	{
		$method = new ReflectionMethod($this->db, '_track_aliases');
		if (PHP_VERSION_ID < 80100) { $method->setAccessible(TRUE); }
		$method->invoke($this->db, array('job j', 'user AS u', 'misc m'));

		$aliases = new ReflectionProperty($this->db, 'qb_aliased_tables');
		if (PHP_VERSION_ID < 80100) { $aliases->setAccessible(TRUE); }
		$tracked = $aliases->getValue($this->db);

		$this->assertContains('j', $tracked);
		$this->assertContains('u', $tracked);
		$this->assertContains('m', $tracked);

		// Tracking an existing alias twice must not duplicate it.
		$method->invoke($this->db, 'job j');
		$tracked = $aliases->getValue($this->db);
		$this->assertSame(count(array_unique($tracked)), count($tracked));
	}

	// ------------------------------------------------------------------------

	public function test_aggregate_select_aliases_cache_and_invalid_type()
	{
		$sql = $this->db->start_cache()
			->select_max('job.id')
			->get_compiled_select('job');
		$this->assertStringContains('MAX', $sql);
		$this->assertStringContains('AS', $sql);
		$this->db->flush_cache();

		$this->db->reset_query();
		$this->db->start_cache();
		$this->db->select_min('id', 'min_id');
		$sql = $this->db->get_compiled_select('job');
		$this->assertStringContains('MIN', $sql);
		$this->assertStringContains('min_id', $sql);
		$this->db->flush_cache();
		$this->db->reset_query();

		$method = new ReflectionMethod($this->db, '_max_min_avg_sum');
		if (PHP_VERSION_ID < 80100) { $method->setAccessible(TRUE); }
		$this->setExpectedException('RuntimeException', 'CI Error: Invalid function type: BOGUS');
		$method->invoke($this->db, 'id', '', 'BOGUS');
	}

	// ------------------------------------------------------------------------

	public function test_join_variants_and_where_in_edge_cases()
	{
		$sql = $this->db->select('job.name')
			->from('job')
			->join('user', 'id', 'BOGUS')
			->get_compiled_select();
		$this->assertStringContains('USING', $sql);

		$this->db->reset_query();
		$sql = $this->db->select('job.name')
			->from('job')
			->join('user', 'user.id = job.id', 'INNER', FALSE)
			->get_compiled_select();
		$this->assertStringContains('INNER JOIN', $sql);
		$this->assertStringContains('ON user.id = job.id', $sql);

		$this->db->reset_query();
		$sql = $this->db->from('job')
			->where_in(NULL, array(1, 2))
			->where_in('id', NULL)
			->where_in('id', 1)
			->where_in('id', array(1, 2), FALSE)
			->get_compiled_select();
		$this->assertStringContains('IN(1)', $sql);
		$this->assertStringContains('IN(1, 2)', $sql);
	}

	// ------------------------------------------------------------------------

	public function test_group_by_and_order_by_variants()
	{
		$sql = $this->db->group_by('name', FALSE)
			->order_by('id', 'RANDOM')
			->order_by('name', 'DESC', FALSE)
			->get_compiled_select('job');
		$this->assertStringContains('GROUP BY name', $sql);
		$this->assertStringContains('ORDER BY', $sql);

		$this->db->reset_query();
		$sql = $this->db->order_by(5, 'RANDOM')
			->order_by('name')
			->get_compiled_select('job');
		$this->assertStringContains('ORDER BY', $sql);

		$this->db->reset_query();
		$sql = $this->db->order_by('name DESC')
			->get_compiled_select('job');
		$this->assertStringContains('DESC', $sql);

		$this->db->reset_query();
		$this->db->order_by('id');
		$this->db->order_by('');
		$sql = $this->db->get_compiled_select('job');
		$this->assertStringContains('ORDER BY', $sql);

		// Compiling twice with reset disabled exercises already-compiled entries.
		$this->db->reset_query();
		$this->db->group_by('name')->order_by('name');
		$this->db->get_compiled_select('job', FALSE);
		$sql = $this->db->get_compiled_select('job', FALSE);
		$this->assertStringContains('GROUP BY', $sql);
		$this->assertStringContains('ORDER BY', $sql);
	}

	// ------------------------------------------------------------------------

	public function test_order_by_null_arguments_without_deprecation()
	{
		$errors = array();
		set_error_handler(function ($severity, $message) use (&$errors)
		{
			$errors[] = $severity.': '.$message;
			return TRUE;
		});

		try
		{
			$random_sql = $this->db->order_by(NULL, 'RANDOM')->get_compiled_select('job');
			$this->db->reset_query();
			$direction_sql = $this->db->order_by('id', NULL)->get_compiled_select('job');
			$this->db->reset_query();
			$empty_sql = $this->db->order_by(NULL, NULL)->get_compiled_select('job');
			$this->db->reset_query();
		}
		catch (Exception $e)
		{
			restore_error_handler();
			throw $e;
		}

		restore_error_handler();

		$this->assertSame(array(), $errors);
		$this->assertStringContains('ORDER BY', $random_sql);
		$this->assertStringContains('ORDER BY', $direction_sql);
		$this->assertFalse(strpos($empty_sql, 'ORDER BY') !== FALSE);
	}

	// ------------------------------------------------------------------------

	public function test_join_null_arguments_without_deprecation()
	{
		$errors = array();
		set_error_handler(function ($severity, $message) use (&$errors)
		{
			$errors[] = $severity.': '.$message;
			return TRUE;
		});

		try
		{
			$sql = $this->db->select('id')->from('job')->join(NULL, NULL, NULL)->get_compiled_select();
			$this->db->reset_query();
		}
		catch (Exception $e)
		{
			restore_error_handler();
			throw $e;
		}

		restore_error_handler();

		$this->assertSame(array(), $errors);
		$this->assertStringContains('JOIN', $sql);
	}

	// ------------------------------------------------------------------------

	public function test_is_literal_integer_without_deprecation()
	{
		$driver = new Query_builder_extra_literal_driver('"');

		$errors = array();
		set_error_handler(function ($severity, $message) use (&$errors)
		{
			$errors[] = $severity.': '.$message;
			return TRUE;
		}, E_DEPRECATED);

		try
		{
			$result = $driver->is_literal(123);
		}
		catch (Exception $e)
		{
			restore_error_handler();
			throw $e;
		}

		restore_error_handler();

		$this->assertTrue($result);
		$this->assertSame(array(), $errors);
	}

	// ------------------------------------------------------------------------

	public function test_query_builder_casts_null_arguments_without_deprecation()
	{
		$errors = array();
		set_error_handler(function ($severity, $message) use (&$errors)
		{
			$errors[] = $severity.': '.$message;
			return TRUE;
		});

		try
		{
			$select_sql = $this->db->select(array(NULL, 'name'))
				->get_compiled_select('job');
			$this->db->reset_query();

			$from_sql = $this->db->from(array(NULL, 'job'))
				->get_compiled_select('', FALSE);
			$this->db->reset_query();

			$group_sql = $this->db->group_by(array(NULL, 'name'))
				->get_compiled_select('job');
			$this->db->reset_query();

			$max_sql = $this->db->select_max('job.id', NULL)
				->get_compiled_select('job');
			$this->db->reset_query();

			$track_aliases = new ReflectionMethod($this->db, '_track_aliases');
			if (PHP_VERSION_ID < 80100) { $track_aliases->setAccessible(TRUE); }
			$track_aliases->invoke($this->db, NULL);
			$this->db->reset_query();

			$literal_driver = new Query_builder_extra_literal_driver('"');
			$is_literal = $literal_driver->is_literal(NULL);
		}
		catch (Exception $e)
		{
			restore_error_handler();
			throw $e;
		}

		restore_error_handler();

		$this->assertStringContains('name', $select_sql);
		$this->assertStringContains('job', $from_sql);
		$this->assertStringContains('GROUP BY', $group_sql);
		$this->assertStringContains('MAX', $max_sql);
		$this->assertTrue($is_literal);
		$this->assertSame(array(), $errors);
	}

	// ------------------------------------------------------------------------

	public function test_get_limit_count_all_results_restore_and_get_where_limit()
	{
		$rows = $this->db->get('job', 2, 1)->result_array();
		$this->assertCount(2, $rows);

		$this->db->reset_query();
		$this->db->start_cache();
		$this->db->order_by('name');
		$this->db->stop_cache();
		$count = $this->db->count_all_results('job', FALSE);
		$this->assertEquals(4, $count);
		$sql = $this->db->get_compiled_select('job');
		$this->assertStringContains('ORDER BY', $sql);
		$this->db->flush_cache();
		$this->db->reset_query();

		$this->db->where('id', 99999);
		$this->assertSame(0, $this->db->count_all_results('job'));

		$rows = $this->db->get_where('job', array('id >' => 0), 2)->result_array();
		$this->assertCount(2, $rows);
	}

	// ------------------------------------------------------------------------

	public function test_get_with_zero_limit_returns_no_rows()
	{
		$this->assertCount(0, $this->db->get('job', 0)->result_array());
		$this->assertCount(4, $this->db->get('job', NULL)->result_array());
		$this->assertCount(0, $this->db->limit(0)->get('job')->result_array());
	}

	// ------------------------------------------------------------------------

	public function test_batch_missing_data_uses_language_key()
	{
		$driver = new Query_builder_extra_error_driver();

		$this->assertSame('display_error:db_data_required', $driver->insert_batch('job', array()));
		$this->assertSame('display_error:db_data_required', $driver->update_batch('job', array(), 'id'));
		$this->assertSame(array(
			array('db_data_required', 'insert_batch()'),
			array('db_data_required', 'update_batch()')
		), $driver->errors);

		$lang = $this->lang('db');
		$this->assertSame('%s called with no data', $lang['db_data_required']);
	}

	// ------------------------------------------------------------------------

	public function test_batch_update_index_only_rows_and_missing_index_errors()
	{
		$driver = new Query_builder_extra_error_driver();
		$this->assertSame(
			'display_error:db_data_required',
			$driver->update_batch('job', array(array('id' => 1)), 'id')
		);
		$this->assertSame(array(array('db_data_required', 'update_batch()')), $driver->errors);

		$driver = new Query_builder_extra_error_driver();
		$this->assertSame(
			'display_error:db_batch_missing_index',
			$driver->update_batch('job', array(array('name' => 'No Index')), 'id')
		);
		$this->assertSame(array(array('db_batch_missing_index', '')), $driver->errors);

		$driver = new Query_builder_extra_error_driver();
		$this->assertSame(
			'display_error:db_data_required',
			$driver->update_batch('job', 'not-an-array', 'id')
		);
		$this->assertSame(
			'display_error:db_data_required',
			$driver->set_update_batch(array('not-a-row'), 'id')
		);
		$this->assertSame(array(
			array('db_data_required', 'set_update_batch()'),
			array('db_data_required', 'set_update_batch()')
		), $driver->errors);
	}

	// ------------------------------------------------------------------------

	public function test_insert_batch_paths_and_validation()
	{
		$this->assertFalse($this->db->insert_batch('job'));

		$this->db->reset_query();
		$this->assertFalse($this->db->insert_batch('job', array()));

		$this->db->reset_query();
		$rows = array(
			array('id' => 201, 'name' => 'Batch A', 'description' => 'One'),
			array('id' => 202, 'name' => 'Batch B', 'description' => 'Two'),
			array('id' => 203, 'name' => 'Batch C', 'description' => 'Three')
		);
		$this->assertEquals(3, $this->db->insert_batch('job', $rows, NULL, 2));
		$this->assertEquals(1, $this->db->where('id', 201)->count_all_results('job'));
		$this->assertEquals(1, $this->db->where('id', 203)->count_all_results('job'));

		$this->db->reset_query();
		$this->db->from('job');
		$this->assertEquals(1, $this->db->insert_batch('', array(
			array('id' => 204, 'name' => 'Batch D', 'description' => 'Four')
		)));

		$this->db->reset_query();
		$this->db->set_insert_batch('0', array(
			'id' => 205,
			'name' => 'Batch E',
			'description' => 'Five'
		));
		$qb_set = new ReflectionProperty($this->db, 'qb_set');
		if (PHP_VERSION_ID < 80100) { $qb_set->setAccessible(TRUE); }
		$this->assertCount(1, $qb_set->getValue($this->db));
		$this->db->reset_query();

		$this->assertFalse($this->db->get_compiled_insert('job'));
		$this->db->reset_query();
		$this->assertFalse($this->db->insert('job'));
		$this->db->reset_query();
		$this->db->set('id', 206);
		$this->assertFalse($this->db->get_compiled_insert());
		$this->db->reset_query();
	}

	// ------------------------------------------------------------------------

	public function test_insert_batch_base_statement_override()
	{
		$method = new ReflectionMethod('CI_DB_query_builder', '_insert_batch');
		if (PHP_VERSION_ID < 80100) { $method->setAccessible(TRUE); }
		$this->assertSame(
			'INSERT INTO job (id, name) VALUES (1, 2)',
			$method->invoke($this->db, 'job', array('id', 'name'), array('(1, 2)'))
		);
	}

	// ------------------------------------------------------------------------

	public function test_replace_with_table_from_from_and_update_limit()
	{
		if (strpos(DB_DRIVER, 'pgsql') === FALSE && strpos(DB_DRIVER, 'postgre') === FALSE)
		{
			$this->db->from('job');
			$this->db->set('id', 90);
			$this->db->set('name', 'Replaced From');
			$this->db->set('description', 'Replaced');
			$this->assertTrue($this->db->replace());
		}

		$this->db->reset_query();
		set_error_handler(array($this, '_ignore_query_warning'));
		try
		{
			$result = $this->db->where('id', 90)->update('job', array('name' => 'Updated Limit'), NULL, 1);
		}
		catch (Exception $e)
		{
			restore_error_handler();
			throw $e;
		}
		restore_error_handler();
		$this->assertTrue(is_bool($result));
	}

	// ------------------------------------------------------------------------

	public function test_update_batch_table_fallback_and_missing_table()
	{
		$rows = array(
			array('id' => 1, 'name' => 'Batch Update 1'),
			array('id' => 2, 'name' => 'Batch Update 2')
		);

		$this->assertFalse($this->db->update_batch('', $rows, 'id'));

		$this->db->reset_query();
		$this->db->from('job');
		$this->assertEquals(2, $this->db->update_batch('', $rows, 'id'));
		$this->db->reset_query();
		$this->assertEquals('Batch Update 1', $this->db->where('id', 1)->get('job')->row()->name);
	}

	public function _ignore_query_warning()
	{
		return TRUE;
	}

	// ------------------------------------------------------------------------

	public function test_empty_table_and_truncate_validation_and_fallbacks()
	{
		$this->assertFalse($this->db->empty_table());
		$this->db->reset_query();
		$this->assertFalse($this->db->truncate());

		$this->db->reset_query();
		$this->db->from('job');
		$this->assertTrue($this->db->empty_table());
		$this->assertEquals(0, $this->db->count_all('job'));

		$this->db->reset_query();
		$this->db->from('job');
		$this->assertTrue($this->db->truncate());

		$method = new ReflectionMethod('CI_DB_query_builder', '_truncate');
		if (PHP_VERSION_ID < 80100) { $method->setAccessible(TRUE); }
		$this->assertSame('TRUNCATE job', $method->invoke($this->db, 'job'));
	}

	// ------------------------------------------------------------------------

	public function test_delete_uses_from_fallback_and_limit()
	{
		$this->db->from('job');
		set_error_handler(array($this, '_ignore_query_warning'));
		try
		{
			$result = $this->db->where('id', 1)->delete('', '', 1);
		}
		catch (Exception $e)
		{
			restore_error_handler();
			throw $e;
		}
		restore_error_handler();
		$this->assertTrue(is_bool($result));

		$dbprefix = new ReflectionProperty($this->db, 'dbprefix');
		if (PHP_VERSION_ID < 80100) { $dbprefix->setAccessible(TRUE); }
		$original = $dbprefix->getValue($this->db);
		$this->db->set_dbprefix('ci_');
		$this->assertSame('ci_job', $this->db->dbprefix('job'));
		$dbprefix->setValue($this->db, $original);
	}

	// ------------------------------------------------------------------------

	public function test_object_to_array_helpers_and_merge_cache_no_escape()
	{
		$object = new stdClass();
		$object->name = 'Object Name';
		$object->_parent_name = 'ignored';
		$object->nested = array('not scalar');

		$helper = new ReflectionMethod($this->db, '_object_to_array');
		if (PHP_VERSION_ID < 80100) { $helper->setAccessible(TRUE); }
		$converted = $helper->invoke($this->db, $object);
		$this->assertSame(array('name' => 'Object Name'), $converted);

		$batch = new stdClass();
		$batch->id = array(1, 2);
		$batch->name = array('One', 'Two');
		$batch->_parent_name = array('ignored');

		$batch_helper = new ReflectionMethod($this->db, '_object_to_array_batch');
		if (PHP_VERSION_ID < 80100) { $batch_helper->setAccessible(TRUE); }
		$converted_batch = $batch_helper->invoke($this->db, $batch);
		$this->assertSame(array(
			array('id' => 1, 'name' => 'One'),
			array('id' => 2, 'name' => 'Two')
		), $converted_batch);

		$this->db->start_cache();
		$this->db->select('name');
		$this->db->stop_cache();
		$this->db->select('id');
		$sql = $this->db->get_compiled_select('job');
		$this->assertStringContains('name', $sql);
		$this->assertStringContains('id', $sql);
		$this->db->flush_cache();
		$this->db->reset_query();
	}

	// ------------------------------------------------------------------------

	public function test_where_in_escape_false_and_like_cache_entries()
	{
		$sql = $this->db->where_in('id', array(1, 2), FALSE)
			->where_not_in('id', array(3, 4), FALSE)
			->get_compiled_select('job');
		$this->assertStringContains('IN(1, 2)', $sql);
		$this->assertStringContains('NOT IN(3, 4)', $sql);
	}

	// ------------------------------------------------------------------------

	public function test_set_with_object_ignores_parent_name_and_nested_values()
	{
		$object = new stdClass();
		$object->id = 300;
		$object->_parent_name = 'ignored';
		$object->nested = array('x');

		$this->db->set($object);
		$qb_set = new ReflectionProperty($this->db, 'qb_set');
		if (PHP_VERSION_ID < 80100) { $qb_set->setAccessible(TRUE); }
		$values = $qb_set->getValue($this->db);
		$this->assertCount(1, $values);
		$this->assertStringContains('300', implode(',', $values));
		$this->db->reset_query();
	}

}
