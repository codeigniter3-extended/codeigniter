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

}