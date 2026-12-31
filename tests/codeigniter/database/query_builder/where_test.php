<?php

class Where_test extends CI_TestCase {

	/**
	 * @var object Database/Query Builder holder
	 */
	protected $db;

	public function set_up()
	{
		$this->db = Mock_Database_Schema_Skeleton::init(DB_DRIVER);

		Mock_Database_Schema_Skeleton::create_tables();
		Mock_Database_Schema_Skeleton::create_data();

		$this->db->reset_query();
		$this->db->flush_cache();
	}

	// ------------------------------------------------------------------------

	/**
	 * @see ./mocks/schema/skeleton.php
	 */
	public function test_where_simple_key_value()
	{
		$job1 = $this->db->where('id', 1)->get('job')->row();

		$this->assertEquals('1', $job1->id);
		$this->assertEquals('Developer', $job1->name);
	}

	// ------------------------------------------------------------------------

	/**
	 * @see ./mocks/schema/skeleton.php
	 */
	public function test_where_custom_key_value()
	{
		$jobs = $this->db->where('id !=', 1)->get('job')->result_array();
		$this->assertCount(3, $jobs);
	}

	// ------------------------------------------------------------------------

	/**
	 * @see ./mocks/schema/skeleton.php
	 */
	public function test_where_associative_array()
	{
		$where = array('id >' => 2, 'name !=' => 'Accountant');
		$jobs = $this->db->where($where)->get('job')->result_array();

		$this->assertCount(1, $jobs);

		// Should be Musician
		$job = current($jobs);
		$this->assertEquals('Musician', $job['name']);
	}

	// ------------------------------------------------------------------------

	/**
	 * @see ./mocks/schema/skeleton.php
	 */
	public function test_where_custom_string()
	{
		$where = "id > 2 AND name != 'Accountant'";
		$jobs = $this->db->where($where)->get('job')->result_array();

		$this->assertCount(1, $jobs);

		// Should be Musician
		$job = current($jobs);
		$this->assertEquals('Musician', $job['name']);
	}

	// ------------------------------------------------------------------------

	/**
	 * @see ./mocks/schema/skeleton.php
	 */
	public function test_where_or()
	{
		$jobs = $this->db->where('name !=', 'Accountant')
							->or_where('id >', 3)
							->get('job')
							->result_array();

		$this->assertCount(3, $jobs);
		$this->assertEquals('Developer', $jobs[0]['name']);
		$this->assertEquals('Politician', $jobs[1]['name']);
		$this->assertEquals('Musician', $jobs[2]['name']);
	}

	// ------------------------------------------------------------------------

	/**
	 * @see ./mocks/schema/skeleton.php
	 */
	public function test_where_in()
	{
		$jobs = $this->db->where_in('name', array('Politician', 'Accountant'))
							->get('job')
							->result_array();

		$this->assertCount(2, $jobs);
		$this->assertEquals('Politician', $jobs[0]['name']);
		$this->assertEquals('Accountant', $jobs[1]['name']);
	}

	// ------------------------------------------------------------------------

	/**
	 * @see ./mocks/schema/skeleton.php
	 */
	public function test_where_not_in()
	{
		$jobs = $this->db->where_not_in('name', array('Politician', 'Accountant'))
							->get('job')
							->result_array();

		$this->assertCount(2, $jobs);
		$this->assertEquals('Developer', $jobs[0]['name']);
		$this->assertEquals('Musician', $jobs[1]['name']);
	}

	// ------------------------------------------------------------------------

	public function test_issue4093()
	{
		$input = 'bar and baz or qux';
		$sql = $this->db->where('foo', $input)->get_compiled_select('dummy');
		$this->assertEquals("'".$input."'", substr($sql, -20));
	}

	public function test_where_null_and_cache_without_deprecation()
	{
		$errors = array();
		set_error_handler(function ($severity, $message, $file, $line) use (&$errors)
		{
			$errors[] = array($severity, $message, $file, $line);
			return TRUE;
		});

		try
		{
			$this->db->start_cache();
			$this->db->where('name', NULL);
			$this->db->or_where('id !=', NULL);
			$this->db->stop_cache();

			$prop = new ReflectionProperty($this->db, 'qb_cache_where');
			if (PHP_VERSION_ID < 80100) { $prop->setAccessible(TRUE); }
			$cached = $prop->getValue($this->db);
			$sql = $this->db->get_compiled_select('job');
			$this->db->flush_cache();
		}
		catch (Exception $e)
		{
			restore_error_handler();
			throw $e;
		}

		restore_error_handler();

		$this->assertSame(array(), $errors);
		$this->assertCount(2, $cached);
		$this->assertSame('name IS NULL', $cached[0]['condition']);
		$this->assertSame('OR id IS NOT NULL', $cached[1]['condition']);
		$this->assertStringContains($this->db->escape_identifiers('name').' IS NULL', $sql);
	}

	// --------------------------------------------------------------------

	public function test_having_null_without_deprecation()
	{
		$errors = array();
		set_error_handler(function ($severity, $message, $file, $line) use (&$errors)
		{
			$errors[] = array($severity, $message, $file, $line);
			return TRUE;
		});

		try
		{
			$sql = $this->db->select('id')->from('job')->group_by('id')->having('name', NULL)->get_compiled_select();
		}
		catch (Exception $e)
		{
			restore_error_handler();
			throw $e;
		}

		restore_error_handler();

		$this->assertSame(array(), $errors);
		$this->assertStringContains($this->db->escape_identifiers('name').' IS NULL', $sql);
	}

	// --------------------------------------------------------------------

	public function test_where_group_start_and_group_end()
	{
		$users = $this->db->select('id')
			->from('user')
			->where('country', 'US')
			->group_start()
				->where('name', 'Derek Jones')
				->or_where('name', 'Richard A Causey')
			->group_end()
			->order_by('id', 'asc')
			->get()
			->result_array();

		$this->assertCount(2, $users);
		$this->assertEquals('1', $users[0]['id']);
		$this->assertEquals('3', $users[1]['id']);
	}

	// --------------------------------------------------------------------

	public function test_or_not_group_start()
	{
		$users = $this->db->select('id')
			->from('user')
			->where('country', 'US')
			->or_not_group_start()
				->where('name', 'Ahmadinejad')
				->where('id', 2)
			->group_end()
			->order_by('id', 'asc')
			->get()
			->result_array();

		$this->assertCount(3, $users);
		$this->assertEquals('1', $users[0]['id']);
		$this->assertEquals('3', $users[1]['id']);
		$this->assertEquals('4', $users[2]['id']);
	}

	// --------------------------------------------------------------------

	public function test_where_in_variants()
	{
		$jobs = $this->db->select('id')
			->from('job')
			->where('id', 1)
			->or_where_in('name', array('Politician'))
			->order_by('id', 'asc')
			->get()
			->result_array();

		$this->assertCount(2, $jobs);
		$this->assertEquals('1', $jobs[0]['id']);
		$this->assertEquals('2', $jobs[1]['id']);

		$this->db->reset_query();

		$jobs = $this->db->select('id')
			->from('job')
			->where('id', 2)
			->or_where_not_in('name', array('Developer', 'Politician'))
			->order_by('id', 'asc')
			->get()
			->result_array();

		$this->assertCount(3, $jobs);
		$this->assertEquals('2', $jobs[0]['id']);
		$this->assertEquals('3', $jobs[1]['id']);
		$this->assertEquals('4', $jobs[2]['id']);
	}

	// --------------------------------------------------------------------

	public function test_or_group_start()
	{
		$jobs = $this->db->select('id')
			->from('job')
			->where('id', 1)
			->or_group_start()
				->where('id', 2)
				->where('name', 'Politician')
			->group_end()
			->order_by('id', 'asc')
			->get()
			->result_array();

		$this->assertCount(2, $jobs);
		$this->assertEquals('1', $jobs[0]['id']);
		$this->assertEquals('2', $jobs[1]['id']);
	}

	// --------------------------------------------------------------------

	public function test_not_group_start()
	{
		$jobs = $this->db->select('id')
			->from('job')
			->where('id !=', 1)
			->not_group_start()
				->where('name', 'Developer')
				->or_where('name', 'Politician')
			->group_end()
			->order_by('id', 'asc')
			->get()
			->result_array();

		$this->assertCount(2, $jobs);
		$this->assertEquals('3', $jobs[0]['id']);
		$this->assertEquals('4', $jobs[1]['id']);
	}

	// --------------------------------------------------------------------

	public function test_nested_where_groups()
	{
		$jobs = $this->db->select('id')
			->from('job')
			->where('id >', 1)
			->group_start()
				->where('name', 'Politician')
				->or_group_start()
					->where('name', 'Accountant')
					->or_where('name', 'Musician')
				->group_end()
			->group_end()
			->order_by('id', 'asc')
			->get()
			->result_array();

		$this->assertCount(3, $jobs);
		$this->assertEquals('2', $jobs[0]['id']);
		$this->assertEquals('3', $jobs[1]['id']);
		$this->assertEquals('4', $jobs[2]['id']);
	}

	// --------------------------------------------------------------------

	public function test_cache_lifecycle_and_persistence()
	{
		$this->db->start_cache();
		$this->db->where('id >', 1);
		$this->db->where_in('name', array('Politician', 'Accountant'));
		$this->db->stop_cache();

		$first = $this->db->order_by('id', 'asc')->get('job')->result_array();
		$this->assertCount(2, $first);
		$this->assertEquals('2', $first[0]['id']);
		$this->assertEquals('3', $first[1]['id']);

		$second = $this->db->where('id', 2)->get('job')->result_array();
		$this->assertCount(1, $second);
		$this->assertEquals('2', $second[0]['id']);

		$this->db->flush_cache();
		$all = $this->db->order_by('id', 'asc')->get('job')->result_array();
		$this->assertCount(4, $all);
	}

	// --------------------------------------------------------------------

	public function test_stop_cache_excludes_where_clauses()
	{
		$this->db->start_cache();
		$this->db->where('id >', 1);
		$this->db->stop_cache();

		$this->db->where('name', 'Musician');
		$filtered = $this->db->get('job')->result_array();
		$this->assertCount(1, $filtered);
		$this->assertEquals('4', $filtered[0]['id']);

		$this->db->reset_query();
		$cached_only = $this->db->order_by('id', 'asc')->get('job')->result_array();
		$this->assertCount(3, $cached_only);
		$this->assertEquals('2', $cached_only[0]['id']);
		$this->assertEquals('4', $cached_only[2]['id']);

		$this->db->flush_cache();
	}

}
