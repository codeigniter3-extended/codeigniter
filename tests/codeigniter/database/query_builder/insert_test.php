<?php

class Insert_test extends CI_TestCase {

	/**
	 * @var object Database/Query Builder holder
	 * @see ./mocks/schema/skeleton.php
	 */
	protected $db;

	public function set_up()
	{
		$this->db = Mock_Database_Schema_Skeleton::init(DB_DRIVER);

		Mock_Database_Schema_Skeleton::create_tables();

		// Truncate the current datas
		$this->db->truncate('job');

		$this->db->reset_query();
		$this->db->flush_cache();
	}

	// ------------------------------------------------------------------------

	/**
	 * @see ./mocks/schema/skeleton.php
	 */
	public function test_insert()
	{
		$job_data = array('id' => 1, 'name' => 'Grocery Sales', 'description' => 'Discount!');

		// Do normal insert
		$this->assertTrue($this->db->insert('job', $job_data));

		$job1 = $this->db->get('job')->row();

		// Check the result
		$this->assertEquals('Grocery Sales', $job1->name);

	}

	// ------------------------------------------------------------------------

	/**
	 * @see ./mocks/schema/skeleton.php
	 */
	public function test_insert_batch()
	{
		$job_datas = array(
			array('id' => 2, 'name' => 'Commedian', 'description' => 'Theres something in your teeth'),
			array('id' => 3, 'name' => 'Cab Driver', 'description' => 'Iam yellow'),
		);

		// Do insert batch except for sqlite driver
		if (strpos(DB_DRIVER, 'sqlite') === FALSE)
		{
			$this->assertEquals(2, $this->db->insert_batch('job', $job_datas));

			$job_2 = $this->db->where('id', 2)->get('job')->row();
			$job_3 = $this->db->where('id', 3)->get('job')->row();

			// Check the result
			$this->assertEquals('Commedian', $job_2->name);
			$this->assertEquals('Cab Driver', $job_3->name);
		}
	}

	// ------------------------------------------------------------------------

	/**
	 * @see ./mocks/schema/skeleton.php
	 */
	public function test_insert_with_set()
	{
		$this->db->set('id', 90)
			->set('name', 'Systems Analyst')
			->set('description', 'Uses set()');

		$this->assertTrue($this->db->insert('job'));

		$job = $this->db->where('id', 90)->get('job')->row();
		$this->assertNotNull($job);
		$this->assertEquals('Systems Analyst', $job->name);
	}

	// ------------------------------------------------------------------------

	/**
	 * @see ./mocks/schema/skeleton.php
	 */
	public function test_get_compiled_insert()
	{
		$sql = $this->db->set('id', 91)
			->set('name', 'Business Analyst')
			->set('description', 'Compiled insert')
			->get_compiled_insert('job');

		$this->assertStringContains('INSERT INTO', $sql);
		$this->assertTrue($this->db->query($sql));

		$job = $this->db->where('id', 91)->get('job')->row();
		$this->assertNotNull($job);
		$this->assertEquals('Business Analyst', $job->name);
	}

	// ------------------------------------------------------------------------

	protected function _get_qb_property($name)
	{
		$property = new ReflectionProperty($this->db, $name);
		if (PHP_VERSION_ID < 80100) { $property->setAccessible(TRUE); }

		return $property->getValue($this->db);
	}

	// ------------------------------------------------------------------------

	public function test_set_insert_batch_state()
	{
		$rows = array(
			array('id' => 20, 'name' => 'Batch One', 'description' => 'First'),
			array('id' => 21, 'name' => 'Batch Two', 'description' => 'Second')
		);

		$this->db->set_insert_batch($rows);

		$qb_set = $this->_get_qb_property('qb_set');
		$qb_keys = $this->_get_qb_property('qb_keys');

		$this->assertCount(2, $qb_set);
		$this->assertCount(3, $qb_keys);
		$this->assertStringContains('20', $qb_set[0]);
		$this->assertStringContains("'Batch One'", $qb_set[0]);
		$this->assertStringContains('21', $qb_set[1]);
		$this->assertStringContains("'Batch Two'", $qb_set[1]);
		$this->assertTrue(in_array($this->db->protect_identifiers('id', FALSE, TRUE), $qb_keys, TRUE));
		$this->assertTrue(in_array($this->db->protect_identifiers('name', FALSE, TRUE), $qb_keys, TRUE));
		$this->assertTrue(in_array($this->db->protect_identifiers('description', FALSE, TRUE), $qb_keys, TRUE));
	}

	// ------------------------------------------------------------------------

	public function test_set_insert_batch_mismatched_keys_returns_early()
	{
		$rows = array(
			array('id' => 30, 'name' => 'Batch One', 'description' => 'First'),
			array('id' => 31, 'name' => 'Batch Two')
		);

		$this->db->set_insert_batch($rows);

		$qb_set = $this->_get_qb_property('qb_set');
		$qb_keys = $this->_get_qb_property('qb_keys');

		$this->assertCount(2, $qb_set);
		$this->assertSame(array(), $qb_set[1]);
		$this->assertSame(array(), $qb_keys);
	}

	// ------------------------------------------------------------------------

	public function test_replace_validation_failures()
	{
		$this->assertFalse($this->db->replace('job'));
		$this->db->set('id', 70);
		$this->assertFalse($this->db->replace());
	}

	// ------------------------------------------------------------------------

	public function test_replace_inserts_and_overwrites_rows()
	{
		$this->db->reset_query();

		$data = array(
			'id' => 80,
			'name' => 'Replacement',
			'description' => 'Inserted by replace'
		);

		if (strpos(DB_DRIVER, 'pgsql') !== FALSE OR strpos(DB_DRIVER, 'postgre') !== FALSE)
		{
			$this->assertTrue($this->db->insert('job', array(
				'id' => 80,
				'name' => 'Original',
				'description' => 'Original row'
			)));
			$this->db->reset_query();

			set_error_handler(array($this, '_ignore_query_warning'));
			try
			{
				$result = $this->db->replace('job', $data);
			}
			catch (Exception $e)
			{
				restore_error_handler();
				throw $e;
			}
			restore_error_handler();

			$this->assertFalse($result);
			$row = $this->db->where('id', 80)->get('job')->row();
			$this->assertNotNull($row);
			$this->assertEquals('Original', $row->name);
			$this->assertEquals('Original row', $row->description);
			return;
		}

		$this->assertTrue($this->db->replace('job', $data));

		$first = $this->db->where('id', 80)->get('job')->row();
		$this->assertNotNull($first);
		$this->assertEquals('Replacement', $first->name);

		// Existing row should be overwritten by REPLACE.
		$this->db->reset_query();
		$data['name'] = 'Overwritten Replacement';
		$data['description'] = 'Replaced existing row';
		$this->assertTrue($this->db->replace('job', $data));

		$second = $this->db->where('id', 80)->get('job')->row();
		$this->assertNotNull($second);
		$this->assertEquals('Overwritten Replacement', $second->name);
	}

	// ------------------------------------------------------------------------

	public function _ignore_query_warning()
	{
		return TRUE;
	}

}
